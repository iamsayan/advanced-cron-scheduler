#!/usr/bin/env python3
"""Prepare an automatic plugin release.

Used by .github/workflows/auto-update.yml for two kinds of change, alone or
together:

* a new Action Scheduler version (--old/--new). Run it after
  `composer update woocommerce/action-scheduler`, so that
  vendor/woocommerce/action-scheduler holds the new version;
* a new WordPress version the plugin was tested with (--tested-up-to X.Y).

It follows the sync rule in AGENTS.md:

* bumps the plugin version (patch; minor when Action Scheduler raises the
  WordPress or PHP requirement, which the plugin then requires too, or has a
  new major version) in the plugin
  header, the ACSWP class, readme.txt (Stable tag), docs/README.md and
  docs/WRITING.md;
* adds the changelog lines to CHANGELOG.md, readme.txt and
  docs/help/changelog.md with today's date;
* updates README.md (bundled version, "tested up to"), readme.txt
  (Tested up to) and, when they rise, the WordPress and PHP requirements
  everywhere they are listed.

If the current plugin version has no git tag yet (unreleased work on main),
it does not start a new version: it adds the lines to the unreleased entry
and asks for a pull request instead of a release.

It prints the decision as key=value lines (and appends them to
$GITHUB_OUTPUT when set):

    mode=release|pr   release: safe to release automatically.
    version=X.Y.Z     the plugin version to release.
    reason=...        why a pull request is needed (mode=pr).

The release notes are written to the file given with --notes.

Usage: prepare-release.py [--old 4.2.0 --new 4.2.1] [--tested-up-to 7.3] [--date 2026-12-16] [--notes FILE]
"""

import argparse
import datetime
import os
import re
import subprocess
import sys

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..'))
MAIN = 'migrate-wp-cron-to-action-scheduler.php'
AS_FILE = 'vendor/woocommerce/action-scheduler/action-scheduler.php'
AS_RELEASES = 'https://github.com/woocommerce/action-scheduler/releases/tag/'


def path(name):
    return os.path.join(ROOT, name)


def read(name):
    with open(path(name), encoding='utf-8') as handle:
        return handle.read()


def write(name, text):
    with open(path(name), 'w', encoding='utf-8') as handle:
        handle.write(text)


def sub(name, pattern, repl, count=1, required=True, flags=re.M):
    """Regex replace in a file; fail loudly when a required pattern is missing."""
    text = read(name)
    new, found = re.subn(pattern, repl, text, count=count, flags=flags)
    if required and not found:
        sys.exit('Could not find %r in %s' % (pattern, name))
    if new != text:
        write(name, new)
    return found


def header(text, field):
    match = re.search(r'^\s*\*?\s*' + re.escape(field) + r':\s*(\S+)', text, re.M)
    return match.group(1) if match else None


def vtuple(version):
    return tuple(int(part) for part in re.findall(r'\d+', version))


def ordinal_date(day):
    """16th December, 2026: the format of the release date lines."""
    number = day.day
    suffix = 'th' if 11 <= number % 100 <= 13 else {1: 'st', 2: 'nd', 3: 'rd'}.get(number % 10, 'th')
    return '%d%s %s, %d' % (number, suffix, day.strftime('%B'), day.year)


def tag_exists(version):
    out = subprocess.run(['git', 'tag', '-l', 'v' + version], cwd=ROOT, capture_output=True, text=True, check=True)
    return bool(out.stdout.strip())


def first_section(text, heading_re):
    """Start and end offsets of the first section whose heading matches."""
    start = re.search(heading_re, text, re.M)
    if not start:
        return None
    nxt = re.compile(heading_re, re.M).search(text, start.end())
    return start.start(), (nxt.start() if nxt else len(text))


