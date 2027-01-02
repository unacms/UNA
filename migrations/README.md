# Database migrations

UNA runs install SQL once, when a site or module is installed. A change to install SQL reaches
new installs and never a database that is already installed. A migration carries that change to
installed sites. `periodic/migration.php` (`BxDolMigrations`) runs each migration once per
database and records it in the `sys_migrations` table. After it applies anything it recompiles
languages, clears UNA's caches and bumps `sys_revision`.

Until 15.0.0 is released this runs alongside the update packs, on sites that follow master such
as api.unacms.app, which runs it on every start. After 15.0.0 it is meant to replace the update
packs.

## Update channels

The site's update channel, the `sys_upgrade_channel` option, decides which files a site gets,
not which migrations run: a run takes every migration in the site's files, on any channel.

- `dev`: the files come from the code repository, as on api.unacms.app. No update pack runs
  there: cron skips them, and an update started from Studio or `scripts/manage.php` is refused
  with that reason. So after a run with no failure, `periodic/migration.php` sets each installed
  module's `sys_modules`.`version` to the version of its files (`install/config.php`, and
  `BX_DOL_VERSION` for the system, whose folder is `migrations/`). A module whose folder still
  has a migration that has not run (failed, waiting or held) keeps its old version, so the
  version shows that its update finished; a failed run changes no version. Since the files are
  the code that runs, a migration on `dev` waits only for a newer UNA than `BX_DOL_VERSION`.
- `beta` and `stable`: the files come with update packs, which run the migrations they bring
  and then set the new version.

A new site starts on `dev` when it is installed from the repository, on `beta` from an alpha,
beta or RC package, and on `stable` from a stable one (`scripts/release/release.sh` sets it in
the package). An updated site keeps the channel its admin chose.

`php periodic/migration.php --channel=dev` sets the channel.

## Folders

- `migrations/` (this folder): common migrations, which belong to no module.
- `modules/<vendor>/<module>/migrations/`: a module's migrations. They run while the module is
  installed, as their scope allows (see "Scope"). Installing a module records its migrations
  without running them, because its install SQL already has them.

The system has no folder of its own: every migration of the system goes in `migrations/`.

A module without a `migrations/` folder installs and updates as before.

A fresh install records every migration it ships with as `baseline` without running it.

### Core installer order

The numbered files in `install/sql/system/` run in ascending three-digit order on the same database
connection. Each file owns its tables and their initial rows. Keep dependent queries after the
tables and rows they read. Place generated ID assignments beside the inserts they use. A new
group can take an unused number between existing groups. The installer runs the applicable
MariaDB additions, site values and other install files afterward.

The release fold treats the directory as one input named `system/system.sql` so it can compare
against older releases containing `install/sql/system.sql`. A tree with both layouts is ambiguous.
Changing the file layout alone requires no migration. A change to the installed values still does.

## When a PR needs one

Add a migration when the PR changes what an installed site has in its database:

- `install/sql/*.sql`, `install/sql/system/*.sql` and `modules/system/install/sql/*.sql`
- a module's `install.sql`, `enable.sql` or `enable-app.sql` (`modules/*/*/install/sql/`)
- language strings: `modules/boonex/english/data/langs/system/en.xml` and a module's
  `install/langs/*.xml`

`disable.sql` and `uninstall.sql` run when a module is removed, so changes there need none.

The `Database migrations` check fails a PR that changes those files without adding a new
migration, unless the PR description says there is no database migration
("No database migration."). Say why there, for example "only changes uninstall SQL".
Editing a migration that is already on master does not count: sites that ran it never run it
again.

## Scope

Every migration says which install SQL file its change belongs to, in a comment next to its
version line:

```
UNA-Migration-Scope: install
```

| Scope | Its change belongs to | Examples |
|---|---|---|
| `install` | `install.sql`, install/sql of the core, language files | tables and columns, options, objects, language strings |
| `enable` | `enable.sql` | pages, blocks, menu items, alerts, ACL actions |
| `app` | `enable-app.sql` (`enable-app-menus.sql`, `enable-app-pages.sql` for the core) | `active_api`, `config_api` |

Whether a migration runs depends on its scope and its module's state:

