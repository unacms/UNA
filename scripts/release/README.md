# Release scripts

These scripts build a UNA release: version, module update packs, the system update pack, the package and the patch. Update packs carry no SQL of their own. They run the migrations they bring (`migrations/README.md`).

| Script | What it does |
| --- | --- |
| `release.sh prepare <version> --from <previous>` | On a release branch: sets the version, writes module packs and the system pack, builds the package |
| `release.sh package <version> --from <previous>` | Builds the patch zip from the package that `prepare` built |
| `release.sh promote <version> --from <beta> [--branch release/<version>]` | Makes a tested beta the stable release |
| `release.sh back-to-dev <commit> [--published <file>]` | Versions of the updated modules and the update channel back to DEV, after a release |
| `fold.sh <version> --from <previous> [--write]` | Folds the release's migrations into baselines, on master |
| `build.sh <ref> <name>` | Builds a package from a git ref in a container (`Dockerfile`) |
| `check/` | Installs a fresh site and upgrades an old one, then compares them |


## A release, step by step

1. **Fold, on master.** `scripts/release/fold.sh 15.0.0-RC5 --from 15.0.0-RC4`, review what it reports (above all `tmp/fold/check-migrations.txt`, where the baselines differ from what the migrations gave an updated site: see "The baselines against the migrations" in `migrations/README.md`), then the same with `--write`. Open the result as its own pull request and merge it. From here on, master has one baseline per folder and scope for this release, plus whatever migrations are merged later.
2. **Cut the release branch** from master: `git switch -c release/15.0.0-RC5 origin/master`. One branch per version.
3. **Prepare:** `scripts/release/release.sh prepare 15.0.0-RC5 --from 15.0.0-RC4`. It refuses to run while migrations older than `BxDolMigrations::SCOPE_REQUIRED_AFTER` are left, that is, while step 1 was not made. It commits on the branch, and pushes, tags and publishes nothing. First packs are included by default. Check `modules.txt` for new modules to distribute separately. Only modules listed in `published.txt` get packs and release versions; `modules.txt` names the others that changed. Missing delivery for a changed published module stops preparation. Document any explicit `--no-pack-for <folder>` exception in the release report.
4. **Check:** with `scripts/release/check/`, upgrade a site of the previous release with the new packs, install a fresh site of the new release, and compare them. Fix what differs on master, then cut the branch again or merge master into it.
5. **Package:** `scripts/release/release.sh package 15.0.0-RC5 --from 15.0.0-RC4` writes the patch next to the package.
6. **Publish:** push the branch, tag the release on it, attach the package and the patch to the GitHub release, and add the release on the update server. Publish the packages and packs of the modules listed in `published.txt` to the Market.

A beta becomes stable with `release.sh promote 15.0.0 --from 15.0.0-RC5`. It cuts `release/15.0.0` (one branch per version, like `prepare`) from the beta's tag, refuses when the code differs, and sets only the version, the update channel and the migration that sets the system version. It then builds a new package with that version and the system update pack from the beta to it. Then come step 4 (a site of the beta upgraded) and steps 5 and 6. The stable record on the update server is made by hand.

## After a major release

The maintenance branch `v.<major>` (`v.15`) is not part of `prepare` or `promote`. It is made once, after the stable release is tagged, when master starts the next major version (16): `git branch v.15 15.0.0`, then push it. Fixes for 15.x go to `v.15`, and their releases (`release/15.0.1`) are cut from it, not from master.

## Back to master

A release branch is never merged into master. Master already has the fold (step 1). What the branch adds is only for the release:

- the release version in `inc/version.inc.php` and the modules' `install/config.php`, and there also the exact system version in `compatible_with` of the modules that have a pack of this release;
- the update channel of the package (`beta` or `stable`);
- the packs in `modules/*/*/updates/` and `upgrade/files/`;
- the migrations that set versions (`..._install_..._version.php`, `..._system_finish.php`).

Master needs the packs, so that the next release finds where each module's last pack was cut, and `BX_DOL_VERSION` equal to the release. Make a branch from master, merge the release tag into it, and run `release.sh back-to-dev <the commit before the release commit>`. In one commit, that command gives the published modules the next `.DEV` version, puts `compatible_with` of every module back to what it was before the release, and the update channel back to `dev`. A module that was not published, or has no pack of this release, gets the version it had before the release, unless its version was changed on master after the release branch was cut: that one stays. The command stops when the given commit is not the one right before the release commit, or the release is not merged. The published modules are listed in `published.txt` in the repository root, one name per line: add a module there, on master, before the release that first publishes it to the Market. If the module already has update packs, raise its version in `install/config.php` above the last one. The command stops when the list is missing, names a module that is not in the repository, or has a line that is neither a module name nor a `#` comment on its own line. Then open that branch as a pull request to master.

## Updating a site from the command line

`scripts/manage.php -u <path> -c update -o patch=<folder>` applies an unpacked patch from that folder, without the update server. Packages do not carry `scripts/`, so this works only on a site that has the script: a checkout of the repository, or a site that the check harness copied `manage.php` into (`check/upgrade.sh` does that).

## Rehearsing several releases

For a release, keep using the previous release as the starting version. To inspect a longer path locally, run `php scripts/release/patch-path.php 15.0.0.RC1 15.0.0.RC5` from the repository root. The output lists the folders that Phing includes in the patch. A direct upgrade takes precedence over a sequence through pre-releases. A gap, missing check script or missing version file stops the build.

For a multi-step rehearsal, check the archive with `unzip -t` and inspect each step under `files/`. Use a separate installation and a fresh PHP process for each step. Verify the installed system version and required module updates before proceeding. The current Studio updater expects a direct patch folder matching the advertised versions. Keep combined archives out of the update feed.

## Tools

The image in `Dockerfile` pins PHP, Composer and Node by digest and checks Phing's published checksum, so a package built again from the same commit gets the same tools. The comment above each `FROM` says which version the digest is, and how to update it.
