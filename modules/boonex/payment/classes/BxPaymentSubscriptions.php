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

class BxPaymentSubscriptions extends BxBaseModPaymentSubscriptions
{
    function __construct()
    {
    	$this->MODULE = 'bx_payment';

    	parent::__construct();
    }

    /*
     * Service methods
     */
    
    /**
     * @page service Service Calls
     * @section bx_payment Payment
     * @subsection bx_payment-page_blocks Page Blocks
     * @subsubsection bx_payment-get_block_list_my get_block_list_my
     * 
     * @code bx_srv('bx_payment', 'get_block_list_my', [...], 'Subscriptions'); @endcode
     * 
     * Get page block with a list of currently logged in member's subscriptions.
     *
     * @return an array describing a block to display on the site. All necessary CSS and JS files are automatically added to the HEAD section of the site HTML.
     * 
     * @see BxPaymentSubscriptions::serviceGetBlockListMy
     */
    /** 
     * @ref bx_payment-get_block_list_my "get_block_list_my"
     */
    public function serviceGetBlockListMy()
    {
        return $this->_getBlock('list_my');
    }

    /**
     * @page service Service Calls
     * @section bx_payment Payment
     * @subsection bx_payment-page_blocks Page Blocks
     * @subsubsection bx_payment-get_block_list_all get_block_list_all
     * 
     * @code bx_srv('bx_payment', 'get_block_list_all', [...], 'Subscriptions'); @endcode
     * 
     * Get page block with a list of all subscriptions. It's available for authorized members only.
     *
     * @return an array describing a block to display on the site. All necessary CSS and JS files are automatically added to the HEAD section of the site HTML.
     * 
     * @see BxPaymentSubscriptions::serviceGetBlockListAll
     */
    /** 
     * @ref bx_payment-get_block_list_all "get_block_list_all"
     */
    public function serviceGetBlockListAll()
    {
        return $this->_getBlock('list_all');
    }

    /**
     * @page service Service Calls
     * @section bx_payment Payment
     * @subsection bx_payment-page_blocks Page Blocks
     * @subsubsection bx_payment-get_block_history get_block_history
     * 
     * @code bx_srv('bx_payment', 'get_block_history', [...], 'Subscriptions'); @endcode
     * 
     * Get page block with a list of payments related to subscriptions of currently logged in member.
     *
     * @return an array describing a block to display on the site. All necessary CSS and JS files are automatically added to the HEAD section of the site HTML.
     * 
     * @see BxPaymentSubscriptions::serviceGetBlockHistory
     */
    /** 
     * @ref bx_payment-get_block_history "get_block_history"
     */
    public function serviceGetBlockHistory()
    {
        return $this->_getBlock('history');
    }

    /**
     * @page service Service Calls
     * @section bx_payment Payment
     * @subsection bx_payment-other Other
     * @subsubsection bx_payment-get_subscription_orders_info get_subscription_orders_info
     * 
     * @code bx_srv('bx_payment', 'get_subscription_orders_info', [...], 'Subscriptions'); @endcode
     * 
     * Get subscription transaction(s) which meets all requirements.
     *
     * @param $aConditions an array of pears('key' => 'value'). The most useful keys are the following:
     * a. client_id - client's ID (integer)
     * b. seller_id - seller's ID (integer)
     * c. type - transaction type: single or recurring (string)
     * d. amount - transaction amount (float)
     * e. order - order ID received from payment provider (string)
     * f. provider - payment provider name (string)
     * g. date - the date when the payment was established(UNIXTIME STAMP)
     * h. processed - whether the payment was processed or not (integer, 0 or 1)
     * @return an array of transactions. Each transaction has full info(client ID, seller ID, external transaction ID, date and so on)
     * 
     * @see BxPaymentSubscriptions::serviceGetSubscriptionOrdersInfo
     */
    /** 
     * @ref bx_payment-get_subscription_orders_info "get_subscription_orders_info"
     */
    public function serviceGetSubscriptionOrdersInfo($aConditions)
    {
        if(empty($aConditions) || !is_array($aConditions))
            return array();

        return $this->_oModule->_oDb->getOrderSubscription(array('type' => 'mixed', 'conditions' => $aConditions));
    }

    /**
     * @page service Service Calls
     * @section bx_payment Payment
     * @subsection bx_payment-other Other
     * @subsubsection bx_payment-get_subscriptions_info get_subscriptions_info
     * 
     * @code bx_srv('bx_payment', 'get_subscriptions_info', [...], 'Subscriptions'); @endcode
     * 
     * Get subscription(s) which meets all requirements.
     *
     * @param $aConditions an array of pears('key' => 'value'). The most useful keys are the following:
     * a. pending_id - pending transaction ID (integer)
     * b. customer_id - customer ID from payment provider (string)
     * c. subscription_id - subscription ID from payment provider (string)
     * d. paid - flag determining whether the subscription paid or not (integer)
     * e. date - the date when the subscription was established(UNIXTIME STAMP)
     * @param $bCheckInProvider boolean value determining whether the subscription should be checked in associated payment provider.
     * @return an array of subscriptions. Each subscription has full info(pending ID, customer ID, subscription ID and so on)
     * 
     * @see BxPaymentSubscriptions::serviceGetSubscriptionsInfo
     */
    /** 
     * @ref bx_payment-get_subscriptions_info "get_subscriptions_info"
     */
    public function serviceGetSubscriptionsInfo($aConditions, $bCheckInProvider = false)
    {
        if(empty($aConditions) || !is_array($aConditions))
            return array();

        $aSubscriptions = $this->_oModule->_oDb->getSubscription(array('type' => 'mixed_ext', 'conditions' => $aConditions));
        if(empty($aSubscriptions) || !is_array($aSubscriptions) || !$bCheckInProvider)
            return $aSubscriptions;

        foreach($aSubscriptions as $iKey => $aSubscription) {
            if(empty($aSubscription['provider']) || $aSubscription['provider'] == 'manual')
                continue;

            $oProvider = $this->_oModule->getObjectProvider($aSubscription['provider'], $aSubscription['seller_id']);
            if(!$oProvider)
                continue;

            // Existing third-party providers implement the lookup without a capability flag.
            $aSubscriptions[$iKey]['remote_lookup'] = (new ReflectionMethod($oProvider, 'getSubscription'))->getDeclaringClass()->getName() !== BxBaseModPaymentProvider::class;
            $aSubscriptions[$iKey]['data'] = $oProvider->getSubscription($aSubscription['pending_id'], $aSubscription['customer_id'], $aSubscription['subscription_id']);
        }

        return $aSubscriptions;
    }

