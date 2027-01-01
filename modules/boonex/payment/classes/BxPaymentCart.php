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

class BxPaymentCart extends BxBaseModPaymentCart
{
    function __construct()
    {
    	$this->MODULE = 'bx_payment';

    	parent::__construct();
    }

    // Include separate lines with add-ons and any changes from before_add_to_cart.
    protected function _withinQuantityLimit($sItems, $sKey, $iMax)
    {
        $oConfig = $this->_oModule->_oConfig;
        $iTotal = 0;
        foreach ($oConfig->descriptorsM2A($sItems, true) as $sLine) {
            $aParts = $oConfig->descriptorS2A($sLine);
            if ($oConfig->descriptorA2S(array_slice($aParts, 0, 3)) !== $sKey)
                continue;

            $iCount = filter_var($aParts[3] ?? null, FILTER_VALIDATE_INT);
            if ($iCount < 1 || $iCount > $iMax - $iTotal)
                return false;
            $iTotal += $iCount;
        }
        return $iTotal > 0;
    }

    /*
     * Service methods
     */
    
    public function serviceGetAddToCartQuantityJs($iVendorId, $mixedModuleId, $iItemId, $iMax = 1)
    {
        $iModuleId = $this->_oModule->_oConfig->getModuleId($mixedModuleId);
        if (!$iModuleId)
            return [];

        $oTemplate = $this->_oModule->_oTemplate;
        $oTemplate->addJsTranslation(['_bx_payment_grid_column_title_crt_quantity', '_bx_payment_err_wrong_quantity']);
        return [
            $oTemplate->displayCartJs(BX_PAYMENT_TYPE_SINGLE, $iVendorId),
            $oTemplate->parseHtmlByName('choose_cart_quantity_js.html', [
                'js_object' => $this->_oModule->_oConfig->getJsObject('cart'),
                'vendor_id' => (int)$iVendorId,
                'module_id' => (int)$iModuleId,
                'item_id' => (int)$iItemId,
                'maximum' => max(1, min(BX_DOL_INT_MAX, (int)$iMax))
            ])
        ];
    }

    /**
     * @page service Service Calls
     * @section bx_payment Payment
     * @subsection bx_payment-page_blocks Page Blocks
     * @subsubsection bx_payment-get_block_carts get_block_carts
     * 
     * @code bx_srv('bx_payment', 'get_block_carts', [...], 'Cart'); @endcode
     * 
     * Get page block with shopping carts by vendors.
     *
     * @return an array describing a block to display on the site or an empty string if something is wrong. All necessary CSS and JS files are automatically added to the HEAD section of the site HTML.
     * 
     * @see BxPaymentCart::serviceGetBlockCarts
     */
    /** 
     * @ref bx_payment-get_block_carts "get_block_carts"
     */
    public function serviceGetBlockCarts()
    {
    	$CNF = &$this->_oModule->_oConfig->CNF;

        $iUserId = $this->_oModule->getProfileId();
        if(empty($iUserId))
            return MsgBox(_t($CNF['T']['ERR_REQUIRED_LOGIN']));

        if($this->_oModule->_oConfig->isSingleSeller())
            return MsgBox(_t($CNF['T']['MSG_SINGLE_SELLER_MODE'], $this->serviceGetCartUrl()));

    	if(bx_get('seller_id') !== false)
            return '';

        $mixedContent = $this->_oModule->_oTemplate->displayBlockCarts($iUserId);

        if($this->_bIsApi)
            return [
                bx_api_get_block('grid', $mixedContent)
            ];

        return [
            'content' => $mixedContent
        ];
    }

    /**
     * @page service Service Calls
     * @section bx_payment Payment
     * @subsection bx_payment-page_blocks Page Blocks
     * @subsubsection bx_payment-get_block_cart get_block_cart
     * 
     * @code bx_srv('bx_payment', 'get_block_cart', [...], 'Cart'); @endcode
     * 
     * Get page block with content of selected shopping cart.
     *
     * @return an array describing a block to display on the site or an empty string if something is wrong. All necessary CSS and JS files are automatically added to the HEAD section of the site HTML.
     * 
     * @see BxPaymentCart::serviceGetBlockCart
     */
    /** 
     * @ref bx_payment-get_block_cart "get_block_cart"
     */
    public function serviceGetBlockCart()
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        if(!$this->_bSingleSeller && bx_get('seller_id') === false) {
            return $this->_bIsApi ? [
                'title' => _t('_bx_payment_page_block_title_carts'),
                'content' => [bx_api_get_msg('_Empty')]
            ] : '';
        }

