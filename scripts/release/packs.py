#!/usr/bin/env python3
"""
Builds UNA update packs. A pack carries no SQL of its own: it brings the migrations (migrations/ folders) and
runs them, so a database change is written once, as a migration, and reaches every kind of site.

  packs.py system  --old-tree DIR --new-tree DIR --from 15.0.0-RC4 --to 15.0.0-RC5 [--out DIR]
  packs.py modules --since 15.0.0-RC4 --to-ref HEAD --system-version 15.0.0-RC5 --published published.txt [--out DIR] [--module NAME ...]
  packs.py built   --new-tree DIR --system-version 15.0.0-RC5 [--stage]
  packs.py system-finish --from 15.0.0-RC4 --to 15.0.0-RC5 --date 20261126
  packs.py versions --mode release --system-version 15.0.0-RC5 --published published.txt [--write]
  packs.py versions --mode dev --system-version 15.0.0-RC5 --published published.txt --orig-ref REF [--write]
  packs.py folded
  packs.py verify  --generated DIR --ref 15.0.0-RC4

system:  compares two unpacked release packages (the previous release and the new build) and writes
         upgrade/files/<from>-<to>/ with files/, files_delete.php, check.php, sql.sql (the version) and
         script.php (runs the migrations); the last two are written only when they are missing.
modules: for every published module (published.txt) under modules/boonex that changed since its last update pack was made, writes modules/boonex/<module>/updates/<from>_<to>/ with install/config.php,
         install/installer.php, install/langs/ and source/, with the module's migrations in source/migrations/.
built:   adds a module's build outputs that are not in git to its pack of this release.
system-finish: writes the migration that sets the system version on sites that follow the repository.
versions: sets module versions and compatible_with for the release commit, or back after it (see versions()).
folded:  fails while migrations older than BxDolMigrations::SCOPE_REQUIRED_AFTER are still in the tree, that is,
         while the fold into baselines was not made. Goes away with that constant.
verify:  compares generated packs with the ones committed at a git ref and prints every difference.

Only the standard library is used. Run it from the repository root.
"""

import argparse
import filecmp
import os
import re
import shutil
import subprocess
import sys

# Folders of a site that a system patch never writes to or deletes from.
SYSTEM_SKIP_TOP = ('install', 'cache', 'cache_public', 'logs', 'tmp', 'storage')
# Module vendors whose files travel in the system patch; other modules have their own update packs.
SYSTEM_MODULE_VENDORS = ('base', 'system')

MODULES_DIR = 'modules/boonex'

HEADER = """<?php
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */
"""


def fail(message):
    sys.exit('packs.py: ' + message)


def git(*args, binary=False):
    result = subprocess.run(('git',) + args, capture_output=True)
    if result.returncode != 0:
        fail('git ' + ' '.join(args) + ': ' + result.stderr.decode(errors='replace').strip())
    return result.stdout if binary else result.stdout.decode()


def git_has(ref, path):
    return subprocess.run(('git', 'cat-file', '-e', ref + ':' + path), capture_output=True).returncode == 0


def write(path, data):
    os.makedirs(os.path.dirname(path), exist_ok=True)
    with open(path, 'wb') as f:
        f.write(data if isinstance(data, bytes) else data.encode())


def version_key(version):
    return [int(x) if x.isdigit() else x for x in re.split(r'[.\-]', version)]


def dotted(version):
    """15.0.0-RC4 -> 15.0.0.RC4, the spelling of upgrade/files folders and patch names."""
    return version.replace('-', '.')


# --------------------------------------------------------------------------------------------------
# system pack


def tree_files(root):
    found = set()
    for folder, _, names in os.walk(root):
        for name in names:
            found.add(os.path.relpath(os.path.join(folder, name), root).replace(os.sep, '/'))
    return found


def in_system_patch(path):
    parts = path.split('/')
    if parts[0] in SYSTEM_SKIP_TOP:
        return False
    if parts[0] == 'modules' and len(parts) > 2 and parts[1] not in SYSTEM_MODULE_VENDORS:
        return False
    return True


def removed_dirs(old_root, new_root, deleted):
    """Topmost folders that the new version no longer has; without them a patch leaves empty folders."""
    dirs = set()
    for path in deleted:
        folder = os.path.dirname(path)
        top = None
        while folder and not os.path.isdir(os.path.join(new_root, folder)):
            top = folder
            folder = os.path.dirname(folder)
        if top:
            dirs.add(top)
    return sorted(dirs)


SYSTEM_SCRIPT = """<?php

    // The database changes of this release are its migrations in migrations/,
    // which the files of this update brought. They run here whatever the site's update channel, each once,
    // and are recorded in sys_migrations. Modules' migrations run with the modules' own update packs.

    if (!method_exists('BxDolMigrations', 'forUpdate'))
        return 'This update was started by a process that had the previous version of BxDolMigrations loaded. Run the update again.';

    $aResult = BxDolMigrations::getInstance()->forUpdate()->run();

    if ($aResult['problems'])
        return 'Migrations did not run: ' . implode('; ', $aResult['problems']);
    if ($aResult['failed'] !== '')
        return 'Migration ' . $aResult['failed'] . ' failed: ' . $aResult['error'];
    if ($aResult['waiting'])
        return 'Migrations wait, so the version stays: ' . implode(', ', $aResult['waiting']) . '. Run the update again later.';
    if ($aResult['refresh_error'] !== '')
        return 'Migrations ran, but ' . $aResult['refresh_error'] . ' failed';

    // The version moves only now: a site whose migrations failed stays on the previous version, so the update
    // can be run again and module update packs (which need the new version) wait until it has gone through.
    $oDb = BxDolDb::getInstance();
    if ($oDb->query("UPDATE `sys_modules` SET `version` = '__VERSION_TO__' WHERE (__VERSION_WHERE__) AND `name` = 'system'") !== 1
        || $oDb->getOne("SELECT `version` FROM `sys_modules` WHERE `name` = 'system'") !== '__VERSION_TO__')
        return 'Failed to record the system version after migrations';

    return true;
"""

