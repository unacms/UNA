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

require_once('BxPaymentProviderStripeBasic.php');

class BxPaymentProviderStripeV3 extends BxPaymentProviderStripeBasic implements iBxBaseModPaymentProvider
{
    protected $_oStripe;

    protected $_iAmountPrecision;

    function __construct($aConfig)
    {
        parent::__construct($aConfig);

        $this->_aIncludeJs = array(
            'stripe_v3.js'
        );

        $this->_oStripe = null;

        $this->_iAmountPrecision = 2;
    }

    public function actionGetSessionRecurring()
    {
        $aClient = $this->_oModule->getProfileInfo();

        $aParams = array(
            'seller_id' => (int)bx_get('seller_id'),
            'seller_provider' => bx_process_input(bx_get('seller_provider')),
            'module_id' => (int)bx_get('module_id'),
            'item_id' => (int)bx_get('item_id'),
            'item_count' => (int)bx_get('item_count'),
            'item_addons' => '',
            'redirect' => bx_process_input(bx_get('redirect')),
            'custom' => bx_process_input(bx_get('custom')),
        );
        
        if(($mixedItemAddons = bx_get('item_addons')) !== false) {
            $mixedItemAddons = bx_process_input($mixedItemAddons);
            if(!is_array($mixedItemAddons))
                $mixedItemAddons = strpos($mixedItemAddons, ',') !== false ? explode(',', $mixedItemAddons) : [$mixedItemAddons];

            $aParams['item_addons'] = $this->_oModule->_oConfig->a2s($mixedItemAddons);
        }

        $aItems = array($this->_oModule->_oConfig->descriptorA2S(array(
            'seller_id' => $aParams['seller_id'],
            'module_id' => $aParams['module_id'],
            'item_id' => $aParams['item_id'],
            'item_count' => $aParams['item_count'],
            'item_addons' => $aParams['item_addons'],
        )));

        $oCart = $this->_oModule->getObjectCart();
        $aCartInfo = $oCart->getInfo(BX_PAYMENT_TYPE_RECURRING, $aClient['id'], $aParams['seller_id'], $aItems);
        if(empty($aCartInfo) || !is_array($aCartInfo))
            return echoJson(array('msg' => _t('_bx_payment_err_nothing_selected')));

        /*
         * A member who has a subscription for a module which allows one subscription only changes
         * the subscription instead of starting a second one.
         */
        $aChange = $this->_oModule->getObjectSubscriptions()->subscribeOrChange($aParams['seller_id'], $aParams['module_id'], $aParams['item_id'], $aParams['item_count'], $aParams['item_addons'], $aParams['redirect']);
        if($aChange !== null) {
            if((int)$aChange['code'] == 0)
                return echoJson(array('msg' => $aChange['message'], 'reload' => 1));

            return echoJson(array('msg' => $aChange['message']));
        }

        $aItem = reset($aCartInfo['items']);

        $aSessionParams = array(
            'cancel_url' => $aItem['url'],
            'success_url' => bx_append_url_params($this->_oModule->_oConfig->getUrl('URL_SUBSCRIBE_JSON'), array_merge($aParams, array(
                'session_id' => '{CHECKOUT_SESSION_ID}'
            )), false)
        );

        $mixedSession = $this->_createSession(BX_PAYMENT_TYPE_RECURRING, $aSessionParams, $aClient, $aCartInfo);
        if($mixedSession === false)
            return echoJson(array('msg' => _t('_bx_payment_err_cannot_perform')));

        $sJsObject = $this->getJsObject(array(
            'iModuleId' => $aParams['module_id'],
            'iSellerId' => $aParams['seller_id'],
            'iItemId' => $aParams['item_id']
        ));

        return echoJson(array(
            'code' => 0, 
            'session_id' => $mixedSession['id'],
            'eval' => $sJsObject . '.onSubscribe(oData);'
        ));
    }

    public function authorizeCheckout($iPendingId, $aCartInfo, $sRedirect = '')
    {
        $sSessionId = bx_process_input(bx_get('session_id'));

    	if(empty($aCartInfo['items']) || !is_array($aCartInfo['items']))
            return $this->_sLangsPrefix . 'err_empty_items';

        $aClient = $this->_oModule->getProfileInfo();
        $aVendor = $this->_oModule->getProfileInfo($aCartInfo['vendor_id']);

        $aPending = $this->_oModule->_oDb->getOrderPending(array('type' => 'id', 'id' => $iPendingId));
        if(!empty($aPending['order']) || !empty($aPending['error_code']) || !empty($aPending['error_msg']) || (int)$aPending['processed'] != 0)
            return $this->_sLangsPrefix . 'err_already_processed';

        switch($aPending['type']) {
            case BX_PAYMENT_TYPE_SINGLE:
                $mixedResult = $this->_getSession(BX_PAYMENT_TYPE_SINGLE, $sSessionId);
                if($mixedResult === false)
                    return $this->_sLangsPrefix . 'err_cannot_perform';

                return [
                    'code' => BX_PAYMENT_RESULT_SUCCESS,
                    'redirect' => $this->getReturnDataUrl($aVendor['id'], array(
                        'mode' => $mixedResult['mode'],
                        'order_id' => $mixedResult['order_id'],
                        'customer_id' => $mixedResult['customer_id'], 
                        'pending_id' => $aPending['id'],
                        'redirect' => $sRedirect
                    ))
                ];

            case BX_PAYMENT_TYPE_RECURRING:
                return $this->_sLangsPrefix . 'err_not_supported';
        }
    }

    public function captureAuthorizedCheckout($sOrderAuth, $mixedPending, $aInfo)
    {
        $aPending = is_array($mixedPending) ? $mixedPending : $this->_oModule->_oDb->getOrderPending(['type' => 'id', 'id' => (int)$mixedPending]);
        if(empty($aPending) || !is_array($aPending))
            return ['code' => 2, 'message' => $this->_sLangsPrefix . 'err_empty_order'];

        $bPaid = false;
        $sOrder = '';
        switch($aPending['type']) {
            case BX_PAYMENT_TYPE_SINGLE:
                $oPaymentIntent = $this->_createPaymentIntent($sOrderAuth, $aInfo['items_price'], $aInfo['vendor_currency_code']);
                if($oPaymentIntent === false)
                    return ['code' => 3, 'message' => $this->_sLangsPrefix . 'err_cannot_perform'];

                $aPaymentIntent = $oPaymentIntent->jsonSerialize();
                if(empty($aPaymentIntent) || !is_array($aPaymentIntent))
                    return ['code' => 3, 'message' => $this->_sLangsPrefix . 'err_cannot_perform'];

                $bPaid = $aPaymentIntent['status'] == 'succeeded';
                $sOrder = $aPaymentIntent['id'];
                break;

            case BX_PAYMENT_TYPE_RECURRING:
                return ['code' => 1, 'message' => $this->_sLangsPrefix . 'err_not_supported'];
        }

        $aResult = [
            'code' => BX_PAYMENT_RESULT_SUCCESS,
            'message' => $this->_sLangsPrefix . 'strp_msg_charged',
            'pending_id' => $aPending['id'],
            'paid' => $bPaid
        ];

        //--- Update pending transaction
        $this->_oModule->_oDb->updateOrderPending($aResult['pending_id'], [
            'order' => $sOrder,
            'error_code' => $aResult['code'],
            'error_msg' => _t($aResult['message']),
        ]);

        return $aResult;
    }

    public function initializeCheckout($iPendingId, $aCartInfo, $sRedirect = '')
    {
        $sSessionId = bx_process_input(bx_get('session_id'));

    	if(empty($aCartInfo['items']) || !is_array($aCartInfo['items']))
            return $this->_sLangsPrefix . 'err_empty_items';

        $aClient = $this->_oModule->getProfileInfo();
        $aVendor = $this->_oModule->getProfileInfo($aCartInfo['vendor_id']);

        $aPending = $this->_oModule->_oDb->getOrderPending(array('type' => 'id', 'id' => $iPendingId));
        if(!empty($aPending['order']) || !empty($aPending['error_code']) || !empty($aPending['error_msg']) || (int)$aPending['processed'] != 0)
            return $this->_sLangsPrefix . 'err_already_processed';

        switch($aPending['type']) {
            case BX_PAYMENT_TYPE_SINGLE:
                $mixedResult = $this->_getSession(BX_PAYMENT_TYPE_SINGLE, $sSessionId);
                if (empty($mixedResult) || empty($mixedResult['order_id']))
                    return $this->_sLangsPrefix . 'err_cannot_perform';
                break;

            case BX_PAYMENT_TYPE_RECURRING:
                $mixedResult = $this->_getSession(BX_PAYMENT_TYPE_RECURRING, $sSessionId);
                if($mixedResult === false || empty($mixedResult['order_id']))
                    return $this->_sLangsPrefix . 'err_cannot_perform';
                break;
        }

        $aProcessed = $this->_oModule->_oDb->getOrderPending(['type' => 'order', 'order' => $mixedResult['order_id']]);
        if(!empty($aProcessed) && is_array($aProcessed) && (int)$aProcessed['processed'] != 0 && $aProcessed['id'] != $iPendingId)
            return $this->_sLangsPrefix . 'err_already_processed';

        $aPromotion = $this->_getPromotionPayment($mixedResult, $aPending, $aCartInfo);
        if ($aPromotion === false
            || ($aPending['type'] === BX_PAYMENT_TYPE_SINGLE && !($aPromotion['paid'] ?? ($mixedResult['status'] === 'paid'))))
            return $this->_sLangsPrefix . 'err_cannot_perform';

        // A return can resume after this write and before the redirect to finalization.
        if ($aPromotion !== null && $this->_getPendingPromotion($aPending) !== $aPromotion
            && !$this->_oModule->_oDb->updateOrderPendingData($iPendingId, ['stripe_promotion' => $aPromotion]))
            return $this->_sLangsPrefix . 'err_cannot_perform';

        $aData = [
            'mode' => $mixedResult['mode'],
            'order_id' => $mixedResult['order_id'],
            'customer_id' => $mixedResult['customer_id'], 
            'pending_id' => $aPending['id'],
            'redirect' => $sRedirect
        ];

        if(bx_is_api())
            return $this->_oModule->serviceFinalizeCheckout($this->_sName, $aVendor['id'], $aData);

        header("Location: " . $this->getReturnDataUrl($aVendor['id'], $aData));
        exit;
    }

