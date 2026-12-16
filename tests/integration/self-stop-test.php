<?php
/**
 * A recurring event that unschedules itself from its own callback stops, as
 * in WP Cron, with and without unique actions.
 *
 * Run: wp eval-file tests/integration/self-stop-test.php
 *
 * @package Advanced Cron Scheduler
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/bootstrap.php';

/**
 * Schedule a recurring event, run it once and return its pending actions.
 *
 * @param string   $hook     Hook.
 * @param callable $callback Callback.
 * @param array    $args     Arguments.
 * @return ActionScheduler_Action[]
 */
function acswp_run_recurring( $hook, $callback, $args = [] ) {
	add_action( $hook, $callback, 10, 9 );
	wp_schedule_event( time() - 5, 'hourly', $hook, $args );
	acswp_run_action( key( acswp_pending( $hook ) ) );
	return acswp_pending( $hook );
}

foreach ( [ false, true ] as $unique ) {
	acswp_run_test(
		'Recurring event that stops itself' . ( $unique ? ' (unique actions on)' : '' ),
		function ( $now ) use ( $unique ) {
			$filter = $unique ? '__return_true' : '__return_false';
			add_filter( 'acswp/unique_action', $filter );
			$p = $unique ? 'u_' : 'n_';

			acswp_check( 'stops with wp_clear_scheduled_hook()', 0 === count( acswp_run_recurring( $p . 'clear', function () use ( $p ) { wp_clear_scheduled_hook( $p . 'clear' ); } ) ) );
			acswp_check( 'stops with wp_unschedule_hook()', 0 === count( acswp_run_recurring( $p . 'hook', function () use ( $p ) { wp_unschedule_hook( $p . 'hook' ); } ) ) );
			acswp_check( 'stops with wp_unschedule_event( wp_next_scheduled() )', 0 === count( acswp_run_recurring( $p . 'ev', function () use ( $p ) { wp_unschedule_event( wp_next_scheduled( $p . 'ev' ), $p . 'ev' ); } ) ) );

			$after = 'unset';
			acswp_run_recurring(
				$p . 'next',
				function () use ( $p, &$after ) {
					wp_clear_scheduled_hook( $p . 'next' );
					$after = wp_next_scheduled( $p . 'next' );
				}
			);
			acswp_check( 'wp_next_scheduled() is false after the callback cleared itself', false === $after );

			$pending = acswp_run_recurring(
				$p . 'new',
				function () use ( $p ) {
					wp_clear_scheduled_hook( $p . 'new' );
					wp_schedule_event( time() + 60, 'twicedaily', $p . 'new' );
				}
			);
			acswp_check( 'clear, then schedule with a new interval, keeps only the new one', 1 === count( $pending ) && 12 * HOUR_IN_SECONDS === (int) reset( $pending )->get_schedule()->get_recurrence() );

			acswp_check( 'clearing other arguments does not stop it', 1 === count( acswp_run_recurring( $p . 'other', function () use ( $p ) { wp_clear_scheduled_hook( $p . 'other', [ 'zzz' ] ); }, [ 'a' ] ) ) );
			acswp_check( 'a callback that does not stop keeps repeating', 1 === count( acswp_run_recurring( $p . 'keep', '__return_null' ) ) );
			acswp_check(
				'stops even if the callback then fails',
				0 === count(
					acswp_run_recurring(
						$p . 'throw',
						function () use ( $p ) {
							wp_clear_scheduled_hook( $p . 'throw' );
							throw new Exception( 'expected test failure' );
						}
					)
				)
			);

			wp_schedule_single_event( $now + 7200, $p . 'other_single' );
			acswp_check( 'other actions are untouched', 1 === count( acswp_pending( $p . 'other_single' ) ) );

			remove_filter( 'acswp/unique_action', $filter );
		}
	);
}
