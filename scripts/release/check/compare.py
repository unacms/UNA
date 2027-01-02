#!/usr/bin/env python3
"""
Compares an upgraded site with a fresh one, both started with site.sh, and prints every difference.

  compare.py <fresh site name> <upgraded site name> [--report FILE] [--samples N]

Compared:
  versions   sys_modules: name and version
  schema     tables, columns, keys (mysqldump --no-data)
  data       rows of the settings tables (sys_* and others that install SQL fills), matched by content:
             a row's own auto-increment id and times are left out, a reference to another row's id
             (REFS) is compared by the columns that name that row, and the columns in EXCEPTIONS are
             listed with how many rows they differ in; language strings are compared by key and
             language
  files      the two site folders, without caches, logs, uploads and update packs

An upgrade is complete when nothing is listed, or what is listed is explained.
Only the standard library is used.
"""

import argparse
import collections
import filecmp
import os
import re
import subprocess
import sys

HERE = os.path.dirname(os.path.abspath(__file__))

# Tables whose rows are what a site did, not how it is set up.
SKIP_TABLES = re.compile(
    r'^(sys_sessions|sys_keys|sys_migrations|sys_files.*|sys_images.*|sys_transcoder_.*queue.*|sys_storage_(ghosts|tokens|deletions)'
    r'|sys_queue_.*|sys_cmts_.*|sys_profiles.*|sys_accounts.*|sys_localization_(keys|strings)|sys_modules_file_tracks'
    r'|sys_admin_log|sys_api_(tokens|idempotency|rate_limits)|sys_cron_jobs_.*|sys_search_.*|sys_statistics.*|sys_audit.*'
    r'|sys_agents_(vector|messages|chats|automators_.*log).*|sys_seo_.*|sys_logs.*|sys_alerts_log|bx_analytics_.*'
    r'|sys_acl_levels_members|sys_acl_actions_track|sys_categories2objects|sys_pages_blocks_data|sys_pages_wiki_blocks'
    r'|sys_privacy_defaults|sys_std_widgets_bookmarks)$')
# Columns that differ between any two installs: a row's own auto-increment id, times, and secrets made per
# site. A table's auto-increment column is left out wherever it is called.
SKIP_COLUMNS = re.compile(
    r'^(id|ID|added|changed|created|updated|date|ts|when|time|installed|last_.*|.*_date|hash|secret|text_updated)$')
# Options whose value belongs to the site: keys, the time of install, what cron or the first requests wrote.
SITE_OPTIONS = re.compile(
    r'^(sys_iconset_default|sys_revision|sys_install_time|sys_.*_(key|secret|salt|token|hash)|sys_cron_time|sys_site_title|site_title|sys_site_email'
    r'|sys_storage_.*_(time|ts)|sys_upgrade_channel|sys_template_cache_.*|.*_last_(run|time|check).*|sys_oauth_.*|sys_eq_time'
    r'|sys_transcoder_queue_storage|sys_css_media.*|sys_api_secret.*)$')
