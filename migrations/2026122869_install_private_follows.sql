-- UNA-Migration-Scope: install
-- UNA-Migration-Min-System-Version: 15.0.0-RC5

CREATE TABLE IF NOT EXISTS `sys_profiles_conn_private_subscriptions` (
  `initiator` int(11) NOT NULL,
  `content` int(11) NOT NULL,
  `added` int(10) unsigned NOT NULL,
  PRIMARY KEY (`initiator`,`content`),
  KEY `content` (`content`)
);

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT c.`id`, 'sys_private_follows', '_sys_private_follows_setting', '_sys_private_follows_help', IF(EXISTS (SELECT 1 FROM `sys_modules` WHERE `name` = 'bx_anon_follow' AND `enabled` = 1), 'on', ''), 'checkbox', '', '', '', 41
FROM `sys_options_categories` c INNER JOIN `sys_options_types` t ON t.`id` = c.`type_id`
WHERE t.`name` = 'system' AND c.`name` = 'site_settings'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_private_follows');
