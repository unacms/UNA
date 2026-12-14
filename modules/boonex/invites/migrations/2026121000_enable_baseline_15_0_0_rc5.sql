-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- UNA-Migration-Baseline-Covers: 2026110930_rc4_invites 2026110990_rc4_invites_version 2026111000_invite_form_api 2026111100_invite_email_template_en 2026111911_email_layout_en 2026112079_english_grammar_en 2026112160_dashboard_invite_order 2026112170_vocabulary_en 2026112172_context_wording_en 2026112200_wording_modules_en 2026112300_who_can_join 2026112301_who_can_join_en 2026120220_install_leftover_words_en 2026120233_install_sentence_case_member_4 2026120810_install_strings_since_rc4_en
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_invites_invite' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_invites_request' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_invites_requests' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_invites_invites' AND `cover` = '1';
DELETE FROM `sys_options` WHERE `name` = 'bx_invites_enable_reg_by_inv';
