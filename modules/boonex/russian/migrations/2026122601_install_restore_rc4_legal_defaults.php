<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC4
 * UNA-Migration-Scope: install
 *
 * The system pack runs before the language pack copies the RC5 text.
 * Match only the shipped RC4 templates, allowing the installer's CRLF.
 */
$oDb = BxDolDb::getInstance();
$aOld = [
    '_sys_page_lang_block_terms' => 'a637f37c8e90636fa0c7c27748d48aaf44e2b1b89f277d1a52a629bd5e5f11f5',
    '_sys_page_lang_block_privacy' => 'a51f4fd1689ddec3acb908b6477145b14d9d673ae6adf857ed14c47bb78ed4d2',
];

$oXml = null;
foreach ($aOld as $sKey => $sHash) {
    $aRow = $oDb->getRow("SELECT s.IDKey, s.IDLanguage, s.String FROM sys_localization_strings s
        JOIN sys_localization_keys k ON k.ID = s.IDKey
        JOIN sys_localization_languages l ON l.ID = s.IDLanguage
        WHERE k.`Key` = :key AND l.Name = :lang", ['key' => $sKey, 'lang' => 'ru']);
    if (!$aRow || hash('sha256', str_replace("\r\n", "\n", $aRow['String'])) !== $sHash)
        continue;

    $oXml ??= simplexml_load_file(__DIR__ . '/../data/langs/system/ru.xml', 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
    $aNodes = $oXml ? $oXml->xpath('//string[@name="' . $sKey . '"]') : [];
    if (!$aNodes || count($aNodes) !== 1 || trim((string)$aNodes[0]) === '')
        throw new UnexpectedValueException("Missing or ambiguous language string: $sKey");

    // Compare bytes again in case the operator edited the text during the update.
    $iChanged = $oDb->query("UPDATE sys_localization_strings s
        JOIN sys_options o ON o.name = 'sys_page_lang_blocks_review'
        SET s.String = :new,
            o.value = IF(FIND_IN_SET(:check, o.value), o.value, CONCAT_WS(',', NULLIF(o.value, ''), :key))
        WHERE s.IDKey = :id AND s.IDLanguage = :lang AND BINARY s.String = :old", [
            'new' => trim((string)$aNodes[0]), 'check' => $sKey, 'key' => $sKey,
            'id' => $aRow['IDKey'], 'lang' => $aRow['IDLanguage'], 'old' => $aRow['String'],
        ]);
    if ($iChanged === false)
        throw new RuntimeException("Could not update language string: $sKey");
}
