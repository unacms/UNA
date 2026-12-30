-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
--
-- Which AI assistant added a message, a task or a comment in its person's name (BxDolAgentMark), and the
-- assistants of the account in account settings > Connectors.

-- AI assistants connected over MCP (BxDolAgentMark), one for each connection of an account.
-- ref: `token:<sys_api_tokens id>` or `oauth:<client id>`, NULL once it is disconnected (its marks keep the name);
-- public: whether others see its marks, on what it adds from then on.
CREATE TABLE IF NOT EXISTS `sys_agents_clients` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `account_id` int(11) NOT NULL,
  `ref` varchar(128) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `public` tinyint(4) NOT NULL DEFAULT '0',
  `added` int(10) unsigned NOT NULL,
  `last_used` int(10) unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `account_ref` (`account_id`, `ref`)
);

-- What the assistants added: object is the record's table (`bx_tasks_tasks`, `bx_tasks_cmts`, `bx_messenger_jots`),
-- public is the assistant's choice when it was added.
CREATE TABLE IF NOT EXISTS `sys_agents_marks` (
  `object` varchar(64) NOT NULL,
  `object_id` int(10) unsigned NOT NULL,
  `client_id` int(11) NOT NULL,
  `public` tinyint(4) NOT NULL DEFAULT '0',
  `added` int(10) unsigned NOT NULL,
  PRIMARY KEY (`object`, `object_id`),
  KEY `client_id` (`client_id`)
);

INSERT INTO `sys_objects_grid` (`object`, `source_type`, `source`, `table`, `field_id`, `field_order`, `field_active`, `paginate_url`, `paginate_per_page`, `paginate_simple`, `paginate_get_start`, `paginate_get_per_page`, `filter_fields`, `filter_fields_translatable`, `filter_mode`, `sorting_fields`, `sorting_fields_translatable`, `visible_for_levels`, `responsive`, `override_class_name`, `override_class_file`)
SELECT 'sys_grid_agents_clients', 'Sql', 'SELECT `id`, `name`, `public`, `last_used` FROM `sys_agents_clients` WHERE `account_id` = {account_id} AND `ref` IS NOT NULL ', 'sys_agents_clients', 'id', '', 'public', '', 20, NULL, 'start', '', '', '', 'auto', '', '', 2147483646, 1, 'BxDolGridAgentsClients', '' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_grid` WHERE `object` = 'sys_grid_agents_clients');

INSERT INTO `sys_grid_fields` (`object`, `name`, `title`, `width`, `params`, `hidden_on`, `order`)
SELECT 'sys_grid_agents_clients', 'name', '_sys_agents_clients_txt_name', '40%', '', '', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_grid_fields` WHERE `object` = 'sys_grid_agents_clients' AND `name` = 'name');

INSERT INTO `sys_grid_fields` (`object`, `name`, `title`, `width`, `params`, `hidden_on`, `order`)
SELECT 'sys_grid_agents_clients', 'switcher', '_sys_agents_clients_txt_public', '20%', '', '', 2 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_grid_fields` WHERE `object` = 'sys_grid_agents_clients' AND `name` = 'switcher');

INSERT INTO `sys_grid_fields` (`object`, `name`, `title`, `width`, `params`, `hidden_on`, `order`)
SELECT 'sys_grid_agents_clients', 'last_used', '_sys_api_tokens_txt_last_used', '25%', '', '1', 3 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_grid_fields` WHERE `object` = 'sys_grid_agents_clients' AND `name` = 'last_used');

INSERT INTO `sys_grid_fields` (`object`, `name`, `title`, `width`, `params`, `hidden_on`, `order`)
SELECT 'sys_grid_agents_clients', 'actions', '', '15%', '', '', 4 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_grid_fields` WHERE `object` = 'sys_grid_agents_clients' AND `name` = 'actions');

INSERT INTO `sys_grid_actions` (`object`, `type`, `name`, `title`, `icon`, `icon_only`, `confirm`, `order`)
SELECT 'sys_grid_agents_clients', 'single', 'edit', '_sys_agents_clients_btn_edit', 'pencil', 1, 0, 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_grid_actions` WHERE `object` = 'sys_grid_agents_clients' AND `type` = 'single' AND `name` = 'edit');
