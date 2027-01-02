<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Invites Invites
 * @ingroup     UnaModules
 *
 * @{
 */

class BxInvDb extends BxDolModuleDb
{
    protected $_oConfig;

    protected $_sTableInvites;
    protected $_sTableJoins;
    protected $_sTableRequests;

    /*
     * Constructor.
     */
    function __construct(&$oConfig)
    {
        parent::__construct($oConfig);

        $this->_oConfig = $oConfig;
        $CNF = $oConfig->CNF;
        $this->_sTableInvites = $CNF['TABLE_INVITES'];
        $this->_sTableJoins = $CNF['TABLE_JOINS'];
        $this->_sTableRequests = $CNF['TABLE_REQUESTS'];
    }

    public function getInvites($aParams, $bReturnCount = false)
    {
        $aMethod = array('name' => 'getAll', 'params' => array(0 => 'query'));
        $sSelectClause = $sJoinClause = $sWhereClause = $sOrderClause = $sLimitClause = "";

        $sSelectClause = "`{$this->_sTableInvites}`.*";

        switch($aParams['type']) {
            case 'count_by_account':
                $aMethod['name'] = 'getOne';
                $aMethod['params'][1] = array(
                    'account_id' => $aParams['value']
                );

                $sSelectClause = "COUNT(`{$this->_sTableInvites}`.`id`) AS `count`";
                $sWhereClause = "AND `{$this->_sTableInvites}`.`account_id`=:account_id ";
                $sLimitClause = "LIMIT 1";
                break;
            case 'count_by_request':
                $aMethod['name'] = 'getOne';
                $aMethod['params'][1] = array(
                    'request_id' => $aParams['value']
                );

                $sSelectClause = "COUNT(`{$this->_sTableInvites}`.`id`) AS `count`";
                $sWhereClause = "AND `{$this->_sTableInvites}`.`request_id`=:request_id ";
                $sLimitClause = "LIMIT 1";
                break;
            case 'account_by_request':
                $aMethod['name'] = 'getOne';
                $aMethod['params'][1] = array(
                    'request_id' => $aParams['value']
                );

                $sSelectClause = "MAX(`{$this->_sTableInvites}`.`joined_account_id`)";
                $sWhereClause = "AND joined_account_id IS NOT NULL AND `{$this->_sTableInvites}`.`request_id`=:request_id ";
                $sLimitClause = "LIMIT 1";
                break;
            case 'date_joined_by_request':
                $aMethod['name'] = 'getOne';
                $aMethod['params'][1] = array(
                    'request_id' => $aParams['value']
                );

                $sSelectClause = "MAX(`{$this->_sTableInvites}`.`date_joined`)";
                $sWhereClause = "AND joined_account_id IS NOT NULL AND `{$this->_sTableInvites}`.`request_id`=:request_id ";
                $sLimitClause = "LIMIT 1";
                break;
            case 'invites_code_by_single':
                $aMethod['name'] = 'getOne';
                $aMethod['params'][1] = array(
                    'keyvalue' => $aParams['value']
                );

                $sSelectClause = "GROUP_CONCAT(`{$this->_sTableInvites}`.`key` SEPARATOR ',')";
                $sWhereClause = "AND `{$this->_sTableInvites}`.`request_id` IN (SELECT `request_id` FROM `{$this->_sTableInvites}` WHERE `key`=:keyvalue ) ";
                $sLimitClause = "";
                break;

            case 'by_id':
                $aMethod['name'] = 'getRow';
                $aMethod['params'][1] = [
                    'id' => $aParams['id']
                ];

                $sWhereClause = "AND `{$this->_sTableInvites}`.`id`=:id ";
                $sLimitClause = "LIMIT 1";
                break;

            case 'by_key':
                $aMethod['name'] = 'getRow';
                $aMethod['params'][1] = [
                    'key' => $aParams['key']
                ];

                $sWhereClause = "AND `{$this->_sTableInvites}`.`key`=:key ";
                $sLimitClause = "LIMIT 1";
                break;
            
            case 'all':
                $aMethod['params'][1] = [
                    'request_id' => $aParams['value']
                ];

                $sWhereClause = "AND `{$this->_sTableInvites}`.`request_id`=:request_id ";
                break;

            case 'all_by_profile_id':
                $aMethod['params'][1] = [
                    'profile_id' => $aParams['profile_id']
                ];

                $sWhereClause = "AND `{$this->_sTableInvites}`.`profile_id`=:profile_id ";
                break;

            case 'profile_id_by_joined_account_id':
            case 'by_joined_account_id':
            case 'all_by_joined_account_id':
                $sJoinClause = "INNER JOIN `{$this->_sTableJoins}` AS `j` ON `j`.`invite_id`=`{$this->_sTableInvites}`.`id`";
                $sWhereClause = "AND `j`.`account_id`=:account_id";
                if($aParams['type'] == 'profile_id_by_joined_account_id') {
                    $aMethod['name'] = 'getOne';
                    $sSelectClause = "MAX(`{$this->_sTableInvites}`.`profile_id`)";
                    $aMethod['params'][1] = ['account_id' => $aParams['value']];
                }
                else {
                    $aMethod['params'][1] = ['account_id' => $aParams['account_id']];
                    $sSelectClause .= ", `j`.`account_id` AS `joined_account_id`, `j`.`date_joined`";
                    if($aParams['type'] == 'by_joined_account_id') {
                        $aMethod['name'] = 'getRow';
                        $sLimitClause = "LIMIT 1";
                    }
                }
                break;
        }

        $sSql = "SELECT {select} FROM `{$this->_sTableInvites}` " . $sJoinClause . " WHERE 1 " . $sWhereClause . " {order} {limit}";

        $aMethod['params'][0] = str_replace(array('{select}', '{order}', '{limit}'), array($sSelectClause, $sOrderClause, $sLimitClause), $sSql);
        $aEntries = call_user_func_array(array($this, $aMethod['name']), $aMethod['params']);

        if(!$bReturnCount)
            return $aEntries;

        $aMethod['name'] = 'getOne';
        $aMethod['params'][0] = str_replace(array('{select}', '{order}', '{limit}'), array("COUNT(*)", "", ""), $sSql);

        return array($aEntries, (int)call_user_func_array(array($this, $aMethod['name']), $aMethod['params']));
    }

    public function deleteInvites($aParams)
    {
        if(empty($aParams))
            return false;

        $aWhere = [];
        foreach($aParams as $sField => $mixedValue)
            $aWhere[] = 'i.' . $this->arrayToSQL([$sField => $mixedValue]);
        return $this->query("DELETE i, j FROM `{$this->_sTableInvites}` AS i
            LEFT JOIN `{$this->_sTableJoins}` AS j ON j.`invite_id` = i.`id`
            WHERE " . implode(' AND ', $aWhere));
    }

    public function deleteInvitesByAccount($aParams)
    {
        return $this->deleteInvites($aParams);
    }

    public function detachAccount($iAccountId)
    {
        $this->query("DELETE FROM `{$this->_sTableJoins}` WHERE `account_id`=:account", ['account' => $iAccountId]);
    }

    // The management grid and existing request filters read the most recent join.
    public function refreshLastJoin($iInviteId, $iDeletedAccountId)
    {
        $this->query("UPDATE `{$this->_sTableInvites}` AS i
            LEFT JOIN `{$this->_sTableJoins}` AS j ON j.`invite_id`=i.`id` AND j.`account_id`=(
                SELECT `account_id` FROM `{$this->_sTableJoins}` WHERE `invite_id`=:invite
                ORDER BY `date_joined` DESC, `account_id` DESC LIMIT 1)
            SET i.`joined_account_id`=j.`account_id`, i.`date_joined`=j.`date_joined`
            WHERE i.`id`=:id AND i.`joined_account_id`=:account",
            ['invite' => $iInviteId, 'id' => $iInviteId, 'account' => $iDeletedAccountId]);
    }

    public function getJoinHistory($iInviteId, $iStart, $iLimit)
    {
        $sLimit = $this->prepareAsString(' LIMIT ?, ?', (int)$iStart, (int)$iLimit);
        return $this->getAll("SELECT j.`account_id`, j.`date_joined`, a.`name`
            FROM `{$this->_sTableJoins}` AS j INNER JOIN `sys_accounts` AS a ON a.`id`=j.`account_id`
            WHERE j.`invite_id`=:invite ORDER BY j.`date_joined` DESC, j.`account_id` DESC" . $sLimit, ['invite' => $iInviteId]);
    }

    public function getSenderTotals($iAccountId, $iProfileId)
    {
        return $this->getRow("SELECT COUNT(DISTINCT i.`id`) AS `issued`, COUNT(DISTINCT j.`account_id`) AS `joined`
            FROM `{$this->_sTableInvites}` AS i LEFT JOIN `{$this->_sTableJoins}` AS j ON j.`invite_id`=i.`id`
            WHERE i.`account_id`=:account AND i.`profile_id`=:profile", ['account' => $iAccountId, 'profile' => $iProfileId]);
    }

    public function attachInviteToRequest($iReqestId, $iInviteId)
    {
        $aBindings = array(
            'request_id' => $iReqestId,
            'id' => $iInviteId
        );
        $this->query("UPDATE `{$this->_sTableInvites}` SET request_id=:request_id WHERE `id`=:id", $aBindings);
        $this->updateRequestStatusByRequestId(1, $iReqestId);
    }
     
    public function attachAccountIdToInvite($iAccountId, $sKey)
    {
        if((int)$iAccountId <= 0 || !is_string($sKey) || trim($sKey) === '')
            return;

        $aInvite = $this->getInvites(['type' => 'by_key', 'key' => $sKey]);
        if(!$aInvite)
            return;

        $aBindings = ['account' => (int)$iAccountId, 'date' => time(), 'id' => $aInvite['id']];
        // Claim single-use links once. A replay must not transfer a link to a new account.
        if(!$aInvite['multi'] && !$this->query("UPDATE `{$this->_sTableInvites}` SET `joined_account_id`=:account,
            `date_joined`=:date WHERE `id`=:id AND `joined_account_id` IS NULL", $aBindings))
            return;

        if(!$this->query("INSERT IGNORE INTO `{$this->_sTableJoins}` (`invite_id`, `account_id`, `date_joined`)
            SELECT `id`, :account, :date FROM `{$this->_sTableInvites}` WHERE `id`=:id", $aBindings))
            return;

        if($aInvite['multi'])
            $this->query("UPDATE `{$this->_sTableInvites}` SET `joined_account_id`=:account, `date_joined`=:date WHERE `id`=:id", $aBindings);

        $this->updateRequestStatusByInviteCode(3, $sKey);
    }

    public function updateDateSeenForInvite($sKey)
    {
        $this->query("UPDATE `{$this->_sTableInvites}` SET `date_seen`=:date_seen WHERE `key`=:keyvalue", [
            'date_seen' => time(),
            'keyvalue' => $sKey
        ]);

        $this->updateRequestStatusByInviteCode(2, $sKey);
    }

    public function insertInvite($aInvite)
    {
        return $this->query("INSERT INTO `{$this->_sTableInvites}` SET " . $this->arrayToSQL($aInvite)) !== false ? (int)$this->lastId() : false;
    }

    public function getRequests($aParams, $bReturnCount = false)
    {
        $aMethod = array('name' => 'getAll', 'params' => array(0 => 'query'));
        $sSelectClause = $sWhereClause = $sJoinClause = $sOrderClause = $sLimitClause = "";
        $sSelectClause = "`{$this->_sTableRequests}`.* ";

        switch($aParams['type']) {
            case 'by_id':
                $aMethod['name'] = 'getRow';
                $aMethod['params'][1] = array(
                    'id' => $aParams['value']
                );

                $sWhereClause = "AND `{$this->_sTableRequests}`.`id`=:id ";
                $sLimitClause = "LIMIT 1";
                break;

            case 'count_all':
                $aMethod['name'] = 'getOne';
                $sSelectClause = "COUNT(`{$this->_sTableRequests}`.`id`) AS `count`";
                break;
            case 'count_by_email':
                $aMethod['name'] = 'getOne';
                $sSelectClause = "COUNT(`{$this->_sTableRequests}`.`id`) AS `count`";
                $aMethod['params'][1] = array(
                    'email' => $aParams['value']
                );
                $sWhereClause = "AND `{$this->_sTableRequests}`.`email`=:email ";
                break;
        }

        $sSql = "SELECT {select} FROM `{$this->_sTableRequests}` " . $sJoinClause . " WHERE 1 " . $sWhereClause . " {order} {limit}";
       
        $aMethod['params'][0] = str_replace(array('{select}', '{order}', '{limit}'), array($sSelectClause, $sOrderClause, $sLimitClause), $sSql);
        $aEntries = call_user_func_array(array($this, $aMethod['name']), $aMethod['params']);

        if(!$bReturnCount)
            return $aEntries;

        $aMethod['name'] = 'getOne';
        $aMethod['params'][0] = str_replace(array('{select}', '{order}', '{limit}'), array("COUNT(*)", "", ""), $sSql);

        return array($aEntries, (int)call_user_func_array(array($this, $aMethod['name']), $aMethod['params']));
    }
    
    public function getDataForCharts($iDateFrom, $iDateTo, $isInvited = false)
    {
        $aBindings = array(
            'datefrom' => $iDateFrom,
            'dateto' => $iDateTo
        );
        $sTable = $isInvited ? $this->_sTableJoins : $this->_sTableInvites;
        $sDate = $isInvited ? 'date_joined' : 'date';
        return $this->getAll("SELECT DATE(FROM_UNIXTIME(`$sDate`)) AS `period`, YEAR(FROM_UNIXTIME(`$sDate`)) AS `year`,
            COUNT(*) AS `count` FROM `$sTable` WHERE `$sDate` >= :datefrom AND `$sDate` <= :dateto
            GROUP BY `period`, `year` ORDER BY `year`, `period` ASC", $aBindings);
    }

    public function getInitValueForCharts($iDateFrom, $isInvited = false)
    {
        $sTable = $isInvited ? $this->_sTableJoins : $this->_sTableInvites;
        $sDate = $isInvited ? 'date_joined' : 'date';
        return $this->getOne("SELECT COUNT(*) FROM `$sTable` WHERE `$sDate` < :datefrom", ['datefrom' => $iDateFrom]);
    }

    private function updateRequestStatusByRequestId($iStatus, $iReqestId)
    {
        $aBindings = array(
            'request_id' => $iReqestId,
            'status' => $iStatus
        );
        $this->query("UPDATE `{$this->_sTableRequests}` SET `status`=:status WHERE `id`=:request_id AND `status` < :status", $aBindings);
    }
    
    private function updateRequestStatusByInviteCode($iStatus, $sKey)
    {
        $iReqestId = $this->getOne("SELECT request_id FROM `{$this->_sTableInvites}` WHERE `key`=:keyvalue", array('keyvalue' => $sKey));
        if ($iReqestId != "")
            $this->updateRequestStatusByRequestId($iStatus, $iReqestId);
    }
}

/** @} */
