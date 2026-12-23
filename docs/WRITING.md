# Writing guide for the Advanced Cron Scheduler docs

Read this before you write or edit a page in `docs/`. The docs describe
Advanced Cron Scheduler **1.1.6**.

The docs are plain GitHub Markdown. GitHub renders them as they are when you
browse the `docs/` folder; there is no build step. The same files are also the
docs website (see "Docs website" in `AGENTS.md`).

## Source of truth

The plugin code in this repository is the only source of truth. Start with
`AGENTS.md` (architecture map), `readme.txt` (features and changelog),
`includes/Core/Settings.php` (settings screen, field labels and help text),
`templates/settings.php` (header, sidebar and layout of that screen),
`includes/Core/Admin.php` (what each setting changes),
`includes/Core/Connection.php` (how the WP Cron functions are handled),
`includes/Core/MigrateActions.php` (activation and deactivation) and
`includes/Helpers/HelperFunctions.php` (protected hooks, settings, docs links).

For Action Scheduler itself (the **Scheduled Actions** screen, its defaults,
its WP-CLI commands), read the bundled copy in
`vendor/woocommerce/action-scheduler`, and link to
[actionscheduler.org](https://actionscheduler.org) for anything this plugin
does not change.

## Accuracy rules (most important)

1. **Every statement must come from the code.** Read the class before you
   describe a screen, option, default or behavior. If you cannot confirm
   something, leave it out. Never invent options, limits, defaults, menu
   names or behavior.
2. **Use the exact UI wording.** Menu items, field labels, buttons and notices
   are quoted exactly as the `__()` / `esc_html_e()` strings in the code.
   Write UI labels in **bold**: "Go to **Settings → Advanced Scheduler**."
3. **Defaults:** an empty setting means "use the Action Scheduler default".
   The Action Scheduler defaults come from the bundled library (for example
   `apply_filters( 'action_scheduler_queue_runner_batch_size', 25 )`).
4. Never write secrets, real e-mail addresses or customer data. Use
   `example.com` and similar placeholders.
5. Requirements: WordPress 6.9+, PHP 7.2+.

## Audience and tone

Write for a **non-technical site owner** who may be new to WordPress. The
`developers/` pages are the only exception; they may stay technical.

- **Start every page with an "In short" box** right after the title:

  ```md
  > [!TIP]
  > **In short:** one to three plain sentences: what this does for you and
  > when you would use it.
  ```

- **Explain words the first time you use them**, or link to the
  [glossary](getting-started/glossary.md): WP Cron, event, hook, action,
  Action Scheduler, queue runner, batch, past-due action, protected hook,
  group, WP-CLI.
- **Tasks first, details later.** Order: In short → what you need first (if
  anything) → numbered steps → what each option does → examples → "How it
  works" → common questions. Internals (option names, hooks) go in a final
  **Technical details** section or in `developers/`.
- **One idea per sentence.** Sentences under ~20 words, paragraphs of 1–3
  sentences. Use lists for anything with 3+ parts.
- **Say where to click, every time.**
- **Tell readers what is safe.** Use a `[!CAUTION]` box before anything that
  can surprise them (stops events from running, deletes data, slows the site).
- US English, second person ("you"), present tense. No marketing hype; no
  "simply", "just", "easily", "seamlessly".
- Page titles and headings in sentence case.

## Page format

```md
# Page title

> [!TIP]
> **In short:** …

Intro paragraph…

## Do the task

1. Go to …
2. …

## Common questions

<details>
<summary>Question?</summary>

Answer.

</details>

---

**Related:** [Settings](../settings/overview.md) ·
[FAQ](../help/faq.md)
```

- One `#` heading per page (the title). Body headings start at `##`.
- Notes use GitHub alerts: `> [!NOTE]`, `> [!TIP]`, `> [!IMPORTANT]`,
  `> [!WARNING]`, `> [!CAUTION]`.
- FAQ answers go in `<details><summary>…</summary>` blocks (leave a blank line
  after `<summary>…</summary>` so the Markdown inside renders).
- Code in fenced blocks with a language: `php`, `bash`, `text`.
- **Links are relative to the file and end in `.md`:**
  `[Timeout](../settings/overview.md#timeout)`. Only link to files in the page
  list below. Link generously between related pages.
- End every page with a `---` line and a **Related:** line of 2–4 links.
- No screenshots yet. Don't add image placeholders.

## Links from the plugin

The plugin links to these pages with `$this->docs_url( 'folder/page.md',
'anchor' )` (`includes/Helpers/HelperFunctions.php`). If you rename a page or
a heading that the plugin links to, update the call:
`grep -rn "docs_url(\|'docs'" includes templates`.

## Page list

A new page also goes in `docs/_sidebar.md` (links start with `/`) and in
`docs/README.md`. Run `python3 .github/scripts/check-docs-links.py`; it fails
when a page is missing from the sidebar or a link is broken.

### getting-started/
1. `introduction.md` — The problems with WP Cron, what Action Scheduler is, what the plugin changes, tour of features.
2. `installation.md` — Requirements, install, activation (what migrates), where things are (settings, Scheduled Actions screen, links on the Plugins screen), notices.
3. `quick-start.md` — Install, check the Scheduled Actions screen, optional settings.
4. `glossary.md` — Plain definitions, one `##` per term.

### how-it-works/
1. `overview.md` — Where events are stored and who runs them, the `mwpcac` group, how WP Cron functions behave.
2. `activation-and-deactivation.md` — Migration on activation, moving back on deactivation, WP-CLI, updating, uninstall.
3. `events-kept-in-wp-cron.md` — Protected core hooks, events with object or long arguments, events added before the plugin, how to protect more hooks.
4. `multisite.md` — Network activation and deactivation, large networks, per-site settings.

### using/
1. `scheduled-actions-screen.md` — The Tools → Scheduled Actions screen, statuses, searching, running and canceling, the past-due notice, the admin bar **Tasks** link, WooCommerce.
2. `wp-cli.md` — The `wp action-scheduler` commands useful with this plugin.

### settings/
1. `overview.md` — The settings screen and every field (`###` per field label): what it does, default, allowed values.
2. `performance-tuning.md` — How batch size, concurrent batches, timeout and time limit work together; safe values.

### help/
1. `faq.md` 2. `troubleshooting.md` 3. `changelog.md` (same entries as `CHANGELOG.md` and `readme.txt`).

### developers/
1. `hooks.md` — Every `acswp/` action and filter, and the Action Scheduler filters the plugin sets.
2. `cron-functions.md` — What each WP Cron function returns while the plugin is active.
3. `data-reference.md` — Options, transients, the Action Scheduler group, what deactivation and uninstall remove.
