-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- Members' home: the apps show the site's left block (Profile stats: the member's picture, name, membership and menu)
-- in place of the apps-only "Profile menu (apps)" block, so Studio > Pages sets one block for both. Profile stats goes to
-- the apps as one `profile_menu` item, the type older apps already draw. Only where the site still shows Profile stats
-- in the left column; elsewhere the apps keep the block they have.
SET @iHomeProfileStats = (SELECT `id` FROM `sys_pages_blocks` WHERE `object` = 'sys_home' AND `module` = 'system' AND `cell_id` = 2 AND `active` = 1 AND `title` = '_sys_page_block_title_profile_stats' ORDER BY `order` LIMIT 1);

UPDATE `sys_pages_blocks` SET `active_api` = 0
WHERE `object` = 'sys_home' AND `module` = 'system' AND `title_system` = '_sys_page_block_title_system_profile_menu_apps' AND `active_api` = 1
    AND @iHomeProfileStats IS NOT NULL;

UPDATE `sys_pages_blocks` SET `active_api` = 1 WHERE `id` = @iHomeProfileStats AND `active_api` = 0;

-- Its markup on the site has its own padding (profile_stats.html), so its design box has none; the apps pad the block.
UPDATE `sys_pages_blocks` SET `config_api` = '{"designbox": {"bg": true, "padding": true, "title": false}}' WHERE `id` = @iHomeProfileStats AND `config_api` = '';
