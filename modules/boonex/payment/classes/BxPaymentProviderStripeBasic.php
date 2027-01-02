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

define('STRP_MODE_LIVE', 1);
define('STRP_MODE_TEST', 2);

class BxPaymentProviderStripeBasic extends BxBaseModPaymentProvider
{
    protected $_sFormDetails;
    protected $_sFormDisplayDetailsEdit;

    protected $_sFormCard;
    protected $_sFormDisplayCardAdd;

    protected $_iMode;
    protected $_bCheckAmount;
    protected $_bProrate;

    protected $_oCustomer;


    function __construct($aConfig)
    {
    	$this->MODULE = 'bx_payment';

        parent::__construct($aConfig);

        $this->_aSbsStatuses = array(
            'incomplete' => BX_PAYMENT_SBS_STATUS_UNPAID, 
            'incomplete_expired' => BX_PAYMENT_SBS_STATUS_UNPAID, 
            'trialing' => BX_PAYMENT_SBS_STATUS_TRIAL, 
            'active' => BX_PAYMENT_SBS_STATUS_ACTIVE, 
            'past_due' => BX_PAYMENT_SBS_STATUS_UNPAID,
            'unpaid' => BX_PAYMENT_SBS_STATUS_UNPAID,
            'canceled' => BX_PAYMENT_SBS_STATUS_CANCELED,
        );

        $this->_sFormDetails = 'bx_payment_form_strp_details';
        $this->_sFormDisplayDetailsEdit = 'bx_payment_form_strp_details_edit';

        $this->_sFormCard = 'bx_payment_form_strp_card';
        $this->_sFormDisplayCardAdd = 'bx_payment_form_strp_card_add';

        $this->_bProrate = false;

        $this->_aIncludeJs = array(
            'main.js',
        );

        $this->_aIncludeCss = array(
            'stripe.css'
        );

        $this->_oCustomer = null;

        \Stripe\Stripe::setApiKey($this->_getSecretKey());
    }

    public function initOptions($aOptions)
    {
    	parent::initOptions($aOptions);

    	$this->_iMode = (int)$this->getOption('mode');
    	$this->_bCheckAmount = $this->getOption('check_amount') == 'on';
    	$this->_bUseSsl = $this->getOption('ssl') == 'on';
    }

    public function addJsCss()
    {
    	if(!$this->isActive())
    		return;

        $this->_oModule->_oTemplate->addJs($this->_aIncludeJs);
        $this->_oModule->_oTemplate->addCss($this->_aIncludeCss);
    }

    public function getJsObject($aParams = array())
    {
        $sJsObject = $this->_oModule->_oConfig->getJsObject($this->_sName);
        if(isset($aParams['iModuleId'], $aParams['iSellerId'], $aParams['iItemId']))
            $sJsObject .= '_' . md5($aParams['iModuleId'] . '-' . $aParams['iSellerId'] . '-' . $aParams['iItemId']);
        
        return $sJsObject;
    }

    public function notify()
    {
        $iResult = $this->_processEvent();
        http_response_code($iResult);
    }

    public function getButtonSingle($iClientId, $iVendorId, $aParams = array())
    {
        $aItems = array();
        $aCartInfo = $this->_oModule->getObjectCart()->getInfo(BX_PAYMENT_TYPE_SINGLE, $iClientId, (int)$iVendorId, $aItems);
        if(empty($aCartInfo) || !is_array($aCartInfo))
            return '';

    	return $this->_getButton(BX_PAYMENT_TYPE_SINGLE, $iClientId, $iVendorId, array_merge($aParams, array(
            'sVendorName' => _t($this->_sLangsPrefix . 'txt_payment_to', $aCartInfo['vendor_name']),
            'sVendorCurrency' => $aCartInfo['vendor_currency_code'],
            'sVendorIcon' => $aCartInfo['vendor_avatar'],
    	)));
    }

    public function getButtonSingleJs($iClientId, $iVendorId, $aParams = array())
    {
        $aItems = array();
        $aCartInfo = $this->_oModule->getObjectCart()->getInfo(BX_PAYMENT_TYPE_SINGLE, $iClientId, (int)$iVendorId, $aItems);
        if(empty($aCartInfo) || !is_array($aCartInfo))
            return '';

    	return $this->_getButtonJs(BX_PAYMENT_TYPE_SINGLE, $iClientId, $iVendorId, array_merge($aParams, array(
            'sVendorName' => _t($this->_sLangsPrefix . 'txt_payment_to', $aCartInfo['vendor_name']),
            'sVendorCurrency' => $aCartInfo['vendor_currency_code'],
            'sVendorIcon' => $aCartInfo['vendor_avatar'],
    	)));
    }