    public function finalizeCheckout(&$aData)
    {
        $sMode = bx_process_input($aData['mode']);
    	$sOrderId = bx_process_input($aData['order_id']);
    	$sCustomerId = bx_process_input($aData['customer_id']);
        $iPendingId = bx_process_input($aData['pending_id'], BX_DATA_INT);
        if(empty($iPendingId))
            return array('code' => 1, 'message' => $this->_sLangsPrefix . 'err_wrong_data');

        $sRedirect = bx_process_input($aData['redirect']);

        $aPending = $this->_oModule->_oDb->getOrderPending(array('type' => 'id', 'id' => $iPendingId));
        if(!empty($aPending['order']) || !empty($aPending['error_code']) || !empty($aPending['error_msg']) || (int)$aPending['processed'] != 0)
            return array('code' => 3, 'message' => $this->_sLangsPrefix . 'err_already_processed');

        $aPromotion = $this->_getPendingPromotion($aPending);
        if ($aPromotion && ($aPromotion['order'] !== $sOrderId || $aPromotion['customer'] !== $sCustomerId
            || $aPromotion['mode'] !== $sMode))
            return ['code' => 4, 'message' => $this->_sLangsPrefix . 'err_cannot_perform'];

        $aResult = array(
            'code' => BX_PAYMENT_RESULT_SUCCESS,
            'message' => '',
            'pending_id' => $iPendingId,
            'customer_id' => '',
            'subscription_id' => '',
            'client_name' => '',
            'client_email' => '',
            'authorized' => false,
            'paid' => false,
            'trial' => false,
            'redirect' => $sRedirect
        );

        switch($aPending['type']) {
            case BX_PAYMENT_TYPE_SINGLE:
                $oCustomer = $this->_retrieveCustomer(BX_PAYMENT_TYPE_SINGLE, $sCustomerId);
                if($oCustomer === false)
                    return array('code' => 4, 'message' => $this->_sLangsPrefix . 'err_cannot_perform');

                $aCustomer = $oCustomer->jsonSerialize();
                if(empty($aCustomer) || !is_array($aCustomer))
                    return array('code' => 4, 'message' => $this->_sLangsPrefix . 'err_cannot_perform');

                $sMessage = '';
                $bPaid = $bAuthorized = false;
                switch($sMode) {
                    case 'setup':
                        $oSetupIntent = $this->_retrieveSetupIntent($sOrderId);
                        if($oSetupIntent === false)
                            return array('code' => 4, 'message' => $this->_sLangsPrefix . 'err_cannot_perform');
                        
                        $aSetupIntent = $oSetupIntent->jsonSerialize();
                        if(empty($aSetupIntent) || !is_array($aSetupIntent))
                            return array('code' => 4, 'message' => $this->_sLangsPrefix . 'err_cannot_perform');
                                
                        $sMessage = $this->_sLangsPrefix . 'strp_msg_authorized';
                        $bAuthorized = $aSetupIntent['status'] == 'succeeded';
                        break;

                    case 'payment':
                        if ($aPromotion && $aPromotion['paid'] && $aPromotion['amount'] == 0) {
                            $sMessage = $this->_sLangsPrefix . 'strp_msg_charged';
                            $bPaid = true;
                            break;
                        }
                        $oPaymentIntent = $this->_retrievePaymentIntent($sOrderId);
                        if($oPaymentIntent === false)
                            return array('code' => 4, 'message' => $this->_sLangsPrefix . 'err_cannot_perform');

                        $aPaymentIntent = $oPaymentIntent->jsonSerialize();
                        if(empty($aPaymentIntent) || !is_array($aPaymentIntent))
                            return array('code' => 4, 'message' => $this->_sLangsPrefix . 'err_cannot_perform');

                        $sMessage = $this->_sLangsPrefix . 'strp_msg_charged';
                        $bPaid = $aPaymentIntent['status'] == 'succeeded';
                        if ($aPromotion && (!$aPromotion['paid']
                            || ($aPaymentIntent['amount_received'] ?? null) !== (int)round(100 * $aPromotion['amount'])
                            || strcasecmp($aPaymentIntent['currency'] ?? '', $aPending['currency']) !== 0))
                            return ['code' => 4, 'message' => $this->_sLangsPrefix . 'err_cannot_perform'];
                        break;
                }

                $aResult = array_merge($aResult, array(
                    'message' => $sMessage,
                    'client_email' => $aCustomer['email'],
                    'authorized' => $bAuthorized,
                    'paid' => $bPaid,
                ));
                break;

            case BX_PAYMENT_TYPE_RECURRING:
                $oCustomer = $this->_retrieveCustomer(BX_PAYMENT_TYPE_RECURRING, $sCustomerId);
                $oSubscription = $this->_retrieveSubscription($sCustomerId, $sOrderId);
                if($oCustomer === false || $oSubscription === false)
                    return array('code' => 4, 'message' => $this->_sLangsPrefix . 'err_cannot_perform');

                $aCustomer = $oCustomer->jsonSerialize();
                $aSubscription = $oSubscription->jsonSerialize();
                if(empty($aCustomer) || !is_array($aCustomer) || empty($aSubscription) || !is_array($aSubscription))
                    return array('code' => 4, 'message' => $this->_sLangsPrefix . 'err_cannot_perform');

                $aResult = array_merge($aResult, [
                    'message' => $this->_sLangsPrefix . 'strp_msg_subscribed',
                    'customer_id' => $sCustomerId,
                    'subscription_id' => $sOrderId,
                    'client_email' => $aCustomer['email'],
                    'trial' => $this->isSubscriptionStatus(BX_PAYMENT_SBS_STATUS_TRIAL, $aSubscription)
                ]);

                // Consume an early invoice even when the session has already settled the balance.
                $aPaymentPending = $this->_oModule->_oDb->getStrpPaymentPending($sOrderId);
                if ($aResult['trial'])
                    break;

                if ($aPromotion && $aPromotion['paid'] && $aPromotion['amount'] == 0) {
                    $aResult['paid'] = true;
                    break;
                }

                if (empty($aPaymentPending) || !is_array($aPaymentPending))
                    break;

                $fExpected = $aPromotion['amount'] ?? $aPending['amount'];
                if ($aPromotion || $this->_bCheckAmount) {
                    $sCurrency = $aPromotion ? $aPending['currency'] : $this->_oModule->_oConfig->getDefaultCurrencyCode();
                    if ((float)$fExpected != (float)$aPaymentPending['amount'] || strcasecmp($sCurrency, $aPaymentPending['currency']) !== 0)
                        break;
                }

                $aResult['paid'] = true;
                break;
        }

        if ($aPromotion && $aResult['paid'])
            $aResult['payment_details'] = ['amount' => $aPromotion['amount'], 'currency' => $aPending['currency']];

        //--- Update pending transaction ---//
        $this->_oModule->_oDb->updateOrderPending($iPendingId, array(
            'order' => $sOrderId,
            'error_code' => $aResult['code'],
            'error_msg' => _t($aResult['message'])
        ));

        return $aResult;
    }

    public function isCancelAtPeriodEndSupported()
    {
        return true;
    }

    public function isChangeRecurringSupported()
    {
        return true;
    }

    public function getMenuItemsActionsRecurring($iClientId, $iVendorId, $aParams = array())
    {
        $aItems = parent::getMenuItemsActionsRecurring($iClientId, $iVendorId, $aParams);
        if(empty($aItems) || !is_array($aItems))
            return $aItems;

        /*
         * What a subscription is for is changed by choosing another item in the module it belongs to.
         * The price of a Stripe v3 subscription isn't a plan that could be switched here.
         */
        $sId = 'bx-payment-strp-details_change';
        foreach($aItems as $iKey => $aItem)
            if(isset($aItem['id']) && $aItem['id'] == $sId)
                unset($aItems[$iKey]);

        return array_values($aItems);
    }

    public function changeDetailsRecurring($iPendingId, $sCustomerId, $sSubscriptionId)
    {
        return array('code' => 1, 'message' => _t($this->_sLangsPrefix . 'err_not_supported'));
    }

    public function cancelRecurring($iPendingId, $sCustomerId, $sSubscriptionId, $bAtPeriodEnd = false)
    {
        $aSubscription = $this->_getSubscriptionForChange($sCustomerId, $sSubscriptionId);
        if($aSubscription === 'gone')
            return true;

        if($aSubscription === false)
            return false;

        /*
         * A schedule renews the subscription on its own when its phases end.
         */
        if($this->_releaseSchedule($aSubscription) === false)
            return false;

        if(!$bAtPeriodEnd)
            return $this->_cancelSubscription($sCustomerId, $sSubscriptionId) !== false;

        try {
            $oSubscription = $this->_getStripe()->subscriptions->update($sSubscriptionId, array(
                'cancel_at_period_end' => true
            ));
        }
        catch (Exception $oException) {
            return $this->_processException('Cancel Subscription At Period End Error: ', $oException);
        }

        /**
         * @hooks
         * @hookdef hook-bx_payment-stripe_v3_cancel_subscription 'bx_payment', 'stripe_v3_cancel_subscription' - hook after a subscription was canceled or was set to be canceled at the end of the period
         * - $unit_name - equals `bx_payment`
         * - $action - equals `stripe_v3_cancel_subscription`
         * - $object_id - not used
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `subscription_id` - [string] unique subscription id
         *      - `subscription_object` - [object] an instance of subscription, redurned by payment provider
         *      - `at_period_end` - [boolean] whether the subscription was set to be canceled at the end of the period instead of being canceled at once
         * @hook @ref hook-bx_payment-stripe_v3_cancel_subscription
         */
        bx_alert($this->_oModule->_oConfig->getName(), $this->_sName . '_cancel_subscription', 0, false, [
            'subscription_id' => $sSubscriptionId,
            'subscription_object' => &$oSubscription,
            'at_period_end' => true
        ]);

        return true;
    }

