# Data reference

> [!TIP]
> **In short:** the options, transient and Action Scheduler group the plugin
> uses, and what deactivation and deletion remove.

## Options

| Option | Content | Autoload |
| --- | --- | --- |
| `acswp_settings` | Array of the [settings](../settings/overview.md). Keys below. | WordPress default |
| `acswp_early_events` | Repeating events that a plugin loading earlier added to WP Cron again. Each has a `hook` and `keep` (`true` when the event stays in WP Cron). | WordPress default |
| `acswp_plugin_installed_time` | Unix time of the first admin page view by an administrator. Used to time the notices. | No |
| `acswp_plugin_dismiss_rating_notice` | `'1'` when the rating notice is hidden. | No |
| `acswp_plugin_no_thanks_rating_notice` | `'1'` after **Nope, maybe later** on the rating notice. | No |
| `acswp_plugin_dismissed_time` | Unix time of **Nope, maybe later** on the rating notice. | No |
| `acswp_plugin_dismiss_donate_notice` | `'1'` when the donation notice is hidden. | No |
| `acswp_plugin_no_thanks_donate_notice` | `'1'` after **Nope, maybe later** on the donation notice. | No |
| `acswp_plugin_dismissed_time_donate` | Unix time of **Nope, maybe later** on the donation notice. | No |

The plugin also changes the order of WordPress's own `active_plugins` option: it
moves itself to the top, so it
[loads before the other plugins](../how-it-works/overview.md#tasks-scheduled-very-early).

### `acswp_settings` keys

Only keys with a value are saved. A missing key means "use the default".

| Key | Type | Values |
| --- | --- | --- |
| `admin_bar` | `int` | `1` when on. |
| `unique_action` | `int` | `1` when on. |
| `disable_past_due_checking` | `int` | `1` when on. |
| `data_retention_period` | `int` | 1 or more. |
| `data_retention_unit` | `string` | `minutes`, `hours`, `days`, `weeks`, `months` or `years`. |
| `queue_batch_size` | `int` | 1 or more. |
| `concurrent_batches` | `int` | 1 or more. |
| `timeout` | `int` | 60 or more (seconds). |
| `time_limit` | `int` | 10 or more (seconds). |

## Transient

| Transient | Content | Lifetime |
| --- | --- | --- |
| `acswp-show-notice-on-activation` | Shows the "Thanks for installing" notice once. | 15 seconds |

## Action Scheduler data

- Actions created by this plugin use the group `mwpcac`.
- They live in Action Scheduler's tables (`{prefix}actionscheduler_actions`,
  `{prefix}actionscheduler_logs`, `{prefix}actionscheduler_groups`,
  `{prefix}actionscheduler_claims`).
- Action Scheduler deletes completed and canceled actions after the
  [Data Retention Period](../settings/overview.md#data-retention-period). It deletes failed actions after 3 months.

## What is removed

| When | What |
| --- | --- |
| Deactivation | Pending `mwpcac` actions are moved back to WP Cron and canceled. The `action_scheduler_run_queue` WP Cron event is removed. The notice options, `acswp_early_events` and `acswp_plugin_installed_time` are deleted. Settings stay. |
| Deletion (uninstall) | All options above, including `acswp_settings`, and the transient. On multisite, on every site. |
| Never | Action Scheduler's tables and logs. Other plugins may use them. |

---

**Related:** [Hooks](hooks.md) ·
[Activation and deactivation](../how-it-works/activation-and-deactivation.md) ·
[Settings reference](../settings/overview.md)
