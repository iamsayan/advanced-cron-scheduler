# Quick start

> [!TIP]
> **In short:** Activate the plugin, then open **Tools → Scheduled Actions**
> to see your tasks. The default settings work for most sites.

## 1. Install and activate

Install **Advanced Cron Scheduler** from **Plugins → Add New Plugin** and
click **Activate**. See [Installation](installation.md) if you need help.

## 2. Check that your tasks moved

1. Go to **Tools → Scheduled Actions**.
2. Click the **Pending** status link at the top.
3. Click the **Group** column heading to sort by group.

The tasks this plugin moved from WP Cron show `mwpcac` in the **Group**
column. `mwpcac` is the [group](glossary.md#group) the plugin uses for them.
To find one task, type its hook name in the search box and click
**Search hook, args, action ID and claim ID**.

> [!NOTE]
> Some tasks stay in WP Cron on purpose, for example update checks. See
> [Events kept in WP Cron](../how-it-works/events-kept-in-wp-cron.md).

## 3. Watch a task run

Wait a few minutes, or visit a few pages of your site. Then click
**Complete** at the top of **Tools → Scheduled Actions**. Each row shows when
the task ran and its log.

If a task failed, click **Failed** to see the error message in its log.

## 4. Optional: change the settings

Go to **Settings → Advanced Scheduler**. Useful first changes:

- Turn on **Show Admin Bar** to get a **Tasks** link in the admin bar.
- Set **Data Retention Period** if you want to keep the log of finished
  tasks for more or less than 30 days.

Leave the performance fields empty unless you have a reason to change them.
See [Performance tuning](../settings/performance-tuning.md).

---

**Related:** [Scheduled Actions screen](../using/scheduled-actions-screen.md) ·
[Settings reference](../settings/overview.md) ·
[FAQ](../help/faq.md)
