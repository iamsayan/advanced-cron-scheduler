# Changelog

If you like Advanced Cron Scheduler plugin, please take a moment to [give a 5-star rating](https://wordpress.org/support/plugin/migrate-wp-cron-to-action-scheduler/reviews/?filter=5#new-post). It helps to keep development and support going strong. Thank you!

All notable changes to this project will be documented in this file.

## 1.1.6
Release Date: 23rd December, 2026

* Fixed: Repeating events of plugins that schedule them while they load, such as Advanced Custom Fields 6.3+, were added to WP Cron again on every page load, with a "Cron reschedule event error" in the log. This plugin now loads before the other plugins, and extra copies in WP Cron are removed. On multisite, where network activated plugins can still load earlier, such an event now stays in WP Cron instead of running again and again.
* Fixed: The link in the notice after activation opened the Scheduled Actions screen under Tools. It now opens the plugin settings, with a second link to your scheduled tasks.
* Fixed: The Scheduled Actions screen was missing from the Tools menu when another plugin, such as WP Mail SMTP, WPForms or All in One SEO, hides it. The menu item is now always shown.
* Improved: Links to your scheduled tasks now show only the tasks handled by this plugin, with a link to show all tasks.
* Improved: Redesigned settings screen with General and Performance tabs, on/off switches, shorter help texts and links to the documentation.
* Improved: Settings are saved without reloading the page, and the screen shows when a value was not valid and has been replaced.
* Improved: The settings screen has a header with links to your scheduled tasks, the documentation and support, and a sidebar with help, donation, rating and sharing links.

## 1.1.5
Release Date: 16th December, 2026

* Fixed: The "Enable Unique Actions" setting had no effect because it read the wrong option.
* Fixed: Completed actions were deleted almost immediately when the "Data Retention Period" setting was left empty.
* Fixed: WP Cron and Action Scheduler could both run the same due event, and the actions showed as "Canceled". Action Scheduler now runs the migrated events on its own.
* Fixed: Single events scheduled before Action Scheduler was ready were lost, and early events sharing a hook overwrote each other.
* Fixed: `wp_unschedule_hook()` did not remove events that had arguments.
* Fixed: `wp_next_scheduled()` / `wp_get_scheduled_event()` returned an event for a timestamp that had no action, and a wrong value while the action was running.
* Fixed: A repeating event whose callback unscheduled itself (for example with `wp_clear_scheduled_hook()`) kept running, because Action Scheduler schedules the next run after the callback.
* Fixed: Possible division-by-zero fatal error when rescheduling an event without an interval.
* Fixed: PHP error when another plugin cancelled an event through the `schedule_event` filter.
* Fixed: Migration removed WP Cron events even when Action Scheduler failed to store them, and left duplicates in WP Cron when the action already existed.
* Fixed: A repeating event was removed during migration when a one-time action with the same hook and arguments was already pending.
* Fixed: After deactivation, WP Cron logged "Event schedule does not exist" for `action_scheduler_run_queue` on every run.
* Fixed: Events were not migrated or moved back to WP Cron when the plugin was activated or deactivated with WP-CLI.
* Fixed: Moving events back to WP Cron on deactivation now uses the Action Scheduler API instead of a raw SQL query, and only cancels the actions after WP Cron is saved.
* Fixed: Events with object arguments or arguments longer than 8000 characters broke in Action Scheduler, which stores arguments as JSON. They now stay in WP Cron.
* Fixed: The duplicate check for single events only looked at the next action, so duplicates inside the 10-minute window could still be created.
* Fixed: A single event stopped a recurring event with the same hook and arguments from being scheduled.
* Fixed: Events still stored in WP Cron (for example added before activation) could not be found, unscheduled or cleared while the plugin was active.
* Fixed: `wp_unschedule_event()`, `wp_clear_scheduled_hook()` and `wp_unschedule_hook()` calls made before Action Scheduler was ready were ignored.
* Fixed: On multisite, network deactivation moved the events back to WP Cron on the main site only, so the events of all other sites were lost. Network activation now migrates every site.
* Fixed: Plugins deactivated in the same bulk action after this plugin left their events behind in WP Cron.
* Fixed: Fatal error when two copies of the plugin were active at the same time.
* Fixed: Negative numbers in the settings were saved as positive numbers instead of being removed.
* Security: Notice dismiss requests are limited to administrators and to the known notices, so they can no longer write arbitrary options.
* Security: Settings are now sanitized and validated before they are saved.
* Security: Admin notices and the admin bar link are only shown to administrators.
* Security: Added direct file access protection to all PHP files.
* Security: Plugin action links are now escaped.
* Improved: The Timeout setting is now clearly in seconds, with a minimum of 60 seconds.
* Improved: Notice texts are now translatable, and translations load on `init`.
* Improved: Clearer help text for the "Enable Unique Actions" and "Data Retention Period" settings.
* Added: Full documentation, linked from the settings page, the Plugins screen and the activation notice.
* Added: Plugin options are removed when the plugin is deleted, on every site of a multisite network.
* Updated: Action Scheduler library to v4.2.0. Unique actions now also compare arguments, and failed actions are deleted after 3 months.
* Minimum WordPress supported version is now 6.9.
* Minimum PHP supported version is now 7.2.
* Tested up to WordPress 7.2.

## 1.1.4
Release Date: 29th April, 2025

* Fixed: Wrong Settings URL.
* Fixed: PHPCS Issues.
* Updated: Action Scheduler library to v3.9.2.
* Minimum WordPress supported version is now 6.5.0.
* Tested up to WordPress 6.8.

## 1.1.3
Release Date: 3rd January, 2025

* Fixed: Issue with migration of WP Cron events.

## 1.1.2
Release Date: 2nd January, 2025

* Added: Support for Customizing the Action Scheduler.
* Updated: Action Scheduler library to v3.9.0.
* Minimum PHP supported version is now 7.1.
* Tested up to WordPress 6.7.

## 1.1.1
Release Date: 1st March, 2024

* Updated: Action Scheduler library to v3.7.21.
* Tested up to WordPress 6.4.

## 1.1.0
Release Date: 25th June, 2023

* Added: Option to disable check for past-due actions.
* Tweak: Changed `init` hook to `action_scheduler_init`.
* Updated: Action Scheduler library to v3.6.1.
* Tested up to WordPress 6.3.

## 1.0.9
Release Date: 15th November, 2022

* Updated: Action Scheduler library to v3.5.3.
* Tested with WordPress 6.1.

## 1.0.8
Release Date: 28th August, 2022

* Added: Settings to toggle settings under Settings > General.
* Updated: Action Scheduler library to v3.5.0.
* Improved: Cron Logic.

## 1.0.7
Release Date: 24th June, 2022

* Added: Admin Bar Link.
* Removed: Unused code.
* Fixed: Typo.

## 1.0.6
Release Date: 24th June, 2022

* Updated: Action Scheduler library to v3.4.2.
* Fixed: Various bugs and PHP errors.
* Minimum WordPress supported version is now 5.2.0.
* Tested with WordPress 6.0.

## 1.0.5
Release Date: 3rd December, 2021

* Fixed: An errors which occurs if cron is creating early before initialization of Action scheduler library.

## 1.0.4
Release Date: 2nd December, 2021

* Added: A check to prevent creating duplicate actions.
* Updated: Action Scheduler library to v3.4.0.
* Fixed: Date format error.

## 1.0.3
Release Date: 5th June, 2021

* Updated: Action Scheduler library to v3.2.0.

## 1.0.2
Release Date: 7th March, 2021

* Added: Ability to Auto Delete pending tasks from Action Scheduler upon Deactivation.

## 1.0.1
Release Date: 4th March, 2021

* Added: Ability to Auto delete the Store Schema on PLugin Activation and Deactivation to avoid Missing Database error on some installations.
* Added: Ability to Purge Cache on plugin Deactivation.

## 1.0.0
Release Date: 2nd March, 2021

* Initial Release.