    public function getButtonRecurring($iClientId, $iVendorId, $aParams = array())
    {
    	$aVendor = $this->_oModule->getVendorInfo((int)$iVendorId);

        return $this->_getButton(BX_PAYMENT_TYPE_RECURRING, $iClientId, $iVendorId, array_merge($aParams, array(
            'sVendorName' => _t($this->_sLangsPrefix . 'txt_payment_to', $aVendor['name']),
            'sVendorCurrency' => $aVendor['currency_code'],
            'sVendorIcon' => $aVendor['avatar'],
        )));
    }
    
    public function getButtonRecurringJs($iClientId, $iVendorId, $aParams = array())
    {
    	$aVendor = $this->_oModule->getVendorInfo((int)$iVendorId);

        return $this->_getButtonJs(BX_PAYMENT_TYPE_RECURRING, $iClientId, $iVendorId, array_merge($aParams, array(
            'sVendorName' => _t($this->_sLangsPrefix . 'txt_payment_to', $aVendor['name']),
            'sVendorCurrency' => $aVendor['currency_code'],
            'sVendorIcon' => $aVendor['avatar'],
        )));
    }

    public function getMenuItemsActionsRecurring($iClientId, $iVendorId, $aParams = array())
    {
        if($this->_bIsApi || empty($aParams['order']))
            return [];

        $sJsObject = $this->_oModule->_oConfig->getJsObject(BX_PAYMENT_ORDERS_TYPE_SUBSCRIPTION);

        $sPrefix = 'bx-payment-strp-';
        return array(
            array('id' => $sPrefix . 'details', 'name' => $sPrefix . 'details', 'class' => '', 'link' => 'javascript:void(0)', 'onclick' => "javascript:" . $sJsObject . ".getDetails(this, '" . $aParams['id'] . "')", 'target' => '_self', 'title' => _t('_bx_payment_strp_menu_item_title_details')),
            array('id' => $sPrefix . 'details_change', 'name' => $sPrefix . 'details_change', 'class' => '', 'link' => 'javascript:void(0)', 'onclick' => "javascript:" . $sJsObject . ".changeDetails(this, '" . $aParams['id'] . "')", 'target' => '_self', 'title' => _t('_bx_payment_strp_menu_item_title_details_change')),
            array('id' => $sPrefix . 'billing', 'name' => $sPrefix . 'billing', 'class' => '', 'link' => 'javascript:void(0)', 'onclick' => "javascript:" . $sJsObject . ".getBilling(this, '" . $aParams['id'] . "')", 'target' => '_self', 'title' => _t('_bx_payment_strp_menu_item_title_billing')),
            array('id' => $sPrefix . 'billing_change', 'name' => $sPrefix . 'billing_change', 'class' => '', 'link' => 'javascript:void(0)', 'onclick' => "javascript:" . $sJsObject . ".changeBilling(this, '" . $aParams['id'] . "')", 'target' => '_self', 'title' => _t('_bx_payment_strp_menu_item_title_billing_change')),
        );
    }

    public function getDetailsRecurring($iPendingId, $sCustomerId, $sSubscriptionId)
    {
        $oSubscription = $this->_retrieveSubscription($sCustomerId, $sSubscriptionId);
        if($oSubscription === false)
            return '';

        $aSubscription = $oSubscription->jsonSerialize();
        if(empty($aSubscription) || !is_array($aSubscription))
            return '';

        $sName = '';
        if(!empty($aSubscription['plan']['name']))
            $sName = $aSubscription['plan']['name'];
        else if(!empty($aSubscription['plan']['product'])){
            $oProduct = $this->_retrieveProduct($aSubscription['plan']['product']);
            if($oProduct !== false) 
                $sName = $oProduct->name;
        }

        $sNone = _t('_bx_payment_txt_none');
        return $this->_oModule->_oTemplate->parseHtmlByName('strp_details_recurring.html', array(
            'plan' => $sName,
            'cost' => _t('_bx_payment_strp_txt_cost_mask', (int)$aSubscription['plan']['amount'] / 100, $aSubscription['plan']['currency'], $aSubscription['plan']['interval']),
            'status' => $aSubscription['status'],
            'created' => bx_time_js($aSubscription['created'], BX_FORMAT_DATE_TIME, true),
            'started' => !empty($aSubscription['start']) ? bx_time_js($aSubscription['start'], BX_FORMAT_DATE_TIME, true) : $sNone,
            'trial_start' => !empty($aSubscription['trial_start']) ? bx_time_js($aSubscription['trial_start'], BX_FORMAT_DATE_TIME, true) : $sNone,
            'trial_end' => !empty($aSubscription['trial_end']) ? bx_time_js($aSubscription['trial_end'], BX_FORMAT_DATE_TIME, true) : $sNone,
            'cperiod_start' => ($iCperiodStart = $this->_getPeriod($aSubscription, 'current_period_start')) ? bx_time_js($iCperiodStart, BX_FORMAT_DATE_TIME, true) : $sNone,
            'cperiod_end' => ($iCperiodEnd = $this->_getPeriod($aSubscription, 'current_period_end')) ? bx_time_js($iCperiodEnd, BX_FORMAT_DATE_TIME, true) : $sNone,
        ));
    }

