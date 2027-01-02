-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

CREATE TABLE IF NOT EXISTS `sys_experiments` (
  `name` varchar(64) NOT NULL,
  `mode` enum('off','on','test') NOT NULL default 'off',
  `percent_b` tinyint unsigned NOT NULL default '50',
  PRIMARY KEY (`name`)
);

INSERT INTO `sys_std_pages` (`index`, `name`, `header`, `caption`, `icon`)
SELECT 3, 'experiments', '_adm_exp_title', '_adm_exp_title', 'wi-experiments.svg' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_std_pages` WHERE `name` = 'experiments');

SET @iExperiments = (SELECT `id` FROM `sys_std_pages` WHERE `name` = 'experiments');
INSERT INTO `sys_std_widgets` (`page_id`, `module`, `type`, `url`, `click`, `icon`, `caption`, `cnt_notices`, `cnt_actions`)
SELECT @iExperiments, 'system', 'configuration', '{url_studio}experiments.php', '', 'wi-experiments.svg', '_adm_exp_title', '', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:11:"get_actions";s:6:"params";a:0:{}s:5:"class";s:18:"TemplStudioModules";}' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_std_widgets` WHERE `page_id` = @iExperiments);

SET @iExperimentWidget = (SELECT MIN(`id`) FROM `sys_std_widgets` WHERE `page_id` = @iExperiments AND `module` = 'system');
SET @iLauncher = (SELECT `id` FROM `sys_std_pages` WHERE `name` = 'home');
SET @iNextPosition = (SELECT COALESCE(MAX(`order`), 0) + 1 FROM `sys_std_pages_widgets` WHERE `page_id` = @iLauncher);
INSERT INTO `sys_std_pages_widgets` (`page_id`, `widget_id`, `order`)
SELECT @iLauncher, @iExperimentWidget, @iNextPosition FROM DUAL
WHERE @iLauncher IS NOT NULL AND @iExperimentWidget IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM `sys_std_pages_widgets` WHERE `widget_id` = @iExperimentWidget);