# Columns that hold another row's auto-increment id, which differs between two installs: compared by the
# columns that name that row. table.column => (table, naming columns).
REFS = {
    'sys_options.category_id': ('sys_options_categories', ['name']),
    'sys_options_categories.type_id': ('sys_options_types', ['name']),
    'sys_acl_matrix.IDAction': ('sys_acl_actions', ['Module', 'Name']),
    'sys_objects_menu.template_id': ('sys_menu_templates', ['template']),
    'sys_menu_items.parent_id': ('sys_menu_items', ['set_name', 'name']),
    'sys_alerts.handler_id': ('sys_alerts_handlers', ['name']),
    'sys_objects_page.layout_id': ('sys_pages_layouts', ['name']),
    'sys_pages_layout_columns.layout_id': ('sys_pages_layouts', ['name']),
    'sys_std_roles_actions2roles.role_id': ('sys_std_roles', ['name']),
    'sys_std_roles_actions2roles.action_id': ('sys_std_roles_actions', ['name']),
    'sys_std_pages_widgets.page_id': ('sys_std_pages', ['name']),
    'sys_std_pages_widgets.widget_id': ('sys_std_widgets', ['module', 'type', 'caption']),
}
# Columns left out on purpose, each with why: what a new site gets and an updated site keeps as it was. They
# are listed in the report, with the number of rows they differ in, so an exception that no longer hides
# anything shows and can go. table.column => reason.
_ICONS = 'icon names: a new site uses the Lucide set (sys_iconset_default), an updated one keeps Font Awesome'
EXCEPTIONS = dict([(c, _ICONS) for c in (
    'sys_acl_levels.Icon', 'sys_badges.icon', 'sys_categories.icon', 'sys_form_inputs.icon', 'sys_grid_actions.icon',
    'sys_menu_items.icon', 'sys_objects_auths.Icon', 'sys_options_types.icon', 'sys_pages_blocks.icon',
    'sys_pages_layouts.icon', 'sys_statistics.icon', 'sys_std_pages.icon', 'sys_std_widgets.icon',
    'sys_storage_mime_types.icon', 'sys_storage_mime_types.icon_font')] + [
    ('sys_objects_grid.engine', 'grids: a new site renders every grid with AG Grid, an updated one only those a migration switched'),
])
FILES_SKIP = {'cache', 'cache_public', 'logs', 'tmp', 'storage', 'updates', 'scripts', 'install'}


def site(name, *args):
    result = subprocess.run([os.path.join(HERE, 'site.sh'), args[0], name] + list(args[1:]), capture_output=True)
    if result.returncode != 0:
        sys.exit('compare.py: site.sh %s %s: %s' % (args[0], name, result.stderr.decode(errors='replace').strip()[-400:]))
    return result.stdout.decode(errors='replace')


def rows(name, query):
    return [line.split('\t') for line in site(name, 'sql', query).split('\n') if line]


def schema(name):
    text = re.sub(r' AUTO_INCREMENT=\d+', '', site(name, 'dump', '--no-data', '--skip-comments', '--skip-dump-date'))
    tables = {}
    for match in re.finditer(r'CREATE TABLE `([^`]+)` \((.*?)\n\) ENGINE', text, re.S):
        tables[match.group(1)] = {line.strip().rstrip(',') for line in match.group(2).strip().split('\n')}
    return tables


def table_rows(name, table, columns):
    def expression(c):
        target = REFS.get('%s.%s' % (table, c))
        if target:
            # The row it points to, by name; an id that points nowhere stays a number.
            naming = "CONCAT_WS(' / ', %s)" % ', '.join('r.`%s`' % k for k in target[1])
            value = "COALESCE((SELECT %s FROM `%s` r WHERE r.`id` = t.`%s` LIMIT 1), t.`%s`)" % (naming, target[0], c, c)
        else:
            value = 't.`%s`' % c
        return "COALESCE(REPLACE(REPLACE(%s, '\\t', ' '), '\\n', '\\\\n'), 'NULL')" % value
    select = ', '.join(expression(c) for c in columns)
    return collections.Counter(tuple(r) for r in rows(name, 'SELECT %s FROM `%s` t' % (select, table)))


def language_strings(name):
    query = ("SELECT k.`Key`, l.`Name`, REPLACE(REPLACE(s.`String`, '\\t', ' '), '\\n', '\\\\n') FROM `sys_localization_strings` s "
             "JOIN `sys_localization_keys` k ON k.`ID` = s.`IDKey` JOIN `sys_localization_languages` l ON l.`ID` = s.`IDLanguage`")
    # Keys with a number at the end are made for one site: form fields and pages an admin or a seed added.
    return {(r[0], r[1]): (r[2] if len(r) > 2 else '') for r in rows(name, query) if not re.search(r'_\d{9,}$', r[0])}


def files(root):
    found = {}
    for folder, dirs, names in os.walk(root):
        rel = os.path.relpath(folder, root)
        dirs[:] = [d for d in dirs if not (rel == '.' and d in FILES_SKIP) and d != 'updates']
        for n in names:
            found[os.path.normpath(os.path.join(rel, n))] = os.path.join(folder, n)
    return found


