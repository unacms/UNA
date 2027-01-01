<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Market Market
 * @ingroup     UnaModules
 *
 * @{
 */

class BxMarketAlertsResponse extends BxBaseModTextAlertsResponse
{
    public function __construct()
    {
        $this->MODULE = 'bx_market';
        parent::__construct();
    }

	public function response($oAlert)
    {
    	$sMethod = 'process' . bx_gen_method_name($oAlert->sUnit . '_' . $oAlert->sAction);
    	if(method_exists($this, $sMethod))
    		$this->$sMethod($oAlert);

        parent::response($oAlert);
    }

    protected function processSystemInformerPermamentMessages($oAlert)
    {
        $iBuyer = (int)bx_get_logged_profile_id();
        if (!$iBuyer || empty($oAlert->aExtras['informer']))
            return;

        $iDeadline = BxDolModule::getInstance($this->MODULE)->_oDb->getUnpaidDeadline($iBuyer);
        if ($iDeadline) {
            $oPayment = BxDolPayments::getInstance()->getActiveObject();
            $sDeadline = bx_is_api() && $oPayment ? $oPayment->_oConfig->formatDateTime($iDeadline) . ' UTC' : bx_time_js($iDeadline, BX_FORMAT_DATE_TIME, true);
            $oAlert->aExtras['informer']->add('bx-market-unpaid', _t('_bx_market_txt_unpaid_license', $sDeadline), BX_INFORMER_ALERT, [
                'action_url' => BxDolPayments::getInstance()->getSubscriptionsUrl(),
                'action_title' => _t('_bx_market_txt_manage_subscriptions')
            ]);
        }
    }

    protected function processSystemSubscriptionPaymentUnpaid($oAlert)
    {
        $aSubscription = $oAlert->aExtras['subscription'] ?? [];
        $iBuyer = (int)($oAlert->aExtras['pending']['client_id'] ?? 0);
        if (!$iBuyer || empty($aSubscription['subscription_id']))
            return;

        $oMarket = BxDolModule::getInstance($this->MODULE);
        $sOrder = $aSubscription['subscription_id'];
        $iEnd = $oMarket->_oDb->getLicensePeriodEnd($iBuyer, $sOrder);
        if ($iEnd)
            $oMarket->suspendSubscriptionLicenses($iBuyer, $sOrder, $iEnd);
    }

    protected function processSystemOverdueSubscription($oAlert)
    {
        $aSubscription = $oAlert->aExtras['subscription'] ?? [];
        $aPending = $oAlert->aExtras['pending'] ?? [];
        if (empty($aPending['client_id']) || empty($aSubscription['subscription_id']) || empty($aSubscription['date_next']))
            return;

        BxDolModule::getInstance($this->MODULE)->suspendSubscriptionLicenses(
            (int)$aPending['client_id'], $aSubscription['subscription_id'], (int)$aSubscription['date_next']);
    }

    protected function processBxMarketFilesFileDeleted(&$oAlert)
    {
		BxDolModule::getInstance($this->MODULE)->_oDb->deassociateFileWithContent(0, $oAlert->iObject);
    }

    protected function processBxMarketFilesFileDownloaded(&$oAlert)
    {
    	$oModule = BxDolModule::getInstance($this->MODULE);

    	$iFile = $oAlert->iObject;
    	$aFile = $oModule->_oDb->getFile(array('type' => 'file_id', 'file_id' => $iFile));
    	if(empty($aFile) || !is_array($aFile))
    		return;

    	$oModule->_oDb->updateFile(array('downloads' => $aFile['downloads'] + 1), array('file_id' => $iFile));
    	$oModule->_oDb->insertDownload($iFile, $oAlert->iSender, bx_get_ip_hash($oAlert->aExtras['profile_ip']));
    }

    protected function processBxMarketPhotosFileDeleted(&$oAlert)
    {
    	BxDolModule::getInstance($this->MODULE)->_oDb->deassociatePhotoWithContent(0, $oAlert->iObject);
    }
}

/** @} */
