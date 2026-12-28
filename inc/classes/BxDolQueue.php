<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

class BxDolQueue extends BxDolFactory
{
    // Delays after a failed attempt, in minutes. Recipient limits never use this budget.
    private const RETRY_DELAYS = [1, 5, 15];

    protected $_oQuery;

    protected $_sParamTime;
    protected $_iExecutionLiveTime;

    protected $_iLimitSend;
    protected $_iLimitSendPerRecipient;

    protected $_aSentTo;

    protected function __construct()
    {
        if (isset($GLOBALS['bxDolClasses'][get_class($this)]))
            trigger_error ('Multiple instances are not allowed for the class: ' . get_class($this), E_USER_ERROR);

        parent::__construct();

        $this->_sParamTime = '';
        $this->_iExecutionLiveTime = 86400;
    }

    /**
     * Prevent cloning the instance
     */
    public function __clone()
    {
        if (isset($GLOBALS['bxDolClasses'][get_class($this)]))
            trigger_error('Clone is not allowed for the class: ' . get_class($this), E_USER_ERROR);
    }

    public function getBusy()
    {
        return (int)getParam($this->_sParamTime);
    }

    public function setBusy($iTime = 0)
    {
        setParam($this->_sParamTime, $iTime);
    }

    public function isBusy()
    {
        $iNow = time();
        $iTime = $this->getBusy();

        $bBusy = !empty($iTime) && ($iNow - $iTime) < $this->_iExecutionLiveTime;
        if(!$bBusy)
            $this->setBusy($iNow);

        return $bBusy;
    }

    /**
     * Send some number of items (email/push) from queue
     *
     * @param int $iLimit - number of queue items to send
     * @return real number of sent queue items or false, if sending process was already started with a previous call and wasn't finished yet.
     */
    public function send($iLimit = 0)
    {
        if($this->isBusy())
            return false;

        $this->_aSentTo = [];
        $iSent = 0;
        $bException = false;
        try {
            $aItems = $this->_oQuery->getItems(['type' => 'to_send', 'start' => 0, 'per_page' => $iLimit ?: $this->_iLimitSend]);
            foreach ($aItems as $iId => $aItem) {
                $iFailures = (int)$aItem['failures'];
                unset($aItem['id'], $aItem['failures'], $aItem['ready_at']);
                try {
                    $bSent = $this->_send(...array_values($aItem));
                } catch (Exception) {
                    // Provider messages can include recipient data. Report the failed run without it.
                    $bException = true;
                    $bSent = false;
                }
                if ($bSent === null) {
                    continue;
                }
                if ($bSent) {
                    $this->_oQuery->deleteItem($iId);
                    ++$iSent;
                } else {
                    $this->deliveryFailed($iId, $iFailures);
                }
            }
        } finally {
            $this->setBusy();
        }

        if ($bException) {
            throw new RuntimeException(static::class . ' delivery raised an exception');
        }
        return $iSent;
    }

    private function deliveryFailed($iId, $iFailures)
    {
        if (isset(self::RETRY_DELAYS[$iFailures])) {
            $this->_oQuery->retryLater($iId, $iFailures + 1, self::RETRY_DELAYS[$iFailures]);
        } elseif ($this->_oQuery->deleteItem($iId)) {
            error_log(sprintf('%s removed item %d after %d failed attempts', static::class, $iId, $iFailures + 1));
        }
    }
}

/** @} */
