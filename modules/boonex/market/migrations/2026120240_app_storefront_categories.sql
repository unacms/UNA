-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- Market: the storefront's Categories block in the apps, drawn as a menu as on the other tabs (#6713).
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_market_home' AND `module`='bx_market' AND `type`='menu' AND `content`='bx_market_categories';
UPDATE `sys_pages_blocks` SET `config_api`='{"use_as_menu": true}' WHERE `object`='bx_market_home' AND `module`='bx_market' AND `type`='menu' AND `content`='bx_market_categories';