    public function changeDetailsRecurring($iPendingId, $sCustomerId, $sSubscriptionId)
    {
        $oForm = BxDolForm::getObjectInstance($this->_sFormDetails, $this->_sFormDisplayDetailsEdit, $this->_oModule->_oTemplate);
        $oForm->aFormAttrs['id'] = $this->_oModule->_oConfig->getHtmlIds('subscription', 'form_subscription_change_details');
        $oForm->aFormAttrs['action'] = BX_DOL_URL_ROOT . $this->_oModule->_oConfig->getBaseUri() . 'subscription_change_details/' . $iPendingId;

        $oForm->aInputs['item_id']['values'] = $this->_getDataChangeDetailsRecurring($iPendingId);

        $oForm->initChecker();
        if($oForm->isSubmittedAndValid()) {
            $aResultError = array('code' => 1, 'message' => _t('_bx_payment_strp_err_details_changed'));

            $aPending = $this->_oModule->_oDb->getOrderPending(array('type' => 'id', 'id' => $iPendingId));
            list($iVendorId, $iModuleId, $iItemId, $iItemCount) = $this->_oModule->_oConfig->descriptorS2A($aPending['items']);

            $aItem = $this->_oModule->callGetCartItem($iModuleId, array($oForm->getCleanValue('item_id'), $aPending['client_id']));
    		if(empty($aItem) || !is_array($aItem))
    			return $aResultError;

            $oSubscription = $this->_retrieveSubscription($sCustomerId, $sSubscriptionId);
            if($oSubscription === false)
                return $aResultError;

            $oSubscription->plan = $aItem['name'];
            $oSubscription->prorate = $this->_bProrate;
            $oSubscription = $oSubscription->save();
            if(strcmp($oSubscription->plan->id, $aItem['name']) !== 0)
                return $aResultError;

            $sItems = $this->_oModule->_oConfig->descriptorA2S(array($iVendorId, $iModuleId, $aItem['id'], $iItemCount));
            if(!$this->_oModule->_oDb->updateOrderPending($iPendingId, array('items' => $sItems)))
                return $aResultError;

            $this->_oModule->callReregisterSubscriptionItem($iModuleId, array($aPending['client_id'], $aPending['seller_id'], $iItemId, $aItem['id'], $aPending['order']));

            return array('code' => 0, 'message' => _t('_bx_payment_strp_msg_details_changed'));
        }

        return $this->_oModule->_oTemplate->parseHtmlByName('strp_details_change_recuring.html', array(
            'object' => $this->_oModule->_oConfig->getJsObject('subscription'),
            'form' => $oForm->getCode(),
            'form_id' => $oForm->aFormAttrs['id'],
        ));
    }

    public function getBillingRecurring($iPendingId, $sCustomerId, $sSubscriptionId)
    {
        $aCard = ['brand' => '', 'country' => '', 'funding' => '', 'last4' => '', 'exp_month' => '', 'exp_year' => '', 'cvc_check' => ''];

        $oCard = $this->_retrieveCard($sCustomerId);
        if($oCard === false && ($oSubscription = $this->_retrieveSubscription($sCustomerId, $sSubscriptionId)) !== false) {
            $sPaymentMethodId = $oSubscription->default_payment_method;
            if(!empty($sPaymentMethodId) && ($oPaymentMethod = $this->_retrievePaymentMethod($sPaymentMethodId)) !== false)
                $oCard = $oPaymentMethod->card;
        }

        if(!empty($oCard))
            $aCard = $oCard->jsonSerialize();

        return $this->_oModule->_oTemplate->parseHtmlByName('strp_billing_recurring.html', array(
            'brand' => $aCard['brand'],
            'origin' => $aCard['country'],
            'type' => $aCard['funding'],
            'number' => _t('_bx_payment_strp_txt_card_number_mask', $aCard['last4']),
            'expires' => _t('_bx_payment_strp_txt_card_expires_mask', $aCard['exp_month'], $aCard['exp_year']),
            'cvc' => _t(!empty($aCard['cvc_check']) && strcmp($aCard['cvc_check'], 'pass') === 0 ? '_bx_payment_strp_txt_card_cvc_passed' : '_bx_payment_txt_none'),
        ));
    }

