<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Polls Polls
 * @ingroup     UnaModules
 *
 * @{
 */

/*
 * Module database queries
 */
class BxPollsDb extends BxBaseModTextDb
{
    function __construct(&$oConfig)
    {
        parent::__construct($oConfig);
    }

    public function getContentInfoById ($iContentId, $bForceGet = false)
    {
        $aContentInfo = parent::getContentInfoById($iContentId, $bForceGet);
        if(!empty($aContentInfo) && is_array($aContentInfo))
            $aContentInfo['salt'] = $this->_oConfig->getSalt();

        return $aContentInfo;
    }

    /**
     * The rows of these polls in one query, each with its salt as getContentInfoById gives it
     * (API v2 reads a page of polls at once).
     */
    public function getContentInfoByIds($aIds)
    {
        $aRows = parent::getContentInfoByIds($aIds);
        foreach($aRows as $iId => $aRow)
            $aRows[$iId]['salt'] = $this->_oConfig->getSalt();

        return $aRows;
    }

    /**
     * The answers of these polls in one query, in each poll's order.
     * @return array poll id => array of answer rows
     */
    public function getSubentriesByEntries($aEntryIds)
    {
        $CNF = &$this->_oConfig->CNF;

        $aEntryIds = array_values(array_unique(array_filter(array_map('intval', (array)$aEntryIds))));
        if(empty($aEntryIds))
            return [];

        $aResult = array_fill_keys($aEntryIds, []);
        foreach($this->getAll("SELECT * FROM `" . $CNF['TABLE_SUBENTRIES'] . "` WHERE `entry_id` IN (" . $this->implode_escape($aEntryIds) . ") ORDER BY `entry_id`, `order` ASC, `id` ASC") as $aRow)
            $aResult[(int)$aRow['entry_id']][] = $aRow;

        return $aResult;
    }

    /** First answer for older clients. */
    public function getPerformedValuesByEntries($aEntryIds, $iAuthorId)
    {
        return array_map(static fn($aIds) => $aIds[0], $this->getBallotsByEntries($aEntryIds, $iAuthorId));
    }

    public function getBallotsByEntries($aEntryIds, $iAuthorId)
    {
        $CNF = &$this->_oConfig->CNF;

        $aEntryIds = array_values(array_unique(array_filter(array_map('intval', (array)$aEntryIds))));
        if(empty($aEntryIds) || (int)$iAuthorId <= 0)
            return [];

        $aResult = [];
        $sQuery = "SELECT `tse`.`entry_id`, `tt`.`object_id` FROM `" . $CNF['TABLE_VOTES_SUBENTRIES_TRACK'] . "` AS `tt` INNER JOIN `" . $CNF['TABLE_SUBENTRIES'] . "` AS `tse` ON `tse`.`id`=`tt`.`object_id` WHERE `tse`.`entry_id` IN (" . $this->implode_escape($aEntryIds) . ") AND `tt`.`author_id`=:author_id ORDER BY `tt`.`id` ASC";
        foreach($this->getAll($sQuery, ['author_id' => (int)$iAuthorId]) as $aRow)
            $aResult[(int)$aRow['entry_id']][] = (int)$aRow['object_id'];

        return $aResult;
    }

    /** Count each voter once across all their selections in a poll. */
    public function getVoterCounts($aIds)
    {
        if (!$aIds)
            return [];

        $CNF = &$this->_oConfig->CNF;
        return $this->getPairs("SELECT s.entry_id, COUNT(DISTINCT t.author_id, IF(t.author_id = 0, t.author_nip, 0)) AS voters
            FROM `{$CNF['TABLE_SUBENTRIES']}` s JOIN `{$CNF['TABLE_VOTES_SUBENTRIES_TRACK']}` t ON t.object_id = s.id
            WHERE s.entry_id IN (" . $this->implode_escape(array_map('intval', $aIds)) . ") GROUP BY s.entry_id", 'entry_id', 'voters');
    }

    /** The same database lock protects ballot writes and author edits on every storage engine. */
    public function withPollLock($iEntry, callable $fn)
    {
        $sKey = "CONCAT('poll:', MD5(DATABASE()), ':', :id)";
        $aParams = ['id' => (int)$iEntry];
        if ((int)$this->getOne("SELECT GET_LOCK($sKey, 5)", $aParams) !== 1)
            return false;
        try {
            $this->_forgetScopedSubentries();
            return $fn();
        } finally {
            $this->getOne("SELECT RELEASE_LOCK($sKey)", $aParams);
            $this->_forgetScopedSubentries();
        }
    }

    public function recordBallot($aEntry, $iAuthor, $iIp, $aIds, $sNew, $iValue)
    {
        $iEntry = (int)$aEntry['id'];
        return $this->withPollLock($iEntry, function () use ($iEntry, $aEntry, $iAuthor, $iIp, $aIds, $sNew, $iValue) {
            $aLocked = $this->getContentInfoById($iEntry, true);
            foreach (['status', 'status_admin', 'allow_view_to', 'author', 'multiple_answers', 'allow_write_in'] as $sField)
                if (!$aLocked || $aLocked[$sField] != $aEntry[$sField])
                    return false;

            $aRows = $this->getSubentriesByEntries([$iEntry])[$iEntry] ?? [];
            if (!$aRows || array_diff($aIds, array_column($aRows, 'id')))
                return false;
            if ($this->isPerformed($iEntry, $iAuthor, $iIp))
                return ['duplicate' => true];

            $iNew = 0;
            if ($sNew !== '') {
                $sKey = mb_strtolower($sNew);
                foreach ($aRows as $aRow)
                    if (mb_strtolower(trim($aRow['title'])) === $sKey)
                        return false;
                if (!$this->insertSubentry(['entry_id' => $iEntry, 'title' => $sNew, 'order' => max(array_column($aRows, 'order')) + 1]))
                    return false;
                $iNew = (int)$this->lastId();
                $aIds[] = $iNew;
            }

            $aTracks = [];
            try {
                $aTracks = $this->_storeSelections($iEntry, $iAuthor, $iIp, $aIds, $iValue);
                return $aTracks ? ['tracks' => $aTracks] : false;
            } finally {
                if (!$aTracks && $iNew)
                    $this->deleteSubentry(['id' => $iNew, 'entry_id' => $iEntry, 'votes' => 0]);
            }
        });
    }

    /** Write all selections together. Increment both sets of counters in one joined update. */
    protected function _storeSelections($iEntry, $iAuthor, $iIp, $aIds, $iValue)
    {
        $CNF = &$this->_oConfig->CNF;
        $sVotes = $CNF['TABLE_VOTES_SUBENTRIES'];
        $sTrack = $CNF['TABLE_VOTES_SUBENTRIES_TRACK'];
        $sOptions = $CNF['TABLE_SUBENTRIES'];
        $sIds = $this->implode_escape($aIds);
        $sAnswers = "FROM `$sOptions` WHERE entry_id=:entry AND id IN ($sIds)";
        $aParams = ['entry' => $iEntry, 'value' => (int)$iValue];
        $aVoter = ['author' => $iAuthor, 'ip' => $iIp];
        $sWhere = "object_id IN ($sIds) AND author_id=:author AND author_nip=:ip";
        if ($this->query("INSERT IGNORE INTO `$sVotes` (object_id) SELECT id $sAnswers", ['entry' => $iEntry]) === false)
            return false;

        $bCounted = false;
        try {
            if ((int)$this->query("INSERT INTO `$sTrack` (object_id, author_id, author_nip, `value`, `date`)
                SELECT id, :author, :ip, :value, :time $sAnswers", $aParams + $aVoter + ['time' => time()]) !== count($aIds))
                return false;

            $aTracks = $this->getPairs("SELECT object_id, id FROM `$sTrack` WHERE $sWhere", 'object_id', 'id', $aVoter);
            if (count($aTracks) !== count($aIds))
                return false;
            $iChanged = $this->query("UPDATE `$sOptions` s JOIN `$sVotes` v ON v.object_id = s.id
                SET v.`count`=v.`count`+1, v.`sum`=v.`sum`+:value, s.votes=s.votes+1, s.rate=:rate
                WHERE s.entry_id=:entry AND s.id IN ($sIds)", $aParams + ['rate' => (int)$iValue]);
            $bCounted = (int)$iChanged === 2 * count($aIds);
            return $bCounted ? $aTracks : false;
        } finally {
            if (!$bCounted) {
                $this->query("DELETE FROM `$sTrack` WHERE $sWhere", $aVoter);
                $this->query("DELETE FROM `$sVotes` WHERE object_id IN ($sIds) AND `count`=0");
            }
            $this->_forgetScopedRows($sVotes);
        }
    }

    /**
     * In the open row scope (BxDolDb::openRowScope): the answers of these polls (getSubentries
     * by entry and by id) and whether a signed-in viewer answered each (isPerformed), in a query
     * each, so preparing the polls reads none of them.
     */
    public function primeSubentriesByEntries($aEntryIds, $iViewerId = 0)
    {
        if(!self::$_aRowScopes)
            return;

        $iScope = count(self::$_aRowScopes) - 1;
        $aIds = [];
        foreach((array)$aEntryIds as $mId)
            if(($iId = (int)$mId) > 0 && !isset(self::$_aRowScopes[$iScope]['#polls_subentries'][$iId]))
                $aIds[$iId] = $iId;
        if(!$aIds)
            return;
        $aIds = array_values($aIds);

        $aById = [];
        foreach($this->getSubentriesByEntries($aIds) as $iId => $aRows) {
            self::$_aRowScopes[$iScope]['#polls_subentries'][$iId] = $aRows;
            foreach($aRows as $aRow)
                $aById[(int)$aRow['id']] = $aRow;
        }
        $this->_setScopedRows($this->_oConfig->CNF['TABLE_SUBENTRIES'], 'id', $aById);

        if((int)$iViewerId > 0) {
            $aPerformed = $this->getPerformedValuesByEntries($aIds, $iViewerId);
            foreach($aIds as $iId)
                self::$_aRowScopes[$iScope]['#polls_performed'][$iId . '#' . (int)$iViewerId . '#'] = isset($aPerformed[$iId]);
        }
    }

    public function isPerformed($iEntryId, $iAuthorId, $iAuthorIp)
    {
        $CNF = &$this->_oConfig->CNF;

        $iAuthorId = (int)$iAuthorId;

        // known in the open row scope (@see primeSubentriesByEntries), or asked before in it
        $sKey = (int)$iEntryId . '#' . $iAuthorId . '#' . (empty($iAuthorId) ? (string)$iAuthorIp : '');
        $iScope = count(self::$_aRowScopes) - 1;
        if($iScope >= 0 && isset(self::$_aRowScopes[$iScope]['#polls_performed'][$sKey]))
            return self::$_aRowScopes[$iScope]['#polls_performed'][$sKey];

        $aBindings = array('author_id' => $iAuthorId);
        $sWhereClause = "AND `author_id`=:author_id";

        if(empty($iAuthorId)) {
            $aBindings['author_nip'] = $iAuthorIp;
            $sWhereClause .= " AND `author_nip`=:author_nip";
        }

        $aSubentries = $this->getSubentries(array('type' => 'entry_id_pairs', 'entry_id' => $iEntryId));
        $bPerformed = (int)$this->getOne("SELECT `object_id` FROM `" . $CNF['TABLE_VOTES_SUBENTRIES_TRACK'] . "` WHERE `object_id` IN (" . $this->implode_escape(array_keys($aSubentries)) . ") " . $sWhereClause . " LIMIT 1", $aBindings) != 0;
        if($iScope >= 0)
            self::$_aRowScopes[$iScope]['#polls_performed'][$sKey] = $bPerformed;
        return $bPerformed;
    }
    
    public function getPerformedValue($iEntryId, $iAuthorId)
    {
        $CNF = &$this->_oConfig->CNF;

        $aBindings = ['author_id' => $iAuthorId];
        $sWhereClause = "AND `author_id`=:author_id";

        $aSubentries = $this->getSubentries([
            'type' => 'entry_id_pairs', 
            'entry_id' => $iEntryId
        ]);

        return (int)$this->getOne("SELECT `object_id` FROM `" . $CNF['TABLE_VOTES_SUBENTRIES_TRACK'] . "` WHERE `object_id` IN (" . $this->implode_escape(array_keys($aSubentries)) . ") " . $sWhereClause . " LIMIT 1", $aBindings);
    }

    protected function _forgetScopedSubentries()
    {
        $this->_forgetScopedRows($this->_oConfig->CNF['TABLE_SUBENTRIES']);
        foreach(array_keys(self::$_aRowScopes) as $iScope)
            unset(self::$_aRowScopes[$iScope]['#polls_subentries'], self::$_aRowScopes[$iScope]['#polls_performed']);
    }

    public function getContentInfoBySubentryId ($iSubentryId)
    {
        $CNF = &$this->_oConfig->CNF;

        $sQuery = $this->prepare ("SELECT `te`.* FROM `" . $CNF['TABLE_ENTRIES'] . "` AS `te` LEFT JOIN `" . $CNF['TABLE_SUBENTRIES'] . "` AS `tse` ON `te`.`" . $CNF['FIELD_ID'] . "`=`tse`.`entry_id` WHERE `tse`.`id` = ?", $iSubentryId);
        return $this->getRow($sQuery);
    }

    public function getSubentries($aParams = array())
    {
        $CNF = &$this->_oConfig->CNF;

        // primed in the open row scope (@see primeSubentriesByEntries), in their own order
        if(self::$_aRowScopes && !isset($aParams['order_by']) && !isset($aParams['order_way'])) {
            $iScope = count(self::$_aRowScopes) - 1;
            $aRow = [];
            switch($aParams['type'] ?? '') {
                case 'id':
                    if($this->_getScopedRow($CNF['TABLE_SUBENTRIES'], 'id', $aParams['id'], $aRow))
                        return $aRow;
                    break;
                case 'entry_id':
                case 'entry_id_pairs':
                    if(is_numeric($aParams['entry_id']) && isset(self::$_aRowScopes[$iScope]['#polls_subentries'][(int)$aParams['entry_id']])) {
                        $aRows = self::$_aRowScopes[$iScope]['#polls_subentries'][(int)$aParams['entry_id']];
                        return $aParams['type'] === 'entry_id' ? $aRows : array_column($aRows, 'title', 'id');
                    }
                    break;
            }
        }

    	$aMethod = array('name' => 'getAll', 'params' => array(0 => 'query'));
        $sWhereClause = $sOrderByClause = "";

        $sSelectClause = "*";
        switch($aParams['type']) {
            case 'id':
                $aMethod['name'] = 'getRow';
                $aMethod['params'][1] = array(
                	'id' => $aParams['id']
                );

                $sWhereClause .= " AND `id`=:id";
                break;

            case 'entry_id_pairs':
                $aMethod['name'] = 'getPairs';
                $aMethod['params'][1] = 'id';
                $aMethod['params'][2] = 'title';
                $aMethod['params'][3] = array(
                	'entry_id' => $aParams['entry_id']
                );

                $sWhereClause .= " AND `entry_id`=:entry_id";
                break;

            case 'entry_id':
                $aMethod['params'][1] = array(
                	'entry_id' => $aParams['entry_id']
                );

                $sWhereClause .= " AND `entry_id`=:entry_id";
                break;

            case 'entry_id_max_order':
                $aMethod['name'] = 'getOne';
                $aMethod['params'][1] = array(
                	'entry_id' => $aParams['entry_id']
                );

                $sSelectClause = "MAX(`order`)";
                $sWhereClause .= " AND `entry_id`=:entry_id";
                break;

            case 'all':
            	break;
        }

        $sOrderByClause = " ORDER BY " . (isset($aParams['order_by']) ? '`' . $aParams['order_by'] . '`' : '`order`');
        $sOrderByClause .= " " . (isset($aParams['order_way']) ? strtoupper($aParams['order_way']) : 'ASC');

        $aMethod['params'][0] = "SELECT " . $sSelectClause . " FROM `" . $CNF['TABLE_SUBENTRIES'] . "` WHERE 1 " . $sWhereClause . $sOrderByClause;

        return call_user_func_array(array($this, $aMethod['name']), $aMethod['params']);
    }

    public function insertSubentry($aParamsSet)
    {
        $this->_forgetScopedSubentries();
        $CNF = &$this->_oConfig->CNF;

        if(empty($aParamsSet))
            return false;

        $sSql = "INSERT INTO `" . $CNF['TABLE_SUBENTRIES'] . "` SET " . $this->arrayToSQL($aParamsSet);
        return $this->query($sSql);
    }

    public function updateSubentry($aParamsSet, $aParamsWhere)
    {
        $this->_forgetScopedSubentries();
        $CNF = &$this->_oConfig->CNF;

        if(empty($aParamsSet) || empty($aParamsWhere))
            return false;

        $sSql = "UPDATE `" . $CNF['TABLE_SUBENTRIES'] . "` SET " . $this->arrayToSQL($aParamsSet) . " WHERE " . $this->arrayToSQL($aParamsWhere, " AND ");
        return $this->query($sSql);
    }

    public function deleteSubentry($aParams)
    {
        $this->_forgetScopedSubentries();
        $CNF = &$this->_oConfig->CNF;

        $sSql = "DELETE FROM `" . $CNF['TABLE_SUBENTRIES'] . "` WHERE " . $this->arrayToSQL($aParams, " AND ");
        return $this->query($sSql);
    }

    public function deleteSubentryById($mixedId, $aWhere = [])
    {
        $this->_forgetScopedSubentries();
        $CNF = &$this->_oConfig->CNF;

        if(!is_array($mixedId))
            $mixedId = array($mixedId);

        $sSql = "DELETE FROM `" . $CNF['TABLE_SUBENTRIES'] . "` WHERE `id` IN (" . $this->implode_escape($mixedId) . ")";
        if ($aWhere)
            $sSql .= ' AND ' . $this->arrayToSQL($aWhere, ' AND ');
        return $this->query($sSql);
    }
}

/** @} */
