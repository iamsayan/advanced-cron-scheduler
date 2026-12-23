<?php
/**
 * The plugin loads before the other plugins.
 *
 * Run: wp eval-file tests/integration/load-order-test.php
 *
 * @package Advanced Cron Scheduler
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/bootstrap.php';

acswp_run_test(
	'Load order',
	function () {
		$order  = new ACSWP\Plugin\Base\LoadOrder();
		$stored = function () {
			return maybe_unserialize( wp_load_alloptions()['active_plugins'] );
		};

		acswp_check( 'moves the plugin to the top and keeps the others in order', [ ACSWP_BASENAME, 'a/a.php', 'z/z.php' ] === $order->move_first( [ 'a/a.php', ACSWP_BASENAME, 'z/z.php' ] ) );
		acswp_check( 'leaves a list without the plugin alone', [ 'a/a.php' ] === $order->move_first( [ 'a/a.php' ] ) );
		acswp_check( 'leaves other values alone', '' === $order->move_first( '' ) );

		// Activating a plugin sorts and saves the list.
		update_option( 'active_plugins', [ 'a/a.php', ACSWP_BASENAME, 'z/z.php' ] );
		acswp_check( 'saving the list puts the plugin first', [ ACSWP_BASENAME, 'a/a.php', 'z/z.php' ] === $stored() );

		// A site that updated the plugin still has the old order.
		remove_all_filters( 'pre_update_option_active_plugins' );
		update_option( 'active_plugins', [ 'a/a.php', ACSWP_BASENAME, 'z/z.php' ] );

		// A plugin that hides others on this page must not make them inactive.
		$hide = function () {
			return [ ACSWP_BASENAME ];
		};
		add_filter( 'option_active_plugins', $hide );
		update_option( 'acswp_early_events', [ 'x' => [ 'hook' => 'x', 'keep' => true ] ] );
		$order->fix_saved_order();
		remove_filter( 'option_active_plugins', $hide );
		acswp_check( 'an old order is fixed in the admin without losing plugins', [ ACSWP_BASENAME, 'a/a.php', 'z/z.php' ] === $stored() );
		acswp_check( '...and events kept in WP Cron may move again', false === get_option( 'acswp_early_events' ) );
	}
);
