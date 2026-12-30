# Notes for coding agents

# Project Structure

This repository contains the UNA PHP application and the NEO frontend monorepo as `neo/` subfolder.

## Repository layout

```text
/
├── ...                    # UNA PHP application
├── tests/                 # UNA PHP unit and integration tests
├── modules/               # UNA modules
├── tools/                 # Agent MCP tools (see tools/AGENTS.md)
├── ...
└── neo/                   # NEO frontend monorepo
    ├── apps/
    │   ├── expo/          # Expo / React Native mobile application
    │   └── next/          # Next.js web frontend
    ├── packages/          # Shared frontend packages
    ├── package.json
    └── ...
```

## UNA coding restrictions

These apply to UNA PHP (`inc/`, `modules/`, `studio/`, `template/`, and install or update SQL). They do not apply to `neo/`.

- Text may contain multibyte characters. Do not use byte-oriented functions (`strlen`, `substr`, `strpos`, `strrpos`, `strtolower`, `strtoupper`, `substr_replace`) on it. Use `get_mb_len`, `get_mb_substr`, `get_mb_replace`, `bx_mb_strpos`, and `bx_mb_substr_replace` from `inc/utils.inc.php`.
- Do not migrate the database from PHP. No `CREATE`, `ALTER`, or other schema change that runs when a page or service loads.
- SQL belongs in a `*Db` or `*Query` class. Do not put queries in a module, template, form, page, grid or other classes.
- HTML belongs in a template `*.html` file and is rendered with `parseHtmlByName`. Do not build markup as strings in PHP.
- No Cyrillic characters in code, comments, or SQL. User-facing text is a language key. Errors and logs without translations is acceptable.
- Common system classes (`BxDol*`, `BxBase*`, `BxTempl*`) are autoloaded. Do not guard them with `class_exists`, `bx_import`, or `require`. Custom modules classes need to be explicitly loaded with `bx_import`.
- Do not hardcode a list of module names. Read installed modules from `BxDolModuleQuery`.
- Do not call module by a literal name (`BxDolModule::getInstance('bx_posts')`, `BxDolService::call('bx_posts', ...)`, `new BxPostsModule`) without checking if module is installed `BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts')`.
- Call `getParam` only with a name that exists in `sys_options`. Declare the option in that module's install SQL before reading it.
- Do not add or edit anything under `upgrade/files/` by hand. The release scripts (`scripts/release/`) write it at release time, and the migrations they generate declare the previous release. Do not put new migrations there.
- A change to install SQL also needs a migration for sites that are already installed. See "Database migrations" below.
- Set `active_api` in `modules/system/install/sql/enable-app-pages.sql` (page blocks, including their `config_api`) and `modules/system/install/sql/enable-app-menus.sql` (menu items) for core, for modules use `modules/boonex/*/install/sql/enable-app.sql` files. Do not set it in `install.sql`, `enable.sql`, or other common install and enable scripts.
- Do not write `ENGINE`, `CHARSET`/`CHARACTER SET` or `COLLATE` in SQL (install SQL, migrations, queries): a site's tables may be InnoDB, MyISAM or Aria with any collation, as `BX_DATABASE_ENGINE` and `BX_DATABASE_COLLATE` decide. A column may have a `*_bin` collation (`CHARACTER SET ascii COLLATE ascii_bin`), and `ENGINE=InnoDB` stays only on the tables `tests/units/install/TableOptionsTest.php` lists. `--check` and `TableOptionsTest` refuse the rest.
- Do not use transactions (`beginTransaction`, `commit`, `rollBack`, `START TRANSACTION`): on MyISAM and Aria they do nothing, and a rollback leaves every change in place. Make the change in one statement and check the affected rows (`UPDATE ... WHERE` the expected value, `INSERT IGNORE` on a unique key, `INSERT ... ON DUPLICATE KEY UPDATE`), or serialize with `GET_LOCK` as `BxDolApiV2Idempotency` does. `tests/units/inc/NoTransactionsTest.php` lists the code that still has one.
- Requirements: PHP 8.3 and newer, MySQL 5.7.8/MariaDB 10.2.3 and newer