    	$iUserId = $this->_oModule->getProfileId();
        if(empty($iUserId))
            return $this->_bIsApi ? [bx_api_get_msg(_t($CNF['T']['ERR_REQUIRED_LOGIN']))] : [
            	'content' => MsgBox(_t($CNF['T']['ERR_REQUIRED_LOGIN']))
            ];

    	$iSellerId = !$this->_bSingleSeller ? bx_process_input(bx_get('seller_id'), BX_DATA_INT) : $this->_oModule->_oConfig->getSiteAdmin();
    	if(empty($iSellerId))
            return $this->_bIsApi ? [bx_api_get_msg(_t($CNF['T']['ERR_UNKNOWN_VENDOR']))] : [
                'content' => MsgBox(_t($CNF['T']['ERR_UNKNOWN_VENDOR']))
            ];

        $aSeller = $this->_oModule->getProfileInfo($iSellerId);

        $sTitle = _t($CNF['T']['BLOCK_TITLE_CART'], $aSeller['name']);
        $mixedContent = $this->_oModule->_oTemplate->displayBlockCart($iUserId, $iSellerId);

        if($this->_bIsApi)
            return [
                'title' => $sTitle,
                'content' => [bx_api_get_block('grid', $mixedContent)]
            ];

        return [
            'title' => $sTitle,
            'content' => $mixedContent
        ];
    }

    /**
     * @page service Service Calls
     * @section bx_payment Payment
     * @subsection bx_payment-page_blocks Page Blocks
     * @subsubsection bx_payment-get_block_cart_history get_block_cart_history
     * 
     * @code bx_srv('bx_payment', 'get_block_cart_history', [...], 'Cart'); @endcode
     * 
     * Get page block with shopping cart history.
     *
     * @return an array describing a block to display on the site or an empty string if something is wrong. All necessary CSS and JS files are automatically added to the HEAD section of the site HTML.
     * 
     * @see BxPaymentCart::serviceGetBlockCartHistory
     */
    /** 
     * @ref bx_payment-get_block_cart_history "get_block_cart_history"
     */
    public function serviceGetBlockCartHistory()
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $iSellerId = bx_get('vendor') !== false ? (int)bx_get('vendor') : 0;
        $iUserId = $this->_oModule->getProfileId();
        if(empty($iUserId))
            return $this->_bIsApi ? [] : [
                'content' => MsgBox(_t($CNF['T']['ERR_REQUIRED_LOGIN']))
            ];

        $mixedBlockContent = $this->_oModule->_oTemplate->displayBlockHistory($iUserId, $iSellerId);

        if($this->_bIsApi)
            return !$mixedBlockContent ? [] : [
                bx_api_get_block('grid', $mixedBlockContent)
            ];

        return [
            'content' => $mixedBlockContent,
        ];
    }

    /**
     * @page service Service Calls
     * @section bx_payment Payment
     * @subsection bx_payment-purchase_processing Purchase Processing
     * @subsubsection bx_payment-add_to_cart add_to_cart
     * 
     * @code bx_srv('bx_payment', 'add_to_cart', [...], 'Cart'); @endcode
     * 
     * Add an item described with method's params to shopping cart.
     *
     * @param $iSellerId integer value with seller ID.
     * @param $mixedModuleId mixed value (ID, Name or URI) determining a module from which the action was initiated.
     * @param $iItemId integer value with item ID.
     * @param $iItemCount integer value with a number of items for purchasing.
     * @param $aCustom array with custom data.
     * @return an array with special format which describes the result of operation.
     * 
     * @see BxPaymentCart::serviceAddToCart
     */
    /** 
     * @ref bx_payment-add_to_cart "add_to_cart"
     */
    public function serviceAddToCart($iSellerId, $mixedModuleId, $iItemId, $iItemCount, $aCustom = array())
    {
    	$CNF = &$this->_oModule->_oConfig->CNF;

    	$iModuleId = $this->_oModule->_oConfig->getModuleId($mixedModuleId);
    	$iClientId = $this->_oModule->getProfileId();

    	$mixedResult = $this->_oModule->checkData($iClientId, $iSellerId, $iModuleId, $iItemId, $iItemCount, $aCustom);
    	if($mixedResult !== true)
    		return $mixedResult;

        $aSellerProviders = $this->_oModule->_oDb->getVendorInfoProvidersSingle($iSellerId);
        if(empty($aSellerProviders))
            return array('code' => 5, 'message' => _t($CNF['T']['ERR_NOT_ACCEPT_PAYMENTS']));

        $aCart = $this->_oModule->_oDb->getCartContent($iClientId);
        $sCartItems = !empty($aCart['items']) ? $aCart['items'] : '';

        $sCartItemsResult = false;
        $this->_oModule->alert('before_add_to_cart', 0, $iClientId, [
            'client_id' => $iClientId,
            'seller_id' => $iSellerId, 
            'module_id' => $iModuleId,
            'item_id' => $iItemId,
            'item_count' => $iItemCount,

            'cart' => &$aCart,
            'cart_items' => &$sCartItems,

            'cart_ref' => &$aCart,
            'cart_items_ref' => &$sCartItems,

            'override_result' => &$sCartItemsResult,
        ]);
        $bCheckLimit = $sCartItemsResult !== false || $iItemCount > 0;

        $oConfig = $this->_oModule->_oConfig;
        $sCiDsc = $oConfig->descriptorA2S([$iSellerId, $iModuleId, $iItemId]);
        if ($sCartItemsResult === false) {
            $sCartItemsResult = $this->_changeQuantity($sCartItems, $sCiDsc, $iItemCount);
            if ($sCartItemsResult === false)
                return ['code' => 1, 'message' => _t($CNF['T']['ERR_WRONG_DATA'])];
        }

        $aCartCustom = $aCart['customs'];
        if(!empty($aCustom) && is_array($aCustom))
            $aCartCustom[$sCiDsc] = !empty($aCartCustom[$sCiDsc]) && is_array($aCartCustom[$sCiDsc]) ? array_merge($aCartCustom[$sCiDsc], $aCustom) : $aCustom;

        // A lower Studio limit must not prevent reducing an existing quantity.
        if ($bCheckLimit) {
            $aProduct = $this->_oModule->callGetCartItem($iModuleId, [$iItemId, $iClientId, $aCustom]);
            if (isset($aProduct['quantity_max_single']) && !$this->_withinQuantityLimit($sCartItemsResult, $sCiDsc, $aProduct['quantity_max_single']))
                return ['code' => 1, 'message' => _t('_bx_payment_err_wrong_quantity')];
        }

        $this->_oModule->_oDb->setCartItems($iClientId, $sCartItemsResult, $aCartCustom);

        $aInfo = $this->getInfo(BX_PAYMENT_TYPE_SINGLE, $iClientId);
        $iTotalQuantity = 0;
        foreach($aInfo as $aCart)
           $iTotalQuantity += $aCart['items_count'];

        return array(
        	'code' => 0, 
        	'message' => _t($CNF['T']['MSG_ITEM_ADDED']), 
        	'total_quantity' => $iTotalQuantity,
	        //TODO: Update account submenu if it's needed.  
        	'content' => '' //$this->_oModule->_oTemplate->displayToolbarSubmenu($aInfo)
        );
    }

    /**
     * A cart key is the complete seller, module and item triple. Keep any add-ons
     * after the quantity intact, including when another key shares the same digits.
     */
    protected function _changeQuantity($sItems, $sKey, $iDelta)
    {
        $iDelta = filter_var($iDelta, FILTER_VALIDATE_INT);
        if (!$iDelta || $iDelta > BX_DOL_INT_MAX)
            return false;

        $oConfig = $this->_oModule->_oConfig;
        $aLines = $sItems === '' ? [] : $oConfig->descriptorsM2A($sItems, true);
        foreach ($aLines as $i => $sLine) {
            $aParts = $oConfig->descriptorS2A($sLine);
            if ($oConfig->descriptorA2S(array_slice($aParts, 0, 3)) !== $sKey)
                continue;

            $iStored = filter_var($aParts[3] ?? null, FILTER_VALIDATE_INT);
            if ($iStored === false || $iStored < 1)
                return false;
            $iQuantity = $iStored + $iDelta;
            if ($iQuantity < 1 || $iQuantity > BX_DOL_INT_MAX)
                return false;

            $aParts[3] = $iQuantity;
            $aLines[$i] = $oConfig->descriptorA2S($aParts);
            return $oConfig->descriptorsA2S($aLines);
        }

        if ($iDelta < 1)
            return false;

        $aLines[] = $oConfig->descriptorA2S([$sKey, $iDelta]);
        return $oConfig->descriptorsA2S($aLines);
    }

    /**
     * @page service Service Calls
     * @section bx_payment Payment
     * @subsection bx_payment-purchase_processing Purchase Processing
     * @subsubsection bx_payment-delete_from_cart delete_from_cart
     * 
     * @code bx_srv('bx_payment', 'delete_from_cart', [...], 'Cart'); @endcode
     * 
     * Delete an item(s) from shopping cart.
     *
     * @param $iSellerId integer value with seller ID. The items owned by this seller will be removed only.
     * @param $iModuleId (optional) integer value with module ID. If specified, the items related to this module will be removed only.
     * @param $iItemId (optional) integer value with item ID. If specified, the item with this ID will be removed only.
     * @return an array with special format which describes the result of operation.
     * 
     * @see BxPaymentCart::serviceDeleteFromCart
     */
    /** 
     * @ref bx_payment-delete_from_cart "delete_from_cart"
     */
    public function serviceDeleteFromCart($iSellerId, $iModuleId = 0, $iItemId = 0)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        if($iSellerId == BX_PAYMENT_EMPTY_ID)
            return array('code' => 1, 'message' => _t($CNF['T']['ERR_WRONG_DATA']));

        $iClientId = $this->_oModule->getProfileId();
        if(empty($iClientId))
            return array('code' => 2, 'message' => _t($CNF['T']['ERR_REQUIRED_LOGIN']));

        $aCart = $this->_oModule->_oDb->getCartContent($iClientId);

        $aCartCustom = $aCart['customs'];
        if(!empty($iModuleId) && !empty($iItemId)) {
            $sCiDsc = $this->_oModule->_oConfig->descriptorA2S(array($iSellerId, $iModuleId, $iItemId));
            if(!empty($aCartCustom[$sCiDsc]))
                unset($aCartCustom[$sCiDsc]);
        }
        else {
            $aCiDscs = array_keys($aCartCustom);
            foreach($aCiDscs as $sCiDsc)
                if(strpos($sCiDsc, $iSellerId . '_') === 0)
                    unset($aCartCustom[$sCiDsc]);

            $iModuleId = $iItemId = '[0-9\-]+';
        }

        $aCart['items'] = trim(preg_replace("'" . $this->_oModule->_oConfig->descriptorA2S(array(preg_quote($iSellerId, "'"), preg_quote($iModuleId, "'"), preg_quote($iItemId, "'"), '[0-9]+:?')) . "'", "", $aCart['items']), ":");
        $this->_oModule->_oDb->setCartItems($iClientId, $aCart['items'], $aCartCustom);

        $this->_oModule->alert('delete_from_cart', 0, 0, array(
            'seller_id' => $iSellerId,
            'module_id' => $iModuleId,
            'item_id' => $iItemId,
        ));

        return array('code' => 0, 'message' => _t($CNF['T']['MSG_ITEM_DELETED']));
    }

    public function getInfo($sType, $iUserId, $iSellerId = BX_PAYMENT_EMPTY_ID, $aItems = array())
    {
        if($iSellerId != BX_PAYMENT_EMPTY_ID && !empty($aItems))
            return $this->_getInfo($sType, $iUserId, $iSellerId, $this->_oModule->_oConfig->descriptorsM2A($aItems));

        $aContent = $this->_parseByVendor($iUserId);
        if($iSellerId != BX_PAYMENT_EMPTY_ID)
            return $this->_getInfo($sType, $iUserId, $iSellerId, (isset($aContent[$iSellerId]) ? $aContent[$iSellerId] : []));

        $aResult = array();
        foreach($aContent as $iSellerId => $aSellerItems)
            $aResult[$iSellerId] = $this->_getInfo($sType, $iUserId, $iSellerId, $aSellerItems);

        return $aResult;
    }

    /**
     * Enter description here...
     *
     * @param  integer $iClientId client's ID
     * @param  integer $iSellerId vendor's ID
     * @param  array   $aItems    item descriptors(quaternions) from shopping cart.
     * @return array   with full info about vendor and items.
     */
    protected function _getInfo($sType, $iClientId, $iSellerId, $aItems)
    {
        $bTypeSingle = $sType == BX_PAYMENT_TYPE_SINGLE;

        $iItemsCount = 0;
        $fItemsPrice = 0;
        $aItemsInfo = array();
        foreach($aItems as $aItem) {
            $aCustom = isset($aItem['custom']) ? $aItem['custom'] : [];

            //--- Get item main info
            $aItemInfo = $this->_oModule->callGetCartItem((int)$aItem['module_id'], array($aItem['item_id'], $iClientId, $aCustom));
            if(empty($aItemInfo) || !is_array($aItemInfo)) {
                if($bTypeSingle) {
                    $sCartItems = $this->_oModule->_oDb->getCartItems($iClientId);
                    $sCartItems = trim(preg_replace("'" . preg_quote($this->_oModule->_oConfig->descriptorA2S($aItem), "'") . ":?'", "", $sCartItems), ":");
                    $this->_oModule->_oDb->setCartItems($iClientId, $sCartItems);
                }

                continue;
            }

            $aItemInfo['module_id'] = (int)$aItem['module_id'];
            $aItemInfo['quantity'] = (int)$aItem['item_count'];

            //--- Get item addons' info
            $aItemAddons = array();
            if(!empty($aItem['item_addons'])) {
                $aAddons = $this->_oModule->_oConfig->s2a($aItem['item_addons']);
                foreach($aAddons as $sAddon) {
                    if(isset($aItemAddons[$sAddon])) {
                        $aItemAddons[$sAddon]['quantity'] += 1;
                        continue;
                    }

                    $aAddonInfo = $this->_oModule->callGetCartItem((int)$aItem['module_id'], array($sAddon, $iClientId, $aCustom));
                    if(empty($aAddonInfo) || !is_array($aAddonInfo))
                        continue;

                    $aAddonInfo['module_id'] = (int)$aItem['module_id'];
                    $aAddonInfo['quantity'] = 1;

                    $aItemAddons[$sAddon] = $aAddonInfo;
                }
            }

            $aItemInfo['addons'] = $aItemAddons;
            $aItemsInfo[] = $aItemInfo;

            //--- Update items' summary
            $fAddonsPrice = 0;
            foreach($aItemInfo['addons'] as $aAddonInfo)
                $fAddonsPrice += $aAddonInfo['quantity'] * $this->_oModule->_oConfig->getPrice($sType, $aAddonInfo);

            $iItemsCount += $aItemInfo['quantity'];
            $fItemsPrice += $aItemInfo['quantity'] * ($this->_oModule->_oConfig->getPrice($sType, $aItemInfo) + $fAddonsPrice);
        }

        $aSeller = $this->_oModule->getVendorInfo((int)$iSellerId);
        $aResult = array(
            'client_id' => $iClientId,
            'vendor_id' => $aSeller['id'],
            'vendor_name' => $aSeller['name'],
            'vendor_link' => $aSeller['link'],
            'vendor_icon' => $aSeller['icon'],
            'vendor_thumb' => $aSeller['thumb'],
            'vendor_avatar' => $aSeller['avatar'],
            'vendor_currency_code' => $aSeller['currency_code'],
            'vendor_currency_sign' => $aSeller['currency_sign'],
            'items_count' => $iItemsCount,
            'items_price' => $fItemsPrice,
            'items' => $aItemsInfo
        );

        $this->_oModule->alert('get_cart_info', 0, 0, array(
           'type' => $sType,
           'client_id' => $iClientId,
           'seller_id' => $iSellerId,
           'items' => $aItems,
           'override_result' => &$aResult
        ));

        return $aResult;
    }
}

/** @} */