MODULE_INSTALLER = HEADER + """
/**
 * The module's database changes are its migrations, which BxDolStudioUpdater::actionExecuteSql runs.
 */
class %sUpdater extends BxDolStudioUpdater
{
    function __construct($aConfig)
    {
        parent::__construct($aConfig);
    }
}
"""


def system_pack(args):
    old_root, new_root = args.old_tree.rstrip('/'), args.new_tree.rstrip('/')
    for root in (old_root, new_root):
        if not os.path.isfile(os.path.join(root, 'inc/version.inc.php')):
            fail(root + ' is not an unpacked UNA package (no inc/version.inc.php)')

    old_files = {p for p in tree_files(old_root) if in_system_patch(p)}
    new_files = {p for p in tree_files(new_root) if in_system_patch(p)}

    changed = sorted(p for p in new_files
                     if p not in old_files
                     or not filecmp.cmp(os.path.join(old_root, p), os.path.join(new_root, p), shallow=False))
    deleted = sorted(old_files - new_files)
    deleted_dirs = removed_dirs(old_root, new_root, deleted)

    pack = os.path.join(args.out, 'upgrade/files', dotted(args.v_from) + '-' + dotted(args.v_to))
    files_dir = os.path.join(pack, 'files')
    if os.path.isdir(files_dir):
        shutil.rmtree(files_dir)
    for path in changed:
        target = os.path.join(files_dir, path)
        os.makedirs(os.path.dirname(target), exist_ok=True)
        shutil.copyfile(os.path.join(new_root, path), target)

    lines = ''.join(" '%s',\n" % p.replace("'", "\\'") for p in deleted + deleted_dirs)
    write(os.path.join(pack, 'files_delete.php'), "<?php\n\n$aFilesDelete = [\n" + lines + "];\n")

    spellings = sorted({args.v_from, dotted(args.v_from)}, key=lambda v: '-' in v)
    condition = ' || '.join("'%s' == $sVer" % v for v in spellings)
    write(os.path.join(pack, 'check.php'), """<?php

if (PHP_VERSION_ID < 80300)
    return 'This update requires PHP 8.3 or later. The server runs PHP ' . PHP_VERSION . '.';

$mixCheckResult = 'Update can not be applied';

$sVer = $this->oDb->getOne("SELECT `version` FROM `sys_modules` WHERE `name` = 'system'");
if (%s)
    $mixCheckResult = true;

return $mixCheckResult;
""" % condition)

    where = ' OR '.join("`version` = '%s'" % v for v in spellings)
    stubs = {
        'sql.sql': "-- Database changes of this release are its migrations (migrations/),\n"
                   "-- which script.php runs after this file. script.php also sets the new version, once they all went through.\n",
        'script.php': SYSTEM_SCRIPT.replace('__VERSION_TO__', args.v_to).replace('__VERSION_WHERE__', where),
    }
    for name, content in stubs.items():
        if not os.path.exists(os.path.join(pack, name)):
            write(os.path.join(pack, name), content)

    print('%s: %d files, %d to delete (%d folders)' % (pack, len(changed), len(deleted) + len(deleted_dirs), len(deleted_dirs)))


# --------------------------------------------------------------------------------------------------
# module packs


def config_value(text, key):
    match = re.search(r"'%s'\s*=>\s*'([^']*)'" % re.escape(key), text)
    return match.group(1) if match else None


def previous_pack(ref, module, below):
    """The newest update pack of a module at a ref that ends below a version: (from, to) or None."""
    names = git('ls-tree', '-d', '--name-only', ref, '%s/%s/updates/' % (MODULES_DIR, module)).split()
    packs = []
    for name in names:
        match = re.fullmatch(r'(.+)_(.+)', os.path.basename(name))
        if match and version_key(match.group(2)) < version_key(below):
            packs.append(match.groups())
    return max(packs, key=lambda p: version_key(p[1])) if packs else None


def pack_commit(ref, module, pack):
    """The commit that added a pack. The module as it was there is what sites with that pack have."""
    path = '%s/%s/updates/%s_%s/install/config.php' % (MODULES_DIR, module, pack[0], pack[1])
    return git('log', '--diff-filter=A', '--format=%H', '-1', ref, '--', path).strip() or None


def language_categories(ref):
    """Folder of a language category in a language module -> the category's name."""
    categories = {'system': 'System'}
    for line in git('grep', '-h', '-E', "'(name|language_category)' => '", ref, '--', MODULES_DIR + '/*/install/config.php').splitlines():
        match = re.search(r"'(name|language_category)'\s*=>\s*'([^']*)'", line)
        if match and match.group(1) == 'name':
            name = match.group(2)
        elif match:
            categories.setdefault(name, match.group(2))
    return categories


# Operators write their own texts for these, so a pack does not update them.
KEPT_STRINGS = ('_sys_page_lang_block_terms', '_sys_page_lang_block_privacy')

STRING_RE = re.compile(r'<string\s+name="([^"]+)"\s*>(.*?)</string>', re.S)


def lang_strings(data):
    return dict(STRING_RE.findall(data.decode('utf-8', errors='replace'))) if data else {}


def lang_update(old, new):
    """An update pack language file for the difference between two language files, or None."""
    old_strings, new_strings = lang_strings(old), lang_strings(new)
    lines = []
    for key, value in new_strings.items():
        if key not in old_strings:
            lines.append('\t<string_add name="%s">%s</string_add>' % (key, value))
        elif old_strings[key] != value and key not in KEPT_STRINGS:
            lines.append('\t<string_upd name="%s">%s</string_upd>' % (key, value))
    # A string that left the file is not deleted from sites: the updater deletes a key for every language,
    # and another language's file may still have it.
    if not lines:
        return None
    text = new.decode('utf-8', errors='replace')
    root = re.search(r'<resources[^>]*>', text)
    return '<?xml version="1.0" encoding="utf-8"?>\n%s\n%s\n</resources>\n' % (root.group(0) if root else '<resources>', '\n'.join(lines))


