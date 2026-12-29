-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `category_id`, 'sys_location_map_zoom_auto', '_adm_stg_cpt_option_sys_location_map_zoom_auto', '', 'checkbox', '', '', '', 21
FROM `sys_options` WHERE `name` = 'sys_location_map_zoom_default'
  AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_location_map_zoom_auto');

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `category_id`, 'sys_location_map_zoom_country', '_adm_stg_cpt_option_sys_location_map_zoom_country', '5', 'digit', '', '', '', 22
FROM `sys_options` WHERE `name` = 'sys_location_map_zoom_default'
  AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_location_map_zoom_country');

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `category_id`, 'sys_location_map_zoom_state', '_adm_stg_cpt_option_sys_location_map_zoom_state', '7', 'digit', '', '', '', 23
FROM `sys_options` WHERE `name` = 'sys_location_map_zoom_default'
  AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_location_map_zoom_state');

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `category_id`, 'sys_location_map_zoom_city', '_adm_stg_cpt_option_sys_location_map_zoom_city', '11', 'digit', '', '', '', 24
FROM `sys_options` WHERE `name` = 'sys_location_map_zoom_default'
  AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_location_map_zoom_city');

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `category_id`, 'sys_location_map_zoom_zip', '_adm_stg_cpt_option_sys_location_map_zoom_zip', '13', 'digit', '', '', '', 25
FROM `sys_options` WHERE `name` = 'sys_location_map_zoom_default'
  AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_location_map_zoom_zip');

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `category_id`, 'sys_location_map_zoom_street', '_adm_stg_cpt_option_sys_location_map_zoom_street', '16', 'digit', '', '', '', 26
FROM `sys_options` WHERE `name` = 'sys_location_map_zoom_default'
  AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_location_map_zoom_street');
