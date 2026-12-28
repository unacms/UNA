-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- UNA-Migration-Baseline-Covers: 2026111600_homepage_menu_apps 2026120220_install_leftover_words_en
-- 15.0.0-RC4 to 15.0.0-RC5: what the app SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_menu_items` SET `order` = '32' WHERE `set_name` = 'sys_site' AND `module` = 'bx_wiki' AND `name` = 'wiki-home' AND `order` = '31';
UPDATE `sys_menu_items` SET `active_api` = '1' WHERE `set_name` = 'sys_homepage' AND `module` = 'bx_wiki' AND `name` = 'wiki-home' AND `active_api` = '0';
UPDATE `sys_menu_items` SET `order` = '27' WHERE `set_name` = 'sys_homepage' AND `module` = 'bx_wiki' AND `name` = 'wiki-home' AND `order` = '26';
