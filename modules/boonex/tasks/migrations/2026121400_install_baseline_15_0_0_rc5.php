<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC4
 * UNA-Migration-Scope: install
 * UNA-Migration-Baseline-Covers: 2026110900_label_changes_en 2026110930_rc4_tasks 2026110931_rc4_tasks_en 2026110940_budget_track_context 2026110990_rc4_tasks_version 2026111000_time_billable 2026111001_time_summary_blocks 2026111002_time_billable_en 2026111003_time_billable_column 2026111004_time_edit_context_administration 2026111005_time_edit_site_grids 2026111206_empty_title_en 2026111207_empty_title_ru 2026111208_time_logged_billed 2026111209_time_billed_grids_pages 2026111210_timer_stopped_notification 2026111211_time_logged_billed_en 2026112077_naming_defects_en 2026112079_english_grammar_en 2026112172_context_wording_en 2026112200_wording_modules_en 2026112600_task_numbers 2026112601_task_numbers_settings 2026112602_task_numbers_existing 2026112603_task_numbers_en 2026112630_pre_values_context_key 2026113000_board_claims 2026113001_board_dependencies_meta 2026120210_install_option_captions_en 2026120231_install_sentence_case_member_2 2026120810_install_strings_since_rc4_en 2026121180_install_budget_points_schema 2026121181_install_budget_points_forms 2026121182_enable_budget_points_rates 2026121183_app_budget_rates_block 2026121184_install_home_empty_en 2026121300_install_timer_transactions
 *
 * 15.0.0-RC4 to 15.0.0-RC5: what the install SQL of the two releases differs in, written by scripts/release/fold.php.
 */

BxDolMigrationsHelper::sql('ALTER TABLE `bx_tasks_tasks` MODIFY `due_date` int(11) NOT NULL DEFAULT 0;');
BxDolMigrationsHelper::sql('ALTER TABLE `bx_tasks_tasks` MODIFY `tasks_list` int(11) NOT NULL DEFAULT 0;');
BxDolMigrationsHelper::addColumn('bx_tasks_tasks', 'number', 'int(11) NOT NULL DEFAULT 0 AFTER `gh_issue_url`');
BxDolMigrationsHelper::addColumn('bx_tasks_tasks', 'number_context_id', 'int(11) NOT NULL DEFAULT 0 AFTER `number`');
BxDolMigrationsHelper::addColumn('bx_tasks_tasks', 'claimed_by', 'int(11) NOT NULL DEFAULT 0 AFTER `number_context_id`');
BxDolMigrationsHelper::addColumn('bx_tasks_tasks', 'lease_until', 'int(11) NOT NULL DEFAULT 0 AFTER `claimed_by`');
BxDolMigrationsHelper::addIndex('bx_tasks_tasks', 'claimed_by', array (
  0 => 'claimed_by',
), '');
BxDolMigrationsHelper::addIndex('bx_tasks_tasks', 'number', array (
  0 => 'number_context_id',
  1 => 'number',
), '');
BxDolMigrationsHelper::addColumn('bx_tasks_contexts', 'prefix', 'varchar(16) NOT NULL DEFAULT \'\' AFTER `gh_repository`');
BxDolMigrationsHelper::addColumn('bx_tasks_contexts', 'last_number', 'int(11) NOT NULL DEFAULT 0 AFTER `prefix`');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_tasks_prefixes` (
  `prefix` varchar(16) NOT NULL,
  `context_id` int(11) NOT NULL DEFAULT 0,
  `added` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`prefix`),
  KEY `context_id` (`context_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_tasks_former_links` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `page_uri` varchar(255) NOT NULL,
  `uri` varchar(50) NOT NULL,
  `content_id` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `page_uri` (`page_uri`(109),`uri`),
  KEY `content_id` (`content_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_tasks_dependencies` (
  `task_id` int(11) NOT NULL,
  `depends_on` int(11) NOT NULL,
  `added` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`task_id`,`depends_on`),
  KEY `depends_on` (`depends_on`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_tasks_task_meta` (
  `task_id` int(11) NOT NULL,
  `name` varchar(64) NOT NULL,
  `value` varchar(255) NOT NULL DEFAULT \'\',
  `changed` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`task_id`,`name`),
  KEY `name_value` (`name`,`value`(100))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::dropIndex('bx_tasks_pre_values', 'list_value');
