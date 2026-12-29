<?php defined('BX_DOL') or die('hack attempt');
// UNA-Migration-Min-System-Version: 15.0.0-RC5
// UNA-Migration-Scope: install

// Only widen the stock column. Leave custom definitions and larger types intact.
if (BxDolDb::getInstance()->getOne("SELECT 1 FROM information_schema.COLUMNS c
    JOIN information_schema.TABLES t ON t.TABLE_SCHEMA = c.TABLE_SCHEMA AND t.TABLE_NAME = c.TABLE_NAME
    WHERE c.TABLE_SCHEMA = DATABASE() AND c.TABLE_NAME = 'bx_podcasts_podcasts' AND c.COLUMN_NAME = 'text'
      AND c.DATA_TYPE = 'text' AND c.IS_NULLABLE = 'NO' AND c.COLUMN_DEFAULT IS NULL
      AND c.EXTRA = '' AND c.COLUMN_COMMENT = '' AND c.COLLATION_NAME = t.TABLE_COLLATION")) {
    BxDolMigrationsHelper::sql('ALTER TABLE `bx_podcasts_podcasts` MODIFY COLUMN `text` MEDIUMTEXT NOT NULL');
}