## Tasks board

People and AI assistants work through the tasks of a UNA site over MCP: claims with leases, dependencies, named values. How to connect and use it: [`docs/tasks-board.md`](docs/tasks-board.md). What assistants are told when they connect is `BxTasksApiV2::apiV2McpInstructions()`; change both together.

## Wording

Before writing or changing an English string that members or admins see (titles, menus, option captions, errors, email subjects), read [`.agents/skills/una-vocabulary/SKILL.md`](.agents/skills/una-vocabulary/SKILL.md). It also lists the legacy `bx_`/`Dol` names that are never renamed.

## Icons

A site draws icons with Lucide (`sys_lucide`, the default) or a Font Awesome set (`sys_fontawesome`, or `bx_fontawesome` with its Pro light and duotone modes), and the admin can switch at any time. Every icon name stored in the database (menu items, page blocks, grid actions, levels, statistics, mime types, a module's own tables) is a Lucide name and must draw under both sets, so every site stores the same names.

- When install SQL or a migration writes a Lucide name, look for `.sys-icon.<name>` in `template/css/icons.css` (`:before`), `modules/boonex/fontawesome/template/css/icons.css` (`:before` and `.fad.sys-icon.<name>:after`) and `modules/boonex/fontawesome/template/css/fonts-duotone.css` (`:after`). Where it is missing, add it as one more selector of the rule of the Font Awesome 5 icon it stands for: the one it replaces, or the nearest one (`tag-plus` on `tag`). Font Awesome Pro already has some Lucide names (`file-spreadsheet`); leave those.
- Never make an icon rename depend on `sys_iconset_default` or on the set a site uses. A migration renames the icon on every site, guarded only by the old value.
- `FontAwesomeAliasesTest` checks the names migrations write, `StoredIconNamesTest` the names an installed site stores, under both sets.

## Studio app icons

Before adding or changing a launcher tile (`studio/template/images/icons/wi-*.svg`, `modules/**/template/images/icons/std-icon.svg`), read [`.agents/skills/studio-icons/SKILL.md`](.agents/skills/studio-icons/SKILL.md).

## Tests

Run UNA PHPUnit inside the `php` service from `docker compose`. That container is on the `unanet` network and reaches MariaDB at the host name stored in the installed site (`mysql`). PHPUnit is `plugins/bin/phpunit` after `composer install` (dev dependencies included). The site must already be installed (`inc/header.inc.php` present). Start the stack with `docker compose up -d` first.

From the repository root:

Unit tests:

```bash
docker compose exec -w /opt/una php ./plugins/bin/phpunit -c tests/phpunit.xml --testsuite Units
```

Integration tests:

```bash
docker compose exec -w /opt/una php ./plugins/bin/phpunit -c tests/phpunit.xml --testsuite Integration
```

One test class or method (`--filter` matches the class or method name):

```bash
docker compose exec -w /opt/una php ./plugins/bin/phpunit -c tests/phpunit.xml --filter TestName
```

Integration tests read `tests/.env` when that file exists (`cp tests/.env.example tests/.env`). Otherwise they use the installer defaults. A case skips an account that is not installed. JUnit output is written to `logs/junit.xml`.

## UNA pull requests

These apply to changes in UNA PHP (`inc/`, `modules/`, `studio/`, `template/`, `tests/`, and install or update SQL). They do not apply to a PR that only changes `neo/`.

Before opening the pull request:

- Add unit and/or integration tests for new functionality.
- Run the affected test suites. The run must finish with no failed tests. A skipped case is acceptable only when the suite skips it because the account or module is not installed.
- Review the change for security issues (injection, missing auth or permission checks, unsafe file or path handling, secrets in code or logs, and similar).
- Review the change for performance issues and bottlenecks (queries in loops, unbounded result sets, repeated work per request, and similar).
- When the change includes a database migration, run it on your local site and run `--filter MigrationsDbTest` (see "Database migrations") before opening the pull request.

The pull request description must include the database migration SQL when the change has one. When it has none, say that there is no database migration.

## CI

Read [`docs/ci.md`](docs/ci.md) before changing `.github/workflows/`, `.github/scripts/` or anything a CI job reads (lockfiles, `scripts/railway/`, `tests/phpunit.xml`).

- CI must never hide a failure or check less: no retries, longer timeouts, skipped tests or removed checks to get a green run. Find why a check needs a rerun instead.
- A PR runs only what its diff can reach (the `What changed` job). When you make a test or build read a new place, add it to that job's rules or to the cache key it belongs to.
- Required checks always report: skip steps inside the job, never the whole job with `if:`. Label and comment triggers go in their own workflow, not in `ci.yml`.
- PR previews are opt-in with the `preview` label. Don't add it unless the person asks for a preview. Put `[no deploy]` in the PR title only when nothing the site serves changes (CI, docs, tests) and the PR doesn't need a rebuild. Product fixes and features go without it, so merging them rebuilds production; add it to one only when the person asks.
- Don't put `[skip ci]` in commits or PR titles. It skips the tests too.

## Installer SQL

The installer reads `install/sql/system/*.sql` by three-digit prefix before applying MariaDB-specific SQL and site values. Keep each table's definition and initial rows in the same file. Group by table type, so core settings go in `020-options.sql` and core grids in `250-grids.sql`. Use an unused prefix for a new group. Keep dependent statements in execution order and update the table assignments in `scripts/release/split_system.py` when adding a core table. PHPUnit reads the combined source with `BxTestSystemSql::read()`.

## Database migrations

Install SQL and language files reach only new installs. A PR that changes what an installed site has in its database also adds a migration, which `periodic/migration.php` (`BxDolMigrations`) applies once per database and records in `sys_migrations`. Read [`migrations/README.md`](migrations/README.md) before writing one.

- Needed for changes to `install/sql/*.sql`, `install/sql/system/*.sql`, `modules/system/install/sql/*.sql`, a module's `install.sql`, `enable.sql` or `enable-app.sql`, and language strings (`modules/boonex/english/data/langs/system/en.xml`, a module's `install/langs/*.xml`). Not for `disable.sql` or `uninstall.sql`.
- Common migrations go in `migrations/` (every change of the system module is one: there is no `modules/system/migrations/`), a module's in `modules/<vendor>/<module>/migrations/`. One file per change: `YYYYMMDDNN_<scope>_short_desc.sql`, `.php` when SQL is not enough, `.xml` for language strings (`string_add`, `string_upd`, `string_del`), named `..._<language>.xml`.
- Every file declares `UNA-Migration-Scope: install | enable | app`, the install SQL file its change belongs to (`install.sql` and language strings, `enable.sql`, `enable-app.sql`), and its name starts with that word after the date. An `enable` migration is skipped while the module is disabled, an `app` one also while its `sync_app` is off, so neither changes tables. See "Scope" in `migrations/README.md`.
- Language strings include their translations in language modules (`modules/boonex/russian/data/langs/<module>/ru.xml`) and the email templates, which are language strings too (`_<module>_et_*_subject` / `_body`). A translation's migration goes in that language module's `migrations/`, with `category="..."` on `<resources>` set to the module's `language_category` (its `install/config.php`).
- Every file declares `UNA-Migration-Min-System-Version: X.Y.Z` in a comment: the version in `inc/version.inc.php` (`BX_DOL_VERSION`), not the one neighbouring migrations declare. A PHP migration starts with `<?php defined('BX_DOL') or die('hack attempt');`.
- A migration never depends on the system code. Never call a method of a `BxDol*`, `BxBase*`, `BxTempl*` or module class in it, and above all never one added in the same release: the update runs in the process that started it, which has the previous release's classes loaded, so a new method is undefined there (`Call to undefined method BxDolPage::getSectionSeed()` stopped the 15.0.0-RC4 to RC5 update). Old methods can be renamed or removed later, and a migration is run for good on every older site. Use plain SQL, `BxDolDb::getInstance()` (`query`, `getOne`, `getRow`, `getAll`, `getAllWithKey`, `prepare`, `implode_escape`) and `BxDolMigrationsHelper`, and copy the few lines of logic you need into the file. Prefer a `.sql` migration over a `.php` one. See "Independent of the system code" in `migrations/README.md`.
- It must be safe to run on a database that already has the change: `IF NOT EXISTS`, `INSERT IGNORE` only on a unique key, otherwise `INSERT ... WHERE NOT EXISTS`, `UPDATE ... WHERE` the old value. Never delete a row and insert it again. Statements run with an empty `sql_mode`, like install SQL.
- Migrations run on every update channel (`sys_upgrade_channel`). On `dev`, `periodic/migration.php` also sets module versions from the files after a run with no failure, so set it locally with `docker compose exec -w /opt/una php php periodic/migration.php --channel=dev`. A migration whose Min-System-Version is above the site's version (`BX_DOL_VERSION` on `dev`) waits, with the later files of its folder.
- Check the files with `docker compose exec -w /opt/una php php periodic/migration.php --check`, apply them to your local site with `docker compose exec -w /opt/una php php periodic/migration.php` (`--status` shows what would run), then run `--filter MigrationsDbTest`, which runs every migration twice more, ignoring the ledger.
- Never write a file named `..._baseline_...` or edit one: `scripts/release/fold.sh` folds a release's migrations into baselines before the release branch is cut, and baselines stay for good. See "Folding" in `migrations/README.md`.
- A `CREATE TABLE` or column in a migration has no `ENGINE`, `CHARSET` or `COLLATE`, like install SQL; `ENGINE=InnoDB` needs a `UNA-Migration-InnoDB: <tables and why>` line. See "Table options" in `migrations/README.md`.
- A migration on master is never edited: a further change goes in a new file. A changed or removed file of a migration that ran stops every later run until `--accept`, and CI fails a PR that edits one. The one exception is a change that does nothing on a database that ran the file (a cleanup of a baseline): its old checksum goes in `BxDolMigrations::REPLACED_CHECKSUMS`, and sites take the file without `--accept`. One that failed is recorded as `failed` with its error and never counts as done: fix that file in place.
- On the same `YYYYMMDDNN`, a module's migrations run after those of the modules it depends on (`dependencies` in its `install/config.php`).
- The `Database migrations` check fails a PR that changes install SQL or language files without adding a new migration, unless the description says "No database migration." with the reason.
- Until 15.0.0 is released, update packs are still needed for released versions; migrations run on sites that follow master, such as api.unacms.app.