def main():
    parser = argparse.ArgumentParser(description='Compares an upgraded site with a fresh one.')
    parser.add_argument('fresh')
    parser.add_argument('upgraded')
    parser.add_argument('--report', help='write the report to this file as well')
    parser.add_argument('--samples', type=int, default=8, help='differences printed per table')
    args = parser.parse_args()

    out, total = [], 0

    def section(title, lines):
        nonlocal total
        total += len(lines)
        out.append('\n## %s: %s' % (title, '%d differences' % len(lines) if lines else 'same'))
        out.extend(lines)

    # versions
    f = dict(r[:2] for r in rows(args.fresh, 'SELECT `name`, `version` FROM `sys_modules`'))
    u = dict(r[:2] for r in rows(args.upgraded, 'SELECT `name`, `version` FROM `sys_modules`'))
    section('Versions', ['- %s: fresh %s, upgraded %s' % (n, f.get(n, 'not installed'), u.get(n, 'not installed'))
                         for n in sorted(set(f) | set(u)) if f.get(n) != u.get(n)])

    # schema
    fs, us = schema(args.fresh), schema(args.upgraded)
    lines = ['- table only on fresh: `%s`' % t for t in sorted(set(fs) - set(us))]
    lines += ['- table only on upgraded: `%s`' % t for t in sorted(set(us) - set(fs))]
    for t in sorted(set(fs) & set(us)):
        for d in sorted(fs[t] - us[t]):
            lines.append('- `%s` fresh only: %s' % (t, d))
        for d in sorted(us[t] - fs[t]):
            lines.append('- `%s` upgraded only: %s' % (t, d))
    section('Schema', lines)

    # data
    lines = []
    excepted = []
    counts = dict((r[0], int(r[1])) for r in rows(args.fresh, "SELECT TABLE_NAME, TABLE_ROWS FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()"))
    columns = collections.defaultdict(list)
    auto = {}
    for r in rows(args.fresh, "SELECT TABLE_NAME, COLUMN_NAME, EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME, ORDINAL_POSITION"):
        columns[r[0]].append(r[1])
        if len(r) > 2 and 'auto_increment' in r[2]:
            auto[r[0]] = r[1]
    for t in sorted(set(fs) & set(us)):
        if SKIP_TABLES.match(t) or not (t.startswith('sys_') or counts.get(t, 0)):
            continue
        cols = [c for c in columns[t] if not SKIP_COLUMNS.match(c) and c != auto.get(t) and '%s.%s' % (t, c) not in EXCEPTIONS
                and ('`%s`' % c) in ' '.join(us[t])]
        if not cols:
            continue
        a, b = table_rows(args.fresh, t, cols), table_rows(args.upgraded, t, cols)
        for c in columns[t]:
            if '%s.%s' % (t, c) in EXCEPTIONS and ('`%s`' % c) in ' '.join(us[t]):
                # Rows the column alone makes differ: with it, less without it.
                with_a, with_b = table_rows(args.fresh, t, cols + [c]), table_rows(args.upgraded, t, cols + [c])
                excepted.append((EXCEPTIONS['%s.%s' % (t, c)], '%s.%s' % (t, c), sum((with_a - with_b).values()) - sum((a - b).values())))
        if t == 'sys_options':
            name_at = cols.index('name')
            value_at = cols.index('value') if 'value' in cols else None
            def clean(counter):
                result = collections.Counter()
                for row, n in counter.items():
                    if value_at is not None and SITE_OPTIONS.match(row[name_at]):
                        row = row[:value_at] + ('(site value)',) + row[value_at + 1:]
                    result[row] += n
                return result
            a, b = clean(a), clean(b)
        only_fresh, only_upgraded = a - b, b - a
        if not only_fresh and not only_upgraded:
            continue
        lines.append('- `%s`: %d rows only on fresh, %d only on upgraded (of %d)' % (t, sum(only_fresh.values()), sum(only_upgraded.values()), sum(a.values())))
        # Rows that are the same but for one column are one change, counted per column.
        for at, column in enumerate(cols):
            index = collections.defaultdict(list)
            for row in only_upgraded.elements():
                index[row[:at] + row[at + 1:]].append(row)
            pairs = []
            for row in list(only_fresh.elements()):
                bucket = index.get(row[:at] + row[at + 1:])
                if bucket:
                    other = bucket.pop()
                    pairs.append((row[at], other[at]))
                    only_fresh[row] -= 1
                    only_upgraded[other] -= 1
            if pairs:
                kinds = collections.Counter(pairs).most_common(3)
                lines.append('    - `%s` differs in %d rows: %s' % (column, len(pairs), '; '.join(
                    'fresh "%s", upgraded "%s" (%d)' % (f[:60], u[:60], n) for (f, u), n in kinds)))
        only_fresh, only_upgraded = +only_fresh, +only_upgraded
        if only_fresh or only_upgraded:
            lines.append('    - other rows: %d only on fresh, %d only on upgraded' % (sum(only_fresh.values()), sum(only_upgraded.values())))
        def show(label, counter):
            for row in list(counter)[:args.samples]:
                cells = ['%s=%s' % (c, v[:70]) for c, v in zip(cols, row) if v not in ('', '0', 'NULL')]
                lines.append('    - %s: %s' % (label, '; '.join(cells)[:420]))
        show('fresh', only_fresh)
        show('upgraded', only_upgraded)
    section('Data', lines)
    out.append('\nNot compared, by design (an exception that differs in no row can go from EXCEPTIONS):')
    for reason in sorted(set(r for r, _, _ in excepted)):
        out.append('- %s:' % reason)
        out.extend('    - `%s`: %s' % (column, 'differs in %d rows' % n if n > 0 else 'no difference') for r, column, n in excepted if r == reason)

    # language strings
    a, b = language_strings(args.fresh), language_strings(args.upgraded)
    lines = ['- only on fresh: %s [%s]' % k for k in sorted(set(a) - set(b))]
    lines += ['- only on upgraded: %s [%s]' % k for k in sorted(set(b) - set(a))]
    lines += ['- differs: %s [%s]: fresh "%s", upgraded "%s"' % (k[0], k[1], a[k][:90], b[k][:90]) for k in sorted(set(a) & set(b)) if a[k] != b[k]]
    section('Language strings', lines)

    # files
    base = os.environ.get('UNA_CHECK_DIR') or os.path.join(HERE, '../../../packages/release/check')
    a, b = files(os.path.join(base, args.fresh, 'site')), files(os.path.join(base, args.upgraded, 'site'))
    # A module that is not installed gets no update pack; its files are whatever the package had.
    installed = {'modules/' + r[0].strip('/') + '/' for r in rows(args.fresh, 'SELECT `path` FROM `sys_modules`') if r and r[0]}
    installed.add('modules/system/')
    def skip(p):
        if p == 'inc/header.inc.php' or p.startswith('plugins/composer/') or p == 'logs/junit.xml':
            return True
        return p.startswith('modules/') and not any(p.startswith(m) for m in installed)
    lines = ['- only on fresh: %s' % p for p in sorted(set(a) - set(b)) if not skip(p)]
    lines += ['- only on upgraded: %s' % p for p in sorted(set(b) - set(a)) if not skip(p)]
    lines += ['- differs: %s' % p for p in sorted(set(a) & set(b)) if not skip(p) and not filecmp.cmp(a[p], b[p], shallow=False)]
    section('Files', lines)

    report = '# Upgraded site "%s" against fresh site "%s"\n\n%d differences in all.\n%s\n' % (args.upgraded, args.fresh, total, '\n'.join(out))
    if args.report:
        with open(args.report, 'w') as f:
            f.write(report)
    print(report if total < 400 else report[:30000] + '\n... (see --report for the rest)')
    return 1 if total else 0


if __name__ == '__main__':
    sys.exit(main())
