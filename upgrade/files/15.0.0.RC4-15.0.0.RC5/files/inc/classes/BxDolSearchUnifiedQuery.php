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