## Deprecating a module

A module is retired in three steps, never by deleting it from a release.

1. **Mark it.** In its `install/config.php` add `'deprecated' => true`, or `'deprecated' => array('replaced_by' => 'bx_polls')` (`'system'` when the core now does what it did). Install and update copy this to `sys_modules.deprecated` and `replaced_by`. Studio then shows a notice on the launcher and on the module's page, the installer and Studio's downloaded list stop offering it, and it cannot be installed on a site that doesn't have it. Sites that have it keep it working.
2. **Final update pack.** Its migration moves the module's data and settings to the core or to the replacement, and turns that feature on. It does not uninstall the module, so no data is lost.
3. **Removal in the next major version.** The module leaves the package; uninstalling it on old sites is up to the admin.

## Published modules

`published.txt` in the repository root lists the modules that are in the Market, one name per line. The release scripts make update packs and set release versions only for them; other modules reach sites with git alone. Add a module there when it is to be published for the first time. See `scripts/release/README.md`.

## Preview modules

Everything that can be installed from this repository is maintained: a site may have it, so it gets fixes, and update packs when it is in `published.txt`. A module that isn't finished is marked, not hidden: `'preview' => true` in its `install/config.php`. Install and update copy it to `sys_modules.preview`; Studio shows a notice on the module's page, and Studio's downloaded list and the install wizard label it "Preview". Drop the key when the module is finished. A module made for one client and never meant for release belongs in that client's repository, not here.

