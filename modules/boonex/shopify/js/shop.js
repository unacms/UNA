/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Shopify Shopify
 * @ingroup     UnaModules
 *
 * @{
 */

var BX_SHOPIFY_PRODUCT_FIELDS = 'id handle title description descriptionHtml images(first: 100) { nodes { url } } variants(first: 100) { nodes { id price { amount currencyCode } } }';

function BxShopifyShop(oOptions) {
    this._sApiVersion = oOptions.sApiVersion;
    this._sDomain = String(oOptions.sDomain == undefined ? '' : oOptions.sDomain).trim().replace(/^https?:\/\//i, '').replace(/\/.*$/, '');
    this._sAccessToken = oOptions.sAccessToken;

    this._sActionsUrl = oOptions.sActionUrl;
    this._sObjName = oOptions.sObjName == undefined ? 'oBxShopifyShop' : oOptions.sObjName;

    this._sAnimationEffect = oOptions.sAnimationEffect == undefined ? 'fade' : oOptions.sAnimationEffect;
    this._iAnimationSpeed = oOptions.iAnimationSpeed == undefined ? 'slow' : oOptions.iAnimationSpeed;
    this._sParamsDivider = oOptions.sParamsDivider == undefined ? '#-#' : oOptions.sParamsDivider;

    this._aHtmlIds = oOptions.aHtmlIds == undefined ? {} : oOptions.aHtmlIds;
    this._oRequestParams = oOptions.oRequestParams == undefined ? {} : oOptions.oRequestParams;

    this._sClassCover = 'bx-cover-wrapper';
    this._sClassLoading = 'bx-spf-loading';
    this._sClassLoaded = 'bx-spf-loaded';
}

BxShopifyShop.prototype.getUnit = function(sProduct) {
    var $this = this;

    var oUnit = $('.' + this._aHtmlIds['unit'] + sProduct + ':not(.' + this._sClassLoading + ', .' + this._sClassLoaded + '):first');
    if(!oUnit.length)
        return;

    bx_loading(oUnit.addClass(this._sClassLoading), true);

    this.fetchProductByCode(sProduct, function (oProduct) {
        $this.onGetUnit(oProduct, sProduct);
    }, function() {
        bx_loading(oUnit.removeClass($this._sClassLoading), false);

        bx_alert(_t('_bx_shopify_err_load_product'));
    });
};

BxShopifyShop.prototype.onGetUnit = function(oProduct, sProduct) {
    if(!oProduct)
        return;

    var oUnit = $('.' + this._aHtmlIds['unit'] + sProduct + '.' + this._sClassLoading + ':first');
    if(!oUnit.length)
        return;

    //--- Fetch product description.
    oUnit.find('.bx-spf-unit-title').text(oProduct.title);

    //--- Fetch product description.
    oUnit.find('.bx-spf-unit-summary').empty().append(this.sanitizeHtml(oProduct.descriptionHtml));
    oUnit.find('.bx-base-text-unit-strecher').text(oProduct.description);

    //--- Fetch product images.
    var oLocal = oUnit.find('.bx-spf-listing-image');
    if(!oProduct.images.length)
        oLocal.remove();
    else {
        var sRemote = String(oProduct.images[0].url);
        var showRemote = function() {
            if(oLocal.length)
                oLocal.attr('src', sRemote);
            else
                oUnit.find('.bx-spf-unit-thumb').css('background-image', 'url(' + JSON.stringify(sRemote) + ')');
        };
        if(!oLocal.length || (oLocal[0].complete && !oLocal[0].naturalWidth))
            showRemote();
        else if(!oLocal[0].complete)
            oLocal.one('error', showRemote);
    }

    //--- Fetch price.
    if(oProduct.variants.length > 0) {
        var oBuy = oUnit.find('.bx-shopify-buy');
        var sBuyContent = oBuy.html();
        oBuy.html(sBuyContent.replace('{price}', this.escapeHtml(this.getPrice(oProduct.variants[0])))).show();
    }

    bx_loading(oUnit.removeClass(this._sClassLoading).addClass(this._sClassLoaded), false);

    //--- Update Showcase wrapper.
    var oWrapper = oUnit.parents('.bx-base-unit-showcase-wrapper:first');
    if(oWrapper.length > 0 && oWrapper.hasClass('flickity-enabled'))
        oWrapper.flickity('resize');
};

BxShopifyShop.prototype.getEntry = function(sProduct) {
    var $this = this;
    var oLoading = $('.' + this._sClassCover);

    bx_loading(oLoading, true);

    this.fetchProductByCode(sProduct, function(oProduct) {
        $this.onGetEntry(oProduct);
    }, function() {
        bx_loading(oLoading, false);

        bx_alert(_t('_bx_shopify_err_load_product'));
    });
};

BxShopifyShop.prototype.onGetEntry = function(oProduct) {
    if(!oProduct)
        return;

    //--- Fetch product title.
    $('#' + this._aHtmlIds['entry_content']).find('.bx-spf-title').text(oProduct.title);

    //--- Fetch product description.
    $('#' + this._aHtmlIds['entry_content']).find('.bx-spf-text').empty().append(this.sanitizeHtml(oProduct.descriptionHtml));

    //--- Fetch product images.
    var oSample = $('#' + this._aHtmlIds['entry_attachment_sample']);
    var oContainer = $('#' + this._aHtmlIds['entry_attachments']);
    var iImage = 0;
    oProduct.images.map(function(oImage) {
        var oAttachment = oSample.clone().removeAttr('id').removeClass('bx-spf-attachment-sample');

        var sImageSrc = String(oImage.url);

        var oPopup = oAttachment.find('.bx-popup-wrapper');
        var sPopupId = oPopup.attr('id').replace('{id}', iImage);
        oPopup.attr('id', sPopupId);
        oPopup.find('.bx-spf-attachment-popup-img').attr('src', sImageSrc);

        // The image URL comes from the shop, so it is bound here instead of being written into an onclick attribute.
        var oLink = oAttachment.find('.bx-spf-attachment-link');
        oLink.removeAttr('onclick').on('click', function() {
            $('#' + sPopupId).dolPopupImage(sImageSrc, $(this).parent());
        });
        oLink.find('.bx-spf-attachment-img').attr('src', sImageSrc);

        oContainer.append(oAttachment);

        iImage += 1;
    });
    oSample.remove();

    //--- Fetch price.
    if(oProduct.variants.length > 0) {
        var oBuy = $('#' + this._aHtmlIds['entry_buy']);

        var sBuyContent = oBuy.html();
        oBuy.html(sBuyContent.replace('{price}', this.escapeHtml(this.getPrice(oProduct.variants[0])))).show();

        var oItem = oBuy.parents('.bx-menu-item:first');
        if(oItem.attr('bx-mma-width'))
            oItem.attr('bx-mma-width', oItem.outerWidth());
    }

    bx_loading($('.' + this._sClassCover), false);
};

BxShopifyShop.prototype.getPrice = function(oVariant) {
    var mixedPrice = oVariant.price;
    if(mixedPrice && typeof mixedPrice === 'object')
        mixedPrice = mixedPrice.amount;

    return mixedPrice == undefined ? '' : String(mixedPrice);
};

BxShopifyShop.prototype.escapeHtml = function(s) {
    return $('<div />').text(s).html();
};

/**
 * Product descriptions are written in the shop, outside this site, so only basic
 * formatting is kept: no scripts, styles, event handlers or other attributes.
 */
BxShopifyShop.prototype.sanitizeHtml = function(sHtml) {
    var aTags = ['p', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'strike', 'sub', 'sup', 'small', 'span', 'div', 'ul', 'ol', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'pre', 'code', 'hr', 'a', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td'];
    var aDrop = ['script', 'style', 'iframe', 'object', 'embed', 'frame', 'frameset', 'svg', 'math', 'template', 'noscript', 'textarea', 'select', 'button', 'input', 'form', 'link', 'meta', 'base', 'title', 'head'];

    var oFragment = document.createDocumentFragment();
    if(!sHtml)
        return oFragment;

    // DOMParser builds an inert document: nothing in it runs or loads while it is cleaned.
    var oSource = new DOMParser().parseFromString('<!doctype html><body>' + String(sHtml), 'text/html').body;

    var fClean = function(oFrom, oTo) {
        for(var i = 0; i < oFrom.childNodes.length; i++) {
            var oNode = oFrom.childNodes[i];
            if(oNode.nodeType === 3) {
                oTo.appendChild(document.createTextNode(oNode.nodeValue));
                continue;
            }

            if(oNode.nodeType !== 1)
                continue;

            var sTag = oNode.nodeName.toLowerCase();
            if(aDrop.indexOf(sTag) !== -1)
                continue;

            if(aTags.indexOf(sTag) === -1) {
                fClean(oNode, oTo);
                continue;
            }

            var oElement = document.createElement(sTag);
            if(sTag === 'a') {
                var sHref = (oNode.getAttribute('href') || '').trim();
                if(/^(https?:|mailto:)/i.test(sHref)) {
                    oElement.setAttribute('href', sHref);
                    oElement.setAttribute('target', '_blank');
                    oElement.setAttribute('rel', 'nofollow noopener noreferrer');
                }
            }

            fClean(oNode, oElement);
            oTo.appendChild(oElement);
        }
    };

    fClean(oSource, oFragment);
    return oFragment;
};

BxShopifyShop.prototype.buyProduct = function(sProduct, oLink) {
    var $this = this;
    oLink = $(oLink);

    bx_loading_btn(oLink, true);

    var onError = function(sErrorKey) {
        bx_loading_btn(oLink, false);
        bx_alert(_t(sErrorKey));
    };

    $this.fetchProductByCode(sProduct, function(oProduct) {
        if(oProduct.variants.length <= 0)
            return onError('_bx_shopify_err_purchase_product');

        $this.createCart([{merchandiseId: oProduct.variants[0].id, quantity: 1}], function(oCart) {
            bx_loading_btn(oLink, false);

            $this.goToCheckout(oCart);
        }, function() {
            onError('_bx_shopify_err_purchase_product');
        });
    }, function() {
        onError('_bx_shopify_err_load_product');
    });
};

/**
 * Kept for the templates that were written before a product code could be an ID.
 */
BxShopifyShop.prototype.buyProductByHandle = function(sProduct, oLink) {
    this.buyProduct(sProduct, oLink);
};

BxShopifyShop.prototype.goToCheckout = function(oCart) {
    if(!oCart || !/^https:\/\//i.test(String(oCart.checkoutUrl))) {
        bx_alert(_t('_bx_shopify_err_purchase_product'));
        return;
    }

    location.href = oCart.checkoutUrl;
};

BxShopifyShop.prototype.getApiUrl = function() {
    return 'https://' + this._sDomain + '/api/' + this._sApiVersion + '/graphql.json';
};

/**
 * Sends a GraphQL request to the Storefront API. The returned promise is resolved with the "data" object
 * and rejected when the request fails or the API answers with errors.
 */
BxShopifyShop.prototype.request = function(sQuery, oVariables) {
    var oHeaders = {
        'Content-Type': 'application/json'
    };

    if(this._sAccessToken)
        oHeaders['X-Shopify-Storefront-Access-Token'] = this._sAccessToken;

    return fetch(this.getApiUrl(), {
        method: 'POST',
        headers: oHeaders,
        body: JSON.stringify({
            query: sQuery,
            variables: oVariables
        })
    }).then(function(oResponse) {
        return oResponse.json().then(function(oResult) {
            if(oResult.errors)
                throw new Error(typeof(oResult.errors) == 'string' ? oResult.errors : oResult.errors.map(function(oError) { return oError.message; }).join('; '));

            if(!oResponse.ok)
                throw new Error('HTTP ' + oResponse.status);

            return oResult.data;
        });
    });
};

BxShopifyShop.prototype.onRequestError = function(oError, onError, sErrorKey) {
    if(typeof(console) != 'undefined' && console.error)
        console.error('Shopify Storefront API: ' + (oError && oError.message ? oError.message : String(oError)));

    if(typeof(onError) == 'function')
        onError();
    else
        bx_alert(_t(sErrorKey));
};

/**
 * The API returns images and variants as connections, while the rest of the code works with plain arrays.
 */
BxShopifyShop.prototype.normalizeProduct = function(oProduct) {
    if(!oProduct)
        return null;

    oProduct.images = oProduct.images && oProduct.images.nodes ? oProduct.images.nodes : [];
    oProduct.variants = oProduct.variants && oProduct.variants.nodes ? oProduct.variants.nodes : [];

    return oProduct;
};

BxShopifyShop.prototype.fetchProduct = function(iProduct, onComplete, onError) {
    var $this = this;
    var sProductId = String(iProduct).trim();

    this.request('query getProduct($id: ID!) { product(id: $id) { ' + BX_SHOPIFY_PRODUCT_FIELDS + ' } }', {
        id: /^gid:\/\//.test(sProductId) ? sProductId : 'gid://shopify/Product/' + sProductId
    }).then(function(oData) {
        var oProduct = $this.normalizeProduct(oData && oData.product);
        if(!oProduct)
            throw new Error('Product not found: ' + sProductId);

        if(typeof(onComplete) == 'function')
            onComplete(oProduct);
        else
            $this.onFetchProduct(oProduct);
    }).catch(function(oError) {
        $this.onRequestError(oError, onError, '_bx_shopify_err_load_product');
    });
};

BxShopifyShop.prototype.fetchProductByHandle = function(sProduct, onComplete, onError) {
    var $this = this;

    this.request('query getProduct($handle: String!) { product(handle: $handle) { ' + BX_SHOPIFY_PRODUCT_FIELDS + ' } }', {
        handle: sProduct
    }).then(function(oData) {
        var oProduct = $this.normalizeProduct(oData && oData.product);
        if(!oProduct)
            throw new Error('Product not found: ' + sProduct);

        if(typeof(onComplete) == 'function')
            onComplete(oProduct);
        else
            $this.onFetchProduct(oProduct);
    }).catch(function(oError) {
        $this.onRequestError(oError, onError, '_bx_shopify_err_load_product');
    });
};

/**
 * The code of an entry is either a product ID, which is digits only, or a product handle.
 */
BxShopifyShop.prototype.fetchProductByCode = function(sProduct, onComplete, onError) {
    var $this = this;
    var sCode = String(sProduct).trim();

    if(!/^\d+$/.test(sCode))
        return this.fetchProductByHandle(sCode, onComplete, onError);

    //--- The ID is looked up first. A product whose handle is only digits is still found by its handle.
    this.request('query getProduct($id: ID!, $handle: String!) { byId: product(id: $id) { ' + BX_SHOPIFY_PRODUCT_FIELDS + ' } byHandle: product(handle: $handle) { ' + BX_SHOPIFY_PRODUCT_FIELDS + ' } }', {
        id: 'gid://shopify/Product/' + sCode,
        handle: sCode
    }).then(function(oData) {
        var oProduct = $this.normalizeProduct(oData && (oData.byId || oData.byHandle));
        if(!oProduct)
            throw new Error('Product not found: ' + sCode);

        if(typeof(onComplete) == 'function')
            onComplete(oProduct);
        else
            $this.onFetchProduct(oProduct);
    }).catch(function(oError) {
        $this.onRequestError(oError, onError, '_bx_shopify_err_load_product');
    });
};

BxShopifyShop.prototype.fetchCollection = function(iCollection, onComplete, onError) {
    var $this = this;
    var sCollectionId = String(iCollection).trim();

    this.request('query getCollection($id: ID!) { collection(id: $id) { products(first: 100) { nodes { ' + BX_SHOPIFY_PRODUCT_FIELDS + ' } } } }', {
        id: /^gid:\/\//.test(sCollectionId) ? sCollectionId : 'gid://shopify/Collection/' + sCollectionId
    }).then(function(oData) {
        if(!oData || !oData.collection)
            throw new Error('Collection not found: ' + sCollectionId);

        var aProducts = oData.collection.products.nodes.map(function(oProduct) {
            return $this.normalizeProduct(oProduct);
        });

        if(typeof(onComplete) == 'function')
            onComplete(aProducts);
        else
            $this.onFetchCollection(aProducts);
    }).catch(function(oError) {
        $this.onRequestError(oError, onError, '_bx_shopify_err_load_collection');
    });
};

BxShopifyShop.prototype.createCart = function(aLines, onComplete, onError) {
    var $this = this;

    this.request('mutation createCart($input: CartInput) { cartCreate(input: $input) { cart { id checkoutUrl } userErrors { code field message } } }', {
        input: {lines: aLines}
    }).then(function(oData) {
        var oCart = $this.checkCart(oData && oData.cartCreate);

        if(typeof(onComplete) == 'function')
            onComplete(oCart);
        else
            $this.onCreateCart(oCart);
    }).catch(function(oError) {
        $this.onRequestError(oError, onError, '_bx_shopify_err_purchase_product');
    });
};

BxShopifyShop.prototype.addItems = function(sCartId, aLines, onComplete, onError) {
    var $this = this;

    this.request('mutation addCartLines($cartId: ID!, $lines: [CartLineInput!]!) { cartLinesAdd(cartId: $cartId, lines: $lines) { cart { id checkoutUrl } userErrors { code field message } } }', {
        cartId: sCartId,
        lines: aLines
    }).then(function(oData) {
        var oCart = $this.checkCart(oData && oData.cartLinesAdd);

        if(typeof(onComplete) == 'function')
            onComplete(oCart);
        else
            $this.onAddItems(oCart);
    }).catch(function(oError) {
        $this.onRequestError(oError, onError, '_bx_shopify_err_purchase_product');
    });
};

/**
 * A cart mutation can return no cart or report problems in "userErrors", neither of which is a purchase.
 */
BxShopifyShop.prototype.checkCart = function(oPayload) {
    if(!oPayload || !oPayload.cart)
        throw new Error('The cart was not returned.');

    if(oPayload.userErrors && oPayload.userErrors.length)
        throw new Error(oPayload.userErrors.map(function(oError) { return oError.message; }).join('; '));

    return oPayload.cart;
};

BxShopifyShop.prototype.onFetchProduct = function(oProduct) {
    //--- Some default action can be put here.
};

BxShopifyShop.prototype.onFetchCollection = function(aProducts) {
    //--- Some default action can be put here.
};

BxShopifyShop.prototype.onCreateCart = function(oCart) {
    //--- Some default action can be put here.
};

BxShopifyShop.prototype.onAddItems = function(oCart) {
    //--- Some default action can be put here.
};

/** @} */
