# UNA 15 RC5 readiness

**Hold publication pending release sign-off.** The first 33 reviewed PRs landed in 32 master commits through [2781ea4f22](https://github.com/unacms/UNA/commit/2781ea4f2205019320fa25a9b32522ee14dae7fe). [#6952](https://github.com/unacms/UNA/pull/6952) adds the optional server examples. [#6953](https://github.com/unacms/UNA/pull/6953) fixes the Messenger fold key. The resulting [9351bbfba2](https://github.com/unacms/UNA/commit/9351bbfba2e1109847871d65dc257ed4ec4f40a0) was the input to [#6954](https://github.com/unacms/UNA/pull/6954). The fold merged at [de7c73737e](https://github.com/unacms/UNA/commit/de7c73737eca7a29205b3b9d7fabc11b9144594c). Use the old [trial branch](https://github.com/unacms/UNA/pull/6627) only for comparison.

## PHP 8.6 upgrade note for existing sites

The installer generates `inc/header.inc.php` once. Updating UNA preserves that file. Before switching PHP versions, back it up outside the web root and check it for the standalone line `mb_regex_encoding('UTF-8');`. Remove that line if present and keep `mb_internal_encoding('UTF-8');`. Check the edited file with `php -l inc/header.inc.php` and load a page to confirm the warning is gone. Keep the rest of the site configuration intact.

The updated installer omits that call. Check custom extensions separately against the [PHP mbregex deprecation proposal](https://wiki.php.net/rfc/eol-oniguruma).

## Guest review on 22 December

The [UNA and NEO guest scorecard](reviews/guest-scorecard.md) covers 1,616 URL pairs and 2,088 Lighthouse cases. The review is closed for release preparation. Search, Tasks, Explore and performance remain open. Verify fresh installation and upgrade from RC4 on the same final folded candidate before publication.

## Pre-release task retest on 15 December

Reviewed the 12 open reports on the [RC5 testing board](https://unacms.com/tasks-home?context_pid=79499&list=63). This is a local test of the combined PRs. The older release archives predate these fixes.

| Report | Result |
| --- | --- |
| 03, 04, 06 | [Icon aliases](https://github.com/unacms/UNA/pull/6998) cover both font sets. [Gallery sizing](https://github.com/unacms/UNA/pull/6997) covers mixed photos and video. [Entry reactions](https://github.com/unacms/UNA/pull/7002) use one counter. |
| 08, 38 | [Installer recovery and Starter](https://github.com/unacms/UNA/pull/7000) passed a failed database login followed by correction and installation. A new operator without a profile saw Get started and Create your profile on desktop and at 375 px. The missing onboarding screen still needs a reproducible setup. |
| 12, 14, 15, 22 | The feed author was visible at 375 px. Recheck the reported missing author with the failing content. Earlier changes address [suggestion overflow](https://github.com/unacms/UNA/pull/6902), [empty discussion columns](https://github.com/unacms/UNA/pull/6918) and the [home feed selector](https://github.com/unacms/UNA/pull/6919). |
| 32 | [Same-account profile filtering](https://github.com/unacms/UNA/pull/6999) covers recommendations, connection notifications and fallback email. |
| 39 | Compared one organiser account on the same event in UNA and NEO. Verified [start and end times](https://github.com/unacms/UNA/pull/7001), [description, post composer and feed](https://github.com/unacms/UNA/pull/7003), [Going and Following controls](https://github.com/unacms/UNA/pull/7007) and the [UNA calendar palette](https://github.com/unacms/UNA/pull/7005). The NEO calendar grid and additional event tabs remain open questions. |
| 40 | [Preview messages](https://github.com/unacms/UNA/pull/7004) restored the empty Discussions state on desktop, tablet and phone. The [suggestion row](https://github.com/unacms/UNA/pull/7006) displayed the name that previously had zero width at 1024 px. Network showed one named suggestion. We could not reproduce the empty Network page with an eligible suggestion or the missing Posts link. Feed title and density parity remain open. |

The combined checkout passed 204 focused PHP tests with 1,361 assertions, 190 release and migration tests with 5,116 assertions, and 45 NEO tests. The focused PHP process used a 512 MB limit and peaked at 239 MB. The existing NEO comparison found no additional lint or type errors.

## Package retest on 15 December

**Rehearsal only.** The first build of [a0062a08f0](https://github.com/unacms/UNA/commit/a0062a08f09d41921a72a9406a2bc9cae88f656d) returned the same Timeline feed twice on a new person profile. The RC4 upgrade returned it once. Rebuilt with [#7013](https://github.com/unacms/UNA/pull/7013) at `13e2656b81`. The web feed stays in the centre and the app gets one feed at the top. Applying the repair twice changed one row and then zero. A custom API configuration stayed intact.

| Local candidate | Evidence |
| --- | --- |
| Full archive from `d167ca2128` | 24,113 files, SHA-256 `5b3a1b6998e7629bf1de0499740e42bd38a2f34be17028843385db1ea4d6a5e5` |
| RC4 to RC5 patch from `e93be96ff8` | 4,923 files, SHA-256 `b49351f7fd1bce95944413f726dc32e6d3132f0dd1f8cef18a4a2bc69cf10b87` |
| 95 module packs | Events 15.0.6 and Timeline 15.0.9 carried byte-identical copies of the three new app migrations in their packs and the full archive. Distribute Media and Podcasts separately. |

All four final sites passed installed-version checks. None had failed or pending migrations.

| Path | Result |
| --- | --- |
| Fresh, Timeline before Events | Verified 63 components, then 93 after installing additional modules. 429 baseline records. |
| Fresh, Events before Timeline | Seven components, 50 baseline records. Created a person and event. Both installation orders returned a single person feed. |
| Released RC4 archive | Seven components, 93 migrations applied. |
| Populated RC4 fixture | 94 components, 428 applied. Two Ads scopes and the Polls app scope skipped as intended. Enabled Ads, synced Polls and checked again. The saved menu choice, title, translation, task, event and event times survived. The extended fixture uses modules from the RC4 tag with release version labels. |

Both Events migrations (`2026121500_app_event_profile_blocks` and `2026121501_app_event_rsvp_controls`) ran on the populated upgrade. All nine block and action settings matched both fresh orders. The guest event API returned the same six blocks. A separate RC4 upgrade preserved a disabled description, custom composer settings and modified RSVP pairs. **Check app-only exclusions before upgrading.** A web-active block hidden only in the app with otherwise stock settings is indistinguishable from the old default and can be re-enabled.

The release runner passed 506 distinct PHP cases, 15 NEO tests and three Python tests. Browser checks at 1440, 820 and 390 pixels covered the event, event list, sign-up, sign-in and home across the four sites. All 24 page and width combinations returned HTTP 200 without page errors, broken images or horizontal overflow. These checks cover selected web pages. The full device and provider journeys below remain open.

The three-sample comparison exited 1 with 915 reported differences after the documented eight-registration repair and the disposable-domain refresh on the copy. The comparison counts output lines, so totals depend on the fixture and sample limit.

- One version and two tables belong to the retained Froala installation.
- The 401 file differences comprise 208 line endings, 90 compatibility declarations and 103 upgrade-only metadata or Messenger source files.
- The 424 language differences comprise 404 retained keys, 19 line endings and the custom Events translation. No keys were missing.
- The 87 data differences include linked IDs, ordering, profile privacy, layouts and site settings. All 1,881 notification delivery choices matched by handler. Fresh defaults exposed 15 extra profile blocks and three extra menu actions in the app. Review those choices per site before enabling them on an upgrade. Preserve custom layouts.

Repeat hashes and sign-off on the frozen release commit.

## RC5 fold and package rehearsal on 14 December

- The release scripts folded 1,416 inputs into 325 baselines. All matched the patched scratch output byte for byte. The six recorded corrections cover Jitsi, notification block order, the grid default, system migrations, priority email settings and task upgrades. Historical inputs used in tests stay under `tests/fixtures/rc5`.
- The [rehearsed commit](https://github.com/unacms/UNA/commit/a715c4d93f8901b10cd2933ca766fb3394eeb67b) passed 2,607 units. The acceptance runner passed 498 distinct PHP cases, 15 NEO cases and three Python cases. Reconciling the fold tests with the separate Messenger merge produced the same tree apart from the readiness and static 404 docs. All 127 focused tests passed again.
- The rehearsal used a restored, seeded RC4 database and the published RC4 archive with extra modules from the tag. The fixture aligned 81 development labels with released versions from update pack history. All 94 installed components reached their expected versions. Fresh RC5 had 93. Only the upgrade retained Froala.
- The upgrade applied 407 migrations. Disabled Ads skipped its enable and app scopes. Polls skipped the app scope after sync was turned off between the system and module updates. Enabling Ads and syncing Polls succeeded with no failed or pending migrations. The beta channel, private Jitsi server, hidden footer, seeded content and old task links survived.
- Priority matched on all 1,881 notification rows, including 64 important emails. A replay preserved a changed priority. Three preloaded preview modules retained their flags. A Lucide trial converted icon names and preserved a custom icon.
- Both packaged UNA sites ran the same 150 guest URLs at 1440, 820 and 390 pixels. Each had 354 successful responses and 96 HTTP 404 responses. The 32 unavailable paths at each width comprised six missing identifiers, six Podcasts routes and 20 URLs for different demo content. All 18 content links collected from the upgraded site opened at all three widths. Both packages served theme-aware SVG branding.

### Review of the 922 differences on 14 December

The original 928 reports fell to 922 after the intervening fixes. The comparison counts lines of output. A single line can describe hundreds of rows. The raw comparator still exited 1 with 921 differences after the three changes below, before repairing the historical payment registry. Keep that output for review.

| Area | Before | After | Disposition |
|---|---:|---:|---|
| Module versions and schema | 3 | 3 | The RC4 site retains Froala and its two tables. A fresh installation omits this deprecated editor. Keep the existing data. |
| Files | 403 | 403 | 210 line-ending differences, 90 module compatibility declarations, 3 extra Git ignore files and 100 extra Messenger source or metadata files. No unexplained changed runtime files. |
| Language strings | 423 | 423 | 19 line-ending differences and 404 upgrade-only keys across Podcasts (357), Media (35), Froala (8) and the system (4). No missing keys. |
| Data | 93 | 92 | Reviewed 22 tables before the fixes. Compare linked records by name and purpose because installation order changes numeric IDs. The payment selector still needs a separate repair on previously affected sites. |

- [#6980](https://github.com/unacms/UNA/pull/6980) corrected the object references in recommendation queries. All 18 criteria now agree. [#6983](https://github.com/unacms/UNA/pull/6983) restored the web headers on nine existing profile feed blocks. A second application changed zero rows.
- [#6982](https://github.com/unacms/UNA/pull/6982) refreshes the selected payment module during batch installation. The seven-module reproducer went from two registrations to seven. An upgraded RC4 database still had four registrations against 12 on the matching fresh site. This affects the module selector for processed orders.
- On a restored copy, compare the active provider's registry with a clean install using the same enabled modules and paid-join configuration. For each confirmed missing, enabled dependency only, run `BxDolPayments::getInstance()->updateDependentModules($sName, true)` in a bootstrapped maintenance process. Recheck the processed order selector. The trial registered the eight missing names and retained 12 unique names on replay. Do not replace custom registrations or switch the provider. No live payments were exercised.
- All 1,881 notification settings agreed by handler. All 93 Ads titles resolved identically in English and Russian. The replay kept a manual priority choice. The 54 search registrations were unique and retained the operator's Polls exclusion.
- The other differences reflect preserved home and dashboard layouts, cover defaults on 435 pages and 23 existing sections, app sync state, ordering, linked IDs, seeded profile jobs and Froala registrations. The 12 setting values cover upgrade defaults, configured Jitsi, legal text review and the unsigned image cutoff. Preserve site choices. Verify the effective menu, Polls visibility and inherited covers on a customised site.

### Package and recovery evidence

The local rehearsal used source `129839dcc2` and generated package commit `f14d975bf4`. The only source difference from [merged master](https://github.com/unacms/UNA/commit/d66c7e0d707c39465abbd501a53c4b1b2b9eb5ab) was the separate Timeline language-key change in #6981. This build is for testing only. Verify fresh hashes on the frozen release commit.

- The RC5 archive SHA-256 was `163693a44b322272a128800dcbe590165e6aa17b3860eadf63feb1f42e5c3d37`. The RC4 to RC5 patch SHA-256 was `1478874b5aa2c4d09a0eac39a59d04db5a0bfa344900254dd927866f20678c3a`. Both archives verified. The build produced 95 module packs. Distribute Media and Podcasts separately.
- The populated 94-module upgrade recorded 423 applied migrations and the three expected skips for disabled Ads and unsynced Polls. After enabling and syncing, the beta channel and RC5 version persisted with 426 records and nothing pending. The fresh site had 93 modules.
- On a separate RC4 fixture, interruption, a deliberate SQL failure and a waiting migration each prevented the system version from advancing. Clearing the faults allowed the patch to finish. A separate restore of files and database also upgraded successfully, with 90 applied migrations, no pending work and five unique search registrations.
- Merged master at `d66c7e0d70` passed 2,609 units with 20,537 assertions after the live DNS test fixture resolved. The release runner passed 498 distinct PHP cases, 15 NEO tests and three Python tests. The separate payment selection run passed 15 tests with 36 assertions.
- Keep publication on hold for the final artifact rehearsal, provider and device journeys and release owner sign-off. Repeat the registry comparison before approving an upgrade.

### Repeat rehearsal after the dependency updates

On 14 December, the second local build used [74ccdc4af8](https://github.com/unacms/UNA/commit/74ccdc4af8099e60d12254f257cd2e42dd1abb73) plus [#6992](https://github.com/unacms/UNA/pull/6992). Its local source was `61523ea199` and the generated package commit was `95e86ca798`. These hashes identify the rehearsal only. The iOS picker change in [#6993](https://github.com/unacms/UNA/pull/6993) was tested separately and in the combined checkout.

- RC5 archive SHA-256 `235b03c19517e465d4598db9d3017200e3851a1c74f0b5105ac14da774e62278`. RC4 to RC5 patch SHA-256 `eb940e8bfee92eedbf55ae3e1102fdd0d1935ea510f71f18615196fd33f35c97`. Both verified. The 95 packs and separate distribution requirements were unchanged.
- Repeated the 94-module upgrade and 93-module install. All 589 pages resolved to matching cover and title settings. The same three migration scopes waited for enable or sync, with no pending work after both actions. The comparator again reported 921 differences before the registry repair. After repair, only the five comparison lines for the payment table disappeared. The remaining 916 include 87 data lines. The comparator still exits 1.
- Each packaged UNA site returned 354 successes and 96 HTTP 404s across the same 150 guest paths at 1440, 820 and 390 pixels. Status matched for every path and size. No JavaScript exceptions, broken images or positive horizontal overflow were recorded. These probes include unavailable and context-dependent routes.
- On a separate RC4 install with seven modules, the same saved editor image URL returned HTTP 200 before and after the patch. The unsigned legacy link to the older public file also worked after upgrade. Both responses matched the original 13,294 bytes.
- On an iPhone 17 Pro simulator running iOS 26.5 with a local Expo development build and the earlier RC5 API fixture, the profile cards initially ignored taps. With #6992 both forms opened. Creating an organization wrote the profile and showed its feed event. Both links opened the corresponding forms in NEO web at 390 pixels. With #6993 the iOS category picker showed the field caption. This exercise did not cover an App Store build or Android.
- The combined checkout `bc895d096c` with locked Composer dependencies passed 2,609 units, 498 distinct PHP release cases, 15 NEO tests, three Python tests and the separate 15 payment cases. Both NEO changes matched the existing 297 lint errors and one type error. Keep the final package and external-service checks open.

## Post-merge retest on 14 December

- All 32 master commits passed unit and integration jobs on PHP 8.3 and 8.5. The [last deployment](https://github.com/unacms/UNA/actions/runs/49118618278) and [final checks](https://github.com/unacms/UNA/actions/runs/49118642041) passed. The NEO mirror matched the master subtree.
- The release runner passed 495 distinct PHP cases. Additional first-use, branding, sitemap, SEO and favicon checks brought the total to 587 distinct PHP cases. All 41 focused NEO tests and four release-script tests passed. Both local databases had no pending migrations.
- The browser trial used the same Git tree. It covered 150 guest routes per client at 1440, 820 and 390 pixels and 70 signed-in desktop visits. Six UNA routes required IDs and returned 404 without them at each width. The earlier first-use trial covered 74 Studio entries, including 28 limited to Studio. No native devices were tested.
- The fresh installation used theme-aware artwork. Removing a single custom PNG uploaded during onboarding restored the built-in light and dark SVGs on the trial site.
- [Optional static 404 responses](static-404.md) are independent of the fold. Sites retain the existing router and default server rules.

## Earlier trial evidence

The [package rehearsal](rc5-package-trial.md) covered two published RC4 archives, three fresh RC5 installs and a restore. Both upgrades reached RC5. Compare the variant-specific schema and missing translations before approval. The populated rehearsal above extends this earlier evidence.

## Reviewed changes

| Review items | Changes to review | Evidence and remaining checks |
|---|---|---|
| 2–4, 7 | [#6921](https://github.com/unacms/UNA/pull/6921) checks PHP, module coverage, installed versions and the migration ledger | 95 trial packs. Repeat coverage after the fold, verify Media and Podcasts distribution, and run the version checks on the upgraded site. |
| 8–9 | [#6923](https://github.com/unacms/UNA/pull/6923) makes paused timer accounting transactional on the web and API. [#6922](https://github.com/unacms/UNA/pull/6922) fixes the archived group chooser uncovered in Tasks testing. | Rollback, retry and rounding covered. Allow disk space and measure locks when converting four tables to InnoDB. Verify concurrent stops on a populated copy. |
| 10–11 | [#6924](https://github.com/unacms/UNA/pull/6924) isolates each digest, drops ineligible deliveries and retries transport failures for events under 48 hours old | Queue tests pass. Simulate two workers and interrupt a delivery. An accepted send followed by a crash before acknowledgement can still produce a duplicate. |
| 12–13 | [#6925](https://github.com/unacms/UNA/pull/6925) protects active calls on provider failure. [#6929](https://github.com/unacms/UNA/pull/6929) preserves Jitsi settings during the fold. | Local outage, thread and six provider settings cases covered. Check historical threads and real calls on two devices. |
| 14–15 | [#6926](https://github.com/unacms/UNA/pull/6926) reports interrupted AI streams and ties agent replies to the originating message | Partial stream and reply tests pass. Verify an interrupted provider session in the client. |
| 16, 19 | [#6932](https://github.com/unacms/UNA/pull/6932) adds account, sign-in, legacy image and privacy checks | Verified public and private RC4 uploads after upgrade. Check real external identity providers and app handoff. |
| 17 | The team merged [#6928](https://github.com/unacms/UNA/pull/6928) into [#6919](https://github.com/unacms/UNA/pull/6919) before merging the feed changes | Verified the website and API in one suite. Repeat with a customised Timeline menu. |
| 18 | [#6927](https://github.com/unacms/UNA/pull/6927) includes both commits from [#6878](https://github.com/unacms/UNA/pull/6878) and adds filtering and tests. Use [#6927](https://github.com/unacms/UNA/pull/6927) in place of [#6878](https://github.com/unacms/UNA/pull/6878). | Check request and unread counts after deletion, read and refresh across clients. |
| 20 | Review [#6918](https://github.com/unacms/UNA/pull/6918) for responsive columns. [#6916](https://github.com/unacms/UNA/pull/6916) landed on master. [#6930](https://github.com/unacms/UNA/pull/6930) proposes standard CSS by default with WebGL available in Studio. | Deploy the web client and backend together. Empty settings would change to CSS. Test narrow viewports, keyboard focus, reduced motion and saved presets. |
| 1, 5 | [#6954](https://github.com/unacms/UNA/pull/6954) includes the refreshed corrections from #6929 and #6931. | Keep #6891 and #6875 out of master. Never merge two folds for one release. |
| 6 | Rehearse a packaged RC4 upgrade, a fresh RC5 installation and recovery | Trial complete with differences. Repeat on the final packs. |

Also include the three fixes found during packaging. [#6933](https://github.com/unacms/UNA/pull/6933) checks the requested modules, [#6934](https://github.com/unacms/UNA/pull/6934) restores DASH playback assets and [#6935](https://github.com/unacms/UNA/pull/6935) tracks the built Messenger files in Git.

## Local UNA and NEO trial, 13 December

The pre-fold integration checkout includes the groups above. The operator completed all five onboarding steps. Two members signed up through different clients, confirmed their accounts using local mail and received active personal profiles. The trial covered 150 guest routes per client at 1440, 820 and 390 pixels, including direct URL probes and sample content. It also covered 74 Studio entries including the system dashboard. Some entries only have settings or need an external provider. No live payments, provider sign-ins or mail campaigns were attempted.

| First use | Fix to include before the freeze |
| --- | --- |
| Credits and Market | #6937 handles the empty catalog and cart errors. #6946 handles an empty cart without a seller. #6939 sends setup instructions as an API message. |
| Editor and polls | #6938 loads missing tooltips. #6941 localizes vote counts and result controls. |
| Membership and classes | #6940 handles restricted guests and empty plans. #6942 applies community prerequisites to the class creation form. |
| Media | #6943 loads the shipped player icons locally. Playback worked in both clients after transcoding. |
| Files and Wiki | #6944 routes browser downloads through the existing module endpoint. The downloaded bytes matched the UNA upload. #6945 offers page creation only for a permitted Wiki URI. #6947 renders Markdown and pages without a sidebar. |
| Messenger and forms | #6948 sends signed-out visitors to login for Messenger. #6949 displays the server's character limit and live count on plain text areas. |
| Sign-in and layout | #6950 returns a member to the configured Messenger inbox after sign-in. Checked on all three viewport sizes. Direct sign-in still opens Home. #6951 fills the row when only one uncapped column is present on the standard Wiki layout. |

Of the 74 Studio entries, 46 had additional member or display observations and 28 were checked in Studio only. The operator selected a growth chart and opened the new quote form. A separate guest session switched to Lucid and Russian. The route inventory includes 19 paths without enabled API blocks and six probes that require object identifiers. Preserve those access and display settings.

The focused run passed 58 PHP tests with 259 assertions and 22 NEO tests. No cases were skipped. The first-use fixes have no database migrations.

Repeat the affected journeys on the packaged installation and an upgraded site. Verify each review and check result at the selected commit before freezing master. Browser viewport checks cover NEO web only. The local run leaves web-only blocks disabled in the app.

## Fold history

The [review of #6891](https://github.com/unacms/UNA/pull/6891#issuecomment-7664232009) identified migrations outside the earlier fold. The replacement in #6954 was regenerated from the newer input. The merged tree matched the reviewed merge candidate exactly. Subsequent fixes to the database need new migrations.

- Account for all legacy files before retiring `BxDolMigrations::SCOPE_REQUIRED_AFTER`. Update the `packs.py folded` guard in the same change so that preparation still rejects an incomplete fold.
- Check existing tour progress in the system PHP baseline. Record the dev-channel outcome for `search_tab_off` separately. A clean RC4 upgrade cannot show the effect on a site that ran earlier dev migrations.

## Trial evidence

The initial review started at `881bcba0f8`. For the runs below, the local integration included [#6918](https://github.com/unacms/UNA/pull/6918), [#6919](https://github.com/unacms/UNA/pull/6919) and [#6921](https://github.com/unacms/UNA/pull/6921)–[#6931](https://github.com/unacms/UNA/pull/6931). These local commits identify trial runs only. Repeat them on the final reviewed SHA.

- On `b222ff8a45`, the RC4 to RC5 dry run covered 1,416 migration files with 325 baselines. The runner applied 1,313 executable originals twice on the RC4 scratch database, then ran the 325 patched baselines twice each on the RC4 and current schemas. All four patches passed the repeat check. No tracked baselines were written.
- The 15 differences in `tmp/fold/check-migrations.txt` were 3 Media options, 10 Podcasts options, the time-dependent unsigned image cutoff and CRLF in the splash code. The latter matched after normalising line endings. The Messenger provider mismatch disappeared. Public, private, disabled, blank, whitespace and preselected provider scenarios passed two applications each.
- Keep the 55 old-schema and 25 current-schema comparison rows for review. The latter are all submenu section rows. The old-schema rows include 25 section rows, 16 blocks, 13 settings and the home page. Inspect retained site choices on a populated upgrade.
- RC4 fixture warnings affect Charts, Invites, Notifications and Timeline SQL. Confirm those modules on a real RC4 installation. The warning for `2026112083_onboarding_checklist.sql` concerns a tour rename and cleanup also carried by `2026120470_install_onboarding_tours.php`. Verify an account with existing tour progress. Review language warnings against installed languages before accepting them.
- The trial generated 95 module packs with strict coverage. Media and Podcasts are new since RC4. A generated preflight rejected PHP 8.2.36 before database access and accepted PHP 8.3.37 with a simulated RC4 version. The NEO comparison on [#6930](https://github.com/unacms/UNA/pull/6930) found the same 297 lint errors and one type error on both sides.
- [#6932](https://github.com/unacms/UNA/pull/6932) runs `scripts/release/check/rc5.sh` on an installed and seeded disposable checkout. Local integration `0e5e9f5af0` used PHP 8.3.37 and MariaDB 11.8. A single PHP process stopped early, so the runner splits groups at the existing 192 MB limit and keeps separate JUnit reports. Record distinct cases because one invitation test matches two groups.

| Trial group | Passed | Assertions |
|---|---:|---:|
| Migrations | 43 | 260 |
| Accounts and sign-in | 209 | 1,609 |
| Media and privacy | 46 | 133 |
| Features | 197 | 1,966 |

494 distinct PHP cases passed with no skips. The same run passed 14 NEO tests and 3 Python release tests. See [#6932](https://github.com/unacms/UNA/pull/6932) for the acceptance instructions. The runner landed after its prerequisites, including #6928 through #6919.

## Release notes: replace old OneSignal API keys

Put this in the RC5 release notes and the upgrade guide.

Sites that send push notifications through OneSignal must replace an old REST API key with a new v2 App API key (it starts with `os_v2_app_`). RC5 sends notifications to OneSignal's current API ([#7011](https://github.com/unacms/UNA/pull/7011)) and loads the Web SDK v16 with the new `onesignal_sw.js.php` service worker. OneSignal has deprecated the old REST API keys and the old API, so a site that keeps its old key is on a path OneSignal no longer supports.

1. In the OneSignal dashboard open the app, then Settings > Keys & IDs, and create an App API Key.
2. In Studio open Settings > Advanced > Push Notifications and paste it into "OneSignal: REST API Key". The "OneSignal: App ID" stays the same.
3. Send a test notification, and check that a browser that subscribed before the upgrade still receives it.

Notes:

- The old key is not removed by the upgrade. UNA keeps sending with it as `Basic` until OneSignal turns it off, so nothing breaks on the day of the upgrade.
- Visitors do not have to subscribe again. The browser replaces the old service worker the next time the page loads.
- The "OneSignal: Short name" setting is removed, a migration deletes it from existing sites (the v16 SDK needs HTTPS, so the OneSignal subdomain of http sites is gone).
- NEO web and the mobile apps use the App ID only and need no change. Custom code that calls the OneSignal REST API itself must switch to `https://api.onesignal.com/notifications` and the `Key` authorization scheme.

## Release sign-off

1. [ ] Record included PRs and a frozen master SHA with passing PHP 8.3 and 8.5, migration, NEO and required CI checks. Re-run the acceptance command and retain the reports.
2. [x] Follow the [release instructions](../scripts/release/README.md). Give the dedicated fold process sufficient memory. The trial exceeded 1 GB and used `php -d memory_limit=-1` only for the isolated fold. Review all warnings and difference files before writing. Run `fold-patches.sh 15.0.0-RC5 --scratch --check` and check the written baselines as well. Validate migrations, run MigrationsDbTest, review and merge the fold once. The fold PR and merged SHA are recorded above.
3. [ ] Cut RC5 from folded master. Record the candidate SHA, system and module manifests, coverage, package and patch SHA-256 hashes. Carry subsequent changes as new migrations. Never rewrite merged baselines.
4. [ ] Use the final release packages to repeat the [94-module rehearsal](https://github.com/unacms/UNA/issues/6652) on a disposable, populated RC4 snapshot. Keep one module disabled and another enabled with `sync_app=0`. Include customised menus, languages, content and retained settings. Record the installed modules and compare the packaged upgrade with a fresh RC5 install.
5. [ ] Verify the saved update channel, versions and ledger. Expect only install migrations for a disabled module and no app migrations when sync is off. Check the resulting state after enabling and syncing, then rerun migrations. A failed or waiting migration must prevent the pack from advancing its version. Verify recovery after interruption and a restore from snapshot.
6. [ ] Complete the package journeys in `scripts/release/check/rc5.md`. Record the operator's first session, onboarding, member sign-up and profile creation, first use of installed modules and the corresponding NEO experience. Record browser, device, app build, reviewer and evidence. Resolve unexplained differences and record the release owner's decision before tagging.
