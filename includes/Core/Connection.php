<?php
/**
 * Connects WP Cron functions to Action Scheduler.
 *
 * WP Cron events (except protected core hooks) are stored as Action Scheduler
 * actions in the `mwpcac` group and are run by the Action Scheduler queue
 * runner, not by wp-cron.php.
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
 * Connection class.
 */
class Connection
{
	use HelperFunctions;
    use Scheduler;

    /**
	 * List of Events.
	 *
	 * @var array
	 */
    protected $events = [];

    /**
     * The recurring action of this plugin that is running in this request.
     *
     * @var array|null {
     *     @type int    $id        Action ID.
     *     @type string $hook      Action hook.
     *     @type string $args      Arguments as JSON.
     *     @type int    $timestamp Scheduled time.
     *     @type bool   $stop      Whether its callback unscheduled it.
     *     @type bool   $done      Whether its callback has returned.
     * }
     */
    protected $running = null;

	/**
	 * Register functions.
	 */
	public function register() {
		$this->filter( 'pre_schedule_event', 'pre_schedule_event', 10, 2 );
		$this->filter( 'pre_reschedule_event', 'pre_reschedule_event', 10, 2 );
		$this->filter( 'pre_unschedule_event', 'pre_unschedule_event', 10, 4 );
		$this->filter( 'pre_unschedule_hook', 'pre_unschedule_hook', 10, 2 );
		$this->filter( 'pre_clear_scheduled_hook', 'pre_clear_scheduled_hook', 10, 3 );
		$this->filter( 'pre_get_scheduled_event', 'pre_get_scheduled_event', 10, 4 );
        $this->action( 'action_scheduler_init', 'register_crons' );
        $this->action( 'action_scheduler_begin_execute', 'begin_execute' );
        $this->action( 'action_scheduler_after_execute', 'end_execute' );
        $this->action( 'action_scheduler_failed_execution', 'end_execute' );
        $this->action( 'action_scheduler_stored_action', 'stored_action' );
        // Runs after MigrateActions::regenerate_crons() (priority 10).
        $this->action( 'acswp/plugin_deactivate', 'disconnect', 20 );
	}

	/**
     * Schedule an event.
     *
     * @param null|bool $pre   Value to return instead. Default null to continue adding the event.
     * @param stdClass  $event {
     *     An object containing an event's data.
     *
     *     @type string       $hook      Action hook to execute when the event is run.
     *     @type int          $timestamp Unix timestamp (UTC) for when to next run the event.
     *     @type string|false $schedule  How often the event should subsequently recur.
     *     @type array        $args      Array containing each separate argument to pass to the hook's callback function.
     *     @type int          $interval  The interval time in seconds for the schedule. Only present for recurring events.
     * }
     * @return null|bool True if event successfully scheduled. False for failure.
     */
    public function pre_schedule_event( $pre, $event ) {
        // Allow other filters to do their thing.
    	if ( $pre !== null ) {
    		return $pre;
    	}

        // Protected hooks, and events Action Scheduler cannot store safely
        // (object arguments, very long arguments), stay in WP Cron.
        if ( ! $this->is_managed( $event->hook, $event->args ) ) {
            return null;
        }

        // A plugin that loads before this one looks for this event in WP Cron.
        if ( false !== $event->schedule && $this->is_kept_in_wp_cron( $event->hook, $event->args ) ) {
            return null;
        }

        if ( ! $this->is_as_initialized() ) {
            // Action Scheduler is not ready yet: remember the event and schedule
            // it on `action_scheduler_init`. Key by hook, arguments and schedule
            // so that events sharing a hook do not overwrite each other.
            $key = 'schedule_' . md5( serialize( [ $event->hook, $event->args, $event->schedule, false === $event->schedule ? $event->timestamp : 0 ] ) ); // PHPCS:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
            $this->events[ $key ] = [ 'schedule', $event ];

    		return false;
    	}

        $timestamp = (int) $event->timestamp;
        
        if ( $event->schedule === false ) {
            // Search ten minute range to test for duplicate events.
    	    if ( $timestamp < time() + 10 * MINUTE_IN_SECONDS ) {
    	    	$min_timestamp = 0;
    	    } else {
    	    	$min_timestamp = $timestamp - 10 * MINUTE_IN_SECONDS;
    	    }
    
    	    if ( $timestamp < time() ) {
    	    	$max_timestamp = time() + 10 * MINUTE_IN_SECONDS;
    	    } else {
    	    	$max_timestamp = $timestamp + 10 * MINUTE_IN_SECONDS;
    	    }
    
            /**
             * Check for a duplicated event, like WordPress core does.
             *
             * Don't schedule an event if there's already an identical event
             * within 10 minutes. Every pending action in the window counts,
             * not only the next one.
             */
            if ( $this->has_action_between( $event->hook, $event->args, $min_timestamp, $max_timestamp ) ) {
                return false;
            }
    
            /** This filter is documented in wordpress/wp-includes/cron.php */
    	    $event = apply_filters( 'schedule_event', $event );

            // A plugin has cancelled the event.
            if ( ! $event ) {
                return false;
            }

            return (bool) $this->set_single_action( (int) $event->timestamp, $event->hook, $event->args );
        }

        // A recurring event with the same hook and arguments already exists.
        if ( $this->has_recurring_action( $event->hook, $event->args, $this->stopped_action_id() ) ) {
            return false;
        }

        /** This filter is documented in wordpress/wp-includes/cron.php */
        $event = apply_filters( 'schedule_event', $event );

        // A plugin has cancelled the event, or the schedule has no valid interval.
        if ( ! $event || empty( $event->interval ) || (int) $event->interval <= 0 ) {
            return false;
        }

        return (bool) $this->set_recurring_action( (int) $event->timestamp, (int) $event->interval, $event->hook, $event->args );
    }