    /**
     * @page service Service Calls
     * @section bx_payment Payment
     * @subsection bx_payment-other Other
     * @subsubsection bx_payment-get_subscriptions_after get_subscriptions_after
     *
     * @code bx_srv('bx_payment', 'get_subscriptions_after', [0, 500, false], 'Subscriptions'); @endcode
     *
     * Get subscriptions a page at a time, ordered by their pending transaction ID, to read
     * them all in steps. Pass the pending ID of the last subscription of the previous page to
     * get the next one.
     *
     * @param $iAfterPendingId integer value, the subscriptions with a greater pending ID are returned (0 for the first page).
     * @param $iLimit integer value, subscriptions per page (at most 5000).
     * @param $bDeleted boolean value, read cancelled (deleted) subscriptions instead of the current ones.
     * @return an array of subscriptions. Each has pending_id, subscription_id, period, period_unit, trial, date_add, date_next and status, its order's client_id, seller_id, type, provider, items, amount, currency, order and data, and for deleted ones the reason and the time they were deleted.
     *
     * @see BxPaymentSubscriptions::serviceGetSubscriptionsAfter
     */
    /**
     * @ref bx_payment-get_subscriptions_after "get_subscriptions_after"
     */
    public function serviceGetSubscriptionsAfter($iAfterPendingId = 0, $iLimit = 500, $bDeleted = false)
    {
        return $this->_oModule->_oDb->getSubscriptionsAfter((int)$iAfterPendingId, (int)$iLimit, (bool)$bDeleted);
    }

    /**
     * @page service Service Calls
     * @section bx_payment Payment
     * @subsection bx_payment-purchase_processing Purchase Processing
     * @subsubsection bx_payment-subscribe subscribe
     * 
     * @code bx_srv('bx_payment', 'subscribe', [...], 'Subscriptions'); @endcode
     * 
     * Initialize subscription for specified item.
     *
     * @param $iSellerId integer value with seller ID.
     * @param $sSellerProvider string value with a name of payment provider to be used for processing. Empty value means that payment provider selector should be shown.
     * @param $iModuleId integer value with module ID.
     * @param $iItemId integer value with item ID.
     * @param $iItemCount integer value with a number of items for purchasing. It's equal to 1 in case of subscription.
     * @param $sRedirect (optional) string value with redirect URL, if it's needed. 
     * @return an array with special format which describes the result of operation.
     * 
     * @see BxPaymentSubscriptions::serviceSubscribe
     */
    /** 
     * @ref bx_payment-subscribe "subscribe"
     */
    public function serviceSubscribe($iSellerId, $sSellerProvider, $iModuleId, $iItemId, $iItemCount, $sRedirect = '', $aCustom = array())
    {
        return $this->serviceSubscribeWithAddons($iSellerId, $sSellerProvider, $iModuleId, $iItemId, $iItemCount, '', $sRedirect, $aCustom);
    }
    
    /**
     * @page service Service Calls
     * @section bx_payment Payment
     * @subsection bx_payment-purchase_processing Purchase Processing
     * @subsubsection bx_payment-subscribe_with_addons subscribe_with_addons
     * 
     * @code bx_srv('bx_payment', 'subscribe_with_addons', [...], 'Subscriptions'); @endcode
     * 
     * Initialize subscription for specified item.
     *
     * @param $iSellerId integer value with seller ID.
     * @param $sSellerProvider string value with a name of payment provider to be used for processing. Empty value means that payment provider selector should be shown.
     * @param $iModuleId integer value with module ID.
     * @param $iItemId integer value with item ID.
     * @param $iItemCount integer value with a number of items for purchasing. It's equal to 1 in case of subscription.
     * @param $sItemAddons (optional) string with attached addons.
     * @param $sRedirect (optional) string value with redirect URL, if it's needed. 
     * @return an array with special format which describes the result of operation.
     * 
     * @see BxPaymentSubscriptions::serviceSubscribeWithAddons
     */
    /** 
     * @ref bx_payment-subscribe_with_addons "subscribe_with_addons"
     */
    public function serviceSubscribeWithAddons($iSellerId, $sSellerProvider, $mixedModuleId, $iItemId, $iItemCount, $sItemAddons = '', $sRedirect = '', $aCustom = array())
    {
    	$CNF = &$this->_oModule->_oConfig->CNF;

        $iModuleId = $this->_oModule->_oConfig->getModuleId($mixedModuleId);
    	$iClientId = $this->_oModule->getProfileId();

    	$mixedResult = $this->_oModule->checkData($iClientId, $iSellerId, $iModuleId, $iItemId, $iItemCount);
    	if($mixedResult !== true)
            return $mixedResult;

        /*
         * A member who has a subscription for a module which allows one subscription only changes
         * the subscription instead of starting a second one.
         */
        $mixedResult = $this->subscribeOrChange($iSellerId, $iModuleId, $iItemId, $iItemCount, $sItemAddons, $sRedirect);
        if($mixedResult !== null)
            return $mixedResult;

        $aSellerProviders = $this->_oModule->_oDb->getVendorInfoProvidersRecurring($iSellerId, true);
        if(empty($aSellerProviders))
            return array('code' => 5, 'message' => _t($CNF['T']['ERR_NOT_ACCEPT_PAYMENTS']));

        $aCartItem = array($iSellerId, $iModuleId, $iItemId, $iItemCount, $sItemAddons);

        if(empty($sSellerProvider)) {
            $sId = $this->_oModule->_oConfig->getHtmlIds('cart', 'providers_select') . BX_PAYMENT_TYPE_RECURRING;
            $sTitle = _t($CNF['T']['POPUP_PROVIDERS_SELECT']);
            return array('popup' => array(
                'html' => BxTemplFunctions::getInstance()->popupBox($sId, $sTitle, $this->_oModule->_oTemplate->displayProvidersSelector($aCartItem, $aSellerProviders, $sRedirect, $aCustom)), 
                'options' => array('closeOnOuterClick' => true)
            ));
        }

        $aCustoms = array();
        $this->_oModule->_oConfig->putCustom($aCartItem, $aCustom, $aCustoms);

        $sCartItem = $this->_oModule->_oConfig->descriptorA2S($aCartItem);
        $mixedResult = $this->_oModule->serviceInitializeCheckout(BX_PAYMENT_TYPE_RECURRING, $iSellerId, $aSellerProviders[$sSellerProvider]['name'], array($sCartItem), $sRedirect, $aCustoms);
        if(is_string($mixedResult))
            return array('code' => 6, 'message' => _t($mixedResult));

        return $mixedResult;
    }

    public function serviceCancel($sOrder, $bForce = false)
    {
        $aPending = $this->_oModule->_oDb->getOrderPending(['type' => 'order', 'order' => $sOrder]);
        if(empty($aPending) || !is_array($aPending))
            return ['code' => 1, 'message' => _t('_bx_payment_err_not_found_pending')];

        if(!(bool)$bForce || !isAdmin()) {
            if(($mixedResult = $this->_oModule->isAllowedManage($aPending)) !== true)
                return ['code' => 2, 'message' => $mixedResult];
        }

        if(!$this->cancel((int)$aPending['id']))
            return ['code' => 3, 'message' => _t('_bx_payment_err_cannot_perform')];

        return ['code' => 0, 'message' => $this->getCancelMessage((int)$aPending['id'])];
    }

    public function serviceCancelByPendingId($iId, $bForce = false)
    {
        $aPending = $this->_oModule->_oDb->getOrderPending(['type' => 'id', 'id' => $iId]);
        if(empty($aPending) || !is_array($aPending))
            return ['code' => 1, 'message' => _t('_bx_payment_err_not_found_pending')];

        if(!(bool)$bForce || !isAdmin()) {
            if(($mixedResult = $this->_oModule->isAllowedManage($aPending)) !== true)
                return ['code' => 2, 'message' => $mixedResult];
        }

        if(!$this->cancel((int)$aPending['id']))
            return ['code' => 3, 'message' => _t('_bx_payment_err_cannot_perform')];

        return ['code' => 0, 'message' => $this->getCancelMessage((int)$aPending['id'])];
    }

