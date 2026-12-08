-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- UNA-Migration-Baseline-Covers: 2026110920_profile_memberships 2026110921_profile_memberships_en 2026110930_rc4_events 2026110990_rc4_events_version 2026111206_empty_title_en 2026111207_empty_title_ru 2026111209_search_form_filter 2026111832_card_membership_en 2026111840_card_follow_button 2026111911_email_layout_en 2026112077_naming_defects_en 2026112079_english_grammar_en 2026112100_create_needs_profile 2026112170_vocabulary_en 2026112172_context_wording_en 2026112195_lucide_icon_names 2026112200_wording_modules_en 2026112201_sentence_case_member_en 2026112202_sentence_case_studio_en 2026112330_success_toasts_en 2026112372_date_formats 2026112383_explore_block 2026112384_guest_tabs 2026112581_add_icon 2026112590_search_bar_left 2026112595_search_tab_off 2026112730_event_cover_form_field 2026120210_install_option_captions_en 2026120230_install_sentence_case_member_1
-- 15.0.0-RC4 to 15.0.0-RC5: what the install SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_form_display_inputs` SET `active` = '1' WHERE `display_name` = 'bx_event_add' AND `input_name` = 'cover' AND `active` = '0';
UPDATE `sys_form_display_inputs` SET `active` = '1' WHERE `display_name` = 'bx_event_edit' AND `input_name` = 'cover' AND `active` = '0';
