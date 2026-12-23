<?php
/**
 * WP Cron functions while the plugin is active.
 *
 * Run: wp eval-file tests/integration/cron-functions-test.php
 *
 * @package Advanced Cron Scheduler
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/bootstrap.php';

acswp_run_test(
	'WP Cron functions',
	function ( $now ) {
		// Schedule, run and clear a recurring event.
		$ran = null;
		add_action(
			'acswp_t_live',
			function ( $arg ) use ( &$ran ) {
				$ran = $arg;
			}
		);
		acswp_check( 'wp_schedule_event() stores the event in Action Scheduler', true === wp_schedule_event( $now - 5, 'hourly', 'acswp_t_live', [ 7 ] ) );
		acswp_check( '...in the mwpcac group, not in WP Cron', 1 === count( acswp_pending( 'acswp_t_live' ) ) && 0 === acswp_in_wp_cron( 'acswp_t_live' ) );
		acswp_check( 'wp_next_scheduled() finds it', (bool) wp_next_scheduled( 'acswp_t_live', [ 7 ] ) );
		acswp_check( 'wp_get_scheduled_event() reports the hourly schedule', 'hourly' === wp_get_scheduled_event( 'acswp_t_live', [ 7 ] )->schedule );
		acswp_run_action( key( acswp_pending( 'acswp_t_live' ) ) );
		acswp_check( 'Action Scheduler runs the callback with its arguments', 7 === $ran );
		acswp_check( 'the next run is pending', 1 === count( acswp_pending( 'acswp_t_live' ) ) );
		acswp_check( 'wp_clear_scheduled_hook() returns 1', 1 === wp_clear_scheduled_hook( 'acswp_t_live', [ 7 ] ) );
		acswp_check( 'wp_next_scheduled() is false after clearing', false === wp_next_scheduled( 'acswp_t_live', [ 7 ] ) );

		// Duplicate window of single events, like WordPress core (inclusive).
		$t = $now + HOUR_IN_SECONDS;
		acswp_check( 'single event scheduled', true === wp_schedule_single_event( $t, 'acswp_t_single', [ 1 ] ) );
		acswp_check( 'duplicate 5 minutes later rejected', false === wp_schedule_single_event( $t + 300, 'acswp_t_single', [ 1 ] ) );
		acswp_check( 'duplicate exactly 10 minutes later rejected', false === wp_schedule_single_event( $t + 600, 'acswp_t_single', [ 1 ] ) );
		acswp_check( '15 minutes later allowed', true === wp_schedule_single_event( $t + 900, 'acswp_t_single', [ 1 ] ) );
		acswp_check( 'other arguments allowed', true === wp_schedule_single_event( $t + 60, 'acswp_t_single', [ 2 ] ) );
		wp_schedule_single_event( $now + 120, 'acswp_t_next', [] );
		wp_schedule_single_event( $now + 7200, 'acswp_t_next', [] );
		acswp_check( 'duplicate of a later action (not the next one) rejected', false === wp_schedule_single_event( $now + 7320, 'acswp_t_next', [] ) );

		// Timestamp-specific get and unschedule.
		acswp_check( 'wp_get_scheduled_event() at an exact time', ( $t + 900 ) === wp_get_scheduled_event( 'acswp_t_single', [ 1 ], $t + 900 )->timestamp );
		acswp_check( 'wp_get_scheduled_event() at a wrong time is false', false === wp_get_scheduled_event( 'acswp_t_single', [ 1 ], $t + 1 ) );
		acswp_check( 'wp_unschedule_event() cancels one time', true === wp_unschedule_event( $t + 900, 'acswp_t_single', [ 1 ] ) );
		acswp_check( '...and only that one', 2 === count( acswp_pending( 'acswp_t_single' ) ) && $t === wp_next_scheduled( 'acswp_t_single', [ 1 ] ) );

		// Arguments in clear and unschedule_hook.
		wp_schedule_single_event( $now + 5000, 'acswp_t_args', [] );
		wp_schedule_single_event( $now + 5000, 'acswp_t_args', [ 'a' ] );
		acswp_check( 'wp_clear_scheduled_hook() without arguments clears only the event without arguments', 1 === wp_clear_scheduled_hook( 'acswp_t_args' ) && 1 === count( acswp_pending( 'acswp_t_args' ) ) );
		wp_schedule_single_event( $now + 5000, 'acswp_t_args', [ 'b' ] );
		acswp_check( 'wp_unschedule_hook() clears every argument', 2 === wp_unschedule_hook( 'acswp_t_args' ) && 0 === count( acswp_pending( 'acswp_t_args' ) ) );

		// Object arguments stay in WP Cron.
		$object    = new stdClass();
		$object->x = 1;
		acswp_check( 'event with object arguments scheduled', true === wp_schedule_single_event( $now + 4000, 'acswp_t_obj', [ $object ] ) );
		acswp_check( '...in WP Cron, not Action Scheduler', 1 === acswp_in_wp_cron( 'acswp_t_obj' ) && 0 === count( acswp_pending( 'acswp_t_obj' ) ) );
		acswp_check( '...wp_next_scheduled() finds it', ( $now + 4000 ) === wp_next_scheduled( 'acswp_t_obj', [ $object ] ) );
		acswp_check( '...wp_clear_scheduled_hook() removes it', 1 === wp_clear_scheduled_hook( 'acswp_t_obj', [ $object ] ) && 0 === acswp_in_wp_cron( 'acswp_t_obj' ) );

		// A recurring event left in WP Cron, run by wp-cron.php.
		$crons = _get_cron_array();
		$crons[ $now - 30 ]['acswp_t_left'][ md5( serialize( [] ) ) ] = [ // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
			'schedule' => 'hourly',
			'args'     => [],
			'interval' => HOUR_IN_SECONDS,
		];
		ksort( $crons );
		_set_cron_array( $crons );
		acswp_check( 'wp-cron.php can reschedule a WP Cron leftover', true === wp_reschedule_event( $now - 30, 'hourly', 'acswp_t_left', [], true ) );
		acswp_check( 'wp-cron.php can unschedule it', true === wp_unschedule_event( $now - 30, 'acswp_t_left', [], true ) );
		$left = acswp_pending( 'acswp_t_left' );
		acswp_check( '...it moves to Action Scheduler as a recurring action', 1 === count( $left ) && reset( $left )->get_schedule()->is_recurring() );
		acswp_check( '...and leaves WP Cron', 0 === acswp_in_wp_cron( 'acswp_t_left' ) );

		// An extra WP Cron copy of an event that is already in Action Scheduler,
		// added by a plugin that loaded before the cron filters.
		wp_schedule_event( $now + 5000, 'daily', 'acswp_t_copy' );
		$crons = _get_cron_array();
		$crons[ $now - 20 ]['acswp_t_copy'][ md5( serialize( [] ) ) ] = [ // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
			'schedule' => 'daily',
			'args'     => [],
			'interval' => DAY_IN_SECONDS,
		];
		ksort( $crons );
		_set_cron_array( $crons );
		acswp_check( 'wp-cron.php gets no error for an extra copy', true === wp_reschedule_event( $now - 20, 'daily', 'acswp_t_copy', [], true ) );
		acswp_check( '...and removes it', true === wp_unschedule_event( $now - 20, 'acswp_t_copy', [], true ) && 0 === acswp_in_wp_cron( 'acswp_t_copy' ) );
		acswp_check( '...the action keeps its time', 1 === count( acswp_pending( 'acswp_t_copy' ) ) && ( $now + 5000 ) === wp_next_scheduled( 'acswp_t_copy' ) );

		// The copy comes back: a plugin that loads first keeps adding it, so
		// the event moves to WP Cron, where that plugin looks for it.
		wp_schedule_single_event( $now + 9000, 'acswp_t_copy' );
		$crons = _get_cron_array();
		$crons[ $now - 10 ]['acswp_t_copy'][ md5( serialize( [] ) ) ] = [ // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
			'schedule' => 'daily',
			'args'     => [],
			'interval' => DAY_IN_SECONDS,
		];
		ksort( $crons );
		_set_cron_array( $crons );
		acswp_check( 'a copy that comes back gets no error', true === wp_reschedule_event( $now - 10, 'daily', 'acswp_t_copy', [], true ) && true === wp_unschedule_event( $now - 10, 'acswp_t_copy', [], true ) );
		$left = acswp_pending( 'acswp_t_copy' );
		acswp_check( '...the event is in WP Cron only, a single action is kept', 1 === acswp_in_wp_cron( 'acswp_t_copy' ) && 1 === count( $left ) && ! reset( $left )->get_schedule()->is_recurring() );
		wp_unschedule_event( $now + 9000, 'acswp_t_copy' );
		$next = wp_next_scheduled( 'acswp_t_copy' );
		acswp_check( '...wp_next_scheduled() finds it', $next > $now + DAY_IN_SECONDS - 60 && 'daily' === wp_get_schedule( 'acswp_t_copy' ) );
		wp_reschedule_event( $next, 'daily', 'acswp_t_copy' );
		wp_unschedule_event( $next, 'acswp_t_copy' );
		acswp_check( '...the next run stays in WP Cron', 1 === acswp_in_wp_cron( 'acswp_t_copy' ) && 0 === count( acswp_pending( 'acswp_t_copy' ) ) );
		wp_clear_scheduled_hook( 'acswp_t_copy' );
		acswp_check( '...wp_clear_scheduled_hook() removes it', false === wp_next_scheduled( 'acswp_t_copy' ) && 0 === acswp_in_wp_cron( 'acswp_t_copy' ) );

		// A running action is reported, so check-then-schedule makes no duplicate.
		$seen = null;
		add_action(
			'acswp_t_run',
			function () use ( &$seen ) {
				$seen = wp_next_scheduled( 'acswp_t_run' );
				if ( ! wp_next_scheduled( 'acswp_t_run' ) ) {
					wp_schedule_event( time(), 'hourly', 'acswp_t_run' );
				}
			}
		);
		wp_schedule_event( $now - 5, 'hourly', 'acswp_t_run' );
		acswp_run_action( key( acswp_pending( 'acswp_t_run' ) ) );
		acswp_check( 'wp_next_scheduled() sees the running action', is_int( $seen ) && $seen > 0 );
		acswp_check( 'no duplicate recurring action after the run', 1 === count( acswp_pending( 'acswp_t_run' ) ) );

		// Calls made before Action Scheduler was ready are replayed.
		wp_schedule_single_event( $now + 3000, 'acswp_t_pre', [] );
		$connection = new ACSWP\Plugin\Core\Connection();
		( function () use ( $now ) {
			$this->events[] = [ 'schedule', (object) [ 'hook' => 'acswp_t_pre', 'timestamp' => $now + 4500, 'schedule' => false, 'args' => [] ] ];
			$this->events[] = [ 'schedule', (object) [ 'hook' => 'acswp_t_pre2', 'timestamp' => $now + 600, 'schedule' => false, 'args' => [] ] ];
			$this->events[] = [ 'schedule', (object) [ 'hook' => 'acswp_t_pre3', 'timestamp' => $now + 600, 'schedule' => 'hourly', 'args' => [], 'interval' => HOUR_IN_SECONDS ] ];
			$this->events[] = [ 'clear', [ 'acswp_t_pre3', [] ] ];
			$this->register_crons();
		} )->call( $connection );
		acswp_check( 'replayed single event is skipped when one is pending', 1 === count( acswp_pending( 'acswp_t_pre' ) ) );
		acswp_check( 'replayed new single event is scheduled', 1 === count( acswp_pending( 'acswp_t_pre2' ) ) );
		acswp_check( 'replay keeps the call order (schedule, then clear)', 0 === count( acswp_pending( 'acswp_t_pre3' ) ) );

		// Protected hooks stay in WP Cron.
		acswp_check( 'protected hook stays in WP Cron', true === wp_schedule_single_event( $now + 6000, 'wp_scheduled_delete', [ 'acswp-test' ] ) && 1 <= acswp_in_wp_cron( 'wp_scheduled_delete' ) && 0 === count( acswp_pending( 'wp_scheduled_delete' ) ) );
	}
);