    public function changeRecurring($iPendingId, $sCustomerId, $sSubscriptionId, $aCartInfo, $sDirection)
    {
        if(empty($aCartInfo['items']) || !is_array($aCartInfo['items']))
            return false;

        $aSubscription = $this->_getSubscriptionForChange($sCustomerId, $sSubscriptionId);
        if($aSubscription === 'gone')
            return array('error' => 'gone');

        if($aSubscription === false)
            return false;

        $aItemsOld = $this->_getItems($aSubscription);
        if(empty($aItemsOld))
            return false;

        $sCurrency = strtoupper((string)($aItemsOld[0]['price']['currency'] ?? ''));
        if(empty($sCurrency))
            return false;

        $aSpecs = [];
        foreach($aCartInfo['items'] as $aItem)
            $aSpecs = array_merge($aSpecs, $this->_getPriceSpecs(BX_PAYMENT_TYPE_RECURRING, $aItem, array(
                'vendor_currency_code' => $aCartInfo['vendor_currency_code'] ?? ''
            )));

        if(empty($aSpecs))
            return false;

        $bIntervalChanged = $this->_isIntervalChanged($aItemsOld, $aSpecs);
        $bTrial = $aSubscription['status'] == 'trialing';

        /*
         * Nothing is charged during a trial, and a trial cannot be moved to another period.
         */
        if($bTrial && $bIntervalChanged)
            return array('error' => 'trial');

        /*
         * Stripe resets the date a subscription is renewed at and charges a whole period at once
         * when the price of the subscription is replaced with the price of another period, so an
         * upgrade to another period isn't performed: the member would be charged for a period they
         * didn't ask for instead of the difference, and the date they have paid until would be lost.
         */
        if($bIntervalChanged && $sDirection == 'upgrade')
            return array('error' => 'period');

        $aPrices = $this->_createPrices($aSpecs, $sCurrency);
        if($aPrices === false)
            return false;

        $aItems = $this->_getItemsForUpdate($aItemsOld, $aPrices);
        if($aItems === false)
            return false;

        /*
         * A schedule renews the subscription on its own when its phases end, and the change
         * would be lost.
         */
        if($this->_releaseSchedule($aSubscription) === false)
            return false;

        if($sDirection == 'upgrade' && !$bTrial)
            $aResult = $this->_changeWithInvoice($sSubscriptionId, $aSubscription, $aItems);
        else if($bIntervalChanged)
            $aResult = $this->_changeWithSchedule($sSubscriptionId, $aSubscription, $aPrices);
        else
            $aResult = $this->_changeWithoutProration($sSubscriptionId, $aItems);

        if($aResult === false || isset($aResult['error']))
            return $aResult;

        $aResult['amount'] = $this->_getAmount($aPrices);
        $aResult['currency'] = $sCurrency;
        $aResult['interval_changed'] = $bIntervalChanged;

        return $aResult;
    }

    public function getButtonSingle($iClientId, $iVendorId, $aParams = array())
    {
        if(!isset($aParams['sAction']))
            return '';

        return $aParams['sAction'] . parent::getButtonSingle($iClientId, $iVendorId, $aParams);
    }

    public function overwriteCheckoutParamsSingle($aParams, &$oGrid)
    {
        $aClient = $this->_oModule->getProfileInfo();

        $oCart = $this->_oModule->getObjectCart();
        $aCartInfo = $oCart->getInfo(BX_PAYMENT_TYPE_SINGLE, $aClient['id'], $aParams['seller_id'], $aParams['items']);
        if(empty($aCartInfo) || !is_array($aCartInfo))
            return array('msg' => _t('_bx_payment_err_nothing_selected'));

        $aSessionParams = array(
            'cancel_url' => $oCart->serviceGetCartUrl($aParams['seller_id']),
            'success_url' => bx_append_url_params($this->_oModule->_oConfig->getUrl('URL_CART_CHECKOUT'), array_merge($aParams, array(
                'session_id' => '{CHECKOUT_SESSION_ID}'
            )), false)
        );

        $mixedSession = $this->_createSession(BX_PAYMENT_TYPE_SINGLE, $aSessionParams, $aClient, $aCartInfo);
        if($mixedSession === false)
            return array('msg' => _t('_bx_payment_err_cannot_perform'));

        return array(
            'eval' => $this->_oModule->_oConfig->getJsObject($this->_sName) . '.onCartCheckout(oData);', 
            'session_id' => $mixedSession['id']
        );
    }

    /**
     * Note. Isn't used for now in default version.
     */
    public function createSessionAuthorize($sType, $iClientId, $iSellerId, $sItems, $aSessionParams = [])
    {
        $aClient = $this->_oModule->getProfileInfo($iClientId);

        $oCart = $this->_oModule->getObjectCart();
        $aCartInfo = $oCart->getInfo($sType, $aClient['id'], $iSellerId, $sItems);
        if(empty($aCartInfo) || !is_array($aCartInfo))
            return false;

        $aSessionParams = array_merge([
            'cancel_url' => $oCart->serviceGetCartUrl($iSellerId),
            'success_url' => bx_append_url_params($this->_oModule->_oConfig->getUrl('URL_AUTHORIZE') . $sType . '/', [
                'provider' => $this->_sName,
                'seller_id' => $iSellerId,
                'items' => $sItems,
                'session_id' => '{CHECKOUT_SESSION_ID}'
            ], false)
        ], $aSessionParams);

        $mixedSession = $this->_createSession('authorize', $aSessionParams, $aClient, $aCartInfo);
        if($mixedSession === false)
            return false;

        return $mixedSession['id'];
    }

    /*
     * https://stripe.com/docs/checkout/embedded/quickstart?client=react&lang=php
     */
    public function createSessionPaymentEmbedded($sType, $iClientId, $iSellerId, $sItems, $aSessionParams = [])
    {
        $aClient = $this->_oModule->getProfileInfo($iClientId);

        $oCart = $this->_oModule->getObjectCart();
        $aCartInfo = $oCart->getInfo($sType, $aClient['id'], $iSellerId, $sItems);
        if(empty($aCartInfo) || !is_array($aCartInfo))
            return false;

        $aSessionParams = array_merge([
            'ui_mode' => 'embedded_page',
            'return_url' => bx_append_url_params($this->_oModule->_oConfig->getUrl('URL_CART_CHECKOUT'), [
                'provider' => $this->_sName,
                'seller_id' => $iSellerId,
                'items' => $sItems,
                'session_id' => '{CHECKOUT_SESSION_ID}'
            ], false)
        ], $aSessionParams);

        if(strpos($aSessionParams['return_url'], 'session_id') === false)
            $aSessionParams['return_url'] .= '&session_id={CHECKOUT_SESSION_ID}';

        $mixedSession = $this->_createSession($sType, $aSessionParams, $aClient, $aCartInfo);
        if($mixedSession === false)
            return false;

        return $mixedSession['client_secret'];
    }

    /**
     * The same checkout on Stripe's own page, for the mobile apps, which open it in a browser.
     * @param $aSessionParams `success_url` and `cancel_url`, where Stripe sends the browser from its page.
     * @return array with `url` and `id` of the session, or false on error.
     */
    public function createSessionPaymentHosted($sType, $iClientId, $iSellerId, $sItems, $aSessionParams)
    {
        $aClient = $this->_oModule->getProfileInfo($iClientId);

        $aCartInfo = $this->_oModule->getObjectCart()->getInfo($sType, $aClient['id'], $iSellerId, $sItems);
        if(empty($aCartInfo) || !is_array($aCartInfo))
            return false;

        $mixedSession = $this->_createSession($sType, array_merge(['ui_mode' => 'hosted_page'], $aSessionParams), $aClient, $aCartInfo);
        if($mixedSession === false || empty($mixedSession['url']))
            return false;

        return ['url' => $mixedSession['url'], 'id' => $mixedSession['id']];
    }

    public function createTax($sName, $fPercentage, $bInclusive = false)
    {
        $oTax = null;
        $aTax = [
            'display_name' => $sName,
            'percentage' => $fPercentage,
            'inclusive' => $bInclusive,
        ];

        /**
         * @hooks
         * @hookdef hook-bx_payment-stripe_v3_create_tax 'bx_payment', 'stripe_v3_create_tax' - hook to override tax data redurned by payment provider
         * - $unit_name - equals `bx_payment`
         * - $action - equals `stripe_v3_create_tax`
         * - $object_id - pending transaction id
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `tax_object` - [object] by ref, an instance of tax, redurned by payment provider, can be overridden in hook processing
         *      - `tax_params` - [array] by ref, array with tax parameters, can be overridden in hook processing
         * @hook @ref hook-bx_payment-stripe_v3_create_tax
         */
        bx_alert($this->_oModule->_oConfig->getName(), $this->_sName . '_create_tax', 0, false, [
            'tax_object' => &$oTax, 
            'tax_params' => &$aTax,
            'tax_params_ref' => &$aTax,
        ]);

        try {
            if(empty($oTax))
                $oTax = $this->_getStripe()->taxRates->create($aTax);
        }
        catch (Exception $oException) {
            return $this->_processException('Create Tax Error: ', $oException);
        }

        $aResult = $oTax->jsonSerialize();
        if(empty($aResult) || !is_array($aResult))
            return false;

        return $aResult['id'];
    }

    public function retrieveTax($sId)
    {
        $oTax = null;
        
        /**
         * @hooks
         * @hookdef hook-bx_payment-stripe_v3_retrieve_tax 'bx_payment', 'stripe_v3_retrieve_tax' - hook to override tax data retrieved from payment provider
         * - $unit_name - equals `bx_payment`
         * - $action - equals `stripe_v3_retrieve_tax`
         * - $object_id - not used
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `tax_id` - [string] by ref, unique tax id, can be overridden in hook processing
         *      - `tax_object` - [object] by ref, an instance of tax, redurned by payment provider, can be overridden in hook processing
         * @hook @ref hook-bx_payment-stripe_v3_retrieve_tax
         */
        bx_alert($this->_oModule->_oConfig->getName(), $this->_sName . '_retrieve_tax', 0, false, [
            'tax_id' => &$sId,
            'tax_object' => &$oTax
        ]);

        try {
            if(empty($oTax))
                $oTax = $this->_getStripe()->taxRates->retrieve($sId);
        }
        catch (Exception $oException) {
            return $this->_processException('Retrieve Tax Error: ', $oException);
        }

        return $oTax;
    }