    /**
     * Reschedules a recurring event.
     *
     * @param null|bool $pre   Value to return instead. Default null to continue adding the event.
     * @param stdClass  $event {
     *     An object containing an event's data.
     *
     *     @type string       $hook      Action hook to execute when the event is run.
     *     @type int          $timestamp Unix timestamp (UTC) for when to next run the event.
     *     @type string|false $schedule  How often the event should subsequently recur.
     *     @type array        $args      Array containing each separate argument to pass to the hook's callback function.
     *     @type int          $interval  The interval time in seconds for the schedule. Only present for recurring events.
     * }
     * @return null|bool True if event successfully rescheduled. False for failure.
     */
    public function pre_reschedule_event( $pre, $event ) {
        // Allow other filters to do their thing.
        if ( $pre !== null ) {
            return $pre;
        }

        if ( ! $this->is_managed( $event->hook, $event->args ) || ! $this->is_as_initialized() ) {
            // WordPress core handles it; wp_schedule_event() comes back here.
            return null;
        }

        $interval = isset( $event->interval ) ? (int) $event->interval : 0;
        if ( $interval <= 0 ) {
            return false;
        }

        $job = $this->get_next_action_by_data( $event->hook, $event->args, $event->timestamp );
    
        if ( empty( $job ) ) {
            // An extra copy in WP Cron of an event that is already in Action
            // Scheduler, added by a plugin that loaded before this one.
            if ( $this->has_recurring_action( $event->hook, $event->args ) ) {
                return $this->handle_extra_copy( $event, $interval );
            }

            // Not in Action Scheduler: let WordPress core reschedule it.
            return null;
        }

        $this->cancel_scheduled_action( $job[0] );

        return (bool) \wp_schedule_event( $this->get_next_run( (int) $event->timestamp, $interval ), $event->schedule, $event->hook, $event->args );
    }

    /**
     * Next run of a recurring event, calculated like WordPress core does.
     *
     * @param int $timestamp Time of the current run.
     * @param int $interval  Interval in seconds.
     * @return int
     */
    private function get_next_run( $timestamp, $interval ) {
        $now = time();

        if ( $timestamp >= $now ) {
            return $now + $interval;
        }

        return $now + ( $interval - ( ( $now - $timestamp ) % $interval ) );
    }

