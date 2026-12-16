# Activation and deactivation

> [!TIP]
> **In short:** activating the plugin moves your WP Cron events to Action
> Scheduler. Deactivating it moves the pending ones back to WP Cron. You can
> turn the plugin on and off without losing scheduled tasks.

## When you activate the plugin

The plugin goes through every event in WP Cron:

1. It skips [protected hooks](events-kept-in-wp-cron.md#protected-core-hooks).
2. It skips events whose arguments Action Scheduler cannot store safely. See
   [Events kept in WP Cron](events-kept-in-wp-cron.md#events-with-special-arguments).
3. For every other event, it creates the matching action in the `mwpcac`
   group. Repeating events keep their interval.
4. Only after the action is saved, it removes the event from WP Cron.

If the same task already exists in Action Scheduler, the plugin does not add
it again. It only removes the WP Cron copy, so the task does not run twice.
For a repeating event, only a repeating action counts: a one-time action with
the same hook and arguments does not replace it.

If Action Scheduler cannot save an action, the event stays in WP Cron and
keeps running there.

## When you deactivate the plugin

1. The plugin collects every pending action in the `mwpcac` group.
2. It adds each one back to WP Cron with the same time and arguments.
   Repeating actions get back the WP Cron schedule with the same interval,
   for example "hourly".
3. After WP Cron is saved, it cancels those actions in Action Scheduler.

> [!NOTE]
> A repeating action whose interval matches no WP Cron schedule comes back as
> a one-time event. This happens when the plugin that added the custom
> schedule is not active any more.

The plugin also removes Action Scheduler's own WP Cron event,
`action_scheduler_run_queue`. Its "Every minute" schedule disappears with the
plugin, and WordPress would log `Event schedule does not exist` for it on every
WP Cron run. If another plugin, such as WooCommerce, still uses Action
Scheduler, that plugin adds the event again on the next page load.

The plugin also stops catching WP Cron calls for the rest of that request.
So plugins you deactivate at the same time (with **Bulk actions →
Deactivate**) clean up their own WP Cron events normally.

Deactivation keeps your settings. It resets the rating and donation notices.

## Activating or deactivating with WP-CLI

`wp plugin activate migrate-wp-cron-to-action-scheduler` and
`wp plugin deactivate migrate-wp-cron-to-action-scheduler` work the same way
as the **Plugins** screen. Events move in both directions.

## Updating the plugin

Updates do not move events. Your actions stay in Action Scheduler.

> [!TIP]
> If something does not work after an update, deactivate and reactivate the
> plugin. This moves every task back to WP Cron and then into Action
> Scheduler again.

## Deleting the plugin

When you delete the plugin on the **Plugins** screen, WordPress first
deactivates it, so your events are back in WP Cron. Deleting then removes the
plugin's settings and notice data. See
[Data reference](../developers/data-reference.md#what-is-removed).

Action Scheduler keeps its own tables and the logs of finished actions, in
case another plugin uses Action Scheduler.

---

**Related:** [How it works](overview.md) ·
[Multisite](multisite.md) ·
[Troubleshooting](../help/troubleshooting.md)
