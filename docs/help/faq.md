# FAQ

> [!TIP]
> **In short:** short answers to common questions, with links to the pages
> that explain more.

<details>
<summary>Do I need to change my other plugins?</summary>

No. Plugins keep using the normal WordPress functions such as
`wp_schedule_event()`. The plugin moves their tasks to Action Scheduler for
them. See [How it works](../how-it-works/overview.md).

</details>

<details>
<summary>Are all tasks moved to Action Scheduler?</summary>

No. WordPress core tasks such as update checks stay in WP Cron, and so do
events Action Scheduler cannot store safely (object arguments, or more than
8000 characters). See
[Events kept in WP Cron](../how-it-works/events-kept-in-wp-cron.md).

</details>

<details>
<summary>Will I lose my scheduled tasks if I deactivate the plugin?</summary>

No. Pending tasks move back to WP Cron when you deactivate it. See
[Activation and deactivation](../how-it-works/activation-and-deactivation.md#when-you-deactivate-the-plugin).

</details>

<details>
<summary>Does my site still need visitors or a cron job?</summary>

Yes. Action Scheduler's queue runner starts from WP Cron, which runs on site
visits. On low-traffic sites, add a real cron job. See
[WP-CLI](../using/wp-cli.md#run-the-queue-from-a-real-cron-job).

</details>

<details>
<summary>Where do I see what ran and what failed?</summary>

Go to **Tools → Scheduled Actions** and click **Complete** or **Failed**. The
**Log** column shows what happened. See
[Scheduled Actions screen](../using/scheduled-actions-screen.md).

</details>

<details>
<summary>The Scheduled Actions screen has thousands of old entries. Can I remove them?</summary>

Set a shorter [Data Retention Period](../settings/overview.md#data-retention-period).
Action Scheduler then deletes completed and canceled actions sooner. You can
also run `wp action-scheduler clean` with [WP-CLI](../using/wp-cli.md#clean-up-old-actions).

</details>

<details>
<summary>Should I turn on Enable Unique Actions?</summary>

Usually not. It allows only one pending action per hook and arguments, even
at different times, so a task scheduled again for later is skipped while the
earlier one is pending. See
[Enable Unique Actions](../settings/overview.md#enable-unique-actions).

</details>

<details>
<summary>I use WooCommerce. Is that a problem?</summary>

No. WooCommerce also uses Action Scheduler. WordPress loads the newest copy
of Action Scheduler that any active plugin includes, and all of them share
it. The same list is also under **WooCommerce → Status → Scheduled Actions**.

</details>

<details>
<summary>Does it work on multisite?</summary>

Yes. See [Multisite](../how-it-works/multisite.md).

</details>

<details>
<summary>Does it work with my theme?</summary>

Yes. The plugin works the same with every theme.

</details>

<details>
<summary>Is the plugin translated?</summary>

The plugin's own texts are translatable with the text domain
`migrate-wp-cron-to-action-scheduler`. Translations come from
[translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/migrate-wp-cron-to-action-scheduler/).

</details>

---

**Related:** [Troubleshooting](troubleshooting.md) ·
[Settings reference](../settings/overview.md) ·
[Changelog](changelog.md)
