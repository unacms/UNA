-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- UNA-Migration-Baseline-Covers: 2026111911_email_layout_en 2026112079_english_grammar_en 2026120233_install_sentence_case_member_4 2026120330_enable_site_menu_contact 2026120331_app_site_menu_contact 2026120430_enable_footer_contact_order 2026120431_app_footer_contact
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_contact_contact' AND `cover` = '1';
UPDATE `sys_menu_items` SET `order` = '4' WHERE `set_name` = 'sys_footer' AND `module` = 'bx_contact' AND `name` = 'contact' AND `order` = '9';
UPDATE `sys_menu_items` SET `order` = '5' WHERE `set_name` = 'sys_footer' AND `module` = 'system' AND `name` = 'copyright' AND `order` = '4';
UPDATE `sys_menu_items` SET `order` = '6' WHERE `set_name` = 'sys_footer' AND `module` = 'system' AND `name` = 'switch_language' AND `order` = '5';
UPDATE `sys_menu_items` SET `onclick` = 'bx_menu_popup(\'sys_switch_template\', this, {pointer: {flip: true}});' WHERE `set_name` = 'sys_footer' AND `module` = 'system' AND `name` = 'switch_template' AND `onclick` = 'bx_menu_popup(\'sys_switch_template\', window);';
UPDATE `sys_menu_items` SET `order` = '7' WHERE `set_name` = 'sys_footer' AND `module` = 'system' AND `name` = 'switch_template' AND `order` = '6';
UPDATE `sys_menu_items` SET `icon` = 'eclipse' WHERE `set_name` = 'sys_footer' AND `module` = 'system' AND `name` = 'color_scheme' AND `icon` = 'adjust' AND EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_iconset_default' AND `value` = 'sys_lucide');
UPDATE `sys_menu_items` SET `order` = '8' WHERE `set_name` = 'sys_footer' AND `module` = 'system' AND `name` = 'color_scheme' AND `order` = '7';
UPDATE `sys_menu_items` SET `icon` = 'volume-2' WHERE `set_name` = 'sys_footer' AND `module` = 'system' AND `name` = 'sounds' AND `icon` = 'volume-up' AND EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_iconset_default' AND `value` = 'sys_lucide');
UPDATE `sys_menu_items` SET `order` = '9' WHERE `set_name` = 'sys_footer' AND `module` = 'system' AND `name` = 'sounds' AND `order` = '8';
UPDATE `sys_menu_items` SET `order` = '10' WHERE `set_name` = 'sys_footer' AND `module` = 'system' AND `name` = 'edit_mode' AND `order` = '9';
UPDATE `sys_menu_items` SET `order` = '11' WHERE `set_name` = 'sys_footer' AND `module` = 'system' AND `name` = 'accessibility' AND `order` = '10';
INSERT INTO `sys_menu_items` (`parent_id`, `set_name`, `module`, `name`, `title_system`, `title`, `title_attr`, `info`, `link`, `onclick`, `target`, `area_label`, `icon`, `icon_only`, `addon`, `addon_cache`, `markers`, `submenu_object`, `submenu_popup`, `visible_for_levels`, `visibility_custom`, `hidden_on`, `hidden_on_cxt`, `hidden_on_pt`, `hidden_on_col`, `config_api`, `primary`, `collapsed`, `persistent`, `active`, `active_api`, `copyable`, `editable`, `order`) SELECT '0', 'sys_site_visitor', 'bx_contact', 'contact', '_bx_contact_menu_item_title_system_contact', '_bx_contact_menu_item_title_contact', '', '', 'page.php?i=contact', '', '', '', '', '0', '', '0', '', '', '0', '2147483647', '', '', '', '0', '0', '', '0', '0', '0', '1', '0', '1', '1', '3' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_site_visitor' AND `module` = 'bx_contact' AND `name` = 'contact');
