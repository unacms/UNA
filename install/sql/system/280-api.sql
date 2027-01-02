
-- --------------------------------------------------------

CREATE TABLE `sys_api_keys` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `key` varchar(48) NOT NULL,
  `order` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `key` (`key`)
);

CREATE TABLE `sys_api_origins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `url` varchar(255) NOT NULL,
  `order` int(11) NOT NULL,
  PRIMARY KEY (`id`)
);

-- API v2 Idempotency-Key (BxDolApiV2Idempotency): the first answer to a signed-in write, replayed for a day.
-- scope: sha256 of the credential; fingerprint: sha256 of the request; status NULL while it runs.
CREATE TABLE `sys_api_idempotency` (
  `scope` binary(32) NOT NULL,
  `key` varchar(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `fingerprint` binary(32) NOT NULL,
  `status` smallint(5) unsigned DEFAULT NULL,
  `headers` text,
  `body` mediumblob,
  `added` int(10) unsigned NOT NULL,
  PRIMARY KEY (`scope`, `key`),
  KEY `added` (`added`)
);

-- API v2 rate limits (BxDolApiV2RateLimit): the requests of a subject counted in a bucket's current window.
-- subject: a keyed sha256 of the profile or of a guest's address; started: when the window began; hits stops one above the limit.
CREATE TABLE `sys_api_rate_limits` (
  `subject` binary(32) NOT NULL,
  `bucket` varchar(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `started` int(10) unsigned NOT NULL,
  `hits` int(10) unsigned NOT NULL,
  PRIMARY KEY (`subject`, `bucket`),
  KEY `started` (`started`)
);

-- Personal access tokens (BxDolApiTokens): keys an account makes for itself, for API v2 and the MCP server (/api/mcp).
-- A request with one acts as the account's current profile, or as profile_id when it is set (a token pinned to one profile).
-- hash: sha256 of the token, which is shown once and never kept;
-- hint: its last characters, to tell tokens apart; expires: 0 for never; last_used: updated at most once a minute.
CREATE TABLE `sys_api_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `account_id` int(11) NOT NULL,
  `profile_id` int(11) NOT NULL DEFAULT '0',
  `title` varchar(255) NOT NULL,
  `hash` binary(32) NOT NULL,
  `hint` varchar(8) NOT NULL DEFAULT '',
  `added` int(10) unsigned NOT NULL,
  `expires` int(10) unsigned NOT NULL DEFAULT '0',
  `last_used` int(10) unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `hash` (`hash`),
  KEY `account_id` (`account_id`)
);
