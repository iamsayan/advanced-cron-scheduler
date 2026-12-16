# Troubleshooting

> [!TIP]
> **In short:** most problems come from a queue that does not run often
> enough, or from a task that fails. **Tools → Scheduled Actions** and its
> **Log** column tell you which one it is.

## Tasks are past-due or do not run

Signs: the **Past-due** link on **Tools → Scheduled Actions** shows tasks, or
Action Scheduler shows a "past-due actions found" notice.

Check these in order:

1. **Does WP Cron run?** WP Cron starts the queue runner. If your site has
   few visits, or `DISABLE_WP_CRON` is set in `wp-config.php`, add a real cron
   job. See [WP-CLI](../using/wp-cli.md#run-the-queue-from-a-real-cron-job).
2. **Is the site behind a login or firewall?** Basic authentication, a
   maintenance mode or a firewall can block the background requests WP Cron
   and Action Scheduler make to your own site. Allow requests from your
   server to itself.
3. **Is the queue too slow?** If many tasks are due at once, raise
   **Queue Batch Size** or **Concurrent Batches**. See
   [Performance tuning](../settings/performance-tuning.md).
4. **Does one task block the rest?** Click **In-progress**. A task that stays
   there for a long time may hang. It is marked failed after
   [Timeout](../settings/overview.md#timeout).

To run the queue by hand, click **Run** on a pending task, or run
`wp action-scheduler run`.

## A task failed

1. Go to **Tools → Scheduled Actions** and click **Failed**.
2. Read the message in the **Log** column.

Common messages:

- *"Scheduled action for … will not be executed as no callbacks are
  registered."*: the plugin that created the task is not active any more.
  You can **Cancel** the pending copies.
- A PHP error message: the task's own code failed. Contact the author of the
  plugin that owns the [hook](../getting-started/glossary.md#hook).
- *"action marked as failed after … seconds. Unknown error occurred."*: the
  task ran longer than [Timeout](../settings/overview.md#timeout), or the PHP
  process died. Check your server's error log, then raise the timeout if the
  task is just slow.

## A task runs twice

- **Timeout too short:** a slow task is released and picked up again while it
  still runs. Raise [Timeout](../settings/overview.md#timeout) above your
  slowest task.
- **Hook added to the protected list after activation:** the old copy runs in
  Action Scheduler and a new one in WP Cron. Deactivate and reactivate the
  plugin. See [Events kept in WP Cron](../how-it-works/events-kept-in-wp-cron.md#protected-core-hooks).

## A plugin says its task is not scheduled

Some plugins check their task with `wp_next_scheduled()`. The plugin answers
from Action Scheduler, and falls back to WP Cron. If the task is missing in
both places, the other plugin usually schedules it again on the next page
load. Deactivating and reactivating that plugin also schedules it again.

## Tasks of a deactivated plugin keep failing

The tasks stay in Action Scheduler after their plugin is gone. Cancel them on
**Tools → Scheduled Actions**, or run:

```bash
wp action-scheduler action list --hook=old_plugin_hook --status=pending --format=ids
```

and cancel the IDs with `wp action-scheduler action cancel`.

## The settings page or Tasks link is missing

Both need a user who can manage options, usually an administrator. The
**Tasks** link also needs [Show Admin Bar](../settings/overview.md#show-admin-bar)
turned on.

## "Event schedule does not exist" in the error log

The PHP error log shows lines like `Cron reschedule event error for hook:
action_scheduler_run_queue, Error code: invalid_schedule`. Action Scheduler's
WP Cron event was left behind by an older version of the plugin, which did not
remove it on deactivation. Activate and deactivate the plugin again, or
install [WP Crontrol](https://wordpress.org/plugins/wp-crontrol/) and delete
the `action_scheduler_run_queue` event.

## The plugin turned itself off after activation

Your site is older than WordPress 6.9 or PHP 7.2. See
[Installation](../getting-started/installation.md#what-you-need-first).

## Still stuck?

Ask in the [support forum](https://wordpress.org/support/plugin/migrate-wp-cron-to-action-scheduler/)
and include what you see in the **Log** column. Action Scheduler's
[FAQ](https://actionscheduler.org/faq/) covers more queue problems.

---

**Related:** [FAQ](faq.md) ·
[Performance tuning](../settings/performance-tuning.md) ·
[Scheduled Actions screen](../using/scheduled-actions-screen.md)
