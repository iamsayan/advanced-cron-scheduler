# Introduction

> [!TIP]
> **In short:** WordPress runs scheduled tasks with WP Cron, which can miss or
> delay them. Advanced Cron Scheduler moves those tasks to Action Scheduler, a
> job queue that logs every run and handles large numbers of tasks.

## What WP Cron does

WordPress and many plugins need to do work later or on a schedule. Examples:
publish a scheduled post, check for updates, send a newsletter, clean up old
data. Each of these scheduled tasks is an [event](glossary.md#event) in
[WP Cron](glossary.md#wp-cron).

WP Cron is not a real clock. It only runs when someone visits your site.

## Why WP Cron misses tasks

- A site with few visitors may not trigger the tasks often enough.
- A fatal error in a plugin or theme can stop the task runner.
- A plugin or theme can break the task runner on purpose or by mistake.
- Basic authentication, a firewall or other access limits can block it.
- A hosting or web server problem can break it.
- `DISABLE_WP_CRON` is set, but no real cron job replaces it.
- A long task can block the tasks after it.
- On busy sites, tasks run one after another and can pile up.

You also cannot see what ran, when, or why something failed.

## What Action Scheduler is

[Action Scheduler](glossary.md#action-scheduler) is a job queue for WordPress
made by the WooCommerce team. It runs millions of payments, webhooks and
e-mails every month for WooCommerce and many other plugins.

It stores each task as an [action](glossary.md#action) in its own database
tables. It keeps a log for every action, so you can see when it ran and
whether it worked.

## What this plugin changes

After you activate Advanced Cron Scheduler:

- Your existing WP Cron events move to Action Scheduler.
  See [Activation and deactivation](../how-it-works/activation-and-deactivation.md).
- New events that plugins schedule go to Action Scheduler too. Plugins do not
  need any change.
- Action Scheduler's [queue runner](glossary.md#queue-runner) runs the
  events. You see every run under **Tools → Scheduled Actions**.
- A few WordPress core tasks, such as update checks, stay in WP Cron.
  See [Events kept in WP Cron](../how-it-works/events-kept-in-wp-cron.md).
- When you deactivate the plugin, the pending events move back to WP Cron.
  Nothing is lost.

## Features

- [Automatic migration](../how-it-works/activation-and-deactivation.md) of WP Cron events, and back again.
- [The Scheduled Actions screen](../using/scheduled-actions-screen.md) to see, run and cancel tasks, with an optional **Tasks** link in the admin bar.
- [Settings](../settings/overview.md) for unique actions, past-due checking and how long finished actions are kept.
- [Performance settings](../settings/performance-tuning.md) for batch size, concurrent batches, timeout and time limit.
- [WP-CLI commands](../using/wp-cli.md) from Action Scheduler to run the queue from a real cron job.
- [Multisite](../how-it-works/multisite.md) support.

---

**Related:** [Installation](installation.md) ·
[Quick start](quick-start.md) ·
[How it works](../how-it-works/overview.md)
