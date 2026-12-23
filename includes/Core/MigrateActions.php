<?php
/**
 * Migrate Crons to Action Scheduler.
 *
 * @since      1.0.0
 * @package    Advanced Cron Scheduler
 * @subpackage ACSWP\Plugin\Base
 * @author     Sayan Datta <iamsayan@protonmail.com>
 */

namespace ACSWP\Plugin\Core;

use ACSWP\Plugin\Helpers\Scheduler;
use ACSWP\Plugin\Helpers\HelperFunctions;

defined( 'ABSPATH' ) || exit;

/**
 * Migration class.
 */
class MigrateActions
{
	use HelperFunctions;
    use Scheduler;

	/**
	 * Register functions.
	 */
	public function register() {
        $this->action( 'acswp/plugin_activate', 'on_activate', 10, 1 );
        $this->action( 'acswp/plugin_deactivate', 'on_deactivate', 10, 1 );
	}

	/**
	 * Plugin activated: migrate WP Cron events.
	 *
	 * On a network activation every site is migrated (except on large
	 * networks, where the events simply keep running in WP Cron).
	 *
	 * @param bool $network_wide Whether the plugin is network activated.
	 */
	public function on_activate( $network_wide = false ) {
		if ( is_multisite() && $network_wide ) {
			if ( wp_is_large_network() ) {
				return;
			}

			$this->for_each_site(
				function () {
					$this->ensure_tables();
					$this->migrate_old_crons();
				}
			);

			return;
		}

		$this->migrate_old_crons();
	}

	/**
	 * Plugin deactivated: move the events back to WP Cron.
	 *
	 * On a network deactivation every site is handled, otherwise the events of
	 * all other sites would stay in Action Scheduler and never run again.
	 *
	 * @param bool $network_wide Whether the plugin is network deactivated.
	 */
	public function on_deactivate( $network_wide = false ) {
		if ( is_multisite() && $network_wide ) {
			$this->for_each_site(
				function () {
					if ( $this->tables_exist() ) {
						$this->regenerate_crons();
					}
					$this->remove_queue_runner_event();
					delete_option( 'acswp_early_events' );
				}
			);

			return;
		}

		$this->regenerate_crons();
		$this->remove_queue_runner_event();
		delete_option( 'acswp_early_events' );
	}

	/**
	 * Remove Action Scheduler's own WP Cron event.
	 *
	 * Action Scheduler adds `action_scheduler_run_queue` to WP Cron with its
	 * own `every_minute` schedule and never removes it. Once the plugin is
	 * inactive that schedule no longer exists, so WP Cron fails to reschedule
	 * the event on every run ("Event schedule does not exist" in the error
	 * log). If another plugin still uses Action Scheduler, it adds the event
	 * again on the next page load.
	 */
	private function remove_queue_runner_event() {
		wp_unschedule_hook( 'action_scheduler_run_queue' );
	}

	/**
	 * Migrate old Crons.
	 *
	 * Moves every non-protected WP Cron event into Action Scheduler. The WP Cron
	 * entry is removed only when the event is safely in Action Scheduler, so an
	 * event is never lost and never left in both places (which ran it twice).
	 */
	public function migrate_old_crons() {
		if ( ! $this->is_as_ready() ) {
			return;
		}

		$crons = _get_cron_array();
		if ( empty( $crons ) || ! is_array( $crons ) ) {
			return;
		}

		$protected_hooks = $this->get_protected_hooks();
		$changed         = false;

		foreach ( $crons as $timestamp => $hooks ) {
			if ( ! is_array( $hooks ) ) {
				continue;
			}

			foreach ( $hooks as $hook => $schedules ) {
				// Skip protected hooks early.
				if ( in_array( $hook, $protected_hooks, true ) || ! is_array( $schedules ) ) {
					continue;
				}

				foreach ( $schedules as $key => $info ) {
					if ( ! is_array( $info ) || ! isset( $info['args'] ) ) {
						continue;
					}

					// Action Scheduler stores arguments as JSON: keep events with
					// object or very long arguments in WP Cron, where they still run.
					if ( ! $this->can_store_args( $info['args'] ) ) {
						continue;
					}

					$args = $info['args'];

					if ( ! empty( $info['schedule'] ) && ! empty( $info['interval'] ) ) {
						// Recurring event. Only a recurring action counts as already
						// migrated: a pending single action with the same hook and
						// arguments must not make the recurring event disappear.
						$migrated = $this->has_recurring_action( $hook, $args )
							|| $this->set_recurring_action( (int) $timestamp, (int) $info['interval'], $hook, $args );
					} else {
						// One-time event.
						$migrated = ! empty( $this->get_next_action_by_data( $hook, $args, (int) $timestamp ) )
							|| $this->set_single_action( (int) $timestamp, $hook, $args );
					}

					if ( $migrated ) {
						unset( $crons[ $timestamp ][ $hook ][ $key ] );
						$changed = true;
					}
				}

				if ( empty( $crons[ $timestamp ][ $hook ] ) ) {
					unset( $crons[ $timestamp ][ $hook ] );
				}
			}

			if ( empty( $crons[ $timestamp ] ) ) {
				unset( $crons[ $timestamp ] );
			}
		}

		if ( $changed ) {
			_set_cron_array( $crons );
		}
	}

