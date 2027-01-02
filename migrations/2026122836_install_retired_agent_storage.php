<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC5
 * UNA-Migration-Scope: install
 *
 * RC2 removed the old assistants and their storage through the storage engine.
 * Preserve any remaining data or remapped storage for manual review.
 */
$oDb = BxDolDb::getInstance();
if ($oDb->query("DELETE FROM `sys_transcoder_filters`
    WHERE `transcoder_object` = 'sys_agents_assistants_chats_files_preview'
      AND `filter` = 'Resize' AND `order` = 0 AND `filter_params` = :params
      AND NOT EXISTS (SELECT 1 FROM `sys_objects_transcoder` WHERE `object` = 'sys_agents_assistants_chats_files_preview')",
    ['params' => 'a:4:{s:1:"w";s:3:"100";s:1:"h";s:3:"100";s:13:"square_resize";s:1:"1";s:10:"force_type";s:3:"jpg";}']) === false)
    return false;

$fnDropEmpty = static function (string $sTable) use ($oDb): bool {
    $iExists = $oDb->getOne("SELECT EXISTS(SELECT 1 FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :name AND TABLE_TYPE = 'BASE TABLE')", ['name' => $sTable]);
    if ($iExists === false)
        return false;

    if (!$iExists)
        return true;

    $iUsed = $oDb->getOne("SELECT EXISTS(SELECT 1 FROM `{$sTable}`)");
    return $iUsed !== false && ($iUsed || $oDb->query("DROP TABLE IF EXISTS `{$sTable}`") !== false);
};

$iMapped = $oDb->getOne("SELECT EXISTS(SELECT 1 FROM sys_objects_storage WHERE table_files = 'sys_agents_automators')");
if ($iMapped === false || (!$iMapped && !$fnDropEmpty('sys_agents_automators')))
    return false;

$iKeep = $oDb->getOne("SELECT EXISTS(SELECT 1 FROM `sys_objects_storage`
    WHERE (`table_files` = 'sys_agents_assistants_chats_files' AND `object` <> 'sys_agents_assistants_chats_files')
       OR (`object` = 'sys_agents_assistants_chats_files' AND
          (`table_files` <> 'sys_agents_assistants_chats_files' OR `current_size` <> 0 OR `current_number` <> 0)))");
if ($iKeep === false)
    return false;
if ($iKeep)
    return true;

if (!$fnDropEmpty('sys_agents_assistants_chats_files'))
    return false;

return $oDb->query("DELETE FROM `sys_objects_storage`
    WHERE `object` = 'sys_agents_assistants_chats_files' AND `table_files` = 'sys_agents_assistants_chats_files'
      AND `current_size` = 0 AND `current_number` = 0
      AND NOT EXISTS (SELECT 1 FROM information_schema.TABLES
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys_agents_assistants_chats_files')") !== false;
