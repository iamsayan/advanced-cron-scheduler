<?php
/**
 * Helpers for the integration tests.
 *
 * Each test file runs inside a loaded WordPress with the plugin active, for
 * example with `wp eval-file tests/integration/cron-functions-test.php`.
 * Every test runs in a database transaction that is rolled back, so the site
 * is left as it was.
 *
 * @package Advanced Cron Scheduler
 */

defined( 'ABSPATH' ) || exit;

/**
 * Record one check.
 *
 * @param string $name Check name.
 * @param bool   $ok   Whether it passed.
 */
function acswp_check( $name, $ok ) {
	$GLOBALS['acswp_results'][ $ok ? 'pass' : 'fail' ]++;
	echo ( $ok ? 'PASS ' : 'FAIL ' ) . $name . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Pending actions of this plugin for a hook, oldest first.
 *
 * @param string $hook Hook.
 * @return ActionScheduler_Action[] Keyed by action ID.
 */
function acswp_pending( $hook ) {
	return as_get_scheduled_actions(
		[
			'hook'     => $hook,
			'group'    => 'mwpcac',
			'status'   => ActionScheduler_Store::STATUS_PENDING,
			'per_page' => -1,
			'orderby'  => 'date',
			'order'    => 'ASC',
		]
	);
}

/**
 * Number of WP Cron events for a hook.
 *
 * @param string $hook Hook.
 * @return int
 */
function acswp_in_wp_cron( $hook ) {
	$count = 0;
	foreach ( (array) _get_cron_array() as $hooks ) {
		$count += isset( $hooks[ $hook ] ) ? count( $hooks[ $hook ] ) : 0;
	}
	return $count;
}

/**
 * Run the given action now, as Action Scheduler's queue runner does.
 *
 * @param int $action_id Action ID.
 */
function acswp_run_action( $action_id ) {
	ActionScheduler::runner()->process_action( $action_id, 'integration test' );
}

/**
 * Run a test in a rolled-back transaction, print a summary and exit with 1
 * if a check failed.
 *
 * @param string   $title Test title.
 * @param callable $test  Test.
 */
function acswp_run_test( $title, $test ) {
	global $wpdb;

	$GLOBALS['acswp_results'] = [ 'pass' => 0, 'fail' => 0 ];
	echo "== {$title}\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

	if ( ! class_exists( 'ActionScheduler' ) || ! ActionScheduler::is_initialized() || ! class_exists( 'ACSWP', false ) ) {
		acswp_check( 'plugin and Action Scheduler are loaded', false );
		exit( 1 );
	}

	$before = md5( serialize( _get_cron_array() ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
	$wpdb->query( 'START TRANSACTION' );

	try {
		$test( time() );
	} catch ( Throwable $e ) {
		acswp_check( 'no exception (' . get_class( $e ) . ': ' . $e->getMessage() . ')', false );
	} finally {
		$wpdb->query( 'ROLLBACK' );
		wp_cache_flush();
	}

	acswp_check( 'site data rolled back', md5( serialize( _get_cron_array() ) ) === $before ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize

	$results = $GLOBALS['acswp_results'];
	echo "{$results['pass']} passed, {$results['fail']} failed\n\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

	if ( $results['fail'] > 0 ) {
		exit( 1 );
	}
}
