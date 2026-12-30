<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defdroup    Spaces Spaces
 * @indroup     UnaModules
 *
 * @{
 */

/**
 * Spaces module database queries
 */
class BxSpacesDb extends BxBaseModGroupsDb
{
    public function __construct(&$oConfig)
    {
        parent::__construct($oConfig);
    }
    
    public function searchByTermForParentSpace($iProfileId, $iContentId, $iLevelsLimit, $sTerm, $iLimit)
    {
        $CNF = &$this->_oConfig->CNF;

        if (!$CNF['FIELDS_QUICK_SEARCH'])
            return array();

        $aBindings = array(
            'type' => $this->_oConfig->getName(),
            'status' => BX_PROFILE_STATUS_ACTIVE,
            'profile_id' => $iProfileId,
            'content_id' => $iContentId
        );

        $sWhereClause = "";

        //--- Add levels limit
        if($iLevelsLimit > 0) {
            $aBindings['levels_limit'] = $iLevelsLimit;

            $sWhereClause .= "AND `c`.`" . $CNF['FIELD_LEVEL'] . "` < :levels_limit ";
        }

        //--- Add search by term
        $sWhereClauseTerm = "";
        foreach ($CNF['FIELDS_QUICK_SEARCH'] as $sField) {
            $aBindings[$sField] = '%' . $sTerm . '%';

            $sWhereClauseTerm .= " OR `c`.`$sField` LIKE :" . $sField;
        }
        $sWhereClause .= "AND (0 " . $sWhereClauseTerm . ") ";

        $sOrderByClause = $this->prepareAsString("ORDER BY `added` DESC LIMIT ?", (int)$iLimit);

        $sQuery = "SELECT `c`.`id` AS `content_id`, `p`.`account_id`, `p`.`id` AS `profile_id`, `p`.`status` AS `profile_status` FROM `" . $CNF['TABLE_ENTRIES'] . "` AS `c` INNER JOIN `sys_profiles` AS `p` ON (`p`.`content_id` = `c`.`id` AND `p`.`type` = :type) WHERE `p`.`status` = :status AND (`c`.`" . $CNF['FIELD_ALLOW_VIEW_TO'] . "` = 3 OR `c`.`" . $CNF['FIELD_AUTHOR'] . "` = :profile_id) AND `c`.`" . $CNF['FIELD_ID'] . "` <> :content_id " . $sWhereClause . $sOrderByClause;
        return $this->getAll($sQuery, $aBindings);
    }
    
    // Serialize moves so two simultaneous approvals cannot form a cycle.
    public function withHierarchyLock(callable $fn)
    {
        if ((int)$this->getOne("SELECT GET_LOCK(CONCAT('spaces_', MD5(DATABASE())), 5)") !== 1)
            return false;

        try {
            return $fn();
        } finally {
            $this->getOne("SELECT RELEASE_LOCK(CONCAT('spaces_', MD5(DATABASE())))");
        }
    }

    public function getParentRequest($iChild)
    {
        return $this->getRow("SELECT * FROM `bx_spaces_parent_requests` WHERE `child_id` = :child", ['child' => $iChild]);
    }

    public function getParentRequests($iParentPid)
    {
        return $this->getAll("SELECT * FROM `bx_spaces_parent_requests` WHERE `parent_pid` = :pid ORDER BY `id` LIMIT 25", ['pid' => $iParentPid]);
    }

    public function clearParentRequest($iChild)
    {
        return $this->query("DELETE FROM `bx_spaces_parent_requests` WHERE `child_id` = :child", ['child' => $iChild]) !== false;
    }

    public function removeSpaceRequests($iChild, $iProfile)
    {
        $this->query("DELETE FROM `bx_spaces_parent_requests` WHERE `child_id` = :child OR `parent_pid` = :pid", [
            'child' => $iChild, 'pid' => $iProfile
        ]);
    }

    public function insertParentRequest($aChild, $iParentPid, $iSender)
    {
        // A new target must get a new request ID, invalidating earlier review forms.
        return $this->query("REPLACE INTO `bx_spaces_parent_requests`
            (`child_id`, `parent_pid`, `previous_pid`, `sender_pid`, `created`)
            VALUES (:child, :parent, :previous, :sender, UNIX_TIMESTAMP())", [
            'child' => $aChild['id'], 'parent' => $iParentPid, 'previous' => $aChild['parent_space'], 'sender' => $iSender
        ]) > 0;
    }

    // Verify the live chain, including the profile type. Stored levels can be stale.
    public function parentDepth($iChildPid, $iParentPid)
    {
        $aVisited = [(int)$iChildPid => true];
        while ($iParentPid) {
            if (isset($aVisited[$iParentPid]) || count($aVisited) > 32)
                return false;
            $aVisited[$iParentPid] = true;
            $mNext = $this->getOne("SELECT s.`parent_space` FROM `sys_profiles` p
                JOIN `bx_spaces_data` s ON s.`id` = p.`content_id`
                WHERE p.`id` = :pid AND p.`type` = :type AND p.`status` = 'active'
                AND s.`status` = 'active' AND s.`status_admin` = 'active'", [
                'pid' => $iParentPid, 'type' => $this->_oConfig->getName()
            ]);
            if (!is_numeric($mNext))
                return false;
            $iParentPid = (int)$mNext;
        }
        return count($aVisited) - 1;
    }

    // Under the hierarchy lock, validate the entire move before changing any level.
    // The site may use a non-transactional engine. Apply all depths in one statement.
    public function moveSpace($aChild, $iParentPid, $iDepth)
    {
        $aLevel = [(int)$aChild['profile_id']];
        $aIds = [(int)$aChild['id']];
        $aDepths = [];
        $iLevel = (int)$iDepth;
        while ($aLevel) {
            $aNext = $aChildren = [];
            foreach (array_chunk($aLevel, 200) as $aParents) {
                $sParents = $this->implode_escape($aParents);
                $aRows = $this->getAll("SELECT p.`id` AS pid, s.`id` FROM `bx_spaces_data` s
                    JOIN `sys_profiles` p ON p.`content_id` = s.`id` AND p.`type` = :type
                    WHERE s.`parent_space` IN ($sParents)", ['type' => $this->_oConfig->getName()]);
                if ($aRows === false || ($aRows && $iLevel >= 32))
                    return false;
                foreach ($aRows as $aRow) {
                    $aNext[] = (int)$aRow['pid'];
                    $aChildren[] = $aIds[] = (int)$aRow['id'];
                }
            }
            if ($aChildren)
                $aDepths[] = "WHEN n.`id` IN (" . $this->implode_escape($aChildren) . ") THEN " . (++$iLevel);
            $aLevel = $aNext;
        }

        $sDepth = $aDepths ? "CASE " . implode(" ", $aDepths) . " ELSE :depth END" : ":depth";
        $sIds = $this->implode_escape($aIds);
        if (!$this->query("UPDATE `bx_spaces_data` n
            JOIN `bx_spaces_data` root ON root.`id` = :child AND root.`parent_space` = :old
            SET n.`parent_space` = IF(n.`id` = root.`id`, :parent, n.`parent_space`), n.`level` = $sDepth
            WHERE n.`id` IN ($sIds)", [
                'parent' => $iParentPid, 'depth' => $iDepth, 'child' => $aChild['id'], 'old' => $aChild['parent_space']
            ]))
            return false;

        $this->cleanMemoryAll();
        return $this->clearParentRequest($aChild['id']);
    }

    public function getCountEntriesByParent ($iParent)
    {
        $aBindings = array(
            'content_id' => $iParent,
            'type' => $this->_oConfig->getName()
        );
        $sQuery = "SELECT COUNT(*) FROM `" . $this->_oConfig->CNF['TABLE_ENTRIES'] . "` WHERE `" . $this->_oConfig->CNF['FIELD_PARENT'] . "` IN (SELECT `id` FROM `sys_profiles` WHERE `content_id` = :content_id  AND `type` = :type)";
        return $this->getOne($sQuery, $aBindings);
    }

    public function getLevelById ($iContentId)
    {
        $CNF = &$this->_oConfig->CNF;

        return $this->getOne("SELECT `" . $CNF['FIELD_LEVEL'] . "` FROM `" . $CNF['TABLE_ENTRIES'] . "` WHERE `" . $CNF['FIELD_ID'] . "` = :content_id", array(
            'content_id' => $iContentId
        ));
    }

    public function getChildEntriesIdByProfileId ($iParentPid)
    {
        $CNF = &$this->_oConfig->CNF;

        return $this->getColumn("SELECT `id` FROM `sys_profiles` WHERE `content_id` IN (SELECT `" . $CNF['FIELD_ID'] . "` FROM `" . $CNF['TABLE_ENTRIES'] . "` WHERE `" . $CNF['FIELD_PARENT'] . "` = :parent_pid AND `" . $CNF['FIELD_STATUS'] . "` = 'active' AND `" . $CNF['FIELD_STATUS_ADMIN'] . "` = 'active') AND `type` = :type AND `status`='active'", [
            'parent_pid' => $iParentPid,
            'type' => $this->_oConfig->getName()
        ]);
    }

    /**
     * API v2: how many rows of a search result's query are in each parent space, in one
     * query: the result's main table, its joins and its WHERE (BxDolSearchResult::getJoins(false)
     * and getRestriction(), the module's own conditions and privacy), grouped by the parent.
     * @return array parent space's profile id => count
     */
    public function getApiV2ChildCounts($sTable, $sJoin, $sWhere)
    {
        $CNF = &$this->_oConfig->CNF;
        $sEntries = '`' . $CNF['TABLE_ENTRIES'] . '`';
        $sParent = $sEntries . '.`' . $CNF['FIELD_PARENT'] . '`';
        $sQuery = "SELECT " . $sParent . " AS `parent`, COUNT(DISTINCT " . $sEntries . ".`" . $CNF['FIELD_ID'] . "`) AS `num` FROM `" . $sTable . "` " . $sJoin . " " . $sWhere . " GROUP BY " . $sParent;
        return $this->getPairs($sQuery, 'parent', 'num');
    }
}

/** @} */
