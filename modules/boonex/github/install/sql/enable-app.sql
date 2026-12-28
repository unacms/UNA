UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `module`='bx_github' AND `object`='bx_github_settings' AND `title`='_bx_github_page_block_title_settings' AND `content`='a:2:{s:6:"module";s:9:"bx_github";s:6:"method";s:18:"get_block_settings";}';

UPDATE `sys_menu_items` SET `active_api`=1 WHERE `module`='bx_github' AND `set_name`='sys_account_settings' AND `name`='github-settings' AND `link`='page.php?i=github-settings';