    public function getVerificationCodeSession($iVendorId, $iCustomerId, $fAmount, $sCurrency)
    {
        $sCode = $this->_getVerificationCodeSession($iVendorId, $iCustomerId, $fAmount, $sCurrency);

        /**
         * @hooks
         * @hookdef hook-bx_payment-stripe_v3_get_code_session 'bx_payment', 'stripe_v3_get_code_session' - hook to override session verification code
         * - $unit_name - equals `bx_payment`
         * - $action - equals `stripe_v3_get_code_session`
         * - $object_id - not used
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `provider` - [object] an instance of provider, @see BxBaseModPaymentProvider
         *      - `vendor_id` - [int] vendor (seller) profile id
         *      - `customer_id` - [int] customer (buyer) profile id
         *      - `amount` - [float] session amount
         *      - `currency` - [string] session currency code
         *      - `override_result` - [string] by ref, verification code, can be overridden in hook processing
         * @hook @ref hook-bx_payment-stripe_v3_get_code_session
         */        
        bx_alert($this->_oModule->_oConfig->getName(), $this->_sName . '_get_code_session', 0, false, [
            'provider' => $this,
            'vendor_id' => $iVendorId, 
            'customer_id' => $iCustomerId,
            'amount' => $fAmount,
            'currency' => $sCurrency,
            'override_result' => &$sCode
        ]);

        return $sCode;
    }

    public function checkVerificationCodeSession($iVendorId, $iCustomerId, $aResult)
    {
        $bCheckResult = $this->_checkVerificationCodeSession($iVendorId, $iCustomerId, $aResult);

        /**
         * @hooks
         * @hookdef hook-bx_payment-stripe_v3_verify_session 'bx_payment', 'stripe_v3_verify_session' - hook to override checking of session verification code
         * - $unit_name - equals `bx_payment`
         * - $action - equals `stripe_v3_verify_session`
         * - $object_id - not used
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `provider` - [object] an instance of provider, @see BxBaseModPaymentProvider
         *      - `vendor_id` - [int] vendor (seller) profile id
         *      - `customer_id` - [int] customer (buyer) profile id
         *      - `result` - [array] results array received from payment provider
         *      - `override_result` - [boolean] by ref, is verification passed or not, can be overridden in hook processing
         * @hook @ref hook-bx_payment-stripe_v3_verify_session
         */
        bx_alert($this->_oModule->_oConfig->getName(), $this->_sName . '_verify_session', 0, false, [
            'provider' => $this,
            'vendor_id' => $iVendorId, 
            'customer_id' => $iCustomerId,
            'result' => $aResult,
            'override_result' => &$bCheckResult
        ]);

        return $bCheckResult;
    }

    protected function _getStripe()
    {
        if(empty($this->_oStripe))
            $this->_oStripe = new \Stripe\StripeClient($this->_getSecretKey());

        return $this->_oStripe;
    }

    /*
     * Related Docs: https://stripe.com/docs/api/customers/retrieve
     */
    protected function _retrieveCustomer($sType, $sId)
    {
        $oCustomer = null;
        
        /**
         * @hooks
         * @hookdef hook-bx_payment-stripe_v3_retrieve_customer 'bx_payment', 'stripe_v3_retrieve_customer' - hook to override customer data retrieved from payment provider
         * It's equivalent to @ref hook-bx_payment-stripe_retrieve_customer
         * @hook @ref hook-bx_payment-stripe_v3_retrieve_customer
         */
        bx_alert($this->_oModule->_oConfig->getName(), $this->_sName . '_retrieve_customer', 0, false, [
            'type' => $sType,
            'customer_id' => &$sId,
            'customer_object' => &$oCustomer
        ]);

        try {
            if(empty($oCustomer))
                $oCustomer = $this->_getStripe()->customers->retrieve($sId);
        }
        catch (Exception $oException) {
            return $this->_processException('Retrieve Customer Error: ', $oException);
        }

        return $oCustomer;
    }

    protected function _getPendingPromotion($aPending)
    {
        $aData = !empty($aPending['data']) ? unserialize($aPending['data'], ['allowed_classes' => false]) : [];
        return $aData['stripe_promotion'] ?? null;
    }

    /**
     * A renewal can be discounted even after a trial or a plan change. Only the invoice
     * retrieved from Stripe can explain a difference between the list price and the payment.
     */
    protected function _isInvoicePaymentValid($aPending, $aPaid, $oInvoice)
    {
        $oDetails = $oInvoice->parent->subscription_details ?? $oInvoice->subscription_details ?? null;
        if (!$this->_getPendingPromotion($aPending) && empty($oDetails->metadata->una_promotion_codes))
            return parent::_isInvoicePaymentValid($aPending, $aPaid, $oInvoice);

        $iGross = (int)round(100 * $aPending['amount']);
        $iPaid = (int)round(100 * $aPaid['amount']);
        if ($aPaid['amount'] === false || $iPaid < 0 || ($oInvoice->status ?? '') !== 'paid'
            || ($oInvoice->amount_paid ?? null) !== $iPaid || ($oInvoice->total ?? null) !== $iPaid
            || ($oInvoice->subtotal ?? null) !== $iGross
            || strcasecmp($aPending['currency'], $aPaid['currency']) !== 0
            || strcasecmp($aPending['currency'], $oInvoice->currency ?? '') !== 0)
            return false;

        foreach ($oInvoice->total_discount_amounts ?? [] as $oDiscount) {
            if (!is_int($oDiscount->amount ?? null) || $oDiscount->amount < 0)
                return false;

            $iPaid += $oDiscount->amount;
        }
        return $iPaid === $iGross;
    }

    protected function _allowsPromotionCodes($aCartInfo)
    {
        if (count($aCartInfo['items']) !== 1)
            return false;

        $aItem = reset($aCartInfo['items']);
        return !empty($aItem['stripe_promotion_codes']) && empty($aItem['addons']) && (int)$aItem['quantity'] === 1;
    }

    /**
     * Read only the retrieved Checkout session. The return URL is editable and has no authority
     * over the price or the membership. Keep the list price for subsequent full-price renewals.
     */
    protected function _getPromotionPayment($aResult, $aPending, $aCartInfo)
    {
        $aSession = $aResult['checkout'] ?? [];
        $aMeta = $aSession['metadata'] ?? [];
        if (empty($aMeta['una_promotion_codes']))
            return null;

        $aItem = reset($aCartInfo['items']);
        $bSingle = $aPending['type'] === BX_PAYMENT_TYPE_SINGLE;
        // The opt-in is captured at session creation. Honor paid sessions even if Studio
        // subsequently switches off new codes, but never let the return change the cart.
        if (count($aCartInfo['items']) !== 1 || !empty($aItem['addons']) || (int)$aItem['quantity'] !== 1
            || empty($aResult['customer_id']) || empty($aResult['order_id'])
            || ($aSession['status'] ?? '') !== 'complete' || $aResult['mode'] !== ($bSingle ? 'payment' : 'subscription')
            || ($aMeta['type'] ?? '') !== $aPending['type']
            || (string)($aMeta['vendor'] ?? '') !== (string)$aPending['seller_id']
            || (string)($aMeta['client'] ?? '') !== (string)$aPending['client_id']
            || ($aMeta['items'] ?? '') !== $this->_oModule->_oConfig->descriptorA2S([$aItem['module_id'], $aItem['id']])
            || strcasecmp($aSession['currency'] ?? '', $aPending['currency']) !== 0)
            return false;

        $iGross = (int)round(100 * $aPending['amount']);
        $iNet = $aSession['amount_total'] ?? null;
        $iDiscount = $aSession['total_details']['amount_discount'] ?? null;
        $bTrial = !$bSingle && !empty($aItem['trial_recurring']) && $iNet === 0 && ($aSession['amount_subtotal'] ?? null) === 0;
        if (!$bTrial && (!is_int($iNet) || !is_int($iDiscount) || $iNet < 0 || $iDiscount < 0
            || ($aSession['amount_subtotal'] ?? null) !== $iGross || $iNet + $iDiscount !== $iGross))
            return false;

        $bNoPayment = $aResult['status'] === 'no_payment_required';
        if ($bNoPayment && $iNet !== 0)
            return false;

        return [
            'order' => $aResult['order_id'], 'customer' => $aResult['customer_id'], 'mode' => $aResult['mode'],
            'amount' => $iNet / 100, 'paid' => !$bTrial && ($aResult['status'] === 'paid' || $bNoPayment),
        ];
    }

