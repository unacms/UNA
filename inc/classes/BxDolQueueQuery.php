<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * Database queries for BxDolQueue object.
 * @see BxDolQueue
 */
class BxDolQueueQuery extends BxDolDb
{
    protected $_sTable;

    public function __construct()
    {
        parent::__construct();
    }

    public function getItems($aParams = array())
    {
        if(empty($this->_sTable))
            return array();

        $sLimit = isset($aParams['start']) && !empty($aParams['per_page'])
            ? ' LIMIT ' . max(0, (int)$aParams['start']) . ', ' . max(0, (int)$aParams['per_page']) : '';
        $sSelect = "SELECT * FROM `" . $this->_sTable . "`";
        if (($aParams['type'] ?? '') === 'to_send') {
            return $this->getAllWithKey($sSelect . " WHERE `ready_at` <= NOW() ORDER BY `ready_at`, `id`" . $sLimit, 'id');
        }

        return $this->getAll($sSelect . $sLimit);
    }

    public function retryLater($iId, $iFailures, $iMinutes)
    {
        return $this->query("UPDATE `" . $this->_sTable . "`
            SET `failures`=:failures, `ready_at`=DATE_ADD(NOW(), INTERVAL :minutes MINUTE)
            WHERE `id`=:id", ['failures' => (int)$iFailures, 'minutes' => (int)$iMinutes, 'id' => (int)$iId]);
    }

    public function insertItem($aValues)
    {
        if(empty($this->_sTable))
            return false;

        if(empty($aValues) || !is_array($aValues))
            return false;

        return $this->query("INSERT INTO `" . $this->_sTable . "` SET " . $this->arrayToSQL($aValues));
    }

	public function updateItem($aValues, $aWhere)
    {
        if(empty($this->_sTable))
            return false;

        if(empty($aValues) || !is_array($aValues) || empty($aWhere) || !is_array($aWhere))
            return false;

        return (int)$this->query("UPDATE `" . $this->_sTable . "` SET " . $this->arrayToSQL($aValues) . " WHERE " . $this->arrayToSQL($aWhere, ' AND ')) > 0;
    }

    public function deleteItem($mixedId)
    {
        if(empty($this->_sTable))
            return false;

    	if(!is_array($mixedId))
    		$mixedId = array($mixedId);

        return (int)$this->query("DELETE FROM `" . $this->_sTable . "` WHERE `id` IN (" . $this->implode_escape($mixedId) . ")") > 0;
    }
}

/** @} */
