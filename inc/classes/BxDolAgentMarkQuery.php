<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * Database queries of BxDolAgentMark.
 */
class BxDolAgentMarkQuery extends BxDolDb implements iBxDolSingleton
{
    protected function __construct()
    {
        if (isset($GLOBALS['bxDolClasses'][get_class($this)]))
            trigger_error('Multiple instances are not allowed for the class: ' . get_class($this), E_USER_ERROR);

        parent::__construct();
    }

    public static function getInstance()
    {
        if (!isset($GLOBALS['bxDolClasses'][__CLASS__]))
            $GLOBALS['bxDolClasses'][__CLASS__] = new BxDolAgentMarkQuery();

        return $GLOBALS['bxDolClasses'][__CLASS__];
    }

    public function getClient($iAccountId, $sRef)
    {
        return $this->getRow("SELECT * FROM `sys_agents_clients` WHERE `account_id` = :account AND `ref` = :ref", ['account' => (int)$iAccountId, 'ref' => $sRef]);
    }

    public function getClientById($iId, $iAccountId)
    {
        return $this->getRow("SELECT * FROM `sys_agents_clients` WHERE `id` = :id AND `account_id` = :account AND `ref` IS NOT NULL", ['id' => (int)$iId, 'account' => (int)$iAccountId]);
    }

    public function hasClients($iAccountId)
    {
        return (bool)$this->getOne("SELECT 1 FROM `sys_agents_clients` WHERE `account_id` = :account AND `ref` IS NOT NULL LIMIT 1", ['account' => (int)$iAccountId]);
    }

    public function getClients($iAccountId)
    {
        return $this->getAll("SELECT `id`, `name`, `public`, `last_used` FROM `sys_agents_clients` WHERE `account_id` = :account AND `ref` IS NOT NULL ORDER BY `last_used` DESC", ['account' => (int)$iAccountId]);
    }

    public function getClientRefs($iAccountId)
    {
        return $this->getColumn("SELECT `ref` FROM `sys_agents_clients` WHERE `account_id` = :account AND `ref` IS NOT NULL", ['account' => (int)$iAccountId]);
    }

    /** Two calls at once add one row: the account and the connection are a unique key. */
    public function addClient($iAccountId, $sRef, $sName, $iNow)
    {
        return $this->query("INSERT IGNORE INTO `sys_agents_clients` (`account_id`, `ref`, `name`, `public`, `added`, `last_used`) VALUES (:account, :ref, :name, 0, :added, :used)", [
            'account' => (int)$iAccountId, 'ref' => $sRef, 'name' => $sName, 'added' => (int)$iNow, 'used' => (int)$iNow,
        ]);
    }

    public function touchClient($iId, $iNow)
    {
        return $this->query("UPDATE `sys_agents_clients` SET `last_used` = :now WHERE `id` = :id", ['id' => (int)$iId, 'now' => (int)$iNow]);
    }

    public function updateClient($iId, $iAccountId, $aSet)
    {
        $aFields = [];
        $aBindings = ['id' => (int)$iId, 'account' => (int)$iAccountId];
        if (isset($aSet['name'])) {
            $aFields[] = "`name` = :name";
            $aBindings['name'] = $aSet['name'];
        }
        if (isset($aSet['public'])) {
            $aFields[] = "`public` = :public";
            $aBindings['public'] = $aSet['public'] ? 1 : 0;
        }
        if (!$aFields)
            return false;

        return $this->query("UPDATE `sys_agents_clients` SET " . implode(', ', $aFields) . " WHERE `id` = :id AND `account_id` = :account AND `ref` IS NOT NULL", $aBindings);
    }

    public function detachClient($iAccountId, $sRef)
    {
        return $this->query("UPDATE `sys_agents_clients` SET `ref` = NULL, `public` = 0 WHERE `account_id` = :account AND `ref` = :ref", ['account' => (int)$iAccountId, 'ref' => $sRef]);
    }

    public function deleteAccount($iAccountId)
    {
        $this->query("DELETE `m` FROM `sys_agents_marks` AS `m` INNER JOIN `sys_agents_clients` AS `c` ON `c`.`id` = `m`.`client_id` WHERE `c`.`account_id` = :account", ['account' => (int)$iAccountId]);
        return $this->query("DELETE FROM `sys_agents_clients` WHERE `account_id` = :account", ['account' => (int)$iAccountId]);
    }

    public function setMark($sObject, $iId, $iClientId, $iPublic, $iNow)
    {
        return $this->query("INSERT INTO `sys_agents_marks` (`object`, `object_id`, `client_id`, `public`, `added`) VALUES (:object, :id, :client, :public, :added) ON DUPLICATE KEY UPDATE `client_id` = VALUES(`client_id`), `public` = VALUES(`public`), `added` = VALUES(`added`)", [
            'object' => $sObject, 'id' => (int)$iId, 'client' => (int)$iClientId, 'public' => (int)$iPublic, 'added' => (int)$iNow,
        ]);
    }

    /**
     * @return array record id => its mark: `account_id`, `name` and `public`
     */
    public function getMarks($sObject, $aIds)
    {
        return $this->getAllWithKey("SELECT `m`.`object_id`, `m`.`public`, `c`.`account_id`, `c`.`name` FROM `sys_agents_marks` AS `m` INNER JOIN `sys_agents_clients` AS `c` ON `c`.`id` = `m`.`client_id` WHERE `m`.`object` = :object AND `m`.`object_id` IN (" . $this->implode_escape($aIds) . ")", 'object_id', ['object' => $sObject]);
    }

    public function deleteMarks($sObject, $aIds)
    {
        return $this->query("DELETE FROM `sys_agents_marks` WHERE `object` = :object AND `object_id` IN (" . $this->implode_escape($aIds) . ")", ['object' => $sObject]);
    }
}

/** @} */
