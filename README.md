# Advanced Cron Scheduler for WordPress

The Advanced Cron Scheduler for WordPress plugin helps to easily replace or migrate Native WordPress Cron to the Action Scheduler Library. 

The WP-Cron system in WordPress is not a "real" cron system, which means events may not run exactly according to their schedule because the system relies on regular traffic to the website in order to trigger scheduled events.

## Reasons WP-Cron events can miss their schedule

* Low traffic websites may not trigger the event runner often enough
* A fatal error caused by a plugin or theme may break the event runner
* A plugin or theme may intentionally or unintentionally break the event runner
* BasicAuth, a firewall, or other access restrictions may block the event runner
* A problem with your web hosting or web server may break the event runner
* The `DISABLE_WP_CRON` configuration constant is set but no alternative cron runner has been put in place
* Long-running events may temporarily block the event runner
* High traffic websites may suffer from sequential processing issues that block the event runner

The Advanced Cron Scheduler for WordPress plugin does alter the way that WordPress core runs cron events using the Action Scheduler Library.

Action Scheduler is a scalable, traceable job queue for background processing large sets of actions in WordPress. It's specially designed to be distributed in WordPress plugins.

Action Scheduler works by triggering an action hook to run at some time in the future. Each hook can be scheduled with unique data, to allow callbacks to perform operations on that data. The hook can also be scheduled to run on one or more occassions.

Think of it like an extension to `do_action()` which adds the ability to delay and repeat a hook.

## Documentation

Full documentation is in the [`docs/`](docs/README.md) folder:

* [Quick start](docs/getting-started/quick-start.md)
* [How it works](docs/how-it-works/overview.md)
* [Settings reference](docs/settings/overview.md) and [Performance tuning](docs/settings/performance-tuning.md)
* [FAQ](docs/help/faq.md) and [Troubleshooting](docs/help/troubleshooting.md)
* Developers: [Hooks](docs/developers/hooks.md), [WP Cron functions](docs/developers/cron-functions.md), [Data reference](docs/developers/data-reference.md)

## Requirements

* WordPress 6.9 or later (tested up to 7.2)
* PHP 7.2 or later
* Bundled library: Action Scheduler 4.2.0

## How it works

* On activation, every WP Cron event (except protected core hooks such as update checks) is moved to Action Scheduler, in the `mwpcac` group.
* After that, `wp_schedule_event()`, `wp_schedule_single_event()`, `wp_next_scheduled()`, `wp_unschedule_event()`, `wp_clear_scheduled_hook()` and `wp_unschedule_hook()` work on Action Scheduler actions.
* Action Scheduler's queue runner runs the events, so every run is logged under **Tools > Scheduled Actions**.
* Events with object arguments or arguments longer than 8000 characters stay in WP Cron, because Action Scheduler stores arguments as JSON. WP Cron functions still find, unschedule and clear them.
* On deactivation, all pending actions of the `mwpcac` group are moved back to WP Cron.
* Multisite: network activation migrates every site (except on large networks, where events keep running in WP Cron), and network deactivation moves every site's events back.

## Settings

Go to **Settings > Advanced Scheduler** to change the settings below. See the [Settings reference](docs/settings/overview.md):

* Admin bar link, unique actions, past-due checking
* Data retention period for completed actions
* Queue batch size, concurrent batches, timeout and time limit (seconds)

## Filters

See [Hooks](docs/developers/hooks.md) for parameters and examples.

* `acswp/protected_hooks` – array of hooks that must stay in WP Cron.
* `acswp/unique_action` – force unique actions on or off.
* `acswp/show_admin_bar_item` – show or hide the admin bar link.
* `acswp/show_tasks_menu` – whether to add **Tools > Scheduled Actions** again when another plugin hides it.
* `acswp/hide_sticky_rating_notice`, `acswp/hide_sticky_donate_notice` – hide the admin notices.

## Battle-Tested Background Processing

Every month, Action Scheduler processes millions of payments for [Subscriptions](https://woocommerce.com/products/woocommerce-subscriptions/), webhooks for [WooCommerce](https://wordpress.org/plugins/woocommerce/), as well as emails and other events for a range of other plugins.

It's been seen on live sites processing queues in excess of 50,000 jobs and doing resource intensive operations, like processing payments and creating orders, at a sustained rate of over 10,000 / hour without negatively impacting normal site operations.

This is all on infrastructure and WordPress sites outside the control of the plugin author.

If your plugin needs background processing, especially of large sets of tasks, Action Scheduler can help.

## Learn More

To learn more about how to Action Scheduler works, and how to use it in your plugin, check out the docs on [ActionScheduler.org](https://actionscheduler.org).

There you will find:

* [Usage guide](https://actionscheduler.org/usage/): instructions on installing and using Action Scheduler
* [WP CLI guide](https://actionscheduler.org/wp-cli/): instructions on running Action Scheduler at scale via WP CLI
* [API Reference](https://actionscheduler.org/api/): complete reference guide for all API functions
* [Administration Guide](https://actionscheduler.org/admin/): guide to managing scheduled actions via the administration screen
* [Guide to Background Processing at Scale](https://actionscheduler.org/perf/): instructions for running Action Scheduler at scale via the default WP Cron queue runner

## Support

* Community support via the [support forums](https://wordpress.org/support/plugin/migrate-wp-cron-to-action-scheduler/) at WordPress.org.

## Contribute

* Active development of this plugin is handled [on GitHub](https://github.com/iamsayan/advanced-cron-scheduler/).
* Feel free to [fork the project on GitHub](https://github.com/iamsayan/advanced-cron-scheduler/) and submit your contributions via pull request.

## Credits

Action Scheduler is developed and maintained by [Automattic](http://automattic.com/).

## Development

* `composer install` – install Action Scheduler into `vendor/` (the `vendor/` folder is committed because WordPress.org needs it).
* `composer build` – rebuild the autoloader and the translation template (needs WP-CLI).
* Releases are published to WordPress.org by the GitHub Action in `.github/workflows/deploy.yml` when a GitHub release is published.
* New Action Scheduler and WordPress versions are picked up automatically: `.github/workflows/auto-update.yml` updates the library, "Tested up to", the requirements, the version and the changelogs, runs the tests, and releases (or opens a pull request when a review is needed).
* Integration tests are in `tests/integration/` and run on every push (`.github/workflows/tests.yml`).
* See [AGENTS.md](AGENTS.md) for the rules to keep code, changelogs, readme files and docs in sync.
* Check the docs links with `python3 .github/scripts/check-docs-links.py`.

## Changelog

[View Changelog](CHANGELOG.md)