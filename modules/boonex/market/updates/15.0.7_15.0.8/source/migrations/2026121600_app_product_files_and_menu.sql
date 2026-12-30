-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- The product's files and its actions menu in the apps.

UPDATE `sys_pages_blocks` SET `active_api`=1
WHERE `object`='bx_market_download_entry' AND `module`='bx_market' AND `title`='_bx_market_page_block_title_download_entry' AND `active_api`=0;

UPDATE `sys_menu_items` SET `active_api`=1
WHERE `set_name`='bx_market_view' AND `module`='bx_market' AND `active_api`=0
  AND `name` IN ('download', 'add-to-cart', 'subscribe');

UPDATE `sys_menu_items` SET `active_api`=1
WHERE `set_name`='bx_market_view_more' AND `module`='bx_market' AND `active_api`=0
  AND `name` IN ('edit-product', 'delete-product');

UPDATE `sys_menu_items` SET `active_api`=1
WHERE `set_name`='bx_market_view_actions' AND `module`='bx_market' AND `active_api`=0
  AND `name` IN ('download', 'add-to-cart', 'subscribe', 'edit-product', 'delete-product', 'view', 'reaction', 'score', 'favorite', 'feature', 'report');
