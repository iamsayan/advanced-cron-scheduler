# Glossary

> [!TIP]
> **In short:** plain definitions of the words these docs use. Other pages
> link to the terms here.

## WP Cron

The system WordPress uses to run tasks later or on a schedule. It runs when
someone visits the site, not at an exact time.

## Event

One scheduled task in WP Cron. An event has a [hook](#hook), a time, optional
[arguments](#arguments) and, for a repeating event, a schedule such as
"hourly".

## Hook

The name of a task, for example `wp_scheduled_delete`. When the task runs,
WordPress calls every piece of code attached to that name.

## Arguments

Extra data stored with an event and passed to the code that runs it, for
example a post ID. Two events with the same hook but different arguments are
different events.

## Recurring event

An event that repeats, for example every hour. A single event runs once.

## Action Scheduler

A job queue for WordPress made by the WooCommerce team. This plugin bundles
it. See [actionscheduler.org](https://actionscheduler.org).

## Action

One task in Action Scheduler. This plugin turns each WP Cron event into an
action.

## Group

A label Action Scheduler uses to sort actions. This plugin puts its actions in
the `mwpcac` group.

## Queue runner

The part of Action Scheduler that runs due actions. It starts from WP Cron
about once a minute and, in the admin area, from an extra background request.

## Batch

The number of actions the queue runner takes in one go. See
[Queue Batch Size](../settings/overview.md#queue-batch-size).

## Past-due action

A pending action whose scheduled time passed long ago but which has not run.
Many past-due actions mean the queue runner is not running often enough.

## Protected hook

A hook this plugin leaves in WP Cron, such as WordPress update checks. See
[Events kept in WP Cron](../how-it-works/events-kept-in-wp-cron.md).

## WP-CLI

The command line tool for WordPress. Action Scheduler adds `wp
action-scheduler` commands to it. See [WP-CLI](../using/wp-cli.md).

## Multisite

A WordPress install that runs a network of sites. See
[Multisite](../how-it-works/multisite.md).

---

**Related:** [Introduction](introduction.md) ·
[How it works](../how-it-works/overview.md)
