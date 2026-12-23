# Multisite

> [!TIP]
> **In short:** you can activate the plugin on one site or on the whole
> network. Network deactivation moves the tasks of every site back to WP Cron.

## Activate on one site

Activate the plugin from that site's **Plugins** screen. Only that site's
events move to Action Scheduler. See
[Activation and deactivation](activation-and-deactivation.md).

## Network activate

1. Go to **Network Admin → Plugins**.
2. Click **Network Activate** under Advanced Cron Scheduler.

The plugin moves the events of every site in the network to Action Scheduler.
It also creates Action Scheduler's tables on sites that do not have them yet.

> [!NOTE]
> On a large network (more than 10,000 sites by WordPress's own rule), the
> plugin skips the migration so activation does not time out. Each site's
> existing events keep running in WP Cron. New events still go to Action
> Scheduler.

> [!NOTE]
> WordPress always loads network-activated plugins in alphabetical order, so
> this plugin cannot load first there. A network-activated plugin that
> schedules a repeating task while it loads, such as Advanced Custom Fields,
> can still add an extra copy to WP Cron. When that copy comes back, the plugin
> leaves the task in WP Cron on that site, so it runs on its normal schedule. See
> [Tasks scheduled very early](overview.md#tasks-scheduled-very-early).

## Network deactivate

1. Go to **Network Admin → Plugins**.
2. Click **Network Deactivate** under Advanced Cron Scheduler.

The plugin moves the pending actions of every site back to that site's WP
Cron. Sites without Action Scheduler tables are skipped.

> [!WARNING]
> On a network with many sites this can take a while. Deactivate from WP-CLI
> if the browser request times out:
> `wp plugin deactivate migrate-wp-cron-to-action-scheduler --network`

## Settings on multisite

Each site has its own **Settings → Advanced Scheduler** page and its own
settings. Each site has its own **Tools → Scheduled Actions** screen.

## Deleting on multisite

Deleting the plugin from **Network Admin → Plugins** removes the plugin's
settings and notice data from every site.

---

**Related:** [Activation and deactivation](activation-and-deactivation.md) ·
[Settings reference](../settings/overview.md) ·
[Data reference](../developers/data-reference.md)