    /**
     * Handle a due WP Cron copy of a recurring event that is also in Action
     * Scheduler.
     *
     * The first copy may be left over from before this plugin loaded first, so
     * it is only removed. If it comes back, a plugin that loads before this one
     * (network activated or must-use) adds it whenever WP Cron does not have
     * it. The event then moves to WP Cron, where that plugin finds it.
     *
     * @param object $event    Event object.
     * @param int    $interval Interval in seconds.
     * @return bool True to let WordPress remove the due copy without an error.
     */
    private function handle_extra_copy( $event, $interval ) {
        $events = $this->get_early_events();
        $key    = $this->get_early_event_key( $event->hook, $event->args );

        if ( ! isset( $events[ $key ] ) ) {
            $events[ $key ] = [
                'hook' => $event->hook,
                'keep' => false,
            ];
            update_option( 'acswp_early_events', $events );

            return true;
        }

        if ( ! $events[ $key ]['keep'] ) {
            $events[ $key ]['keep'] = true;
            update_option( 'acswp_early_events', $events );
        }

        // Goes to WP Cron, see pre_schedule_event(). Cancel the actions only
        // when it was saved, so the event is never lost.
        if ( true === \wp_schedule_event( $this->get_next_run( (int) $event->timestamp, $interval ), $event->schedule, $event->hook, $event->args ) ) {
            $this->cancel_recurring_actions( $event->hook, $event->args );
        }

        return true;
    }

    /**
     * Recurring events that plugins loading before this one add to WP Cron.
     *
     * @return array[] Keyed by hook and arguments. `keep` is true when the event stays in WP Cron.
     */
    private function get_early_events() {
        $events = get_option( 'acswp_early_events', [] );

        return is_array( $events ) ? $events : [];
    }

    /**
     * Key of an event in the `acswp_early_events` option.
     *
     * @param string $hook Action hook.
     * @param array  $args Arguments.
     * @return string
     */
    private function get_early_event_key( $hook, $args ) {
        return md5( $hook . \wp_json_encode( $args ) );
    }

    /**
     * Whether a recurring event stays in WP Cron because a plugin that loads
     * before this one looks for it there.
     *
     * @param string $hook Action hook.
     * @param array  $args Arguments.
     * @return bool
     */
    private function is_kept_in_wp_cron( $hook, $args ) {
        $events = $this->get_early_events();
        if ( empty( $events ) ) {
            return false;
        }

        $key = $this->get_early_event_key( $hook, $args );

        return ! empty( $events[ $key ]['keep'] );
    }
    
    /**
     * Unschedule a previously scheduled event.
     *
     * @param null|bool $pre       Value to return instead. Default null to continue unscheduling the event.
     * @param int       $timestamp Timestamp for when to run the event.
     * @param string    $hook      Action hook, the execution of which will be unscheduled.
     * @param array     $args      Arguments to pass to the hook's callback function.
     * @return null|bool True if event successfully unscheduled. False for failure.
     */
    public function pre_unschedule_event( $pre, $timestamp, $hook, $args ) {
        // Allow other filters to do their thing.
    	if ( $pre !== null ) {
    		return $pre;
    	}

        if ( in_array( $hook, $this->get_protected_hooks(), true ) ) {
            return null;
        }

        if ( ! $this->is_as_initialized() ) {
            // Cancel the Action Scheduler copy once it is ready; WordPress core
            // removes any WP Cron copy now.
            $this->events[] = [ 'unschedule_event', [ $timestamp, $hook, $args ] ];

            return null;
        }
    
        $job = $this->get_next_action_by_data( $hook, $args, $timestamp );
    
        if ( ! empty( $job ) ) {
            $this->cancel_scheduled_action( $job[0] );
            $this->remove_wp_cron_events( $hook, $args, $timestamp );

            return true;
        }

        // The running action unschedules itself, as in
        // `wp_unschedule_event( wp_next_scheduled( $hook ), $hook )`.
        if ( $this->stop_running( $hook, $args, (int) $timestamp ) ) {
            return true;
        }

        // Not in Action Scheduler: the event may still be in WP Cron.
    	return null;
    }
    
    /**
     * Unschedules all events attached to the hook, whatever their arguments.
     *
     * @param null|int|false $pre  Value to return instead. Default null to continue unscheduling the hook.
     * @param string         $hook Action hook, the execution of which will be unscheduled.
     * @return null|int Number of events unscheduled.
     */
    public function pre_unschedule_hook( $pre, $hook ) {
        // Allow other filters to do their thing.
    	if ( $pre !== null ) {
    		return $pre;
    	}

        if ( in_array( $hook, $this->get_protected_hooks(), true ) ) {
            return null;
        }

        if ( ! $this->is_as_initialized() ) {
            $this->events[] = [ 'unschedule_hook', [ $hook ] ];

            return null;
        }
    
    	return $this->cancel_actions( $hook, null ) + $this->remove_wp_cron_events( $hook, null ) + (int) $this->stop_running( $hook, null );
    }
    
