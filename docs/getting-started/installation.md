# Installation

> [!TIP]
> **In short:** Install Advanced Cron Scheduler from **Plugins → Add New** and
> activate it. Your scheduled tasks move to Action Scheduler right away. No
> setup is needed.

## What you need first

| Requirement | Minimum version | Notes |
| --- | --- | --- |
| WordPress | 6.9 | Required by the bundled Action Scheduler library. |
| PHP | 7.2 | Ask your host if you are not sure which version you have. |

You need an account that can activate plugins, usually the
**Administrator** role. Only users who can manage options can open the
settings and the **Scheduled Actions** screen.

> [!NOTE]
> If your site is older than WordPress 6.9 or PHP 7.2, the plugin turns itself
> off right after activation. It shows one of these notices:
> "You are using the outdated WordPress, please update it to version 6.9 or
> higher." or "Advanced Cron Scheduler for WordPress requires PHP version 7.2
> or above. Please update PHP to run this plugin."

## Install from WordPress.org

1. In your WordPress admin, go to **Plugins → Add New Plugin**.
2. Search for **Advanced Cron Scheduler**.
3. Click **Install Now** on the plugin by Sayan Datta.
4. Click **Activate**.

After activation, WordPress shows a green notice: "Thanks for installing
Advanced Cron Scheduler v1.1.6. Open the settings or view your scheduled
tasks." Click **Open the settings** to go to **Settings → Advanced
Scheduler**, or **view your scheduled tasks** to open the **Scheduled
Actions** screen.

## Install by uploading the plugin

1. Go to **Plugins → Add New Plugin** and click **Upload Plugin**.
2. Choose the `migrate-wp-cron-to-action-scheduler.zip` file and click
   **Install Now**.
3. Click **Activate Plugin**.

You can also upload the unzipped `migrate-wp-cron-to-action-scheduler` folder
to `/wp-content/plugins/` with FTP, then activate the plugin on the
**Plugins** screen.

> [!WARNING]
> Keep only one copy of the plugin. If two copies are active (for example one
> from WordPress.org and one from GitHub), the second copy does nothing.

## What happens when you activate

- Your WP Cron events move to Action Scheduler. Core tasks such as update
  checks stay in WP Cron.
- From now on, new events go to Action Scheduler.
- Nothing changes for your visitors.

Read [Activation and deactivation](../how-it-works/activation-and-deactivation.md)
for the details.

## Where to find things

| Where | What it is |
| --- | --- |
| **Tools → Scheduled Actions** | All tasks, their status and logs. See [Scheduled Actions screen](../using/scheduled-actions-screen.md). |
| **Settings → Advanced Scheduler** | The plugin settings. See [Settings reference](../settings/overview.md). |
| **Plugins** screen | Under the plugin name: **Settings** and **Action Scheduler** links. In the plugin details row: **Documentation**, **Usage**, **FAQ**, **GitHub** and **Donate** links. |

## Notices you may see

- After one week, a notice asks you to rate the plugin. **I already did**
  hides it for good. **Nope, maybe later** hides it for 7 days.
- After two weeks, a notice asks for a donation. **I already donated** hides
  it for good. **Nope, maybe later** hides it for 14 days.

Only administrators see these notices.

---

**Related:** [Quick start](quick-start.md) ·
[Activation and deactivation](../how-it-works/activation-and-deactivation.md) ·
[Troubleshooting](../help/troubleshooting.md)
