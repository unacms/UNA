<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

/**
 * Resolve display copies only. The module still owns visibility, URLs and the source row.
 */
class BxDolContentTranslation
{
    private static $aLanguages;
    private static $aCache = [];

    public static function languages()
    {
        return self::$aLanguages ??= BxDolLanguages::getInstance()->getLanguagesExt(false, true);
    }

    private static function languageId($oModule)
    {
        if (empty($oModule->_oConfig->CNF['TRANSLATABLE_FIELDS'])) {
            return 0;
        }

        $aLanguages = self::languages();
        return count($aLanguages) > 1 ? (int)($aLanguages[bx_lang_name()]['id'] ?? 0) : 0;
    }

    // Cache hits and misses together, only for the current request.
    public static function prime($oModule, $aIds)
    {
        if (!$aIds || !($iLanguage = self::languageId($oModule))) {
            return;
        }

        $iModule = $oModule->_aModule['id'];
        $aCache = &self::$aCache[$iModule][$iLanguage];
        $aMissing = [];
        foreach ($aIds as $iId) {
            $iId = (int)$iId;
            if ($iId > 0 && !isset($aCache[$iId])) {
                $aCache[$iId] = [];
                $aMissing[] = $iId;
            }
        }

        if (!$aMissing) {
            return;
        }

        $oQuery = new BxDolContentTranslationQuery();
        foreach ($oQuery->getTranslations($iModule, $aMissing, $iLanguage) as $aRow) {
            $aCache[$aRow['content_id']][$aRow['field']] = $aRow;
        }
    }

    public static function primeRows($oModule, $aRows)
    {
        if (!$oModule) {
            return;
        }

        $aConfig = &$oModule->_oConfig->CNF;
        if (!empty($aConfig['TRANSLATABLE_FIELDS']) && is_array($aRows)) {
            self::prime($oModule, array_column($aRows, $aConfig['FIELD_ID']));
        }
    }

    private static function translations($oModule, $iId)
    {
        if (!$iId || !($iLanguage = self::languageId($oModule))) {
            return [];
        }

        $iModule = $oModule->_aModule['id'];
        if (!isset(self::$aCache[$iModule][$iLanguage][$iId])) {
            self::prime($oModule, [$iId]);
        }

        return self::$aCache[$iModule][$iLanguage][$iId] ?? [];
    }

    public static function display($oModule, $aData, $sOnly = null)
    {
        $aConfig = &$oModule->_oConfig->CNF;
        if (empty($aConfig['TRANSLATABLE_FIELDS']) || empty($aData[$aConfig['FIELD_ID']])) {
            return $aData;
        }

        $aTranslations = self::translations($oModule, $aData[$aConfig['FIELD_ID']]);
        foreach ($aConfig['TRANSLATABLE_FIELDS'] as $sKey) {
            $sField = $aConfig[$sKey];
            if ($sOnly !== null && $sKey !== $sOnly) {
                continue;
            }

            if (isset($aData[$sField], $aTranslations[$sField]) && is_string($aData[$sField])
                && hash('sha256', $aData[$sField]) === $aTranslations[$sField]['source_hash']) {
                $aData[$sField] = $aTranslations[$sField]['translation'];
            }
        }
        return $aData;
    }

    public static function tagField($sKeyword)
    {
        return 'tag_' . hash('sha256', $sKeyword);
    }

    public static function tagLabels($sModule, $sObject, $iId, $aKeywords)
    {
        if (!$sModule || !BxDolModuleQuery::getInstance()->isEnabledByName($sModule)) {
            return [];
        }

        $oModule = BxDolModule::getInstance($sModule);
        if (!$oModule || ($oModule->_oConfig->CNF['OBJECT_METATAGS'] ?? '') !== $sObject) {
            return [];
        }

        $aTranslations = self::translations($oModule, $iId);
        $aLabels = [];
        foreach ($aKeywords as $sKeyword) {
            $sField = self::tagField($sKeyword);
            if (isset($aTranslations[$sField])) {
                $aLabels[$sKeyword] = $aTranslations[$sField]['translation'];
            }
        }
        return $aLabels;
    }

    public static function forget($iModule, $iId)
    {
        foreach (array_keys(self::$aCache[$iModule] ?? []) as $iLanguage) {
            unset(self::$aCache[$iModule][$iLanguage][$iId]);
        }
    }

    public static function remove($oModule, $iId)
    {
        $iModule = $oModule->_aModule['id'];
        self::forget($iModule, $iId);
        return (new BxDolContentTranslationQuery())->removeTranslations($iModule, $iId);
    }
}
