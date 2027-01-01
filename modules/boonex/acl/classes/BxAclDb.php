<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    PaidLevels Paid Levels
 * @ingroup     UnaModules
 *
 * @{
 */

class BxAclDb extends BxDolModuleDb
{
    protected $_oConfig;

    public function __construct(&$oConfig)
    {
        parent::__construct($oConfig);

        $this->_oConfig = $oConfig;
    }

    public function getProductsNames ($iVendor = 0, $iLimit = 1000)
    {
        return $this->getColumn("SELECT `name` FROM `bx_acl_level_prices` WHERE 1 LIMIT :limit", ['limit' => $iLimit]);
    }

    // Same grants and DisabledForLevels mask as BxDolAclQuery::getActions by_level_id.
    public function getComparisonActions($aLevelIds)
    {
        if(count($aLevelIds) < 2)
            return [];

        return $this->getAll("
            SELECT a.`ID` AS `id`, a.`Title` AS `title`, a.`Countable` AS `countable`,
                m.`IDLevel` AS `level_id`, m.`AllowedCount` AS `allowed_count`,
                m.`AllowedPeriodLen` AS `allowed_period_len`,
                m.`AllowedPeriodStart` AS `allowed_period_start`, m.`AllowedPeriodEnd` AS `allowed_period_end`
            FROM `sys_acl_matrix` m
            INNER JOIN `sys_acl_actions` a ON a.`ID` = m.`IDAction`
            WHERE m.`IDLevel` IN (" . $this->implode_escape($aLevelIds) . ")
                AND (a.`DisabledForLevels` & (1 << (m.`IDLevel` - 1))) = 0
            ORDER BY a.`Title`, a.`ID`");
    }

    public function getLevels($aParams, $bReturnCount = false)
    {
        $aMethod = array('name' => 'getAll', 'params' => array(0 => 'query'));
        $sSelectClause = $sJoinClause = $sWhereClause = $sOrderClause = $sLimitClause = "";

        $sSelectClause = "
            `tal`.`ID` AS `id`,
            `tal`.`Name` AS `name`,
            `tal`.`Icon` AS `icon`,
            `tal`.`Description` AS `description`,
            `tal`.`Active` AS `active`,
            `tal`.`Purchasable` AS `purchasable`,
            `tal`.`Removable` AS `removable`,
            `tal`.`QuotaSize` AS `quota_size`,
            `tal`.`QuotaNumber` AS `quota_number`,
            `tal`.`QuotaMaxFileSize` AS `quota_max_file_size`,
            `tal`.`Order` AS `order`";

        if(!isset($aParams['order']) || empty($aParams['order']))
            $sOrderClause = "ORDER BY `tal`.`Order` ASC";

        switch($aParams['type']) {
            case 'by_id':
                $aMethod['name'] = 'getRow';
                $aMethod['params'][1] = array(
                    'id' => $aParams['value']
                );

                $sWhereClause .= "AND `tal`.`id`=:id";
                break;

            case 'for_selector':
                $aMethod['name'] = 'getPairs';
                $aMethod['params'][1] = 'id';
                $aMethod['params'][2] = 'name';
                $sWhereClause .= "AND `tal`.`Active`='yes' AND (`tal`.`ID`='3' OR `tal`.`Purchasable`='yes' OR `tal`.`Removable`='yes')";
                break;
        }

        $sSql = "SELECT {select} FROM `sys_acl_levels` AS `tal` " . $sJoinClause . " WHERE 1 " . $sWhereClause . " {order} {limit}";

        $aMethod['params'][0] = str_replace(array('{select}', '{order}', '{limit}'), array($sSelectClause, $sOrderClause, $sLimitClause), $sSql);
        $aItems = call_user_func_array(array($this, $aMethod['name']), $aMethod['params']);

        if(!$bReturnCount)
            return $aItems;

        $aMethod['name'] = 'getOne';
        $aMethod['params'][0] = str_replace(array('{select}', '{order}', '{limit}'), array("COUNT(*)", "", ""), $sSql);

        return array(
            'items' => $aItems, 
            'count' => (int)call_user_func_array(array($this, $aMethod['name']), $aMethod['params'])
        );
    }

    public function updateLevels($aSet, $aWhere)
    {
        $sSql = "UPDATE `sys_acl_levels` SET " . $this->arrayToSQL($aSet, " AND ") . " WHERE " . $this->arrayToSQL($aWhere, " AND ");
        return (int)$this->query($sSql) > 0;
    }

    public function getPrices($aParams, $bReturnCount = false)
    {
        $aMethod = array('name' => 'getAll', 'params' => array(0 => 'query'));
        $sSelectClause = $sJoinClause = $sWhereClause = $sOrderClause = $sLimitClause = "";

        $sSelectClause = "
            `tap`.`id` AS `id`,
            `tap`.`level_id` AS `level_id`,
            `tap`.`name` AS `name`,
            `tap`.`caption` AS `caption`,
            `tap`.`description` AS `description`,
            `tap`.`details` AS `details`,
            `tap`.`period` AS `period`,
            `tap`.`period_unit` AS `period_unit`,
            `tap`.`price` AS `price`,
            `tap`.`trial` AS `trial`,
            `tap`.`immediate` AS `immediate`,
            `tap`.`added` AS `added`,
            `tap`.`order` AS `order`";

        if(!isset($aParams['order']) || empty($aParams['order']))
            $sOrderClause = "ORDER BY `tap`.`Order` ASC";

        switch($aParams['type']) {
            case 'by_id':
                $aMethod['name'] = 'getRow';
                $aMethod['params'][1] = array(
                    'id' => $aParams['value']
                );

                $sWhereClause .= "AND `tap`.`id`=:id";
                break;

            case 'by_id_full':
                $aMethod['name'] = 'getRow';
                $aMethod['params'][1] = array(
                    'id' => $aParams['value']
                );

                $sSelectClause .= ", `tal`.`Name` AS `level_name`, `tal`.`Description` AS `level_description`";
                $sJoinClause .= "LEFT JOIN `sys_acl_levels` AS `tal` ON `tap`.`level_id`=`tal`.`ID`";
                $sWhereClause .= "AND `tap`.`id`=:id";
                break;

            case 'by_name_full':
                $aMethod['name'] = 'getRow';
                $aMethod['params'][1] = array(
                    'name' => $aParams['value']
                );

                $sSelectClause .= ", `tal`.`Name` AS `level_name`, `tal`.`Description` AS `level_description`";
                $sJoinClause .= "LEFT JOIN `sys_acl_levels` AS `tal` ON `tap`.`level_id`=`tal`.`ID`";
                $sWhereClause .= "AND `tap`.`name`=:name";
                break;

            case 'by_level_id':
                $aMethod['params'][1] = array(
                    'level_id' => $aParams['value']
                );

                $sWhereClause .= "AND `tap`.`level_id`=:level_id";
                break;

            case 'by_level_id_duration':
                $aMethod['name'] = 'getRow';
                $aMethod['params'][1] = array(
                    'level_id' => $aParams['level_id'],
                    'period' => $aParams['period'],
                    'period_unit' => $aParams['period_unit'],
                );

                $sWhereClause .= "AND `tap`.`level_id`=:level_id AND `tap`.`period`=:period AND `tap`.`period_unit`=:period_unit";
                break;

            case 'all_full':
                $sSelectClause .= ", `tal`.`Name` AS `level_name`, `tal`.`Description` AS `level_description`";
                $sJoinClause .= "LEFT JOIN `sys_acl_levels` AS `tal` ON `tap`.`level_id`=`tal`.`ID`";
                break;
        }

        $sSql = "SELECT {select} FROM `" . $this->_oConfig->CNF['TABLE_PRICES'] . "` AS `tap` " . $sJoinClause . " WHERE 1 " . $sWhereClause . " {order} {limit}";

        $aMethod['params'][0] = str_replace(array('{select}', '{order}', '{limit}'), array($sSelectClause, $sOrderClause, $sLimitClause), $sSql);
        $aItems = call_user_func_array(array($this, $aMethod['name']), $aMethod['params']);

        if(!$bReturnCount)
            return $aItems;

        $aMethod['name'] = 'getOne';
        $aMethod['params'][0] = str_replace(array('{select}', '{order}', '{limit}'), array("COUNT(*)", "", ""), $sSql);

        return array(
            'items' => $aItems, 
            'count' => (int)call_user_func_array(array($this, $aMethod['name']), $aMethod['params'])
        );
    }

    public function getPriceOrderMax($iLevelId)
    {
        $sSql = $this->prepare("SELECT MAX(`order`) FROM `" . $this->_oConfig->CNF['TABLE_PRICES'] . "` WHERE `level_id`=?", $iLevelId);
        return (int)$this->getOne($sSql);
    }

    public function deletePrices($aWhere)
    {
        $CNF = &$this->_oConfig->CNF;

        $sWhereClause = $this->arrayToSQL($aWhere, " AND ");

        $aPrices = $this->getAll("SELECT * FROM `" . $CNF['TABLE_PRICES'] . "` WHERE " . $sWhereClause);
        if(!empty($aPrices) && is_array($aPrices)) {
            $oLanguage = BxDolStudioLanguagesUtils::getInstance();

            foreach($aPrices as $aPrice)
                $oLanguage->deleteLanguageString($aPrice['caption']);
        }

        return (int)$this->query("DELETE FROM `" . $CNF['TABLE_PRICES'] . "` WHERE " . $sWhereClause) > 0;
    }
    
    public function getLicenses($aParams, $bReturnCount = false)
    {
        $aMethod = ['name' => 'getAll', 'params' => [0 => 'query']];

        $sSelectClause = "`tl`.*";
        $sJoinClause = $sWhereClause = $sOrderClause = $sLimitClause = "";

        switch($aParams['type']) {
            case 'by_order':
                $aMethod['name'] = 'getRow';
                $aMethod['params'][1] = [
                    'order' => $aParams['order']
                ];

                $sWhereClause .= "AND `tl`.`order`=:order";
                break;

            case 'by_license':
                $aMethod['name'] = 'getRow';
                $aMethod['params'][1] = [
                    'license' => $aParams['license']
                ];

                $sWhereClause .= "AND `tl`.`license`=:license";
                break;
        }

        $sSql = "SELECT {select} FROM `" . $this->_oConfig->CNF['TABLE_LICENSES'] . "` AS `tl` " . $sJoinClause . " WHERE 1 " . $sWhereClause . " {order} {limit}";

        $aMethod['params'][0] = str_replace(['{select}', '{order}', '{limit}'], [$sSelectClause, $sOrderClause, $sLimitClause], $sSql);
        $aItems = call_user_func_array([$this, $aMethod['name']], $aMethod['params']);

        if(!$bReturnCount)
            return $aItems;

        $aMethod['name'] = 'getOne';
        $aMethod['params'][0] = str_replace(['{select}', '{order}', '{limit}'], ['COUNT(*)', '', ''], $sSql);

        return [
            'items' => $aItems, 
            'count' => (int)call_user_func_array([$this, $aMethod['name']], $aMethod['params'])
        ];
    }

    /**
     * Whether a profile has the license a level was set with, which was bought with the order.
     *
     * @param int    $iProfileId profile the license belongs to.
     * @param string $sOrder     order the license was bought with.
     * @param string $sLicense   the license a level was set with.
     * @param int    $iPriceId   when greater than zero, the price the license is for.
     * @param string $sType      when not empty, the type of the license.
     * @return boolean
     */
    public function isLicenseByOrder($iProfileId, $sOrder, $sLicense, $iPriceId = 0, $sType = '')
    {
        $CNF = &$this->_oConfig->CNF;

        $aBindings = [
            'profile_id' => (int)$iProfileId,
            'order' => $sOrder,
            'license' => $sLicense
        ];

        $sSql = "SELECT COUNT(*) FROM `" . $CNF['TABLE_LICENSES'] . "` AS `tl` WHERE `tl`.`profile_id`=:profile_id AND `tl`.`order`=:order AND `tl`.`license`=:license";
        if((int)$iPriceId > 0) {
            $aBindings['price_id'] = (int)$iPriceId;

            $sSql .= " AND `tl`.`price_id`=:price_id";
        }

        if(!empty($sType)) {
            $aBindings['type'] = $sType;

            $sSql .= " AND `tl`.`type`=:type";
        }

        return (int)$this->getOne($sSql, $aBindings) > 0;
    }

    /**
     * Get the licenses a profile bought with the order.
     *
     * @param int    $iProfileId profile the licenses belong to.
     * @param string $sOrder     order the licenses were bought with.
     * @return array the licenses, an empty array when there are none.
     */
    public function getLicensesByOrder($iProfileId, $sOrder)
    {
        $CNF = &$this->_oConfig->CNF;

        $aLicenses = $this->getColumn("SELECT `tl`.`license` FROM `" . $CNF['TABLE_LICENSES'] . "` AS `tl` WHERE `tl`.`profile_id`=:profile_id AND `tl`.`order`=:order", [
            'profile_id' => (int)$iProfileId,
            'order' => $sOrder
        ]);

        return is_array($aLicenses) ? $aLicenses : [];
    }

    public function insertLicense($aSet)
    {
        $sSetClause = $this->arrayToSQL($aSet);
        return (int)$this->query("INSERT INTO `" . $this->_oConfig->CNF['TABLE_LICENSES'] . "` SET " . $sSetClause) > 0;
    }

    public function updateLicenses($aSet, $aWhere)
    {
        $sSetClause = $this->arrayToSQL($aSet);
        $sWhereClause = $this->arrayToSQL($aWhere, " AND ");
        return (int)$this->query("UPDATE `" . $this->_oConfig->CNF['TABLE_LICENSES'] . "` SET " . $sSetClause . " WHERE " . $sWhereClause) > 0;
    }

    public function deleteLicenses($aWhere)
    {
        $sWhereClause = $this->arrayToSQL($aWhere, " AND ");
        return (int)$this->query("DELETE FROM `" . $this->_oConfig->CNF['TABLE_LICENSES'] . "` WHERE " . $sWhereClause) > 0;
    }
}

/** @} */
