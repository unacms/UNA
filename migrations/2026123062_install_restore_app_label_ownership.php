<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC5
 * UNA-Migration-Scope: install
 * Older Studio edits could move an app's shared key into Custom. A prefix alone
 * cannot establish ownership. Require one source and exact text in every language.
 */
(static function () {
    $oDb = BxDolDb::getInstance();
    $iCustom = (int)$oDb->getOne("SELECT ID FROM sys_localization_categories WHERE Name = 'Custom'");
    $aKeys = [];
    $aStrings = [];
    foreach ($oDb->getAll("SELECT k.ID, k.`Key`, s.IDLanguage, s.String
        FROM sys_localization_keys k JOIN sys_localization_strings s ON s.IDKey = k.ID
        WHERE k.IDCategory = :custom AND k.`Key` REGEXP '^_[a-zA-Z0-9]+_'
        AND k.`Key` NOT REGEXP '^_sys_|[0-9]{8,}$'", ['custom' => $iCustom]) as $aRow) {
        $aKeys[$aRow['Key']] = (int)$aRow['ID'];
        $aStrings[$aRow['Key']][$aRow['IDLanguage']] = $aRow['String'];
    }
    if (!$iCustom || !$aKeys) {
        return;
    }

    $aLanguages = $oDb->getAll("SELECT l.ID, l.Name, m.path FROM sys_localization_languages l
        LEFT JOIN sys_modules m ON m.type = 'language' AND m.uri = l.Name");
    $aApps = $oDb->getAll("SELECT m.name, m.path, c.ID FROM sys_modules m
        LEFT JOIN sys_localization_categories c ON c.Name = m.lang_category WHERE m.type <> 'language'");
    $sRoot = realpath(BX_DIRECTORY_PATH_MODULES) . DIRECTORY_SEPARATOR;
    $aOwners = [];
    $aMatches = [];
    $fCheck = static function ($oXml, $aApp, $iLanguage) use (&$aKeys, &$aOwners, &$aMatches, $aStrings) {
        foreach ($oXml->string as $oString) {
            $sKey = (string)$oString['name'];
            if (!isset($aKeys[$sKey])) {
                continue;
            }
            // Duplicate declarations, a different owner or any edited value disqualify this key.
            if (isset($aMatches[$sKey][$iLanguage]) || ($aStrings[$sKey][$iLanguage] ?? null) !== (string)$oString
                || ($aOwners[$sKey] ?? $aApp) !== $aApp) {
                unset($aKeys[$sKey]);
                continue;
            }
            $aOwners[$sKey] = $aApp;
            $aMatches[$sKey][$iLanguage] = true;
        }
    };

    // Match the language installer's preference for a pack file over the app's own file.
    $fRead = static function ($aLanguage) use ($aApps, $sRoot, $fCheck) {
        if (!$aLanguage['path'] || !preg_match('/^[a-zA-Z0-9_-]+$/D', $aLanguage['Name'])) {
            return false;
        }
        $sFile = '/' . $aLanguage['Name'] . '.xml';
        foreach ($aApps as $aApp) {
            $sPack = $sRoot . $aLanguage['path'] . 'data/langs/' . $aApp['name'] . $sFile;
            $sPath = realpath(is_file($sPack) ? $sPack : $sRoot . $aApp['path'] . 'install/langs' . $sFile);
            if (!$sPath || !str_starts_with($sPath, $sRoot)) {
                continue;
            }
            $oXml = simplexml_load_file($sPath, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
            if ($oXml === false || (string)$oXml['name'] !== $aLanguage['Name']) {
                return false;
            }
            $fCheck($oXml, $aApp, $aLanguage['ID']);
        }
        return true;
    };
    foreach ($aLanguages as $aLanguage) {
        if (!$fRead($aLanguage)) {
            return;
        }
    }

    $aMove = [];
    foreach ($aKeys as $sKey => $iId) {
        $aOwner = $aOwners[$sKey] ?? [];
        if (empty($aOwner['ID']) || count($aMatches[$sKey]) !== count($aLanguages)
            || count($aStrings[$sKey]) !== count($aLanguages)) {
            continue;
        }
        $sPrefix = '_' . $aOwner['name'];
        if ($sKey === $sPrefix || str_starts_with($sKey, $sPrefix . '_')) {
            $aMove[$aOwner['ID']][] = $iId;
        }
    }
    foreach ($aMove as $iCategory => $aIds) {
        $oDb->query("UPDATE sys_localization_keys SET IDCategory = :category
            WHERE IDCategory = :custom AND ID IN (" . $oDb->implode_escape($aIds) . ")",
            ['category' => $iCategory, 'custom' => $iCustom]);
    }
})();
