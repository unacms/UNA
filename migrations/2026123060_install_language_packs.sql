-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
CREATE TABLE IF NOT EXISTS `sys_std_language_packs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `account_id` int unsigned NOT NULL,
  `code` varchar(5) NOT NULL,
  `title` varchar(100) NOT NULL,
  `flag` varchar(2) NOT NULL,
  `direction` enum('LTR','RTL') NOT NULL DEFAULT 'LTR',
  PRIMARY KEY (`id`),
  UNIQUE KEY `owner_code` (`account_id`, `code`)
);

CREATE TABLE IF NOT EXISTS `sys_std_language_pack_strings` (
  `pack_id` int unsigned NOT NULL,
  `module` varchar(32) NOT NULL,
  `lang_key` varbinary(512) NOT NULL,
  `translation` mediumtext NOT NULL,
  PRIMARY KEY (`pack_id`, `module`, `lang_key`)
);