BxDolMigrationsHelper::addIndex('bx_tasks_pre_values', 'list_value', array (
  0 => 'context_id',
  1 => 'list',
  2 => 'value(191)',
), 'UNIQUE');
BxDolMigrationsHelper::addColumn('bx_tasks_time_track', 'value_original', 'int(11) NOT NULL DEFAULT 0 AFTER `value_date`');
BxDolMigrationsHelper::addColumn('bx_tasks_time_track', 'value_billed', 'int(11) NULL DEFAULT NULL AFTER `value_original`');
BxDolMigrationsHelper::addColumn('bx_tasks_time_track', 'by_timer', 'tinyint(4) NOT NULL DEFAULT 0 AFTER `value_billed`');
BxDolMigrationsHelper::addColumn('bx_tasks_time_track', 'points', 'float NOT NULL DEFAULT 0 AFTER `text`');
BxDolMigrationsHelper::addColumn('bx_tasks_budget', 'points_total', 'float NOT NULL DEFAULT 0 AFTER `value_spent`');
BxDolMigrationsHelper::addColumn('bx_tasks_budget', 'points_spent', 'float NOT NULL DEFAULT 0 AFTER `points_total`');
BxDolMigrationsHelper::addColumn('bx_tasks_budget_track', 'points', 'float NOT NULL DEFAULT 0 AFTER `value`');
BxDolMigrationsHelper::addIndex('bx_tasks_budget_track', 'context_id', array (
  0 => 'context_id',
  1 => 'id',
), '');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_tasks_budget_usage_rates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `context_id` int(11) NOT NULL DEFAULT 0,
  `profile_id` int(11) NOT NULL DEFAULT 0,
  `rate` float NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `performer` (`context_id`,`profile_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');

// 2026110940_budget_track_context
$mixedResult = (static function () {
    BxDolMigrationsHelper::addIndex('bx_tasks_budget_track', 'context_id', ['context_id', 'id']);
})();
if (is_callable($mixedResult))
    $mixedResult = $mixedResult();
if ($mixedResult === false)
    throw new RuntimeException('2026110940_budget_track_context returned false');

// 2026111003_time_billable_column
$mixedResult = (static function () {
    $oDb = BxDolDb::getInstance();
    if($oDb->isFieldExists('bx_tasks_time_track', 'billable'))
        return true;

    return $oDb->query("ALTER TABLE `bx_tasks_time_track` ADD `billable` tinyint(4) NOT NULL default '1' AFTER `value_date`") !== false;
})();
if (is_callable($mixedResult))
    $mixedResult = $mixedResult();
if ($mixedResult === false)
    throw new RuntimeException('2026111003_time_billable_column returned false');

// 2026111208_time_logged_billed
$mixedResult = (static function () {
    BxDolMigrationsHelper::addColumn('bx_tasks_time_track', 'value_original', "int(11) NOT NULL default '0' AFTER `value`");
    BxDolMigrationsHelper::addColumn('bx_tasks_time_track', 'value_billed', "int(11) default NULL AFTER `value_original`");
    BxDolMigrationsHelper::addColumn('bx_tasks_time_track', 'by_timer', "tinyint(4) NOT NULL default '0' AFTER `value_billed`");

    $oDb = BxDolDb::getInstance();

    //--- Entries made before this were never changed, so what they have is the time as first logged.
    $oDb->query("UPDATE `bx_tasks_time_track` SET `value_original` = `value` WHERE `value_original` = 0 AND `value` <> 0");

    if($oDb->isFieldExists('bx_tasks_time_track', 'billable')) {
        //--- The budget is spent by Billed time now, but a non-billable entry spent its Logged time: give that back
        //--- to the budget of the task's context (allow_view_to < 0) before it is billed for nothing.
        $oDb->query("UPDATE `bx_tasks_budget` AS `b` INNER JOIN (
                SELECT -`t`.`allow_view_to` AS `context_id`, SUM(`tt`.`value`) AS `spent`
                FROM `bx_tasks_time_track` AS `tt` INNER JOIN `bx_tasks_tasks` AS `t` ON `t`.`id` = `tt`.`object_id`
                WHERE `tt`.`billable` = 0 AND `tt`.`value_billed` IS NULL AND `t`.`allow_view_to` < 0
                GROUP BY `t`.`allow_view_to`
            ) AS `n` ON `n`.`context_id` = `b`.`context_id`
            SET `b`.`value_spent` = `b`.`value_spent` - `n`.`spent`");

        $oDb->query("UPDATE `bx_tasks_time_track` SET `value_billed` = 0 WHERE `billable` = 0 AND `value_billed` IS NULL");
        $oDb->query("ALTER TABLE `bx_tasks_time_track` DROP COLUMN `billable`");
    }

    return true;
})();
if (is_callable($mixedResult))
    $mixedResult = $mixedResult();
if ($mixedResult === false)
    throw new RuntimeException('2026111208_time_logged_billed returned false');

// 2026112600_task_numbers
$mixedResult = (static function () {
    BxDolMigrationsHelper::addColumn('bx_tasks_tasks', 'number', "int(11) NOT NULL default '0' AFTER `gh_issue_url`");
    BxDolMigrationsHelper::addColumn('bx_tasks_tasks', 'number_context_id', "int(11) NOT NULL default '0' AFTER `number`");
    BxDolMigrationsHelper::addIndex('bx_tasks_tasks', 'number', ['number_context_id', 'number']);

    BxDolMigrationsHelper::addColumn('bx_tasks_contexts', 'prefix', "varchar(16) NOT NULL DEFAULT '' AFTER `gh_repository`");
    BxDolMigrationsHelper::addColumn('bx_tasks_contexts', 'last_number', "int(11) NOT NULL DEFAULT '0' AFTER `prefix`");

    BxDolDb::getInstance()->query("CREATE TABLE IF NOT EXISTS `bx_tasks_prefixes` (
      `prefix` varchar(16) NOT NULL,
      `context_id` int(11) NOT NULL DEFAULT '0',
      `added` int(11) NOT NULL DEFAULT '0',
      PRIMARY KEY (`prefix`),
      KEY `context_id` (`context_id`)
    )");

    BxDolDb::getInstance()->query("CREATE TABLE IF NOT EXISTS `bx_tasks_former_links` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `page_uri` varchar(255) NOT NULL,
      `uri` varchar(50) NOT NULL,
      `content_id` int(11) NOT NULL DEFAULT '0',
      PRIMARY KEY (`id`),
      UNIQUE KEY `page_uri` (`page_uri`(109),`uri`),
      KEY `content_id` (`content_id`)
    )");
})();
if (is_callable($mixedResult))
    $mixedResult = $mixedResult();
if ($mixedResult === false)
    throw new RuntimeException('2026112600_task_numbers returned false');

// 2026112630_pre_values_context_key
$mixedResult = (static function () {
    $oDb = BxDolDb::getInstance();

    $bWithContext = (int)$oDb->getOne("SELECT COUNT(*) FROM `information_schema`.`STATISTICS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'bx_tasks_pre_values' AND `INDEX_NAME` = 'list_value' AND `COLUMN_NAME` = 'context_id'") > 0;
    if (!$bWithContext) {
        // One statement, so a failed rebuild cannot leave the table without the key.
        if ($oDb->isIndexExists('bx_tasks_pre_values', 'list_value')) {
            $oDb->query("ALTER TABLE `bx_tasks_pre_values` DROP INDEX `list_value`, ADD UNIQUE KEY `list_value` (`context_id`, `list`, `value`(191))");
        } else {
            $oDb->query("ALTER TABLE `bx_tasks_pre_values` ADD UNIQUE KEY `list_value` (`context_id`, `list`, `value`(191))");
        }
    }
})();
if (is_callable($mixedResult))
    $mixedResult = $mixedResult();
