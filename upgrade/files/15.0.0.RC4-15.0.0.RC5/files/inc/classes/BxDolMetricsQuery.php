<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * Database queries for site metrics.
 * @see BxDolMetrics
 */
class BxDolMetricsQuery extends BxDolDb implements iBxDolSingleton
{
    protected function __construct()
    {
        if (isset($GLOBALS['bxDolClasses'][get_class($this)]))
            trigger_error ('Multiple instances are not allowed for the class: ' . get_class($this), E_USER_ERROR);

        parent::__construct();
    }

    /**
     * Prevent cloning the instance
     */
    public function __clone()
    {
        if (isset($GLOBALS['bxDolClasses'][get_class($this)]))
            trigger_error('Clone is not allowed for the class: ' . get_class($this), E_USER_ERROR);
    }

    /**
     * Get singleton instance of the class
     */
    static function getInstance()
    {
        if(!isset($GLOBALS['bxDolClasses'][__CLASS__]))
            $GLOBALS['bxDolClasses'][__CLASS__] = new BxDolMetricsQuery();

        return $GLOBALS['bxDolClasses'][__CLASS__];
    }

    /**
     * Get all metric objects, in the order they are listed in Studio.
     */
    public function getObjects()
    {
        return $this->getAll("SELECT * FROM `sys_objects_metrics` ORDER BY `order` ASC, `id` ASC");
    }

    /**
     * Registered accounts, without the system one. Cached by the caller, so a table scan is fine here.
     */
    public function getAccountsCount()
    {
        return (int)$this->getOne("SELECT COUNT(*) FROM `sys_accounts` WHERE `name` <> 'Robot'");
    }

    /**
     * Accounts created since the given time. `sys_accounts`.`added` is indexed.
     */
    public function getAccountsCountSince($iTime)
    {
        return (int)$this->getOne("SELECT COUNT(*) FROM `sys_accounts` WHERE `added` >= :time AND `name` <> 'Robot'", ['time' => (int)$iTime]);
    }

    /**
     * Accounts with an active session. Same query as the "online" counter of the site.
     */
    public function getOnlineCount()
    {
        return (int)BxDolProfileQuery::getInstance()->getOnlineCount();
    }
}

/** @} */
