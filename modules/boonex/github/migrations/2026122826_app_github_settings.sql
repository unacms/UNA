-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app

UPDATE `sys_pages_blocks` SET `active_api`=1
WHERE `module`='bx_github' AND `object`='bx_github_settings' AND `title`='_bx_github_page_block_title_settings'
    AND `active`=1 AND `active_api`=0 AND `content`='a:2:{s:6:"module";s:9:"bx_github";s:6:"method";s:18:"get_block_settings";}';

UPDATE `sys_menu_items` SET `active_api`=1
WHERE `module`='bx_github' AND `set_name`='sys_account_settings' AND `name`='github-settings' AND `active`=1 AND `active_api`=0 AND `link`='page.php?i=github-settings';
