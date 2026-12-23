<?php
/**
 * Settings sanitizing and the Action Scheduler filters they set.
 *
 * Run: wp eval-file tests/integration/settings-test.php
 *
 * @package Advanced Cron Scheduler
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/bootstrap.php';

acswp_run_test(
	'Settings',
	function () {
		$settings = new ACSWP\Plugin\Core\Settings();

		acswp_check(
			'valid values are kept, minimums applied',
			[ 'admin_bar' => 1, 'queue_batch_size' => 50, 'timeout' => 60, 'time_limit' => 10, 'data_retention_unit' => 'weeks' ] === $settings->sanitize_settings(
				[ 'admin_bar' => 'on', 'queue_batch_size' => '50', 'timeout' => '5', 'time_limit' => '3', 'data_retention_unit' => 'weeks' ]
			)
		);
		acswp_check(
			'negative, zero, text and unknown values are dropped',
			[] === $settings->sanitize_settings(
				[ 'time_limit' => '-30', 'queue_batch_size' => '12abc', 'concurrent_batches' => '0', 'data_retention_unit' => 'decades', 'evil' => '1' ]
			)
		);

		// The screen prints every field, with a documentation link.
		require_once ABSPATH . 'wp-admin/includes/admin.php';
		update_option( 'acswp_settings', [ 'admin_bar' => 1, 'time_limit' => 45 ] );
		$GLOBALS['title'] = 'Settings';
		ob_start();
		$settings->render_settings_page();
		$html  = ob_get_clean();
		$found = 0;
		foreach ( [ 'admin_bar', 'unique_action', 'disable_past_due_checking', 'data_retention_period', 'data_retention_unit', 'queue_batch_size', 'concurrent_batches', 'timeout', 'time_limit' ] as $key ) {
			$found += substr_count( $html, 'name="acswp_settings[' . $key . ']"' );
		}
		acswp_check( 'the settings screen prints every field once', 9 === $found );
		acswp_check( 'the settings screen shows the saved values', 1 === preg_match( '/id="acswp-time-limit"[^>]*value="45"/', $html ) && 1 === preg_match( "/id=\"acswp-admin-bar\"[^>]*checked='checked'/", $html ) );

		update_option( 'acswp_settings', [] );
		acswp_check( 'empty settings keep the Action Scheduler defaults', 30 === (int) apply_filters( 'action_scheduler_retention_period', 30 ) && 25 === (int) apply_filters( 'action_scheduler_queue_runner_batch_size', 25 ) && 300 === (int) apply_filters( 'action_scheduler_timeout_period', 300 ) );

		update_option( 'acswp_settings', [ 'data_retention_period' => 2, 'data_retention_unit' => 'weeks', 'queue_batch_size' => 40, 'concurrent_batches' => 3, 'timeout' => 30, 'time_limit' => 45, 'disable_past_due_checking' => 1 ] );
		acswp_check( 'retention period applied', 2 * WEEK_IN_SECONDS === (int) apply_filters( 'action_scheduler_retention_period', 30 ) );
		acswp_check( 'batch size applied', 40 === (int) apply_filters( 'action_scheduler_queue_runner_batch_size', 25 ) );
		acswp_check( 'concurrent batches applied', 3 === (int) apply_filters( 'action_scheduler_queue_runner_concurrent_batches', 1 ) );
		acswp_check( 'timeout never below 60 seconds', 60 === (int) apply_filters( 'action_scheduler_timeout_period', 300 ) && 60 === (int) apply_filters( 'action_scheduler_failure_period', 300 ) );
		acswp_check( 'time limit applied', 45 === (int) apply_filters( 'action_scheduler_queue_runner_time_limit', 30 ) );
		acswp_check( 'past-due check disabled', false === apply_filters( 'action_scheduler_check_pastdue_actions', true ) );
	}
);
