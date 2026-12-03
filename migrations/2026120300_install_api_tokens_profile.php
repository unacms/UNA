<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC4
 * UNA-Migration-Scope: install
 * Personal access tokens pinned to one profile: sys_api_tokens.profile_id (0 follows the account's current profile),
 * and the Profile column of the token grids in account settings > Connectors and Studio > Agents > Connectors.
 */

BxDolMigrationsHelper::addColumn('sys_api_tokens', 'profile_id', "int(11) NOT NULL DEFAULT '0' AFTER `account_id`");

$oDb = BxDolDb::getInstance();

// the grids' query, where it is still the one installed
foreach (['sys_grid_api_tokens', 'sys_studio_agents_connectors'] as $sObject)
    $oDb->query("UPDATE `sys_objects_grid` SET `source` = :new WHERE `object` = :object AND `source` = :old", [
        'object' => $sObject,
        'old' => 'SELECT `id`, `title`, `hint`, `added`, `expires`, `last_used` FROM `sys_api_tokens` WHERE `account_id` = {account_id} ',
        'new' => 'SELECT `id`, `profile_id`, `title`, `hint`, `added`, `expires`, `last_used` FROM `sys_api_tokens` WHERE `account_id` = {account_id} ',
    ]);

// sys_grid_fields has a unique key on the object and the name, so INSERT IGNORE leaves a row that is there alone
$oDb->query("UPDATE `sys_grid_fields` SET `order` = 7 WHERE `object` = 'sys_grid_api_tokens' AND `name` = 'actions' AND `order` = 6");
$oDb->query("INSERT IGNORE INTO `sys_grid_fields` (`object`, `name`, `title`, `width`, `params`, `hidden_on`, `order`) VALUES
    ('sys_grid_api_tokens', 'profile_id', '_sys_api_tokens_txt_profile', '15%', '', '1', 6),
    ('sys_studio_agents_connectors', 'profile_id', '_sys_api_tokens_txt_profile', '15%', '', '', 55)");
