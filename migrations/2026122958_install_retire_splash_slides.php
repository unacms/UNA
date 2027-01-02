<?php defined('BX_DOL') or die('hack attempt');
// UNA-Migration-Min-System-Version: 15.0.0-RC5
// UNA-Migration-Scope: install

// A language XML deletion also removes the site's own translations. Only retire
// keys whose translations still match the original English and Russian files.
$aDefaults = [
    '_sys_txt_splash_btn_join' => [
        'en' => '5e2b8e96503d722e7ebf61b9bc3e9988e1ec7fd4eabcf25a52577f845125b31e',
        'ru' => '6629491d4d2233255ad34ea1e40ef6896f388ce3fb94cfc56c08ee5fde6dbc5c',
    ],
    '_sys_txt_splash_slide01_title' => [
        'en' => 'bd43bf9b6c9c0dacef591a717cb7d8ff14cc8d08dea035170b2c04fb2c2f6ba2',
        'ru' => '6d4bb7f04732091af76b2f3fb6b7444e16a2454444164ccec9999358c6ed1b5d',
    ],
    '_sys_txt_splash_slide01_desc' => [
        'en' => 'fa827f8c529dadde7c0323b56451b9526c58a93f6d8a4e9c1be0301e6ba16809',
        'ru' => '9da5592f40d9096a5453507d118353eb781edd6fcae9031286916042be0492c3',
    ],
    '_sys_txt_splash_slide02_txt' => [
        'en' => 'dbb99c88bca757933cf7090fd62c95c08a293a4ece3305c16cda1a42c09ad02f',
        'ru' => 'c042c6c03267de9c1538fc896211cf84a52e9ae25c980f00f55f14dc9d4a3e6a',
    ],
    '_sys_txt_splash_slide03_txt' => [
        'en' => '51502924b8ddcf268e36216c416192b66e4fd632de9302714ccf97406caa08b3',
        'ru' => '55dcb62303a96196797444c30a4ada83a6d1a0c83501ac1fac505a4f22357a3c',
    ],
    '_sys_txt_splash_slide04_txt' => [
        'en' => '8ed302e01ae9b395f0e5dfb244b7a27944ea9af9d72a94b3fe7433d4ba6606c4',
        'ru' => 'e971a7b9bd7174e652ef76997d7ae21bb20b49604a816abb433ab7afcd986fdf',
    ],
];

$oDb = BxDolDb::getInstance();
$sKeys = $oDb->implode_escape(array_keys($aDefaults));
$aRows = $oDb->getAll("SELECT k.`ID`, k.`Key`, l.`Name`, s.`String`
    FROM `sys_localization_keys` k
    JOIN `sys_localization_strings` s ON s.`IDKey` = k.`ID`
    LEFT JOIN `sys_localization_languages` l ON l.`ID` = s.`IDLanguage`
    WHERE k.`IDCategory` = 1 AND k.`Key` IN ($sKeys)");
if (!$aRows)
    return;

$aRemove = [];
foreach ($aRows as $aRow) {
    $sKey = $aRow['Key'];
    if (($aDefaults[$sKey][$aRow['Name']] ?? null) !== hash('sha256', $aRow['String']))
        unset($aDefaults[$sKey]);
    $aRemove[$sKey] = (int)$aRow['ID'];
}

$aIds = array_intersect_key($aRemove, $aDefaults);
if (!$aIds)
    return;

// A saved copy of the old slideshow can still use any of these keys.
if ($oDb->getOne("SELECT 1 FROM `sys_options`
        WHERE `name` IN ('sys_site_splash_code', 'sys_site_splash_code_web', 'sys_site_splash_code_ios', 'sys_site_splash_code_android')
        AND `value` REGEXP '_sys_txt_splash_(slide|btn_join)' LIMIT 1")
    || $oDb->getOne("SELECT 1 FROM `sys_pages_blocks`
        WHERE CONCAT_WS(' ', `content`, `text`, `config_api`, `title`, `description`) REGEXP '_sys_txt_splash_(slide|btn_join)' LIMIT 1"))
    return;

return $oDb->query("DELETE k, s FROM `sys_localization_keys` k
    JOIN `sys_localization_strings` s ON s.`IDKey` = k.`ID`
    WHERE k.`ID` IN (" . $oDb->implode_escape($aIds) . ")") !== false;
