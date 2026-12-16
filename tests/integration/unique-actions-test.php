<?php
/**
 * The "Enable Unique Actions" setting with the bundled Action Scheduler.
 *
 * Run: wp eval-file tests/integration/unique-actions-test.php
 *
 * @package Advanced Cron Scheduler
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/bootstrap.php';

acswp_run_test(
	'Unique actions',
	function ( $now ) {
		update_option( 'acswp_settings', [ 'unique_action' => 1 ] );

		acswp_check( 'first event scheduled', true === wp_schedule_single_event( $now + 5000, 'acswp_t_unique', [ 1 ] ) );
		acswp_check( 'other arguments are not blocked', true === wp_schedule_single_event( $now + 8600, 'acswp_t_unique', [ 2 ] ) );
		acswp_check( 'same arguments later are blocked', false === wp_schedule_single_event( $now + 8600, 'acswp_t_unique', [ 1 ] ) );
		acswp_check( 'after clearing, it can be scheduled again', 1 === wp_clear_scheduled_hook( 'acswp_t_unique', [ 1 ] ) && true === wp_schedule_single_event( $now + 8600, 'acswp_t_unique', [ 1 ] ) );
	}
);
