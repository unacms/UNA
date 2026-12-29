-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- UNA-Migration-Baseline-Covers: 2026112077_naming_defects_en
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_menu_items` SET `order` = '9' WHERE `set_name` = 'sys_account_notifications' AND `module` = 'bx_attendant' AND `name` = 'notifications-attendant' AND `order` = '9999';
