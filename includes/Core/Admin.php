<?php
/**
 * Shows link on admin bar.
 *
 * @since      1.0.7
 * @package    Advanced Cron Scheduler
 * @subpackage ACSWP\Plugin\Core
 * @author     Sayan Datta <iamsayan@protonmail.com>
 */

namespace ACSWP\Plugin\Core;

use ACSWP\Plugin\Helpers\Hooker;
use ACSWP\Plugin\Helpers\HelperFunctions;

defined( 'ABSPATH' ) || exit;

/**
 * Admin Bar class.
 */
class Admin
{
	use Hooker;
    use HelperFunctions;

	/**
	 * Register functions.
	 */
	public function register() {
		$this->action( 'admin_bar_menu', 'admin_bar' );
		$this->filter( 'action_scheduler_check_pastdue_actions', 'past_due_actions', 100 );
		$this->filter( 'action_scheduler_retention_period', 'retention_period', 100 );
		$this->filter( 'action_scheduler_queue_runner_batch_size', 'queue_batch_size', 10000 );
		$this->filter( 'action_scheduler_queue_runner_concurrent_batches', 'concurrent_batches', 10000 );
		$this->filter( 'action_scheduler_timeout_period', 'timeout', 100 );
		$this->filter( 'action_scheduler_failure_period', 'timeout', 100 );
		$this->filter( 'action_scheduler_queue_runner_time_limit', 'time_limit', 100 );
	}

	/**
	 * Add admin bar content.
	 */
	public function admin_bar( $wp_admin_bar ) {
		// The Action Scheduler screen needs `manage_options`, so don't show a
		// link to users who cannot open it.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$item = (bool) $this->do_filter( 'show_admin_bar_item', $this->get_settings( 'admin_bar' ) );

		if ( $item ) {
			$args = array(
				'id'     => 'acswp-link',
				'parent' => 'top-secondary',
				'title'  => __( 'Tasks', 'migrate-wp-cron-to-action-scheduler' ),
				'href'   => admin_url( 'tools.php?page=action-scheduler' ),
			);
		
			$wp_admin_bar->add_node( $args );
		}
	}

	/**
	 * Disable past-due actions checking.
	 */
	public function past_due_actions( $check ) {
		$is_disabled = (bool) $this->get_settings( 'disable_past_due_checking' );
		
		return $is_disabled ? false : $check;
	}

	/**
	 * Change retention period.
	 */
	public function retention_period( $retention_period ) {
		$units = [
			'minutes' => MINUTE_IN_SECONDS,
			'hours'   => HOUR_IN_SECONDS,
			'days'    => DAY_IN_SECONDS,
			'weeks'   => WEEK_IN_SECONDS,
			'months'  => MONTH_IN_SECONDS,
			'years'   => YEAR_IN_SECONDS,
		];
		$period        = absint( $this->get_settings( 'data_retention_period', 0 ) );
		$selected_unit = $this->get_settings( 'data_retention_unit', 'days' );

		if ( $period > 0 && isset( $units[ $selected_unit ] ) ) {
			return $period * $units[ $selected_unit ];
		}

		// Not configured: keep Action Scheduler's default (30 days) instead of
		// returning 0, which would purge completed actions almost immediately.
		return $retention_period;
	}

	/**
	 * Change queue batch size.
	 */
	public function queue_batch_size( $batch_size ) {
		return $this->get_int_setting( 'queue_batch_size', $batch_size );
	}

	/**
	 * Change concurrent batches.
	 */
	public function concurrent_batches( $concurrent_batches ) {
		return $this->get_int_setting( 'concurrent_batches', $concurrent_batches );
	}

	/**
	 * Change timeout.
	 */
	public function timeout( $timeout ) {
		$value = $this->get_int_setting( 'timeout', 0 );

		// Values saved by older versions were not validated: never go below
		// 60 seconds, or running actions would be reset and run twice.
		return $value > 0 ? max( 60, $value ) : $timeout;
	}

	/**
	 * Change time limit.
	 */
	public function time_limit( $time_limit ) {
		return $this->get_int_setting( 'time_limit', $time_limit );
	}

	/**
	 * Get a positive integer setting, or the given default when it is not set.
	 *
	 * @param string $key           Setting key.
	 * @param int    $default_value Value to use when the setting is empty or invalid.
	 * @return int
	 */
	private function get_int_setting( $key, $default_value ) {
		$value = absint( $this->get_settings( $key, 0 ) );

		return $value > 0 ? $value : $default_value;
	}
}