| Module | install | enable | app |
|---|---|---|---|
| enabled, `sync_app` on | runs | runs | runs |
| enabled, `sync_app` off | runs | runs | skipped |
| disabled | runs | skipped | skipped |

A skipped migration is recorded as `skipped` and never runs: enabling the module runs its
`enable.sql`, and turning `sync_app` on (or Apply in Studio's API settings) runs its
`enable-app.sql`, which already have the change. Common migrations follow the system module's
`sync_app` (the system's own changes are common migrations). Nothing waits for a module's state to change.

So an `enable` or `app` migration changes no tables (`ALTER`, `CREATE` or `DROP` of a table or
index, `RENAME TABLE`,
or `BxDolMigrationsHelper::addColumn` and the like); `--check` refuses one that does. Language
strings (`.xml`) are always `install`: a module's strings are there while it is installed.

Files up to `2026120199` (`BxDolMigrations::SCOPE_REQUIRED_AFTER`) have no scope. They run
while their module is enabled; a disabled module's files wait from the first of them on, until
it is enabled. The first fold into baselines removes them, and this rule with them.

## Names and order

`YYYYMMDDNN_<scope>_short_desc.ext`: the date you write it, NN a serial number for that day
(00, 01, 02, ...), the scope, then a short description in lowercase words joined by `_`. A
language file ends with `_` and its language. For example `2026120200_install_sockets_type.sql`,
`2026120201_app_menu_icons.sql`, `2026120202_install_vocabulary_en.xml`. `--check` refuses a
name that does not match the file's scope. The name without extension is the migration id. The
`YYYYMMDDNN` part is unique within a folder, and an id is never changed or reused once it is on
master.

Migrations run in id order across all folders, so a module migration written after a common
one runs after it. On the same `YYYYMMDDNN`, common migrations run first, then the modules'. A module comes after the modules it depends on
(`dependencies` in its `install/config.php`, kept in `sys_modules`), and otherwise by name. A module whose
dependency is not enabled, or which depends on a module that depends on it, fails at its first
migration. The first failure stops the run: nothing after it runs until it succeeds.

Dependencies only order migrations of the same `YYYYMMDDNN`: a migration that needs another
module's change is dated after it, so it already runs after it.

## Formats

The extension sets the format. Any other file is an error, except `*.md` and dot files.

Every file declares the oldest UNA version it runs on, in a comment, before anything else:

```
UNA-Migration-Min-System-Version: 15.0.0
```

While the installed system is older (`sys_modules` version of `system`, or `BX_DOL_VERSION` on
the `dev` channel; 15.0.0-RC3 is older than 15.0.0), the migration waits, and so do the later files of its folder, which may depend
on it; other folders go on. `periodic/migration.php` lists what waits, and the next run picks
it up once the version is there. An update pack stops instead, before it sets the new version,
so it can be run again. So declare the version the migration's code needs: for a change that
sites on the current master need now, that is the version in `inc/version.inc.php`.

### SQL

Statements run one by one with an empty `sql_mode`, as UNA's installer runs install SQL, so an
`INSERT` may leave out columns that have defaults. `SET @var = ...` carries over to the next
statements of the same file. `DELIMITER` lines work as in install SQL.

```sql
-- UNA-Migration-Min-System-Version: 15.0.0
-- UNA-Migration-Scope: enable
-- Posts: "Popular" menu item (#6100). sys_menu_items has no unique key on the name, so
-- INSERT IGNORE would add it again on every run.
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title`, `link`, `active`, `order`)
SELECT 'bx_posts_submenu', 'bx_posts', 'posts-popular', '_bx_posts_menu_item_title_entries_popular', 'page.php?i=posts-popular', 1, 3 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'bx_posts_submenu' AND `name` = 'posts-popular');
```

### PHP

For changes SQL cannot express well. It runs with UNA loaded and starts with the same guard as
every UNA file, so a web request for it does nothing. Returning `false` or throwing fails it; a
returned function is called the same way.

```php
<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0
 * UNA-Migration-Scope: install
 * Splash: the new default text, for sites that still have the old one
 */

BxDolDb::getInstance()->query("UPDATE `sys_options` SET `value` = :new WHERE `name` = :name AND `value` = :old",
    ['new' => 'New text', 'name' => 'sys_site_splash_code_web', 'old' => 'Old text']);
