-- PAGES: config_api


-- MENU: Site menu's Contact in the apps
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_site_visitor' AND `module`='bx_contact' AND `name`='contact';

-- MENU: the footer's Contact in the apps
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_footer' AND `module`='bx_contact' AND `name`='contact';

-- PAGES: active_api
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_contact_contact' AND `module`='bx_contact' AND `title_system`='' AND `title`='_bx_contact_page_block_title_form';