    /*
     * Related Docs: https://stripe.com/docs/api/checkout/sessions/create
     */
    protected function _createSession($sType, $aParams, &$aClient, &$aCartInfo)
    {
        $sMode = '';
        $aLineItems = $aMetaItems = [];
        $bVerify = true;

        switch($sType) {
            case 'authorize':
                $sMode = 'setup';
                $bVerify = false;

                foreach($aCartInfo['items'] as $aItem) {
                    $aMetaItems[] = $this->_oModule->_oConfig->descriptorA2S([$aItem['module_id'], $aItem['id']]);
                    if(!empty($aItem['addons']) && is_array($aItem['addons']))
                        foreach($aItem['addons'] as $aAddon)
                            $aMetaItems[] = $this->_oModule->_oConfig->descriptorA2S([$aAddon['module_id'], $aAddon['id']]);
                }

                $aParams['customer_creation'] = 'always';
                break;

            case BX_PAYMENT_TYPE_SINGLE:
                $sMode = 'payment';

                foreach($aCartInfo['items'] as $aItem) {
                    list($_aLineItems, $_aMetaItems) = $this->_getLineItems($sType, $aItem, [
                        'vendor_currency_code' => $aCartInfo['vendor_currency_code']
                    ]);

                    $aLineItems = array_merge($aLineItems, $_aLineItems);
                    $aMetaItems = array_merge($aMetaItems, $_aMetaItems);
                }

                $aParams['customer_creation'] = 'always';
                break;

            case BX_PAYMENT_TYPE_RECURRING:
                $sMode = 'subscription';
                $iTrial = 0;

                foreach($aCartInfo['items'] as $aItem) {
                    list($_aLineItems, $_aMetaItems) = $this->_getLineItems($sType, $aItem, [
                        'vendor_currency_code' => $aCartInfo['vendor_currency_code']
                    ]);

                    $aLineItems = array_merge($aLineItems, $_aLineItems);
                    $aMetaItems = array_merge($aMetaItems, $_aMetaItems);

                    if((int)$aItem['trial_recurring'] > 0)
                        $iTrial = (int)$aItem['trial_recurring'];
                }

                if($iTrial > 0) {
                    $bVerify = false;

                    $aParams['subscription_data'] = [
                        'trial_period_days' => $iTrial
                    ];
                }

                break;
        }

        $oSession = null;
        $aSession = array_merge([
            'mode' => $sMode,
            'customer_email' => !empty($aClient['email']) ? $aClient['email'] : ''
        ], $aParams);

        $bLineItems = !empty($aLineItems);
        $aSession['line_items'] = $aLineItems;

        $bPromotions = $sMode !== 'setup' && $this->_allowsPromotionCodes($aCartInfo)
            && empty($aSession['discounts']);
        if ($bPromotions)
            $aSession['allow_promotion_codes'] = true;

        $bMetaData = !empty($aMetaItems);
        if($bMetaData) {
            $aSession['metadata'] = [
                'vendor' => $aCartInfo['vendor_id'],
                'client' => $aClient['id'],
                'type' => $sType, 
                'items' => $this->_oModule->_oConfig->descriptorsA2S($aMetaItems)
            ];

            if($bVerify) {
                $fAmount = 100 * round((float)$aCartInfo['items_price'], $this->_iAmountPrecision);
                $aSession['metadata']['verification'] = $this->getVerificationCodeSession($aCartInfo['vendor_id'], $aClient['id'], $fAmount, $aCartInfo['vendor_currency_code']);
            }

            if ($bPromotions) {
                $aSession['metadata']['una_promotion_codes'] = '1';
                if ($sMode === 'subscription')
                    $aSession['subscription_data']['metadata']['una_promotion_codes'] = '1';
            }
        }

        /**
         * @hooks
         * @hookdef hook-bx_payment-stripe_v3_create_session 'bx_payment', 'stripe_v3_create_session' - hook to override session data redurned by payment provider
         * - $unit_name - equals `bx_payment`
         * - $action - equals `stripe_v3_create_session`
         * - $object_id - pending transaction id
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `session_object` - [object] by ref, an instance of session, redurned by payment provider, can be overridden in hook processing
         *      - `session_params` - [array] by ref, array with session parameters, can be overridden in hook processing
         * @hook @ref hook-bx_payment-stripe_v3_create_session
         */
        bx_alert($this->_oModule->_oConfig->getName(), $this->_sName . '_create_session', 0, false, [
            'session_object' => &$oSession, 
            'session_params' => &$aSession
        ]);

        try {
            if(empty($oSession))
                $oSession = $this->_getStripe()->checkout->sessions->create($aSession);
        }
        catch (Exception $oException) {
            return $this->_processException('Create Session Error: ', $oException);
        }

        $aResult = $oSession->jsonSerialize();
        if(empty($aResult) || !is_array($aResult))
            return false;

        if($bVerify && !$this->checkVerificationCodeSession($aCartInfo['vendor_id'], $aClient['id'], $aResult))
            return false;

        return $aResult;
    }

    protected function _getSession($sType, $sId)
    {
        $oSession = $this->_retrieveSession($sId);
        if($oSession === false)
            return false;

        $aSession = $oSession->jsonSerialize();
        if(empty($aSession) || !is_array($aSession))
            return array();

        $sMode = 'payment';
        if(!empty($aSession['mode']))
            $sMode = $aSession['mode'];
        
        $aResult = array(
            'id' => $aSession['id'],
            'mode' => $sMode,
            'order_id' => '',
            'customer_id' => $aSession['customer'],
            'status' => $aSession['payment_status'],
            'checkout' => $aSession
        );

        switch($sType) {
            case BX_PAYMENT_TYPE_SINGLE:
                $aResult['order_id'] = $aSession[($sMode == 'setup' ? 'setup' : 'payment') . '_intent'] ?? '';
                // A fully discounted payment has no PaymentIntent. Keep the reference within the order column.
                if (!$aResult['order_id'] && $sMode === 'payment' && !empty($aSession['metadata']['una_promotion_codes'])
                    && $aSession['amount_total'] === 0 && !empty($aSession['id']))
                    $aResult['order_id'] = 'cs_' . get_mb_substr(hash('sha256', $aSession['id']), 0, 29);
                break;

            case BX_PAYMENT_TYPE_RECURRING:
                $aResult['order_id'] = $aSession['subscription'];
                break;
        }

        return $aResult;
    }

    /*
     * Related Docs: https://stripe.com/docs/api/checkout/sessions/retrieve
     */
    protected function _retrieveSession($sId)
    {
        $oSession = null;
        
        /**
         * @hooks
         * @hookdef hook-bx_payment-stripe_v3_retrieve_session 'bx_payment', 'stripe_v3_retrieve_session' - hook to override session data retrieved from payment provider
         * - $unit_name - equals `bx_payment`
         * - $action - equals `stripe_v3_retrieve_session`
         * - $object_id - not used
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `session_id` - [string] by ref, unique session id, can be overridden in hook processing
         *      - `session_object` - [object] by ref, an instance of session, redurned by payment provider, can be overridden in hook processing
         * @hook @ref hook-bx_payment-stripe_v3_retrieve_session
         */
        bx_alert($this->_oModule->_oConfig->getName(), $this->_sName . '_retrieve_session', 0, false, [
            'session_id' => &$sId,
            'session_object' => &$oSession
        ]);

        try {
            if(empty($oSession))
                $oSession = $this->_getStripe()->checkout->sessions->retrieve($sId);
        }
        catch (Exception $oException) {
            return $this->_processException('Retrieve Session Error: ', $oException);
        }

        return $oSession;
    }
    
    
    /*
     * Related Docs: https://stripe.com/docs/api/setup_intents/retrieve
     */
    protected function _retrieveSetupIntent($sId)
    {
        $oSetupIntent = null;

        /**
         * @hooks
         * @hookdef hook-bx_payment-stripe_v3_retrieve_setup_intent 'bx_payment', 'stripe_v3_retrieve_setup_intent' - hook to override SetupIntent data retrieved from payment provider
         * - $unit_name - equals `bx_payment`
         * - $action - equals `stripe_v3_retrieve_setup_intent`
         * - $object_id - not used
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `setup_intent_id` - [string] by ref, unique SetupIntent id, can be overridden in hook processing
         *      - `setup_intent_object` - [object] by ref, an instance of SetupIntent, redurned by payment provider, can be overridden in hook processing
         * @hook @ref hook-bx_payment-stripe_v3_retrieve_setup_intent
         */
        bx_alert($this->_oModule->_oConfig->getName(), $this->_sName . '_retrieve_setup_intent', 0, false, [
            'setup_intent_id' => &$sId,
            'setup_intent_object' => &$oSetupIntent
        ]);

        try {
            if(empty($oSetupIntent))
                $oSetupIntent = $this->_getStripe()->setupIntents->retrieve($sId);
        }
        catch (Exception $oException) {
            return $this->_processException('Retrieve Setup Intent Error: ', $oException);
        }

        return $oSetupIntent;
    }

    /*
     * Related Docs: https://stripe.com/docs/api/payment_intents/create
     */
    protected function _createPaymentIntent($sSetupIntentId, $fAmount, $sCurrency, $bConfirm = true)
    {
        $oPaymentIntent = null;

        /**
         * @hooks
         * @hookdef hook-bx_payment-stripe_v3_create_payment_intent 'bx_payment', 'stripe_v3_create_payment_intent' - hook to override PaymentIntent data redurned by payment provider
         * - $unit_name - equals `bx_payment`
         * - $action - equals `stripe_v3_create_payment_intent`
         * - $object_id - not used
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `setup_intent_id` - [string] by ref, unique SetupIntent id, can be overridden in hook processing
         *      - `payment_intent_object` - [object] by ref, an instance of PaymentIntent, redurned by payment provider, can be overridden in hook processing
         * @hook @ref hook-bx_payment-stripe_v3_create_payment_intent
         */
        bx_alert($this->_oModule->_oConfig->getName(), $this->_sName . '_create_payment_intent', 0, false, [
            'setup_intent_id' => &$sSetupIntentId,
            'payment_intent_object' => &$oPaymentIntent
        ]);

        try {
            if(empty($oPaymentIntent)) {
                $oSetupIntent = $this->_retrieveSetupIntent($sSetupIntentId);
                if($oSetupIntent === false)
                    return false;

                $aSetupIntent = $oSetupIntent->jsonSerialize();
                if(empty($aSetupIntent) || !is_array($aSetupIntent))
                    return false;

                $oPaymentIntent = $this->_getStripe()->paymentIntents->create([
                    'amount' => 100 * round($fAmount, $this->_iAmountPrecision),
                    'currency' => strtolower($sCurrency),
                    'customer' => $aSetupIntent['customer'],
                    'payment_method' => $aSetupIntent['payment_method'],
                    'confirm' => $bConfirm
                ]);
            }
        }
        catch (Exception $oException) {
            return $this->_processException('Retrieve Payment Intent Error: ', $oException);
        }

        return $oPaymentIntent;
    }

    /*
     * Related Docs: https://stripe.com/docs/api/payment_intents/retrieve
     */
    protected function _retrievePaymentIntent($sId)
    {
        $oPaymentIntent = null;

        /**
         * @hooks
         * @hookdef hook-bx_payment-stripe_v3_retrieve_payment_intent 'bx_payment', 'stripe_v3_retrieve_payment_intent' - hook to override PaymentIntent data retrieved from payment provider
         * - $unit_name - equals `bx_payment`
         * - $action - equals `stripe_v3_retrieve_payment_intent`
         * - $object_id - not used
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `payment_intent_id` - [string] by ref, unique PaymentIntent id, can be overridden in hook processing
         *      - `payment_intent_object` - [object] by ref, an instance of PaymentIntent, redurned by payment provider, can be overridden in hook processing
         * @hook @ref hook-bx_payment-stripe_v3_retrieve_payment_intent
         */
        bx_alert($this->_oModule->_oConfig->getName(), $this->_sName . '_retrieve_payment_intent', 0, false, [
            'payment_intent_id' => &$sId,
            'payment_intent_object' => &$oPaymentIntent
        ]);

        try {
            if(empty($oPaymentIntent))
                $oPaymentIntent = $this->_getStripe()->paymentIntents->retrieve($sId);
        }
        catch (Exception $oException) {
            return $this->_processException('Retrieve Payment Intent Error: ', $oException);
        }

        return $oPaymentIntent;
    }
    