    /**
     * Get the subscription a client has with a seller for a module, if there is one.
     *
     * @param $iClientId integer value with client ID.
     * @param $iSellerId integer value with seller ID.
     * @param $iModuleId integer value with module ID.
     * @return an array with the subscription and its order, an empty array if there is none.
     *
     * @see BxPaymentSubscriptions::serviceGetClientSubscription
     */
    public function serviceGetClientSubscription($iClientId, $iSellerId, $iModuleId)
    {
        $aSubscription = $this->getLiveSubscription($iClientId, $iSellerId, $iModuleId);
        if(empty($aSubscription) || !is_array($aSubscription))
            return [];

        $iUserId = (int)$this->_oModule->getProfileId();
        if($iUserId != (int)$aSubscription['client_id'] && $iUserId != (int)$aSubscription['seller_id'] && !isAdmin())
            return [];

        return $aSubscription;
    }

    /**
     * Change what an existing subscription is for. It's called by the module the subscription is
     * for, which has checked that the client is allowed to change it.
     *
     * @param $iPendingId integer value with pending transaction ID.
     * @param $iItemId integer value with the ID of the item the subscription is for from now on.
     * @param $iItemCount integer value with a number of items.
     * @param $sItemAddons (optional) string with attached addons.
     * @param $sRedirect (optional) string value with redirect URL, it isn't used.
     * @return an array with special format which describes the result of operation.
     *
     * @see BxPaymentSubscriptions::serviceChangeSubscription
     */
    public function serviceChangeSubscription($iPendingId, $iItemId, $iItemCount = 1, $sItemAddons = '', $sRedirect = '')
    {
        return $this->change($iPendingId, $iItemId, $iItemCount, $sItemAddons, $sRedirect);
    }

    /**
     * Stop a subscription by the order it was registered with, at the end of the period it was
     * paid for by default. It's called by the module the subscription is for, and it is allowed
     * to the client, the seller and the admins, like stopping a subscription from the list.
     *
     * @param $sOrder string value with order ID.
     * @param $bAtPeriodEnd (optional) boolean value determining whether the subscription is to be
     *                      stopped at the end of the period it was paid for.
     * @return an array with special format which describes the result of operation.
     *
     * @see BxPaymentSubscriptions::serviceStopSubscription
     */
    public function serviceStopSubscription($sOrder, $bAtPeriodEnd = true)
    {
        $aPending = $this->_oModule->_oDb->getOrderPending(['type' => 'order', 'order' => $sOrder]);
        if(empty($aPending) || !is_array($aPending))
            return ['code' => 1, 'message' => _t('_bx_payment_err_not_found_pending')];

        if(($mixedResult = $this->_oModule->isAllowedManage($aPending)) !== true)
            return ['code' => 2, 'message' => $mixedResult];

        if(!$this->cancel((int)$aPending['id'], '', $bAtPeriodEnd)) {
            $this->_notifyAdmins($aPending, 'cancel');

            return ['code' => 3, 'message' => _t('_bx_payment_err_cannot_perform')];
        }

        return ['code' => 0, 'message' => $this->getCancelMessage((int)$aPending['id'])];
    }


    /**
     * @page service Service Calls
     * @section bx_payment Payment
     * @subsection bx_payment-purchase_processing Purchase Processing
     * @subsubsection bx_payment-send_subscription_expiration_letters send_subscription_expiration_letters
     * 
     * @code bx_srv('bx_payment', 'send_subscription_expiration_letters', [...], 'Subscriptions'); @endcode
     * 
     * Send subscription expiration letters.
     *
     * @param $iPendingId integer value with pending transaction ID.
     * @param $sOrderId string value with order ID.
     * 
     * @see BxPaymentSubscriptions::serviceSendSubscriptionExpirationLetters
     */
    /** 
     * @ref bx_payment-send_subscription_expiration_letters "send_subscription_expiration_letters"
     */
    public function serviceSendSubscriptionExpirationLetters($iPendingId, $sOrderId)
    {
    	$CNF = &$this->_oModule->_oConfig->CNF;
        $sPrefix = $this->_oModule->_oConfig->getPrefix('general');

        $aSubscription = $this->serviceGetSubscriptionsInfo(array('subscription_id' => $sOrderId));
        if(empty($aSubscription) || !is_array($aSubscription))
            return;

        $aSubscription = array_shift($aSubscription);

        $oSeller = BxDolProfile::getInstance((int)$aSubscription['seller_id']);
        $oClient = BxDolProfile::getInstance((int)$aSubscription['client_id']);

        $aEtParams = array(
            'subscription_id' => $aSubscription['subscription_id'],
            'subscription_customer' => $aSubscription['customer_id'],
            'subscription_date' => bx_time_js($aSubscription['date_add'], BX_FORMAT_DATE, true)
        );

        /**
         * Notify seller.
         */
        if($oSeller !== false) {
            $sEmail = '';
            $oProvider = $this->_oModule->getObjectProvider($aSubscription['provider'], $aSubscription['seller_id']);
            if($oProvider !== false && $oProvider->isActive())
                $sEmail = $oProvider->getOption('expiration_email');

            if(empty($sEmail))
                $sEmail = $oSeller->getAccountObject()->getEmail();

            $aTemplate = BxDolEmailTemplates::getInstance()->parseTemplate($sPrefix . 'expiration_notification_seller', $aEtParams, 0, (int)$aSubscription['client_id']);

            sendMail($sEmail, $aTemplate['Subject'], $aTemplate['Body'], 0, array(), BX_EMAIL_SYSTEM);
        }

        /**
         * Notify client.
         */
        if($oClient !== false) {
            $sEmail = $oClient->getAccountObject()->getEmail();
            $aTemplate = BxDolEmailTemplates::getInstance()->parseTemplate($sPrefix . 'expiration_notification_client', $aEtParams, 0, (int)$aSubscription['seller_id']);

            sendMail($sEmail, $aTemplate['Subject'], $aTemplate['Body'], 0, array(), BX_EMAIL_SYSTEM);
        }
    }