```

#### Independent of the system code

A migration is frozen: it runs once on a site that updates from any earlier release, and again on every
folded or restored database, long after it was written. The system code it could call is not frozen, and
it is not the code of the release the migration was written for:

- **An update runs in the process that started it.** Studio's updater and `scripts/manage.php` load classes
  of the previous release, copy the new files over them, and only then run the migrations. A class
  loaded before the copy stays as it was, so a method added in this release is undefined in it
  (`Call to undefined method BxDolPage::getSectionSeed()` stopped the 15.0.0-RC4 to RC5 update this way). A class
  not loaded yet comes from the new files. Which one a migration gets depends on what the process
  touched before, so never rely on either.
- **Later releases change the code.** A method a migration calls may be renamed, get other arguments,
  other defaults or other dependencies, or be removed, and a migration written today then breaks a
  site that updates next year.

So a migration needs nothing from the system code that was not there before it and is not certain to stay:

- Work with SQL and plain PHP. `BxDolDb::getInstance()` with `query`, `getOne`, `getRow`, `getAll`,
  `getAllWithKey`, `prepare` and `implode_escape` is the one way in, and
  [`BxDolMigrationsHelper`](#shorthands-bxdolmigrationshelper) the other. Read what the migration needs from tables
  and files with a query, `file_get_contents` or `include`, and write the new rows and values with a statement
  of its own.
- Do not call a method of another `BxDol*`, `BxBase*`, `BxTempl*` or module class (`BxDolPage`, `BxDolPageQuery`,
  `BxDolModuleQuery`, `BxDolInstallerUtils`, a module's `Db` or `Module` class, ...), however old it is, and
  never one added in the same release. Copy the few lines of logic you need into the migration, with a comment
  saying where from. A copy is fine here: it is frozen on purpose.
- Constants (`BX_DIRECTORY_PATH_MODULES`) are fine. A system function (`bx_*()`, `get_mb_*()`) only when it is old and certain to stay;
  prefer plain PHP.
- `BxDolMigrationsHelper` is allowed because it belongs to the migration runner, not to the system code: an update
  loads it after the copy, and a method of it is only added, never renamed, changed or removed.
- Do not move a migration's logic into a system method to share it with the application.
- Keep the migration to simple operations (`UPDATE`, `INSERT ... WHERE NOT EXISTS`, `addColumn`). A `.sql`
  migration cannot call anything, so it is the first choice. A `.php` one is for data the SQL cannot move.

A `.php` migration is carried into a baseline as it is, and the fold runs it with the new code loaded, so it
does not find a call like this. Look for one yourself: every `Bx...::` and every method of an object other
than the database (`BxDolDb`) and `BxDolMigrationsHelper` is a call to remove. To test a migration, check out the previous
release's tag as a second tree, share `inc/header.inc.php` and `plugins/` with it, and run the migration in it, so the
classes loaded are the previous release's.

#### Shorthands: `BxDolMigrationsHelper`

Static helpers for what update packs did in `installer.php` and `config.php`. They work on MySQL
5.7 too, which has no `ADD COLUMN IF NOT EXISTS`, and a second run changes nothing. They only
touch the database: a migration never changes files, those come with git. They throw on an
error, which fails the migration.

```php
BxDolMigrationsHelper::addColumn('sys_keys', 'scope', "tinyint(4) NOT NULL DEFAULT '0' AFTER `data`");
BxDolMigrationsHelper::addIndex('bx_timeline_events', 'date_id', ['date', 'id']);
BxDolMigrationsHelper::dropColumn('sys_menu_items', 'group_name');
BxDolMigrationsHelper::moduleUpdated('timeline', '15.0.7', '15.0.8');
```

- `addColumn($sTable, $sColumn, $sDefinition)` and `addIndex($sTable, $sIndex, $aColumns)` add the
  column or index only when it is missing and return whether they did. Names are letters, digits
  and `_` only. An index column may carry a prefix length, as `'name(191)'`.
- `dropColumn($sTable, $sColumn)` drops the column only when it is there and returns whether it
  did.
- `moduleUpdated($sModuleUri, $sFrom, $sTo)` sets `sys_modules`.`version` to `$sTo`, and only when
  the module has `$sFrom` now (`15.0.0.RC3` and `15.0.0-RC3` are the same version). It also sets
  the module's `note` from its `install/config.php`, when that defines one. The URI is
  `sys_modules`.`uri`, `system` for the system module.

### XML: language strings

The format of update packs' language files. `string_add` adds a key, `string_upd` changes a
string, and `string_del` deletes a key from every language. Strings go in the language that
`name` names, in the module's language category (`category="..."` on `<resources>` sets
another; a category that does not exist, because its module is not installed, changes
nothing). Where that language is not installed the file changes nothing either: installing the
language or module later brings its current strings. That lets a language module carry the
strings of other modules, one file per module, with `category` set to the module's.

```xml
<?xml version="1.0" encoding="UTF-8"?>
<!-- UNA-Migration-Min-System-Version: 15.0.0 -->
<!-- UNA-Migration-Scope: install -->
<resources name="en" flag="gb" title="English">
    <string_add name="_bx_posts_txt_popular"><![CDATA[Popular]]></string_add>
    <string_upd name="_sys_txt_login"><![CDATA[Sign in]]></string_upd>
    <string_del name="_bx_posts_txt_old"></string_del>
