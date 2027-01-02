<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

class BxDolRecommendationQuery extends BxDolDb
{
    public static $sTableObjects = 'sys_objects_recommendation';
    public static $sTableCriteria = 'sys_recommendation_criteria';
    public static $sTableData = 'sys_recommendation_data';
            
    protected $_aObject;

    public function __construct()
    {
        parent::__construct();

        $this->_aObject = [];
    }

    static public function getObjects($bActiveOnly = true)
    {
        $sWhereClause = "";
        if($bActiveOnly)
            $sWhereClause = " AND `active` = 1";

        return BxDolDb::getInstance()->getAllWithKey("SELECT * FROM `" . self::$sTableObjects . "` WHERE 1" . $sWhereClause, 'name');
    }

    static public function getObject($sName)
    {
        $oDb = BxDolDb::getInstance();

        $aObject = $oDb->getRow("SELECT * FROM `" . self::$sTableObjects . "` WHERE `name` = :name", ['name' => $sName]);
        if(!$aObject || !is_array($aObject))
            return false;
        
        $aCriteria = $oDb->getAllWithKey("SELECT * FROM `" . self::$sTableCriteria . "` WHERE `object_id` = :object_id AND `weight` > 0 AND `active` = 1 ORDER BY `weight` DESC", 'name', ['object_id' => $aObject['id']]);
        if(!$aCriteria || !is_array($aCriteria))
            return false;

        $aObject['weights'] = $oDb->getPairs("SELECT `name`, `weight` FROM `" . self::$sTableCriteria . "` WHERE `object_id` = :object_id AND `weight` > 0 AND `active` = 1 ORDER BY `weight` DESC", 'name', 'weight', ['object_id' => $aObject['id']]);

        return [
            'object' => $aObject,
            'criteria' => $aCriteria
        ];
    }

    public function init($aObject = [])
    {
        if(empty($aObject) || !is_array($aObject)) 
            return;

        $this->_aObject = $aObject;
    }

    public function clean($iProfileId, $iObjectId, $bAll = false)
    {
        $sWhereClause = "";
        if(!$bAll)
            $sWhereClause = " AND `item_reducer` = 0";

        return $this->query("DELETE FROM `" . self::$sTableData . "` WHERE `profile_id` = :profile_id AND `object_id` = :object_id" . $sWhereClause, [
            'profile_id' => $iProfileId,
            'object_id' => $iObjectId
        ]);
    }

    public function add($iProfileId, $iObjectId, $iItemId, $sItemType, $iItemValue)
    {
        return $this->query("INSERT INTO `" . self::$sTableData . "` (`profile_id`, `object_id`, `item_id`, `item_type`, `item_value`) VALUES (:profile_id, :object_id, :item_id, :item_type, :item_value) ON DUPLICATE KEY UPDATE `item_value` = :item_value", [
            'profile_id' => $iProfileId,
            'object_id' => $iObjectId,
            'item_id' => $iItemId, 
            'item_type' => $sItemType,
            'item_value' => $iItemValue
        ]) !== false;
    }
    
    public function update($iProfileId, $iObjectId, $iItemId, $aSet)
    {
        if(empty($aSet) || !is_array($aSet))
            return false;

        return $this->query("UPDATE `" . self::$sTableData . "` SET " . $this->arrayToSQL($aSet) . " WHERE `profile_id` = :profile_id AND `object_id` = :object_id AND `item_id` = :item_id ", [
            'profile_id' => $iProfileId,
            'object_id' => $iObjectId,
            'item_id' => $iItemId
        ]) !== false;
    }

    public function delete($iProfileId, $iObjectId, $iItemId)
    {
        return $this->query("DELETE FROM `" . self::$sTableData . "` WHERE `profile_id` = :profile_id AND `object_id` = :object_id AND `item_id` = :item_id ", [
            'profile_id' => $iProfileId,
            'object_id' => $iObjectId,
            'item_id' => $iItemId
        ]) !== false;
    }

    public function get($iProfileId, $iObjectId, $aParams = [])
    {
        $iThreshold = isset($aParams['threshold']) ? (int)$aParams['threshold'] : 0;

        $aMethod = ['name' => 'getPairs', 'params' => [0 => 'query', 1 => 'id', 2 => 'value']];

        $sSelectClause = "`d`.`item_id` AS `id`, (`d`.`item_value` - `d`.`item_reducer`) AS `value`";

        $sWhereClause = "";
        if(!empty($aParams['type']))
            $sWhereClause .= " AND `d`.`item_type` IN (" . $this->implode_escape(is_array($aParams['type']) ? $aParams['type'] : [$aParams['type']]) . ")";

        $sWhereClause .= $this->_getConnectedExclusionWhere();

        $sOrderClause = "ORDER BY `value` DESC, `d`.`item_id` ASC";

        $sLimitClause = "";
        if(isset($aParams['start']) && !empty($aParams['per_page']))
            $sLimitClause = " LIMIT " . max(0, (int)$aParams['start']) . ", " . max(1, (int)$aParams['per_page']);

        if(isset($aParams['count_only']) && $aParams['count_only'] === true) {
            $aMethod = ['name' => 'getOne', 'params' => [0 => 'query']];

            $sSelectClause = "COUNT(`d`.`id`)";
            $sOrderClause = "";
            $sLimitClause = "";
        }

        $aMethod['params'][0] = "SELECT " . $sSelectClause . " FROM `" . self::$sTableData . "` AS `d` WHERE `d`.`profile_id` = :profile_id AND `d`.`object_id` = :object_id AND `d`.`item_id` <> `d`.`profile_id` AND (`d`.`item_value` - `d`.`item_reducer`) >= :threshold" . $sWhereClause . " " . $sOrderClause . " " . $sLimitClause;
        $aMethod['params'][] = [
            'profile_id' => $iProfileId,
            'object_id' => $iObjectId,
            'threshold' => $iThreshold
        ];

        return call_user_func_array([$this, $aMethod['name']], $aMethod['params']);
    }

