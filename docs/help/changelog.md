# Changelog

> [!TIP]
> **In short:** what changed in each version. The newest version is on top.
> The same list is in `CHANGELOG.md` and in the plugin's `readme.txt`.

## 1.1.6

Release date: 23rd December, 2026

### Bug fixes

- Repeating events of plugins that schedule them while they load, such as Advanced Custom Fields 6.3+, were added to WP Cron again on every page load, with a "Cron reschedule event error" in the log. This plugin now loads before the other plugins, and extra copies in WP Cron are removed. On multisite, where network activated plugins can still load earlier, such an event now stays in WP Cron instead of running again and again.
- The link in the notice after activation opened the **Scheduled Actions** screen under **Tools**. It now opens the plugin settings, with a second link to your scheduled tasks.
- The Scheduled Actions screen was missing from the Tools menu when another plugin, such as WP Mail SMTP, WPForms or All in One SEO, hides it. The menu item is now always shown.

### Improvements

- Links to your scheduled tasks now show only the tasks handled by this plugin, with a link to show all tasks.
- Redesigned settings screen with **General** and **Performance** tabs, on/off switches, shorter help texts and links to the documentation.
- Settings are saved without reloading the page, and the screen shows when a value was not valid and has been replaced.
- The settings screen has a header with links to your scheduled tasks, the documentation and support, and a sidebar with help, donation, rating and sharing links.

## 1.1.5

Release date: 16th December, 2026

### Security

- Notice dismiss requests are limited to administrators and to the known notices, so they can no longer write arbitrary options.
- Settings are sanitized and validated before they are saved.
- Admin notices and the admin bar link are only shown to administrators.
- All PHP files are protected against direct access.
- Plugin action links are escaped.

### Bug fixes

**Settings**

- The **Enable Unique Actions** setting had no effect because it read the wrong option.
- Completed actions were deleted almost immediately when **Data Retention Period** was left empty.
- Negative numbers in the number fields were saved as positive numbers instead of being removed.

**Running and scheduling tasks**

- WP Cron and Action Scheduler could both run the same due event, and the actions showed as **Canceled**. Action Scheduler now runs the moved events on its own.
- Single events scheduled before Action Scheduler was ready were lost, and early events sharing a hook overwrote each other.
- `wp_unschedule_event()`, `wp_clear_scheduled_hook()` and `wp_unschedule_hook()` calls made before Action Scheduler was ready were ignored.
- `wp_unschedule_hook()` did not remove events that had arguments.
- `wp_next_scheduled()` and `wp_get_scheduled_event()` returned an event for a time that had no action, and a wrong value while the action was running.
- The duplicate check for single events only looked at the next action, so duplicates inside the 10-minute window could still be created.
- A single event stopped a recurring event with the same hook and arguments from being scheduled.
- Events still stored in WP Cron could not be found, unscheduled or cleared while the plugin was active.
- A repeating event whose callback unscheduled itself (for example with `wp_clear_scheduled_hook()`) kept running, because Action Scheduler schedules the next run after the callback.
- Events with object arguments, or arguments longer than 8000 characters, broke in Action Scheduler. They now stay in WP Cron.
- A possible division-by-zero fatal error when rescheduling an event without an interval.
- A PHP error when another plugin canceled an event through the `schedule_event` filter.

**Activation and deactivation**

- Migration removed WP Cron events even when Action Scheduler failed to store them, and left duplicates in WP Cron when the action already existed.
- A repeating event was removed during migration when a one-time action with the same hook and arguments was already pending.
- After deactivation, WP Cron logged "Event schedule does not exist" for `action_scheduler_run_queue` on every run.
- Events were not moved when the plugin was activated or deactivated with WP-CLI.
- Moving events back to WP Cron uses the Action Scheduler API instead of a raw SQL query, and only cancels the actions after WP Cron is saved.
- On multisite, network deactivation moved the events back on the main site only, so the events of all other sites were lost. Network activation now moves the events of every site.
- Plugins deactivated in the same bulk action after this plugin left their events behind in WP Cron.
- A fatal error when two copies of the plugin were active at the same time.

### Improvements

- The **Timeout** setting is clearly in seconds, with a minimum of 60 seconds.
- Notice texts are translatable, and translations load on `init`.
- Clearer help text for **Enable Unique Actions** and **Data Retention Period**.
- Plugin options are removed when the plugin is deleted, on every site of a multisite network.
- New [documentation](../README.md), linked from the settings page, the **Plugins** screen and the activation notice.
- Action Scheduler library updated to 4.2.0. With it, **Enable Unique Actions** also compares the arguments, and failed actions are deleted after 3 months.
- WordPress 6.9 and PHP 7.2 or newer are required. Tested up to WordPress 7.2.

## 1.1.4

Release date: 29th April, 2025

- Fixed the Settings link. Updated Action Scheduler to 3.9.2. WordPress 6.5 or newer is required. Tested up to WordPress 6.8.

## 1.1.3

Release date: 3rd January, 2025

- Fixed the migration of WP Cron events.

## 1.1.2

Release date: 2nd January, 2025

- Added settings to customize Action Scheduler. Updated Action Scheduler to 3.9.0. PHP 7.1 or newer is required. Tested up to WordPress 6.7.

## 1.1.1

Release date: 1st March, 2024

- Updated Action Scheduler to 3.7.21. Tested up to WordPress 6.4.

## 1.1.0

Release date: 25th June, 2023

- Added an option to disable the past-due actions check. Events are registered on `action_scheduler_init`. Updated Action Scheduler to 3.6.1.

## 1.0.0 – 1.0.9

March 2021 – November 2022

- First release, the admin bar link, the settings page, the duplicate check and several Action Scheduler updates. See `CHANGELOG.md` for every line.

---

**Related:** [FAQ](faq.md) ·
[Installation](../getting-started/installation.md)
