-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- UNA-Migration-Baseline-Covers: 2026110601_consent_texts_en 2026110990_rc4_oauth2_version 2026111300_consent_page 2026111301_consent_page_en 2026111934_connected_apps_en 2026112197_consent_no_profile_en 2026112201_sentence_case_member_en 2026120300_install_profile_pins 2026120301_install_profile_pins_en
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_oauth_authorization' AND `cover` = '1';
UPDATE `sys_objects_page` SET `layout_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_pages_layouts` WHERE `name` = '1_column_thin' ORDER BY `id` LIMIT 1) AS `ref`) WHERE `object` = 'bx_oauth_authorization' AND `layout_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_pages_layouts` WHERE `name` = '1_column' ORDER BY `id` LIMIT 1) AS `ref`);
UPDATE `sys_pages_blocks` SET `description` = '_bx_oauth_authorization_desc' WHERE `object` = 'bx_oauth_authorization' AND `module` = 'bx_oauth' AND `title_system` = '' AND `title` = '_bx_oauth_authorization' AND `type` = 'service' AND `content` = 'a:2:{s:6:\"module\";s:8:\"bx_oauth\";s:6:\"method\";s:13:\"authorization\";}' AND `description` = '';
UPDATE `sys_pages_blocks` SET `icon` = 'key-round' WHERE `object` = 'bx_oauth_authorization' AND `module` = 'bx_oauth' AND `title_system` = '' AND `title` = '_bx_oauth_authorization' AND `type` = 'service' AND `content` = 'a:2:{s:6:\"module\";s:8:\"bx_oauth\";s:6:\"method\";s:13:\"authorization\";}' AND `icon` = '' AND EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_iconset_default' AND `value` = 'sys_lucide');