    /**
     * Unschedules all events attached to the hook with the specified arguments.
     *
     * @param null|int|false $pre  Value to return instead. Default null to continue unscheduling the event.
     * @param string         $hook Action hook, the execution of which will be unscheduled.
     * @param array          $args Arguments to pass to the hook's callback function.
     * @return null|int Number of events unscheduled.
     */
    public function pre_clear_scheduled_hook( $pre, $hook, $args ) {
    	// Allow other filters to do their thing.
    	if ( $pre !== null ) {
    		return $pre;
    	}

        if ( in_array( $hook, $this->get_protected_hooks(), true ) ) {
            return null;
        }

        $args = is_array( $args ) ? $args : [];

        if ( ! $this->is_as_initialized() ) {
            $this->events[] = [ 'clear', [ $hook, $args ] ];

            return null;
        }

    	return $this->cancel_actions( $hook, $args ) + $this->remove_wp_cron_events( $hook, $args ) + (int) $this->stop_running( $hook, $args );
    }
    
    /**
     * Retrieve a scheduled event.
     *
     * Retrieve the full event object for a given event, if no timestamp is specified the next
     * scheduled event is returned.
     *
     * @param null|bool $pre       Value to return instead. Default null to continue retrieving the event.
     * @param string    $hook      Action hook of the event.
     * @param array     $args      Array containing each separate argument to pass to the hook's callback function.
     * @param int|null  $timestamp Unix timestamp (UTC) of the event. Null to retrieve next scheduled event.
     * @return null|false|object The event object. False if the event does not exist. Null to let
     *                           WordPress core look in WP Cron.
     */
    public function pre_get_scheduled_event( $pre, $hook, $args, $timestamp ) {
        // Allow other filters to do their thing.
    	if ( $pre !== null ) {
    		return $pre;
    	}

        if ( in_array( $hook, $this->get_protected_hooks(), true ) || ! $this->is_as_initialized() ) {
            return null;
        }
    
        if ( null !== $timestamp && ! is_numeric( $timestamp ) ) {
            return false;
        }

        $action_id = 0;

        if ( ! $timestamp ) {
            $next = $this->get_next_action( $hook, $args );

            if ( true === $next ) {
                // The action is running right now. Report it as scheduled, so code
                // like `if ( ! wp_next_scheduled() ) wp_schedule_event()` does not
                // create a duplicate recurring event while it runs.
                $running = $this->get_next_actions( [
                    'hook'   => $hook,
                    'args'   => $args,
                    'status' => \ActionScheduler_Store::STATUS_RUNNING,
                ] );

                if ( ! empty( $running ) && (int) $running[0] !== $this->stopped_action_id() ) {
                    $action_id = (int) $running[0];
                    $timestamp = $this->get_action_timestamp( $action_id );
                    if ( ! $timestamp ) {
                        $timestamp = time();
                    }
                }
            } elseif ( is_numeric( $next ) && $next > 0 ) {
                $timestamp = (int) $next;
            }

            // Nothing in Action Scheduler: let WordPress core check WP Cron.
            if ( ! $timestamp ) {
                return null;
            }
        }

        if ( ! $action_id ) {
            $action = $this->get_next_action_by_data( $hook, $args, $timestamp );

            // No action at this timestamp: let WordPress core check WP Cron.
            if ( empty( $action ) ) {
                return null;
            }

            $action_id = (int) $action[0];
        }
       
        $event = (object) array(
            'hook'      => $hook,
            'timestamp' => (int) $timestamp,
            'schedule'  => false,
            'args'      => $args,
        );

        $schedule = $this->get_schedule( $action_id );

        if ( $schedule && $schedule->is_recurring() && method_exists( $schedule, 'get_recurrence' ) ) {
            $recurrence      = (int) $schedule->get_recurrence();
            $event->schedule = $this->get_schedule_by_interval( $recurrence );
            $event->interval = $recurrence;
        }
        
        return $event;
    }

    /**
     * Whether this plugin should store the event in Action Scheduler.
     *
     * @param string $hook Action hook.
     * @param mixed  $args Event arguments.
     * @return bool
     */
    private function is_managed( $hook, $args ) {
        return ! in_array( $hook, $this->get_protected_hooks(), true ) && $this->can_store_args( $args );
    }

