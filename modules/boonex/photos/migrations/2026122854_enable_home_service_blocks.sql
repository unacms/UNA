-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable
-- Match the original disabled Home service only. Keep customizations and ambiguous copies.

SET @homeBlock = (SELECT IF(COUNT(*)=1, MIN(`id`), NULL) FROM `sys_pages_blocks` WHERE `module`='bx_photos' AND `object`='sys_home' AND BINARY `title`='_bx_photos_page_block_title_recent_entries');
SET @stockBlock = (SELECT `id` FROM `sys_pages_blocks` WHERE `id`=@homeBlock
    AND `cell_id`=1 AND `active`=0 AND `active_api`=0 AND `copyable`=0 AND `deletable`=1
    AND `type`='service' AND `designbox_id`=11 AND `visible_for_levels`=2147483647 AND BINARY `title_system`=''
    AND `tabs`=0 AND `async`=0 AND `cache_lifetime`=0 AND `text_updated`=0
    AND LENGTH(CONCAT(`description`,`icon`,`header_icon`,`class`,`submenu`,`hidden_on`,`title_hidden_on`,`bg_hidden_on`,`padding_hidden_on`,`padding_size`,`title_size`,`content_empty`,`text`,`help`,`config_api`))=0
    AND BINARY `content`='a:3:{s:6:"module";s:9:"bx_photos";s:6:"method";s:13:"browse_public";s:6:"params";a:2:{i:0;b:0;i:1;b:0;}}');
-- The exact same service is already in the block picker on a stock site.
DELETE h FROM `sys_pages_blocks` h INNER JOIN `sys_pages_blocks` s
    ON s.`module`=h.`module` AND s.`object`='sys_explore' AND s.`type`=h.`type` AND s.`copyable`=1
    AND s.`title`=h.`title` AND s.`title_system`=h.`title_system` AND BINARY s.`content`=h.`content`
    AND s.`visible_for_levels`=h.`visible_for_levels` AND s.`designbox_id`=h.`designbox_id`
    WHERE h.`id`=@stockBlock AND h.`active`=0 AND h.`active_api`=0;
