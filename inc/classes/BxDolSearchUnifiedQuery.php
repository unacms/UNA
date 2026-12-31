<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * Database queries of the search window, @see BxDolSearchUnified
 */
class BxDolSearchUnifiedQuery extends BxDolDb
{
    /** Only the location fields enabled in Studio's search forms. */
    public static function getLocationFields()
    {
        return BxDolDb::getInstance()->getAllWithKey("SELECT `o`.`module`, `f`.`name`
            FROM `sys_objects_search_extended` AS `o`
            INNER JOIN `sys_search_extended_fields` AS `f` ON `f`.`object` = `o`.`object`
            WHERE `o`.`active` = 1 AND `o`.`object` = `o`.`module` AND `f`.`active` = 1
                AND `f`.`search_type` IN ('location', 'location_radius')", 'module');
    }

    /** A great-circle radius in kilometres. Longitude wraps naturally at the date line. */
    public static function withinRadius($sTable, $aPoint)
    {
        $oDb = BxDolDb::getInstance();
        if (!$oDb->isValidFieldName($sTable, true) || !isset($aPoint['lat'], $aPoint['lng'], $aPoint['radius']))
            return '0';

        $sLat = "`{$sTable}`.`lat`";
        $sLng = "`{$sTable}`.`lng`";
        $fAngle = (float)$aPoint['radius'] / 6371;
        $fMin = max(-90, (float)$aPoint['lat'] - rad2deg($fAngle));
        $fMax = min(90, (float)$aPoint['lat'] + rad2deg($fAngle));
        // Exclude the unset pair. A zero latitude or longitude alone is a valid position.
        return $oDb->prepareAsString("({$sLat} BETWEEN ? AND ? AND {$sLng} BETWEEN -180 AND 180
            AND ({$sLat} <> 0 OR {$sLng} <> 0)
            AND POW(SIN(RADIANS({$sLat} - ?) / 2), 2)
                + COS(RADIANS(?)) * COS(RADIANS({$sLat})) * POW(SIN(RADIANS({$sLng} - ?) / 2), 2) <= ?)",
            $fMin, $fMax, (float)$aPoint['lat'], (float)$aPoint['lat'], (float)$aPoint['lng'], pow(sin($fAngle / 2), 2));
    }

    /** Registered search objects in Studio order, including tag-only sections. */
    public static function getSections()
    {
        return BxDolDb::getInstance()->fromCache('sys_objects_search', 'getAllWithKey',
           'SELECT `ID` as `id`,
                   `Title` as `title`,
                   `ClassName` as `class`,
                   `ClassPath` as `file`,
                   `ObjectName`,
                   `GlobalSearch`
            FROM `sys_objects_search`
            ORDER BY `Order` ASC', 'ObjectName'
        );
    }

    /** Only extend the standard single-column newest-first order. */
    public static function withTagOrder($sOrder, $aCurrent)
    {
        $sAdded = $aCurrent['added'] ?? 'added';
        if(empty($aCurrent['table']) || !preg_match('/^\s*ORDER\s+BY\s+(?:`?\w+`?\.)?`?(\w+)`?\s+DESC\s*$/i', $sOrder, $aMatch) || $aMatch[1] !== $sAdded)
            return $sOrder;

        return self::withIdTieBreaker($sOrder, $aCurrent);
    }

    /** Keep equal timestamps in the same order across tag pages and search cursors. */
    public static function withIdTieBreaker($sOrder, $aCurrent)
    {
        $sIdent = !empty($aCurrent['ident']) ? $aCurrent['ident'] : 'id';
        return $sOrder . ', `' . $aCurrent['table'] . '`.`' . $sIdent . '` DESC';
    }

    /**
     * The icon each module has in the site's main menu (the first of its items with one), as the apps
     * show the section's icon: [module name => Lucide icon name].
     */
    public static function getModuleIcons()
    {
        $oDb = BxDolDb::getInstance();
        $aRows = $oDb->getAll("SELECT `module`, `icon` FROM `sys_menu_items` WHERE `set_name` = 'sys_site' AND `icon` <> '' ORDER BY `order` ASC");

        $aResult = [];
        foreach(is_array($aRows) ? $aRows : [] as $aRow)
            if(!isset($aResult[$aRow['module']]))
                $aResult[$aRow['module']] = $aRow['icon'];

        return $aResult;
    }
}

/** @} */