def lang_target(path):
    """Where a changed language file of a module goes in the pack's install/langs/, or None."""
    match = re.fullmatch(r'install/langs/([^/]+\.xml)', path)
    if match:
        return match.group(1)
    match = re.fullmatch(r'data/langs/([^/]+/[^/]+\.xml)', path)  # language modules: one folder per category
    return match.group(1) if match else None


# Files first: 'execute_sql' runs the migrations that 'update_files' brings.
INSTALL_ORDER = ('update_files', 'execute_sql', 'update_languages', 'restore_languages', 'clear_db_cache')


def install_array(flags):
    return 'array(%s\n    )' % ''.join("\n        '%s' => %d," % (key, flags[key]) for key in INSTALL_ORDER if key in flags)


def module_config(module, config, previous, v_from, v_to, system_version, flags, deleted, categories):
    pack_name = '%s_%s' % (v_from, v_to)
    uri = config_value(config, 'home_uri')
    values = {
        'version_from': v_from,
        'version_to': v_to,
        'home_dir': '%s%s/' % (config_value(config, 'home_dir'), 'updates/update_' + pack_name),
        'home_uri': '%s_update_%s_%s' % (uri, v_from.replace('.', ''), v_to.replace('.', '')),
    }
    delete_files = 'array(%s%s)' % (''.join("\n        '%s'," % p for p in deleted), '\n    ' if deleted else '')

    if previous:
        # The previous pack's config carries what is specific to the module (module_uri, restore_languages, ...).
        text = previous
        for key, value in values.items():
            text = re.sub(r"('%s'\s*=>\s*)'[^']*'" % key, lambda m: m.group(1) + "'%s'" % value, text, count=1)
        text = re.sub(r"('compatible_with'\s*=>\s*array\()[^)]*\)", lambda m: m.group(1) + "\n        '%s'\n    )" % system_version, text, count=1)
        restore = re.search(r"'restore_languages'\s*=>\s*(\d)", text)
        if restore:
            flags = dict(flags, restore_languages=int(restore.group(1)))
        text = re.sub(r"('install'\s*=>\s*)array\([^)]*\)", lambda m: m.group(1) + install_array(flags), text, count=1)
        text = re.sub(r"('delete_files'\s*=>\s*)array\([^)]*\)", lambda m: m.group(1) + delete_files, text, count=1)
        if categories:
            # A language module: the categories whose strings this pack changes.
            if len(categories) == 1 and categories[0][1] == '':
                value = "'%s'" % categories[0][0]
            else:
                value = 'array(%s\n    )' % ''.join("\n        array('name' => '%s', 'path' => '%s')," % c for c in categories)
            text = re.sub(r"('language_category'\s*=>\s*)(?:'[^']*'|array\(.*?\n    \))", lambda m: m.group(1) + value, text, count=1, flags=re.S)
        return text

    fields = dict(title=config_value(config, 'title'), vendor=config_value(config, 'vendor'),
                  module_dir=config_value(config, 'home_dir'), module_uri=uri,
                  db_prefix=config_value(config, 'db_prefix'), class_prefix=config_value(config, 'class_prefix'),
                  language_category=config_value(config, 'language_category'))
    missing = sorted(key for key, value in fields.items() if value is None)
    if missing:
        fail('%s: install/config.php has no %s, the pack config cannot be written' % (module, ', '.join(missing)))
    return HEADER + """
$aConfig = array(
    /**
     * Main Section.
     */
    'title' => '%(title)s',
    'version_from' => '%(version_from)s',
    'version_to' => '%(version_to)s',
    'vendor' => '%(vendor)s',

    'compatible_with' => array(
        '%(system)s'
    ),

    /**
     * 'home_dir' and 'home_uri' - should be unique. Don't use spaces in 'home_uri' and the other special chars.
     */
    'home_dir' => '%(home_dir)s',
    'home_uri' => '%(home_uri)s',

    'module_dir' => '%(module_dir)s',
    'module_uri' => '%(module_uri)s',

    'db_prefix' => '%(db_prefix)s',
    'class_prefix' => '%(class_prefix)s',

    /**
     * Installation/Uninstallation Section.
     */
    'install' => %(install)s,

    /**
     * Category for language keys.
     */
    'language_category' => '%(language_category)s',

    /**
     * Files Section
     */
    'delete_files' => %(delete_files)s,
);
""" % dict(values, **fields, system=system_version, delete_files=delete_files, install=install_array(flags))


VERSION_MIGRATION = """<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: %s
 * UNA-Migration-Scope: install
 *
 * The version of the module, as its update pack (%s to %s) leaves it. Database only: only a module that has
 * the old version gets the new one, and files come with git or with the pack.
 */

// An update pack sets the version itself once all of it went through; written here, a pack that then failed
// could not be run again (its version_from would no longer match).
if (method_exists('BxDolMigrations', 'isUpdatePack') && BxDolMigrations::isUpdatePack())
    return;

BxDolMigrationsHelper::moduleUpdated('%s', '%s', '%s');
"""


def release_slug(version):
    """15.0.0-RC5 -> rc5, 15.0.0 -> v15_0_0: the release's name in migration file names."""
    suffix = version.split('-', 1)[1] if '-' in version else 'v' + version
    return re.sub(r'[^a-z0-9]+', '_', suffix.lower())


def system_finish(args):
    """The system version, for sites that follow the repository; a site with the update pack has it already."""
    path = 'migrations/%s91_install_%s_system_finish.php' % (args.date, release_slug(args.v_to))
    write(os.path.join(args.out, path), """<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: %s
 * UNA-Migration-Scope: install
 *
 * The version of the system module, as the update pack (%s to %s) leaves it. Only a site that has the old
 * version gets the new one. Files are not touched, they come with git or with the pack.
 */

// The system update pack sets the version itself once all of it went through (see SYSTEM_SCRIPT).
if (method_exists('BxDolMigrations', 'isUpdatePack') && BxDolMigrations::isUpdatePack())
    return;

BxDolMigrationsHelper::moduleUpdated('system', '%s', '%s');
""" % (args.v_from, args.v_from, args.v_to, args.v_from, args.v_to))
    print(path)