</resources>
```

A key may have spaces inside it (`_Member Login`), not at its ends.

A site's own wording stays when a `string_upd` names the text it replaces. The string changes
only while it still has that text; if an admin changed it, it is left as it is (and the run
logs it), and so is a string the language does not have. Name the text in `old`, or, for a
long text or one with line breaks (an XML attribute turns those into spaces), its md5 in
`old_md5`. Several texts, such as the ones earlier releases shipped, go in `old_md5`, split by
spaces. Hashes are 32 lowercase hex digits of the exact stored text, for example
`printf %s 'Comments Text' | md5sum`.

```xml
<string_upd name="_bx_forum_form_entry_input_text_comments" old="Comments Text"><![CDATA[Comments text]]></string_upd>
<string_upd name="_bx_forum_page_title_browse_new" old_md5="12b19463bdf58a9ffab320fdd4c7c060 b93262975ddcbff5607a24b63411e17d"><![CDATA[New discussions]]></string_upd>
```

A `string_upd` without them, or with `force="1"`, which only says that it was meant, changes
the string whatever it is now, as it always did. Take that for a string that must be the same
on every site. `old`, `old_md5` and `force` are for `string_upd` only, and `force` cannot come
with the others. A language module's translation names the old translation, not the English
text.

Change the strings in the language's install files too (`install/langs/en.xml`), so new
installs get them.

## Safe to run twice

A migration must be safe to run on a database that already has its change. A site installed
from an older commit, or restored from a backup, runs every migration it has not recorded, and
a failed migration runs again from its first statement.

- `CREATE TABLE IF NOT EXISTS`, `ALTER TABLE ... ADD COLUMN IF NOT EXISTS`,
  `ADD INDEX IF NOT EXISTS`, `DROP ... IF EXISTS` (MariaDB syntax).
- New rows: `INSERT IGNORE` only when the table has a unique key on them (check the
  `CREATE TABLE`; many, like `sys_menu_items` and `sys_pages_blocks`, have none), otherwise
  `INSERT ... SELECT ... FROM DUAL WHERE NOT EXISTS (...)`.
- Changed rows: `UPDATE ... WHERE` the old value, so an admin's own setting is left alone.
- Never delete a row and insert it again to change it. It gets a new id, and anything that
  refers to the old one breaks.
- Copy `CREATE TABLE` from install SQL as it is, which has no engine or collation (see "Table
  options").

Each migration runs in a transaction together with its record in the ledger. That only helps
where its tables are InnoDB and it has no DDL: `CREATE`, `ALTER` and `DROP` commit on their own,
and MyISAM and Aria tables ignore transactions. So write it to be run twice anyway.

## Table options

A site's tables get the engine and the collation of its connection, which `BxDolDb` sets for every
connection: `BX_DATABASE_ENGINE` (InnoDB or MyISAM, chosen at install, MyISAM when the server has no
InnoDB or the constant is missing, or another engine such as Aria set by hand) and
`BX_DATABASE_COLLATE` (`utf8mb4_unicode_ci` when it is missing).
So neither a migration nor install SQL names them:

- no `ENGINE=`, `DEFAULT CHARSET`, `CHARSET=`, `CHARACTER SET` or `COLLATE` on a table or a column;
- except a column's binary collation, which compares the same on every site:
  `` `key` varchar(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL ``, or `COLLATE utf8mb4_bin`
  in a query;
- `ENGINE=InnoDB` stays only on the tables whose code needs it, which
  `tests/units/install/TableOptionsTest.php` lists (the tasks timers, which `BxTasksDb` changes in
  a transaction, `bx_analytics_events`, whose keys are over MyISAM's 1000 bytes, and the MariaDB
  vector tables). A migration that creates or converts one says so in a line of its own:

```php
/*
 * UNA-Migration-Scope: install
 * UNA-Migration-InnoDB: bx_tasks_timers, which BxTasksDb::logPausedTimer() changes in a transaction
 */