    public function changeBillingRecurring($iPendingId, $sCustomerId, $sSubscriptionId)
    {
        $oForm = BxDolForm::getObjectInstance($this->_sFormCard, $this->_sFormDisplayCardAdd, $this->_oModule->_oTemplate);
        $oForm->aFormAttrs['id'] = $this->_oModule->_oConfig->getHtmlIds('subscription', 'form_subscription_change_billing');
        $oForm->aFormAttrs['action'] = BX_DOL_URL_ROOT . $this->_oModule->_oConfig->getBaseUri() . 'subscription_change_billing/' . $iPendingId;

        $oForm->initChecker();
        if($oForm->isSubmittedAndValid()) {
            $aResultError = array('code' => 1, 'message' => _t('_bx_payment_strp_err_billing_changed'));

            $aMatch = array();
            if(!preg_match('/^([0-9]{2})\D([0-9]{4})$/i', $oForm->getCleanValue('card_expire'), $aMatch))
                return $aResultError;

            list($iMonth, $iYear) = array_slice($aMatch, 1);

        	$aToken = $this->_createToken(array(
                'number' => $oForm->getCleanValue('card_number'),
                'exp_month' => $iMonth,
                'exp_year' => $iYear,
                'cvc' => $oForm->getCleanValue('card_cvv')
            ));
            if(empty($aToken) || !is_array($aToken))
                return $aResultError;

            $aCard = $this->_createCard(BX_PAYMENT_TYPE_RECURRING, $sCustomerId, $aToken['id']);
            if(empty($aCard) || !is_array($aCard))
                return $aResultError;

            $oCustomer = $this->_retrieveCustomer(BX_PAYMENT_TYPE_RECURRING, $sCustomerId);
            if($oCustomer === false)
                return $aResultError;

            $oCustomer->default_source = $aCard['id'];
            $oCustomer->save();

            return array('code' => 0, 'message' => _t('_bx_payment_strp_msg_billing_changed'));
        }

        return $this->_oModule->_oTemplate->parseHtmlByName('strp_billing_change_recuring.html', array(
            'object' => $this->_oModule->_oConfig->getJsObject('subscription'),
            'form' => $oForm->getCode(),
            'form_id' => $oForm->aFormAttrs['id'],
        ));
    }

    public function cancelRecurring($iPendingId, $sCustomerId, $sSubscriptionId, $bAtPeriodEnd = false)
    {
        $oSubscription = $this->_cancelSubscription($sCustomerId, $sSubscriptionId, $bAtPeriodEnd);
        if($oSubscription === false)
            return false;

        return true;
    }

    public function getSubscription($iPendingId, $sCustomerId, $sSubscriptionId)
    {
        $oSubscription = $this->_retrieveSubscription($sCustomerId, $sSubscriptionId);
        if($oSubscription === false)
            return array();

        $aSubscription = $oSubscription->jsonSerialize();
        if(empty($aSubscription) || !is_array($aSubscription))
            return array();

        return array(
            // The general status also groups pending retries and incomplete checkouts under unpaid.
            'payment_unpaid' => ($aSubscription['status'] ?? '') === 'unpaid',
            'status' => $this->getSubscriptionStatus($aSubscription['status'] ?? ''),
            'created' => $aSubscription['created'],
            'started' => !empty($aSubscription['start']) ? $aSubscription['start'] : 0,
            'trial_start' => !empty($aSubscription['trial_start']) ? $aSubscription['trial_start'] : 0,
            'trial_end' => !empty($aSubscription['trial_end']) ? $aSubscription['trial_end'] : 0,
            'cperiod_start' => $this->_getPeriod($aSubscription, 'current_period_start'),
            'cperiod_end' => $this->_getPeriod($aSubscription, 'current_period_end'),
        );
    }

    /**
     * The start or the end of the period a subscription is paid for. Newer API versions keep them
     * on the subscription's items only, so they are read from there when the subscription has none.
     */
    protected function _getPeriod($aSubscription, $sKey)
    {
        if(!empty($aSubscription[$sKey]))
            return (int)$aSubscription[$sKey];

        if(empty($aSubscription['items']['data']) || !is_array($aSubscription['items']['data']))
            return 0;

        $iResult = 0;
        foreach($aSubscription['items']['data'] as $aItem)
            if(!empty($aItem[$sKey]))
                $iResult = max($iResult, (int)$aItem[$sKey]);

        return $iResult;
    }

    protected function _getPublicKey()
    {
        return $this->_iMode == STRP_MODE_LIVE ? $this->getOption('live_pub_key') : $this->getOption('test_pub_key');
    }

    protected function _getSecretKey()
    {
        return $this->_iMode == STRP_MODE_LIVE ? $this->getOption('live_sec_key') : $this->getOption('test_sec_key');
    }

