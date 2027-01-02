CREATE TABLE IF NOT EXISTS `bx_passkeys_credentials` (
    `account_id` int unsigned NOT NULL,
    `credential_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `record` mediumtext NOT NULL,
    `password_changed` int unsigned NOT NULL,
    `revision` int unsigned NOT NULL DEFAULT 1,
    PRIMARY KEY (`account_id`),
    UNIQUE KEY `credential_hash` (`credential_hash`)
);
