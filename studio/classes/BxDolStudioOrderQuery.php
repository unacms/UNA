<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaStudio UNA Studio
 * @{
 */

class BxDolStudioOrderQuery extends BxDolDb
{
    const STEP = 1000;

    private const SCOPES = [
        'sys_form_display_inputs' => 'display_name',
        'sys_form_pre_values' => 'Key',
        'sys_menu_items' => 'set_name',
        'sys_labels' => 'parent',
        'sys_search_extended_fields' => 'object',
        'sys_search_extended_sorting_fields' => 'object',
    ];

    public function __construct()
    {
        parent::__construct();
    }

    // Leave existing positions alone. Near the column limit use the remaining
    // integers rather than wrapping, clipping, or claiming a reserved slot.
    public static function nextPosition($iMax, $iLimit = 2147483647)
    {
        $iMax = max(0, (int)$iMax);
        if($iMax >= $iLimit)
            return false;

        $iNext = (intdiv($iMax, self::STEP) + 1) * self::STEP;
        return $iNext <= $iLimit ? $iNext : $iMax + 1;
    }

    // Only positive, distinct database IDs can become CASE labels.
    protected function getIds($aItems)
    {
        if(!is_array($aItems) || !$aItems || count($aItems) > intdiv(2147483647, self::STEP))
            return [];

        $aIds = [];
        foreach($aItems as $mId) {
            if(!is_int($mId) && !is_string($mId))
                return [];
            $iId = (int)$mId;
            if($iId <= 0 || (string)$iId !== (string)$mId || isset($aIds[$iId]))
                return [];
            $aIds[$iId] = $iId;
        }

        return array_values($aIds);
    }

    // Installers append ordinary items below the reserved menu positions.
    protected function getMenuSlots($aSlots)
    {
        $iLimit = BxDolMenuQuery::LAST_ITEM_ORDER;
        $iCount = count($aSlots);
        while($iCount && $aSlots[$iCount - 1] >= $iLimit)
            $iCount--;

        // Content menus identify More by this exact position. A legacy item moved
        // directly before it must join the ordinary group even if it used to follow it.
        for($i = $iCount; $i < count($aSlots); $i++)
            if($aSlots[$i] === $iLimit) {
                $iCount = $i;
                break;
            }

        // Leave a gap after the last ordinary item for the next installer.
        $iStep = $iCount * self::STEP < $iLimit - 1 ? self::STEP : intdiv($iLimit, $iCount + 1);
        if(!$iStep || $iCount * $iStep >= $iLimit - 1)
            return false;

        for($i = 0; $i < $iCount; $i++)
            $aSlots[$i] = ($i + 1) * $iStep;

        // An operator can also resolve tied positions in the reserved tail.
        for($i = $iCount + 1; $i < count($aSlots); $i++) {
            if($aSlots[$i] <= $aSlots[$i - 1]) {
                if($aSlots[$i - 1] >= 2147483647)
                    return false;
                $aSlots[$i] = $aSlots[$i - 1] + 1;
            }
        }

        return $aSlots;
    }

    public function reorderGrid($sTable, $sScope, $aItems)
    {
        if(!isset(self::SCOPES[$sTable]) || !is_string($sScope) || $sScope === '' || !($aIds = $this->getIds($aItems)))
            return false;

        $sField = self::SCOPES[$sTable];
        $sList = implode(',', $aIds);
        $aBindings = ['scope' => $sScope];
        $sScopeSql = "`{$sField}` = :scope";
        $aStored = $this->getPairs("SELECT `id`, `order` FROM `{$sTable}` WHERE $sScopeSql AND `id` IN ($sList) ORDER BY `order`, `id`", 'id', 'order', $aBindings);
        if(count($aStored) != count($aIds))
            return false;

        $aSlots = array_values($aStored);
        $bPartial = $this->getOne("SELECT 1 FROM `{$sTable}` WHERE $sScopeSql AND `id` NOT IN ($sList) LIMIT 1", $aBindings);
        $bMenu = $sTable === 'sys_menu_items';
        if($bMenu && !$bPartial) {
            // Only items that still form the reserved tail keep their previous positions.
            $aSlots = $this->getMenuSlots(array_map(static fn($iId) => (int)$aStored[$iId], $aIds));
            if($aSlots === false)
                return false;
        }

        // A filtered drag cannot transfer a reserved position to another item.
        if($bMenu && $bPartial)
            foreach($aIds as $i => $iId)
                if($aSlots[$i] >= BxDolMenuQuery::LAST_ITEM_ORDER && (int)$aStored[$iId] !== (int)$aSlots[$i])
                    return false;

        $aOrder = [];
        foreach($aIds as $i => $iId)
            $aOrder[$iId] = ($bPartial || $bMenu) ? (int)$aSlots[$i] : ($i + 1) * self::STEP;

        return $this->saveOrder($sTable, $sScopeSql, $aBindings, $aOrder);
    }

    public function reorderPage($sObject, $aCells)
    {
        $aOrder = $aCellById = [];
        foreach($aCells as $iCell => $aItems) {
            if(!is_int($iCell) || $iCell < 0 || !($aIds = $this->getIds($aItems)))
                return false;
            foreach($aIds as $i => $iId) {
                if(isset($aOrder[$iId]))
                    return false;
                $aOrder[$iId] = ($i + 1) * self::STEP;
                $aCellById[$iId] = $iCell;
            }
        }

        if(!$aOrder || !$sObject)
            return false;

        $aBindings = ['page' => $sObject];
        $aStored = $this->getColumn("SELECT `id` FROM `sys_pages_blocks` WHERE `object` = :page LIMIT " . (count($aOrder) + 1), $aBindings);
        if(count($aStored) != count($aOrder) || array_diff($aStored, array_keys($aOrder)))
            return false;

        return $this->saveOrder('sys_pages_blocks', '`object` = :page', $aBindings, $aOrder, $aCellById);
    }

    protected function saveOrder($sTable, $sScopeSql, $aBindings, $aOrder, $aCells = [])
    {
        $sList = implode(',', array_keys($aOrder));
        $aSet = [];
        foreach(['order' => $aOrder, 'cell_id' => $aCells] as $sField => $aValues) {
            if(!$aValues)
                continue;
            $sCase = "`{$sField}` = CASE `id`";
            foreach($aValues as $iId => $iValue)
                $sCase .= " WHEN $iId THEN $iValue";
            $aSet[] = $sCase . ' END';
        }

        return $this->query("UPDATE `{$sTable}` SET " . implode(', ', $aSet) . " WHERE $sScopeSql AND `id` IN ($sList)", $aBindings) !== false;
    }
}

/** @} */
