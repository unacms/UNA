# CI rulebook

How UNA's CI decides what to run and deploy, and the rules that keep it fast without letting it lie. The workflows are `.github/workflows/ci.yml` (tests and deploys) and `.github/workflows/preview.yml` (PR previews).

## What runs on a PR

The first job, **What changed**, reads the PR's diff and decides the rest. A job with nothing to do is skipped.

| You changed | PHPUnit | NEO lint and typecheck | Preview deploy (with the `preview` label) |
| --- | --- | --- | --- |
| Only files under `neo/` | No | Yes | NEO only |
| Anything outside `neo/` | Yes | No | UNA only |
| Both | Yes | Yes | Both |
| `neo/desktop/una-api/openapi.json` | Yes (`ApiV2SpecFileTest` compares it with the PHP code) | Yes | Both |
| `.github/workflows/ci.yml`, `preview.yml`, `.github/actions/`, `.github/scripts/` | Yes | Yes | Both |

The `Database migrations` and `Desktop app` workflows have their own rules and are unchanged.

### Database migrations

`.github/workflows/migrations.yml` runs on every PR, and again when its description is edited:

- **Install SQL changes have a migration**: a PR that changes install SQL or language files adds a migration, or its description says "No database migration." with the reason.
- **Migration files are valid** (`php periodic/migration.php --check`, no database): names, Min-System-Version, `UNA-Migration-Scope` on every file after `BxDolMigrations::SCOPE_REQUIRED_AFTER` and its name matching it, no table changes in an `enable` or `app` file, no `ENGINE`, `CHARSET` or `COLLATE` (`BxDolMigrations::findTableOptions()`), valid XML, and the baseline rules: a baseline covers only earlier files of its folder that are gone, never another baseline, and never a file that a baseline of another release covers.
- **Migrations already on master are not changed**: no edited file, unless the checksum it has on the base is listed in `BxDolMigrations::REPLACED_CHECKSUMS` (a change that does nothing on a database that ran it); a deleted one only when a baseline covers it.

## What runs on master

Every push to master runs the whole PHPUnit suite, on PHP 8.3 and 8.5, whatever it changed. It then deploys to production only the half that changed: UNA to api.unacms.app when something outside `neo/` changed, the NEO web client when `neo/` or `scripts/railway/neo*` changed.

Production serves two public guest sites. The NEO service sets `NEO_INDEX_HOST=unacms.app`, which keeps the Railway alias out of search. The UNA production service serves only `api.unacms.app` and sets `UNA_NOINDEX=0`. This setting applies to the entire UNA service. Check its domains before adding another alias. Studio's per-page robots settings still apply on both sites. Sign in, sign up and password reset remain excluded.

Leave both overrides unset on previews. The default UNA image sends `X-Robots-Tag: noindex` from `scripts/railway/entrypoint.sh`. NEO builds with `NEO_NOINDEX=1` in `scripts/railway/neo/Dockerfile`, sends the header and page metadata, and omits the sitemap from robots.txt.

## The production database

Every start of UNA on Railway (`scripts/railway/entrypoint.sh`) brings an existing database up to the code it runs: the migrations, then every module of the image that the database doesn't have yet (`scripts/railway/modules.php`, which leaves out deprecated and hidden modules and those in the service variable `UNA_SKIP_MODULES`, by default `bx_elasticsearch,bx_opencv`; `-` skips none), then missing language strings. Content and accounts stay.

For a full reinstall, add the **`reset-db`** label to a PR before merging it, or press **Run workflow** on `master` with **reset database** ticked. The production deploy then sets `UNA_DB_RESET` on the `una` service to the run's id. On the next start, a value the database has not been reset for (the last one is kept in the database, in the hidden option `sys_railway_db_reset`) makes it drop every table, empty `storage/`, and install UNA with every module and, with `UNA_DEMO_SEED=1`, the demo content. All accounts, content and settings are lost; the site is down for about 10 minutes. Later starts with the same value leave the database alone. A failed install records nothing, so the next start tries the reset again.

## Previews

- A PR gets a Railway preview only when it has the **`preview`** label. Adding the label starts a full CI run that tests the PR and deploys both UNA and NEO into the environment `pr-<number>`. The PR comment lists the URLs. A fresh UNA install takes about 10 minutes.
- After that, each push redeploys only the half it changed.
- Removing the label, or closing the PR, deletes the environment. A CI run in progress is cancelled with it; when that happens, the checks run again for the same commit without a deploy.
- `[no deploy]` in the title also keeps the label from deploying.
- Forks and Dependabot PRs never get previews, because they have no access to secrets.

## Claude review

