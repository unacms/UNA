<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC4
 * UNA-Migration-Scope: install
 * Tune the six default reaction icon colors to semantic sys_colors tokens (distinct per emotion,
 * tuned for light and dark mode in UNA and NEO). Only rows still carrying the shipped legacy
 * `sys-colored col-*` color are updated, so admin-chosen colors are left intact.
 */

$aLegacyMap = [
    'like'     => ['old' => 'sys-colored col-gray', 'new' => 'blue-600'],
    'love'     => ['old' => 'sys-colored col-red1', 'new' => 'rose-600'],
    'joy'      => ['old' => 'sys-colored col-red3', 'new' => 'amber-600'],
    'surprise' => ['old' => 'sys-colored col-red3', 'new' => 'violet-600'],
    'sadness'  => ['old' => 'sys-colored col-red3', 'new' => 'sky-600'],
    'anger'    => ['old' => 'sys-colored col-red3', 'new' => 'red-600'],
];

$oDb = BxDolDb::getInstance();
$aRows = $oDb->getAll("SELECT `id`, `Value`, `Data` FROM `sys_form_pre_values` WHERE `Key` = 'sys_vote_reactions'");
foreach ($aRows as $aRow) {
    $sVal = (string)($aRow['Value'] ?? '');
    if (!isset($aLegacyMap[$sVal]) || empty($aRow['Data']) || !bx_is_serialized($aRow['Data']))
        continue;

    $aData = unserialize($aRow['Data']);
    if (!is_array($aData) || ($aData['color'] ?? '') !== $aLegacyMap[$sVal]['old'])
        continue;

    $aData['color'] = $aLegacyMap[$sVal]['new'];
    $oDb->query("UPDATE `sys_form_pre_values` SET `Data` = :data WHERE `id` = :id", [
        'data' => serialize($aData),
        'id' => (int)$aRow['id'],
    ]);
}
