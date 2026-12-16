# Advanced Cron Scheduler documentation

Advanced Cron Scheduler moves your site's scheduled tasks (WP Cron events) to
[Action Scheduler](https://actionscheduler.org), a job queue built for
WordPress. Every run is logged, failed tasks are easy to find, and the queue
can be tuned for busy sites.

These docs describe version **1.1.5**. Start with
[Introduction](getting-started/introduction.md) if you are new to the plugin,
or jump to a topic below.

> [!TIP]
> New here? Follow the [quick start](getting-started/quick-start.md). It takes
> a few minutes and needs no settings.

## Getting started

- [Introduction](getting-started/introduction.md): why WP Cron misses tasks and what the plugin changes.
- [Installation](getting-started/installation.md): requirements, install and what happens on activation.
- [Quick start](getting-started/quick-start.md): install the plugin and check that your tasks moved.
- [Glossary](getting-started/glossary.md): the words these docs use, in plain language.

## How it works

- [Overview](how-it-works/overview.md): where your tasks are stored and who runs them.
- [Activation and deactivation](how-it-works/activation-and-deactivation.md): moving tasks in and out of Action Scheduler.
- [Events kept in WP Cron](how-it-works/events-kept-in-wp-cron.md): core tasks and other events the plugin does not move.
- [Multisite](how-it-works/multisite.md): network activation and deactivation.

## Using the plugin

- [Scheduled Actions screen](using/scheduled-actions-screen.md): see, run and cancel tasks, and the admin bar link.
- [WP-CLI](using/wp-cli.md): run and inspect the queue from the command line.

## Settings

- [Settings reference](settings/overview.md): every field on **Settings → Advanced Scheduler**.
- [Performance tuning](settings/performance-tuning.md): batch size, concurrent batches, timeout and time limit.

## Help

- [FAQ](help/faq.md)
- [Troubleshooting](help/troubleshooting.md)
- [Changelog](help/changelog.md)

## Developers

- [Hooks](developers/hooks.md): every action and filter.
- [WP Cron functions](developers/cron-functions.md): what `wp_schedule_event()` and friends do while the plugin is active.
- [Data reference](developers/data-reference.md): options, transients and what uninstall removes.
