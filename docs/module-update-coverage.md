# Module update coverage for UNA 15

[Tracking issue #6646](https://github.com/unacms/UNA/issues/6646) includes modules that originally lacked update packs. RC5 already contains their first packs. An operator with one of these modules installed needs a path from the shipped version even when the module is absent from the current Market list.

## Rehearsal on 28 December 2026

The source was the RC5 tag at `6fecaea8ba`. The target combined `04627707bf` with the draft revisions below in a temporary Git tree. RC6 was the test version. The trial used the proposed Market list locally. No release, tag or live listing changed.

| Check | Result |
| --- | --- |
| Integrate the 18 draft branches | Clean after reconciling the installer, sign-in tests and private subscription table |
| Original list and generator | 0 of 17 included. Listing all 17 for diagnosis produced 13 packs and four stale target versions |
| Market list in this draft | 13 maintained modules added, including GitHub with its Preview status intact |
| Final updates outside the Market | Azure B2C, Anonymous Follow, New Comments and Editor.js |
| Normal generator with coverage required | 17 generated, 0 skipped |
| Overlay each source folder and deletion list on RC5 | 568 files matched the target after applying release version and compatibility values |
| Compare fresh release files to update files | All 17 install configurations matched byte for byte. Each pack included its version migration |
| PHP syntax | 129 files in the packs and 17 version migrations in the module trees passed in PHP 8.3 |
| Combined database upgrade and fresh install | Pending. File comparison does not establish database parity |

## Delivery policy

The 13 maintained modules use `published.txt`. Cidaas, GitHub, Reputation and Workspaces shipped 15.0.1 in RC5. Their next development version is 15.0.2.DEV. Confirm all candidate changes before including this list in release preparation.

The four retirements depend on the deprecation markers and transition changes in #7523, #7515, #7511 and #7512. Include this release tooling with those drafts. The normal generator compares each unlisted module’s install configuration with the previous tag. A new deprecation needs a final update starting at the previous shipped pack. Later releases skip an already retired module outside the Market. The final version stays in place on return to development.

Deliver final updates to existing installations through the update service without offering new installs. Verify the upgrade and retained data before registering any update. A generated pack alone does not establish that an update server will deliver it.

## Scope and revisions

The [deprecation mechanism](https://github.com/unacms/UNA/pull/6647) and [Preview badges](https://github.com/unacms/UNA/pull/6655) are already on master. The [AI Proxy distribution draft](https://github.com/unacms/UNA/pull/7454) at `91279257c2` excludes the server from public distribution and has no module pack in this trial.

| Module | Drafts and revisions | From RC5 | Trial target | Source files |
| --- | --- | --- | --- | ---: |
| anon_follow | [#7515](https://github.com/unacms/UNA/pull/7515) `11e188c500` | 9.0.1 | 9.0.2 | 24 |
| azure_b2c_con | [#7523](https://github.com/unacms/UNA/pull/7523) `acb6c98c9d` | 13.0.1 | 15.0.0 | 19 |
| azure_connect | [#7523](https://github.com/unacms/UNA/pull/7523) `acb6c98c9d` | 13.0.1 | 15.0.0 | 21 |
| cidaas_connect | [#7437](https://github.com/unacms/UNA/pull/7437) `a392f12f41` | 15.0.1 | 15.0.2 | 17 |
| drupal_connect | [#7430](https://github.com/unacms/UNA/pull/7430) `a3f6c2dedc` | 9.0.1 | 15.0.0 | 22 |
| editor | [#7512](https://github.com/unacms/UNA/pull/7512) `204e23a7b6` | 14.0.1 | 14.0.2 | 36 |
| feedback | [#7513](https://github.com/unacms/UNA/pull/7513) `0c9d9c7cf0` | 11.0.1 | 15.0.0 | 29 |
| github | [#7450](https://github.com/unacms/UNA/pull/7450) `bcc055a0eb` | 15.0.1 | 15.0.2 | 29 |
| jobs | [#7436](https://github.com/unacms/UNA/pull/7436) `f769bf893d` | 14.0.1 | 15.0.0 | 68 |
| mapshow | [#7514](https://github.com/unacms/UNA/pull/7514) `410b65aabf` | 1.0.1 | 15.0.0 | 22 |
| new_comments | [#7511](https://github.com/unacms/UNA/pull/7511) `57adcb9897` | 9.0.1 | 9.0.2 | 19 |
| okta_connect | [#7431](https://github.com/unacms/UNA/pull/7431) `57bf96e391` | 13.0.1 | 15.0.0 | 20 |
| reminders | [#7432](https://github.com/unacms/UNA/pull/7432) `b5e4e19612` | 11.0.1 | 15.0.0 | 19 |
| reputation | [#7461](https://github.com/unacms/UNA/pull/7461) `417c9621a2` | 15.0.1 | 15.0.2 | 59 |
| reviews | [#7439](https://github.com/unacms/UNA/pull/7439) `49a73b2dcd`, [#7519](https://github.com/unacms/UNA/pull/7519) `aafa37cad6` | 14.0.1 | 15.0.0 | 61 |
| stories | [#7498](https://github.com/unacms/UNA/pull/7498) `9f3bb7c051` | 14.0.1 | 15.0.0 | 53 |
| workspaces | [#7438](https://github.com/unacms/UNA/pull/7438) `1583ee3f84` | 15.0.1 | 15.0.2 | 50 |

## Repeat the rehearsal

Check out the exact candidate locally. Run from the repository root and supply the previous release tag, target revision, proposed system version and release date. The example assumes that the candidate is checked out at HEAD. Choose a new temporary folder for each run.

```sh
trial="$(mktemp -d)"
python3 scripts/release/packs.py modules \
  --require-coverage --published published.txt --out "$trial/packs" \
  --since 15.0.0-RC5 --to-ref HEAD --system-version 15.0.0-RC6 \
  --min-system-version 15.0.0-RC5 --date 20261229 \
  --module workspaces --module reputation --module cidaas_connect \
  --module azure_connect --module azure_b2c_con --module okta_connect \
  --module drupal_connect --module reviews --module stories \
  --module reminders --module mapshow --module new_comments \
  --module anon_follow --module feedback --module editor \
  --module jobs --module github
```

Expect 13 Market updates and four lines reporting a final update. Check the listed module names as well as the total. A missing dependency draft can leave a retirement unmarked, in which case the generator will skip that module. Release preparation and delivery are separate operations.

Discard the output if generation fails. For each future trial record the actual source and target revisions, pack count, changed file comparison, install and upgrade checks and any exceptions. Before distributing a pack, test it on a copy of the prior site with that module installed. Compare enabled and disabled states, operator settings, retained data and migration status against a fresh candidate. Rehearse account transitions with test identities and verify that retired modules continue to work until their replacement is confirmed.
