<?php
/**
 * Moving events to Action Scheduler on activation and back on deactivation.
 *
 * Run: wp eval-file tests/integration/migration-test.php
 *
 * This test removes the plugin's cron filters for the rest of the request,
 * so run it in its own process.
 *
 * @package Advanced Cron Scheduler
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/bootstrap.php';

acswp_run_test(
	'Migration and deactivation',
	function ( $now ) {
		$key = md5( serialize( [ 'x' ] ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize

		// A recurring WP Cron event, plus a pending single action with the same data.
		as_schedule_single_action( $now + 500, 'acswp_t_mig', [ 'x' ], 'mwpcac' );
		$crons = _get_cron_array();
		$crons[ $now + 900 ]['acswp_t_mig'][ $key ]  = [
			'schedule' => 'hourly',
			'args'     => [ 'x' ],
			'interval' => HOUR_IN_SECONDS,
		];
		$crons[ $now + 950 ]['acswp_t_once'][ $key ] = [
			'schedule' => false,
			'args'     => [ 'x' ],
		];
		// ACF can schedule its daily check before our cron filters load.
		$acf_hook = 'acf_update_site_health_data';
		$acf_key  = md5( serialize( [] ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
		$crons[ $now - 60 ][ $acf_hook ][ $acf_key ] = [
			'schedule' => 'daily',
			'args'     => [],
			'interval' => DAY_IN_SECONDS,
		];
		ksort( $crons );
		_set_cron_array( $crons );

		$migrate = new ACSWP\Plugin\Core\MigrateActions();
		$migrate->migrate_old_crons();

		acswp_check( 'ACF Site Health stays in WP Cron on activation', 1 === acswp_in_wp_cron( $acf_hook ) && 0 === count( acswp_pending( $acf_hook ) ) );
		acswp_check( 'WP Cron can reschedule the ACF check', true === wp_reschedule_event( $now - 60, 'daily', $acf_hook, [], true ) );
		wp_unschedule_event( $now - 60, $acf_hook );
		acswp_check( 'the next request can see one native ACF check', 1 === acswp_in_wp_cron( $acf_hook ) && 0 === count( acswp_pending( $acf_hook ) ) );

		$recurring = 0;
		foreach ( acswp_pending( 'acswp_t_mig' ) as $action ) {
			$recurring += $action->get_schedule()->is_recurring() ? 1 : 0;
		}
		acswp_check( 'recurring event migrated, even with a single action of the same data', 1 === $recurring );
		acswp_check( 'single event migrated', 1 === count( acswp_pending( 'acswp_t_once' ) ) );
		acswp_check( 'migrated events leave WP Cron', 0 === acswp_in_wp_cron( 'acswp_t_mig' ) && 0 === acswp_in_wp_cron( 'acswp_t_once' ) );
		acswp_check( 'protected core hooks stay in WP Cron', 0 === count( acswp_pending( 'wp_version_check' ) ) );

		acswp_check( 'Action Scheduler has its WP Cron event', (bool) wp_next_scheduled( 'action_scheduler_run_queue', [ 'WP Cron' ] ) );

		// Deactivation.
		$migrate->on_deactivate( false );
		( function () {
			$this->disconnect();
		} )->call( new ACSWP\Plugin\Core\Connection() );
		foreach ( [ 'pre_schedule_event', 'pre_reschedule_event', 'pre_unschedule_event', 'pre_unschedule_hook', 'pre_clear_scheduled_hook', 'pre_get_scheduled_event' ] as $filter ) {
			remove_all_filters( $filter );
		}

		acswp_check( 'deactivation removes action_scheduler_run_queue from WP Cron', false === wp_next_scheduled( 'action_scheduler_run_queue', [ 'WP Cron' ] ) );

		$found = [];
		foreach ( _get_cron_array() as $hooks ) {
			foreach ( isset( $hooks['acswp_t_mig'] ) ? $hooks['acswp_t_mig'] : [] as $event ) {
				$found[] = $event['schedule'] ? $event['schedule'] : 'single';
			}
		}
		sort( $found );
		acswp_check( 'recurring and single events are back in WP Cron', [ 'hourly', 'single' ] === $found );
		acswp_check( 'no pending mwpcac actions are left', 0 === count( as_get_scheduled_actions( [ 'group' => 'mwpcac', 'status' => ActionScheduler_Store::STATUS_PENDING, 'per_page' => -1 ], 'ids' ) ) );
	}
);
