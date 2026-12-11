-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- UNA-Migration-Baseline-Covers: 2026110930_rc4_jobs 2026111206_empty_title_en 2026111207_empty_title_ru 2026111854_card_view_en 2026111911_email_layout_en 2026112079_english_grammar_en 2026112100_create_needs_profile 2026112170_vocabulary_en 2026112172_context_wording_en 2026112180_wording_system_en 2026112200_wording_modules_en 2026112581_add_icon 2026112590_search_bar_left 2026112595_search_tab_off 2026120210_install_option_captions_en 2026120220_install_leftover_words_en 2026120231_install_sentence_case_member_2 2026120500_enable_fans_recommendations_exclude_pending
-- 15.0.0-RC4 to 15.0.0-RC5: what the app SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_jobs_invite' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_jobs_delete_profile' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_jobs_home' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_jobs_manage' AND `cover` = '1';