	/**
	 * Re-Generate crons.
	 *
	 * Moves every pending action of this plugin back to WP Cron when the plugin
	 * is deactivated. Uses the Action Scheduler API instead of a raw SQL query,
	 * so it works with every Action Scheduler data store.
	 */
	public function regenerate_crons() {
		if ( ! $this->is_as_ready() ) {
			return;
		}

		$action_ids = $this->get_next_actions( [
			'per_page' => -1,
			'orderby'  => 'none',
		] );

		if ( empty( $action_ids ) ) {
			return;
		}

		$crons = _get_cron_array();
		if ( ! is_array( $crons ) ) {
			$crons = [];
		}

		$moved = [];

		foreach ( $action_ids as $action_id ) {
			$action = $this->get_action( $action_id );
			if ( ! $action || ! $action->get_hook() ) {
				continue;
			}

			$schedule = $action->get_schedule();
			$date     = $schedule ? $schedule->get_date() : null;
			if ( ! $date ) {
				continue;
			}

			$timestamp = (int) $date->getTimestamp();
			$hook      = $action->get_hook();
			$args      = (array) $action->get_args();
			$cron      = [
				'schedule' => false,
				'args'     => $args,
			];

			if ( $schedule->is_recurring() && method_exists( $schedule, 'get_recurrence' ) ) {
				$recurrence = (int) $schedule->get_recurrence();
				$name       = $this->get_schedule_by_interval( $recurrence );

				if ( $recurrence > 0 && $name ) {
					$cron['schedule'] = $name;
					$cron['interval'] = $recurrence;
				}
			}

			$key = md5( serialize( $args ) ); // PHPCS:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
			$crons[ $timestamp ][ $hook ][ $key ] = $cron;
			$moved[] = $action_id;
		}

		if ( empty( $moved ) ) {
			return;
		}

		ksort( $crons, SORT_NUMERIC );

		// Cancel the actions only if WP Cron was saved, so nothing is lost.
		if ( true === _set_cron_array( $crons ) ) {
			foreach ( $moved as $action_id ) {
				$this->cancel_scheduled_action( $action_id );
			}
		}
	}

	/**
	 * Run a callback for every site of the network.
	 *
	 * @param callable $callback Callback.
	 */
	private function for_each_site( $callback ) {
		$site_ids = get_sites(
			[
				'fields' => 'ids',
				'number' => 0,
			]
		);

		foreach ( $site_ids as $site_id ) {
			switch_to_blog( $site_id );
			$callback();
			restore_current_blog();
		}
	}

	/**
	 * Create the Action Scheduler tables of the current site if needed.
	 */
	private function ensure_tables() {
		if ( ! $this->is_as_ready() || ! ( \ActionScheduler::store() instanceof \ActionScheduler_DBStore ) ) {
			return;
		}

		( new \ActionScheduler_StoreSchema() )->register_tables();
		( new \ActionScheduler_LoggerSchema() )->register_tables();
	}

	/**
	 * Whether the Action Scheduler tables exist on the current site.
	 *
	 * @return bool
	 */
	private function tables_exist() {
		global $wpdb;

		if ( ! $this->is_as_ready() ) {
			return false;
		}

		if ( ! ( \ActionScheduler::store() instanceof \ActionScheduler_DBStore ) ) {
			return true;
		}

		$table = $wpdb->prefix . 'actionscheduler_actions';
		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );

		if ( $found !== $table ) {
			return false;
		}

		// Point the store at this site's tables.
		( new \ActionScheduler_StoreSchema() )->register_tables();

		return true;
	}

	/**
	 * Whether the Action Scheduler API can be used now.
	 *
	 * @return bool
	 */
	private function is_as_ready() {
		return class_exists( 'ActionScheduler' ) && \ActionScheduler::is_initialized();
	}
}