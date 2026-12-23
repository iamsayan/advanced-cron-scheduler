# Settings reference

> [!TIP]
> **In short:** **Settings → Advanced Scheduler** has eight fields on two
> tabs, **General** and **Performance**. All of them
> are optional. An empty field keeps Action Scheduler's own default.

## Open the settings

Go to **Settings → Advanced Scheduler**, or click **Settings** under the
plugin name on the **Plugins** screen. The screen has two tabs:

- **General**: how tasks are stored, their history, and what administrators see.
- **Performance**: how many actions run at once, and for how long. See
  [Performance tuning](performance-tuning.md).

**Scheduled tasks** at the top opens **Tools → Scheduled Actions**.

Only users who can manage options (administrators) can open it. On
[multisite](../how-it-works/multisite.md), each site has its own settings.

Change the fields, then click **Save Changes** (or press `Ctrl+S`, `⌘S` on a
Mac). One click saves both tabs. The bar at the bottom shows **Unsaved
changes** until you save, then **Settings saved**.

> [!NOTE]
> The plugin checks every value when you save. A number below a field's
> minimum is raised to the minimum. Text, zero and negative numbers are
> removed, so the field goes back to the default. The screen then shows
> **Settings saved. Values that are not valid were replaced.**

## Summary

| Field | What it does | Default |
| --- | --- | --- |
| [Show Admin Bar](#show-admin-bar) | Adds a **Tasks** link to the admin bar. | Off |
| [Enable Unique Actions](#enable-unique-actions) | Allows only one pending action per hook and arguments. | Off |
| [Disable Past-Due Checking](#disable-past-due-checking) | Turns off Action Scheduler's past-due notice. | Off |
| [Data Retention Period](#data-retention-period) | How long finished actions are kept. | 30 days |
| [Queue Batch Size](#queue-batch-size) | Actions taken in one batch. | 25 |
| [Concurrent Batches](#concurrent-batches) | Batches that may run at the same time. | 1 |
| [Timeout](#timeout) | When a stuck action is released or marked failed. | 300 seconds |
| [Time Limit](#time-limit) | How long one queue run may take. | 30 seconds |

## Fields

### Show Admin Bar

On/off switch on the **General** tab.

Adds a **Tasks** link on the right side of the admin bar. It opens
**Tools → Scheduled Actions**. Only administrators see it.

### Enable Unique Actions

On/off switch on the **General** tab.

When it is on, Action Scheduler refuses a new action if an action with the
same [hook](../getting-started/glossary.md#hook) and the same
[arguments](../getting-started/glossary.md#arguments) is already pending or
running in the `mwpcac` group, whatever its time. Tasks with other arguments
(for example `my_plugin_process_post` for post 1 and for post 2) are not
affected.

> [!NOTE]
> This also blocks a one-time task that is scheduled again for a later time
> while the earlier one is still pending. WordPress itself only skips
> duplicates within 10 minutes.

The plugin already skips duplicates the way WordPress does, so most sites do
not need this setting. See [How it works](../how-it-works/overview.md#what-happens-when-a-plugin-schedules-a-task).

### Disable Past-Due Checking

On/off switch on the **General** tab.

Action Scheduler shows an admin notice when it finds actions that should have
run long ago. Turn this on to stop the check and the notice. The actions
themselves are not changed.

Turn it off again when you need to find out why tasks are late. See
[Troubleshooting](../help/troubleshooting.md#tasks-are-past-due-or-do-not-run).

### Data Retention Period

A number and a unit: **Minutes**, **Hours**, **Days**, **Weeks**, **Months**
or **Years**. The unit defaults to **Days**.

Action Scheduler deletes completed and canceled actions, with their logs,
after this time. Empty means 30 days. Failed actions are kept for 3 months,
whatever this setting says (Action Scheduler's
`action_scheduler_retention_period_for_failed` filter changes that).

| You enter | Actions are kept for |
| --- | --- |
| *(empty)* | 30 days |
| `7` **Days** | 7 days |
| `2` **Weeks** | 14 days |
| `3` **Months** | 90 days (a month is 30 days) |

A short period keeps the database small. A long period keeps more history.

### Queue Batch Size

Number, minimum 1. Empty means 25.

How many due actions the queue runner takes in one batch. Raise it if your
tasks are quick and many are waiting. See
[Performance tuning](performance-tuning.md#queue-batch-size).

### Concurrent Batches

Number, minimum 1. Empty means 1.

How many batches may run at the same time. More batches finish a long queue
sooner but use more server processes and database connections. See
[Performance tuning](performance-tuning.md#concurrent-batches).

### Timeout

Number of seconds, minimum 60. Empty means 300 seconds (5 minutes).

The plugin uses this value for two Action Scheduler limits:

- A batch that claimed actions but did not run them in this time loses its
  claim, so another queue run can take them.
- An action that has been running for longer than this is marked
  **Failed**.

> [!WARNING]
> Keep the timeout well above the time your slowest task needs, and above
> **Time Limit**. If it is too short, a slow task is marked failed or picked up
> again while it is still running. Values saved by older versions below 60
> seconds are treated as 60.

### Time Limit

Number of seconds, minimum 10. Empty means 30 seconds.

How long one queue run may keep processing batches. When the time is up, the
run stops after the current action. Raise it only if your host allows longer
requests. See [Performance tuning](performance-tuning.md#time-limit).

## Technical details

All fields are saved in the `acswp_settings` option. See
[Data reference](../developers/data-reference.md#options).

---

**Related:** [Performance tuning](performance-tuning.md) ·
[Scheduled Actions screen](../using/scheduled-actions-screen.md) ·
[FAQ](../help/faq.md)