    protected function _getConnectedExclusionWhere()
    {
        if(empty($this->_aObject['connection']))
            return '';

        $aConnection = BxDolConnectionQuery::getConnectionObject($this->_aObject['connection']);
        if(empty($aConnection) || empty($aConnection['table']) || !preg_match('/^[a-zA-Z0-9_]+$/', $aConnection['table']))
            return '';

        $sTable = $aConnection['table'];
        $sWhere = " AND NOT EXISTS (SELECT 1 FROM `{$sTable}` AS `co` WHERE `co`.`initiator` = `d`.`profile_id` AND `co`.`content` = `d`.`item_id`)";
        if(isset($aConnection['type']) && $aConnection['type'] === 'mutual')
            $sWhere .= " AND NOT EXISTS (SELECT 1 FROM `{$sTable}` AS `ci` WHERE `ci`.`initiator` = `d`.`item_id` AND `ci`.`content` = `d`.`profile_id`)";

        if (in_array($this->_aObject['connection'], ['sys_profiles_friends', 'sys_profiles_subscriptions'], true))
            $sWhere .= " AND NOT EXISTS (SELECT 1 FROM `sys_profile_blocks` AS `bo` WHERE `bo`.`profile` = `d`.`profile_id` AND `bo`.`blocked` = `d`.`item_id`)
                AND NOT EXISTS (SELECT 1 FROM `sys_profile_blocks` AS `bi` WHERE `bi`.`profile` = `d`.`item_id` AND `bi`.`blocked` = `d`.`profile_id`)";

        if($this->_aObject['connection'] === 'sys_profiles_friends')
            $sWhere .= " AND NOT EXISTS (SELECT 1 FROM `sys_profiles` AS `viewer`
                INNER JOIN `sys_profiles` AS `candidate` ON `candidate`.`account_id` = `viewer`.`account_id`
                WHERE `viewer`.`id` = `d`.`profile_id` AND `candidate`.`id` = `d`.`item_id` AND `viewer`.`account_id` > 0)";

        return $sWhere;
    }

    public function getFriendRecommendationsBySharedContext($iProfileId, $sConnectionTable, $iPoints)
    {
        $iProfileId = (int)$iProfileId;
        $iPoints = (int)$iPoints;
        if(!$iProfileId || empty($sConnectionTable) || !preg_match('/^[a-zA-Z0-9_]+$/', $sConnectionTable))
            return [];

        $sQuery = "SELECT `tm`.`initiator` AS `id`, COUNT(*) * :points AS `value`
            FROM `{$sConnectionTable}` AS `tg`
            INNER JOIN `{$sConnectionTable}` AS `tm`
                ON `tg`.`content` = `tm`.`content`
                AND `tm`.`initiator` <> :profile_id1
                AND `tm`.`initiator` NOT IN (SELECT `content` FROM `sys_profiles_conn_friends` WHERE `initiator` = :profile_id2)
                AND `tm`.`initiator` NOT IN (SELECT `initiator` FROM `sys_profiles_conn_friends` WHERE `content` = :profile_id3)
                AND `tm`.`mutual` = '1'
            WHERE `tg`.`initiator` = :profile_id4 AND `tg`.`mutual` = '1'
            GROUP BY `id`
            ORDER BY `value` DESC";

        return $this->getPairs($sQuery, 'id', 'value', [
            'points' => $iPoints,
            'profile_id1' => $iProfileId,
            'profile_id2' => $iProfileId,
            'profile_id3' => $iProfileId,
            'profile_id4' => $iProfileId,
        ]);
    }

    public function getBy($aParams)
    {
        $aMethod = ['name' => 'getAll', 'params' => [0 => 'query']];

    	$sFieldsClause = "*"; 
    	$sJoinClause = $sWhereClause = $sGroupClause = $sLimitClause = $sOrderClause = "";

    	switch($aParams['type']) {              
            case 'profile_object_ids':
                $aMethod['params'][1] = [
                    'profile_id' => $aParams['profile_id'],
                    'object_id' => $aParams['object_id']
                ];

                $sWhereClause = " AND `profile_id`=:profile_id AND `object_id`=:object_id";
                break;

            case 'all':
                break;
    	}

        $sOrderClause = $sOrderClause ? "ORDER BY " . $sOrderClause : "";
        $sLimitClause = $sLimitClause ? "LIMIT " . $sLimitClause : "";

        $aMethod['params'][0] = "SELECT
            " . $sFieldsClause . "
            FROM `" . self::$sTableData . "` " . $sJoinClause . "
            WHERE 1" . $sWhereClause . " " . $sGroupClause . " " . $sOrderClause . " " . $sLimitClause;

        return call_user_func_array([$this, $aMethod['name']], $aMethod['params']);
    }

    public function getItem($iProfileId, $iObjectId, $iItemId)
    {
        return $this->getRow("SELECT * FROM `" . self::$sTableData . "` WHERE `profile_id` = :profile_id AND `object_id` = :object_id AND `item_id` = :item_id", [
            'profile_id' => $iProfileId,
            'object_id' => $iObjectId,
            'item_id' => $iItemId
        ]);
    }
}

/** @} */