    protected function _retrieveCustomer($sType, $sId)
    {
        $oCustomer = null;
        
        /**
         * @hooks
         * @hookdef hook-bx_payment-stripe_retrieve_customer 'bx_payment', 'stripe_retrieve_customer' - hook to override customer data retrieved from payment provider
         * - $unit_name - equals `bx_payment`
         * - $action - equals `stripe_retrieve_customer`
         * - $object_id - not used
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `type` - [string] payment type: single or recurring
         *      - `customer_id` - [string] by ref, unique customer id, can be overridden in hook processing
         *      - `customer_object` - [object] by ref, an instance of customer, redurned by payment provider, can be overridden in hook processing
         * @hook @ref hook-bx_payment-stripe_retrieve_customer
         */
        bx_alert($this->_oModule->_oConfig->getName(), $this->_sName . '_retrieve_customer', 0, false, [
            'type' => $sType,

            'customer_id' => &$sId,
            'customer_object' => &$oCustomer,

            'customer_id_ref' => &$sId,
            'customer_object_ref' => &$oCustomer,
        ]);

        try {
            if(empty($oCustomer))
                $oCustomer = \Stripe\Customer::retrieve($sId);
        }
        catch (Exception $oException) {
            return $this->_processException('Retrieve Customer Error: ', $oException);
        }

        return $oCustomer;
    }

    protected function _retrieveCharge($sId)
    {
        $oCharge = null;
        
        /**
         * @hooks
         * @hookdef hook-bx_payment-stripe_retrieve_charge 'bx_payment', 'stripe_retrieve_charge' - hook to override charge data retrieved from payment provider
         * - $unit_name - equals `bx_payment`
         * - $action - equals `stripe_retrieve_charge`
         * - $object_id - not used
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `type` - [string] payment type: single or recurring
         *      - `charge_id` - [string] by ref, unique charge id, can be overridden in hook processing
         *      - `charge_object` - [object] by ref, an instance of charge, redurned by payment provider, can be overridden in hook processing
         * @hook @ref hook-bx_payment-stripe_retrieve_charge
         */
        /**
         * @hooks
         * @hookdef hook-bx_payment-stripe_v3_retrieve_charge 'bx_payment', 'stripe_v3_retrieve_charge' - hook to override charge data retrieved from payment provider
         * It's equivalent to @ref hook-bx_payment-stripe_retrieve_charge
         * @hook @ref hook-bx_payment-stripe_v3_retrieve_charge
         */
        bx_alert($this->_oModule->_oConfig->getName(), $this->_sName . '_retrieve_charge', 0, false, [
            'charge_id' => &$sId,
            'charge_object' => &$oCharge,

            'charge_id_ref' => &$sId,
            'charge_object_ref' => &$oCharge,
        ]);

        try {
            if(empty($oCharge))
                $oCharge = \Stripe\Charge::retrieve($sId);
        }
        catch (Exception $oException) {
            return $this->_processException('Retrieve Charge Error: ', $oException);
        }

        return $oCharge;
    }

    protected function _retrieveSubscription($sCustomerId, $sSubscriptionId)
    {
        try {
            $oCustomer = $this->_retrieveCustomer(BX_PAYMENT_TYPE_RECURRING, $sCustomerId);
            $oSubscription = \Stripe\Subscription::retrieve($sSubscriptionId);
        }
        catch (Exception $oException) {
            return $this->_processException('Retrieve Subscription Error: ', $oException);
        }

        return $oSubscription;
    }

    protected function _cancelSubscription($sCustomerId, $sSubscriptionId, $bAtPeriodEnd = false)
    {
        try {
            $oSubscription = $this->_retrieveSubscription($sCustomerId, $sSubscriptionId);
            if($bAtPeriodEnd)
                $oSubscription = \Stripe\Subscription::update($sSubscriptionId, array('cancel_at_period_end' => true));
            else
                $oSubscription = $oSubscription->cancel();
        }
        catch (Exception $oException) {
                return $this->_processException('Cancel Subscription Error: ', $oException);
        }

        /**
         * @hooks
         * @hookdef hook-bx_payment-stripe_cancel_subscription 'bx_payment', 'stripe_cancel_subscription' - hook after a subscription was canceled
         * - $unit_name - equals `bx_payment`
         * - $action - equals `stripe_cancel_subscription`
         * - $object_id - not used
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `subscription_id` - [string] unique subscription id
         *      - `subscription_object` - [object] an instance of subscription, redurned by payment provider
         * @hook @ref hook-bx_payment-stripe_cancel_subscription
         */
        /**
         * @hooks
         * @hookdef hook-bx_payment-stripe_v3_cancel_subscription 'bx_payment', 'stripe_v3_cancel_subscription' - hook after a subscription was canceled
         * It's equivalent to @ref hook-bx_payment-stripe_cancel_subscription
         * @hook @ref hook-bx_payment-stripe_v3_cancel_subscription
         */
        bx_alert($this->_oModule->_oConfig->getName(), $this->_sName . '_cancel_subscription', 0, false, [
            'subscription_id' => $sSubscriptionId,
            'subscription_object' => &$oSubscription
        ]);

        return $oSubscription;
    }

    protected function _retrievePaymentMethod($sPaymentMethodId)
    {
        return false;
    }

