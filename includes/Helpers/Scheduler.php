<?php
/**
 * Action Scheduler functions.
 *
 * @since      1.0.6
 * @package    Advanced Cron Scheduler
 * @subpackage ACSWP\Plugin\Helpers
 * @author     Sayan Datta <iamsayan@protonmail.com>
 */

namespace ACSWP\Plugin\Helpers;

use ACSWP\Plugin\Helpers\Hooker;

defined( 'ABSPATH' ) || exit;

/**
 * Action Scheduler Class
 */
trait Scheduler
{
	use Hooker;

	/**
	 * Create the recurring action event.
	 *
	 * @param  integer $timestamp            Timestamp.
	 * @param  integer $interval_in_seconds  Interval in Seconds.
	 * @param  string  $hook                 Action Hook.
	 * @param  array   $args                 Parameters.
	 * @param  string  $group                Group Name.
	 * @return string
	 */
	protected function set_recurring_action( $timestamp, $interval_in_seconds, $hook, $args = [], $group = 'mwpcac' ) {
		$unique = $this->is_unique_action();
		$action_id = \as_schedule_recurring_action( $timestamp, $interval_in_seconds, $hook, $args, $group, $unique ); // @phpstan-ignore-line

		return $action_id;
	}

	/**
	 * Create the single action event.
	 *
	 * @param  integer $timestamp  Timestamp.
	 * @param  string  $hook       Hook.
	 * @param  array   $arg        Parameter.
	 * @param  string  $group      Group Name.
	 * @return string
	 */
	protected function set_single_action( $timestamp, $hook, $args = [], $group = 'mwpcac' ) {
		$unique = $this->is_unique_action();
		$action_id = \as_schedule_single_action( $timestamp, $hook, $args, $group, $unique ); // @phpstan-ignore-line

		return $action_id;
	}

	/**
	 * Whether new actions should be created as unique actions.
	 *
	 * Reads the "Enable Unique Actions" setting. Older versions read a
	 * non-existent `acswp_unique_action` option, so the setting had no effect.
	 *
	 * @return bool
	 */
	protected function is_unique_action() {
		$settings = get_option( 'acswp_settings', [] );
		$enabled  = is_array( $settings ) && ! empty( $settings['unique_action'] );

		return (bool) $this->do_filter( 'unique_action', $enabled );
	}

	/**
	 * Whether Action Scheduler can store these event arguments without
	 * changing them.
	 *
	 * Action Scheduler saves arguments as JSON (WP Cron uses PHP serialize), so
	 * objects would come back as arrays and break the callback, and arguments
	 * longer than 8000 characters are rejected. Such events stay in WP Cron.
	 *
	 * @param mixed $args Event arguments.
	 * @return bool
	 */
	protected function can_store_args( $args ) {
		if ( ! is_array( $args ) || ! $this->is_json_safe( $args ) ) {
			return false;
		}

		$json = \wp_json_encode( $args );

		return false !== $json && strlen( $json ) <= 8000;
	}

	/**
	 * Whether a value only holds scalars, null and arrays.
	 *
	 * @param mixed $value Value to check.
	 * @return bool
	 */
	private function is_json_safe( $value ) {
		if ( is_array( $value ) ) {
			foreach ( $value as $item ) {
				if ( ! $this->is_json_safe( $item ) ) {
					return false;
				}
			}

			return true;
		}

		return null === $value || is_scalar( $value );
	}

	/**
	 * Cancel pending actions of this plugin's group.
	 *
	 * @param  string     $hook Action Hook.
	 * @param  array|null $args Arguments to match exactly, or null for any arguments.
	 * @return int Number of cancelled actions.
	 */
	protected function cancel_actions( $hook, $args = null ) {
		$query = [
			'hook'     => $hook,
			'status'   => \ActionScheduler_Store::STATUS_PENDING,
			'group'    => 'mwpcac',
			'per_page' => -1,
			'orderby'  => 'none',
		];

		if ( null !== $args ) {
			$query['args'] = (array) $args;
		}

		$action_ids = \as_get_scheduled_actions( $query, 'ids' ); // @phpstan-ignore-line
		$count      = 0;

		foreach ( (array) $action_ids as $action_id ) {
			try {
				\ActionScheduler::store()->cancel_action( $action_id );
				++$count;
			} catch ( \Exception $e ) {
				continue;
			}
		}

		return $count;
	}

	/**
	 * Unschedule all action events.
	 *
	 * @param  string  $hook       Hook.
	 * @param  array   $arg        Parameter.
	 * @param  string  $group      Group Name.
	 */
	protected function unschedule_all_actions( $hook, $args = [], $group = 'mwpcac' ) {
		\as_unschedule_all_actions( $hook, $args, $group ); // @phpstan-ignore-line
	}