`$aHiddenModules` in `install/classes/BxDolInstallSiteConfig.php` is separate: it only hides a module from the install wizard, with no notice, for modules that new sites shouldn't get but that aren't deprecated.

## Site metrics

`GET /observability/metrics` serves Prometheus text for monitoring (`BxDolMetrics`, `TemplServicesObservability`). It is off until an admin checks "Enable metrics endpoint" in Studio > Settings > Metrics and a token exists; the token goes in an `Authorization: Bearer` header only. The metrics come from `sys_objects_metrics`, the admin picks which are served in `sys_metrics_active`, and the text is cached for `sys_metrics_cache_time` seconds.

- **Adding a metric.** A module inserts a row into `sys_objects_metrics` from its `enable.sql` and deletes it in `disable.sql`. The row names a class extending `BxDolMetric` (`class_name`, and `class_file` relative to the site root, loaded only while the module is enabled). `object` is the Prometheus name: lowercase, prefixed `una_`, `_total` only for a counter, a unit suffix such as `_seconds` or `_timestamp_seconds` where it applies. `title` is a language key; `help` is plain English. A metric is never selected by default on a site, except the five system ones. A new row in `enable.sql` needs an `enable` migration (`migrations/README.md`).
- **Cheap by design.** A collector uses an indexed count or a cheap read, never a full table scan or a join over a large table, and does not run per request: the result is cached. Return `null` as a value when it cannot be computed (it is written as `NaN`) and no samples when there is nothing to report.
- **No personal data.** Samples carry no usernames, emails, IPs or other identifiers, and label values come from a small, bounded set. A label value that grows with the content is a cardinality problem for the monitoring system.
- **The token is a secret.** Never log it, never put it in a URL, an error message, an export or a test fixture committed to git. It is excluded from Studio's settings export (`BxDolStudioOptions::download`); a new place that copies or prints settings must skip `sys_metrics_token` too. Compare it with `hash_equals`.
- **Cron health.** `sys_cron_success_time` is set only by a run of `periodic/cron.php` in which every job finished without an exception. A new cron job must throw on failure rather than swallow the error, or the metric reports a healthy cron that is not.

