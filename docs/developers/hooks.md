# Hooks reference

> [!TIP]
> **In short:** every action and filter Advanced Cron Scheduler runs, and the
> Action Scheduler filters it sets. Use them in a small custom plugin or a
> must-use plugin.

## Naming

All plugin hooks start with `acswp/`. Inside the plugin, `$this->do_filter(
'name', … )` and `$this->do_action( 'name', … )` (the `Hooker` trait) add the
prefix, so `do_filter( 'protected_hooks', … )` is the filter
`acswp/protected_hooks`.

> [!IMPORTANT]
> Some filters run while plugins load, or during activation. Add those
> callbacks in a [must-use plugin](https://developer.wordpress.org/advanced-administration/plugins/mu-plugins/)
> so they are in place early. A theme's `functions.php` loads too late for
> activation.

## Actions

### `acswp/loaded`

Runs once the plugin has loaded its classes, while plugins load. Not run when
the WordPress or PHP version is too old. The plugin loads before the other
plugins, so add this callback in a must-use plugin. In a normal plugin, use
`plugins_loaded` and check `function_exists( 'acswp' )`.

```php
add_action( 'acswp/loaded', function () {
	// The plugin is active and ready.
} );
```

### `acswp/plugin_activate`

Runs when the plugin is activated, after the activation notice is set. The
plugin moves WP Cron events to Action Scheduler on this hook (priority 10).

| Parameter | Type | Description |
| --- | --- | --- |
| `$network_wide` | `bool` | `true` for a network activation on multisite. |

### `acswp/plugin_deactivate`

Runs when the plugin is deactivated. At priority 10 the plugin moves the
pending actions back to WP Cron; at priority 20 it stops handling WP Cron
calls for the rest of the request.

| Parameter | Type | Description |
| --- | --- | --- |
| `$network_wide` | `bool` | `true` for a network deactivation on multisite. |

## Filters

### `acswp/protected_hooks`

The hooks that stay in WP Cron. Runs every time a WP Cron function is called,
and during activation. `action_scheduler_run_queue` is always added after the
filter.

| Parameter | Type | Description |
| --- | --- | --- |
| `$hooks` | `string[]` | Hook names. See [the default list](../how-it-works/events-kept-in-wp-cron.md#protected-core-hooks). |

```php
add_filter( 'acswp/protected_hooks', function ( $hooks ) {
	$hooks[] = 'my_plugin_time_critical_task';
	return $hooks;
} );
```

> [!CAUTION]
> Add the filter in a must-use plugin before you activate Advanced Cron
> Scheduler. If the hook is already in Action Scheduler, deactivate and
> reactivate the plugin after adding it.

### `acswp/unique_action`

Whether new actions are created as unique actions. Runs each time the plugin
creates an action.

| Parameter | Type | Description |
| --- | --- | --- |
| `$unique` | `bool` | The [Enable Unique Actions](../settings/overview.md#enable-unique-actions) setting. |

Action Scheduler then refuses a new action when an action with the same hook
and arguments is pending or running in the `mwpcac` group.

### `acswp/show_admin_bar_item`

Whether to add the **Tasks** link to the admin bar. Only runs for users who
can manage options.

| Parameter | Type | Description |
| --- | --- | --- |
| `$show` | `mixed` | The [Show Admin Bar](../settings/overview.md#show-admin-bar) setting (`1` or `null`). Cast to `bool`. |

### `acswp/show_tasks_menu`

Whether to add **Tools → Scheduled Actions** again when another plugin has
hidden it. Return `false` to leave the menu item hidden. The screen still
opens from the plugin's links.

| Parameter | Type | Description |
| --- | --- | --- |
| `$show` | `bool` | Default `true`. |

```php
add_filter( 'acswp/show_tasks_menu', '__return_false' );
```

### `acswp/hide_sticky_rating_notice`

Return `true` to never show the rating notice.

| Parameter | Type | Description |
| --- | --- | --- |
| `$hide` | `bool` | Default `false`. |

### `acswp/hide_sticky_donate_notice`

Return `true` to never show the donation notice.

| Parameter | Type | Description |
| --- | --- | --- |
| `$hide` | `bool` | Default `false`. |

## Action Scheduler filters the plugin sets

The plugin applies its settings through these Action Scheduler filters. To
override a value in code, add your callback with a higher priority than the
one shown.

| Filter | Priority | Setting | Behavior when the setting is empty |
| --- | --- | --- | --- |
| `action_scheduler_check_pastdue_actions` | 100 | [Disable Past-Due Checking](../settings/overview.md#disable-past-due-checking) | Unchanged. |
| `action_scheduler_retention_period` | 100 | [Data Retention Period](../settings/overview.md#data-retention-period) | Unchanged (30 days). |
| `action_scheduler_queue_runner_batch_size` | 10000 | [Queue Batch Size](../settings/overview.md#queue-batch-size) | Unchanged (25). |
| `action_scheduler_queue_runner_concurrent_batches` | 10000 | [Concurrent Batches](../settings/overview.md#concurrent-batches) | Unchanged (1). |
| `action_scheduler_timeout_period` | 100 | [Timeout](../settings/overview.md#timeout) | Unchanged (300). |
| `action_scheduler_failure_period` | 100 | [Timeout](../settings/overview.md#timeout) | Unchanged (300). |
| `action_scheduler_queue_runner_time_limit` | 100 | [Time Limit](../settings/overview.md#time-limit) | Unchanged (30). |

```php
// Always use batches of 50, whatever the setting says.
add_filter( 'action_scheduler_queue_runner_batch_size', function () {
	return 50;
}, 10001 );
```

## WordPress filters the plugin uses

The plugin hooks into the WordPress cron filters `pre_schedule_event`,
`pre_reschedule_event`, `pre_unschedule_event`, `pre_unschedule_hook`,
`pre_clear_scheduled_hook` and `pre_get_scheduled_event` at priority 10. A
callback at a lower priority that returns a non-`null` value runs first and
wins. See [WP Cron functions](cron-functions.md).

---

**Related:** [WP Cron functions](cron-functions.md) ·
[Data reference](data-reference.md) ·
[Events kept in WP Cron](../how-it-works/events-kept-in-wp-cron.md)