def merge_into_section(section, entries, prefix):
    """Add entries to an unreleased changelog section.

    Each entry is (line, pattern). When the pattern already matches a line of
    the section (for example an earlier "Updated: Action Scheduler library to
    v4.2.0" line), only the matched part is replaced, so extra text on that
    line is kept and the change is not listed twice.
    """
    for line, pattern, replacement in entries:
        if pattern and re.search(pattern, section, re.M):
            section = re.sub(pattern, replacement, section, count=1, flags=re.M)
        else:
            section = section.rstrip('\n') + '\n' + prefix + line + '\n\n'
    return section


def add_lines_to_text_changelog(name, heading_re, new_heading, date_line, entries, unreleased):
    """CHANGELOG.md / readme.txt: `* Prefix: text` lines under a version heading."""
    text = read(name)
    if unreleased:
        start, end = first_section(text, heading_re)
        text = text[:start] + merge_into_section(text[start:end], entries, '') + text[end:]
    else:
        match = re.search(heading_re, text, re.M)
        block = '%s\n%s\n\n%s\n\n' % (new_heading, date_line, '\n'.join(e[0] for e in entries))
        text = text[:match.start()] + block + text[match.start():]
    write(name, text)


def add_docs_changelog(entries, version, date, unreleased):
    """docs/help/changelog.md: plain sentences under ### Improvements."""
    name = 'docs/help/changelog.md'
    text = read(name)
    heading_re = r'^## \d+\.\d+\.\d+'
    if unreleased:
        start, end = first_section(text, heading_re)
        text = text[:start] + merge_into_section(text[start:end], entries, '- ') + text[end:]
    else:
        match = re.search(heading_re, text, re.M)
        bullets = '\n'.join('- ' + e[0] for e in entries)
        block = '## %s\n\nRelease date: %s\n\n### Improvements\n\n%s\n\n' % (version, date, bullets)
        text = text[:match.start()] + block + text[match.start():]
    write(name, text)


