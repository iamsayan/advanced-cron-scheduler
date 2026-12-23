<?php
/**
 * Tools > Scheduled Actions shows only this plugin's tasks from its own links.
 *
 * @package Advanced Cron Scheduler
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/bootstrap.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';

acswp_run_test(
	'Scheduled Actions of this plugin only',
	function () {
		$now = time();
		wp_schedule_event( $now + 5000, 'daily', 'acswp_t_own' );
		wp_schedule_single_event( $now - 500, 'acswp_t_own_due' );
		as_schedule_single_action( $now + 5000, 'acswp_t_other', [], 'other-plugin' );

		$store = new ACSWP\Plugin\Tasks\Store();
		$all   = [ 'per_page' => -1 ];
		$hooks = array_map(
			function ( $id ) use ( $store ) {
				return $store->fetch_action( $id )->get_hook();
			},
			$store->query_actions( $all )
		);
		acswp_check( 'the list has the tasks of this plugin', in_array( 'acswp_t_own', $hooks, true ) && in_array( 'acswp_t_own_due', $hooks, true ) );
		acswp_check( '...and no others', ! in_array( 'acswp_t_other', $hooks, true ) );
		acswp_check( 'search stays inside the group', 2 === (int) $store->query_actions( [ 'search' => 'acswp_t_o' ], 'count' ) );
		acswp_check( 'the numbers above the list match it', array_sum( $store->action_counts() ) === count( $hooks ) );
		acswp_check( '...past-due too', 1 <= $store->extra_action_counts()['past-due'] );
		acswp_check( 'other code still finds every task', 1 === count( as_get_scheduled_actions( [ 'hook' => 'acswp_t_other' ], 'ids' ) ) );

		$screen = new ACSWP\Plugin\Core\TasksScreen();
		$class  = 'ActionScheduler_AdminView';
		$_GET   = [ 'page' => 'action-scheduler', 'group' => 'mwpcac' ];
		acswp_check( 'outside the admin the view is not replaced', $class === $screen->view_class( $class ) );
		set_current_screen( 'tools' );
		acswp_check( 'the plugin links open the filtered view', ACSWP\Plugin\Tasks\View::class === $screen->view_class( $class ) );
		acswp_check( 'a view of another plugin is kept', 'Other_View' === $screen->view_class( 'Other_View' ) );
		$_GET = [ 'page' => 'action-scheduler' ];
		acswp_check( 'the Tools menu opens the normal view', $class === $screen->view_class( $class ) );
		$_GET = [];
	}
);