COMPATIBLE_RE = re.compile(r"('compatible_with'\s*=>\s*array\(\s*)'([^']*)'")


def compatible_with(config):
    match = COMPATIBLE_RE.search(config)
    return match.group(2) if match else None


def set_compatible_with(config, value):
    return COMPATIBLE_RE.sub(lambda m: m.group(1) + "'%s'" % value, config, count=1)


def without_release_values(config):
    """A module's config without the values a release sets itself: they alone are not a change to deliver."""
    return set_compatible_with(re.sub(r"'version'\s*=>\s*'[^']*'", '', config), '')


def release_config(config, version, system_version):
    """A module's install/config.php as a release ships it: no .DEV, compatible with this system version."""
    config = re.sub(r"('version'\s*=>\s*')[^']*'", lambda m: m.group(1) + version + "'", config, count=1)
    return set_compatible_with(config, system_version)


def module_changes(start, end, home):
    # A migration alone needs a pack. Ignore only the packs themselves.
    return git('diff', '--name-only', start, end, '--', home, ':!' + home + '/updates').splitlines()


def check_coverage(args, built, modules, unpublished=()):
    """Include migration-only changes even when the version already has a pack."""
    delivered = {row[0] for row in built}
    excluded = set(args.exclude or [])
    unknown = excluded.difference(modules, unpublished)
    if unknown:
        fail('unknown module exclusions: ' + ', '.join(sorted(unknown)))
    missing = []
    for module in sorted(set(modules) - delivered):
        home = MODULES_DIR + '/' + module
        files = module_changes(args.since, args.to_ref, home)
        config = home + '/install/config.php'
        if not files:
            continue
        if not git_has(args.since, config):
            print(module + ': new module, distribute separately')
            continue
        if module in excluded:
            print(module + ': explicitly excluded')
            continue
        if files == [config]:
            before, after = (without_release_values(git('show', ref + ':' + config)) for ref in (args.since, args.to_ref))
            if before == after:
                continue
        missing.append(module)
    if missing:
        fail('changed modules without update packs: ' + ', '.join(missing))


def installed_pack_version(since, to_ref, module, proposed):
    """An installed copy starts at the release tag, even if master restored an unpublished version."""
    home = MODULES_DIR + '/' + module
    path = home + '/install/config.php'
    if not git_has(since, path):
        fail(module + ': absent from the previous release')
    source = config_value(git('show', since + ':' + path), 'version')
    for version in (source, proposed):
        if not re.fullmatch(r'\d+\.\d+\.\d+', version or ''):
            fail('%s: expected a released numeric version, got %r' % (module, version))

    # Never overwrite, skip past or silently rebuild another release's pack.
    def latest(ref):
        folders = git('ls-tree', '-d', '--name-only', ref, home + '/updates/').split()
        versions = [name.rsplit('_', 1)[-1] for name in folders]
        return max(versions, key=version_key, default=None)

    if latest(since) != source or latest(to_ref) != source:
        fail('%s: expected the last pack at both refs to end at %s' % (module, source))
    if version_key(proposed) > version_key(source):
        return proposed
    prefix, patch = source.rsplit('.', 1)
    return prefix + '.' + str(int(patch) + 1)


def installed_modules(args, available, published):
    """Build only an explicit list outside the checkout. Leave Market and release versions alone."""
    if not args.module or args.first_packs or args.from_ref or args.rebuild or args.exclude:
        fail('--installed-only needs --module and cannot override the previous pack or exclude modules')
    invalid = set(args.module).difference(set(available) - published)
    if invalid:
        fail('unknown or already published modules: ' + ', '.join(sorted(invalid)))
    out = os.path.realpath(args.out)
    root = os.path.realpath('.')
    if os.path.commonpath([root, out]) == root or os.path.exists(out):
        fail('--installed-only needs a new --out directory outside the checkout')
    return sorted(set(args.module))