def main():
    parser = argparse.ArgumentParser(description=__doc__.split('\n')[0])
    parser.add_argument('--old', help='Action Scheduler version before the update')
    parser.add_argument('--new', help='Action Scheduler version after the update')
    parser.add_argument('--tested-up-to', help='WordPress version (X.Y) the plugin was tested with')
    parser.add_argument('--date', help='Release date, YYYY-MM-DD (default: today, UTC)')
    parser.add_argument('--notes', help='Write the release notes to this file')
    args = parser.parse_args()

    if bool(args.old) != bool(args.new):
        sys.exit('Give both --old and --new, or neither.')
    if not args.new and not args.tested_up_to:
        sys.exit('Nothing to do: give --old/--new, --tested-up-to or both.')
    if args.tested_up_to and not re.match(r'^\d+\.\d+$', args.tested_up_to):
        sys.exit('--tested-up-to must look like 7.3 (major.minor).')

    day = datetime.date.fromisoformat(args.date) if args.date else datetime.datetime.now(datetime.timezone.utc).date()
    date = ordinal_date(day)

    main_text = read(MAIN)
    current = header(main_text, 'Version')
    wp_now = re.search(r"\$wordpress_version = '([^']+)'", main_text).group(1)
    php_now = re.search(r"\$php_version = '([^']+)'", main_text).group(1)
    wp_need, php_need, major = wp_now, php_now, False

    if args.new:
        as_text = read(AS_FILE)
        installed = header(as_text, 'Version')
        if installed != args.new:
            sys.exit('vendor has Action Scheduler %s, expected %s: run composer update first.' % (installed, args.new))
        wp_need = header(as_text, 'Requires at least') or wp_now
        php_need = header(as_text, 'Requires PHP') or php_now
        major = vtuple(args.new)[0] != vtuple(args.old)[0]

    tested_now = header(read('readme.txt'), 'Tested up to')
    if args.tested_up_to and vtuple(args.tested_up_to) <= vtuple(tested_now):
        sys.exit('readme.txt already says Tested up to: %s.' % tested_now)

    raise_wp = vtuple(wp_need) > vtuple(wp_now)
    raise_php = vtuple(php_need) > vtuple(php_now)
    released = tag_exists(current)

    reasons = []
    if not released:
        reasons.append('version %s on main is not released yet (no v%s tag), so the update was added to it' % (current, current))
    if major:
        reasons.append('Action Scheduler %s is a new major version, which can have breaking changes' % args.new)
    # A raised WordPress or PHP requirement is released automatically (as a
    # minor version): WordPress does not offer the update to sites that do not
    # meet the new requirements, and the tests run on the new minimum.

    if not released:
        version = current
    else:
        parts = list(vtuple(current)) + [0, 0]
        if major or raise_wp or raise_php:
            version = '%d.%d.0' % (parts[0], parts[1] + 1)
        else:
            version = '%d.%d.%d' % (parts[0], parts[1], parts[2] + 1)

    # Version numbers.
    sub(MAIN, r'^(\s*\*\s*Version:\s*)\S+', r'\g<1>' + version)
    sub(MAIN, r"(public \$version = ')[^']+'", r'\g<1>' + version + "'")
    sub('readme.txt', r'^(Stable tag:\s*)\S+', r'\g<1>' + version)
    sub('docs/README.md', r'version \*\*\d+(?:\.\d+)*\*\*', 'version **%s**' % version)
    sub('docs/WRITING.md', r'Advanced Cron Scheduler \*\*\d+(?:\.\d+)*\*\*', 'Advanced Cron Scheduler **%s**' % version)

    # Changelog lines (same text in CHANGELOG.md and readme.txt). Each entry:
    # (line for a new version, pattern of the same change in an unreleased
    # entry, replacement for the matched part).
    lines, docs_lines = [], []
    if args.new:
        sub('README.md', r'^(\* Bundled library: Action Scheduler )\S+', r'\g<1>' + args.new)
        lines.append(('* Updated: Action Scheduler library to v%s.' % args.new, r'(Action Scheduler library to v)\d+(?:\.\d+)*', r'\g<1>' + args.new))
        docs_lines.append(('Action Scheduler library updated to %s.' % args.new, r'(Action Scheduler library updated to )\d+(?:\.\d+)*', r'\g<1>' + args.new))
    if raise_wp:
        lines.append(('* Minimum WordPress supported version is now %s.' % wp_need, r'^(\* Minimum WordPress supported version is now )\d+(?:\.\d+)*', r'\g<1>' + wp_need))
        docs_lines.append(('WordPress %s or newer is required.' % wp_need, None, None))
    if raise_php:
        lines.append(('* Minimum PHP supported version is now %s.' % php_need, r'^(\* Minimum PHP supported version is now )\d+(?:\.\d+)*', r'\g<1>' + php_need))
        docs_lines.append(('PHP %s or newer is required.' % php_need, None, None))
    if args.tested_up_to:
        sub('readme.txt', r'^(Tested up to:\s*)\S+', r'\g<1>' + args.tested_up_to)
        sub('README.md', r'\(tested up to \d+(?:\.\d+)*\)', '(tested up to %s)' % args.tested_up_to)
        lines.append(('* Tested up to WordPress %s.' % args.tested_up_to, r'(Tested up to WordPress )\d+(?:\.\d+)*', r'\g<1>' + args.tested_up_to))
        docs_lines.append(('Tested up to WordPress %s.' % args.tested_up_to, r'(Tested up to WordPress )\d+(?:\.\d+)*', r'\g<1>' + args.tested_up_to))

    add_lines_to_text_changelog('CHANGELOG.md', r'^## \d+\.\d+\.\d+', '## ' + version, 'Release Date: ' + date, lines, not released)
    readme = read('readme.txt')
    cut = readme.index('== Changelog ==')
    tail_name = 'readme.txt.tail'
    write(tail_name, readme[cut:])
    try:
        add_lines_to_text_changelog(tail_name, r'^= \d+\.\d+\.\d+ =', '= %s =' % version, 'Release Date: ' + date, lines, not released)
        write('readme.txt', readme[:cut] + read(tail_name))
    finally:
        os.remove(path(tail_name))
    add_docs_changelog(docs_lines, version, date, not released)

    # Raised requirements, everywhere they are listed (see AGENTS.md).
    if raise_wp:
        sub(MAIN, r'^(\s*\*\s*Requires at least:\s*)\S+', r'\g<1>' + wp_need)
        sub(MAIN, r"(\$wordpress_version = ')[^']+'", r'\g<1>' + wp_need + "'")
        sub('readme.txt', r'^(Requires at least:\s*)\S+', r'\g<1>' + wp_need)
        sub('readme.txt', r'running on WordPress version \d+(?:\.\d+)* or later', 'running on WordPress version %s or later' % wp_need, required=False)
        sub('README.md', r'^\* WordPress \d+(?:\.\d+)* or later', '* WordPress %s or later' % wp_need)
        sub('AGENTS.md', r'WordPress \d+(?:\.\d+)*\+', 'WordPress %s+' % wp_need)
        sub('docs/WRITING.md', r'WordPress \d+(?:\.\d+)*\+', 'WordPress %s+' % wp_need)
        sub('docs/getting-started/installation.md', r'^\| WordPress \| \d+(?:\.\d+)* \|', '| WordPress | %s |' % wp_need)
        sub('docs/getting-started/installation.md', r'(older than WordPress )\d+(?:\.\d+)*', r'\g<1>' + wp_need, count=0)
        sub('docs/getting-started/installation.md', r'(update it to version )\d+(?:\.\d+)*', r'\g<1>' + wp_need, required=False)
        sub('docs/help/troubleshooting.md', r'(older than WordPress )\d+(?:\.\d+)*', r'\g<1>' + wp_need)
    if raise_php:
        sub(MAIN, r'^(\s*\*\s*Requires PHP:\s*)\S+', r'\g<1>' + php_need)
        sub(MAIN, r"(\$php_version = ')[^']+'", r'\g<1>' + php_need + "'")
        sub('readme.txt', r'^(Requires PHP:\s*)\S+', r'\g<1>' + php_need)
        sub('README.md', r'^\* PHP \d+(?:\.\d+)* or later', '* PHP %s or later' % php_need)
        sub('composer.json', r'("php":\s*">=)\d+(?:\.\d+)*', r'\g<1>' + php_need)
        sub('AGENTS.md', r'PHP \d+(?:\.\d+)*\+ and', 'PHP %s+ and' % php_need)
        sub('docs/WRITING.md', r'PHP \d+(?:\.\d+)*\+', 'PHP %s+' % php_need)
        sub('docs/getting-started/installation.md', r'^\| PHP \| \d+(?:\.\d+)* \|', '| PHP | %s |' % php_need)

    mode = 'pr' if reasons else 'release'
    summary = []
    if args.new:
        summary.append('Updates the bundled [Action Scheduler](%s%s) library from %s to **%s**.' % (AS_RELEASES, args.new, args.old, args.new))
    if args.tested_up_to:
        summary.append('Tested up to **WordPress %s**: the integration tests passed on it.' % args.tested_up_to)
    if raise_wp or raise_php:
        summary.append('The minimum requirements rise with Action Scheduler. WordPress does not offer this update to sites that do not meet them.')
    notes = ['## Advanced Cron Scheduler %s' % version, ''] + '\n\n'.join(summary).split('\n') + [
        '',
        '**Requirements:** WordPress %s or newer, PHP %s or newer.' % (wp_need, php_need),
        '',
        '### Changelog',
        '',
    ] + [e[0] for e in lines] + ['', 'Prepared automatically by the update workflow after the tests passed.']
    if args.notes:
        with open(args.notes, 'w', encoding='utf-8') as handle:
            handle.write('\n'.join(notes) + '\n')

    output = ['mode=' + mode, 'version=' + version, 'reason=' + '; '.join(reasons)]
    print('\n'.join(output))
    if os.environ.get('GITHUB_OUTPUT'):
        with open(os.environ['GITHUB_OUTPUT'], 'a', encoding='utf-8') as handle:
            handle.write('\n'.join(output) + '\n')


if __name__ == '__main__':
    main()
