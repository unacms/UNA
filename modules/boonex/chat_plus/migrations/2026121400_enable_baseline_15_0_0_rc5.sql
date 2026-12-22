-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- UNA-Migration-Baseline-Covers: 2026112010_neutral_menu_icons
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_menu_items` SET `icon` = 'comment-alt' WHERE `set_name` = 'sys_site' AND `module` = 'bx_chat_plus' AND `name` = 'chat-plus' AND `icon` = 'comment-alt col-blue3' AND EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_iconset_default' AND `value` = 'sys_lucide');
UPDATE `sys_menu_items` SET `icon` = 'comment-alt' WHERE `set_name` = 'sys_homepage' AND `module` = 'bx_chat_plus' AND `name` = 'chat-plus' AND `icon` = 'comment-alt col-blue3' AND EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_iconset_default' AND `value` = 'sys_lucide');
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_chat_plus_chat' AND `cover` = '1';
