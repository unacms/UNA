<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Payment Payment
 * @ingroup     UnaModules
 *
 * @{
 */

class BxPaymentProviderAppleInApp extends BxBaseModPaymentProvider implements iBxBaseModPaymentProvider
{
    protected $_sSecret;

    protected $_sVerifyReceipt;
    protected $_sVerifyReceiptSandbox;

    public function __construct($aConfig)
    {
    	$this->MODULE = 'bx_payment';

        parent::__construct($aConfig);

        $this->_sVerifyReceipt = 'https://buy.itunes.apple.com/verifyReceipt';
        $this->_sVerifyReceiptSandbox = 'https://sandbox.itunes.apple.com/verifyReceipt';
    }

    public function initOptions($aOptions)
    {
    	parent::initOptions($aOptions);

        $this->_sSecret = $this->getOption('secret');
    }

    public function initializeCheckout($iPendingId, $aCartInfo, $sRedirect = '')
    {
    	return $this->_sLangsPrefix . 'err_not_supported';
    }

    public function finalizeCheckout(&$aData)
    {
        return array('code' => 1, 'message' => $this->_sLangsPrefix . 'err_not_supported');
    }

    public function notify()
    {
        $iResult = $this->_processNotification();
        http_response_code($iResult);
    }

    public function getMenuItemsActionsRecurring($iClientId, $iVendorId, $aParams = array())
    {
        if(empty($aParams['id']))
            return array();

        $sPrefix = 'bx-payment-aina-';

        return array(
            array('id' => $sPrefix . 'cancel', 'name' => $sPrefix . 'cancel', 'class' => '', 'link' => 'https://apps.apple.com/account/subscriptions', 'target' => '_blank', 'title' => _t('_bx_payment_aina_menu_item_title_cancel'))
        );
    }

    protected function _processNotification()
    {
        $sPath = "php://input"; //BX_DIRECTORY_PATH_TMP . "aina_renew.json"; // "aina_init.json";
    	$sInput = @file_get_contents($sPath);
        $aNotification = json_decode($sInput, true);
        if(empty($aNotification) || !is_array($aNotification)) 
            return 404;

        $sType = $aNotification['notification_type'] ?? '';
        if(!in_array($sType, array('INITIAL_BUY_CUSTOM', 'DID_RENEW', 'REFUND', 'CANCEL'), true))
            return 200;

        $this->log($sType, 'Webhooks', BX_LOG_INFO);

        $sMethod = '_processNotification' . bx_gen_method_name($sType, array('.', '_', '-'));
    	if(!method_exists($this, $sMethod))
            return 200;

    	return $this->$sMethod($aNotification) ? 200 : 403;
    }

    protected function _processNotificationInitialBuyCustom($aNotification)
    {
        $aTransaction = $this->_getLatestTransaction($aNotification['original_data']['transactionReceipt'] ?? '',
            ($aNotification['original_transaction'] ?? '') ?: ($aNotification['transaction'] ?? ''));
        if (!$aTransaction || $aTransaction['product_id'] !== ($aNotification['product'] ?? '')
            || $aTransaction['transaction_id'] !== ($aNotification['transaction'] ?? '') || !empty($aTransaction['cancellation_date_ms']))
            return false;

        $sOrder = $aNotification['transaction'];
        if(!empty($aNotification['original_transaction']))
            $sOrder = $aNotification['original_transaction'];
        $sOrder = bx_process_input($sOrder);

        $aPending = $this->_oModule->_oDb->getOrderPending(array('type' => 'order', 'order' => $sOrder));
        if(!empty($aPending) && is_array($aPending) && (int)$aPending['processed'] == 1)
            return false;

        $sModule = bx_process_input($aNotification['module']);
        $aModule = $this->_oModule->_oDb->getModuleByName($sModule);
        if(empty($aModule) || !is_array($aModule))
            return false;

        $iClient = (int)$aNotification['profile_id'];

        $aInfo = $this->_oModule->getObjectCart()->getInfo(BX_PAYMENT_TYPE_RECURRING, $iClient, $this->_iVendor, array(
            array($this->_iVendor, $aModule['id'], bx_process_input($aNotification['product']), (int)$aNotification['count'])
        ));

        if(empty($aInfo) || $aInfo['vendor_id'] == BX_PAYMENT_EMPTY_ID || empty($aInfo['items']))
            return false;

        $iPendingId = $this->_oModule->_oDb->insertOrderPending($iClient, BX_PAYMENT_TYPE_RECURRING, $this->_sName, $aInfo);
        if(empty($iPendingId))
            return false;

        $aPending = $this->_oModule->_oDb->getOrderPending(array('type' => 'id', 'id' => $iPendingId));

        $aSubscription = array(
            'customer_id' => '', 
            'subscription_id' => $sOrder,
            'status' => BX_PAYMENT_SBS_STATUS_ACTIVE
        );

        if(!$this->_oModule->getObjectSubscriptions()->register($aPending, $aSubscription))
            return false;

        $this->_oModule->_oDb->updateOrderPending($iPendingId, array(
            'order' => $sOrder,
            'error_code' => 0,
            'error_msg' => _t('_bx_payment_aina_msg_subscribed')
        ));

        return $this->_registerTransaction($iPendingId, $aTransaction);
    }

    protected function _registerTransaction($aPending, $aTransaction)
    {
        return $this->_oModule->registerPayment($aPending, ['provider_transaction' => [
            'id' => $aTransaction['transaction_id'],
            'product' => $aTransaction['product_id'],
            'purchased' => $aTransaction['purchase_date_ms'],
        ]]);
    }

    protected function _processNotificationDidRenew(&$aNotification)
    {
        $aReceipt = $aNotification['unified_receipt'] ?? [];
        $aRenew = $aReceipt['pending_renewal_info'][0] ?? [];
        $aTransaction = $this->_getLatestTransaction($aReceipt['latest_receipt'] ?? '', $aRenew['original_transaction_id'] ?? '');
        if (!$aTransaction || $aTransaction['product_id'] !== ($aRenew['product_id'] ?? '')
            || !empty($aTransaction['cancellation_date_ms']))
            return false;

        $sOriginal = $aTransaction['original_transaction_id'];
        $aOrders = $this->_oModule->_oDb->getSubscriptionOrderIds($this->_iVendor, $this->_sName, [$sOriginal]);
        return isset($aOrders[$sOriginal]) && $this->_applyTransaction($aTransaction, false, $aOrders[$sOriginal]['id']);
    }

    protected function _processNotificationRefund(&$aNotification)
    {
        //TODO: We need to get 'PendingId' to process refund.
    }

    protected function _processNotificationCancel(&$aNotification)
    {
        // In Apple's original notification format CANCEL is a refund, not an auto-renewal preference.
        $aReceipt = $aNotification['unified_receipt'] ?? [];
        if (empty($aReceipt['latest_receipt_info']) || !is_array($aReceipt['latest_receipt_info']))
            return false;

        $aRefunds = [];
        foreach ($aReceipt['latest_receipt_info'] as $aRow) {
            if (!empty($aRow['cancellation_date_ms']) && is_string($aRow['original_transaction_id'] ?? null)
                && is_string($aRow['transaction_id'] ?? null))
                $aRefunds[$aRow['transaction_id']] = $aRow;
        }
        if (!$aRefunds || empty($aReceipt['latest_receipt']))
            return false;

        // One verification even if the notification contains several past refunds.
        $aVerified = $this->_receiptTransactions($aReceipt['latest_receipt']);
        if (!$aVerified)
            return false;

        $aSuperseded = [];
        $aLatestRefunds = [];
        foreach ($aRefunds as $aRefund) {
            $sOriginal = $aRefund['original_transaction_id'];
            $aLast = $aVerified[$sOriginal] ?? null;
            if (!$aLast || !isset($aLast['refunds'][$aRefund['transaction_id']]))
                continue;

            $aVerifiedRefund = $aLast['refunds'][$aRefund['transaction_id']];
            if ($aVerifiedRefund['product_id'] !== ($aRefund['product_id'] ?? '')
                || $aVerifiedRefund['cancellation_date_ms'] !== $aRefund['cancellation_date_ms'])
                continue;

            // An older payment can be refunded while a later period remains in force.
            if ($aLast['latest']['transaction_id'] !== $aRefund['transaction_id']) {
                $aSuperseded[$sOriginal] = true;
                continue;
            }
            $aLatestRefunds[$sOriginal] = $aVerifiedRefund;
        }

        // Even a no-op for an older period must match an order at this endpoint.
        $aOrders = $this->_oModule->_oDb->getSubscriptionOrderIds($this->_iVendor, $this->_sName, array_keys($aLatestRefunds + $aSuperseded));
        if (!$aOrders)
            return false;

        $bSuccess = true;
        foreach ($aOrders as $sOriginal => $aOrder)
            if (isset($aLatestRefunds[$sOriginal]) && !$this->_applyTransaction($aLatestRefunds[$sOriginal], true, $aOrder['id']))
                $bSuccess = false;

        return $bSuccess;
    }

    protected function _applyTransaction($aTransaction, $bRefund, $iPendingId)
    {
        $oDb = $this->_oModule->_oDb;
        $sOriginal = $aTransaction['original_transaction_id'];
        if (!$oDb->lockSubscriptionOrder($iPendingId))
            return false;

        try {
            $aPending = $oDb->getOrderPending(['type' => 'id', 'id' => $iPendingId]);
            if (!$aPending || $aPending['order'] !== $sOriginal || $aPending['type'] !== BX_PAYMENT_TYPE_RECURRING
                || $aPending['provider'] !== $this->_sName || (int)$aPending['seller_id'] !== (int)$this->_iVendor
                || empty($aPending['processed']) || empty($aPending['items']))
                return false;

            $aItems = $this->_oModule->_oConfig->descriptorsM2A($aPending['items']);
            if (count($aItems) !== 1)
                return false;

            $aItem = reset($aItems);
            $aData = !empty($aPending['data']) ? unserialize($aPending['data'], ['allowed_classes' => false]) : [];
            $aCurrent = $aData['provider_transaction'] ?? [];
            if (!empty($aCurrent)) {
                if ($aCurrent['product'] !== $aTransaction['product_id'])
                    return false;
                if ($aCurrent['purchased'] > $aTransaction['purchase_date_ms'])
                    return true;
            } else {
                $aProduct = $this->_oModule->callGetSubscriptionItem((int)$aItem['module_id'], [$aItem['item_id'], $aPending['client_id']]);
                if (($aProduct['name'] ?? '') !== $aTransaction['product_id'])
                    return false;
            }

            $aSubscription = $oDb->getSubscription(['type' => 'pending_id', 'pending_id' => $aPending['id']]);
            if (!$aSubscription)
                return $bRefund;
            if ($aSubscription['subscription_id'] !== $sOriginal)
                return false;

            $oSubscriptions = $this->_oModule->getObjectSubscriptions();
            if (!$bRefund) {
                if (($aCurrent['id'] ?? '') === $aTransaction['transaction_id'])
                    return true;

                return $oSubscriptions->prolong($aPending) && $this->_registerTransaction($aPending, $aTransaction);
            }

            return $this->_cancelRefundedPeriod($aPending, $aItem, $aTransaction, $aCurrent, $aData);
        } finally {
            $oDb->unlockSubscriptionOrder($iPendingId);
        }
    }

    // refundPayment() removes all renewals. Revoke only the matching license and retain the order.
    protected function _cancelRefundedPeriod($aPending, $aItem, $aTransaction, $aCurrent, $aData)
    {
        $sTransaction = $aTransaction['transaction_id'];
        // CANCEL can arrive before DID_RENEW. End renewal without revoking the previous paid period.
        $sLicense = '';
        if ($aCurrent) {
            if ($aCurrent['id'] === $sTransaction)
                $sLicense = $aCurrent['license'] ?? '';
            elseif (empty($aCurrent['purchased']) || $aCurrent['purchased'] >= $aTransaction['purchase_date_ms'])
                return false;
        }

        if (!$aCurrent && $aPending['order'] === $sTransaction)
            $sLicense = $this->_oModule->_oDb->getOnlySubscriptionLicense($aPending['id']);

        if ($sLicense !== '' && ($aData['apple_revoked'] ?? '') !== $sTransaction) {
            if (!$this->_oModule->callUnregisterSubscriptionItem((int)$aItem['module_id'], [
                $aPending['client_id'], $aPending['seller_id'], $aItem['item_id'], $aItem['item_count'], $aPending['order'], $sLicense,
            ]))
                return false;

            // If local cancellation fails, a retry must not revoke the same license twice.
            if (!$this->_oModule->_oDb->updateOrderPendingData($aPending['id'], ['apple_revoked' => $sTransaction]))
                return false;
        }

        return (bool)$this->_oModule->getObjectSubscriptions()->cancelLocal($aPending, 'refund');
    }

    protected function _getLatestTransaction($sReceipt, $sOriginal)
    {
        if (!is_string($sOriginal) || $sOriginal === '')
            return false;

        return $this->_receiptTransactions($sReceipt)[$sOriginal]['latest'] ?? false;
    }

    protected function _receiptTransactions($sReceipt)
    {
        if (!is_string($sReceipt) || $sReceipt === '' || empty($this->_sSecret))
            return [];

        $aInput = $this->_verifyReceipt($sReceipt);
        if (($aInput['status'] ?? null) !== 0 || empty($aInput['latest_receipt_info']) || !is_array($aInput['latest_receipt_info']))
            return [];

        $aResult = [];
        foreach ($aInput['latest_receipt_info'] as $aRow) {
            $sOriginal = $aRow['original_transaction_id'] ?? '';
            if (!is_string($sOriginal) || !ctype_digit($sOriginal) || empty($aRow['product_id'])
                || !is_string($aRow['transaction_id'] ?? null) || !ctype_digit($aRow['transaction_id'])
                || !is_string($aRow['purchase_date_ms'] ?? null) || !ctype_digit($aRow['purchase_date_ms']))
                return [];

            $aLatest = $aResult[$sOriginal]['latest'] ?? null;
            if ($aLatest && $aLatest['purchase_date_ms'] === $aRow['purchase_date_ms']
                && $aLatest['transaction_id'] !== $aRow['transaction_id'])
                return [];
            if (!$aLatest || $aLatest['purchase_date_ms'] < $aRow['purchase_date_ms'])
                $aResult[$sOriginal]['latest'] = $aRow;

            if (!empty($aRow['cancellation_date_ms']) && is_string($aRow['cancellation_date_ms'])
                && ctype_digit($aRow['cancellation_date_ms']) && in_array($aRow['is_upgraded'] ?? false, [false, 'false'], true))
                $aResult[$sOriginal]['refunds'][$aRow['transaction_id']] = $aRow;
        }
        return $aResult;
    }

    protected function _verifyReceipt($sReceipt)
    {
        $aRequest = array(
            'receipt-data' => $sReceipt,
            'password' => $this->_sSecret
        );

        $sInput = bx_file_get_contents($this->_sVerifyReceipt, $aRequest, 'post-json');
        $aInput = json_decode($sInput, true);

        if(isset($aInput['status']) && (int)$aInput['status'] == 21007) {
            $sInput = bx_file_get_contents($this->_sVerifyReceiptSandbox, $aRequest, 'post-json');
            $aInput = json_decode($sInput, true);
        }

        return $aInput;
    }
}

/** @} */
