SET @sName = 'bx_mapshow';

-- TABLES
DROP TABLE IF EXISTS `bx_mapshow_shares`;
DROP TABLE IF EXISTS `bx_mapshow_accounts`;

-- STUDIO WIDGET
DELETE FROM `tp`, `tw`, `twb`, `tpw`
USING `sys_std_pages` AS `tp` LEFT JOIN `sys_std_widgets` AS `tw` ON `tp`.`id` = `tw`.`page_id` LEFT JOIN `sys_std_widgets_bookmarks` AS `twb` ON `tw`.`id` = `twb`.`widget_id` LEFT JOIN `sys_std_pages_widgets` AS `tpw` ON `tw`.`id` = `tpw`.`widget_id`
WHERE  `tp`.`name` = @sName;
