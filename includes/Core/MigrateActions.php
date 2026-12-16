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
        $this->action( 'acswp/plugin_activate', 'migrate_old_crons' );
        $this->action( 'acswp/plugin_deactivate', 'regenerate_crons' );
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

					$args = (array) $info['args'];

					if ( ! empty( $info['schedule'] ) && ! empty( $info['interval'] ) ) {
						// Recurring event.
						$migrated = $this->has_next_action( $hook, $args )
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
	 * Whether the Action Scheduler API can be used now.
	 *
	 * @return bool
	 */
	private function is_as_ready() {
		return class_exists( 'ActionScheduler' ) && \ActionScheduler::is_initialized();
	}
}