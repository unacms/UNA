<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * @see BxDolScore
 */
class BxDolScoreQuery extends BxDolObjectQuery
{
    protected $_sTriggerFieldScore;
    protected $_sTriggerFieldCup;
    protected $_sTriggerFieldCdown;

    protected $_iPostTimeout;

    public function __construct(&$oModule)
    {
        parent::__construct($oModule);

        $aSystem = $this->_oModule->getSystemInfo();
        $this->_sTriggerFieldScore = $aSystem['trigger_field_score'];
        $this->_sTriggerFieldCup = $aSystem['trigger_field_cup'];
        $this->_sTriggerFieldCdown = $aSystem['trigger_field_cdown'];

        $this->_iPostTimeout = (int)$aSystem['post_timeout'];

        $this->_sMethodGetEntry = 'getScore';
    }

    public function getPerformedBy($iObjectId, $aParams = [], $iStart = 0, $iPerPage = 0)
    {
        $aBindings = [
            'object_id' => $iObjectId
        ];
        $sWhereClause = " AND `object_id`=:object_id";

        if(!empty($aParams['type'])) {
            $sWhereClause .= " AND `type`=:type";
            $aBindings['type'] = $aParams['type'];
        }

        $sLimitClause = "";
        if(!empty($aParams['per_page']))
            $sLimitClause = $this->prepareAsString(" LIMIT ?, ?", $aParams['start'], $aParams['per_page']);

        $sQuery = "SELECT 
            	`author_id` AS `id`, 
            	`type` AS `vote_type`, 
            	`date` AS `vote_date` 
            FROM `{$this->_sTableTrack}` 
            WHERE 1" . $sWhereClause . $sLimitClause;

        return $this->getAll($sQuery, $aBindings);
    }

    public function isPostTimeoutEnded($iObjectId, $iAuthorId, $sAuthorIp)
    {
        return empty($this->getCurrentTrack($iObjectId, $iAuthorId, $sAuthorIp));
    }

