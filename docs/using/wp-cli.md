# WP-CLI

> [!TIP]
> **In short:** Action Scheduler adds `wp action-scheduler` commands to
> [WP-CLI](../getting-started/glossary.md#wp-cli). Use them to run the queue
> from a real cron job, or to look at tasks from the command line.

The commands come from the bundled Action Scheduler library, not from this
plugin. The full list is in the
[Action Scheduler WP-CLI guide](https://actionscheduler.org/wp-cli/).

## Run the queue now

```bash
wp action-scheduler run
```

Useful options:

| Option | What it does |
| --- | --- |
| `--group=mwpcac` | Only run the tasks this plugin moved from WP Cron. |
| `--hooks=hook_one,hook_two` | Only run tasks with these hooks. |
| `--batch-size=100` | Actions per batch. Default 100. |
| `--batches=5` | Stop after this many batches. Default 0 (until all due tasks ran). |
| `--force` | Run even if the maximum number of concurrent queues is already running. |

## Run the queue from a real cron job

WP Cron and Action Scheduler both depend on site visits. On a site with few
visits, or with `DISABLE_WP_CRON` set, add a real cron job on your server.

This runs WP Cron (and so the protected core tasks and Action Scheduler's
queue runner) every minute:

```bash
* * * * * wp --path=/path/to/wordpress cron event run --due-now --quiet
```

To run Action Scheduler directly as well:

```bash
* * * * * wp --path=/path/to/wordpress action-scheduler run --quiet
```

Replace `/path/to/wordpress` with your site's folder. Ask your host how to add
a cron job.

## Look at tasks

List pending tasks of this plugin:

```bash
wp action-scheduler action list --group=mwpcac --status=pending
```

See the next run of one hook:

```bash
wp action-scheduler action next my_hook_name
```

Show the log of one action:

```bash
wp action-scheduler action logs 123
```

Check that Action Scheduler is healthy:

```bash
wp action-scheduler status
```

## Clean up old actions

```bash
wp action-scheduler clean --status=complete,canceled --before='7 days ago'
```

By default `clean` deletes completed and canceled actions older than 31 days.

## Activate and deactivate the plugin

```bash
wp plugin activate migrate-wp-cron-to-action-scheduler
wp plugin deactivate migrate-wp-cron-to-action-scheduler
```

Events move to and from Action Scheduler the same way as on the **Plugins**
screen. See [Activation and deactivation](../how-it-works/activation-and-deactivation.md).

---

**Related:** [Scheduled Actions screen](scheduled-actions-screen.md) ·
[Performance tuning](../settings/performance-tuning.md) ·
[Troubleshooting](../help/troubleshooting.md)