    /*
     * Related Docs: https://stripe.com/docs/api/subscriptions/retrieve
     */
    protected function _retrieveSubscription($sCustomerId, $sSubscriptionId)
    {
        $oSubscription = null;
        
        /**
         * @hooks
         * @hookdef hook-bx_payment-stripe_v3_retrieve_subscription 'bx_payment', 'stripe_v3_retrieve_subscription' - hook to override subscription data retrieved from payment provider
         * - $unit_name - equals `bx_payment`
         * - $action - equals `stripe_v3_retrieve_subscription`
         * - $object_id - not used
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `subscription_id` - [string] by ref, unique subscription id, can be overridden in hook processing
         *      - `subscription_object` - [object] by ref, an instance of subscription, redurned by payment provider, can be overridden in hook processing
         * @hook @ref hook-bx_payment-stripe_v3_retrieve_subscription
         */
        bx_alert($this->_oModule->_oConfig->getName(), $this->_sName . '_retrieve_subscription', 0, false, [
            'subscription_id' => &$sSubscriptionId,
            'subscription_object' => &$oSubscription
        ]);

        try {
            if(empty($oSubscription))
                $oSubscription = $this->_getStripe()->subscriptions->retrieve($sSubscriptionId);
        }
        catch (Exception $oException) {
            return $this->_processException('Retrieve Subscription Error: ', $oException);
        }

        return $oSubscription;
    }

    /*
     * Related Docs: https://stripe.com/docs/api/tokens/create_card
     */
    protected function _createToken($aCard)
    {
        try {
            $oToken = $this->_getStripe()->tokens->create(['card' => $aCard]);
        }
        catch (\Stripe\Exception\ApiErrorException $oException) {
            return $this->_processException('Create Token Error: ', $oException);
        }

        return $oToken->jsonSerialize();
    }

    /*
     * Related Docs: https://stripe.com/docs/api/cards/create
     */
    protected function _createCard($sType, $sCustomerId, $sToken)
    {
        try {
            $oCard = $this->_getStripe()->customers->createSource($sCustomerId, [
                'source' => $sToken
            ]);
        }
        catch (\Stripe\Exception\ApiErrorException $oException) {
            return $this->_processException('Create Card Error: ', $oException);
        }

        return $oCard->jsonSerialize();
    }

    protected function _retrieveCard($sCustomerId, $sCardId = '')
    {
        try {
            $oCustomer = $this->_getStripe()->customers->retrieve($sCustomerId);

            if(empty($sCardId))
                $sCardId = $oCustomer->default_source;
            if(empty($sCardId))
                return false;

            $oCard = $this->_getStripe()->customers->retrieveSource($sCustomerId, $sCardId);
        }
        catch (Exception $oException) {
            return $this->_processException('Retrieve Card Error: ', $oException);
        }

        return $oCard;
    }

    /*
     * Related Docs: https://stripe.com/docs/api/payment_methods/retrieve
     */
    protected function _retrievePaymentMethod($sPaymentMethodId)
    {
        try {
            $oPaymentMethod = $this->_getStripe()->paymentMethods->retrieve($sPaymentMethodId);
        }
        catch (Exception $oException) {
            return $this->_processException('Retrieve Payment Method Error: ', $oException);
        }

        return $oPaymentMethod;
    }

    protected function _getButton($sType, $iClientId, $iVendorId, $aParams = array())
    {
        list($sJsCode, $sJsMethod) = $this->_getButtonJs($sType, $iClientId, $iVendorId, $aParams);

    	if($sType == BX_PAYMENT_TYPE_SINGLE)
            return $sJsCode;

        return parent::_getButton($sType, $iClientId, $iVendorId);
    }

    protected function _getButtonJs($sType, $iClientId, $iVendorId, $aParams = array())
    {
        $sClientEmail = '';
    	if(!empty($iClientId) && ($oClient = BxDolProfile::getInstance($iClientId)) !== false)
            $sClientEmail = $oClient->getAccountObject()->getEmail();

        $sPublicKey = '';
        $sConnectedAccountId = '';
        
        /**
         * @hooks
         * @hookdef hook-bx_payment-stripe_v3_get_button 'bx_payment', 'stripe_v3_get_button' - hook to override checkout/subscibe button
         * - $unit_name - equals `bx_payment`
         * - $action - equals `stripe_v3_get_button`
         * - $object_id - not used
         * - $sender_id - client (buyer) profile id
         * - $extra_params - array of additional params with the following array keys:
         *      - `type` - [string] by ref, payment type ('single' or 'recurring'), can be overridden in hook processing
         *      - `public_key` - [string] by ref, public key from Stripe account, can be overridden in hook processing
         * @hook @ref hook-bx_payment-stripe_v3_get_button
         */
    	bx_alert($this->_oModule->_oConfig->getName(), $this->_sName . '_get_button', 0, $iClientId, [
            'client_id' => $iClientId,
            'vendor_id' => $iVendorId,

            'type' => &$sType, 
            'public_key' => &$sPublicKey,
            'connected_account_id' => &$sConnectedAccountId,

            'type_ref' => &$sType, 
            'public_key_ref' => &$sPublicKey,
            'connected_account_id_ref' => &$sConnectedAccountId,
        ]);

        $sJsMethod = '';
        $sJsObject = $this->getJsObject($aParams);
        switch($sType) {
            case BX_PAYMENT_TYPE_SINGLE:
                $sJsMethod = 'void(0)';
                break;

            case BX_PAYMENT_TYPE_RECURRING:
                $sJsMethod = $sJsObject . '.subscribe(this)';
                break;
        }

        return [$this->_oModule->_oTemplate->getJsCode($this->_sName, array_merge([
            'js_object' => $sJsObject,
            'sProvider' => $this->_sName,
            'sPublicKey' => !empty($sPublicKey) ? $sPublicKey : $this->_getPublicKey(),
            'sConnectedAccountId' => $sConnectedAccountId,
            'sVendorName' => '',
            'sVendorCurrency' => '',
            'sVendorIcon' => '',
            'sClientEmail' => $sClientEmail,
        ], $aParams)), $sJsMethod];
    }

    protected function _getVerificationCodeSession($iVendorId, $iCustomerId, $fAmount, $sCurrency)
    {
        return md5(implode('#-#', array(
            (int)$iVendorId,
            (int)$iCustomerId,
            (float)$fAmount,
            strtoupper($sCurrency)
        )));
    }

    protected function _checkVerificationCodeSession($iVendorId, $iCustomerId, $aResult)
    {
        return !empty($aResult['metadata']['verification']) && $aResult['metadata']['verification'] == $this->getVerificationCodeSession($iVendorId, $iCustomerId, $aResult['amount_total'], $aResult['currency']);
    }

    protected function _getLineItems($sType, $aItem, $aParams = [])
    {
        $aLineItems = $aMetaItems = [];

        foreach($this->_getPriceSpecs($sType, $aItem, $aParams) as $aSpec) {
            $aPriceData = [
                'currency' => $aSpec['currency'],
                'product_data' => $aSpec['product_data'],
                'unit_amount' => 100 * $aSpec['price'],
            ];

            if(!empty($aSpec['recurring']))
                $aPriceData['recurring'] = $aSpec['recurring'];

            $aLineItems[] = [
                'price_data' => $aPriceData,
                'quantity' => $aSpec['quantity'],
            ];

            $aMetaItems[] = $aSpec['descriptor'];
        }

        return [$aLineItems, $aMetaItems];
    }

    /**
     * What an item and its addons are sold for: the product, the price, the quantity and the period
     * of each of them.
     */
    protected function _getPriceSpecs($sType, $aItem, $aParams = [])
    {
        $aSpecs = [];

        $bRecurring = $sType == BX_PAYMENT_TYPE_RECURRING;
        $sCurrency = ($sKey = 'vendor_currency_code') && !empty($aParams[$sKey]) ? $aParams[$sKey] : $this->_oModule->_oConfig->getDefaultCurrencyCode();

        $aItems = [$aItem];
        if(!empty($aItem['addons']) && is_array($aItem['addons']))
            $aItems = array_merge($aItems, array_values($aItem['addons']));

        foreach($aItems as $aItemInfo) {
            $aProductData = [
                'name' => $aItemInfo['title']
            ];
            if(!empty($aItemInfo['description']))
                $aProductData['description'] = strmaxtextlen(strip_tags($aItemInfo['description']), 60, '...');

            $aSpec = [
                'currency' => $sCurrency,
                'product_data' => $aProductData,
                'price' => $this->_oModule->_oConfig->getPrice($sType, $aItemInfo, $this->_iAmountPrecision),
                'quantity' => $aItemInfo['quantity'],
                'descriptor' => $this->_oModule->_oConfig->descriptorA2S([$aItemInfo['module_id'], $aItemInfo['id']]),
            ];

            if($bRecurring && ($mixedPeriod = $this->_oModule->_oConfig->getPeriod($sType, $aItemInfo)) !== false) {
                list($iPeriod, $sPeriodUnit) = $mixedPeriod;
                $aSpec['recurring'] = [
                    'interval' => $sPeriodUnit,
                    'interval_count' => $iPeriod
                ];
            }

            $aSpecs[] = $aSpec;
        }

        return $aSpecs;
    }

