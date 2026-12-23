<?php
/**
 * Shows only the tasks of this plugin on Tools > Scheduled Actions.
 *
 * @since      1.1.6
 * @package    Advanced Cron Scheduler
 * @subpackage ACSWP\Plugin\Core
 * @author     Sayan Datta <iamsayan@protonmail.com>
 */

namespace ACSWP\Plugin\Core;

defined( 'ABSPATH' ) || exit;

use ACSWP\Plugin\Helpers\Hooker;
use ACSWP\Plugin\Tasks\View;

/**
 * Tasks screen class.
 *
 * Action Scheduler's screen has no filter by group, and its search does not
 * look at the group. The links of this plugin open the screen with
 * `group=mwpcac`; only then its view is replaced by one that filters the list.
 * Without it, the screen is Action Scheduler's own.
 */
class TasksScreen
{
	use Hooker;

	/**
	 * Register functions.
	 */
	public function register() {
		$this->filter( 'action_scheduler_admin_view_class', 'view_class', 100 );
	}

	/**
	 * Class that shows the Scheduled Actions screen.
	 *
	 * @param string $class_name Class name.
	 * @return string
	 */
	public function view_class( $class_name ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$page  = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '';
		$group = isset( $_GET['group'] ) && is_string( $_GET['group'] ) ? sanitize_key( $_GET['group'] ) : '';
		// phpcs:enable

		// Leave the screen alone when another plugin has replaced it.
		if ( ! is_admin() || 'action-scheduler' !== $page || 'mwpcac' !== $group || 'ActionScheduler_AdminView' !== $class_name ) {
			return $class_name;
		}

		return View::class;
	}
}