def module_packs(args):
    to_ref = args.to_ref
    category_names = language_categories(to_ref)
    modules = sorted(os.path.basename(p) for p in git('ls-tree', '-d', '--name-only', to_ref, MODULES_DIR + '/').split())
    if args.module:
        modules = [m for m in modules if m in args.module]
    published = published_modules(args.published)
    installed = getattr(args, 'installed_only', False)
    if installed:
        modules = installed_modules(args, modules, published)
        unpublished = []
    else:
        unpublished = [m for m in modules if m not in published]
        modules = [m for m in modules if m in published]

    built, skipped = [], []
    for module in modules:
        home = '%s/%s' % (MODULES_DIR, module)
        config = git('show', '%s:%s/install/config.php' % (to_ref, home))
        v_to = re.sub(r'\.DEV$', '', config_value(config, 'version') or '', flags=re.I)
        if installed:
            v_to = installed_pack_version(args.since, to_ref, module, v_to)
        last = previous_pack(to_ref, module, v_to)
        # What sites have is the module as it was when its last pack was made, which can be before the release tag.
        if installed:
            if not last:
                fail(module + ': no update pack to start from')
            from_ref = args.since
        else:
            from_ref = (args.from_ref or pack_commit(to_ref, module, last)) if last else None
        released = [n for n in git('ls-tree', '-d', '--name-only', to_ref, home + '/updates/').split() if n.endswith('_' + v_to)]
        if released and not args.rebuild:
            if module_changes(pack_commit(to_ref, module, os.path.basename(released[0]).split('_')), to_ref, home):
                skipped.append((module, 'changed after its %s pack was made: raise the version in install/config.php, or pass --rebuild to make that pack again' % v_to))
            continue
        first = False
        if not from_ref:
            if not module_changes(args.since, to_ref, home):
                continue
            has_packs = bool(git('ls-tree', '-d', '--name-only', to_ref, home + '/updates/').split())
            if not args.first_packs or has_packs or module in (args.exclude or []) or not git_has(args.since, home + '/install/config.php'):
                skipped.append((module, 'changed since %s and has no update pack to start from: not delivered by packs%s'
                                % (args.since, '' if has_packs or args.first_packs else ' (pass --first-packs to make its first one)')))
                continue
            # The module's first pack. Sites have the version without .DEV; what their files are is not known
            # exactly (module packages are built outside the repository), so the previous release's tag is taken.
            first, from_ref = True, args.since
            parts = v_to.split('.')
            if not parts[-1].isdigit():
                fail('%s: cannot make the next version from %s' % (module, v_to))
            v_first, v_to = v_to, '.'.join(parts[:-1] + [str(int(parts[-1]) + 1)])

        status = git('diff', '--no-renames', '--name-status', from_ref, to_ref, '--', home)
        changes = []
        migrations_changed = False
        for line in status.splitlines():
            state, path = line.split('\t', 1)
            rel = path[len(home) + 1:]
            if rel.startswith('migrations/'):
                # The pack carries the whole folder (below), but a new migration alone needs a pack too.
                migrations_changed = True
            elif not rel.startswith('updates/'):
                changes.append((state, rel))

        # The commit that added the previous pack can hold later changes than the pack itself (it was cut
        # earlier). Where that pack carries a file, its copy is what sites have.
        previous_source = '%s/updates/%s_%s/source/' % (home, last[0], last[1]) if last else None
        listed = {rel for _, rel in changes}
        eol = lambda data: data.replace(b'\r\n', b'\n')
        for path in git('ls-tree', '-r', '--name-only', to_ref, previous_source).splitlines() if last else []:
            rel = path[len(previous_source):]
            if rel == 'install/config.php' or rel.startswith('migrations/'):
                continue
            current = '%s/%s' % (home, rel)
            if not git_has(to_ref, current):
                continue
            same = eol(git('show', '%s:%s' % (to_ref, path), binary=True)) == eol(git('show', '%s:%s' % (to_ref, current), binary=True))
            if same and rel in listed:
                changes = [c for c in changes if c[1] != rel]
            elif not same and rel not in listed:
                changes.append(('M', rel))
        changes.sort(key=lambda c: c[1])
        if [rel for _, rel in changes] == ['install/config.php']:
            # Only what "Back to DEV" changes is not a change to deliver.
            if without_release_values(git('show', '%s:%s/install/config.php' % (from_ref, home))) == without_release_values(config):
                changes = []
        if not changes and not migrations_changed:
            continue
        v_from = v_first if first else last[1]

        pack = os.path.join(args.out, home, 'updates', '%s_%s' % (v_from, v_to))
        if os.path.isdir(os.path.join(pack, 'source')):
            shutil.rmtree(os.path.join(pack, 'source'))
        if os.path.isdir(os.path.join(pack, 'install/langs')):
            shutil.rmtree(os.path.join(pack, 'install/langs'))

        deleted, has_langs, categories, pending_langs = [], False, [], []
        is_language = 'BX_DOL_MODULE_TYPE_LANGUAGE' in config
        for state, rel in changes:
            if state == 'D':
                deleted.append(rel)
                continue
            data = git('show', '%s:%s/%s' % (to_ref, home, rel), binary=True)
            if rel == 'install/config.php':
                data = release_config(data.decode(), v_to, args.system_version).encode()
            write(os.path.join(pack, 'source', rel), data)

            target = lang_target(rel)
            if target:
                old = None
                for ref, path in ((to_ref, previous_source and previous_source + rel), (from_ref, '%s/%s' % (home, rel))):
                    if path and git_has(ref, path):
                        old = git('show', '%s:%s' % (ref, path), binary=True)
                        break
                update = lang_update(old, data)
                if update:
                    if is_language:
                        folder = target.split('/')[0]
                        categories.append((category_names.get(folder, folder), folder + '/'))
                    pending_langs.append((target, update))
                    has_langs = True

        categories = sorted(set(categories))
        if len(categories) == 1:
            # One category: its file sits in install/langs/ itself, as in the packs so far.
            categories = [(categories[0][0], '')]
            pending_langs = [(target.split('/', 1)[1], update) for target, update in pending_langs]
        for target, update in pending_langs:
            write(os.path.join(pack, 'install/langs', target), update)

        if first:
            # A first pack brings the whole module: the files sites have may be older than the tag.
            for path in git('ls-tree', '-r', '--name-only', to_ref, home + '/').splitlines():
                rel = path[len(home) + 1:]
                if not rel.startswith(('updates/', 'migrations/')) and rel not in listed and not os.path.basename(rel).startswith('.git'):
                    write(os.path.join(pack, 'source', rel), git('show', '%s:%s' % (to_ref, path), binary=True))

        # Sites got earlier database changes from packs' SQL and have none of the module's migration files, so the
        # whole folder goes, not what changed. Each file is safe to run on a database that has its change.
        migrations = git('ls-tree', '-r', '--name-only', to_ref, home + '/migrations/').splitlines()
        for path in migrations:
            write(os.path.join(pack, 'source', path[len(home) + 1:]), git('show', '%s:%s' % (to_ref, path), binary=True))

        # A fold replaces migrations with a baseline that covers them, and BxDolMigrations refuses a folder that has
        # both, so the pack deletes what sites have and the folder no longer does. Sites have the folder the previous
        # pack brought (a first pack: the one at --since). Only those: on FTP, deleting a missing file fails the pack.
        kept = {path[len(home) + 1:] for path in migrations}
        had_ref, had = (to_ref, previous_source + 'migrations/') if last else (from_ref, home + '/migrations/')
        for path in git('ls-tree', '-r', '--name-only', had_ref, had).splitlines():
            rel = 'migrations/' + path[len(had):]
            if rel not in kept:
                deleted.append(rel)

        # For sites that follow the repository and get no packs: the module's version, as this pack leaves it.
        uri = config_value(config, 'home_uri')
        version_file = 'migrations/%s90_install_%s_%s_version.php' % (args.date, release_slug(args.system_version), re.sub(r'[^a-z0-9]+', '_', module.lower()))
        version_migration = VERSION_MIGRATION % (args.min_system_version, v_from, v_to, uri, v_from, v_to)
        write(os.path.join(pack, 'source', version_file), version_migration)
        if not installed:
            write(os.path.join(args.out, home, version_file), version_migration)

        if not os.path.isfile(os.path.join(pack, 'source/install/config.php')):
            write(os.path.join(pack, 'source/install/config.php'), release_config(config, v_to, args.system_version))

        flags = {'execute_sql': 1, 'update_files': 1, 'update_languages': int(has_langs), 'clear_db_cache': 1}

        previous_path = '%s/updates/%s_%s/install/config.php' % (home, last[0], last[1]) if last else None
        previous = git('show', '%s:%s' % (to_ref, previous_path)) if last and git_has(to_ref, previous_path) else None
        write(os.path.join(pack, 'install/config.php'),
              module_config(module, config, previous, v_from, v_to, args.system_version, flags, deleted, categories))

        write(os.path.join(pack, 'install/installer.php'), MODULE_INSTALLER % config_value(config, 'class_prefix'))

        sql_changed = [rel for state, rel in changes if re.fullmatch(r'install/sql/(install|enable|enable-app)\.sql', rel)]
        built.append((module, v_from, v_to, sum(state != 'D' for state, _ in changes), len(deleted), sql_changed))

    for module, v_from, v_to, files, deleted, sql_changed in built:
        note = ('  install SQL changed: ' + ', '.join(os.path.basename(p) for p in sql_changed)) if sql_changed else ''
        print('%-22s %s -> %s  %d files, %d deleted%s' % (module, v_from, v_to, files, deleted, note))
    for module, reason in skipped:
        print('%-22s SKIPPED: %s' % (module, reason))
    for module in unpublished:
        if module_changes(args.since, to_ref, '%s/%s' % (MODULES_DIR, module)):
            print('%-22s changed, but not in %s: no pack' % (module, args.published))
    print('%d packs, %d modules skipped' % (len(built), len(skipped)))
    if installed or args.require_coverage:
        check_coverage(args, built, modules, unpublished)