    /**
     * The subscription as an array, 'gone' when the payment provider has no such subscription any
     * more, or false on error.
     */
    protected function _getSubscriptionForChange($sCustomerId, $sSubscriptionId)
    {
        $oSubscription = null;

        /**
         * @hooks
         * @hookdef hook-bx_payment-stripe_v3_retrieve_subscription 'bx_payment', 'stripe_v3_retrieve_subscription' - hook to override subscription data retrieved from payment provider
         * It's equivalent to @ref hook-bx_payment-stripe_retrieve_subscription
         * @hook @ref hook-bx_payment-stripe_v3_retrieve_subscription
         */
        bx_alert($this->_oModule->_oConfig->getName(), $this->_sName . '_retrieve_subscription', 0, false, [
            'subscription_id' => &$sSubscriptionId,
            'subscription_object' => &$oSubscription
        ]);

        try {
            if(empty($oSubscription))
                $oSubscription = $this->_getStripe()->subscriptions->retrieve($sSubscriptionId);
        }
        catch (Exception $oException) {
            if($this->_isResourceMissing($oException))
                return 'gone';

            return $this->_processException('Retrieve Subscription Error: ', $oException);
        }

        $aSubscription = $oSubscription->jsonSerialize();
        if(empty($aSubscription) || !is_array($aSubscription))
            return false;

        if(in_array($aSubscription['status'] ?? '', ['canceled', 'incomplete_expired']))
            return 'gone';

        return $aSubscription;
    }

    protected function _isResourceMissing($oException)
    {
        if(!method_exists($oException, 'getHttpStatus') || (int)$oException->getHttpStatus() != 404)
            return false;

        $aError = $oException->getJsonBody();

        return isset($aError['error']['code']) && $aError['error']['code'] == 'resource_missing';
    }

    protected function _getItems($aSubscription)
    {
        if(empty($aSubscription['items']['data']) || !is_array($aSubscription['items']['data']))
            return [];

        return array_values($aSubscription['items']['data']);
    }

    protected function _isIntervalChanged($aItemsOld, $aSpecs)
    {
        foreach($aSpecs as $iIndex => $aSpec) {
            if(empty($aSpec['recurring']))
                return true;

            $aRecurringOld = $aItemsOld[$iIndex]['price']['recurring'] ?? ($aItemsOld[0]['price']['recurring'] ?? null);
            if(empty($aRecurringOld))
                return true;

            if($aRecurringOld['interval'] != $aSpec['recurring']['interval'] || (int)$aRecurringOld['interval_count'] != (int)$aSpec['recurring']['interval_count'])
                return true;
        }

        return false;
    }

    /**
     * A price for each of the specs, in the currency of the subscription.
     */
    protected function _createPrices($aSpecs, $sCurrency)
    {
        $aPrices = [];

        foreach($aSpecs as $aSpec) {
            if(empty($aSpec['recurring']) || (int)$aSpec['recurring']['interval_count'] < 1)
                return false;

            $fPrice = (float)$aSpec['price'];
            if(strcasecmp($aSpec['currency'], $sCurrency) !== 0) {
                $fPrice = $this->_oModule->serviceConvert($fPrice, $aSpec['currency'], $sCurrency);
                if($fPrice === false)
                    return false;
            }

            try {
                $oPrice = $this->_getStripe()->prices->create([
                    'currency' => strtolower($sCurrency),
                    'product_data' => $aSpec['product_data'],
                    'unit_amount' => (int)round(100 * $fPrice),
                    'recurring' => $aSpec['recurring'],
                ]);
            }
            catch (Exception $oException) {
                return $this->_processException('Create Price Error: ', $oException);
            }

            $aPrices[] = [
                'id' => $oPrice->id,
                'price' => $fPrice,
                'quantity' => (int)$aSpec['quantity'],
                'recurring' => $aSpec['recurring'],
            ];
        }

        return $aPrices;
    }

    /**
     * The items of a subscription update: the existing items get the new prices, the ones which
     * aren't sold any more are deleted.
     */
    protected function _getItemsForUpdate($aItemsOld, $aPrices)
    {
        $aItems = [];

        foreach($aPrices as $iIndex => $aPrice) {
            $aItem = [
                'price' => $aPrice['id'],
                'quantity' => $aPrice['quantity'],
            ];

            if(isset($aItemsOld[$iIndex]))
                $aItem = array_merge(['id' => $aItemsOld[$iIndex]['id']], $this->_getItemSettings($aItemsOld[$iIndex]), $aItem);

            $aItems[] = $aItem;
        }

        foreach(array_slice($aItemsOld, count($aPrices)) as $aItemOld)
            $aItems[] = ['id' => $aItemOld['id'], 'deleted' => true];

        return $aItems;
    }

    /**
     * The settings of an item which are kept when its price is changed: what an update doesn't
     * receive is unset.
     */
    protected function _getItemSettings($aItemOld)
    {
        $aSettings = [];

        if(empty($aItemOld) || !is_array($aItemOld))
            return $aSettings;

        if(!empty($aItemOld['tax_rates']))
            $aSettings['tax_rates'] = $this->_getIds($aItemOld['tax_rates']);

        if(!empty($aItemOld['metadata']) && is_array($aItemOld['metadata']))
            $aSettings['metadata'] = $aItemOld['metadata'];

        if(($aDiscounts = $this->_getDiscounts($aItemOld)))
            $aSettings['discounts'] = $aDiscounts;

        if(!empty($aItemOld['billing_thresholds']) && is_array($aItemOld['billing_thresholds']))
            $aSettings['billing_thresholds'] = $aItemOld['billing_thresholds'];

        return $aSettings;
    }

    /**
     * The change applies at once and the member is charged now for the difference over the rest
     * of the period. Stripe doesn't update the subscription when the payment fails.
     */
    protected function _changeWithInvoice($sSubscriptionId, $aSubscription, $aItems)
    {
        try {
            $oSubscription = $this->_getStripe()->subscriptions->update($sSubscriptionId, [
                'items' => $aItems,
                'proration_behavior' => 'always_invoice',
                'payment_behavior' => 'error_if_incomplete',
                'cancel_at_period_end' => false,
            ]);
        }
        catch (Exception $oException) {
            if(method_exists($oException, 'getHttpStatus') && (int)$oException->getHttpStatus() == 402)
                return ['error' => 'payment'];

            return $this->_processException('Change Subscription Error: ', $oException);
        }

        $aSubscriptionNew = $oSubscription->jsonSerialize();
        if(empty($aSubscriptionNew) || !is_array($aSubscriptionNew))
            return false;

        /*
         * The change counts when the invoice for the difference is paid, so it's checked in case
         * Stripe left it unpaid. An invoice which cannot be read doesn't undo the change: the
         * payment provider has made the change, and the invoice may have been paid for.
         */
        $mixedInvoice = $aSubscriptionNew['latest_invoice'] ?? '';
        $sInvoiceId = is_array($mixedInvoice) ? (string)($mixedInvoice['id'] ?? '') : (string)$mixedInvoice;
        if(!empty($sInvoiceId) && $this->_isInvoicePaid($sInvoiceId) === false) {
            $this->_revertChange($sSubscriptionId, $aSubscription, $sInvoiceId);
            return ['error' => 'payment'];
        }

        return $this->_getResult($aSubscriptionNew);
    }

    /**
     * Whether the invoice is paid: true or false, null when it cannot be told.
     */
    protected function _isInvoicePaid($sInvoiceId)
    {
        try {
            $oInvoice = $this->_getStripe()->invoices->retrieve($sInvoiceId);
        }
        catch (Exception $oException) {
            $this->_processException('Retrieve Invoice Error: ', $oException);
            return null;
        }

        return $oInvoice->status == 'paid';
    }

    protected function _revertChange($sSubscriptionId, $aSubscription, $sInvoiceId = '')
    {
        $aItems = [];
        foreach($this->_getItems($aSubscription) as $aItemOld) {
            if(empty($aItemOld['price']['id']))
                continue;

            $aItems[] = array_merge(['id' => $aItemOld['id']], $this->_getItemSettings($aItemOld), [
                'price' => $aItemOld['price']['id'],
                'quantity' => $aItemOld['quantity'],
            ]);
        }

        try {
            $this->_getStripe()->subscriptions->update($sSubscriptionId, [
                'items' => $aItems,
                'proration_behavior' => 'none',
                'cancel_at_period_end' => !empty($aSubscription['cancel_at_period_end']),
            ]);
        }
        catch (Exception $oException) {
            $this->_processException('Revert Subscription Change Error: ', $oException);
        }

        $this->_voidInvoice($sInvoiceId);
    }

    /**
     * Void an invoice which isn't paid yet. An invoice which was paid for cannot be voided, and
     * an invoice which cannot be read isn't known to be open.
     */
    protected function _voidInvoice($sInvoiceId)
    {
        if(empty($sInvoiceId))
            return false;

        try {
            $oInvoice = $this->_getStripe()->invoices->retrieve($sInvoiceId);
            if($oInvoice->status != 'open')
                return false;

            $this->_getStripe()->invoices->voidInvoice($sInvoiceId);
        }
        catch (Exception $oException) {
            $this->_processException('Void Invoice Error: ', $oException);

            return false;
        }

        return true;
    }

    /**
     * The member keeps what was paid for: the new price is charged at the next renewal, nothing
     * is charged or credited now.
     */
    protected function _changeWithoutProration($sSubscriptionId, $aItems)
    {
        try {
            $oSubscription = $this->_getStripe()->subscriptions->update($sSubscriptionId, [
                'items' => $aItems,
                'proration_behavior' => 'none',
                'cancel_at_period_end' => false,
            ]);
        }
        catch (Exception $oException) {
            return $this->_processException('Change Subscription Error: ', $oException);
        }

        $aSubscriptionNew = $oSubscription->jsonSerialize();
        if(empty($aSubscriptionNew) || !is_array($aSubscriptionNew))
            return false;

        return $this->_getResult($aSubscriptionNew);
    }