```

`--check` refuses a file with any of them (`BxDolMigrations::findTableOptions()`); `.xml` files
are not checked. Don't add a table to the InnoDB list for transactions in new code: it does not
use them (see `AGENTS.md`). `fold` leaves them out of the baselines it writes, and keeps an
`ENGINE` only where the install SQL's `CREATE TABLE` names it, adding the `UNA-Migration-InnoDB`
line.

## Failures

The failed migration is rolled back where the tables allow and recorded with status `failed`,
the time and the error. It does not count as done. The run stops there, exits with status 1,
and the log says `[migrations] FAILED`, the migration, the file and which statement. The next
run starts again from that migration, so fix it by editing that same file; once it runs, its
row says `applied`. When rebuilding languages or caches fails after migrations ran, the ledger
keeps a `~refresh-pending` row and every run tries the rebuild again.

`php periodic/migration.php --status` shows the channel, the pending migrations, those that wait
for a newer UNA, the last error of each failed one and the problems below, without running
anything.

## Changed or removed files

A migration that has run is never run again, even when its file changes: a further change goes
in a new migration. CI fails a PR that edits a migration already on master (except as below), or
deletes one that no baseline covers.

Before running anything, a run compares the files of the migrations this database ran with the
checksums in the ledger. When one changed, or is gone and no baseline covers it, nothing runs
and the run exits with status 1, naming the files. The database may lack what the new file
says, or have something the old file did that nothing else expects. Restore the files, or check
the database by hand, then accept the files as they are now:

```bash
php periodic/migration.php --accept
```

A disabled module is checked like any other, since its `install` migrations ran. A `skipped` one is not: it never ran, so a change to its file changes nothing in the database.

The one change made to a migration on master on purpose is one that does nothing on a database
that ran the file, such as taking `ENGINE` and `COLLATE` out of a baseline's
`CREATE TABLE IF NOT EXISTS`. Its old checksum goes in `BxDolMigrations::REPLACED_CHECKSUMS`, by
module (`''` for common) and id: a run on a database that recorded that checksum takes the file as
it is now and logs it, without `--accept`, and CI lets the PR change a file whose checksum on the
base branch is listed there. Every later change of the file stops runs as before.

## Update packs

An update pack built with `scripts/release/` has no SQL of its own. It brings the migrations and
runs them with `BxDolMigrations::forUpdate()`, whatever the site's update channel:

- the system pack (`upgrade/files/<from>-<to>/script.php`) runs the common folder, after the pack's files are copied, and only then sets the
  new system version: a failed migration leaves the site on the previous version, so the update can be run again and the
  module packs, which need the new version, wait;
- a module's pack runs that module's folder in its `execute_sql` step
  (`BxDolStudioUpdater::actionExecuteSql`, through `BxDolMigrations::runForModule()`), after
  `update_files` copied it from the pack's `source/migrations/`.

A migration that waits (its Min-System-Version is above the site's) stops the pack before it
sets the new version, so the pack can be run again later.

Each migration runs once and is recorded in the ledger, so the site has nothing pending
afterwards. A pack carries the module's whole `migrations/` folder: a site that got earlier
changes from packs' SQL has none of those files, and a migration is safe to run on a database
that already has its change.

## Updating by copying files

A site updated by copying a newer release's files over its own (not with the update packs):

1. Back up the database and the files.
2. Copy the new files over the old ones.
3. Run `php periodic/migration.php --status` to see what will run and whether any file of a
   migration that ran changed, then `php periodic/migration.php`.
4. Check the site, and that `--status` reports nothing pending.

A run that stops halfway (a failure, or the process killed) leaves the ledger with what did run,
so the next run continues from there. That is why each migration must be safe to run twice.

## Baselines

Old migrations can be folded into install SQL and deleted, leaving a baseline in their place.
A baseline is a migration (`.sql`, `.php` or `.xml`) that also lists the migrations it covers,
all earlier ones from its own folder:

```sql
-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- UNA-Migration-Baseline-Covers: 2026102900_sockets_type_default 2026110300_posts_popular
INSERT INTO `sys_menu_items` (...) SELECT ... FROM DUAL WHERE NOT EXISTS (...);
```

- A fresh install records the baseline like any other migration.
- A database whose ledger has every covered migration records the baseline without running it.
- A database that misses any of them runs the baseline's statements, code or strings, which
  must bring it to the state the covered migrations would have (the covered files are gone).
  An SQL baseline with no statements fails there, naming the migrations that database never
  ran. An `.xml` baseline adds each of its strings, and updates it where an older text is there.
- A baseline runs where the first migration it covers would have run, not at its own date, so
  a migration in another folder that came after a covered one still runs after the baseline.
- The baselines of one release (named `YYYYMMDDNN_<scope>_baseline_<release>[_<category>][_<language>]`,
  the release as in `15_0_0_rc5`) run together, where the first migration any of them covers
  would have run: the common folder's first, then modules after the modules
  they depend on. A module's baseline may use what the common one adds.
- Baselines stay for good. `--check` refuses a baseline that covers a file still in its folder,
  another baseline, or a file that a baseline of another release covers. Baselines of one
  release may share what they cover. The ledger rows of covered migrations stay.

## Folding

Before a release branch is cut, its migrations are folded into baselines on master, in a pull
request of their own:

```bash
scripts/release/fold.sh 15.0.0-RC5 --from 15.0.0-RC4
scripts/release/fold.sh 15.0.0-RC5 --from 15.0.0-RC4 --write
```

`fold.sh` takes the previous release's files from its tag and loads the install SQL of both
releases into two scratch databases, one file at a time, in the order a new site runs them.
For every folder it then writes (`scripts/release/fold.php`):

- a baseline per scope with what the folder's install SQL changed between the two releases, in
  forms that run on a database of either release: `CREATE TABLE IF NOT EXISTS`, columns and
  indexes through `BxDolMigrationsHelper` (MySQL 5.7 has no `ADD COLUMN IF NOT EXISTS`),
  `INSERT ... WHERE NOT EXISTS` on the row's key, `UPDATE ... WHERE` the column still has the
  old value (so a site's own value stays), `DELETE` by key. Rows whose key several rows share
  are deleted and inserted again. A reference to another row's id is written as that row's key
  (`Fold::REFS`). A column's changed value is not carried when an updated site gains nothing from it (`Fold::isNoise()`): positions (`order`,
  which the install order hands out and a site sorts itself), install times that differ by seconds between two loads of the
  same SQL, `text_updated` (when a wiki block's text was saved), and "no value" written another way (NULL against `''` or `0`). The rows of `sys_pages_wiki_blocks` (the wiki text, which members edit and which refers to a block's `id`, different on every site) are never carried (`Fold::SKIPPED_ROWS`). A new row still comes with its `order`. The
  tables of `Fold::ORDER_TABLES` are the exception to the positions: a changed `order` there is carried as
  `UPDATE ... WHERE` the old `order`, so a site that sorted the row itself keeps its own value. `install.sql` and the system's files (`install/sql/addon.sql` too, run as the installer does, after `system.sql`; its `{markers}` are the site's own values, so a row that holds one is left out) give the install baseline, `enable.sql`
  the enable one, `enable-app.sql` and every `active_api` or `config_api` change the app one,
  and table changes always go to the install one;
- the home page and the dashboard (`Fold::KEPT_PAGES`) are the admin's to arrange, so their blocks
  (`sys_pages_blocks` with `object` `sys_home` or `sys_dashboard`) are only added: a block of the new
  release that the previous one lacks is an `INSERT ... WHERE NOT EXISTS` with `active` 0 and `active_api` 0, on the
  site and in the apps alike, for the admin to switch on. No baseline sets `active_api` of these blocks; the app baseline
  only carries their other app columns (`config_api`). A block of the previous release gets no `UPDATE` or `DELETE`,
  also when its key several rows share changed. A block whose key changed (another title or service call in its content) is
  paired with the new key on the same page, module and type, and the site's block gets an `UPDATE` of the key guarded by the
  old one, so it keeps its place and state and no second copy appears; a block that cannot be paired is a warning. Their `layout_id` in `sys_objects_page` is not changed either. The fold
  prints a note for every change it leaves out. The template blocks (`object` = '', the block catalog of Studio) follow the common rules;
- the code of the folder's `.php` migrations added since the previous release, in the baseline
  of their scope (a file without one: install when it changes tables), after new tables and
  columns and before rows: data moves that install SQL cannot show. A migration listed in `Fold::PHP_AFTER_ROWS`
  goes in a `..._after.php` baseline of its own, the last of the folder. The rows of a baseline are guarded by the
  value the previous release had, so a migration that rewrites that value first (a `REPLACE` inside a default) leaves
  them nothing to find; run after them, it finds the new default and changes only what the operator edited. List a
  migration there when the check finds a default that stays as the migration left it instead of the install SQL's;
- an `.xml` baseline per language and category with what the folder's `.xml` migrations added
  since the previous release leave. The last operation on a key wins: a key added and then
  deleted is only deleted, one deleted and added again only added. `string_del` removes a key
  in every language, so a folder's deletions go in an English group of its own baseline that runs
  first, with the folder's conditions and covered files. Baselines run folder after folder
  (common first), so a string that a module deletes and another folder then adds or sets (an
  add, or a `string_upd` without an old text) would be deleted again: the fold stops with an
  error for that key, to be settled by hand (add it in the module's own folder, or use another
  key). A deletion of the common folder is not a problem, it runs before every module. A `string_upd` that names
  its old text keeps it as `old_md5`; changes of one key that follow each other fold into one
  that expects every text of the chain and sets the last;
- a `..._strings.sql` baseline, after the `.xml` ones, with the statements of the folder's `.sql`
  migrations added since the previous release that write language strings or `sys_modules`
  (module titles, for one). Install SQL has neither (the installer adds them from language files
  and module configs), so the comparison cannot show these changes. They run as they were
  written, guarded by the old value like every migration.

A hand edit of a generated baseline is lost on the next `--write`, so it is recorded in
[`scripts/release/fold-patches/`](../scripts/release/fold-patches/README.md) as a patch per fold, which `fold.sh --write`
applies by itself.

What a script can't decide or generate is a warning, printed before anything is written, and
`--write` refuses to run while there are any (`fold.sh --write --accept-warnings` runs anyway,
after the change was written by hand or by an AI in the migration; a covered file is deleted, so
whatever no baseline carries is gone with it). The warnings are: a changed, added or removed
primary key or `AUTO_INCREMENT` column; a view, trigger, procedure, function, event, `RENAME TABLE`
or prepared statement in the install SQL, or any statement fold doesn't read, that differs
between the releases; a new `.sql` migration that changes rows of a table the install SQL does
not fill (those files are not carried, only `.php` ones are); a column that looks renamed (one
dropped and one added with the same type) or a table (one gone and one new with the same
columns), which would lose the data; a new `UNIQUE` index (duplicate rows fail it) or a
`MODIFY` that narrows a column (`NULL` to `NOT NULL`, a smaller integer or a shorter string,
fewer decimals, a changed sign, `ENUM` or `SET` values removed or reordered, another type); a
column from `Fold::REFS` whose value is an id no row has; an install statement that fails in
one release only (one that fails in both is a note).

Every baseline of a folder covers every migration file in it, which `--write` deletes. Files the
previous release already had changed nothing on its sites, so they are only covered. A
baseline declares the previous release as its Min-System-Version, which the update pack can run
before it sets the new version.

Before writing, `fold.sh` runs the baselines twice on a copy of the previous release's database
and once on a copy of the new one, with `BxDolMigrations`, and compares each with the new
release's install SQL. What remains is listed for review: deliberate differences of updated
sites (a `.php` migration that keeps a site's old splash, or seeds page sections from the
site's pages), or a bug in the fold to fix before `--write`. It needs a site with
`inc/header.inc.php` and a database user that can create the `fold_*` databases; in the dev
stack (the fold needs more memory than the container's default):

```bash
FOLD_PHP="docker compose exec -T -e UNA_DB_NAME -e UNA_DB_USER -e UNA_DB_PWD -e UNA_SKIP_REDIRECT -e UNA_SKIP_INSTALL_FOLDER_CHECK -e UNA_SKIP_MINIMAL_REQUIREMENTS -w /opt/una php php -d memory_limit=-1" \
    scripts/release/fold.sh 15.0.0-RC5 --from 15.0.0-RC4
