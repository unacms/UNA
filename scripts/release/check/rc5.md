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

## Review registrations on an upgraded copy

A successful migration run can leave registrations missing from RC4. Compare by module name and event, including modules missing on **both** sites. Check the same current module set in both installation orders. See the [RC5 comparison review](rc5-comparison.md).

Run the following command with CLI PHP from the root of the installed test copy, after the system and module updates finish. For a package without the check scripts, copy both `registrations.php` and `registrations.lib.php` into `scripts/release/check/` on the copy.

```sh
php scripts/release/check/registrations.php
```

The default scan lists missing registrations for active providers in the site's payment module, Timeline context feeds and Reputation. It leaves existing menu entries, disabled modules and existing point values alone. Partial Reputation sets require individual review. An absent feed may have been removed deliberately. Confirm the desired feeds, payment providers and point rules with the operator.

Work on a backup in a maintenance window with no other installers running. Supply only approved keys from that site's scan. For example, if these two keys appeared and both are wanted, run

```sh
php scripts/release/check/registrations.php --apply payment:bx_groups feed:bx_groups
php scripts/release/check/registrations.php
```

The command checks the full selection before calling each module's existing registration service. It verifies the selected keys afterward. Writes across services are not atomic. If interrupted, scan again before selecting remaining keys. Check the resulting payment list, feed visibility and Reputation rules in Studio. This command neither replays past transactions nor recalculates past points.