    protected function _retrieveProduct($sId)
    {
        $oProduct = null;

        /**
         * @hooks
         * @hookdef hook-bx_payment-stripe_retrieve_product 'bx_payment', 'stripe_retrieve_product' - hook to override product data retrieved from payment provider
         * - $unit_name - equals `bx_payment`
         * - $action - equals `stripe_retrieve_product`
         * - $object_id - not used
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `product_id` - [string] by ref, unique product id, can be overridden in hook processing
         *      - `product_object` - [object] by ref, an instance of product, redurned by payment provider, can be overridden in hook processing
         * @hook @ref hook-bx_payment-stripe_retrieve_product
         */
        /**
         * @hooks
         * @hookdef hook-bx_payment-stripe_v3_retrieve_product 'bx_payment', 'stripe_v3_retrieve_product' - hook to override product data retrieved from payment provider
         * It's equivalent to @ref hook-bx_payment-stripe_retrieve_product
         * @hook @ref hook-bx_payment-stripe_v3_retrieve_product
         */
        bx_alert($this->_oModule->_oConfig->getName(), $this->_sName . '_retrieve_product', 0, false, [
            'product_id' => &$sId,
            'product_object' => &$oProduct
        ]);

        if(!empty($oProduct))
            return $oProduct;

        try {
            $oProduct = \Stripe\Product::retrieve($sId);
        }
        catch (Exception $oException) {
            return $this->_processException('Retrieve Product Error: ', $oException);
        }

        return $oProduct;
    }

    protected function _listPlans($iLimit = 100)
    {
        if($iLimit <= 0)
            $iLimit = 1;
        if($iLimit > 100)
            $iLimit = 100;

        try {
            $oPlans = \Stripe\Plan::all(array('limit' => $iLimit));
        }
        catch (Exception $oException) {
            return $this->_processException('List Plans Error: ', $oException);
        }

        return $oPlans;
    }

    protected function _retrieveEvent($sId) {
        try {
            $oEvent = \Stripe\Event::retrieve($sId);
        }
        catch (Exception $oException) {
            return $this->_processException('Retrieve Event Error: ', $oException);
        }

        return $oEvent;
    }

    protected function _processEvent()
    {
        $sInput = @file_get_contents("php://input");
        $aEvent = json_decode($sInput, true);
        if(empty($aEvent) || !is_array($aEvent)) 
            return 404;

        return $this->_dispatchEvent($aEvent);
    }

    protected function _dispatchEvent($aEvent)
    {
        $sType = $aEvent['type'] ?? '';
        if (!in_array($sType, ['invoice.payment_succeeded', 'charge.refunded', 'customer.subscription.deleted', 'customer.subscription.updated'], true))
            return 200;

        $this->log('Webhooks: ' . (!empty($sType) ? $sType : ''), '', BX_LOG_INFO);
        if ($sType !== 'customer.subscription.updated')
            $this->log($aEvent, '', BX_LOG_INFO);

        $sMethod = '_processEvent' . bx_gen_method_name($sType, array('.', '_', '-'));
    	if(!method_exists($this, $sMethod))
            return 200;

    	return $this->$sMethod($aEvent) ? 200 : 403;
    }

    protected function _processEventInvoicePaymentSucceeded(&$aEvent)
    {
        /*
         * Only the invoice of a new billing period renews a subscription. An invoice for a change of
         * the subscription (an upgrade) is paid at the moment of the change and must not prolong the
         * subscription or register a payment, and neither must any other invoice a member pays by hand.
         * The first invoice of a subscription is registered when its checkout is finalized; it is
         * handled here only while the checkout hasn't registered it yet (the payment came before the
         * member returned from the payment provider).
         */
        $sBillingReason = (string)($aEvent['data']['object']['billing_reason'] ?? '');
        $bFirstInvoice = $sBillingReason != 'subscription_cycle';
        if($bFirstInvoice && $sBillingReason != 'subscription_create')
            return true;

        $mixedResult = $this->_getDataInvoicePaymentSucceeded($aEvent);
        if($mixedResult === false)
            return false;

        list($mixedPending, $aPaid) = $mixedResult;
        if(empty($mixedPending) || empty($aPaid))
            return false;

        if(is_string($mixedPending))
            return $this->_oModule->_oDb->insertStrpPaymentPending($mixedPending, $aPaid['amount'], $aPaid['currency']);

        if($bFirstInvoice && (int)$mixedPending['processed'] != 0)
            return true;

        if($this->_bCheckAmount && ((float)$mixedPending['amount'] != $aPaid['amount'] || strcasecmp($this->_oModule->_oConfig->getDefaultCurrencyCode(), $aPaid['currency']) !== 0))
            return false;

        if($mixedPending['type'] == BX_PAYMENT_TYPE_RECURRING)
            $this->_oModule->getObjectSubscriptions()->prolong($mixedPending);

        return $this->_oModule->registerPayment($mixedPending, $aPaid);
    }