    /**
     * Whether a pending action with this hook and arguments is scheduled
     * between two timestamps (both inclusive, like WordPress core).
     *
     * @param string $hook Action hook.
     * @param array  $args Arguments.
     * @param int    $min  Lower timestamp.
     * @param int    $max  Upper timestamp.
     * @return bool
     */
    private function has_action_between( $hook, $args, $min, $max ) {
        $ids = $this->get_next_actions( [
            'hook'         => $hook,
            'args'         => $args,
            'date'         => (int) $min,
            'date_compare' => '>=',
        ] );

        if ( empty( $ids ) ) {
            return false;
        }

        $next = $this->get_action_timestamp( (int) $ids[0] );

        return false !== $next && $next <= $max;
    }

    /**
     * Remove events of a hook that are still stored in WP Cron (for example
     * events that were added before the plugin was active).
     *
     * @param string     $hook      Action hook.
     * @param array|null $args      Arguments to match, or null for any arguments.
     * @param int|null   $timestamp Timestamp to match, or null for any time.
     * @return int Number of removed events.
     */
    private function remove_wp_cron_events( $hook, $args = null, $timestamp = null ) {
        $crons = _get_cron_array();
        if ( empty( $crons ) || ! is_array( $crons ) ) {
            return 0;
        }

        $key   = null === $args ? null : md5( serialize( $args ) ); // PHPCS:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
        $count = 0;

        foreach ( $crons as $time => $hooks ) {
            if ( ( null !== $timestamp && (int) $time !== (int) $timestamp ) || empty( $hooks[ $hook ] ) ) {
                continue;
            }

            foreach ( array_keys( $hooks[ $hook ] ) as $event_key ) {
                if ( null === $key || $key === $event_key ) {
                    unset( $crons[ $time ][ $hook ][ $event_key ] );
                    ++$count;
                }
            }

            if ( empty( $crons[ $time ][ $hook ] ) ) {
                unset( $crons[ $time ][ $hook ] );
            }
            if ( empty( $crons[ $time ] ) ) {
                unset( $crons[ $time ] );
            }
        }

        if ( $count > 0 ) {
            _set_cron_array( $crons );
        }

        return $count;
    }

    /**
     * Get the scheduled timestamp of an action.
     *
     * @param int $action_id Action ID.
     * @return int|false
     */
    private function get_action_timestamp( $action_id ) {
        $schedule = $this->get_schedule( $action_id );
        if ( ! $schedule ) {
            return false;
        }

        $date = $schedule->get_date();

        return $date ? (int) $date->getTimestamp() : false;
    }

    /**
     * Replay the cron calls made before Action Scheduler was ready, in order.
     */
    public function register_crons() {
        $events       = $this->events;
        $this->events = [];

        foreach ( $events as $item ) {
            list( $type, $data ) = $item;

            switch ( $type ) {
                case 'schedule':
                    if ( false === $data->schedule ) {
                        // Before Action Scheduler was ready, wp_next_scheduled() could
                        // only see WP Cron, so code like `if ( ! wp_next_scheduled() )`
                        // asked for this event even if it was already in Action
                        // Scheduler. Skip it when a pending or running one exists, or
                        // a low-traffic site would get a new copy on every page load.
                        if ( $this->get_next_action( $data->hook, $data->args ) ) {
                            break;
                        }

                        // Single events need wp_schedule_single_event(): wp_schedule_event()
                        // rejects a `false` schedule.
                        \wp_schedule_single_event( $data->timestamp, $data->hook, $data->args );
                    } else {
                        \wp_schedule_event( $data->timestamp, $data->schedule, $data->hook, $data->args );
                    }
                    break;
                case 'unschedule_event':
                    \wp_unschedule_event( $data[0], $data[1], $data[2] );
                    break;
                case 'clear':
                    \wp_clear_scheduled_hook( $data[0], $data[1] );
                    break;
                case 'unschedule_hook':
                    \wp_unschedule_hook( $data[0] );
                    break;
            }
        }
    }

