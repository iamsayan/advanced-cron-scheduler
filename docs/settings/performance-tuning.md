# Performance tuning

> [!TIP]
> **In short:** the defaults suit most sites. Change **Queue Batch Size**,
> **Concurrent Batches**, **Time Limit** and **Timeout** only when many tasks
> wait in the queue, and change them together.

## Do you need to change anything?

Go to **Tools → Scheduled Actions** and click **Pending**.

- A few pending tasks, all due in the future: keep the defaults.
- Many tasks due in the past, or the **Past-due** link shows tasks: read on.
  First make sure the queue runs at all. See
  [Troubleshooting](../help/troubleshooting.md#tasks-are-past-due-or-do-not-run).

## How the four settings work together

They are on the **Performance** tab of **Settings → Advanced Scheduler**.

1. About once a minute, WP Cron starts a queue run.
2. The run claims a batch of due actions (**Queue Batch Size**) and runs them.
3. It keeps taking batches until **Time Limit** is reached or no due actions
   are left.
4. Up to **Concurrent Batches** runs may work at the same time.
5. If a run dies (for example the server stops it), its claimed actions are
   released after **Timeout**, so another run can take them.

## Queue Batch Size

Default 25. Raise it when your tasks finish in well under a second each, for
example to 50 or 100. Lower it when single tasks are slow (big exports,
remote API calls), so one batch fits in the time limit.

## Concurrent Batches

Default 1. Raise it to 2–5 when a long queue builds up and your server has
spare capacity. Each extra batch is one more PHP process and database
connection.

> [!CAUTION]
> On shared hosting, more concurrent batches can slow the site down for
> visitors or hit your host's process limit. Raise it one step at a time and
> watch the site.

## Time Limit

Default 30 seconds. Many hosts stop web requests after 30 seconds. Raise it
only if your host allows longer requests, for example 60 or 120 seconds.
A longer time limit lets one run process more batches.

## Timeout

Default 300 seconds, minimum 60. Keep it:

- longer than your slowest single task, and
- clearly longer than **Time Limit** (a common rule is 10 times the time
  limit).

If you raise **Time Limit** to 120 seconds, raise **Timeout** to at least
1200 seconds.

## Example settings

| Site | Batch size | Concurrent batches | Time limit | Timeout |
| --- | --- | --- | --- | --- |
| Small site, few tasks | *(empty)* | *(empty)* | *(empty)* | *(empty)* |
| Busy shop, many quick tasks | 100 | 2 | 60 | 600 |
| Slow tasks (exports, API calls) | 10 | 1 | 60 | 900 |

## Use a real cron job

On busy sites, run the queue from a server cron job instead of relying on
visits. See [WP-CLI](../using/wp-cli.md#run-the-queue-from-a-real-cron-job).

Action Scheduler's own guide has more detail:
[Background processing at scale](https://actionscheduler.org/perf/).

---

**Related:** [Settings reference](overview.md) ·
[WP-CLI](../using/wp-cli.md) ·
[Troubleshooting](../help/troubleshooting.md)
