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
    '_sys_page_lang_block_terms' => '35b56ec52a36913e78a9db809867801aa697889b8a6aa95baf9809815fbf1dca',
    '_sys_page_lang_block_privacy' => 'd38f3968fa0b1b9cfca10e6836e79faeef1ca041929c28eeb8145c3251b8f965',
];

$oXml = null;
foreach ($aOld as $sKey => $sHash) {
    $aRow = $oDb->getRow("SELECT s.IDKey, s.IDLanguage, s.String FROM sys_localization_strings s
        JOIN sys_localization_keys k ON k.ID = s.IDKey
        JOIN sys_localization_languages l ON l.ID = s.IDLanguage
        WHERE k.`Key` = :key AND l.Name = :lang", ['key' => $sKey, 'lang' => 'en']);
    if (!$aRow || hash('sha256', str_replace("\r\n", "\n", $aRow['String'])) !== $sHash)
        continue;

    $oXml ??= simplexml_load_file(__DIR__ . '/../data/langs/system/en.xml', 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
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
