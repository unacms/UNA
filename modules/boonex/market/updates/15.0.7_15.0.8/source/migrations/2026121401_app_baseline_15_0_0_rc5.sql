-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- UNA-Migration-Baseline-Covers: 2026110930_rc4_market 2026110990_rc4_market_version 2026111206_empty_title_en 2026111207_empty_title_ru 2026111600_homepage_menu_apps 2026111911_email_layout_en 2026112079_english_grammar_en 2026112180_wording_system_en 2026112200_wording_modules_en 2026112581_add_icon 2026112590_search_bar_left 2026112595_search_tab_off 2026112630_unauthorized_purchase_template 2026112631_unauthorized_purchase_template_en 2026112710_module_title_en 2026120210_install_option_captions_en 2026120232_install_sentence_case_member_3 2026120240_app_storefront_categories 2026121145_install_payment_settings_link_en
-- 15.0.0-RC4 to 15.0.0-RC5: what the app SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_market_view_entry' AND `cover` = '1';
UPDATE `sys_pages_blocks` SET `config_api` = '{\"use_as_menu\": true}' WHERE `object` = 'bx_market_home' AND `module` = 'bx_market' AND `title_system` = '' AND `title` = '_bx_market_page_block_title_cats' AND `type` = 'menu' AND `content` = 'bx_market_categories' AND `config_api` = '';
UPDATE `sys_pages_blocks` SET `active_api` = '1' WHERE `object` = 'bx_market_home' AND `module` = 'bx_market' AND `title_system` = '' AND `title` = '_bx_market_page_block_title_cats' AND `type` = 'menu' AND `content` = 'bx_market_categories' AND `active_api` = '0';
UPDATE `sys_menu_items` SET `active_api` = '1' WHERE `set_name` = 'sys_homepage' AND `module` = 'bx_market' AND `name` = 'products-home' AND `active_api` = '0';
