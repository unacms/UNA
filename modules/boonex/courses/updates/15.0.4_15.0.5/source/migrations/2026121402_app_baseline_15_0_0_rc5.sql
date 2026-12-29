-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- UNA-Migration-Baseline-Covers: 2026110920_profile_memberships 2026110921_profile_memberships_en 2026110930_rc4_courses 2026110990_rc4_courses_version 2026111206_empty_title_en 2026111207_empty_title_ru 2026111850_card_view_en 2026111911_email_layout_en 2026112077_naming_defects_en 2026112079_english_grammar_en 2026112100_create_needs_profile 2026112170_vocabulary_en 2026112180_wording_system_en 2026112200_wording_modules_en 2026112581_add_icon 2026112590_search_bar_left 2026112595_search_tab_off 2026120210_install_option_captions_en 2026120220_install_leftover_words_en 2026120231_install_sentence_case_member_2 2026121000_install_archive_form 2026121001_enable_archive_page 2026121002_install_archive_en 2026121145_install_archived_filter_en 2026121160_install_archive_sentence_case_en
-- 15.0.0-RC4 to 15.0.0-RC5: what the app SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_courses_view_profile' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_courses_profile_info' AND `cover` = '1';
