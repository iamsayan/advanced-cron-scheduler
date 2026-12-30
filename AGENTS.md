# AGENTS.md

Instructions for AI coding agents (Claude Code, Codex, Copilot, Cursor, etc.) and human contributors working on **Advanced Cron Scheduler for WordPress** (WordPress.org slug: `migrate-wp-cron-to-action-scheduler`).

## What this plugin does

It replaces WP Cron with the [Action Scheduler](https://actionscheduler.org) library:

- `includes/Core/Connection.php` hooks the `pre_*` cron filters (`pre_schedule_event`, `pre_reschedule_event`, `pre_unschedule_event`, `pre_unschedule_hook`, `pre_clear_scheduled_hook`, `pre_get_scheduled_event`) and stores events as Action Scheduler actions in the `mwpcac` group. Action Scheduler's queue runner runs them, not `wp-cron.php`.
- `includes/Base/LoadOrder.php` keeps the plugin first in the `active_plugins` option, so the cron filters exist before other plugins schedule events while they load. Network activated plugins cannot be reordered; `Connection::handle_extra_copy()` removes the first WP Cron copy they add and, when it comes back, keeps that event in WP Cron (option `acswp_early_events`).
- `includes/Core/MigrateActions.php` moves existing WP Cron events to Action Scheduler on activation and moves them back on deactivation.
- `includes/Helpers/HelperFunctions.php` → `get_protected_hooks()` lists core hooks that must stay in WP Cron.
- `includes/Core/TasksScreen.php` and `includes/Tasks/` filter **Tools > Scheduled Actions** to the `mwpcac` group when it is opened with `group=mwpcac`, as the plugin's own links do (`tasks_url()`). They extend Action Scheduler's view, list table and `ActionScheduler_DBStore`, so check them when the library is updated.
- `includes/Core/Settings.php` is the settings page (**Settings > Advanced Scheduler**, option `acswp_settings`): `get_tabs()` lists the tabs and fields, `templates/settings.php` is the markup, `assets/css/admin.css` and `assets/js/admin.js` (no build step) the look and saving. The look is shared with Simple Posts Ticker. and `includes/Core/Admin.php` applies those settings to Action Scheduler filters.
- `vendor/` is **committed** (WordPress.org needs it). Action Scheduler lives in `vendor/woocommerce/action-scheduler`.
- `docs/` is the user documentation (GitHub Markdown, also a Docsify website). The plugin links to it with `docs_url()`. See [Documentation](#documentation).

## The sync rule (most important)

**Every change to code must be reflected in the changelogs, the readme files and the docs in the same change (same commit / PR).** Never leave them out of date.

When you change anything under `includes/`, `templates/`, `assets/`, `migrate-wp-cron-to-action-scheduler.php`, `uninstall.php`, `composer.json` or `vendor/`, update all of these together:

| File | What to update |
| --- | --- |
| `CHANGELOG.md` | Add a line under the next version's `## x.y.z` heading. |
| `readme.txt` | Add the **same** line under `= x.y.z =` in `== Changelog ==`. |
| `docs/help/changelog.md` | The same change, as a plain sentence under the version's **Security**, **Bug fixes** or **Improvements** heading (no prefix; may be grouped by area). |
| `docs/` pages | The pages that describe what you changed. See the table in [Documentation](#documentation). |
| `readme.txt` header | `Stable tag`, `Tested up to`, `Requires at least`, `Requires PHP` when they change. |
| `migrate-wp-cron-to-action-scheduler.php` | `Version:`, `Requires at least:`, `Requires PHP:` in the header, and `$version`, `$wordpress_version`, `$php_version` in the `ACSWP` class. |
| `README.md` | Requirements, How it works, Settings, Filters sections when behaviour, settings, filters or requirements change. |
| `readme.txt` description / FAQ | When behaviour that users see changes. |
| `languages/migrate-wp-cron-to-action-scheduler.pot` | When translatable strings change: run `composer pot` (needs WP-CLI). |

### Version numbers

- If the current version in the plugin header has **already been released** (a `v<version>` git tag exists: `git tag -l`), start a new version: bump the patch number (`1.1.5` → `1.1.6`) for fixes, the minor number for new features or raised requirements.
- If it has **not been released yet**, add your lines to the existing unreleased entry. Do not create a second new version.
- These must always be the same version: plugin header `Version:`, `ACSWP::$version`, `readme.txt` `Stable tag`, the top entry of `CHANGELOG.md`, the top entry of the `readme.txt` changelog. The deploy workflow fails if they differ from the release tag.
- Release date line format: `Release Date: 16th December, 2026`. Set it to the actual release day when releasing.

### Changelog line format

Same text in `CHANGELOG.md` and `readme.txt`, one line per change, written for site owners, with one of these prefixes:

```
* Added: ...
* Fixed: ...
* Security: ...
* Improved: ...
* Tweak: ...
* Removed: ...
* Updated: Action Scheduler library to vX.Y.Z.
* Minimum PHP supported version is now X.Y.
* Minimum WordPress supported version is now X.Y.
* Tested up to WordPress X.Y.
```

`CHANGELOG.md` uses `## x.y.z` headings; `readme.txt` uses `= x.y.z =` headings. Newest version on top. Do not edit old entries.

### Checklist before you finish

1. `find . -name '*.php' -not -path './vendor/*' -print0 | xargs -0 -n1 php -l` passes.
2. Changelog lines added to `CHANGELOG.md` and `readme.txt` (identical text) and to `docs/help/changelog.md`.
3. All version numbers listed above agree.
4. `README.md` and the `readme.txt` description/FAQ still describe how the plugin really works.
5. If requirements changed: plugin header, `ACSWP` class properties, `readme.txt` header, `composer.json` (`require.php`) and `README.md` all agree.
6. New files that must not ship to WordPress.org are added to `.distignore`.
7. `python3 .github/scripts/check-docs-links.py` reports 0 problems.
8. Search the docs for the old behavior or label you changed (`grep -rn "old label" docs README.md readme.txt`) and fix what is left.
9. If you changed how WP Cron calls, migration or settings work, add or update a test in `tests/integration/` (see [Tests](#tests)).

## Coding rules

- Target PHP 7.2+ and WordPress 6.9+ (see the `ACSWP` class). Do not use newer PHP syntax.
- Follow WordPress Coding Standards (`phpcs.xml`). Text domain: `migrate-wp-cron-to-action-scheduler`.
- Every PHP file starts with `defined( 'ABSPATH' ) || exit;` (except `uninstall.php`, which checks `WP_UNINSTALL_PLUGIN`).
- Escape all output (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`). Sanitize all input; new settings must be handled in `Settings::sanitize_settings()`.
- Every request that changes data needs a nonce check **and** a capability check (`manage_options`).
- Do not add capability checks inside activation/deactivation hooks: they break WP-CLI.
- Plugin hooks use the `acswp/` prefix through `Hooker::do_action()` / `Hooker::do_filter()`. Document new public hooks in `docs/developers/hooks.md` and the Filters list in `README.md`.
- **Links to the docs:** build them with `$this->docs_url( 'folder/page.md', 'anchor' )` (or the `docs` key of a field in `Settings::get_tabs()`) from the `HelperFunctions` trait; never hard-code the docs address. It is the only place to change if the docs move.
- Use the Action Scheduler API (`as_*` functions, `ActionScheduler::store()`), not raw SQL on its tables. Keep the `mwpcac` group name: existing sites depend on it.
- Never remove a WP Cron event before the matching Action Scheduler action is stored, and never cancel actions before WP Cron is saved: events must not be lost or run twice.
- In the `pre_*` cron filters, return `null` when this plugin does not handle the event (protected hook, Action Scheduler not ready, event not in Action Scheduler) so WordPress core uses WP Cron. Only events whose arguments pass `Scheduler::can_store_args()` (scalars/arrays, JSON ≤ 8000 chars) may go to Action Scheduler.
- Multisite: activation/deactivation receive `$network_wide`; network-wide work must run for every site (`MigrateActions::for_each_site()`).
- Do not add hooks to `get_protected_hooks()` lightly: existing sites already have those events in Action Scheduler.

## Documentation

`docs/` holds the user docs as plain GitHub Markdown (no build). `docs/README.md` is the index and `docs/WRITING.md` is the style guide: read it before you write a page (exact UI labels and defaults from the code, plain language, relative `.md` links, an "In short" box on every page). `docs/` is in `.distignore`, so it is not shipped to WordPress.org.

| You changed | Also update |
| --- | --- |
| A settings field: label, help text, default, minimum (`Settings.php`, `Admin.php`) | `docs/settings/overview.md`, `docs/settings/performance-tuning.md` for the four performance fields, and `docs/developers/data-reference.md` if a key changed |
| How WP Cron calls are handled (`Connection.php`, `Scheduler.php`) | `docs/how-it-works/overview.md` and `docs/developers/cron-functions.md` |
| Activation, deactivation, migration, uninstall (`MigrateActions.php`, `Activate.php`, `Deactivate.php`, `uninstall.php`) | `docs/how-it-works/activation-and-deactivation.md`, `docs/how-it-works/multisite.md`, `docs/developers/data-reference.md` |
| Protected hooks or which events stay in WP Cron | `docs/how-it-works/events-kept-in-wp-cron.md` |
| Load order (`LoadOrder.php`) | `docs/how-it-works/overview.md` ("Tasks scheduled very early"), `docs/how-it-works/multisite.md` |
| A hook (added, removed, new parameter) | `docs/developers/hooks.md` and the Filters list in `README.md` |
| An option, transient or what deactivation/uninstall removes | `docs/developers/data-reference.md` |
| Notices, links on the Plugins screen, admin bar | `docs/getting-started/installation.md` and `docs/using/scheduled-actions-screen.md` |
| Requirements | `docs/getting-started/installation.md` and `docs/WRITING.md`, as well as the files in the sync table |
| Action Scheduler version | `docs/README.md` is version-free; check `docs/using/` and `docs/settings/` against the new library defaults |
| A docs page added | Link it from `docs/README.md` and add it to `docs/_sidebar.md` (the link checker fails if it is missing) |
| A docs page renamed, moved or a heading renamed | Every link to it: other docs pages, `README.md`, `readme.txt` and the links the plugin opens (`grep -rn "docs_url(\|'docs' =>" includes templates`) |

`python3 .github/scripts/check-docs-links.py` checks every relative link and `#anchor` in `docs/` and `README.md`, the sidebar, and every docs link of the plugin in `includes/` and `templates/`. The deploy workflow runs it too.

### Docs website

The same Markdown files are also a website on GitHub Pages (repository **Settings → Pages**: source "Deploy from a branch", branch `main`, folder `/docs`). The site is [Docsify](https://docsify.js.org/), which renders the `.md` files in the browser, so there is no build and the pages read the same on github.com.

- `docs/index.html` loads Docsify from jsDelivr at pinned versions with `integrity` hashes. To upgrade, change the version and compute the new hash from the published file (`openssl dgst -sha384 -binary FILE | openssl base64 -A`); a wrong hash stops the site from loading.
- `docs/_sidebar.md` is the site menu. Its links start with `/` (from the `docs/` folder).
- `docs/theme.css` holds the colors and small style changes; `docs/.nojekyll` stops GitHub from running Jekyll on the folder.
- Preview locally with `python3 -m http.server 8300 --directory docs` and open `http://127.0.0.1:8300/`.
- Pages keep using relative `.md` links and GitHub alerts (`> [!TIP]`). Do not add front matter or Docsify-only syntax to the pages.

## Tests

`tests/integration/*-test.php` run inside a real WordPress with the plugin active. Each test runs in a database transaction that is rolled back, so it leaves the site as it was. `.github/workflows/tests.yml` runs them on every push and pull request against the minimum WordPress version (6.9) and the latest, after a PHP 7.2 syntax check, the docs link check and a version check.

- One file: `wp eval-file tests/integration/cron-functions-test.php` (from the WordPress folder, with the plugin active).
- Everything, including activation and deactivation with WP-CLI: `.github/scripts/run-integration-tests.sh /path/to/wordpress [plugin-folder]`.
- A new test file must end in `-test.php`, require `bootstrap.php` and call `acswp_run_test()`. It exits with 1 when a check fails.

## Automatic updates: Action Scheduler and "Tested up to"

`.github/workflows/auto-update.yml` runs every day (and from **Actions → Automatic updates → Run workflow**, where you can also pick an Action Scheduler version). It looks for two things:

- a newer [Action Scheduler release](https://github.com/woocommerce/action-scheduler/releases) than the one in `composer.lock`;
- a newer WordPress version (major.minor, from the WordPress.org API) than `Tested up to` in `readme.txt`.

When it finds one or both, it makes **one** plugin release for them:

1. For Action Scheduler: `composer update woocommerce/action-scheduler`.
2. `.github/scripts/prepare-release.py` bumps the plugin version (patch; minor when the requirements rise or Action Scheduler has a new major version) and follows the sync rule above:
   - the changelog lines (`* Updated: Action Scheduler library to vX.Y.Z.`, `* Tested up to WordPress X.Y.`) in `CHANGELOG.md`, `readme.txt` and `docs/help/changelog.md`;
   - `Tested up to` in `readme.txt` and "tested up to" in `README.md`;
   - the bundled version in `README.md` and the plugin version in `docs/README.md` and `docs/WRITING.md`;
   - when the new Action Scheduler's `Requires at least` or `Requires PHP` is higher than the plugin's: the plugin header, the `ACSWP` class, `readme.txt` (header and FAQ), `composer.json`, `README.md`, `AGENTS.md`, `docs/WRITING.md`, `docs/getting-started/installation.md` and `docs/help/troubleshooting.md`, plus a `* Minimum ... supported version is now X.Y.` line.
3. It pushes the branch `automation/update-as-X.Y.Z-wp-X.Y` (only the parts that changed) and runs `tests.yml` on it: on the minimum WordPress and PHP read from the `ACSWP` class (so a raised requirement is tested on the new minimum) and on the newest WordPress (so "Tested up to" rises only when the tests passed on it).
4. **Released automatically** when the tests pass, Action Scheduler keeps its major version, and the plugin version on `main` was already released (a `v` tag exists). Then it fast-forwards `main`, creates the GitHub release `v<version>` and calls `deploy.yml`, which deploys to WordPress.org. A raised WordPress or PHP requirement is released too: WordPress does not offer the update to sites that do not meet it.
5. **Pull request** otherwise (or if the release step fails, for example because `main` changed meanwhile). Review it: read the Action Scheduler changelog for breaking changes, check `docs/using/` and `docs/settings/` against the new defaults, then merge and publish the release by hand. If the tests fail on a new WordPress, fix the plugin first.

To try again, delete the `automation/update-...` branch. The repository settings it needs:

- **Settings → Actions → General → Workflow permissions**: "Read and write permissions" and "Allow GitHub Actions to create and approve pull requests".
- `main` requires a pull request, and the workflow's own token cannot push past that. For the automatic release, add the repository secret `RELEASE_TOKEN` (**Settings → Secrets and variables → Actions**): a fine-grained personal access token of a repository admin, for this repository only, with **Contents: Read and write** and nothing else, and an expiry date. Renew it before it expires. Without it (or when it has expired) every update becomes a pull request. The token is used only to push to `main`; the release itself is created with the workflow's own token so `deploy.yml` runs once.

By hand, the same steps are:

```bash
composer update woocommerce/action-scheduler --no-dev -o
python3 .github/scripts/prepare-release.py --old 4.2.0 --new 4.2.1 --tested-up-to 7.3
```

(Leave out `--old`/`--new` or `--tested-up-to` for the part that did not change.) Then review the diff, add your own changelog lines for anything else, and commit the whole `vendor/` change.

## Images on wordpress.org

`.wordpress-org/` holds the banners, icons and screenshots. The SVN `assets/` folder is made identical to it, so **a file removed there is deleted on wordpress.org**. Keep the captions under `== Screenshots ==` in `readme.txt` in the same order.

`.github/workflows/assets.yml` publishes the images and `readme.txt` without a release when an image changes on `main`, or by hand (**Actions → Update images on WordPress.org → Run workflow**). It stops when other shipped files differ from the released version; the images then go out with the next release.

## Test builds

To let someone test a fix before it is released, share the zip of the `dev-build` pre-release: https://github.com/iamsayan/advanced-cron-scheduler/releases/download/dev-build/migrate-wp-cron-to-action-scheduler.zip

- `.github/workflows/dev-build.yml` rebuilds it on every push to `main` that changes plugin code (not docs, tests or Markdown), and from **Actions → Development build → Run workflow** for any branch. The link stays the same; the `dev-build` tag moves to the new commit.
- The version inside is always the one in the plugin file, never the next one: `1.1.6-dev.<commit>` while `v1.1.6` is not released, and `1.1.6.1-dev.<commit>` after that. WordPress does not offer the current release as an update over it, and the next release (1.1.7, 1.2.0 or 2.0.0) replaces it.
- To build the same zip locally: `bash .github/scripts/build-zip.sh 1.1.6-dev.test`, which writes `dist/migrate-wp-cron-to-action-scheduler.zip` (git-ignored). Without a version, the version in the code is kept.
- `deploy.yml` skips pre-releases, so a test build never reaches WordPress.org. Never publish a pre-release meant for WordPress.org; publish a normal release.

## Releasing

1. Make sure the sync rule above is met and set the release date in `CHANGELOG.md`, `readme.txt` and `docs/help/changelog.md`. Update the version in `docs/README.md` and `docs/WRITING.md`.
2. Merge to `main`, then publish a GitHub release with tag `v<version>` (for example `v1.1.6`).
3. `.github/workflows/deploy.yml` (also called by the automatic update workflow) checks the versions, deploys to WordPress.org SVN with `10up/action-wordpress-plugin-deploy` and attaches the zip to the release. It needs the `SVN_USERNAME` and `SVN_PASSWORD` secrets in the `wp.org plugin` environment.