if ($mixedResult === false)
    throw new RuntimeException('2026112630_pre_values_context_key returned false');

// 2026113000_board_claims
$mixedResult = (static function () {
    $oDb = BxDolDb::getInstance();
    if(!$oDb->isFieldExists('bx_tasks_tasks', 'claimed_by') && $oDb->query("ALTER TABLE `bx_tasks_tasks` ADD `claimed_by` int(11) NOT NULL default '0' AFTER `number_context_id`") === false)
        return false;
    if(!$oDb->isFieldExists('bx_tasks_tasks', 'lease_until') && $oDb->query("ALTER TABLE `bx_tasks_tasks` ADD `lease_until` int(11) NOT NULL default '0' AFTER `claimed_by`") === false)
        return false;
    if(!$oDb->getOne("SELECT COUNT(*) FROM `information_schema`.`STATISTICS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'bx_tasks_tasks' AND `INDEX_NAME` = 'claimed_by'") && $oDb->query("ALTER TABLE `bx_tasks_tasks` ADD KEY `claimed_by` (`claimed_by`)") === false)
        return false;

    return true;
})();
if (is_callable($mixedResult))
    $mixedResult = $mixedResult();
if ($mixedResult === false)
    throw new RuntimeException('2026113000_board_claims returned false');

// 2026121180_install_budget_points_schema
$mixedResult = (static function () {
    $oDb = BxDolDb::getInstance();

    if($oDb->query("CREATE TABLE IF NOT EXISTS `bx_tasks_budget_usage_rates` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `context_id` int(11) NOT NULL default '0',
      `profile_id` int(11) NOT NULL default '0',
      `rate` float NOT NULL default '1',
      PRIMARY KEY (`id`),
      UNIQUE KEY `performer` (`context_id`, `profile_id`)
    )") === false)
        return false;

    $aColumns = [
        ['bx_tasks_time_track', 'points', "float NOT NULL default '0' AFTER `text`"],
        ['bx_tasks_budget', 'points_total', "float NOT NULL default '0' AFTER `value_spent`"],
        ['bx_tasks_budget', 'points_spent', "float NOT NULL default '0' AFTER `points_total`"],
        ['bx_tasks_budget_track', 'points', "float NOT NULL default '0' AFTER `value`"],
    ];
    foreach($aColumns as $aColumn) {
        list($sTable, $sColumn, $sDefinition) = $aColumn;
        if(!$oDb->isFieldExists($sTable, $sColumn) && $oDb->query("ALTER TABLE `" . $sTable . "` ADD `" . $sColumn . "` " . $sDefinition) === false)
            return false;
    }

    //--- due_date and tasks_list got a default: an insert that leaves them out no longer fails in strict mode.
    foreach(['due_date', 'tasks_list'] as $sColumn) {
        $mixedDefault = $oDb->getOne("SELECT `COLUMN_DEFAULT` FROM `information_schema`.`COLUMNS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'bx_tasks_tasks' AND `COLUMN_NAME` = ?", [$sColumn]);
        if($mixedDefault !== null && $mixedDefault !== false && $mixedDefault !== 'NULL')
            continue;

        if($oDb->query("ALTER TABLE `bx_tasks_tasks` MODIFY `" . $sColumn . "` int(11) NOT NULL default '0'") === false)
            return false;
    }

    return true;
})();
if (is_callable($mixedResult))
    $mixedResult = $mixedResult();
if ($mixedResult === false)
    throw new RuntimeException('2026121180_install_budget_points_schema returned false');

// 2026121300_install_timer_transactions
$mixedResult = (static function () {
    $oDb = BxDolDb::getInstance();
    foreach (['bx_tasks_timers', 'bx_tasks_time_track', 'bx_tasks_time', 'bx_tasks_budget'] as $sTable) {
        $sQuery = "SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?";
        if ($oDb->getOne($sQuery, [$sTable]) === 'InnoDB')
            continue;
        if ($oDb->query("ALTER TABLE `" . $sTable . "` ENGINE=InnoDB") === false || $oDb->getOne($sQuery, [$sTable]) !== 'InnoDB')
            return false;
    }
    return true;
})();
if (is_callable($mixedResult))
    $mixedResult = $mixedResult();
if ($mixedResult === false)
    throw new RuntimeException('2026121300_install_timer_transactions returned false');

BxDolMigrationsHelper::sql(<<<'SQL'
INSERT INTO `sys_objects_form` (`object`, `module`, `title`, `action`, `form_attrs`, `submit_name`, `table`, `key`, `uri`, `uri_title`, `params`, `deletable`, `active`, `parent_form`, `override_class_name`, `override_class_file`) SELECT 'bx_tasks_rate', 'bx_tasks', '_bx_tasks_form_rate', '', '', 'submit', 'bx_tasks_budget_usage_rates', 'id', '', '', '', '0', '1', '', 'BxTasksFormRate', 'modules/boonex/tasks/classes/BxTasksFormRate.php' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_form` WHERE `object` = 'bx_tasks_rate');
INSERT INTO `sys_form_displays` (`display_name`, `module`, `object`, `title`, `view_mode`, `label_style`) SELECT 'bx_tasks_rate_add', 'bx_tasks', 'bx_tasks_rate', '_bx_tasks_form_display_rate_add', '0', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_displays` WHERE `display_name` = 'bx_tasks_rate_add' AND `object` = 'bx_tasks_rate');
INSERT INTO `sys_form_displays` (`display_name`, `module`, `object`, `title`, `view_mode`, `label_style`) SELECT 'bx_tasks_rate_edit', 'bx_tasks', 'bx_tasks_rate', '_bx_tasks_form_display_rate_edit', '0', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_displays` WHERE `display_name` = 'bx_tasks_rate_edit' AND `object` = 'bx_tasks_rate');
UPDATE `sys_form_inputs` SET `required` = '0' WHERE `object` = 'bx_tasks_budget' AND `name` = 'value' AND `required` = '1';
UPDATE `sys_form_inputs` SET `checker_func` = '' WHERE `object` = 'bx_tasks_budget' AND `name` = 'value' AND `checker_func` = 'avail';
UPDATE `sys_form_inputs` SET `checker_error` = '' WHERE `object` = 'bx_tasks_budget' AND `name` = 'value' AND `checker_error` = '_bx_tasks_form_budget_input_value_err';
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_tasks_context', 'bx_tasks', 'prefix', '', '', '0', 'text', '_bx_tasks_form_context_input_sys_prefix', '_bx_tasks_form_context_input_prefix', '_bx_tasks_form_context_input_prefix_info', '', '', '', '1', '0', '0', '0', '0', '', '', '', '', '', 'Preg', 'a:1:{s:4:\"preg\";s:28:\"/^[A-Za-z][A-Za-z0-9]{1,9}$/\";}', '_bx_tasks_form_context_input_prefix_err', '', '', '0', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_tasks_context' AND `name` = 'prefix');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_tasks_budget', 'bx_tasks', 'points', '', '', '0', 'text', '_bx_tasks_form_budget_input_sys_points', '_bx_tasks_form_budget_input_points', '_bx_tasks_form_budget_input_points_info', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', 'Float', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_tasks_budget' AND `name` = 'points');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_tasks_rate', 'bx_tasks', 'profile_id', '', '', '0', 'custom', '_bx_tasks_form_rate_input_sys_profile_id', '_bx_tasks_form_rate_input_profile_id', '', '', '', '', '1', '0', '0', '0', '0', '', '', '', '', '', 'Avail', '', '_bx_tasks_form_import_input_err', 'Int', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_tasks_rate' AND `name` = 'profile_id');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_tasks_rate', 'bx_tasks', 'rate', '1.0', '', '0', 'text', '_bx_tasks_form_rate_input_sys_rate', '_bx_tasks_form_rate_input_points', '_bx_tasks_form_rate_input_points_info', '', '', '', '1', '0', '0', '0', '0', '', '', '', '', '', 'Avail', '', '_bx_tasks_form_import_input_err', 'Float', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_tasks_rate' AND `name` = 'rate');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_tasks_rate', 'bx_tasks', 'submit', '_bx_tasks_form_rate_input_submit', '', '0', 'submit', '_bx_tasks_form_rate_input_sys_submit', '', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', '', '', '0', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_tasks_rate' AND `name` = 'submit');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_tasks_rate', 'bx_tasks', 'cancel', '_bx_tasks_form_rate_input_cancel', '', '0', 'button', '_bx_tasks_form_rate_input_sys_cancel', '', '', '', '', '', '0', '0', '0', '0', '0', '', '', 'a:2:{s:7:\"onclick\";s:45:\"$(\'.bx-popup-applied:visible\').dolPopupHide()\";s:5:\"class\";s:22:\"bx-def-margin-sec-left\";}', '', '', '', '', '', '', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_tasks_rate' AND `name` = 'cancel');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_tasks_rate', 'bx_tasks', 'controls', '', 'submit,cancel', '0', 'input_set', '_bx_tasks_form_rate_input_sys_controls', '', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', '', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_tasks_rate' AND `name` = 'controls');
UPDATE `sys_form_display_inputs` SET `visible_for_levels` = '2147483647' WHERE `display_name` = 'bx_tasks_entry_add' AND `input_name` = 'initial_members' AND `visible_for_levels` = '192';
UPDATE `sys_form_display_inputs` SET `visible_for_levels` = '2147483647' WHERE `display_name` = 'bx_tasks_entry_add' AND `input_name` = 'due_date' AND `visible_for_levels` = '192';
UPDATE `sys_form_display_inputs` SET `visible_for_levels` = '2147483647' WHERE `display_name` = 'bx_tasks_entry_add' AND `input_name` = 'state' AND `visible_for_levels` = '192';
UPDATE `sys_form_display_inputs` SET `visible_for_levels` = '2147483647' WHERE `display_name` = 'bx_tasks_entry_edit' AND `input_name` = 'initial_members' AND `visible_for_levels` = '192';
UPDATE `sys_form_display_inputs` SET `visible_for_levels` = '2147483647' WHERE `display_name` = 'bx_tasks_entry_edit' AND `input_name` = 'due_date' AND `visible_for_levels` = '192';
UPDATE `sys_form_display_inputs` SET `visible_for_levels` = '2147483647' WHERE `display_name` = 'bx_tasks_entry_edit_due_date' AND `input_name` = 'due_date' AND `visible_for_levels` = '192';
UPDATE `sys_form_display_inputs` SET `visible_for_levels` = '2147483647' WHERE `display_name` = 'bx_tasks_entry_view' AND `input_name` = 'due_date' AND `visible_for_levels` = '192';
UPDATE `sys_form_display_inputs` SET `order` = '11' WHERE `display_name` = 'bx_tasks_time_add' AND `input_name` = 'controls' AND `order` = '10';
UPDATE `sys_form_display_inputs` SET `order` = '12' WHERE `display_name` = 'bx_tasks_time_add' AND `input_name` = 'submit' AND `order` = '11';
UPDATE `sys_form_display_inputs` SET `order` = '13' WHERE `display_name` = 'bx_tasks_time_add' AND `input_name` = 'cancel' AND `order` = '12';
UPDATE `sys_form_display_inputs` SET `order` = '8' WHERE `display_name` = 'bx_tasks_time_edit' AND `input_name` = 'controls' AND `order` = '7';
UPDATE `sys_form_display_inputs` SET `order` = '9' WHERE `display_name` = 'bx_tasks_time_edit' AND `input_name` = 'submit' AND `order` = '8';
UPDATE `sys_form_display_inputs` SET `order` = '10' WHERE `display_name` = 'bx_tasks_time_edit' AND `input_name` = 'cancel' AND `order` = '9';
UPDATE `sys_form_display_inputs` SET `order` = '3' WHERE `display_name` = 'bx_tasks_budget_add' AND `input_name` = 'text' AND `order` = '2';
UPDATE `sys_form_display_inputs` SET `order` = '4' WHERE `display_name` = 'bx_tasks_budget_add' AND `input_name` = 'controls' AND `order` = '3';
UPDATE `sys_form_display_inputs` SET `order` = '5' WHERE `display_name` = 'bx_tasks_budget_add' AND `input_name` = 'submit' AND `order` = '4';
UPDATE `sys_form_display_inputs` SET `order` = '6' WHERE `display_name` = 'bx_tasks_budget_add' AND `input_name` = 'cancel' AND `order` = '5';
UPDATE `sys_form_display_inputs` SET `order` = '3' WHERE `display_name` = 'bx_tasks_budget_edit' AND `input_name` = 'text' AND `order` = '2';
UPDATE `sys_form_display_inputs` SET `order` = '4' WHERE `display_name` = 'bx_tasks_budget_edit' AND `input_name` = 'controls' AND `order` = '3';
UPDATE `sys_form_display_inputs` SET `order` = '5' WHERE `display_name` = 'bx_tasks_budget_edit' AND `input_name` = 'submit' AND `order` = '4';
UPDATE `sys_form_display_inputs` SET `order` = '6' WHERE `display_name` = 'bx_tasks_budget_edit' AND `input_name` = 'cancel' AND `order` = '5';
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_tasks_context_edit', 'prefix', '2147483647', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_tasks_context_edit' AND `input_name` = 'prefix');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_tasks_budget_add', 'points', '2147483647', '1', '2' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_tasks_budget_add' AND `input_name` = 'points');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_tasks_budget_edit', 'points', '2147483647', '1', '2' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_tasks_budget_edit' AND `input_name` = 'points');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_tasks_rate_add', 'profile_id', '2147483647', '1', '1' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_tasks_rate_add' AND `input_name` = 'profile_id');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_tasks_rate_add', 'rate', '2147483647', '1', '2' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_tasks_rate_add' AND `input_name` = 'rate');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_tasks_rate_add', 'controls', '2147483647', '1', '3' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_tasks_rate_add' AND `input_name` = 'controls');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_tasks_rate_add', 'submit', '2147483647', '1', '4' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_tasks_rate_add' AND `input_name` = 'submit');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_tasks_rate_add', 'cancel', '2147483647', '1', '5' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_tasks_rate_add' AND `input_name` = 'cancel');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_tasks_rate_edit', 'profile_id', '2147483647', '1', '1' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_tasks_rate_edit' AND `input_name` = 'profile_id');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_tasks_rate_edit', 'rate', '2147483647', '1', '2' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_tasks_rate_edit' AND `input_name` = 'rate');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_tasks_rate_edit', 'controls', '2147483647', '1', '3' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_tasks_rate_edit' AND `input_name` = 'controls');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_tasks_rate_edit', 'submit', '2147483647', '1', '4' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_tasks_rate_edit' AND `input_name` = 'submit');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_tasks_rate_edit', 'cancel', '2147483647', '1', '5' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_tasks_rate_edit' AND `input_name` = 'cancel');
SQL);


