-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

CREATE TABLE IF NOT EXISTS `bx_inv_joins` (
  `invite_id` int(11) NOT NULL,
  `account_id` int(11) NOT NULL,
  `date_joined` int(11) NOT NULL,
  PRIMARY KEY (`invite_id`, `account_id`),
  KEY `account_id` (`account_id`),
  KEY `date_joined` (`date_joined`)
);

-- Only the latest registration for each code was stored before this change.
INSERT IGNORE INTO `bx_inv_joins` (`invite_id`, `account_id`, `date_joined`)
SELECT `id`, `joined_account_id`, COALESCE(`date_joined`, `date`) FROM `bx_inv_invites` WHERE `joined_account_id` > 0;