# --------------------------------------------------------------------------------------------------
# packs of this release: build outputs and flags


def release_packs(system_version):
    """Update packs on disk that were made for this system version: (module, pack folder)."""
    found = []
    for module in sorted(os.listdir(MODULES_DIR)):
        folder = '%s/%s/updates' % (MODULES_DIR, module)
        for name in sorted(os.listdir(folder)) if os.path.isdir(folder) else []:
            config = os.path.join(folder, name, 'install/config.php')
            if os.path.isfile(config):
                with open(config, encoding='utf-8', errors='replace') as f:
                    compatible = compatible_with(f.read())
                if compatible == system_version:
                    found.append((module, os.path.join(folder, name)))
    return found


def built(args):
    """
    Files a module gets from the build and that are not in git (Messenger's compiled CSS and emoji) go
    into its pack of this release from the built package, all of them: there is no built copy of the
    previous release to compare with.
    """
    root = args.new_tree.rstrip('/')
    outputs = []
    for module, pack in release_packs(args.system_version):
        home = '%s/%s' % (MODULES_DIR, module)
        tracked = set(git('ls-files', home).splitlines())
        added = 0
        for path in sorted(tree_files(os.path.join(root, home))) if os.path.isdir(os.path.join(root, home)) else []:
            if '%s/%s' % (home, path) not in tracked:
                target = os.path.join(pack, 'source', path)
                os.makedirs(os.path.dirname(target), exist_ok=True)
                shutil.copyfile(os.path.join(root, home, path), target)
                outputs.append(target)
                added += 1
        if added:
            print('%-22s %d built files added to %s/source' % (module, added, pack))

    # A module's .gitignore also travels in its pack. Stage only the files copied
    # from the built archive, even when those patterns match them in source/.
    if args.stage and outputs:
        subprocess.run(['git', '--literal-pathspecs', 'add', '--force',
                        '--pathspec-from-file=-', '--pathspec-file-nul'],
                       input=b''.join(os.fsencode(path) + b'\0' for path in outputs), check=True)


# --------------------------------------------------------------------------------------------------
# module versions


def disk_packs(module):
    folder = '%s/%s/updates' % (MODULES_DIR, module)
    names = os.listdir(folder) if os.path.isdir(folder) else []
    return [m.groups() for m in (re.fullmatch(r'(.+)_(.+)', n) for n in names) if m]


def published_names(path):
    """
    Names of the modules listed in a file: module names, one per line (published.txt), or the log of
    publishing to the Market (its "<name> <version> package added" lines). A file without such a line is
    a list, where every line that is not empty and not a # comment must be a module name.
    """
    with open(path, encoding='utf-8') as f:
        lines = [line.strip() for line in f.read().splitlines()]
    added = r'(?:\[[\d:]+\]\s*)?(\w+)\s+\d\S*\s+package added\b.*'
    if any(re.fullmatch(added, line) for line in lines):
        matches = (re.fullmatch(added + r'|(?:\[[\d:]+\]\s*)?(\w+)', line) for line in lines)
        names = {match.group(1) or match.group(2) for match in matches if match}
    else:
        names = set()
        for number, line in enumerate(lines, 1):
            if not line or line.startswith('#'):
                continue
            if not re.fullmatch(r'\w+', line):
                fail('%s line %d is not a module name: %s' % (path, number, line))
            names.add(line)
    if not names:
        fail('%s lists no published modules' % path)
    return names


def published_modules(path):
    """Folders of the modules that published_names() reads from a file."""
    names = published_names(path)
    folders = {}
    for module in os.listdir(MODULES_DIR):
        config = '%s/%s/install/config.php' % (MODULES_DIR, module)
        if os.path.isfile(config):
            with open(config, encoding='utf-8', errors='replace') as f:
                folders[config_value(f.read(), 'name')] = module
    unknown = names.difference(folders)
    if unknown:
        fail('unknown modules in %s: %s' % (path, ', '.join(sorted(unknown))))
    return {folders[name] for name in names}


