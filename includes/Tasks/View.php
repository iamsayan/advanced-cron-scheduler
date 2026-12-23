<?php
/**
 * Scheduled Actions screen with only the tasks of this plugin.
 *
 * @since      1.1.6
 * @package    Advanced Cron Scheduler
 * @subpackage ACSWP\Plugin\Tasks
 * @author     Sayan Datta <iamsayan@protonmail.com>
 */

namespace ACSWP\Plugin\Tasks;

defined( 'ABSPATH' ) || exit;

/**
 * View class. Loaded only when the filtered screen is opened.
 */
class View extends \ActionScheduler_AdminView
{
	/**
	 * Get the list table and process any requested actions.
	 *
	 * @return \ActionScheduler_ListTable
	 */
	protected function get_list_table() {
		// On a new site, Action Scheduler uses its hybrid store until its own
		// migration has finished. It saves new actions in the same tables.
		// Another data store may not work like these: show all tasks.
		if ( ! in_array( get_class( \ActionScheduler::store() ), [ 'ActionScheduler_DBStore', 'ActionScheduler_HybridStore' ], true ) ) {
			return parent::get_list_table();
		}

		if ( null === $this->list_table ) {
			$this->list_table = new ListTable( new Store(), \ActionScheduler::logger(), \ActionScheduler::runner() );
			$this->list_table->process_actions();
		}

		return $this->list_table;
	}
}
