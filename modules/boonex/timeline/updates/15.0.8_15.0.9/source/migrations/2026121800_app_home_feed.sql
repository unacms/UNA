-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app

-- Only the complete original set can be replaced. A missing, moved, customized
-- or additional app source leaves the Home layout untouched.
SET @bx_timeline_home_count = (SELECT COUNT(*) FROM `sys_pages_blocks` WHERE `object`='sys_home' AND `module`='bx_timeline'
    AND (`active_api`=1 OR `title_system`='_bx_timeline_page_block_title_system_views_timeline'
        OR `title_system` IN ('_bx_timeline_page_block_title_system_view_home', '_bx_timeline_page_block_title_system_view_account',
            '_bx_timeline_page_block_title_system_view_hot', '_bx_timeline_page_block_title_system_view_feed_and_hot',
            '_bx_timeline_page_block_title_system_view_channels')));
SET @bx_timeline_home_combined = (SELECT COUNT(*) FROM `sys_pages_blocks`
    WHERE `object`='sys_home' AND `module`='bx_timeline' AND `cell_id`=3
    AND `type`='service' AND `visible_for_levels`=2147483644 AND `copyable`=0
    AND `config_api`='' AND `class`='' AND `submenu`='' AND `async`=0
    AND `description`='' AND `icon`='' AND `header_icon`='' AND `help`=''
    AND `title_hidden_on`='' AND `bg_hidden_on`='' AND `padding_hidden_on`=''
    AND `padding_size`='' AND `title_size`='' AND `cache_lifetime`=0
    AND `text`='' AND `content_empty`='' AND `text_updated`=0
    AND `order`=3 AND `title_system`='_bx_timeline_page_block_title_system_views_timeline'
    AND `title`='_bx_timeline_page_block_title_views_timeline'
    AND `designbox_id`=4 AND `tabs`=1 AND `active`=1 AND `active_api`=0
    AND `deletable`=0 AND `hidden_on`='' AND `content`='a:3:{s:6:"module";s:11:"bx_timeline";s:6:"method";s:24:"get_block_views_timeline";s:6:"params";a:1:{i:0;s:4:"feed";}}');
SET @bx_timeline_home_legacy = (SELECT COUNT(DISTINCT `title_system`) FROM `sys_pages_blocks`
    WHERE `object`='sys_home' AND `module`='bx_timeline' AND `cell_id`=3
    AND `type`='service' AND `visible_for_levels`=2147483644 AND `copyable`=0
    AND `config_api`='' AND `class`='' AND `submenu`='' AND `async`=0
    AND `description`='' AND `icon`='' AND `header_icon`='' AND `help`=''
    AND `title_hidden_on`='' AND `bg_hidden_on`='' AND `padding_hidden_on`=''
    AND `padding_size`='' AND `title_size`='' AND `cache_lifetime`=0
    AND `text`='' AND `content_empty`='' AND `text_updated`=0
    AND `active`=0 AND `active_api`=1 AND `order`=0 AND `designbox_id`=0
    AND `hidden_on`='0' AND `deletable`=1 AND `tabs`=0
    AND `title_system`=REPLACE(`title`, '_title_view_', '_title_system_view_')
    AND (SUBSTRING(`title`, CHAR_LENGTH('_bx_timeline_page_block_title_view_') + 1), `content`) IN (
        ('home', 'a:2:{s:6:"module";s:11:"bx_timeline";s:6:"method";s:19:"get_block_view_home";}'),
        ('account', 'a:2:{s:6:"module";s:11:"bx_timeline";s:6:"method";s:22:"get_block_view_account";}'),
        ('hot', 'a:2:{s:6:"module";s:11:"bx_timeline";s:6:"method";s:18:"get_block_view_hot";}'),
        ('feed_and_hot', 'a:2:{s:6:"module";s:11:"bx_timeline";s:6:"method";s:27:"get_block_view_feed_and_hot";}'),
        ('channels', 'a:2:{s:6:"module";s:11:"bx_timeline";s:6:"method";s:23:"get_block_view_channels";}')
    ) AND LEFT(`title`, CHAR_LENGTH('_bx_timeline_page_block_title_view_'))='_bx_timeline_page_block_title_view_');

-- Change only app visibility in a single update. Retain the old rows for Studio.
UPDATE `sys_pages_blocks` SET `active_api`=`active`
WHERE @bx_timeline_home_count=6 AND @bx_timeline_home_combined=1 AND @bx_timeline_home_legacy=5
    AND `object`='sys_home' AND `module`='bx_timeline'
    AND (`active_api`=1 OR `title_system`='_bx_timeline_page_block_title_system_views_timeline'
        OR `title_system` IN ('_bx_timeline_page_block_title_system_view_home', '_bx_timeline_page_block_title_system_view_account',
            '_bx_timeline_page_block_title_system_view_hot', '_bx_timeline_page_block_title_system_view_feed_and_hot',
            '_bx_timeline_page_block_title_system_view_channels'));
