<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Forum Forum
 * @ingroup     UnaModules
 *
 * @{
 */

/*
 * Module database queries
 */
class BxForumDb extends BxBaseModTextDb
{
    public function __construct(&$oConfig)
    {
        parent::__construct($oConfig);
    }

    /**
     * Slot zero belongs to the first reply after a visit. The unique key arbitrates
     * concurrent replies. Other events keep their own slot and never trigger a
     * second alert via a direct reply or a subscription to the person who replied.
     */
    public function recordReplyAlerts($iEvent, $aEvent, $sConnection)
    {
        $aParams = ['event' => (int)$iEvent, 'comment' => (int)$aEvent['subobject_id']];
        $sInsert = "INSERT IGNORE INTO `bx_forum_reply_alerts` (discussion_id, profile_id, comment_id, event_id, slot, deliver) ";
        $sReaders = "SELECT d.id, d.author AS profile_id, m.cmt_author_id FROM `bx_forum_cmts` m
            JOIN `bx_forum_discussions` d ON d.id = m.cmt_object_id WHERE m.cmt_id = :comment
            UNION ALL
            SELECT m.cmt_object_id, s.initiator, m.cmt_author_id FROM `bx_forum_cmts` m
            JOIN `bx_forum_subscribers` s ON s.content = m.cmt_object_id WHERE m.cmt_id = :comment";

        $this->query($sInsert . "SELECT r.id, r.profile_id, :comment, :event, 0, 1
            FROM ($sReaders) r WHERE r.profile_id > 0 AND r.profile_id <> r.cmt_author_id", $aParams);

        // Only direct recipients and followers could get the same event another
        // way. Don't store a muted row for every subscriber on every reply.
        $sMute = "SELECT r.id, r.profile_id, :comment, :event, :event, 0 FROM ($sReaders) r ";
        $sQuery = $sMute . "WHERE r.profile_id IN (:owner, :target)";
        $aParams['owner'] = (int)$aEvent['owner_id'];
        $aParams['target'] = (int)$aEvent['object_owner_id'];
        $oConnection = BxDolConnection::getObjectInstance($sConnection);
        if ($oConnection) {
            $aFollowers = $oConnection->getConnectedInitiatorsAsSQLParts('r', 'profile_id', $aParams['owner']);
            if (!empty($aFollowers['join']))
                $sQuery .= " UNION ALL " . $sMute . $aFollowers['join'];
        }
        $this->query($sInsert . $sQuery, $aParams);
    }

    public function readReplies($iDiscussion, $iProfile, $iComment)
    {
        $this->query("UPDATE `bx_forum_reply_alerts` SET slot = event_id
            WHERE discussion_id = :discussion AND profile_id = :profile AND slot = 0 AND comment_id <= :comment",
            ['discussion' => (int)$iDiscussion, 'profile' => (int)$iProfile, 'comment' => (int)$iComment]);
    }

    public function getReplyPushRecipients($iEvent)
    {
        return $this->getPairs("SELECT profile_id, (deliver AND slot = 0) AS pending
            FROM `bx_forum_reply_alerts` WHERE event_id = :event", 'profile_id', 'pending', ['event' => (int)$iEvent]);
    }

    public function filterReplyAlerts(&$a)
    {
        if (empty($a['owner_id']) || !in_array($a['type'], [BX_BASE_MOD_NTFS_TYPE_OBJECT_OWNER, BX_BASE_MOD_NTFS_TYPE_CONNECTIONS, BX_NTFS_TYPE_OBJECT_OWNER_AND_CONNECTIONS]))
            return;

        $a['join_clause'] .= $this->prepareAsString(" LEFT JOIN `bx_forum_reply_alerts` fra
            ON fra.event_id = `{$a['table']}`.id AND fra.profile_id = ?
            AND `{$a['table']}`.type = 'bx_forum' AND `{$a['table']}`.subobject_id = fra.comment_id
            AND `{$a['table']}`.action IN ('commentPost', 'replyPost') ", (int)$a['owner_id']);
        $sPersonal = $a['type'] == BX_BASE_MOD_NTFS_TYPE_CONNECTIONS ? '0' : 'fra.deliver = 1';
        $a['where_clause_type'] = " AND ($sPersonal OR (fra.event_id IS NULL " . $a['where_clause_type'] . ")) ";
    }

    public function deleteReplyAlerts($iDiscussion, $iProfile = 0)
    {
        $this->query("DELETE FROM `bx_forum_reply_alerts` WHERE discussion_id = :discussion" .
            ($iProfile ? " AND profile_id = " . (int)$iProfile : ""), ['discussion' => (int)$iDiscussion]);
    }

    public function deleteCommentAlerts($iComment)
    {
        $this->query("DELETE FROM `bx_forum_reply_alerts` WHERE comment_id = :comment", ['comment' => (int)$iComment]);
    }

    public function deleteProfileAlerts($iProfile)
    {
        $this->query("DELETE FROM `bx_forum_reply_alerts` WHERE profile_id = :profile", ['profile' => (int)$iProfile]);
    }

    public function updateEntries($aSet, $aWhere)
    {
        $sQuery = "UPDATE `" . $this->_oConfig->CNF['TABLE_ENTRIES'] . "` SET " . $this->arrayToSQL($aSet) . " WHERE " . (!empty($aWhere) ? $this->arrayToSQL($aWhere, ' AND ') : "1");
        return (int)$this->query($sQuery) > 0;
    }

    public function updateLastCommentTimeProfile($iConversationId, $iProfileId, $iCommentId, $iTimestamp)
    {
        $sQuery = $this->prepare("UPDATE `" . $this->getPrefix() . "discussions` SET `lr_profile_id` = ?, `lr_timestamp` = ?, `lr_comment_id` = ? WHERE `id` = ?", $iProfileId, $iTimestamp, $iCommentId, $iConversationId);
        return $this->query($sQuery);
    }

    public function getComments($aParams)
    {
    	$CNF = &$this->_oConfig->CNF;

    	$aMethod = array('name' => 'getAll', 'params' => array(0 => 'query'));

    	$sFieldsClause = "`te`.*"; 
    	$sJoinClause = $sWhereClause = $sGroupClause = $sOrderClause = $sLimitClause = "";

    	switch($aParams['type']) {
    	    case 'entry_last':
    	        $aMethod['name'] = 'getRow';
    	        $aMethod['params'][1]['cmt_object_id'] = $aParams['entry_id'];
    	        $sWhereClause = " AND `te`.`cmt_object_id` = :cmt_object_id";
    	        $sOrderClause = "`te`.`cmt_time` DESC";
    	        $sLimitClause = "1";
    	        break;

    	    case 'entries_author_search':
    			$aMethod['name'] = 'getColumn';
    			$sFieldsClause = "`te`.`cmt_object_id`"; 
    			$sWhereClause = " AND `te`.`cmt_author_id` IN (" . $this->implode_escape($aParams['author']) . ")";
    			$sGroupClause = "`te`.`cmt_object_id`";
    			break;

    		case 'entries_keyword_search':
    			$aMethod['name'] = 'getColumn';
    			$sFieldsClause = "`te`.`cmt_object_id`"; 
    			$sWhereClause = " AND `te`.`cmt_text` LIKE " . $this->escape("%" . $aParams['keyword'] . "%");
    			$sGroupClause = "`te`.`cmt_object_id`";
    			break;

			case 'author_comments':
				$aMethod['name'] = 'getPairs';
				$sFieldsClause = "`te`.`cmt_author_id`, COUNT(`te`.`cmt_id`) AS `cmt_count`";
				$sWhereClause = $this->prepareAsString(" AND `te`.`cmt_object_id`=? ", $aParams['object_id']);
				$sGroupClause = "`te`.`cmt_author_id`";
				$aMethod['params'][1] = "cmt_author_id";
				$aMethod['params'][2] = "cmt_count";
				break;
    	}

    	$sGroupClause = $sGroupClause ? "GROUP BY " . $sGroupClause : "";
		$sOrderClause = $sOrderClause ? "ORDER BY " . $sOrderClause : "";
		$sLimitClause = $sLimitClause ? "LIMIT " . $sLimitClause : "";

		$aMethod['params'][0] = "SELECT
				" . $sFieldsClause . "
            FROM `" . $this->getPrefix() . "cmts` AS `te`" . $sJoinClause . "
            WHERE 1" . $sWhereClause . " " . $sGroupClause . " " . $sOrderClause . " " . $sLimitClause;

        return call_user_func_array(array($this, $aMethod['name']), $aMethod['params']);
    }

    public function getUnrepliedDiscussionsNum ($iProfileId)
    {
        $CNF = &$this->_oConfig->CNF;

        $sQuery = $this->prepare("SELECT COUNT(`te`.`id`)
            FROM `" . $CNF['TABLE_ENTRIES'] . "` AS `te`
            WHERE `te`.`author`=? AND `te`.`lr_profile_id`<>?", $iProfileId, $iProfileId);

        return $this->getOne($sQuery);
    }

    public function updateStatus($sAction, $aContentInfo)
    {
        $CNF = &$this->_oConfig->CNF;

        $aActions = array(
            'stick' => array($CNF['FIELD_STICK'] => 1),
            'unstick' => array($CNF['FIELD_STICK'] => 0),
            'lock' =>  array($CNF['FIELD_LOCK'] => 1),
            'unlock' =>  array($CNF['FIELD_LOCK'] => 0),
            'resolve' =>  array($CNF['FIELD_RESOLVE'] => 1),
            'unresolve' =>  array($CNF['FIELD_RESOLVE'] => 0),
            'hide' =>  array($CNF['FIELD_STATUS_ADMIN'] => 'hidden'),
            'unhide' =>  array($CNF['FIELD_STATUS_ADMIN'] => 'active')
        );

        return $this->updateEntries($aActions[$sAction], array($CNF['FIELD_ID'] => $aContentInfo[$CNF['FIELD_ID']]));
    }

    public function insertCategory($aSet)
    {
        $sQuery = "INSERT INTO `" . $this->getPrefix() . "categories` SET " . $this->arrayToSQL($aSet);
        return (int)$this->query($sQuery) > 0;
    }

    public function getCategories($aParams)
    {
        $aMethod = array('name' => 'getAll', 'params' => array(0 => 'query'));
        $sSelectClause = $sJoinClause = $sWhereClause = $sGroupClause = $sOrderClause = $sLimitClause = "";

        if(!isset($aParams['order']) || empty($aParams['order']))
           $sOrderClause = "ORDER BY `tc`.`category` ASC";

        switch($aParams['type']) {
            case 'by_category':
                $aMethod['name'] = 'getRow';
                $aMethod['params'][1] = array(
                        'category' => $aParams['category']
                );

                $sWhereClause = " AND `tc`.`category`=:category ";
                break;

            case 'all_pairs':
                $aMethod['name'] = 'getPairs';
                $aMethod['params'][1] = 'category';
                $aMethod['params'][2] = 'visible_for_levels';
                break;

            case 'all_with_key':
                $aMethod['name'] = 'getAllWithKey';
                $aMethod['params'][1] = 'category';
                break;
        }

        $aMethod['params'][0] = "SELECT 
                `tc`.*" . $sSelectClause . " 
            FROM `" . $this->getPrefix() . "categories` AS `tc` " . $sJoinClause . "
            WHERE 1 " . $sWhereClause . " " . $sGroupClause . " " . $sOrderClause . " " . $sLimitClause;
        return call_user_func_array(array($this, $aMethod['name']), $aMethod['params']);
    }
}

/** @} */