    public function register($aPending, $aParams = array())
    {
        if($this->_oModule->_oDb->isSubscriptionByPending($aPending['id']) || empty($aPending['items']))
            return false;

        $aInfo = $this->_oModule->getObjectCart()->getInfo(BX_PAYMENT_TYPE_RECURRING, $aPending['client_id'], $aPending['seller_id'], $aPending['items']);
        if(empty($aInfo['items']) || !is_array($aInfo['items']))
            return false;

        $aItem = array_shift($aInfo['items']);

        $iPeriod = (int)$aItem['period_recurring'];
        $iTrial = (int)$aItem['trial_recurring'];

        $oDate = date_create();
        $iNow = $iNext = date_format($oDate, 'U');

        if((!empty($aParams['status']) && $aParams['status'] == BX_PAYMENT_SBS_STATUS_ACTIVE) || $iTrial > 0) {
            $sInterval = $this->_getInterval($iPeriod, $aItem['period_unit_recurring'], $iTrial);
            date_add($oDate, new DateInterval($sInterval));
            $iNext = date_format($oDate, 'U');
        }

        $sUnique = genRndPwd(9, false);

        $aSubscription = array(
            'pending_id' => $aPending['id'],
            'customer_id' => !empty($aParams['customer_id']) ? $aParams['customer_id'] : 'bx_cus_' . $sUnique,
            'subscription_id' => !empty($aParams['subscription_id']) ? $aParams['subscription_id'] : 'bx_sub_' . $sUnique,
            'period' => $iPeriod,
            'period_unit' => $aItem['period_unit_recurring'],
            'trial' => $iTrial,
            'date_add' => $iNow,
            'date_next' => $iNext,
            'status' => !empty($aParams['status']) ? $aParams['status'] : ($iTrial > 0 ? BX_PAYMENT_SBS_STATUS_TRIAL : BX_PAYMENT_SBS_STATUS_UNPAID)
        );

        if(!$this->_oModule->_oDb->insertSubscription($aSubscription))
            return false;

        $this->_stopEarlierSubscription($aPending);

        $this->_oModule->onSubscriptionCreate($aPending, $aSubscription);

        return true;
    }

    public function prolong($aPending, $aParams = array())
    {
        if(empty($aPending['items']))
            return false;

        $aSubscription = $this->_oModule->_oDb->getSubscription(array('type' => 'pending_id', 'pending_id' => $aPending['id']));
        if(empty($aSubscription) || !is_array($aSubscription))
            return false;

        //--- The item is read as a subscription item, not a cart item: it may no longer
        //--- be for sale (a donation plan that was turned off) and still be renewed.
        $aItems = $this->_oModule->_oConfig->descriptorsM2A($aPending['items']);
        if(empty($aItems) || !is_array($aItems))
            return false;

        $aItemDsc = array_shift($aItems);
        $aItem = $this->_oModule->callGetSubscriptionItem((int)$aItemDsc['module_id'], [$aItemDsc['item_id'], $aPending['client_id']]);
        if(empty($aItem) || !is_array($aItem))
            return false;

        $iItemPeriod = (int)$aItem['period_recurring'];
        $sItemPeriodUnit = $aItem['period_unit_recurring'];

        $iDateNext = 0;
        if(!empty($iItemPeriod) && !empty($sItemPeriodUnit)) {
            $sInterval = $this->_getInterval($iItemPeriod, $sItemPeriodUnit);
            if(empty($sInterval))
                return false;

            $oDate = date_create('@' . $aSubscription['date_next']);
            date_add($oDate, new DateInterval($sInterval));
            $iDateNext = date_format($oDate, 'U');
        }

        $this->_oModule->_oDb->updateSubscription(array_merge(array(
            'date_next' => $iDateNext,
            'pay_attempts' => 0,
            'status' => BX_PAYMENT_SBS_STATUS_ACTIVE
        ), $aParams), array(
            'id' => $aSubscription['id']
        ));

        $this->_oModule->onSubscriptionProlong($aPending, $aSubscription);

        return true;
    }

    public function overdue($aPending, $aParams = array())
    {
        $aSubscription = $this->_oModule->_oDb->getSubscription(array('type' => 'pending_id', 'pending_id' => $aPending['id']));
        if(empty($aSubscription) || !is_array($aSubscription))
            return false;

        $this->_oModule->_oDb->updateSubscription(array_merge(array(
            'status' => BX_PAYMENT_SBS_STATUS_UNPAID
        ), $aParams), array(
            'id' => $aSubscription['id']
        ));

        $this->_oModule->onSubscriptionOverdue($aPending, $aSubscription);

        return true;
    }

    /**
     * Stop a subscription: at the end of the period it was paid for when the payment provider
     * can do it, so that the member keeps what was paid for until then, at once when it cannot.
     *
     * @param int    $iPendingId   pending order of the subscription.
     * @param string $sReason      why the subscription is stopped.
     * @param bool   $bAtPeriodEnd whether to stop the subscription at the end of the paid period.
     * @return boolean whether the subscription was stopped.
     */
    public function cancel($iPendingId, $sReason = '', $bAtPeriodEnd = true)
    {
        $aPending = $this->_oModule->_oDb->getOrderPending(array('type' => 'id', 'id' => (int)$iPendingId));
        if(empty($aPending) || !is_array($aPending) || $aPending['type'] != BX_PAYMENT_TYPE_RECURRING)
            return false;

        $aSubscription = $this->_oModule->_oDb->getSubscription(array('type' => 'pending_id', 'pending_id' => $aPending['id']));
        if(empty($aSubscription) || !is_array($aSubscription))
            return false;

        $bAtPeriodEnd = $bAtPeriodEnd && $this->_isCancelAtPeriodEndSupported($aPending);

        if(!$this->cancelRemote($aPending, $bAtPeriodEnd))
            return false;

        if(!$bAtPeriodEnd)
            return $this->cancelLocal($aPending, $sReason);

        /*
         * The subscription is kept until the end of the period it was paid for, and it is the
         * payment provider who ends it then. It isn't kept when there is nothing left to keep:
         * the payment provider has ended the subscription, or the period it was paid for is over.
         * The member isn't left without what was paid for when the payment provider cannot tell
         * about the subscription at the moment.
         */

        $aData = $this->_getRemoteSubscription($aPending, $aSubscription);
        if(($aData['status'] ?? '') == BX_PAYMENT_SBS_STATUS_CANCELED || (empty($aData) && (int)$aSubscription['date_next'] <= time()))
            return $this->cancelLocal($aPending, $sReason);

        $this->_oModule->_oDb->updateSubscription(array(
            'status' => BX_PAYMENT_SBS_STATUS_CANCELED,
            'date_next' => !empty($aData['cperiod_end']) ? (int)$aData['cperiod_end'] : (int)$aSubscription['date_next']
        ), array(
            'id' => $aSubscription['id']
        ));

        $aSubscriptionNew = $this->_oModule->_oDb->getSubscription(array('type' => 'pending_id', 'pending_id' => $aPending['id']));
        if(empty($aSubscriptionNew) || $aSubscriptionNew['status'] != BX_PAYMENT_SBS_STATUS_CANCELED) {
            $this->_oModule->log('Subscription ' . $aSubscription['subscription_id'] . ' (pending ' . $aPending['id'] . ') was set to be stopped at the end of the period in the payment provider, but its local record was not', '', BX_LOG_ERR);
            $this->_notifyAdmins($aPending, 'cancel');

            return false;
        }

        $this->_oModule->_oDb->updateOrderPendingData($aPending['id'], array('reason' => $sReason));

        return true;
    }

