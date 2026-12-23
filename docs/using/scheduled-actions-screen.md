# Scheduled Actions screen

> [!TIP]
> **In short:** **Tools → Scheduled Actions** lists every task Action
> Scheduler knows about. You can see when each one ran, read its log, run it
> now or cancel it.

The screen comes from Action Scheduler. Only users who can manage options
(administrators) can open it.

## Open the screen

Use any of these:

- Go to **Tools → Scheduled Actions**.
- On the **Plugins** screen, click **Action Scheduler** under Advanced Cron
  Scheduler.
- Click **Tasks** in the admin bar. Turn this link on with
  [Show Admin Bar](../settings/overview.md#show-admin-bar).

Some plugins, such as WP Mail SMTP, WPForms and All in One SEO, hide this item
from the **Tools** menu. Advanced Cron Scheduler adds it again. Developers can
turn this off with the
[`acswp/show_tasks_menu`](../developers/hooks.md#acswpshow_tasks_menu) filter.

If WooCommerce is active, the same list is also under
**WooCommerce → Status → Scheduled Actions**.

## Find this plugin's tasks

Open the screen from one of the plugin's links: **Scheduled tasks** on the
settings screen, **Action Scheduler** on the **Plugins** screen or **Tasks** in
the admin bar. The list then shows only the tasks handled by Advanced Cron
Scheduler, and the numbers above it count only those. Click **Show all tasks**
to see the tasks of every plugin.

**Tools → Scheduled Actions** always shows all tasks. There, the tasks of this
plugin show `mwpcac` in the **Group** column. Click the column heading to sort by
group. The search box does not search the group.

To find one task, type its [hook](../getting-started/glossary.md#hook) name
in the search box and click **Search hook, args, action ID and claim ID**.

## Status links

The links at the top filter the list:

| Status | Meaning |
| --- | --- |
| **Pending** | Waiting for its time. |
| **In-progress** | Running now. |
| **Complete** | Ran without errors. |
| **Failed** | Ran with an error. The **Log** column shows the message. |
| **Canceled** | Canceled before it ran. |
| **Past-due** | Pending, but its time passed long ago. |

## Columns

**Hook**, **Status**, **Arguments**, **Group**, **Recurrence** (for example
"Every 1 hour"), **Scheduled Date** and **Log**.

## Run or cancel a task

Hover a pending task in the **Hook** column:

- **Run** processes the action now, as if the queue ran it.
- **Cancel** cancels the action so it never runs. For a repeating task, this
  stops all its future runs too.

> [!CAUTION]
> Canceling a repeating task stops it for good. The plugin that created it may
> schedule it again on its own, but many plugins only do that when they are
> activated.

## The past-due notice

Action Scheduler checks for past-due actions in the admin area. When it finds
some, it shows a notice that starts with "Action Scheduler:" and says how
many past-due actions it found, followed by "found; something may be wrong".

This usually means the queue runner does not run often enough. See
[Troubleshooting](../help/troubleshooting.md#tasks-are-past-due-or-do-not-run).

You can turn the check off with
[Disable Past-Due Checking](../settings/overview.md#disable-past-due-checking).

## How long finished tasks stay in the list

Action Scheduler deletes completed and canceled actions after 30 days. Change
this with [Data Retention Period](../settings/overview.md#data-retention-period).

---

**Related:** [Settings reference](../settings/overview.md) ·
[WP-CLI](wp-cli.md) ·
[Troubleshooting](../help/troubleshooting.md)
