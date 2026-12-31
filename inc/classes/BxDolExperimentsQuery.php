<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

class BxDolExperimentsQuery
{
    // Only definitions are shared during a request. The active account may change.
    protected static $aFlags = [];

    public static function getFlag($sName)
    {
        if (!array_key_exists($sName, self::$aFlags)) {
            self::$aFlags[$sName] = BxDolDb::getInstance()->getRow('SELECT * FROM `sys_experiments` WHERE `name` = :name', ['name' => $sName]);
        }

        return self::$aFlags[$sName];
    }

    public static function getPage($iStart, $iLimit)
    {
        $oDb = BxDolDb::getInstance();
        return $oDb->getAll($oDb->prepare('SELECT * FROM `sys_experiments` ORDER BY `name` LIMIT ?, ?', (int)$iStart, (int)$iLimit));
    }

    public static function save($sName, $sMode, $iPercent, $bNew)
    {
        $aBindings = ['name' => $sName, 'mode' => $sMode, 'percent' => $iPercent];
        $sSql = $bNew
            ? 'INSERT IGNORE INTO `sys_experiments` (`name`, `mode`, `percent_b`) VALUES (:name, :mode, :percent)'
            : 'UPDATE `sys_experiments` SET `mode` = :mode, `percent_b` = :percent WHERE `name` = :name';

        unset(self::$aFlags[$sName]);
        return BxDolDb::getInstance()->query($sSql, $aBindings);
    }

    public static function remove($sName)
    {
        unset(self::$aFlags[$sName]);
        return BxDolDb::getInstance()->query('DELETE FROM `sys_experiments` WHERE `name` = :name', ['name' => $sName]);
    }
}
