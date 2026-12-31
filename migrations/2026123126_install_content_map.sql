-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
-- Offer the block in Studio without placing it on any page.
SET @iBlockOrder = (SELECT COALESCE(MAX(`order`), 0) FROM `sys_pages_blocks` WHERE `object` = '' AND `cell_id` = 0);
INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `tabs`, `async`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT '', 0, 'system', '_sys_page_block_title_content_map', '_sys_page_block_title_content_map', 11, 0, 1, 2147483647, 'service', '{"module":"system","method":"content_map","class":"TemplServiceMetatags","ignore_cache":true}', 0, 1, 1, @iBlockOrder + 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = '' AND `module` = 'system' AND `title_system` = '_sys_page_block_title_content_map');
