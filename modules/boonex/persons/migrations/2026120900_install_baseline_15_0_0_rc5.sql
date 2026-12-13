-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- UNA-Migration-Baseline-Covers: 2026110920_profile_memberships 2026110921_profile_memberships_en 2026110930_rc4_persons 2026110990_rc4_persons_version 2026111206_empty_title_en 2026111207_empty_title_ru 2026111810_card_buttons_in_apps 2026111911_email_layout_en 2026112079_english_grammar_en 2026112170_vocabulary_en 2026112195_lucide_icon_names 2026112200_wording_modules_en 2026112201_sentence_case_member_en 2026112202_sentence_case_studio_en 2026112345_birthday_optional 2026112346_privacy_form 2026112347_privacy_form_en 2026112383_explore_block 2026112384_membership_members_only 2026112460_profile_stats_as_on_site 2026112595_search_tab_off 2026112715_module_title_key_en 2026120220_install_leftover_words_en 2026120230_install_sentence_case_member_1 2026120700_enable_browse_home_canvas
-- 15.0.0-RC4 to 15.0.0-RC5: what the install SQL of the two releases differs in, written by scripts/release/fold.php.

INSERT INTO `sys_form_displays` (`display_name`, `module`, `object`, `title`, `view_mode`, `label_style`) SELECT 'bx_person_edit_privacy', 'bx_persons', 'bx_person', '_bx_persons_form_profile_display_edit_privacy', '0', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_displays` WHERE `display_name` = 'bx_person_edit_privacy' AND `object` = 'bx_person');
UPDATE `sys_form_inputs` SET `required` = '0' WHERE `object` = 'bx_person' AND `name` = 'birthday' AND `required` = '1';
UPDATE `sys_form_inputs` SET `privacy` = '1' WHERE `object` = 'bx_person' AND `name` = 'birthday' AND `privacy` = '0';
UPDATE `sys_form_inputs` SET `privacy_default` = '2' WHERE `object` = 'bx_person' AND `name` = 'birthday' AND `privacy_default` = '';
UPDATE `sys_form_display_inputs` SET `order` = '2' WHERE `display_name` = 'bx_person_add' AND `input_name` = 'picture' AND `order` = '1';
UPDATE `sys_form_display_inputs` SET `order` = '3' WHERE `display_name` = 'bx_person_add' AND `input_name` = 'gender' AND `order` = '2';
UPDATE `sys_form_display_inputs` SET `order` = '4' WHERE `display_name` = 'bx_person_add' AND `input_name` = 'birthday' AND `order` = '3';
UPDATE `sys_form_display_inputs` SET `order` = '1' WHERE `display_name` = 'bx_person_add' AND `input_name` = 'fullname' AND `order` = '4';
UPDATE `sys_form_display_inputs` SET `order` = '2' WHERE `display_name` = 'bx_person_edit' AND `input_name` = 'picture' AND `order` = '1';
UPDATE `sys_form_display_inputs` SET `order` = '3' WHERE `display_name` = 'bx_person_edit' AND `input_name` = 'gender' AND `order` = '2';
UPDATE `sys_form_display_inputs` SET `order` = '4' WHERE `display_name` = 'bx_person_edit' AND `input_name` = 'birthday' AND `order` = '3';
UPDATE `sys_form_display_inputs` SET `order` = '1' WHERE `display_name` = 'bx_person_edit' AND `input_name` = 'fullname' AND `order` = '4';
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_person_edit_privacy', 'allow_view_to', '2147483647', '1', '1' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_person_edit_privacy' AND `input_name` = 'allow_view_to');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_person_edit_privacy', 'allow_post_to', '2147483647', '1', '2' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_person_edit_privacy' AND `input_name` = 'allow_post_to');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_person_edit_privacy', 'allow_contact_to', '2147483647', '1', '3' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_person_edit_privacy' AND `input_name` = 'allow_contact_to');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_person_edit_privacy', 'do_submit', '2147483647', '1', '4' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_person_edit_privacy' AND `input_name` = 'do_submit');
