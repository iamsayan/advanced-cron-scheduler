<?php
/**
 * List of the tasks of this plugin.
 *
 * @since      1.1.6
 * @package    Advanced Cron Scheduler
 * @subpackage ACSWP\Plugin\Tasks
 * @author     Sayan Datta <iamsayan@protonmail.com>
 */

namespace ACSWP\Plugin\Tasks;

defined( 'ABSPATH' ) || exit;

/**
 * List table class. The search form and the links keep the `group` parameter
 * by themselves: Action Scheduler keeps the names of its sortable columns.
 */
class ListTable extends \ActionScheduler_ListTable
{
	/**
	 * Say that the list is filtered, with a link to all tasks.
	 */
	protected function display_header() {
		parent::display_header();

		printf(
			'<p>%1$s <a href="%2$s">%3$s</a></p>',
			esc_html__( 'Showing only the tasks handled by Advanced Cron Scheduler.', 'migrate-wp-cron-to-action-scheduler' ),
			esc_url( admin_url( 'tools.php?page=action-scheduler' ) ),
			esc_html__( 'Show all tasks', 'migrate-wp-cron-to-action-scheduler' )
		);
	}
}