## NEO (`neo/`)

`neo/` is NEO, the Next.js and Expo client for UNA, kept here as a git subtree. Before changing anything under `neo/`, read [`neo/AGENTS.md`](neo/AGENTS.md). Claude Code loads it through `neo/CLAUDE.md` when it opens a file there.

- Run NEO's yarn scripts from `neo/`, not from the UNA root.
- Branch from `master` and open the PR here. Start the title of a NEO-only PR with `Neo:`.
- Never commit to unacms/neo. It is a mirror that `.github/workflows/sync-neo.yml` pushes on every push to `master` that changes `neo/`, and client projects fork it.
- Run `yarn typecheck` and `yarn lint` in `neo/` before you push. On a PR that touches `neo/`, the CI job `NEO lint and typecheck` runs both on the PR and on its base and fails on any new error.
- CI deploys both halves to the `una-ci` Railway project: service `una` (UNA) and service `neo` (the NEO web client, built from `neo/` with `scripts/railway/neo/`). A PR with the `preview` label gets `neo-pr-<n>.up.railway.app` (NEO) and `una-pr-<n>.up.railway.app` (UNA), Railway's own domains, so previews need no certificates of their own; master deploys the half that changed to production (`api.unacms.app`). See [`docs/ci.md`](docs/ci.md), `.github/workflows/ci.yml` and `scripts/railway/`.
- A UNA service that NEO calls must return JSON for guests too; see [`neo/.agents/skills/una-api/SKILL.md`](neo/.agents/skills/una-api/SKILL.md).

