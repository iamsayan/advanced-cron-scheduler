# Events kept in WP Cron

> [!TIP]
> **In short:** WordPress update checks, the ACF Site Health check and events Action Scheduler cannot
> store safely, stay in WP Cron. They keep running there as before.

## Protected core hooks

These [hooks](../getting-started/glossary.md#hook) always stay in WP Cron:

| Hook | What it does |
| --- | --- |
| `wp_version_check` | Checks for WordPress updates. |
| `wp_update_plugins` | Checks for plugin updates. |
| `wp_update_themes` | Checks for theme updates. |
| `wp_https_detection` | Checks whether the site supports HTTPS. |
| `wp_site_health_scheduled_check` | Runs the weekly Site Health check. |
| `wp_privacy_delete_old_export_files` | Deletes old personal data export files. |
| `wp_update_user_counts` | Updates user counts on large networks. |
| `recovery_mode_clean_expired_keys` | Removes expired recovery mode keys. |
| `wp_scheduled_delete` | Empties the trash after 30 days. |
| `delete_expired_transients` | Deletes expired transients. |
| `wp_scheduled_auto_draft_delete` | Deletes old auto-drafts. |
| `action_scheduler_run_queue` | Starts Action Scheduler's queue runner. This one cannot be removed from the list. |

Developers can change this list with the
[`acswp/protected_hooks`](../developers/hooks.md#acswpprotected_hooks) filter.

> [!CAUTION]
> Add a hook to the list before you activate the plugin. If its events are
> already in Action Scheduler, deactivate and reactivate the plugin after you
> add the filter. Otherwise the old action keeps running in Action Scheduler
> and a new copy runs in WP Cron.

## Events with special arguments

Action Scheduler saves the [arguments](../getting-started/glossary.md#arguments)
of a task as JSON text. WP Cron saves them in PHP's own format. Two kinds of
events would break in Action Scheduler, so they stay in WP Cron:

- Events with an object in their arguments. The object would come back as a
  plain list and the task would fail.
- Events whose arguments are longer than 8000 characters as JSON. Action
  Scheduler refuses them.

The plugin checks this for new events and when you activate it.

## Events added outside the WordPress functions

A few plugins write to the WP Cron list directly instead of using
`wp_schedule_event()`. The plugin does not see those events. They stay in WP
Cron and run there.

`wp_next_scheduled()`, `wp_unschedule_event()`, `wp_clear_scheduled_hook()`
and `wp_unschedule_hook()` still find and remove events left in WP Cron.

## Advanced Custom Fields

ACF can check for its daily event before Advanced Cron Scheduler loads. Keeping
the event in WP Cron lets ACF find it on the next request.

If you upgraded from an earlier version, check for an existing scheduled action
named `acf_update_site_health_data` in the `mwpcac` group. This change does
not cancel existing actions. If you see two schedules, confirm that WP Cron
has the daily event before cancelling the duplicate in Scheduled Actions.

## How to see what is still in WP Cron

The **Scheduled Actions** screen only shows Action Scheduler actions. To see
WP Cron, use WP-CLI:

```bash
wp cron event list
```

Or install a WP Cron viewer plugin such as WP Crontrol.

---

**Related:** [How it works](overview.md) ·
[Hooks](../developers/hooks.md) ·
[FAQ](../help/faq.md)
