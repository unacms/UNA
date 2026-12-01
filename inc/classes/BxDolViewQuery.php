<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * @see BxDolView
 */
class BxDolViewQuery extends BxDolObjectQuery
{
    protected $_iPeriod;
    protected $_iPerPageDefault;

    public function __construct(&$oModule)
    {
        parent::__construct($oModule);

        $this->_sTableTrackFieldAuthor = 'viewer_id';

        $aSystem = $this->_oModule->getSystemInfo();
        $this->_iPeriod = (int)$aSystem['period'];
        $this->_iPerPageDefault = $aSystem['per_page_default'];
    }

    public function isPerformed($iObjectId, $iAuthorId)
    {
        $sQuery = $this->prepare("SELECT `date` FROM `{$this->_sTableTrack}` WHERE `object_id` = ? AND `viewer_id` = ? LIMIT 1", $iObjectId, $iAuthorId);
        return (int)$this->getOne($sQuery) > 0;
    }

    public function getPerformedBy($iObjectId, $iStart = 0, $iPerPage = 0)
    {
        $sLimitClause = "";
        if(empty($iPerPage))
            $iPerPage = $this->_iPerPageDefault;
        if(!empty($iPerPage))
            $sLimitClause = $this->prepareAsString(" LIMIT ?, ?", $iStart, $iPerPage);

        $sQuery = $this->prepare("SELECT `viewer_id` AS `id`, COUNT(`viewer_id`) AS `count` FROM `{$this->_sTableTrack}` WHERE `object_id`=? GROUP BY `viewer_id` ORDER BY `date` DESC" . $sLimitClause, $iObjectId);
        return $this->getAll($sQuery);
    }

    public function getView($iObjectId)
    {
        return array('count' => $this->getObjectCount($iObjectId));
    }

    /**
     * Record a view of one object, by the rule doViews keeps.
     */
    public function doView($iObjectId, $iAuthorId, $sAuthorIp)
    {
        return in_array((int)$iObjectId, $this->doViews([$iObjectId], $iAuthorId, $sAuthorIp));
    }

    /**
     * Record one viewer's views of several objects of this system, and give the ids that counted. A person counts
     * once per object per `period`: a member by profile id, a guest by the hash of the IP address. It is one SELECT
     * of that viewer's views still in their period, one multi-row INSERT of the rest and one UPDATE of their totals.
     * The track tables have no unique key on (object, viewer), as they keep a row per period, so the period check
     * is the SELECT and not INSERT IGNORE.
     *
     * @param array $aObjectIds object ids
     * @param int $iAuthorId viewer profile id, 0 for a guest
     * @param string $sAuthorIp the guest's IP address
     * @return array ids of the objects whose views went up by one
     */
    public function doViews($aObjectIds, $iAuthorId, $sAuthorIp)
    {
        $aObjectIds = array_values(array_unique(array_filter(array_map('intval', (array)$aObjectIds))));
        if(empty($aObjectIds))
            return [];

        $iAuthorId = (int)$iAuthorId;
        $iAuthorNip = $iAuthorId ? 0 : (int)bx_get_ip_hash($sAuthorIp);
        $iDateNow = time();

        $sWhereViewer = $iAuthorId ? $this->prepareAsString("`viewer_id` = ?", $iAuthorId) : $this->prepareAsString("`viewer_id` = 0 AND `viewer_nip` = ?", $iAuthorNip);
        $aSeen = $this->getColumn("SELECT DISTINCT `object_id` FROM `{$this->_sTableTrack}` WHERE `object_id` IN (" . $this->implode_escape($aObjectIds) . ") AND " . $sWhereViewer . $this->prepareAsString(" AND `date` > ?", $iDateNow - $this->_iPeriod));
        $aNew = array_values(array_diff($aObjectIds, array_map('intval', $aSeen)));
        if(empty($aNew))
            return [];

        $aValues = [];
        foreach($aNew as $iObjectId)
            $aValues[] = $this->prepareAsString("(?, ?, ?, ?)", $iObjectId, $iAuthorId, $iAuthorNip, $iDateNow);
        if(!$this->query("INSERT INTO `{$this->_sTableTrack}` (`object_id`, `viewer_id`, `viewer_nip`, `date`) VALUES " . implode(', ', $aValues)))
            return [];

        if(!empty($this->_sTriggerTable) && !empty($this->_sTriggerFieldCount))
            $this->query("UPDATE `{$this->_sTriggerTable}` SET `{$this->_sTriggerFieldCount}` = `{$this->_sTriggerFieldCount}` + 1 WHERE `{$this->_sTriggerFieldId}` IN (" . $this->implode_escape($aNew) . ")");

        return $aNew;
    }

    /**
     * The totals of several objects, by id, from the trigger table.
     */
    public function getObjectCounts($aObjectIds)
    {
        $aObjectIds = array_values(array_filter(array_map('intval', (array)$aObjectIds)));
        if(empty($aObjectIds) || empty($this->_sTriggerTable) || empty($this->_sTriggerFieldCount))
            return [];

        return $this->getPairs("SELECT `{$this->_sTriggerFieldId}` AS `id`, `{$this->_sTriggerFieldCount}` AS `count` FROM `{$this->_sTriggerTable}` WHERE `{$this->_sTriggerFieldId}` IN (" . $this->implode_escape($aObjectIds) . ")", 'id', 'count');
    }

    public function updateTriggerTable($iObjectId)
    {
        $sQuery = $this->prepare("UPDATE `{$this->_sTriggerTable}` SET `{$this->_sTriggerFieldCount}` = `{$this->_sTriggerFieldCount}` + 1 WHERE `{$this->_sTriggerFieldId}` = ?", $iObjectId);
        return (int)$this->query($sQuery) > 0;
    }
}

/** @} */