    protected function _processEventChargeRefunded(&$aEvent)
    {
        $mixedResult = $this->_getData($aEvent);
        if($mixedResult === false)
            return false;

        list($aPending) = $mixedResult;
        if(empty($aPending) || !is_array($aPending))
            return false;

        return $this->_oModule->refundPayment($aPending);
    }

    /**
     * Stripe can deliver updates out of order. Use the verified event to identify the
     * change, then read the current renewal choice. Only invoices grant paid time.
     */
    protected function _processEventCustomerSubscriptionUpdated(&$aEvent)
    {
        $sEvent = $aEvent['id'] ?? '';
        if (!is_string($sEvent) || !preg_match('/\Aevt_[A-Za-z0-9_]+\z/', $sEvent))
            return false;

        $oEvent = $this->_retrieveEvent($sEvent);
        if (!$oEvent || ($oEvent->id ?? '') !== $sEvent || ($oEvent->type ?? '') !== 'customer.subscription.updated'
            || ($oEvent->livemode ?? null) !== ($this->_iMode == STRP_MODE_LIVE))
            return false;

        $oData = $oEvent->data ?? null;
        if (($oData->object->object ?? '') !== 'subscription')
            return false;
        $sSubscription = $oData->object->id ?? '';
        $sCustomer = $oData->object->customer ?? '';
        if (!is_string($sSubscription) || $sSubscription === '' || !is_string($sCustomer) || $sCustomer === '')
            return false;

        // A single update can report both nonpayment and a change to automatic renewal.
        if (($oData->object->status ?? '') === 'unpaid' && !$this->checkUnpaidSubscription($sSubscription, $sCustomer))
            return false;
        if (!isset($oData->previous_attributes->cancel_at_period_end))
            return true;

        $oDb = $this->_oModule->_oDb;
        $aLocal = $oDb->getRenewalSubscription($this->_iVendor, $this->_sName, $sCustomer, $sSubscription);
        if (!$aLocal || !in_array($aLocal['status'], [BX_PAYMENT_SBS_STATUS_ACTIVE, BX_PAYMENT_SBS_STATUS_TRIAL, BX_PAYMENT_SBS_STATUS_CANCELED], true))
            return true;

        $oSubscription = $this->_retrieveSubscription($sCustomer, $sSubscription);
        if (!$oSubscription || ($oSubscription->id ?? '') !== $sSubscription || ($oSubscription->customer ?? '') !== $sCustomer
            || !is_bool($oSubscription->cancel_at_period_end ?? null))
            return false;

        $sStatus = $this->getSubscriptionStatus($oSubscription->status ?? '');
        if (!in_array($sStatus, [BX_PAYMENT_SBS_STATUS_ACTIVE, BX_PAYMENT_SBS_STATUS_TRIAL], true))
            return true;

        // A scheduled stop stays in the live table. The deletion event handles final cancellation.
        if ($oSubscription->cancel_at_period_end)
            $sStatus = BX_PAYMENT_SBS_STATUS_CANCELED;
        elseif ($aLocal['status'] !== BX_PAYMENT_SBS_STATUS_CANCELED || !empty($oSubscription->cancel_at))
            return true;

        if ($aLocal['status'] === $sStatus)
            return true;

        if ($oDb->updateRenewalStatus($aLocal, $sStatus))
            return true;

        // Two identical deliveries can race. A failed write needs a retry unless the
        // subscription has already reached the requested state or has ended.
        $aCurrent = $oDb->getRenewalSubscription($this->_iVendor, $this->_sName, $sCustomer, $sSubscription);
        return !$aCurrent || $aCurrent['status'] === $sStatus;
    }

    protected function _processEventCustomerSubscriptionDeleted(&$aEvent)
    {
        $oEvent = $this->_retrieveEvent($aEvent['id']);
        if (empty($oEvent) || ($oEvent->type ?? '') !== 'customer.subscription.deleted')
            return false;

        /*
         * The object of the event is the subscription itself, it has no 'subscription' field.
         */
        $sSubscriptionId = (string)($oEvent->data->object->id ?? '');
        if(empty($sSubscriptionId))
            return true;

        $aPending = $this->_oModule->_oDb->getOrderPending(array('type' => 'order', 'order' => $sSubscriptionId));
        if(empty($aPending) || !is_array($aPending) || !$this->_oModule->_oDb->isSubscriptionByPending($aPending['id']))
            return true;

        return $this->_oModule->getObjectSubscriptions()->cancelLocal($aPending);
    }

    protected function _processException($sMessage, &$oException)
    {
        $aError = $oException->getJsonBody();

        $sMessage = $aError['error']['message'];
        if(empty($sMessage))
            $sMessage = $oException->getMessage();

        $this->log($sMessage . $aError['error']['message'], '', BX_LOG_ERR);
        $this->log($aError, '', BX_LOG_ERR);

        return false;
    }

