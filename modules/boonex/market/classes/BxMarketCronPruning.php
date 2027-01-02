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

require_once(BX_DIRECTORY_PATH_INC . "design.inc.php");

class BxMarketCronPruning extends BxDolCron
{
    protected $_sModule;
    protected $_oModule;

    public function __construct()
    {
        $this->_sModule = 'bx_market';
        $this->_oModule = BxDolModule::getInstance($this->_sModule);

        parent::__construct();
    }

    function processing()
    {
        $oPayments = BxDolPayments::getInstance();
        if (!$oPayments->isActive())
            return;

        $oDb = $this->_oModule->_oDb;
        $iAfter = 0;

        while ($aLicenses = $oDb->getDueLicenses($iAfter)) {
            $aOrders = [];
            foreach ($aLicenses as $aLicense) {
                $iAfter = (int)$aLicense['id'];
                $sOrder = $aLicense['order'];
                if (!isset($aOrders[$sOrder])) {
                    $aSubscriptions = $oPayments->getSubscriptionsInfo(['subscription_id' => $sOrder], true);
                    $aOrders[$sOrder] = is_array($aSubscriptions) ? (reset($aSubscriptions) ?: []) : [];
                }
                $this->reconcileLicense($aLicense, $aOrders[$sOrder]);
            }
        }
    }

    protected function reconcileLicense($aLicense, $aSubscription)
    {
        $oDb = $this->_oModule->_oDb;
        $iBuyer = (int)$aLicense['profile_id'];
        $aData = $aSubscription['data'] ?? [];
        $sStatus = $aData['status'] ?? '';
        $iNow = time();

        // A failed provider lookup is not evidence of nonpayment or cancellation.
        if ($aSubscription && (int)$aSubscription['client_id'] !== $iBuyer)
            return;

        $bRemote = $aSubscription['remote_lookup'] ?? (!empty($aSubscription['provider']) && $aSubscription['provider'] !== 'manual');
        $bUnknownPayment = array_key_exists('payment_unpaid', $aData) && $aData['payment_unpaid'] === null;
        if ($bRemote && (!$sStatus || $sStatus === 'unknown' || ($bUnknownPayment && $sStatus !== 'canceled')))
            return;

        if (!empty($aData['payment_unpaid'])) {
            // The provider's new, unpaid period is not an extension of the last paid one.
            $iEnd = (int)($aLicense['paid_until'] ?: ($aSubscription['date_next'] ?? 0));
            if ($iEnd && $iEnd <= $iNow && !$aLicense['unpaid']) {
                $this->_oModule->suspendSubscriptionLicenses($iBuyer, $aLicense['order'], $iEnd);
                $aLicense = $oDb->getLicense(['type' => 'id', 'id' => $aLicense['id']]);
                if (!$aLicense)
                    return;
            }
        } elseif ($sStatus === 'active' && !empty($aData['cperiod_end']) && $aData['cperiod_end'] > $iNow) {
            $iEnd = max((int)$aData['cperiod_end'], (int)$aLicense['paid_until']);
            if ($iEnd > (int)$aLicense['paid_until'] || $aLicense['unpaid'])
                $oDb->updateLicense(['paid_until' => $iEnd, 'expired' => $iEnd + $oDb->getLicenseReserve(), 'unpaid' => 0, 'expired_notif' => 0],
                    ['id' => $aLicense['id'], 'expired' => $aLicense['expired'], 'unpaid' => $aLicense['unpaid']]);
            return;
        }

        if ($sStatus === 'canceled' && !$aLicense['expired_notif'] && !$aLicense['unpaid'] && !empty($aSubscription['pending_id'])) {
            if ($oDb->updateLicense(['expired_notif' => $iNow], ['id' => $aLicense['id'], 'expired' => $aLicense['expired'], 'expired_notif' => 0])) {
                BxDolPayments::getInstance()->sendSubscriptionExpirationLetters($aSubscription['pending_id'], $aLicense['order']);
            }
        }

        if ((int)$aLicense['expired'] > $iNow || !$oDb->processExpiredLicense($aLicense))
            return;

        /**
         * @hooks
         * @hookdef hook-bx_market-license_expire 'bx_market', 'license_expire' - hook on found expired license
         * - $unit_name - equals `bx_market`
         * - $action - equals `license_expire`
         * - $object_id - not used
         * - $sender_id - not used
         * - $extra_params - array of expired licenses
         * @hook @ref hook-bx_market-license_expire
         */
        bx_alert($this->_oModule->getName(), 'license_expire', 0, false, $aLicense);
    }
}

/** @} */