    public function cancelRemote($mixedPending, $bAtPeriodEnd = false)
    {
        $aPending = is_array($mixedPending) ? $mixedPending : $this->_oModule->_oDb->getOrderPending(array('type' => 'id', 'id' => (int)$mixedPending));
        if(empty($aPending) || !is_array($aPending) || $aPending['type'] != BX_PAYMENT_TYPE_RECURRING)
            return false;

        $aSubscription = $this->_oModule->_oDb->getSubscription(array('type' => 'pending_id', 'pending_id' => $aPending['id']));
        if(empty($aSubscription) || !is_array($aSubscription))
            return false;

        $iSellerId = (int)$aPending['seller_id'];
        $oProvider = $this->_oModule->getObjectProvider($aPending['provider'], $iSellerId);
        if($oProvider === false || !$oProvider->isActive())
            return false;

        if(!$oProvider->cancelRecurring($aPending['id'], $aSubscription['customer_id'], $aSubscription['subscription_id'], $bAtPeriodEnd))
            return false;

        return true;
    }

    public function cancelLocal($mixedPending, $sReason = 'cancel')
    {
        $aPending = is_array($mixedPending) ? $mixedPending : $this->_oModule->_oDb->getOrderPending(array('type' => 'id', 'id' => (int)$mixedPending));
        if(empty($aPending) || !is_array($aPending) || $aPending['type'] != BX_PAYMENT_TYPE_RECURRING)
            return false;

        $aSubscription = $this->_oModule->_oDb->getSubscription(array('type' => 'pending_id', 'pending_id' => $aPending['id']));
        if(empty($aSubscription) || !is_array($aSubscription))
            return false;

        $aItems = $this->_oModule->_oConfig->descriptorsM2A($aPending['items']);
        foreach($aItems as $aItem)
            $this->_oModule->callCancelSubscriptionItem((int)$aItem['module_id'], array($aPending['client_id'], $aPending['seller_id'], $aItem['item_id'], $aItem['item_count'], $aPending['order']));

        $sReason = $this->_getCancelReason($aPending, $sReason);

        if(!$this->_oModule->_oDb->deleteSubscription($aSubscription['id'], $sReason))
            return false;

        $this->_oModule->onSubscriptionCancel($aPending, $aSubscription, ['reason' => $sReason]);

        return true;
    }

    /**
     * The message for a member who stopped a subscription: it depends on whether the subscription
     * is kept until the end of the period it was paid for.
     */
    public function getCancelMessage($iPendingId)
    {
        if($this->_oModule->_oDb->isSubscriptionByPending((int)$iPendingId))
            return _t('_bx_payment_msg_subscription_canceled');

        return _t('_bx_payment_msg_successfully_performed');
    }

    /**
     * The subscription a client has with a seller for a module, with its order, the newest first.
     * A subscription which was set to be stopped at the end of the period is still there: it is
     * what the client has paid for until then.
     *
     * @return array the subscription, an empty array when the client has none.
     */
    public function getLiveSubscription($iClientId, $iSellerId, $iModuleId)
    {
        $iModuleId = (int)$iModuleId;

        $aSubscriptions = $this->_oModule->_oDb->getSubscriptionsByClient((int)$iClientId, (int)$iSellerId);
        foreach($aSubscriptions as $aSubscription) {
            $aItems = $this->_oModule->_oConfig->descriptorsM2A($aSubscription['items']);
            if(empty($aItems) || !is_array($aItems))
                continue;

            $aItem = reset($aItems);
            if((int)$aItem['module_id'] != $iModuleId)
                continue;

            return $aSubscription;
        }

        return [];
    }

    /**
     * Subscribe to an item, or change the subscription the member has when the module the item
     * belongs to lets a member have one subscription only.
     *
     * @return array|null the result of the change, null when a new subscription is to be started.
     */
    public function subscribeOrChange($iSellerId, $mixedModuleId, $iItemId, $iItemCount = 1, $sItemAddons = '', $sRedirect = '')
    {
        $iModuleId = $this->_oModule->_oConfig->getModuleId($mixedModuleId);
        if(empty($iModuleId) || !$this->_oModule->callIsSingleSubscription($iModuleId))
            return null;

        $iClientId = (int)$this->_oModule->getProfileId();
        if(empty($iClientId))
            return null;

        $aSubscription = $this->getLiveSubscription($iClientId, $iSellerId, $iModuleId);
        if(empty($aSubscription))
            return null;

        $aResult = $this->change((int)$aSubscription['pending_id'], $iItemId, $iItemCount, $sItemAddons, $sRedirect);
        if(!empty($aResult['gone']))
            return null;

        return $aResult;
    }