`.github/workflows/claude-review.yml` reviews a PR with Claude only when asked, because each review is paid for with the repository's API key (from about $0.20 for a small PR to over $1 for a large one).

- Add the **`claude-review`** label to the PR. The review starts once all the PR's other checks have passed; if one fails, there is no review. SonarCloud is not one of those checks: a failed, pending, or canceled SonarCloud analysis does not skip or delay the review.
- Claude posts inline comments marked P1 (must fix), P2 (should fix) or P3 (minor), and one summary comment with its confidence that the PR is safe to merge.
- The label comes off when the run ends. To review a newer commit, add it again.
- It is advisory: not a required check, it never approves or blocks a merge. Drafts, forks and Dependabot PRs are not reviewed.
- The job runs the Claude Code CLI itself, not `anthropics/claude-code-action`: the API refuses the action's requests with "Credit balance is too low" on this organization's key. Claude's settings, hooks, MCP servers and `CLAUDE.md` / `AGENTS.md` come from master, never from the PR.

## Greptile review

Add the **`greptile-review`** label to the PR, once its checks have passed: unlike the Claude review, it does not wait for them. Greptile does not review a PR without the label (`.greptile/config.json`). To review a newer commit, comment `@greptileai`.

## Skipping deploys

- Put **`[no deploy]`** in the PR title or in the commit message (any letter case). Tests still run; no preview or production deploy happens. A squash merge carries the PR title into the commit on master, so one marker covers both.
- It is for changes that don't need the site rebuilt: CI, docs, tests. Leave it off product fixes and features. A push to master deploys only the half its own commit changed, so a NEO change merged with the marker stays off production until another NEO merge or a manual run.
- Don't use `[skip ci]`. It skips the tests too.
- To deploy master by hand, open UNA CI under Actions, press **Run workflow** on `master`, and leave the PR field empty. Both halves deploy.

## How the tests run

- PHPUnit runs in four legs: two per PHP version, each with its own database. The leg named **Unit tests (PHP x)** runs Units and half of Integration. **Integration tests (PHP x)** runs the other half. Those four names are the required checks in the master ruleset.
- `.github/scripts/phpunit-shard.php` splits Integration by the seconds each file took on the last master run, so the halves finish together. A new file counts as the median until master has timed it.
- The **Tests** job fails when any leg failed, or when the legs together did not run every Integration file exactly once.
- Dependencies and built assets (`plugins/`, `plugins_public/`, the messenger build) are cached. The key covers everything `composer install` and `yarn install` read: the lockfiles, `patches/`, `scripts/`, `src/`, the build configs, and every template and script Tailwind scans for class names (see `tailwind.config.js`). The cache also refreshes every month. A run whose key changed installs them once, in **Install dependencies**. When the yarn build starts reading a new place, add it to `inputs` in **What changed**.
- **UI tests** (the Playwright suite in `tests/ui`) runs after the PHPUnit legs: it starts when **Tests** (Units and Integration) passed, and nothing else waits for it or for the other jobs. It installs UNA in the runner, creates the accounts the specs log in as (`tests/ui/seed.php`), serves the site with PHP's built-in server (`tests/ui/router.php`, the rewrites of `scripts/docker-compose/nginx.conf`) and runs the specs in Chromium. It tests the commit, not a deployed environment. It runs whenever PHPUnit does; its results are kept for 7 days as `ui-tests-results`. It is not a required check yet.
- NEO lint caches `node_modules` (keyed on the `package.json` files and `neo/patches/`) and the base branch's results (keyed on the base commit), so a PR lints only itself.
- JUnit reports from every leg are kept for 7 days as artifacts named `junit-php<version>-shard<n>`.

## Rules

1. **Never hide a failure.** No retries, longer timeouts or skipped tests to get a green run. A check that passes only on a rerun has a bug: find it. The one retry left is NEO's `yarn install` against the npm registry's occasional 502, which no code change can fix.
2. **Never check less.** Required checks and lint rules only stay or grow. Path rules narrow what a PR runs, never what master runs.
3. **Everything that can reach a file is listed.** A job whose inputs change must rerun. When a test or build starts reading a new place, such as a new directory the yarn build reads, add it to the rules in **What changed** or to the cache key.
4. **No new required check without a job that always reports.** A required check whose job is skipped by `if:` never reports, so the PR waits forever. Skip the steps inside the job instead, as the test legs do.
5. **A skipped run must not look like a pass.** Don't add label or comment triggers to `ci.yml`; a run for some other label would report the required checks as skipped. Put them in their own workflow, as `preview.yml` does.
6. **Measure before and after.** A CI change says in its PR what it saved, in numbers from real runs.
7. **Keep previews rare.** Add the `preview` label only when someone will open the preview, and remove it when they're done.
