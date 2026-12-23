# WP Cron functions

> [!TIP]
> **In short:** while the plugin is active, the WordPress cron functions read
> and write Action Scheduler actions in the `mwpcac` group. This page lists
> what each function does and returns.

The plugin uses the WordPress `pre_*` cron filters (`includes/Core/Connection.php`).
When a filter returns `null`, WordPress core handles the call with WP Cron as
usual.

## When WordPress core handles the call

The plugin returns `null`, so WP Cron is used, when:

- the hook is [protected](../how-it-works/events-kept-in-wp-cron.md#protected-core-hooks);
- the arguments are not JSON-safe: an object or resource anywhere in them, or
  more than 8000 characters as JSON (schedule and reschedule only);
- the action is not found in Action Scheduler (get, unschedule, reschedule),
  so WordPress can look in WP Cron.

## Functions

### `wp_schedule_single_event()`

- Skips the event and returns `false` when a pending action with the same
  hook and arguments is scheduled within 10 minutes, using the same window
  rules as WordPress core.
- Applies the `schedule_event` filter. If it returns a falsy value, returns
  `false`.
- Otherwise creates a single action and returns `true` if it was saved.

### `wp_schedule_event()`

- Returns `false` when a pending or running **recurring** action with the
  same hook and arguments exists. A single action with the same data does not
  block it.
- Applies the `schedule_event` filter. Returns `false` if it returns a falsy
  value or the interval is not positive.
- Otherwise creates a recurring action with the schedule's interval in
  seconds.

### `wp_reschedule_event()`

Cancels the matching action and schedules the next one with
`wp_schedule_event()`, using the same time rules as WordPress core. Returns
`false` when the interval is not positive.

When no action has that time but the same recurring action exists, the event is
an extra copy in WP Cron, added by a plugin that loads earlier. The function
returns `true`, so `wp-cron.php` removes the copy and logs no error. The second
time this happens for the same hook and arguments, the event is saved in WP Cron
and its recurring action is canceled. From then on, `wp_schedule_event()` keeps
that event in WP Cron too. The list of these events is the
[`acswp_early_events`](data-reference.md#options) option.

### `wp_next_scheduled()` / `wp_get_scheduled_event()`

- Without a timestamp: returns the next pending action. If the action is
  running right now, returns that action, so a check such as
  `if ( ! wp_next_scheduled( 'hook' ) )` does not create a duplicate.
- With a timestamp: returns the action at that exact time.
- The event object has `hook`, `timestamp`, `args` and `schedule`. For a
  recurring action, `schedule` is the name of the WP Cron schedule with the
  same interval (or `false` if none matches) and `interval` is set.

### `wp_unschedule_event()`

Cancels the action at that time with those arguments, removes a matching WP
Cron copy, and returns `true`. A recurring action stops for good, as in WP
Cron.

### `wp_clear_scheduled_hook()`

Cancels every pending action with that hook and exactly those arguments, and
removes matching WP Cron copies. Returns the number removed.

### `wp_unschedule_hook()`

Cancels every pending action with that hook, whatever its arguments, and
removes WP Cron copies. Returns the number removed.

## Calls made before Action Scheduler is ready

Action Scheduler is ready on `action_scheduler_init` (during `init`). Earlier:

- `wp_schedule_event()` / `wp_schedule_single_event()` return `false`. The
  plugin stores the event and schedules it on `action_scheduler_init`. A
  stored one-time event is skipped if a pending or running action with the
  same hook and arguments already exists, because the caller could not see it
  with `wp_next_scheduled()`.
- `wp_unschedule_event()`, `wp_clear_scheduled_hook()` and
  `wp_unschedule_hook()` are handled by WordPress core for WP Cron, and the
  plugin repeats them for Action Scheduler on `action_scheduler_init`.
- `wp_next_scheduled()` only sees WP Cron.

All stored calls run in the order they were made.

## Arguments

Action Scheduler stores arguments as JSON and passes them to the callback
with `array_values()`, so callbacks receive them in order, by position. Keep
arguments to scalars and arrays.

## A repeating event that stops itself

WP Cron schedules the next run of a repeating event before its callback runs,
so a callback can stop the event with `wp_clear_scheduled_hook()`,
`wp_unschedule_hook()` or `wp_unschedule_event( wp_next_scheduled( $hook ),
$hook )`. Action Scheduler creates the next run after the callback. To keep
the WP Cron behavior, the plugin:

- counts such a call from inside the running callback as a stop, and returns
  `1` (or `true`) for it;
- returns `false` from `wp_next_scheduled()` for the stopped action for the
  rest of the callback;
- lets the callback schedule the same event again, for example with a new
  interval;
- cancels the next run when Action Scheduler creates it after the callback,
  also when the callback failed.

The canceled next run shows as **Canceled** on the Scheduled Actions screen.

With [Enable Unique Actions](../settings/overview.md#enable-unique-actions)
on, Action Scheduler keeps the running action's unique key until it finishes.
The plugin then also cancels the running action when its callback stops it, so
the callback can schedule the same event again. Its log shows "action
canceled" followed by "action complete" (or "action complete via …").

## Running the events

The plugin does not hook `pre_get_ready_cron_jobs`. `wp-cron.php` runs only
the events left in WP Cron; Action Scheduler's queue runner runs the actions.

---

**Related:** [Hooks](hooks.md) ·
[How it works](../how-it-works/overview.md) ·
[Data reference](data-reference.md)