    // Older votes still contribute to the score but cannot be changed.
    public function getCurrentTrack($iObjectId, $iAuthorId, $sAuthorIp)
    {
        if(!$this->_iPostTimeout)
            return [];

        $aBindings = [
            'object' => $iObjectId,
            'author' => $iAuthorId,
            'since' => time() - $this->_iPostTimeout
        ];
        $sGuest = '';
        if(!$iAuthorId) {
            $sGuest = " AND `author_nip` = :ip";
            $aBindings['ip'] = bx_get_ip_hash($sAuthorIp);
        }

        return $this->getRow("SELECT * FROM `{$this->_sTableTrack}`
            WHERE `object_id` = :object AND `author_id` = :author AND `date` > :since" . $sGuest . "
            ORDER BY `date` DESC, `id` DESC LIMIT 1", $aBindings);
    }

    public function getVote($iObjectId)
    {
        $aResult = $this->getRow("SELECT `count_up`, `count_down`, `count_up` - `count_down` AS `score` FROM {$this->_sTable} WHERE `object_id` = :object_id LIMIT 1", array(
            'object_id' => $iObjectId
        ));

        if(empty($aResult) || !is_array($aResult))
            $aResult = array('count_up' => 0, 'count_down' => 0, 'score' => 0);

        return $aResult;
    }

    /**
     * For backward compatibility. Can be removed in UNA 16.
     */
    public function getScore($iObjectId)
    {
        return $this->getVote($iObjectId);
    }

    public function putVote($iObjectId, $iAuthorId, $sAuthorIp, $aData, $bUndo = false)
    {
        $sType = $aData['type'] ?? '';
        if(!in_array($sType, [BX_DOL_SCORE_DO_UP, BX_DOL_SCORE_DO_DOWN], true))
            return false;

        if($bUndo) {
            $aTrack = $aData['previous'] ?? $this->getCurrentTrack($iObjectId, $iAuthorId, $sAuthorIp);
            return $this->_changeVote($iObjectId, $iAuthorId, $sAuthorIp, $aTrack, $sType);
        }

        $sQuery = "INSERT INTO `{$this->_sTable}` SET `object_id` = :object, `count_{$sType}` = 1
            ON DUPLICATE KEY UPDATE `count_{$sType}` = `count_{$sType}` + 1";
        if(!(int)$this->query($sQuery, ['object' => $iObjectId]))
            return false;

        if((int)$this->query("INSERT INTO `{$this->_sTableTrack}` SET " . $this->arrayToSQL([
            'object_id' => $iObjectId, 
            'author_id' => $iAuthorId, 
            'author_nip' => bx_get_ip_hash($sAuthorIp), 
            'type' => $sType, 
            'date' => time()
        ])) > 0)
            return $this->lastId();

        return false;
    }

    public function getLegend($iObjectId)
    {
    	$sQuery = $this->prepare("SELECT `type` AS `type`, COUNT(`type`) AS `count` FROM `{$this->_sTableTrack}` WHERE `object_id` = ? GROUP BY `type`", $iObjectId);

    	return $this->getAllWithKey($sQuery, 'type');
    }

    public function getSqlParts($sMainTable, $sMainField)
    {
    	$aResult = parent::getSqlParts($sMainTable, $sMainField);
        if(empty($aResult))
            return $aResult;

		$aResult['fields'] = ", `{$this->_sTable}`.`count_up` AS `score_cup`, `{$this->_sTable}`.`count_down` AS `score_cdown`, (`{$this->_sTable}`.`count_up` - `{$this->_sTable}`.`count_down`) AS `score` ";
        return $aResult;
    }

    protected function _changeVote($iObjectId, $iAuthorId, $sAuthorIp, $aTrack, $sType)
    {
        $sOld = $aTrack['type'] ?? '';
        if(!in_array($sOld, [BX_DOL_SCORE_DO_UP, BX_DOL_SCORE_DO_DOWN], true))
            return false;

        // Guard against a concurrent cancellation or switch. A guest never owns a member's vote.
        $aBindings = [
            'id' => $aTrack['id'],
            'object' => $iObjectId,
            'author' => $iAuthorId,
            'old' => $sOld,
            'since' => time() - $this->_iPostTimeout
        ];
        $sJoin = "`{$this->_sTableTrack}` t JOIN `{$this->_sTable}` s ON s.object_id = t.object_id";
        $sWhere = " WHERE t.id = :id AND t.object_id = :object AND t.author_id = :author
            AND t.type = :old AND t.date > :since AND s.`count_{$sOld}` > 0";
        if(!$iAuthorId) {
            $sWhere .= " AND t.author_nip = :ip";
            $aBindings['ip'] = bx_get_ip_hash($sAuthorIp);
        }

        if($sOld !== $sType) {
            $aBindings['new'] = $sType;
            $sQuery = "UPDATE " . $sJoin . " SET t.type = :new,
                s.`count_{$sOld}` = s.`count_{$sOld}` - 1, s.`count_{$sType}` = s.`count_{$sType}` + 1" . $sWhere;
            return (int)$this->query($sQuery, $aBindings) ? $aTrack['id'] : false;
        }

        if(!(int)$this->query("DELETE t FROM " . $sJoin . $sWhere, $aBindings))
            return false;

        $sQuery = "UPDATE `{$this->_sTable}` SET `count_{$sOld}` = `count_{$sOld}` - 1 WHERE `object_id` = :object";
        return (int)$this->query($sQuery, ['object' => $iObjectId]) ? $aTrack['id'] : false;
    }

    protected function _updateTriggerTable($iObjectId, $aEntry)
    {
        $aSet = array(
            $this->_sTriggerFieldScore => $aEntry['score'],
            $this->_sTriggerFieldCup => $aEntry['count_up'],
            $this->_sTriggerFieldCdown => $aEntry['count_down']
        );

        return (int)$this->query("UPDATE `{$this->_sTriggerTable}` SET " . $this->arrayToSQL($aSet) . " WHERE `{$this->_sTriggerFieldId}` = :object_id", array(
        	'object_id' => $iObjectId
        )) > 0;
    }

    protected function _deleteAuthorEntriesTableMain($aTrack)
    {
        return $this->query("UPDATE `{$this->_sTable}` SET `count_" . $aTrack['type'] . "`=`count_" . $aTrack['type'] . "`-1 WHERE `object_id`=:object_id", array(
        	'object_id' => $aTrack['object_id']
        ));
    }

    protected function _deleteAuthorEntriesTableTrigger($aTrack)
    {
        $aScore = $this->getScore($aTrack['object_id']);

        return $this->_updateTriggerTable($aTrack['object_id'], $aScore);
    }
}

/** @} */
