-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: app
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_timeline_menu_item_share' AND `module`='bx_timeline' AND `name`='item-share-via'
  AND `title`='_bx_timeline_menu_item_title_item_share_via' AND `onclick`='oBxDolPage.share(this, ''{content_url_encoded}'')'
  AND `active`=1 AND `active_api`=0;
