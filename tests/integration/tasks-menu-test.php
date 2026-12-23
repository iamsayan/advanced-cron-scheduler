<?php
/**
 * Tools > Scheduled Actions stays in the menu when another plugin hides it.
 *
 * @package Advanced Cron Scheduler
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/bootstrap.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

acswp_run_test(
	'Scheduled Actions menu',
	function () {
		$admins = get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ids' ] );
		wp_set_current_user( (int) reset( $admins ) );

		// Only the callbacks that matter here, in the order of a real request:
		// this plugin first, then Action Scheduler and the other plugin.
		remove_all_actions( 'admin_menu' );
		( new ACSWP\Plugin\Core\Admin() )->register();
		add_action( 'admin_menu', [ ActionScheduler_AdminView::instance(), 'register_menu' ] );

		// Another plugin hides the item last, as WP Mail SMTP and WPForms do.
		$hide = function () {
			remove_submenu_page( 'tools.php', 'action-scheduler' );
		};

		$build = function ( $hidden ) use ( $hide ) {
			// WordPress builds the menu once per request: start without the
			// callbacks a previous build added.
			remove_all_actions( 'admin_menu', PHP_INT_MAX );
			if ( $hidden ) {
				add_action( 'admin_menu', $hide, PHP_INT_MAX );
			}

			// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited
			$GLOBALS['submenu']          = [];
			$GLOBALS['admin_page_hooks'] = [ 'tools.php' => 'tools' ];
			// phpcs:enable
			do_action( 'admin_menu' );

			return count( array_keys( array_column( $GLOBALS['submenu']['tools.php'] ?? [], 2 ), 'action-scheduler', true ) );
		};

		acswp_check( 'one menu item when nobody hides it', 1 === $build( false ) );

		acswp_check( 'the item is back when a plugin hides it last', 1 === $build( true ) );
		acswp_check( '...and the screen is shown once', 1 === count( $GLOBALS['wp_filter']['tools_page_action-scheduler']->callbacks[10] ) );

		add_filter( 'acswp/show_tasks_menu', '__return_false' );
		acswp_check( 'the filter leaves it hidden', 0 === $build( true ) );
		remove_filter( 'acswp/show_tasks_menu', '__return_false' );

		wp_set_current_user( 0 );
		$build( false );
		acswp_check( 'no item for users who cannot open the screen', empty( $GLOBALS['submenu']['tools.php'] ) );
	}
);
