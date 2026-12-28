# RC5 package rehearsal, 13 December 2026

**Decision pending.** Both trial upgrades completed. The comparisons returned differences. Keep the release on hold while reviewing them and repeat this run on the final candidate.

## Build and recovery

- Started with the integration recorded in [the readiness tracker](rc5-readiness.md). Wrote the fold only on a disposable local branch. All 43 migration tests passed after the fold. The pack generator built 95 module updates.
- Checked both published RC4 downloads against their GitHub SHA-256 digests. The standard archive installed seven entries including the system. The installer returned success for the full requested list, silently omitting most of it. [#6933](https://github.com/unacms/UNA/pull/6933) detects missing modules. The Spacenook archive supplied a second upgrade path with 13 entries.
- The initial package omitted DASH. [#6934](https://github.com/unacms/UNA/pull/6934) corrected the bundle path. The rebuilt archive and system patch contain a byte-identical copy of the locked UMD bundle.
- In a separate recovery test, stopped after the system patch and before module updates. Restored the standard RC4 files and database from snapshots. Checked the original module list, account count, menu override and both stored images before applying the corrected build.
- [#6935](https://github.com/unacms/UNA/pull/6935) fixes a second packaging defect. All 52 compiled Messenger assets existed locally during the upgrade but Git ignored them in the module pack. Verified every corrected Git object against the build output. Four release tooling tests passed on the combined checkout. Repackaging produced the same 4,872 system patch files with identical contents. Include a clean checkout of the committed packs in final sign-off.

## Results

| Fixture | Observed result |
|---|---|
| Fresh RC5 with the full test selection | All 60 requested modules installed. All 63 entries including defaults matched the expected versions. All four Tasks accounting tables used InnoDB. The ledger contained 332 baseline records and a rerun found nothing pending. |
| Standard RC4 to RC5 | All seven versions matched the fresh reference. All 89 migration records applied. The custom menu setting and seeded accounts survived. The RC4 public editor image redirected and loaded as a PNG. Its private counterpart returned 404. A new upload required its signature and loaded with it. |
| Spacenook RC4 to RC5 | All 13 versions matched. Private Jitsi stayed enabled with the original endpoint. There were 121 applied migrations and two expected skips for disabled Persons. Enabled Persons and checked again. No failed or pending migrations remained. See [scope rules](../migrations/README.md). |
| Web checks | All three fresh installations and both upgrades returned HTTP 200 at the home page. Real devices, identity providers and live calls still require acceptance testing. |

The 60-module test was a fresh install. Neither published RC4 archive exercised an upgrade of the full set. Repeat on a populated installation with separately distributed modules before sign-off.

## Compare before approval

The two reference installs used matching module selections from the RC5 build. The second comparison used a standard RC5 configuration, while Spacenook ships its own defaults and had Persons disabled. The counts below are lines reported by `compare.py`, including samples. They do not count independent defects.

| Comparison | Schema | Data | Strings | Files |
|---|---:|---:|---:|---:|
| Standard | 0 | 54 | 827 | 216 |
| Spacenook | 7 | 236 | 2,444 | 145 |

- **Standard** has 820 extra Russian strings, seven differing texts and no missing strings. Of the files, 210 differ by line endings and six by the module compatibility declaration. Check the notification defaults, page layout, menus and retained settings with real content.
- **Spacenook** lacks `sys_iframely_data`, retains `bx_messenger_lcomments` and `sys_agents_automators`, and differs in the defaults for `bx_messenger_jots.attachment` and `bx_messenger_lots.participants`. Review these against the supported Spacenook schema. Test new and historical conversations. Preserve any existing site data.
- **Spacenook files** include 117 line-ending differences, 12 compatibility declarations, 13 extra files, one whitespace difference in Studio JavaScript and two differences in Russian XML for Decorous and Ocean. The two installations also differ by 2,389 extra translations, 38 changed translations and 17 missing translations. Confirm which are variant defaults and which need a migration. The last 17 are listed below.
- **Compatibility declarations** in the upgraded modules specify `15.0.0-RC5`. Fresh configs use `15.0.x`. Verify the next update can still discover and update those modules.

### Missing translations on the upgraded Spacenook site

| Language | Key |
|---|---|
| en | `_bx_channels_menu_item_title_system_subscriptions` |
| en | `_bx_channels_menu_set_title_view_profile_meta` |
| en | `_bx_channels_menu_title_public_submenu` |
| en | `_bx_channels_menu_title_view_profile_meta` |
| en | `_bx_channels_option_use_cover_as_thumb` |
| en | `_bx_channels_option_use_cover_as_thumb_inf` |
| ru | `_bx_dev_frm_txt_displays_diplay` |
| ru | `_bx_events_page_block_title_joined_calendar` |
| en | `_bx_events_page_block_title_sys_entry_context` |
| ru | `_bx_events_page_block_title_sys_joined_calendar` |
| ru | `_bx_messenger_lots_message_type_broadcast` |
| en | `_bx_messenger_neo_app_form` |
| ru | `_bx_messenger_neo_app_form` |
| en | `_bx_messenger_share_jot` |
| en | `_bx_messenger_txt_sample_email_push` |
| en | `_sys_menu_item_title_more_auto` |
| ru | `_sys_menu_item_title_more_auto` |

## Local trial identifiers

These identify the rehearsal only. Record new hashes from the frozen candidate.

| Artifact | Identifier |
|---|---|
| Fold commit | `17ffbb17c6` |
| Package source | `38832d87e0` |
| Trial with staged Messenger assets | `8ba06a2c21` |
| Corrected RC5 package SHA-256 | `219fb089bee1d33b41b287c88151e78919ef8868dce7e1bd109070b8b0b6ad95` |
| Tested system patch SHA-256 | `611cc0b1353cf2f05d72275a754d32efb3dcd0e990b2823ff21a095b6dff194e` |
| Repackaged system patch SHA-256 | `8e53ce300228dddc12ff6a7a28604492d8cf6c214210887b33a71cad6e059146` |
