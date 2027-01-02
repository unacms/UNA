SET @sName = 'bx_rooms';

CREATE TABLE IF NOT EXISTS `bx_rooms_listings` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `host` int unsigned NOT NULL,
    `room` varchar(64) NOT NULL,
    `listed` tinyint unsigned NOT NULL DEFAULT 0,
    `expires` int unsigned NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `host` (`host`),
    KEY `expires` (`expires`)
);

INSERT INTO `sys_std_pages`(`index`, `name`, `header`, `caption`, `icon`) VALUES (3, @sName, '_bx_rooms', '_bx_rooms', 'bx_rooms@modules/boonex/rooms/|std-icon.svg');

SET @iPageId = LAST_INSERT_ID();

INSERT INTO `sys_std_widgets` (`page_id`, `module`, `type`, `url`, `click`, `icon`, `caption`, `cnt_notices`, `cnt_actions`, `featured`)
VALUES(@iPageId, @sName, 'content', '{url_studio}module.php?name=bx_rooms', '', 'bx_rooms@modules/boonex/rooms/|std-icon.svg', '_bx_rooms', '', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:11:"get_actions";s:6:"params";a:0:{}s:5:"class";s:18:"TemplStudioModules";}', 0);

SET @iParentPageId = (SELECT `id` FROM `sys_std_pages` WHERE `name` = 'home');
SET @iParentPageOrder = (SELECT IFNULL(MAX(`order`), 0) + 1 FROM `sys_std_pages_widgets` WHERE `page_id` = @iParentPageId);

INSERT INTO `sys_std_pages_widgets` (`page_id`, `widget_id`, `order`) VALUES (@iParentPageId, LAST_INSERT_ID(), @iParentPageOrder);
