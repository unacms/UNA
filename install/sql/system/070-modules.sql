
-- -------------------------------------------------------


CREATE TABLE `sys_modules` (
  `id` int(11) unsigned NOT NULL auto_increment,
  `type` varchar(16) NOT NULL default 'module',
  `subtypes` int(11) unsigned NOT NULL default '0',
  `name` varchar(32) NOT NULL default '',
  `title` varchar(255) NOT NULL default '',
  `note` varchar(255) NOT NULL default '',
  `vendor` varchar(64) NOT NULL default '',
  `version` varchar(32) NOT NULL default '',
  `help_url` varchar(128) NOT NULL default '',
  `path` varchar(255) NOT NULL default '',  
  `uri` varchar(32) NOT NULL default '',
  `class_prefix` varchar(32) NOT NULL default '',
  `db_prefix` varchar(32) NOT NULL default '',
  `lang_category` varchar(64) NOT NULL default '',
  `dependencies` varchar(255) NOT NULL default '',
  `date` int(11) unsigned NOT NULL default '0',
  `enabled` tinyint(1) NOT NULL default '0',
  `pending_uninstall` tinyint(4) NOT NULL,
  `sync_app` tinyint(1) NOT NULL default '1',
  `deprecated` tinyint(1) NOT NULL default '0',
  `replaced_by` varchar(32) NOT NULL default '',
  `preview` tinyint(1) NOT NULL default '0',
  `hash` varchar(32) NOT NULL default '',
  `updated` int(11) unsigned NOT NULL default '0',
  PRIMARY KEY  (`id`),
  UNIQUE KEY `name` (`name`),
  UNIQUE KEY `path` (`path`(191)),
  UNIQUE KEY `uri` (`uri`),
  UNIQUE KEY `class_prefix` (`class_prefix`),
  UNIQUE KEY `db_prefix` (`db_prefix`)
);

INSERT INTO `sys_modules` (`type`, `name`, `title`, `vendor`, `version`, `path`, `uri`, `class_prefix`, `db_prefix`, `lang_category`, `dependencies`, `date`, `enabled`) VALUES
('module', 'system', 'System', 'UNA INC', '', 'system/', 'system', 'Bx', 'sys_', 'System', '', UNIX_TIMESTAMP(), 1);


CREATE TABLE `sys_modules_file_tracks` (
  `id` int(11) unsigned NOT NULL auto_increment,
  `module_id` int(11) unsigned NOT NULL default '0',
  `file` varchar(255) NOT NULL default '',
  `hash` varchar(64) NOT NULL default '',  
  PRIMARY KEY  (`id`)
);


CREATE TABLE `sys_modules_relations` (
  `id` int(11) unsigned NOT NULL auto_increment,
  `module` varchar(32) NOT NULL default '',
  `on_install` varchar(255) NOT NULL default '',
  `on_uninstall` varchar(255) NOT NULL default '',
  `on_enable` varchar(255) NOT NULL default '',
  `on_disable` varchar(255) NOT NULL default '',
  PRIMARY KEY  (`id`)
);

-- Database migrations applied to this site (BxDolMigrations). InnoDB, so a migration and its
-- record commit together where its tables allow.
CREATE TABLE `sys_migrations` (
  `module` varchar(32) NOT NULL default '',
  `id` varchar(128) NOT NULL,
  `scope` varchar(16) NOT NULL default '',
  `type` varchar(8) NOT NULL default '',
  `checksum` char(64) NOT NULL default '',
  `status` varchar(16) NOT NULL default '',
  `applied` int(11) unsigned NOT NULL default '0',
  `attempted` int(11) unsigned NOT NULL default '0',
  `error` text NOT NULL,
  PRIMARY KEY (`module`, `id`)
);