    /**
     * Change what an existing subscription is for. The subscription itself (its payment method,
     * discounts, taxes and currency) is kept, and so is the date it is renewed at when the period
     * doesn't change.
     *
     * @param int    $iPendingId  pending order of the subscription.
     * @param int    $iItemId     the item the subscription is for from now on.
     * @param int    $iItemCount  the number of items.
     * @param string $sItemAddons attached addons.
     * @param string $sRedirect   redirect URL, it isn't used.
     * @return array the result of the operation, with the 'gone' key when the payment provider
     *               has no such subscription anymore.
     */
    public function change($iPendingId, $iItemId, $iItemCount = 1, $sItemAddons = '', $sRedirect = '')
    {
        $aPending = $this->_oModule->_oDb->getOrderPending(['type' => 'id', 'id' => (int)$iPendingId]);
        if(empty($aPending) || !is_array($aPending) || $aPending['type'] != BX_PAYMENT_TYPE_RECURRING)
            return ['code' => 1, 'message' => _t('_bx_payment_err_not_found_pending')];

        if(($mixedResult = $this->_oModule->isAllowedManage($aPending)) !== true)
            return ['code' => 2, 'message' => $mixedResult];

        $aSubscription = $this->_oModule->_oDb->getSubscription(['type' => 'pending_id', 'pending_id' => $aPending['id']]);
        if(empty($aSubscription) || !is_array($aSubscription))
            return ['code' => 1, 'message' => _t('_bx_payment_err_not_found_pending')];

        $bWasSetToStop = $aSubscription['status'] == BX_PAYMENT_SBS_STATUS_CANCELED;

        $aItemsOld = $this->_oModule->_oConfig->descriptorsM2A($aPending['items']);
        $aItemOld = !empty($aItemsOld) && is_array($aItemsOld) ? reset($aItemsOld) : [];
        if(empty($aItemOld))
            return ['code' => 1, 'message' => _t('_bx_payment_err_not_found_pending')];

        $iClientId = (int)$aPending['client_id'];
        $iSellerId = (int)$aPending['seller_id'];
        $iModuleId = (int)$aItemOld['module_id'];
        $iItemIdOld = (int)$aItemOld['item_id'];

        if(($mixedResult = $this->_oModule->checkData($iClientId, $iSellerId, $iModuleId, $iItemId, $iItemCount)) !== true)
            return $mixedResult;

        $oProvider = $this->_oModule->getObjectProvider($aPending['provider'], $iSellerId);
        if($oProvider === false || !$oProvider->isActive() || !$oProvider->isChangeRecurringSupported())
            return ['code' => 3, 'message' => _t('_bx_payment_err_cannot_change_subscription')];

        $aCartInfo = $this->_oModule->getObjectCart()->getInfo(BX_PAYMENT_TYPE_RECURRING, $iClientId, $iSellerId, [$this->_oModule->_oConfig->descriptorA2S([$iSellerId, $iModuleId, $iItemId, $iItemCount, $sItemAddons])]);
        if(empty($aCartInfo['items']) || !is_array($aCartInfo['items']))
            return ['code' => 4, 'message' => _t('_bx_payment_err_nothing_selected')];

        $aItemNew = reset($aCartInfo['items']);

        /*
         * There is nothing to subscribe to when the item is free: the subscription is stopped at
         * the end of the period it was paid for, and the member gets the item then.
         */
        if((float)$aCartInfo['items_price'] == 0) {
            $iDateNext = $this->_getPeriodEnd($aPending, $aSubscription);

            if(!$this->cancel($aPending['id'], 'level_change', true))
                return ['code' => 5, 'message' => _t('_bx_payment_err_cannot_perform')];

            if(!$this->_reregister($aPending, $iItemIdOld, $iItemId, ['direction' => 'downgrade', 'date_next' => $iDateNext, 'interval_changed' => false]))
                return ['code' => 6, 'message' => _t('_bx_payment_err_cannot_perform')];

            return ['code' => 0, 'message' => _t('_bx_payment_msg_subscription_changed_later')];
        }

        $aPeriodNew = $this->_oModule->_oConfig->getPeriod(BX_PAYMENT_TYPE_RECURRING, $aItemNew);
        if(empty($aPeriodNew[0]) || empty($aPeriodNew[1]))
            return ['code' => 4, 'message' => _t('_bx_payment_err_cannot_change_subscription')];

        /*
         * Whether it's an upgrade or a downgrade is told by the price of a day, as the periods of
         * the items may differ. The member is paying the price the order was made for.
         */
        $fAmountNew = (float)$aCartInfo['items_price'];
        $fAmountOld = (float)$aPending['amount'];
        if(strcasecmp($aCartInfo['vendor_currency_code'], $aPending['currency']) !== 0) {
            $fAmountConverted = $this->_oModule->serviceConvert($fAmountNew, $aCartInfo['vendor_currency_code'], $aPending['currency']);
            if($fAmountConverted === false) {
                $this->_oModule->log('Cannot tell an upgrade from a downgrade for subscription ' . $aSubscription['subscription_id'] . ' (pending ' . $aPending['id'] . '): no exchange rate for ' . $aCartInfo['vendor_currency_code'] . ' and ' . $aPending['currency'], '', BX_LOG_ERR);

                return ['code' => 4, 'message' => _t('_bx_payment_err_cannot_change_subscription')];
            }

            $fAmountNew = (float)$fAmountConverted;
        }

        $fDiff = round($this->_getDailyPrice($fAmountNew, $aPeriodNew[0], $aPeriodNew[1]) - $this->_getDailyPrice($fAmountOld, $aSubscription['period'], $aSubscription['period_unit']), 4);
        $sDirection = $fDiff > 0 ? 'upgrade' : ($fDiff < 0 ? 'downgrade' : 'same');

        $aResult = $oProvider->changeRecurring($aPending['id'], $aSubscription['customer_id'], $aSubscription['subscription_id'], $aCartInfo, $sDirection);
        if($aResult === false)
            return ['code' => 5, 'message' => _t('_bx_payment_err_cannot_change_subscription')];

        if(isset($aResult['error'])) {
            if($aResult['error'] == 'gone') {
                /*
                 * The payment provider has no such subscription anymore: nothing is renewed, and
                 * the member keeps the level they have paid for until the end of the period.
                 */
                if((int)$aSubscription['date_next'] > time()) {
                    $this->_oModule->_oDb->updateSubscription([
                        'status' => BX_PAYMENT_SBS_STATUS_CANCELED,
                        'date_next' => (int)$aSubscription['date_next']
                    ], [
                        'id' => $aSubscription['id']
                    ]);

                    $this->_oModule->_oDb->updateOrderPendingData($aPending['id'], ['reason' => 'gone']);
                }
                else
                    $this->cancelLocal($aPending, 'gone');

                $this->_notifyAdmins($aPending, 'gone');

                return ['code' => 1, 'message' => _t('_bx_payment_err_not_found_pending'), 'gone' => true];
            }

            if($aResult['error'] == 'trial')
                return ['code' => 6, 'message' => _t('_bx_payment_err_change_trial_period')];

            if($aResult['error'] == 'period')
                return ['code' => 9, 'message' => _t('_bx_payment_err_change_period')];

            if($aResult['error'] == 'payment')
                return ['code' => 7, 'message' => _t('_bx_payment_err_change_payment_failed')];

            return ['code' => 5, 'message' => _t('_bx_payment_err_cannot_change_subscription')];
        }

        if(!isset($aResult['date_next'], $aResult['status'])) {
            $this->_oModule->log('Subscription ' . $aSubscription['subscription_id'] . ' (pending ' . $aPending['id'] . ') was changed in the payment provider, which did not tell when it is to be renewed', '', BX_LOG_ERR);
            $this->_notifyAdmins($aPending, 'reregister');

            return ['code' => 8, 'message' => _t('_bx_payment_err_cannot_perform')];
        }

        /*
         * The subscription was changed in the payment provider, the local records follow.
         */
        $fAmount = isset($aResult['amount']) ? (float)$aResult['amount'] : (float)$aCartInfo['items_price'];
        $sCurrency = !empty($aResult['currency']) ? (string)$aResult['currency'] : (string)$aCartInfo['vendor_currency_code'];
        $sItems = $this->_oModule->_oDb->getOrderPendingItems($aCartInfo);

        $this->_oModule->_oDb->updateOrderPending($aPending['id'], [
            'items' => $sItems,
            'amount' => $fAmount,
            'currency' => $sCurrency,
            'data' => $this->_oModule->_oDb->getOrderPendingData($sCurrency)
        ]);

        $this->_oModule->_oDb->updateSubscription([
            'period' => (int)$aPeriodNew[0],
            'period_unit' => $aPeriodNew[1],
            'date_next' => (int)$aResult['date_next'],
            'status' => $aResult['status']
        ], [
            'id' => $aSubscription['id']
        ]);

        $aPendingNew = $this->_oModule->_oDb->getOrderPending(['type' => 'id', 'id' => $aPending['id']]);
        $aSubscriptionNew = $this->_oModule->_oDb->getSubscription(['type' => 'pending_id', 'pending_id' => $aPending['id']]);
        if(empty($aPendingNew) || empty($aSubscriptionNew) || $aPendingNew['items'] != $sItems || (int)$aSubscriptionNew['period'] != (int)$aPeriodNew[0] || $aSubscriptionNew['period_unit'] != $aPeriodNew[1] || (int)$aSubscriptionNew['date_next'] != (int)$aResult['date_next']) {
            $this->_oModule->log('Subscription ' . $aSubscription['subscription_id'] . ' (pending ' . $aPending['id'] . ') was changed in the payment provider, but its local records were not', '', BX_LOG_ERR);
            $this->_notifyAdmins($aPending, 'reregister');

            return ['code' => 8, 'message' => _t('_bx_payment_err_cannot_perform')];
        }

        if(!$this->_reregister($aPending, $iItemIdOld, $iItemId, ['direction' => $sDirection, 'date_next' => (int)$aResult['date_next'], 'interval_changed' => !empty($aResult['interval_changed'])]))
            return ['code' => 8, 'message' => _t('_bx_payment_err_cannot_perform')];

        if($bWasSetToStop)
            $sMessage = $sDirection == 'downgrade' ? '_bx_payment_msg_subscription_changed_later_resumed' : '_bx_payment_msg_subscription_changed_resumed';
        else
            $sMessage = $sDirection == 'downgrade' ? '_bx_payment_msg_subscription_changed_later' : '_bx_payment_msg_subscription_changed';

        return ['code' => 0, 'message' => _t($sMessage)];
    }

