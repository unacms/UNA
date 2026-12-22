-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- Match the old Home defaults only. Leave moved blocks and custom app configurations alone.
UPDATE `sys_pages_blocks` SET `active_api`=`active` WHERE `object`='sys_home' AND `module`='system' AND `title_system`='_sys_page_block_title_sys_recom_subscriptions'
  AND `cell_id`=4 AND `active`=0 AND `active_api`=1
  AND `visible_for_levels`=2147483644 AND `config_api`='{\r\n\"content_type\": \"browse_simple\", \r\n\"header_more_url\": \"/follow-suggestions\", \r\n\"header_more_text\": \"View All\"\r\n}';
