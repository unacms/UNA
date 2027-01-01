# Rehearse the RC5 changes

Run `scripts/release/check/rc5.sh` from an integrated checkout with the pack tests, layout, feed and RC5 fixes present. The command exercises the source checkout. Repeat the package upgrade and device checks separately before signing off.

Merge [#6918](https://github.com/unacms/UNA/pull/6918) for the layout test and [#6928](https://github.com/unacms/UNA/pull/6928) into [#6919](https://github.com/unacms/UNA/pull/6919) for the feed tests. Merge #6919, [#6921](https://github.com/unacms/UNA/pull/6921) for the pack tests, [#6922](https://github.com/unacms/UNA/pull/6922) for the archive fixture and [#6923](https://github.com/unacms/UNA/pull/6923) for the timer cases before merging this runner. Confirm the required classes and files on the integrated commit.

Use a disposable installed site. These tests change data, replay migrations and exercise account and mail flows. Keep external mail and push delivery disconnected. Use a local mail sink such as Mailpit.

1. Follow the [test setup](../../../tests/README.md). Start Docker Compose with the checkout mounted at `/opt/una`, install Composer dev dependencies and seed the installer test accounts using `tests/seed.php`. Use Node 24 and Python 3 on the host.
2. Install the modules in [modules.txt](modules.txt) plus Messenger, AI Proxy, Invites, Drupal Connect, Okta Connect, Azure B2C, Azure Connect, CAS, Cidaas and UNA Connect. Leave external providers unconfigured. Use a separate installation for real provider tests.
3. Keep the tracked `install/` directory for the SQL fixtures. The commands below set `UNA_SKIP_INSTALL_FOLDER_CHECK=1` only for the disposable test processes and their children so they can boot the installed site. Keep the production installer guard enabled. Check the site's migrations and apply pending ones before running the tests.

```sh
docker compose exec -T -e UNA_SKIP_INSTALL_FOLDER_CHECK=1 -w /opt/una php php periodic/migration.php --check
docker compose exec -T -e UNA_SKIP_INSTALL_FOLDER_CHECK=1 -w /opt/una php php periodic/migration.php
scripts/release/check/rc5.sh
```

The four PHP groups run in separate processes. Skips, empty groups, missing required classes and failed tests stop the command. Save `logs/rc5-{migrations,accounts,media,features}.xml`, the Python and Node output, and the checkout SHA. A test matching two filters counts once in the distinct total.

## Package checks that need a populated site

| Journey | Evidence to record |
|---|---|
| Accounts | Register by invitation and directly, confirm twice, reset password, sign in through a configured provider, complete the app handoff and sign out. Confirm the intended account and profile on each device. |
| Media | Open an actual RC4 editor image after upgrading. Check a new signed upload, a private file as a guest and a page with an old cached image URL. Record expected access and HTTP status without storing private URLs. |
| Messenger | Open an existing conversation and replies, reconnect two clients after a network interruption and end a call. Compare a private Jitsi site and a configured LiveKit site. |
| Tasks and digests | Reconcile concurrent timer stops against points and budget. Interrupt a test delivery, enqueue another event and confirm both are accounted for after retry. |
| Web and apps | Compare home feeds with a customised menu. Check empty columns, keyboard focus, narrow screens and reduced motion. Exercise CSS and a saved Liquid Glass preset on the web and check native controls. |

## Compare migration scopes on the published packages

Use two isolated sites with cron stopped. Verify the two release ZIPs and the RC4 to RC5 patch against their GitHub release digests. Use the same set of modules on both sites. For the bundled modules, pass `bx_timeline,bx_notifications` to `site.sh install` in addition to the installer defaults. If the ZIP omits `scripts/manage.php`, copy that CLI helper from the RC5 tag.

1. Install RC5 as the fresh control. Keep every module enabled and synchronized.
2. Install RC4 on the upgrade site. From its site root, run `php scripts/manage.php -u .. -c disable_modules -o boonex/notifications`. Apply only the RC5 system patch with the update command from [upgrade.sh](upgrade.sh). Pause before module updates. RC4 lacks the `sync_app` column.
3. Check that the system reports `15.0.0-RC5` and neither test module has ledger rows yet. On this disposable upgrade site only, run `UPDATE sys_modules SET sync_app=0 WHERE name='bx_timeline' AND enabled=1`. Check that one row changed.
4. Stage the matching RC5 module packs from the release tag as in `upgrade.sh`. Run `php scripts/manage.php -u .. -c update_modules -o bx_artificer,bx_en,bx_notifications,bx_persons,bx_timeline`. Check every pack reports success.
5. Export snapshots from the installed site roots. With the Compose helper, set `fresh` and `upgraded` to the two site names, then run the following from the checkout. Keep snapshots outside the web root.

```sh
set -eu
check=scripts/release/check
out=$(mktemp -d)
for site in "$fresh" "$upgraded"; do
    "$check/site.sh" php "$site" php < "$check/scope-snapshot.php" > "$out/$site.json"
    "$check/site.sh" php "$site" php periodic/migration.php
    "$check/site.sh" php "$site" php < "$check/scope-snapshot.php" > "$out/$site-repeat.json"
    cmp "$out/$site.json" "$out/$site-repeat.json"
done
python3 "$check/compare_scopes.py" "$out/$fresh.json" "$out/$upgraded.json" \
    --disabled bx_notifications --unsynced bx_timeline
```

The stock five-module run matched 69 current migration IDs and checksums. RC5 baselined all 69 on the fresh site. The upgrade applied 48 install, 10 enable and 5 app migrations. Notifications skipped two enable migrations and one app migration. Timeline skipped three app migrations. Repeating the run left the snapshots unchanged.

This checks recorded decisions for files present in the installed packages. Run the database comparison separately to check resulting data and schema. Keep the full module and Railway rehearsals separate from this bundled-module result.