def release_commit(orig_ref, system_version):
    """The commit right after orig_ref that set BX_DOL_VERSION to the release: the versions the release wrote are in it."""
    def sets_version(commit):
        return "'BX_DOL_VERSION', '%s'" % system_version in git('show', commit + ':inc/version.inc.php')

    orig = git('rev-parse', '--verify', orig_ref + '^{commit}').strip()
    if not sets_version(orig):
        for line in git('rev-list', '--no-merges', '--parents', orig + '..HEAD').splitlines():
            commit, *parents = line.split()
            if parents[0] == orig and sets_version(commit):
                return commit
    fail('%s is not the commit before the release commit of %s, or that release is not merged into HEAD' % (orig_ref, system_version))


def versions(args):
    """
    release: every published module gets the version sites will have after this release: its own version without
             .DEV when it has an update pack to that version (or never had packs), else the version its
             last pack leaves. A module with a pack of this release also gets the exact system version in
             compatible_with, as the pack's copy has it, so a fresh site and an updated one have the same file.
             Other modules are not changed. Run it after `modules`.
    dev:     back to development: a module with a pack of this release gets the next version with .DEV, and
             compatible_with as it was at --orig-ref. A module without one, or not in the --published list,
             gets both as they were at --orig-ref, so the release changes nothing in its config on master.
             A version that is not the one the release commit has was changed on master and stays.
    """
    if not args.system_version:
        fail('versions needs --system-version')
    if not args.published:
        fail('versions needs --published')
    released = {module for module, _ in release_packs(args.system_version)}
    published = published_modules(args.published)
    release = release_commit(args.orig_ref, args.system_version) if args.mode == 'dev' else None
    changed = 0
    for module in sorted(os.listdir(MODULES_DIR)):
        path = '%s/%s/install/config.php' % (MODULES_DIR, module)
        if not os.path.isfile(path) or (args.mode == 'release' and module not in published):
            continue
        with open(path, 'rb') as f:
            raw = f.read()
        match = re.search(rb"'version'\s*=>\s*'([^']*)'", raw)
        if not match:
            continue
        current = match.group(1).decode()
        packs = disk_packs(module)
        last = max((p[1] for p in packs), key=version_key) if packs else None

        if args.mode == 'release':
            base = re.sub(r'\.DEV$', '', current, flags=re.I)
            new = base if not last or last == base else last
        elif current.upper().endswith('.DEV'):
            new = current
        elif module in released and module in published and current == last:
            parts = last.split('.')
            parts[-1] = str(int(parts[-1]) + 1)
            new = '.'.join(parts) + '.DEV'
        elif not git_has(release, path) or config_value(git('show', '%s:%s' % (release, path)), 'version') != current:
            new = current
        else:
            original = git('show', '%s:%s' % (args.orig_ref, path)) if git_has(args.orig_ref, path) else ''
            new = config_value(original, 'version') or current

        text = (raw[:match.start(1)] + new.encode() + raw[match.end(1):]).decode('utf-8', 'surrogateescape')
        compatible = new_compatible = compatible_with(text)
        if module in released and args.mode == 'release':
            new_compatible = args.system_version
        elif module in released and compatible == args.system_version and git_has(args.orig_ref, path):
            new_compatible = compatible_with(git('show', '%s:%s' % (args.orig_ref, path))) or compatible
        if compatible and new_compatible != compatible:
            text = set_compatible_with(text, new_compatible)

        data = text.encode('utf-8', 'surrogateescape')
        if data != raw:
            changed += 1
            print('%-22s %s -> %s, compatible with %s -> %s' % (module, current, new, compatible, new_compatible))
            if args.write:
                with open(path, 'wb') as f:
                    f.write(data)
    print('%d modules %s' % (changed, 'changed' if args.write else 'would change (pass --write)'))


# --------------------------------------------------------------------------------------------------
# verify


def verify(args):
    root = args.generated.rstrip('/')
    generated = tree_files(root)
    packs = sorted({re.match(r'(.+?/updates/[^/]+|upgrade/files/[^/]+)/', p).group(1)
                    for p in generated if re.match(r'(.+?/updates/[^/]+|upgrade/files/[^/]+)/', p)})
    total = 0
    for pack in packs:
        ours = {p for p in generated if p.startswith(pack + '/')}
        theirs = set(git('ls-tree', '-r', '--name-only', args.ref, pack + '/').splitlines())
        if not theirs:
            print('%s: not at %s' % (pack, args.ref))
            total += 1
            continue
        problems = []
        for path in sorted(ours - theirs):
            problems.append('  only generated: ' + path[len(pack) + 1:])
        for path in sorted(theirs - ours):
            problems.append('  only committed: ' + path[len(pack) + 1:])
        for path in sorted(ours & theirs):
            with open(os.path.join(root, path), 'rb') as f:
                mine = f.read()
            committed = git('show', '%s:%s' % (args.ref, path), binary=True)
            if mine != committed:
                kind = 'line endings' if mine.replace(b'\r\n', b'\n') == committed.replace(b'\r\n', b'\n') else 'content'
                problems.append('  differs (%s): %s' % (kind, path[len(pack) + 1:]))
        total += len(problems)
        print('%s: %s' % (pack, 'same' if not problems else '%d differences' % len(problems)))
        for line in problems[:args.limit]:
            print(line)
        if len(problems) > args.limit:
            print('  ... %d more' % (len(problems) - args.limit))
    print('%d packs, %d differences' % (len(packs), total))
    return 1 if total else 0


# --------------------------------------------------------------------------------------------------
# folded

# Where the migration classes keep the last id that may have no scope, and what a baseline is called.
MIGRATIONS_CLASS = 'inc/classes/BxDolMigrations.php'
BASELINE_ID = re.compile(r'\d{10}_[a-z]+_baseline_\d+_\d+_\d+(?:_(?:rc|beta|b|alpha|a)\d+)?(?:_[a-z0-9_]+)?')


