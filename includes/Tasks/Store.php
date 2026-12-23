<?php
/**
 * Data store that only finds the tasks of this plugin.
 *
 * @since      1.1.6
 * @package    Advanced Cron Scheduler
 * @subpackage ACSWP\Plugin\Tasks
 * @author     Sayan Datta <iamsayan@protonmail.com>
 */

namespace ACSWP\Plugin\Tasks;

defined( 'ABSPATH' ) || exit;

/**
 * Store class. Used by the filtered list only: the queue runner and the
 * `as_*` functions keep using Action Scheduler's own store.
 */
class Store extends \ActionScheduler_DBStore
{
	/**
	 * Query for action count or list of action IDs in the group of this plugin.
	 *
	 * @param array  $query      Query filtering options.
	 * @param string $query_type Whether to select or count the results.
	 * @return string|array|null
	 */
	public function query_actions( $query = [], $query_type = 'select' ) {
		$query['group'] = 'mwpcac';

		return parent::query_actions( $query, $query_type );
	}

	/**
	 * Number of tasks of this plugin by status, for the links above the list.
	 *
	 * @return array
	 */
	public function action_counts() {
		$counts = [];

		foreach ( array_keys( $this->get_status_labels() ) as $status ) {
			$count = (int) $this->query_actions( [ 'status' => $status ], 'count' );
			if ( $count > 0 ) {
				$counts[ $status ] = $count;
			}
		}

		return $counts;
	}
}