```

### The baselines against the migrations

A baseline must leave an updated site where its migrations did, which is not always where the new
install SQL is: a changed install default is for new sites, and what an operator chose stays. So
`fold.sh` also runs the migrations the baselines replace (`fold.php --originals`, left in
`tmp/fold/migrations`) on a copy of the previous release's database and compares its `sys_options`
and `sys_menu_templates` (`Fold::SITE_TABLES`) with the copy the baselines ran on. The result is
`tmp/fold/check-migrations.txt`, each line `table key: <baselines> instead of <migrations>`. Read it
before `--write`; an empty file is the goal. A module introduced in this release has no
tables on the previous site. The check runs its original migrations twice on a separate copy
of the new schema, keeping the old-site comparison limited to modules the site could have had.
Both baseline checks still run every module. New module settings can therefore appear only on
the baseline side of the comparison.

For every line decide who is right, and fix the fold, not the generated baseline
(it is generated again): the rules are constants of `scripts/release/fold.lib.php`, with the
unit tests in `tests/units/scripts/release/FoldTest.php`.

- **An option's value the operator chooses** (the baseline moves it to a new default, no migration did):
  add the option to `Fold::KEEP_VALUES`. The baseline then writes no `UPDATE` of it, and the fold
  prints a note. Do not add an option whose default a migration changed with `UPDATE ... WHERE` the old value:
  that change reaches the sites and the baseline carries it. Read the release's migrations
  (`grep -rn <name> migrations modules/*/*/migrations`) before you decide.
- **A new option the migrations seeded with a value of its own** (the old header, `UNIX_TIMESTAMP()` for
  files that were there before): add it to `Fold::UPGRADE_VALUES`, `['sql' => 'EXPR']` for an expression.
  The baseline inserts the row with that value; a new site still gets the install SQL's. An entry
  belongs to the release being folded: drop those of earlier ones.
- **A row with a fixed id that code or install SQL names by number** (the menu templates 35-37,
  `BX_MENU_TEMPLATE_TILES`): the table and the first random id go in `Fold::FIXED_IDS`. The
  baseline keeps the id and refers to it as a number; a row above it is found by its key.
- A `sys_options` value that differs by a few seconds (`sys_transcoder_unsigned_before`, which is
  `UNIX_TIMESTAMP()`) is the two runs at different times, no error. A row of a module that the previous
  release didn't have is expected too, since its migrations run on the new schema only.
- A line for a table outside `Fold::SITE_TABLES` is not found this way. Add the table to the list when
  a release changes its defaults the same way.

## Checking it

Check the files, as CI does (no database needed):

```bash
docker compose exec -w /opt/una php php periodic/migration.php --check
```

`php scripts/manage.php -u <path to UNA> -c migrate` runs the same script, with `-o status`,
`check`, `accept` or `baseline` for its options and `--db_*` for another database.

Run it against your local site, on the dev channel so module versions follow your files:

```bash
docker compose exec -w /opt/una php php periodic/migration.php --channel=dev
docker compose exec -w /opt/una php php periodic/migration.php
```

The ledger then skips it, so for a second run use the integration test `MigrationsDbTest`. It
runs every migration of `migrations/` and of the installed modules twice against the test
database, ignoring the ledger, and fails on any error or when the second run changes anything.
On CI that database is a fresh install of the PR, which already has every change, so it also
proves the migration is safe to run where the change is in place.

```bash
docker compose exec -w /opt/una php ./plugins/bin/phpunit -c tests/phpunit.xml --filter MigrationsDbTest
```
