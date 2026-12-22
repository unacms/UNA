# 15.0.0-RC5 (fold from 15.0.0-RC4)

```bash
FOLD_PHP=/tmp/fphp.sh scripts/release/fold.sh 15.0.0-RC5 --from 15.0.0-RC4 --write --accept-warnings
```

Pass `--date YYYYMMDD` if the current date is not later than the newest migration. Review all dry-run warnings before accepting them. After `--write` the patches below are applied by `fold.sh` itself.

## Patches

| Patch | What the fold gets wrong |
|---|---|
| `01-messenger-jitsi-public-server-only.patch` | The baseline switches video calls off for every site. The original `2026112373_video_calls_off.sql` did it only when `bx_messenger_jitsi_server = 'meet.jit.si'`; install SQL shows only the new default, so the condition is lost. Also restore the provider choice from `2026121040_enable_livekit_calls.sql`. Keep an existing choice, use Jitsi for a nonblank server and LiveKit otherwise. |
| `02-notifications-settings-block-order.patch` | A changed `order` of an existing block is noise for the fold, so the settings block of `bx_notifications_settings` stays at 1 beside the new digest blocks. Original: `2026120281_enable_email_digest.sql`; install SQL: digest 1, digest_push 2, settings 3. |
| `03-system-grid-engine-default.patch` | Added by hand to the system install baseline: `UPDATE sys_objects_grid SET engine = 'ag' WHERE engine = ''` right after the `engine` column is added, so a row with an empty value gets the default. |
| `04-system-migrations-no-new-methods.patch` | The fold copies the code of the `.php` migrations as it is, and two of them call methods added in RC5: `BxDolPage::getSectionSeed()` (and `BxDolPageQuery::getSectionsWithPages()` and the other section methods) in `2026112498_page_sections_seed`, and `BxDolModuleQuery::setModulePreview()` in `2026112740_modules_preview`. The update runs in a process that has the RC4 classes loaded, so the update failed with `Call to undefined method`. Read literal top-level preview flags with PHP tokens. This works with preloaded files and avoids executing module code. Module updates apply the full configs. Both blocks now use `BxDolDb` and plain SQL only, with the same result (checked against the original on a database with varied page settings). See "Independent of the system code" in `migrations/README.md`. |
| `05-notifications-important-email.patch` | Leave the addition of `important` to the original digest migration. It sets priority on action, invitation and personal join emails only when it adds the column. An earlier generated column addition prevents that backfill. A generated update by numeric handler ID can override a site choice and is also removed. |
| `06-tasks-upgrade.patch` | Register the timer alert and deliveries by key, then seed the personal prefix before assigning numbers. The upgrade can still have RC4 classes loaded. Reserve numbers in chronological batches, keep old links and existing prefixes, and use the stable `T<profile id>` fallback for unnumbered communities where profile services are unavailable. |

## Not errors (checked, no edit)

- **18 Russian keys reported missing in `russian` `system_ru`** (15 checked one by one, for example `_adm_nav_txt_items_group*`, `_adm_bp_txt_block_padding_size_*`, `_bx_oauth_authorize_scope_api`, `_adm_form_txt_admin_log_agent`). An English migration deletes each with `string_del`, which removes a key in every language, so the English baseline carries it and the Russian one has nothing to add.
- **`_sys_inst_welcome_step_site` differs in Russian**: it comes from the common migrations (`..._installer_operator_account_*`); the final text is right.
- **`cover = NULL` on about 466 pages, the whole `bx_media` baseline, `bx_tasks` tables and columns, `*_search` layouts**: install SQL changes that no migration made; the fold carries them by design.
- **`fontawesome` and `plyr` baselines without `Covers`**: they had no migrations to delete, only an install SQL difference.

## Verify on upgrade

- The fold warns about `migrations/2026112083_onboarding_checklist.sql` because install SQL does not populate `sys_accounts_tours`. The generated system install baseline includes the code from `migrations/2026120470_install_onboarding_tours.php`, which moves existing progress from `home` to `sys_onboarding_operator` and removes stale `home` rows. Confirm both statements in the generated PHP baseline. Verify that a hidden or completed tour stays that way. For an account with both rows, the existing operator row should win.
- `*-search` menu items: `search_tab_off` reset `active_api` from 1 to 0 and no baseline does. Only dev sites that ran the old migrations are affected; sites updating from RC4 see no difference. Dropped for RC5.