    /**
     * Tell the module an item belongs to that the subscription is for another item from now on.
     *
     * @return boolean whether the module has registered the change.
     */
    protected function _reregister($aPending, $iItemIdOld, $iItemId, $aParams)
    {
        $aItems = $this->_oModule->_oConfig->descriptorsM2A($aPending['items']);
        $aItem = !empty($aItems) && is_array($aItems) ? reset($aItems) : [];
        if(empty($aItem))
            return false;

        $aResult = $this->_oModule->callReregisterSubscriptionItem((int)$aItem['module_id'], [$aPending['client_id'], $aPending['seller_id'], $iItemIdOld, $iItemId, $aPending['order'], $aParams]);
        if(!empty($aResult) && is_array($aResult))
            return true;

        $this->_oModule->log('Subscription (pending ' . $aPending['id'] . ') was changed, but the module of its item did not register the change', '', BX_LOG_ERR);
        $this->_notifyAdmins($aPending, 'reregister');

        return false;
    }

    /**
     * A module which lets a member have one subscription only must not end up with two of them:
     * when a subscription was started for such a module while the member had another one for it
     * (the member paid for both at once), the one started earlier is stopped at once.
     */
    protected function _stopEarlierSubscription($aPending)
    {
        $aItems = $this->_oModule->_oConfig->descriptorsM2A($aPending['items']);
        if(empty($aItems) || !is_array($aItems))
            return;

        $aItem = reset($aItems);
        $iModuleId = (int)$aItem['module_id'];
        if(!$this->_oModule->callIsSingleSubscription($iModuleId))
            return;

        $aSubscriptions = $this->_oModule->_oDb->getSubscriptionsByClient((int)$aPending['client_id'], (int)$aPending['seller_id']);
        foreach($aSubscriptions as $aSubscriptionOld) {
            if((int)$aSubscriptionOld['pending_id'] == (int)$aPending['id'])
                continue;

            $aItemsOld = $this->_oModule->_oConfig->descriptorsM2A($aSubscriptionOld['items']);
            if(empty($aItemsOld) || !is_array($aItemsOld))
                continue;

            $aItemOld = reset($aItemsOld);
            if((int)$aItemOld['module_id'] != $iModuleId)
                continue;

            $aPendingOld = $this->_oModule->_oDb->getOrderPending(['type' => 'id', 'id' => (int)$aSubscriptionOld['pending_id']]);
            if(empty($aPendingOld) || !is_array($aPendingOld))
                continue;

            if(!$this->cancel((int)$aPendingOld['id'], 'duplicate', false))
                $this->_notifyAdmins($aPendingOld, 'duplicate');
        }
    }

    /**
     * The reason a subscription is stopped for. A subscription which was set to be stopped at the
     * end of the period keeps the reason it was stopped for until it is stopped.
     */
    protected function _getCancelReason($aPending, $sReason)
    {
        if($sReason != 'cancel' || empty($aPending['data']))
            return $sReason;

        $aData = unserialize($aPending['data'], ['allowed_classes' => false]);
        if(!is_array($aData) || !isset($aData['reason']))
            return $sReason;

        return (string)$aData['reason'];
    }

    protected function _isCancelAtPeriodEndSupported($aPending)
    {
        $oProvider = $this->_oModule->getObjectProvider($aPending['provider'], $aPending['seller_id']);
        if($oProvider === false || !$oProvider->isActive())
            return false;

        return (bool)$oProvider->isCancelAtPeriodEndSupported();
    }

    /**
     * What the payment provider knows about a subscription.
     */
    protected function _getRemoteSubscription($aPending, $aSubscription)
    {
        $oProvider = $this->_oModule->getObjectProvider($aPending['provider'], $aPending['seller_id']);
        if($oProvider === false || !$oProvider->isActive())
            return [];

        $aData = $oProvider->getSubscription($aPending['id'], $aSubscription['customer_id'], $aSubscription['subscription_id']);

        return is_array($aData) ? $aData : [];
    }

    /**
     * The time the period a subscription was paid for ends at.
     */
    protected function _getPeriodEnd($aPending, $aSubscription)
    {
        $aData = $this->_getRemoteSubscription($aPending, $aSubscription);
        if(!empty($aData['cperiod_end']))
            return (int)$aData['cperiod_end'];

        return (int)$aSubscription['date_next'] > time() ? (int)$aSubscription['date_next'] : 0;
    }

    /**
     * The price of a day of an item, to tell an upgrade from a downgrade when the periods differ.
     */
    protected function _getDailyPrice($fPrice, $iPeriod, $sPeriodUnit)
    {
        $fDays = 1;
        switch($sPeriodUnit) {
            case BX_PAYMENT_SBS_PU_YEAR:
                $fDays = 365;
                break;

            case BX_PAYMENT_SBS_PU_MONTH:
                $fDays = 30;
                break;

            case BX_PAYMENT_SBS_PU_WEEK:
                $fDays = 7;
                break;

            case BX_PAYMENT_SBS_PU_HOUR:
                $fDays = 1 / 24;
                break;

            case BX_PAYMENT_SBS_PU_MINUTE:
                $fDays = 1 / 1440;
                break;
        }

        return (float)$fPrice / ($fDays * max(1, (int)$iPeriod));
    }

    /**
     * Tell the admins about a subscription which needs their attention: what happened is not
     * something the member can see or fix.
     *
     * @param array  $aPending the order of the subscription.
     * @param string $sReason  'reregister', 'duplicate', 'cancel' or 'gone'.
     */
    protected function _notifyAdmins($aPending, $sReason)
    {
        if(empty($aPending) || !is_array($aPending))
            return;

        if(!in_array($sReason, ['reregister', 'duplicate', 'cancel', 'gone']))
            $sReason = 'cancel';

        $aSubscription = $this->_oModule->_oDb->getSubscription(['type' => 'pending_id', 'pending_id' => $aPending['id']]);

        $sItems = '';
        $aCartInfo = $this->_oModule->getObjectCart()->getInfo(BX_PAYMENT_TYPE_RECURRING, (int)$aPending['client_id'], (int)$aPending['seller_id'], $aPending['items']);
        if(!empty($aCartInfo['items']) && is_array($aCartInfo['items']))
            foreach($aCartInfo['items'] as $aItem)
                $sItems .= ($sItems ? ', ' : '') . $aItem['title'];

        $oClient = BxDolProfile::getInstance((int)$aPending['client_id']);
        $oSeller = BxDolProfile::getInstance((int)$aPending['seller_id']);

        $aEtParams = [
            'subscription_id' => !empty($aSubscription['subscription_id']) ? $aSubscription['subscription_id'] : '',
            'order' => $aPending['order'],
            'client' => $oClient ? htmlspecialchars($oClient->getDisplayName(), ENT_QUOTES, 'UTF-8') : (int)$aPending['client_id'],
            'seller' => $oSeller ? htmlspecialchars($oSeller->getDisplayName(), ENT_QUOTES, 'UTF-8') : (int)$aPending['seller_id'],
            'items' => !empty($sItems) ? $sItems : $aPending['items'],
            'amount' => $aPending['amount'],
            'currency' => $aPending['currency'],
            'reason' => _t('_bx_payment_txt_subscription_attention_' . $sReason)
        ];

        $sTemplate = $this->_oModule->_oConfig->getPrefix('general') . 'subscription_attention';
        foreach($this->_oModule->_oDb->getAdminsIds() as $iAdminId)
            sendMailTemplate($sTemplate, 0, (int)$iAdminId, $aEtParams, BX_EMAIL_SYSTEM, true);
    }