def unfolded(root='.'):
    """
    Migration files that the fold into baselines was to remove: those whose YYYYMMDDNN is up to
    BxDolMigrations::SCOPE_REQUIRED_AFTER and that are not baselines, as {folder: [file, ...]}.
    Empty once the constant is gone: the fold removes it, and `migration.php --check` then requires a
    scope on every file. Remove this check with it.
    """
    with open(os.path.join(root, MIGRATIONS_CLASS), encoding='utf-8') as f:
        match = re.search(r"const SCOPE_REQUIRED_AFTER = '(\d{10})'", f.read())
    if not match:
        return {}
    last = match.group(1)

    # As BxDolMigrations::validateTree(): migrations/ and modules/<vendor>/<module>/migrations/.
    folders = ['migrations']
    for vendor in sorted(os.listdir(os.path.join(root, 'modules'))):
        if not os.path.isdir(os.path.join(root, 'modules', vendor)):
            continue
        for module in sorted(os.listdir(os.path.join(root, 'modules', vendor))):
            folders.append('modules/%s/%s/migrations' % (vendor, module))

    found = {}
    for folder in folders:
        path = os.path.join(root, folder)
        if not os.path.isdir(path):
            continue
        for name in sorted(os.listdir(path)):
            migration = re.match(r'(\d{10})_', name)
            if not migration or name.endswith('.md') or migration.group(1) > last:
                continue
            if BASELINE_ID.fullmatch(os.path.splitext(name)[0]):
                continue
            found.setdefault(folder, []).append(name)
    return found


def folded(args):
    """Fails while migrations that a fold should have removed are still in the tree (see unfolded())."""
    found = unfolded()
    if not found:
        return 0
    total = sum(len(names) for names in found.values())
    print('packs.py: %d migrations in %d folders are not folded into baselines yet:' % (total, len(found)), file=sys.stderr)
    for folder, names in sorted(found.items(), key=lambda item: -len(item[1]))[:10]:
        print('  %-48s %d, from %s' % (folder, len(names), names[0]), file=sys.stderr)
    if len(found) > 10:
        print('  ... %d more folders' % (len(found) - 10), file=sys.stderr)
    print('Fold them on master, in a pull request of their own (scripts/release/fold.sh <version> --from <previous> --write),\n'
          'then cut the release branch again from master.', file=sys.stderr)
    return 1


def main():
    parser = argparse.ArgumentParser(description='Builds the files part of UNA update packs.')
    commands = parser.add_subparsers(dest='command', required=True)

    p = commands.add_parser('system')
    p.add_argument('--old-tree', required=True, help='unpacked package of the previous release')
    p.add_argument('--new-tree', required=True, help='unpacked package of the new release')
    p.add_argument('--from', dest='v_from', required=True, help='previous system version, as in BX_DOL_VERSION')
    p.add_argument('--to', dest='v_to', required=True, help='new system version, as in BX_DOL_VERSION')
    p.add_argument('--out', default='.', help='where the repository tree is written (default: here)')
    p.set_defaults(run=system_pack)

    p = commands.add_parser('modules')
    p.add_argument('--since', required=True, help='git ref of the previous release, to report changed modules that get no pack')
    p.add_argument('--from-ref', help='compare every module with this ref instead of the commit that added its last pack')
    p.add_argument('--to-ref', required=True, help='git ref of the new release')
    p.add_argument('--system-version', required=True, help='new system version, for compatible_with')
    p.add_argument('--published', required=True, help='file with the published modules (published.txt); others get no packs')
    p.add_argument('--module', action='append', help='only this module folder (repeatable)')
    p.add_argument('--date', required=True, help='YYYYMMDD, the day of the release, for migration file names')
    p.add_argument('--min-system-version', required=True, help='previous system version, for the version migrations')
    p.add_argument('--rebuild', action='store_true', help="make a pack again when the module's version already has one")
    p.add_argument('--require-coverage', action='store_true', help='fail on undelivered changes to existing modules')
    p.add_argument('--installed-only', action='store_true', help='separate update packs for named non-Market modules from the previous release')
    p.add_argument('--first-packs', action='store_true', help='make a first update pack for a changed module that never had one')
    p.add_argument('--exclude', action='append', help='with --first-packs: no first pack for this module folder (repeatable)')
    p.add_argument('--out', default='.', help='where the repository tree is written (default: here)')
    p.set_defaults(run=module_packs)

    p = commands.add_parser('system-finish')
    p.add_argument('--from', dest='v_from', required=True)
    p.add_argument('--to', dest='v_to', required=True)
    p.add_argument('--date', required=True, help='YYYYMMDD, the day of the release, for the migration file name')
    p.add_argument('--out', default='.')
    p.set_defaults(run=system_finish)

    p = commands.add_parser('built')
    p.add_argument('--new-tree', required=True, help='unpacked package of the new release')
    p.add_argument('--system-version', required=True)
    p.add_argument('--stage', action='store_true', help='stage the copied build outputs even if ignored')
    p.set_defaults(run=built)

    p = commands.add_parser('versions')
    p.add_argument('--mode', required=True, choices=('release', 'dev'))
    p.add_argument('--orig-ref', default='HEAD', help='dev: the commit before the release commit, where the values that the release replaced come from')
    p.add_argument('--system-version', required=True, help='system version of the release')
    p.add_argument('--published', required=True, help='file with the published modules (published.txt); release: others are not changed, dev: they get back the version that the release replaced')
    p.add_argument('--write', action='store_true', help='change the files; without it only the list is printed')
    p.set_defaults(run=versions)

    p = commands.add_parser('folded')
    p.set_defaults(run=folded)

    p = commands.add_parser('verify')
    p.add_argument('--generated', required=True, help='folder that system/modules wrote with --out')
    p.add_argument('--ref', required=True, help='git ref that has the committed packs')
    p.add_argument('--limit', type=int, default=12, help='differences printed per pack')
    p.set_defaults(run=verify)

    args = parser.parse_args()
    sys.exit(args.run(args) or 0)


if __name__ == '__main__':
    main()
