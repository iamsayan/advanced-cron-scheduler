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
		$this->action( 'admin_menu', 'restore_tasks_menu_last', 0 );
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
				'href'   => $this->tasks_url(),
			);
		
			$wp_admin_bar->add_node( $args );
		}
	}

	/**
	 * Run restore_tasks_menu() after every other `admin_menu` callback.
	 *
	 * Plugins hide the menu item with the priority PHP_INT_MAX, and callbacks
	 * with the same priority run in the order they were added. This plugin
	 * loads first, so it adds its callback only now, when all plugins have
	 * added theirs.
	 */
	public function restore_tasks_menu_last() {
		$this->action( 'admin_menu', 'restore_tasks_menu', PHP_INT_MAX );
	}

	/**
	 * Add Tools > Scheduled Actions again when another plugin has hidden it.
	 *
	 * Plugins that use Action Scheduler internally (WP Mail SMTP, WPForms, All
	 * in One SEO) remove the menu item. This plugin links to that screen, which
	 * would then open without an item in the menu.
	 */
	public function restore_tasks_menu() {
		global $submenu;

		if ( ! class_exists( 'ActionScheduler_AdminView' ) || ! $this->do_filter( 'show_tasks_menu', true ) ) {
			return;
		}

		$items = isset( $submenu['tools.php'] ) ? (array) $submenu['tools.php'] : [];

		foreach ( $items as $item ) {
			if ( isset( $item[2] ) && 'action-scheduler' === $item[2] ) {
				return;
			}
		}

		\ActionScheduler_AdminView::instance()->register_menu();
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
		$period        = (int) $this->get_settings( 'data_retention_period', 0 );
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
		$value = (int) $this->get_settings( $key, 0 );

		return $value > 0 ? $value : $default_value;
	}
}