	/**
	 * Unschedule last action event.
	 *
	 * @param  string  $hook       Hook.
	 * @param  array   $arg        Parameter.
	 * @param  string  $group      Group Name.
	 */
	protected function unschedule_last_action( $hook, $args = [], $group = 'mwpcac' ) {
		\as_unschedule_action( $hook, $args, $group ); // @phpstan-ignore-line
	}

	/**
	 * Net next scheduled action.
	 *
	 * @param  string  $hook   Action Hook.
	 * @param  array   $args   Parameters.
	 * @param  string  $group  Group Name.
	 * @return null|string
	 */
	protected function get_next_action( $hook, $args = [], $group = 'mwpcac' ) {
		return \as_next_scheduled_action( $hook, $args, $group ); // @phpstan-ignore-line
	}

	/**
	 * Check if next action is exists.
	 *
	 * @param  string  $hook   Action Hook.
	 * @param  array   $args   Parameters.
	 * @param  string  $group  Group Name.
	 * @return null|string
	 */
	protected function has_next_action( $hook, $args = [], $group = 'mwpcac' ) {
		if ( ! function_exists( 'as_has_scheduled_action' ) ) {
			return \boolval( $this->get_next_action( $hook, $args, $group ) );  // @phpstan-ignore-line
		}
		return \as_has_scheduled_action( $hook, $args, $group ); // @phpstan-ignore-line
	}

	/**
	 * Get next scheduled actions
	 *
	 * @param  array   $args   Parameters.
	 * @return array
	 */
	protected function get_next_actions( $args, $return_format = 'ids' ) {
		$args = \wp_parse_args( $args, [
			'status'       => \ActionScheduler_Store::STATUS_PENDING,
			'per_page'     => 1,
			'orderby'      => 'date',
			'order'        => 'ASC',
			'group'        => 'mwpcac',
			'date_compare' => '=',
		] );

		return \as_get_scheduled_actions( $args, $return_format ); // @phpstan-ignore-line
	}

	/**
	 * Whether a pending or running recurring action with this hook and
	 * arguments exists. Single actions with the same data do not block a new
	 * recurring event, like in WordPress core.
	 *
	 * @param string $hook       Action hook.
	 * @param array  $args       Arguments.
	 * @param int    $exclude_id Action ID to ignore.
	 * @return bool
	 */
	protected function has_recurring_action( $hook, $args, $exclude_id = 0 ) {
	    $ids = $this->get_next_actions( [
	        'hook'     => $hook,
	        'args'     => $args,
	        'status'   => [ \ActionScheduler_Store::STATUS_PENDING, \ActionScheduler_Store::STATUS_RUNNING ],
	        'per_page' => -1,
	        'orderby'  => 'none',
	    ] );

	    foreach ( (array) $ids as $action_id ) {
	        if ( (int) $action_id === (int) $exclude_id ) {
	            continue;
	        }

	        $schedule = $this->get_action_schedule( $action_id );
	        if ( $schedule && $schedule->is_recurring() ) {
	            return true;
	        }
	    }

	    return false;
	}

	/**
	 * Cancel the pending recurring actions with this hook and arguments.
	 * Single actions with the same data are kept.
	 *
	 * @param string $hook Action hook.
	 * @param array  $args Arguments.
	 */
	protected function cancel_recurring_actions( $hook, $args ) {
		$ids = $this->get_next_actions( [
			'hook'     => $hook,
			'args'     => $args,
			'per_page' => -1,
			'orderby'  => 'none',
		] );

		foreach ( (array) $ids as $action_id ) {
			$schedule = $this->get_action_schedule( $action_id );
			if ( ! $schedule || ! $schedule->is_recurring() ) {
				continue;
			}

			try {
				\ActionScheduler::store()->cancel_action( $action_id );
			} catch ( \Exception $e ) {
				continue;
			}
		}
	}

	/**
	 * Get the schedule of an action.
	 *
	 * @param int $action_id Action ID.
	 * @return \ActionScheduler_Schedule|false
	 */
	private function get_action_schedule( $action_id ) {
		$action = \ActionScheduler::store()->fetch_action( $action_id );

		return $action ? $action->get_schedule() : false;
	}

	/**
	 * Get next scheduled actions by data
	 *
	 * @param  string  $hook   Action Hook.
	 * @param  array   $args   Parameters.
	 * @param  string  $group  Group Name.
	 * @return array
	 */
	protected function get_next_action_by_data( $hook, $args, $timestamp ) {
		$actions = $this->get_next_actions( [
			'hook' => $hook,
			'args' => $args,
			'date' => (int) $timestamp,
		] );

		return $actions;
	}
}