    /**
     * The member keeps what was paid for, and the new price is charged at the next renewal even
     * when its period is another one: Stripe would reset the billing date and charge at once if
     * the price of the subscription was replaced, so the change is scheduled instead.
     */
    protected function _changeWithSchedule($sSubscriptionId, $aSubscription, $aPrices)
    {
        if(!empty($aSubscription['cancel_at_period_end'])) {
            try {
                $this->_getStripe()->subscriptions->update($sSubscriptionId, ['cancel_at_period_end' => false]);
            }
            catch (Exception $oException) {
                return $this->_processException('Resume Subscription Error: ', $oException);
            }
        }

        try {
            $oSchedule = $this->_getStripe()->subscriptionSchedules->create(['from_subscription' => $sSubscriptionId]);
        }
        catch (Exception $oException) {
            return $this->_processException('Create Subscription Schedule Error: ', $oException);
        }

        $aSchedule = $oSchedule->jsonSerialize();
        if(empty($aSchedule['id']) || empty($aSchedule['phases'][0]) || !is_array($aSchedule['phases'][0]))
            return false;

        $sScheduleId = $aSchedule['id'];
        $aPhaseOld = $aSchedule['phases'][0];

        $aPhaseCurrent = $this->_getSchedulePhase($aPhaseOld);
        $aPhaseNext = $this->_getSchedulePhaseNext($aPhaseOld, $aPrices);
        if($aPhaseCurrent === false || $aPhaseNext === false) {
            $this->_releaseScheduleById($sScheduleId);
            return false;
        }

        $aParams = [
            'end_behavior' => 'release',
            'proration_behavior' => 'none',
            'phases' => [$aPhaseCurrent, $aPhaseNext],
        ];

        if(($aDefaultSettings = $this->_getScheduleDefaultSettings($aSchedule['default_settings'] ?? [])))
            $aParams['default_settings'] = $aDefaultSettings;

        try {
            $oSchedule = $this->_getStripe()->subscriptionSchedules->update($sScheduleId, $aParams);
        }
        catch (Exception $oException) {
            $this->_releaseScheduleById($sScheduleId);
            return $this->_processException('Update Subscription Schedule Error: ', $oException);
        }

        $aSchedule = $oSchedule->jsonSerialize();
        if(empty($aSchedule['phases']) || !is_array($aSchedule['phases']) || count($aSchedule['phases']) != 2 || empty($aSchedule['phases'][1]['start_date'])) {
            $this->_releaseScheduleById($sScheduleId);
            return false;
        }

        return [
            'date_next' => (int)$aSchedule['phases'][1]['start_date'],
            'status' => $this->getSubscriptionStatus($aSubscription['status'] ?? ''),
        ];
    }

    /**
     * The phase a subscription is in now, as the schedule takes it: everything it has is passed
     * back, because what an update doesn't receive is unset.
     */
    protected function _getSchedulePhase($aPhase)
    {
        if(empty($aPhase['items']) || !is_array($aPhase['items']) || empty($aPhase['start_date']) || empty($aPhase['end_date']))
            return false;

        $aItems = [];
        foreach($aPhase['items'] as $aItem) {
            if(empty($aItem['price']))
                return false;

            $aItems[] = array_merge($this->_getItemSettings($aItem), [
                'price' => is_array($aItem['price']) ? $aItem['price']['id'] : $aItem['price'],
                'quantity' => (int)($aItem['quantity'] ?? 1),
            ]);
        }

        return array_merge($this->_getSchedulePhaseSettings($aPhase), [
            'items' => $aItems,
            'start_date' => (int)$aPhase['start_date'],
            'end_date' => (int)$aPhase['end_date'],
            'proration_behavior' => 'none',
        ]);
    }

    /**
     * The phase the subscription enters at the next renewal: what it is for from then on, for
     * one period of the new price.
     */
    protected function _getSchedulePhaseNext($aPhase, $aPrices)
    {
        $aItemsOld = !empty($aPhase['items']) && is_array($aPhase['items']) ? array_values($aPhase['items']) : [];

        $aItems = [];
        foreach($aPrices as $iIndex => $aPrice)
            $aItems[] = array_merge($this->_getItemSettings($aItemsOld[$iIndex] ?? []), [
                'price' => $aPrice['id'],
                'quantity' => $aPrice['quantity'],
            ]);

        $aResult = array_merge($this->_getSchedulePhaseSettings($aPhase), [
            'items' => $aItems,
            'proration_behavior' => 'none',
        ]);

        $aRecurring = $aPrices[0]['recurring'];
        if(in_array($aRecurring['interval'], ['week', 'month', 'year']))
            $aResult['duration'] = [
                'interval' => $aRecurring['interval'],
                'interval_count' => (int)$aRecurring['interval_count'],
            ];
        else if(!($iEndDate = $this->_getPhaseEndDate((int)$aPhase['end_date'], $aRecurring)))
            return false;
        else
            $aResult['end_date'] = $iEndDate;

        return $aResult;
    }

    protected function _getPhaseEndDate($iStart, $aRecurring)
    {
        $iCount = max(1, (int)$aRecurring['interval_count']);

        $sInterval = '';
        switch($aRecurring['interval']) {
            case 'day':
                $sInterval = 'P' . $iCount . 'D';
                break;

            case 'week':
                $sInterval = 'P' . (7 * $iCount) . 'D';
                break;

            case 'month':
                $sInterval = 'P' . $iCount . 'M';
                break;

            case 'year':
                $sInterval = 'P' . $iCount . 'Y';
                break;

            default:
                return 0;
        }

        $oDate = date_create('@' . $iStart);
        if($oDate === false)
            return 0;

        date_add($oDate, new DateInterval($sInterval));

        return (int)date_format($oDate, 'U');
    }

    protected function _getSchedulePhaseSettings($aPhase)
    {
        $aSettings = [];

        foreach(['application_fee_percent', 'automatic_tax', 'billing_thresholds', 'collection_method', 'default_payment_method', 'description', 'metadata', 'on_behalf_of', 'transfer_data'] as $sKey)
            if(isset($aPhase[$sKey]) && $aPhase[$sKey] !== null && $aPhase[$sKey] !== [])
                $aSettings[$sKey] = $aPhase[$sKey];

        if(!empty($aPhase['default_tax_rates']))
            $aSettings['default_tax_rates'] = $this->_getIds($aPhase['default_tax_rates']);

        if(($aDiscounts = $this->_getDiscounts($aPhase)))
            $aSettings['discounts'] = $aDiscounts;

        if(($aInvoiceSettings = $this->_getInvoiceSettings($aPhase['invoice_settings'] ?? [])))
            $aSettings['invoice_settings'] = $aInvoiceSettings;

        return $aSettings;
    }

    protected function _getScheduleDefaultSettings($aSettings)
    {
        $aResult = [];

        if(empty($aSettings) || !is_array($aSettings))
            return $aResult;

        foreach(['application_fee_percent', 'automatic_tax', 'billing_cycle_anchor', 'billing_thresholds', 'collection_method', 'default_payment_method', 'description', 'on_behalf_of', 'transfer_data'] as $sKey)
            if(isset($aSettings[$sKey]) && $aSettings[$sKey] !== null && $aSettings[$sKey] !== [])
                $aResult[$sKey] = $aSettings[$sKey];

        if(($aInvoiceSettings = $this->_getInvoiceSettings($aSettings['invoice_settings'] ?? [])))
            $aResult['invoice_settings'] = $aInvoiceSettings;

        return $aResult;
    }

    protected function _getInvoiceSettings($aSettings)
    {
        $aResult = [];

        if(empty($aSettings) || !is_array($aSettings))
            return $aResult;

        foreach(['account_tax_ids', 'days_until_due', 'issuer'] as $sKey)
            if(isset($aSettings[$sKey]) && $aSettings[$sKey] !== null)
                $aResult[$sKey] = $aSettings[$sKey];

        return $aResult;
    }

    protected function _releaseSchedule($aSubscription)
    {
        $mixedSchedule = $aSubscription['schedule'] ?? null;
        if(empty($mixedSchedule))
            return true;

        $sScheduleId = is_array($mixedSchedule) ? (string)($mixedSchedule['id'] ?? '') : (string)$mixedSchedule;
        if(empty($sScheduleId))
            return true;

        return $this->_releaseScheduleById($sScheduleId);
    }

    protected function _releaseScheduleById($sScheduleId)
    {
        try {
            $oSchedule = $this->_getStripe()->subscriptionSchedules->retrieve($sScheduleId);
            if(in_array($oSchedule->status, ['not_started', 'active']))
                $this->_getStripe()->subscriptionSchedules->release($sScheduleId);
        }
        catch (Exception $oException) {
            return $this->_processException('Release Subscription Schedule Error: ', $oException);
        }

        return true;
    }

    protected function _getIds($mixed)
    {
        $aIds = [];

        if(empty($mixed))
            return $aIds;

        if(!is_array($mixed))
            $mixed = [$mixed];

        foreach($mixed as $mixedItem) {
            $sId = is_array($mixedItem) ? (string)($mixedItem['id'] ?? '') : (string)$mixedItem;
            if($sId !== '')
                $aIds[] = $sId;
        }

        return $aIds;
    }

    /**
     * The discounts of a subscription, an item or a phase, in the form the requests take them.
     */
    protected function _getDiscounts($aObject)
    {
        $aDiscounts = [];

        $mixedDiscounts = $aObject['discounts'] ?? null;
        if(empty($mixedDiscounts) && !empty($aObject['discount']) && is_array($aObject['discount']))
            $mixedDiscounts = [$aObject['discount']];

        foreach($this->_getIds($mixedDiscounts) as $sId)
            $aDiscounts[] = ['discount' => $sId];

        return $aDiscounts;
    }

    protected function _getResult($aSubscription)
    {
        return [
            'date_next' => $this->_getPeriod($aSubscription, 'current_period_end'),
            'status' => $this->getSubscriptionStatus($aSubscription['status'] ?? ''),
        ];
    }

    protected function _getAmount($aPrices)
    {
        $fAmount = 0;
        foreach($aPrices as $aPrice)
            $fAmount += $aPrice['price'] * $aPrice['quantity'];

        return round($fAmount, $this->_iAmountPrecision);
    }

    protected function _processException($sMessage, &$oException)
    {
        if(method_exists($oException, 'getError') && ($oError = $oException->getError())) {
            $sError = $oError->message;
            $aError = $oError->toArray();
        }
        else { 
            $sError = $oException->getMessage();
            $aError = array();
        }

        $this->log($sMessage . $sError, '', BX_LOG_ERR);
        if(!empty($aError))
            $this->log($aError, '', BX_LOG_ERR);

        return false;
    }
}

/** @} */
