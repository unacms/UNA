/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Payment Payment
 * @ingroup     UnaModules
 *
 * @{
 */

function BxPaymentProviderStripeV3(oOptions) {
    this.init(oOptions);
}

BxPaymentProviderStripeV3.prototype = new BxPaymentMain();

BxPaymentProviderStripeV3.prototype.init = function(oOptions) {
    this._sProvider = oOptions.sProvider;
    this._sActionsUrl = oOptions.sActionUrl;
    this._sObjName = oOptions.sObjName == undefined ? 'oPaymentProviderStripeV3' : oOptions.sObjName;
    this._sAnimationEffect = oOptions.sAnimationEffect == undefined ? 'fade' : oOptions.sAnimationEffect;
    this._iAnimationSpeed = oOptions.iAnimationSpeed == undefined ? 'slow' : oOptions.iAnimationSpeed;

    //-- For Stripe Connect payments
    this._sConnectedAccountId = oOptions.sConnectedAccountId == undefined ? '' : oOptions.sConnectedAccountId;

    //--- For Single payment
    this._sObjNameGrid = oOptions.sObjNameGrid;

    //--- For Recurring payment
    this._sObjNameCart = oOptions.sObjNameCart;
    this._iSellerId  = oOptions.iSellerId;
    this._iModuleId  = oOptions.iModuleId;
    this._iItemId  = oOptions.iItemId;
    this._iItemCount  = oOptions.iItemCount;
    this._iQuantityMax = oOptions.iQuantityMax;
    this._sQuantityLabel = oOptions.sQuantityLabel;
    this._sItemAddons  = oOptions.sItemAddons == undefined ? '' : oOptions.sItemAddons;
    this._sRedirect  = oOptions.sRedirect;
    this._sCustom  = oOptions.sCustom;

    var $this = this;
    var oConnectedAccount = this._sConnectedAccountId ? {stripeAccount: this._sConnectedAccountId} : {};
    if(window.Stripe === undefined) {
        $.getScript('https://js.stripe.com/v3/', function() {
            $this._rHandler = Stripe(oOptions.sPublicKey, oConnectedAccount);
        });
    }
    else
        this._rHandler = Stripe(oOptions.sPublicKey, oConnectedAccount);
};

BxPaymentProviderStripeV3.prototype.onCartCheckout = function(oData) {
    this._rHandler.redirectToCheckout({
        sessionId: oData.session_id
    }).then(function (oResult) {
        if(oResult.error)
            bx_alert(oResult.error.message);
    }).catch(function(oError) {
        console.error('Error:', oError);
    });
};

BxPaymentProviderStripeV3.prototype.subscribe = function(oLink) {
    return this.subscribeWithAddons(oLink);
};
    
BxPaymentProviderStripeV3.prototype.subscribeWithAddons = function(oLink, mixedAddons) {
    oLink = jQuery(oLink);
    if(oLink.hasClass('bx-btn-disabled'))
        return;

    if (this._iQuantityMax > 1) {
        var provider = this;
        var label = this._sQuantityLabel + ' (1–' + this._iQuantityMax + ')';
        var original = {};
        var valid = function(value) {
            return /^[1-9][0-9]*$/.test(value) && Number(value) <= provider._iQuantityMax;
        };
        $(document).dolPopupPrompt({
            message: $('<span>').text(label).html(),
            value: String(this._iItemCount),
            onShow: function(popup) {
                var input = popup.find('[name="bx-popup-prompt-value"]');
                var ok = popup.find('.popup_prompt_ok');
                original = {inputmode: input.attr('inputmode') ?? null, 'aria-label': input.attr('aria-label') ?? null};
                input.attr({inputmode: 'numeric', 'aria-label': label})
                    .on('input.subscription', function() {
                        ok.prop('disabled', !valid(input.val()));
                    }).trigger('input.subscription');
            },
            onHide: function(popup) {
                popup.find('[name="bx-popup-prompt-value"]').off('.subscription').attr(original);
                popup.find('.popup_prompt_ok').prop('disabled', false);
            },
            onClickOk: function(popup) {
                var value = popup.getValue();
                if (valid(value) && !oLink.hasClass('bx-btn-disabled'))
                    provider._startSubscription(oLink, mixedAddons, Number(value));
            }
        });
        return;
    }

    this._startSubscription(oLink, mixedAddons, this._iItemCount);
};

BxPaymentProviderStripeV3.prototype._startSubscription = function(oLink, mixedAddons, quantity) {
    oLink.addClass('bx-btn-disabled');

    this.loadingInPopup(oLink, true);

    var aParams = {
        seller_id: this._iSellerId,
        seller_provider: this._sProvider,
        module_id: this._iModuleId,
        item_id: this._iItemId,
        item_count: quantity,
        item_addons: mixedAddons != undefined ? mixedAddons : this._sItemAddons,
        redirect: this._sRedirect,
        custom: this._sCustom,
        _t: Date.now()
    };

    $.post(this._sActionsUrl + 'call/' + this._sProvider + '/get_session_recurring/' + this._iSellerId + '/', aParams, function(oData) {
        if(oData && oData.code != undefined && parseInt(oData.code) == 0)
            oData.params = aParams;

        oLink.removeClass('bx-btn-disabled');

        processJsonData(oData);
    }, 'json');
};

BxPaymentProviderStripeV3.prototype.onSubscribe = function(oData) {
    this._rHandler.redirectToCheckout({
        sessionId: oData.session_id
    }).then(function (oResult) {
        if(oResult.error)
            bx_alert(oResult.error.message);
    }).catch(function(oError) {
        console.error('Error:', oError);
    });
};

/** @} */
