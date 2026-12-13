# Rehearse the RC5 changes

Run `scripts/release/check/rc5.sh` from an integrated checkout with the pack tests, layout, feed and RC5 fixes present. The command exercises the source checkout. Repeat the package upgrade and device checks separately before signing off.

Use a disposable installed site. These tests change data, replay migrations and exercise account and mail flows. Keep external mail and push delivery disconnected. Use a local mail sink such as Mailpit.

1. Follow the [test setup](../../../tests/README.md). Start Docker Compose with the checkout mounted at `/opt/una`, install Composer dev dependencies and seed the installer test accounts using `tests/seed.php`. Use Node 24 and Python 3 on the host.
2. Install the modules in [modules.txt](modules.txt) plus Messenger, AI Proxy, Invites, Drupal Connect, Okta Connect, Azure B2C, Azure Connect, CAS, Cidaas and UNA Connect. Leave external providers unconfigured. Use a separate installation for real provider tests.
3. Check the site's migrations and apply pending ones before running the tests.

```sh
docker compose exec -T -w /opt/una php php periodic/migration.php --check
docker compose exec -T -w /opt/una php php periodic/migration.php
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
