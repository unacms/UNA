<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

class BxDolContentTranslationQuery extends BxDolDb
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getTranslations($iModule, $aIds, $iLanguage = 0)
    {
        $aIds = array_map('intval', $aIds);
        if (!$aIds) {
            return [];
        }

        $sQuery = "SELECT * FROM `sys_content_translations` WHERE `module_id` = :module AND `content_id` IN (" . $this->implode_escape($aIds) . ")";
        $aBindings = ['module' => $iModule];
        if ($iLanguage) {
            $sQuery .= " AND `language_id` = :language";
            $aBindings['language'] = $iLanguage;
        }
        return $this->getAll($sQuery, $aBindings);
    }

    public function saveTranslation($iModule, $iId, $iLanguage, $sField, $sHash, $sText)
    {
        $aKeys = ['module' => $iModule, 'id' => $iId, 'language' => $iLanguage, 'field' => $sField];
        if ($sText === '') {
            return $this->query("DELETE FROM `sys_content_translations`
                WHERE `module_id` = :module AND `content_id` = :id AND `language_id` = :language AND `field` = :field", $aKeys);
        }

        return $this->query("INSERT INTO `sys_content_translations`
            (`module_id`, `content_id`, `language_id`, `field`, `source_hash`, `translation`)
            VALUES (:module, :id, :language, :field, :hash, :text)
            ON DUPLICATE KEY UPDATE `source_hash` = VALUES(`source_hash`), `translation` = VALUES(`translation`)",
            $aKeys + ['hash' => $sHash, 'text' => $sText]);
    }

    public function removeTranslations($iModule, $iId)
    {
        return $this->query("DELETE FROM `sys_content_translations` WHERE `module_id` = :module AND `content_id` = :id",
            ['module' => $iModule, 'id' => $iId]);
    }
}
