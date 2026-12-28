-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable
-- Match the original disabled Home service only. Keep customizations and ambiguous copies.

SET @homeBlock = (SELECT IF(COUNT(*)=1, MIN(`id`), NULL) FROM `sys_pages_blocks` WHERE `module`='bx_podcasts' AND `object`='sys_home' AND BINARY `title`='_bx_podcasts_page_block_title_recent_entries');
SET @stockBlock = (SELECT `id` FROM `sys_pages_blocks` WHERE `id`=@homeBlock
    AND `cell_id`=1 AND `active`=0 AND `active_api`=0 AND `copyable`=0 AND `deletable`=1
    AND `type`='service' AND `designbox_id`=11 AND `visible_for_levels`=2147483647 AND BINARY `title_system`=''
    AND `tabs`=0 AND `async`=0 AND `cache_lifetime`=0 AND `text_updated`=0
    AND LENGTH(CONCAT(`description`,`icon`,`header_icon`,`class`,`submenu`,`hidden_on`,`title_hidden_on`,`bg_hidden_on`,`padding_hidden_on`,`padding_size`,`title_size`,`content_empty`,`text`,`help`,`config_api`))=0
    AND BINARY `content`='a:3:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:13:"browse_public";s:6:"params";a:2:{i:0;b:0;i:1;b:0;}}');
SET @serviceOrder = (SELECT COALESCE(MAX(`order`),0)+1 FROM `sys_pages_blocks` WHERE `object`='' AND `cell_id`=0);
UPDATE `sys_pages_blocks` h LEFT JOIN `sys_pages_blocks` s
    ON s.`module`=h.`module` AND s.`type`=h.`type` AND s.`copyable`=1 AND BINARY s.`content`=h.`content`
    SET h.`object`='', h.`cell_id`=0, h.`copyable`=1, h.`deletable`=0, h.`active`=1, h.`order`=@serviceOrder
    WHERE h.`id`=@stockBlock AND h.`active`=0 AND h.`active_api`=0 AND s.`id` IS NULL;

SET @homeBlock = (SELECT IF(COUNT(*)=1, MIN(`id`), NULL) FROM `sys_pages_blocks` WHERE `module`='bx_podcasts' AND `object`='sys_home' AND BINARY `title`='_bx_podcasts_page_block_title_updated_entries');
SET @stockBlock = (SELECT `id` FROM `sys_pages_blocks` WHERE `id`=@homeBlock
    AND `cell_id`=1 AND `active`=0 AND `active_api`=0 AND `copyable`=0 AND `deletable`=1
    AND `type`='service' AND `designbox_id`=11 AND `visible_for_levels`=2147483647 AND BINARY `title_system`=''
    AND `tabs`=0 AND `async`=0 AND `cache_lifetime`=0 AND `text_updated`=0
    AND LENGTH(CONCAT(`description`,`icon`,`header_icon`,`class`,`submenu`,`hidden_on`,`title_hidden_on`,`bg_hidden_on`,`padding_hidden_on`,`padding_size`,`title_size`,`content_empty`,`text`,`help`,`config_api`))=0
    AND BINARY `content`='a:3:{s:6:"module";s:11:"bx_podcasts";s:6:"method";s:14:"browse_updated";s:6:"params";a:2:{i:0;b:0;i:1;b:0;}}');
SET @serviceOrder = (SELECT COALESCE(MAX(`order`),0)+1 FROM `sys_pages_blocks` WHERE `object`='' AND `cell_id`=0);
UPDATE `sys_pages_blocks` h LEFT JOIN `sys_pages_blocks` s
    ON s.`module`=h.`module` AND s.`type`=h.`type` AND s.`copyable`=1 AND BINARY s.`content`=h.`content`
    SET h.`object`='', h.`cell_id`=0, h.`copyable`=1, h.`deletable`=0, h.`active`=1, h.`order`=@serviceOrder
    WHERE h.`id`=@stockBlock AND h.`active`=0 AND h.`active_api`=0 AND s.`id` IS NULL;