    public function getPopupCancelSurvey($iId)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $oForm = $this->_getFormCancelSurvey($iId);
        $oForm->initChecker();
        if($oForm->isSubmittedAndValid()) {
            $aReasons = BxDolForm::getDataItems($CNF['OBJECT_FORM_PRELISTS_REASONS_CANCEL']);

            return [
                'code' => 0,
                'msg' => ($sOther = $oForm->getCleanValue('other')) ? $sOther : $aReasons[$oForm->getCleanValue('items')]
            ];
        }

        $sPopupId = $this->_oModule->_oConfig->getHtmlIds('subscription', 'popup_subscription_cancel_survay') . $iId;
        $sPopupContent = BxTemplFunctions::getInstance()->transBox($sPopupId, $this->_oModule->_oTemplate->parseHtmlByName('subscription_form.html', [
            'form_id' => $oForm->aFormAttrs['id'],
            'form' => $oForm->getCode(true)
        ]));

        return ['code' => 1, 'popup' => ['html' => $sPopupContent, 'options' => ['closeOnOuterClick' => false]]];
    }

    protected function _getBlock($sType)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $sMethod = 'displayBlockSbs' . bx_gen_method_name($sType);
        if(!$this->_oModule->_oTemplate->isMethodExists($sMethod))
            return $this->_bIsApi ? [] : [
                'content' => MsgBox(_t('_Empty'))
            ];

        $iUserId = $this->_oModule->getProfileId();
        if(empty($iUserId))
            return $this->_bIsApi ? [] : [
                'content' => MsgBox(_t($CNF['T']['ERR_REQUIRED_LOGIN']))
            ];

        $mixedBlockContent = $this->_oModule->_oTemplate->$sMethod($iUserId);

        if($this->_bIsApi)
            return !$mixedBlockContent ? [] : [
                bx_api_get_block('grid', $mixedBlockContent)
            ];

        $this->_oModule->setSiteSubmenu('menu_dashboard', 'system', 'dashboard-subscriptions');

        $sBlockSubmenu = $this->_oModule->_oConfig->getObject('menu_sbs_submenu');
        $oBlockSubmenu = BxDolMenu::getObjectInstance($sBlockSubmenu);
        if($oBlockSubmenu) 
            $oBlockSubmenu->setSelected($this->MODULE, 'sbs-' . str_replace('_', '-', $sType));     

        return [
            'content' => $mixedBlockContent,
            'menu' => $this->_oModule->_oConfig->getObject('menu_sbs_submenu')
        ];
    }

    private function _getInterval($iPeriod, $sPeriodUnit, $iTrial = 0)
    {
        if((int)$iTrial > 0)
            return 'P' . $iTrial . 'D';

        $sInterval = '';
        switch($sPeriodUnit) {
            case BX_PAYMENT_SBS_PU_YEAR:
                $sInterval = 'P' . $iPeriod . 'Y';
                break;

            case BX_PAYMENT_SBS_PU_MONTH:
                $sInterval = 'P' . $iPeriod . 'M';
                break;

            case BX_PAYMENT_SBS_PU_WEEK:
                $sInterval = 'P' . (7 * $iPeriod) . 'D';
                break;

            case BX_PAYMENT_SBS_PU_DAY:
                $sInterval = 'P' . $iPeriod . 'D';
                break;

            case BX_PAYMENT_SBS_PU_HOUR:
                $sInterval = 'PT' . $iPeriod . 'H';
                break;

            case BX_PAYMENT_SBS_PU_MINUTE:
                $sInterval = 'PT' . $iPeriod . 'I';
                break;
        }

        return $sInterval;
    }

    protected function _getFormCancelSurvey($iId)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        $sJsObject = $this->_oModule->_oConfig->getJsObject('subscription');

        $aReasons = BxDolForm::getDataItems($CNF['OBJECT_FORM_PRELISTS_REASONS_CANCEL']);
        
        $aForm = [
            'form_attrs' => [
                'id' => $this->_oModule->_oConfig->getHtmlIds('subscription', 'form_subscription_cancel_survay') . $iId,
                'action' => BX_DOL_URL_ROOT . $this->_oModule->_oConfig->getBaseUri() . 'subscription_cancel/' . $iId,
                'method' => BX_DOL_FORM_METHOD_DEFAULT,
                'onsubmit' => 'return ' . $sJsObject . '.onSubmitCancelationReason(this)'
            ],
            'params' => [
                'db' => [
                    'table' => '',
                    'key' => '',
                    'uri' => '',
                    'uri_title' => '',
                    'submit_name' => 'do_submit'
                ],
            ],
            'inputs' => [
                'items' => [
                    'type' => 'radio_set',
                    'name' => 'items',
                    'caption' => _t('_bx_payment_form_cs_input_items'),
                    'values' => $aReasons,
                    'value' => key($aReasons),
                    'required' => '1',
                    'attrs' => [
                        'onchange' => $sJsObject . '.onChangeCancelationReason(this)'
                    ],
                    'db' => [
                        'pass' => 'Xss',
                    ],
                    'checker' => [
                        'func' => 'Avail',
                        'params' => [],
                        'error' => _t('_bx_payment_form_input_err'),
                    ],
                ],
                'other' => [
                    'type' => 'text',
                    'name' => 'other',
                    'caption' => _t('_bx_payment_form_cs_input_other'),
                    'value' => '',
                    'required' => '1',
                    'tr_attrs' => [
                        'class' => 'bx-payment-cs-other bx-payment-cs-hidden'
                    ],
                    'db' => [
                        'pass' => 'Xss',
                    ],
                ],
                'controls' => [
                    'name' => 'controls',
                    'type' => 'input_set',
                    [
                        'type' => 'submit',
                        'name' => 'do_submit',
                        'value' => _t('_bx_payment_form_cs_input_submit'),
                    ], [
                        'type' => 'reset',
                        'name' => 'do_cancel',
                        'value' => _t('_bx_payment_form_cs_input_cancel'),
                        'attrs' => [
                            'onclick' => "$('.bx-popup-applied:visible').dolPopupHide()",
                            'class' => 'bx-def-margin-sec-left',
                        ],
                    ]
                ]
            ]
        ];

        return new BxTemplFormView($aForm);
    }
}

/** @} */
