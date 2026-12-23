# How it works

> [!TIP]
> **In short:** while the plugin is active, WP Cron events are stored as
> Action Scheduler actions in the `mwpcac` group, and Action Scheduler runs
> them. Plugins keep using the normal WordPress functions; they do not notice
> the change.

## Where your tasks are stored

| Task | Stored in | Run by |
| --- | --- | --- |
| Most events from WordPress, plugins and themes | Action Scheduler, group `mwpcac` | Action Scheduler's [queue runner](../getting-started/glossary.md#queue-runner) |
| [Protected hooks](events-kept-in-wp-cron.md#protected-core-hooks) such as update checks | WP Cron | WP Cron |
| Events Action Scheduler cannot store safely | WP Cron | WP Cron |
| Action Scheduler's own queue runner event (`action_scheduler_run_queue`) | WP Cron | WP Cron |

## What happens when a plugin schedules a task

Plugins schedule tasks with WordPress functions such as
`wp_schedule_event()`. This plugin catches those calls and creates an
[action](../getting-started/glossary.md#action) instead.

- **One-time task:** the plugin creates a single action. Like WordPress, it
  skips the task when the same task is already scheduled within 10 minutes.
- **Repeating task:** the plugin creates a recurring action with the same
  interval, for example every 3600 seconds for "hourly". It skips the task
  when the same repeating task already exists.
- **Checking, removing or clearing a task:** `wp_next_scheduled()`,
  `wp_unschedule_event()`, `wp_clear_scheduled_hook()` and
  `wp_unschedule_hook()` work on the actions. They also find and remove
  copies of the task that are still in WP Cron.

Developers can read the exact behavior in
[WP Cron functions](../developers/cron-functions.md).

## Who runs the tasks

Action Scheduler runs due actions, not `wp-cron.php`:

1. WP Cron starts Action Scheduler's queue runner about once a minute.
2. The queue runner takes a [batch](../getting-started/glossary.md#batch) of
   due actions and runs them one by one.
3. It writes a log entry for each action: started, completed or failed.

Because the queue runner itself starts from WP Cron, your site still needs
visits or a real cron job. See
[Run the queue from a real cron job](../using/wp-cli.md#run-the-queue-from-a-real-cron-job).

## Tasks scheduled very early

Action Scheduler is ready when WordPress fires `init`. Some plugins schedule
tasks earlier. The plugin remembers those calls and replays them, in order,
as soon as Action Scheduler is ready.

Some plugins, such as Advanced Custom Fields, schedule a task while WordPress
is still loading them. To catch those calls too, this plugin keeps itself at
the top of WordPress's list of active plugins, so it loads before the others.
After an update from an older version, the order changes the next time someone
opens the admin area.

If a plugin still loads earlier, it can add a second copy of a repeating task
to WP Cron. The first time, WP Cron runs that copy once and removes it. If the
copy comes back, the task moves to WP Cron and stays there, so the other plugin
finds it and adds no more copies. The task then runs on its normal schedule.

## When a repeating task runs next

After a repeating action runs, Action Scheduler plans the next run one
interval after the moment it ran. Example: an hourly task that was due at
10:00 but ran at 10:20 runs next at about 11:20. A run that is late moves the
later runs too.

Action Scheduler plans that next run after the task finishes, while WP Cron
plans it before the task starts. A task that stops itself from inside its
own code (with `wp_clear_scheduled_hook()`, `wp_unschedule_hook()` or
`wp_unschedule_event()`) still stops: the plugin cancels the next run as soon
as Action Scheduler creates it.

---

**Related:** [Activation and deactivation](activation-and-deactivation.md) ·
[Events kept in WP Cron](events-kept-in-wp-cron.md) ·
[Scheduled Actions screen](../using/scheduled-actions-screen.md)