    /**
     * Remember the recurring action of this plugin that starts running.
     *
     * @param int $action_id Action ID.
     */
    public function begin_execute( $action_id ) {
        $this->running = null;

        $action = $this->get_action( $action_id );
        if ( ! $action || 'mwpcac' !== $action->get_group() ) {
            return;
        }

        $schedule = $action->get_schedule();
        if ( ! $schedule || ! $schedule->is_recurring() ) {
            return;
        }

        $date = $schedule->get_date();

        $this->running = [
            'id'        => (int) $action_id,
            'hook'      => $action->get_hook(),
            'args'      => \wp_json_encode( $action->get_args() ),
            'timestamp' => $date ? (int) $date->getTimestamp() : 0,
            'stop'      => false,
            'done'      => false,
        ];
    }

    /**
     * The callback of the running action has returned (or failed). Action
     * Scheduler creates the next instance after this.
     */
    public function end_execute() {
        if ( ! empty( $this->running ) ) {
            $this->running['done'] = true;
        }
    }

    /**
     * Mark the running recurring action as stopped when its own callback
     * unschedules it.
     *
     * WP Cron schedules the next run before the callback, so unscheduling the
     * hook inside the callback stops the event. Action Scheduler schedules
     * the next run after the callback, so there is nothing to cancel yet:
     * stored_action() cancels it once it is created.
     *
     * @param string     $hook      Action hook.
     * @param array|null $args      Arguments to match, or null for any arguments.
     * @param int|null   $timestamp Timestamp to match, or null for any time.
     * @return bool Whether the running action matched.
     */
    private function stop_running( $hook, $args, $timestamp = null ) {
        // Only calls made by the callback itself, while it runs.
        if ( empty( $this->running ) || $this->running['stop'] || $this->running['done'] || $hook !== $this->running['hook'] ) {
            return false;
        }

        if ( null !== $args && \wp_json_encode( $args ) !== $this->running['args'] ) {
            return false;
        }

        if ( null !== $timestamp && $timestamp !== $this->running['timestamp'] ) {
            return false;
        }

        $this->running['stop'] = true;

        // With unique actions, Action Scheduler (4.0+) keeps the action's
        // unique key until it is complete, so the callback could not schedule
        // the same event again (for example with a new interval). Cancelling
        // the running action releases the key; Action Scheduler still marks it
        // complete or failed when the callback returns.
        if ( $this->is_unique_action() ) {
            try {
                $this->cancel_scheduled_action( $this->running['id'] );
            } catch ( \Exception $e ) {
                // The action is gone; nothing to release.
                unset( $e );
            }
        }

        return true;
    }

    /**
     * ID of the running action whose callback stopped it, or 0.
     *
     * @return int
     */
    private function stopped_action_id() {
        return ! empty( $this->running ) && $this->running['stop'] ? $this->running['id'] : 0;
    }

    /**
     * Cancel the next instance Action Scheduler creates for a recurring
     * action that was stopped by its own callback.
     *
     * @param int $action_id ID of the action just stored.
     */
    public function stored_action( $action_id ) {
        // Only the action stored after the callback returned is the next
        // instance. Actions the callback stored itself (for example the same
        // event with a new interval) are kept.
        if ( empty( $this->running ) || ! $this->running['stop'] || ! $this->running['done'] || (int) $action_id === $this->running['id'] ) {
            return;
        }

        $action = $this->get_action( $action_id );
        if (
            ! $action
            || 'mwpcac' !== $action->get_group()
            || $action->get_hook() !== $this->running['hook']
            || \wp_json_encode( $action->get_args() ) !== $this->running['args']
            || ! $action->get_schedule()->is_recurring()
        ) {
            return;
        }

        $this->running = null;
        $this->cancel_scheduled_action( $action_id );
    }

    /**
     * Stop sending cron calls to Action Scheduler for the rest of the request
     * once the plugin is being deactivated and the events were moved back to
     * WP Cron. Otherwise plugins deactivated in the same request (bulk
     * deactivate) would clear their events in Action Scheduler only, leaving
     * the WP Cron copies behind.
     */
    public function disconnect() {
        $this->remove_filter( 'pre_schedule_event', 'pre_schedule_event' );
        $this->remove_filter( 'pre_reschedule_event', 'pre_reschedule_event' );
        $this->remove_filter( 'pre_unschedule_event', 'pre_unschedule_event' );
        $this->remove_filter( 'pre_unschedule_hook', 'pre_unschedule_hook' );
        $this->remove_filter( 'pre_clear_scheduled_hook', 'pre_clear_scheduled_hook' );
        $this->remove_filter( 'pre_get_scheduled_event', 'pre_get_scheduled_event' );
        $this->events = [];
    }
}