    protected function _getData(&$aEvent, $bRetrieve = true)
    {
        if($bRetrieve)
            $oEvent = $this->_retrieveEvent($aEvent['id']);
        else 
            $oEvent = \Stripe\Util\Util::convertToStripeObject($aEvent, array());

        if(empty($oEvent))
            return false;

        $aPending = $this->_oModule->_oDb->getOrderPending(array('type' => 'order', 'order' => $oEvent->data->object->subscription));
        $oCharge = $this->_retrieveCharge($oEvent->data->object->charge);

        return array($aPending, $oCharge);
    }

    protected function _getDataInvoicePaymentSucceeded(&$aEvent, $bRetrieve = true)
    {
        if($bRetrieve)
            $oEvent = $this->_retrieveEvent($aEvent['id']);
        else 
            $oEvent = \Stripe\Util\Util::convertToStripeObject($aEvent, array());

        if(empty($oEvent))
            return false;

        /**
         * Note. $oEvent->data->object->subscription and $oEvent->data->object->charge 
         * are checked for backward compatibility.
         */
        $sSubscriptionId = '';
        if(!empty($oEvent->data->object->subscription))
            $sSubscriptionId = $oEvent->data->object->subscription;
        else if(!empty($oEvent->data->object->parent) && $oEvent->data->object->parent->type == 'subscription_details')
            $sSubscriptionId = $oEvent->data->object->parent->subscription_details->subscription;
        if(!$sSubscriptionId)
            return false;

        $aPending = $this->_oModule->_oDb->getOrderPending(['type' => 'order', 'order' => $sSubscriptionId]);

        $aPaid = ['amount' => false, 'currency' => ''];
        if(($sCharge = $oEvent->data->object->charge ?? '') && ($oCharge = $this->_retrieveCharge($sCharge)))
            $aPaid = [
                'amount' => $oCharge->amount ?? false,
                'currency' => $oCharge->currency ?? ''
            ];
        else 
            $aPaid = [
                'amount' => $oEvent->data->object->amount_paid ?? false,
                'currency' => $oEvent->data->object->currency ?? ''
            ];

        if($aPaid['amount'] !== false)
            $aPaid['amount'] = (float)$aPaid['amount'] / 100;
        if($aPaid['currency'] !== '')
            $aPaid['currency'] = strtoupper($aPaid['currency']);

        return [!empty($aPending) && is_array($aPending) ? $aPending : $sSubscriptionId, $aPaid];
    }

    protected function _getDataChangeDetailsRecurring($iPendingId)
    {
        $aResult = array();

        $aPending = $this->_oModule->_oDb->getOrderPending(array('type' => 'id', 'id' => $iPendingId));
        list($iVendorId, $iModuleId, $iItemId) = $this->_oModule->_oConfig->descriptorS2A($aPending['items']);
        if(empty($iModuleId) || empty($iVendorId) || (int)$iVendorId != (int)$aPending['seller_id'])
            return $aResult;

        $aItems = $this->_oModule->callGetCartItems((int)$iModuleId, array($iVendorId));
        if(empty($aItems) || !is_array($aItems))
            return $aResult;

        $oPlans = $this->_listPlans();
        if($oPlans === false)
            return $aResult;

        $aPlans = $oPlans->jsonSerialize();
        if(empty($aPlans) || !is_array($aPlans) || empty($aPlans['data']) || !is_array($aPlans['data']))
            return $aResult;

        $aPlans = $aPlans['data'];

        $aPlanNames = array();
        foreach($aPlans as $aPlan)
            $aPlanNames[] = $aPlan['id'];
        if(empty($aPlanNames) || !is_array($aPlanNames))
            return $aResult;

        foreach($aItems as $aItem) {
            $fPrice = $this->_oModule->_oConfig->getPrice(BX_PAYMENT_TYPE_RECURRING, $aItem);
            if($fPrice == 0 || (int)$aItem['id'] == (int)$iItemId || !in_array($aItem['name'], $aPlanNames))
                continue;

            $aResult[] = array('key' => $aItem['id'], 'value' => $aItem['title']);
        }

        return $aResult;
    }

    protected function _getButton($sType, $iClientId, $iVendorId, $aParams = array())
    {
        list($sJsCode, $sJsMethod) = $this->_getButtonJs($sType, $iClientId, $iVendorId, $aParams);

    	return $this->_oModule->_oTemplate->parseHtmlByName('strp_button_' . $sType . '.html', array(
            'type' => $sType,
            'caption' => _t($this->_sLangsPrefix . 'strp_txt_checkout_with_' . $sType, $this->_sCaption),  
            'onclick' => $sJsMethod,
            'js_object' => $this->_oModule->_oConfig->getJsObject($this->_sName),
            'js_code' => $sJsCode,
    	));
    }
}

/** @} */
