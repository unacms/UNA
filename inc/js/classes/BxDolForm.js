/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

function BxDolForm(oOptions)
{
    if(typeof oOptions === 'undefined')
        return;

    this._sObjName = oOptions.sObjName === undefined ? 'oForm' : oOptions.sObjName; // javascript object name, to run current object instance from onTimer
    this._sId = oOptions.sId; // form HTML ID
    this._sName = oOptions.sName; // form name
    this._sObject = oOptions.sObject; // form object
    this._sDisplay = oOptions.sDisplay; // form display

    this._sActionsUri = 'form.php';
    this._sActionsUrl = oOptions.sRootUrl + this._sActionsUri; // actions url address
    this._bInitCodeMirror = oOptions.bInitCodeMirror == undefined ? false : oOptions.bInitCodeMirror;
    this._bLeavePageConfirmation = oOptions.bLeavePageConfirmation == undefined ? false : oOptions.bLeavePageConfirmation;
    this._sTxtLeavePageConfirmation = oOptions.sTxtLeavePageConfirmation === undefined ? _t('_sys_leave_page_confirmation') : oOptions.sTxtLeavePageConfirmation;

    this._bChanged = false;

    this._sAnimationEffect = 'fade';
    this._iAnimationSpeed = 'slow';
    this._aHtmlIds = oOptions.aHtmlIds;

    if(this._bLeavePageConfirmation)
        this.initLeavePageConfirmation();
}

/**
 * Note. Is called anytime a form was loaded, even if previously created object of the form is used.
 */
BxDolForm.prototype.init = function()
{
    if(this._bLeavePageConfirmation)
        this.initLeavePageConfirmation();

    if(this._bInitCodeMirror) {
        setTimeout(() => {
            this.initCodeMirror();
        }, 500);
    }
};

BxDolForm.prototype.initCodeMirror = function()
{
    var oSelector = $('#' + this._sId + ' .bx-form-input-code');

    for(var i = 0; i < oSelector.length; i++) {
        CodeMirror.fromTextArea(oSelector.get(i), {
            lineNumbers: true,
            mode: "htmlmixed",
            htmlMode: true,
            matchBrackets: true
        }).on('blur', function(oEditor) {
            oEditor.save();
        });
    }
};

// A page swap can replace both the form and the navigation links. Only
// consult controllers attached to the current document, once per navigation.
BxDolForm.leavePageForms = new WeakMap();

BxDolForm.changedForms = function()
{
    return Array.from(document.forms, oForm => BxDolForm.leavePageForms.get(oForm))
        .filter(oController => oController?._bChanged);
};

BxDolForm.confirmNavigation = function(event)
{
    if(event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey)
        return;

    const oLink = event.target.closest?.('a[href]');
    if(!oLink || oLink.hasAttribute('download') || (oLink.target && oLink.target !== '_self') || oLink.getAttribute('onclick')?.trim())
        return;

    const sHref = oLink.getAttribute('href').trim();
    if(!sHref || sHref.startsWith('#') || !['http:', 'https:'].includes(oLink.protocol))
        return;

    if(oLink.hash && oLink.origin === location.origin && oLink.pathname === location.pathname && oLink.search === location.search)
        return;

    const aChanged = BxDolForm.changedForms();
    if(!aChanged.length)
        return;

    // Capture before a partial navigation handler can issue its request.
    event.preventDefault();
    event.stopImmediatePropagation();
    bx_confirm(aChanged[0]._sTxtLeavePageConfirmation, function() {
        if(!oLink.isConnected)
            return;

        aChanged.forEach(oController => oController.resetChanged());
        oLink.click();
    });
};

BxDolForm.prototype.initLeavePageConfirmation = function()
{
    var $this = this;
    const oElement = document.getElementById(this._sId) || document.getElementById(this._sName) || document.getElementById(this._sObject);
    if(!oElement || BxDolForm.leavePageForms.get(oElement) === this)
        return;

    if(!BxDolForm.navigationBound) {
        document.addEventListener('click', BxDolForm.confirmNavigation, true);
        window.addEventListener('beforeunload', function(event) {
            if(BxDolForm.changedForms().length) {
                event.preventDefault();
                event.returnValue = '';
            }
        });
        BxDolForm.navigationBound = true;
    }

    this.resetChanged();
    BxDolForm.leavePageForms.set(oElement, this);
    var oForm = $(oElement);
    if(oForm.find('.bx-form-warn:visible').length > 0) {
        oForm.find(':text').each(function() {
            if($(this).val() > 0)
                $this.setChanged();
        });
    }

    oElement.addEventListener('input', (event) => {
        if(!event?.inputType || !event.inputType.length)
            return;

        $this.setChanged();
    });

    oElement.addEventListener('submit', (event) => {
        $this.resetChanged();
    });
};

BxDolForm.prototype.setChanged = function() {
    this._bChanged = true;
};

BxDolForm.prototype.resetChanged = function() {
    this._bChanged = false;
};

BxDolForm.prototype.showHelp = function(oLink, sInputName)
{
    var oData = this._getDefaultParams();
    oData['a'] = 'get_help';
    oData['input'] = sInputName;

    $(oLink).dolPopupAjax({
        id: {value:this._aHtmlIds['help_popup'] + sInputName, force:1}, 
        url: bx_append_url_params(this._sActionsUri, oData),
        closeOnOuterClick: true,
        removeOnClose: true,
        onBeforeShow: function(oPopup) {
            oPopup.addClass('bx-popup-help');
        }
    });
};

BxDolForm.prototype.pgcTogglePopup = function(oLink, iInputId, sPrivacyObject)
{
    var oData = this._getDefaultParams();
    oData['a'] = 'get_privacy_group_chooser';
    oData['input_id'] = iInputId;
    oData['privacy_object'] = sPrivacyObject;

    $(oLink).dolPopupAjax({
        id: {value:this._aHtmlIds['pgc_popup'] + iInputId, force:1},
        url: bx_append_url_params(this._sActionsUri, oData),
        closeOnOuterClick: false,
        removeOnClose: true,
    });
};

BxDolForm.prototype.pgcOnSelectGroup = function(oData)
{
    if(oData && parseInt(oData.code) != 0)
        return;

    if(!oData.form_id || !oData.chooser_id)
        return;

    var oChooser = $('#' + oData.form_id + ' #' + oData.chooser_id);
    if(oData.icon) {
        // a Lucide icon is an svg by now: put a new icon in its place and let the iconset draw it
        oChooser.find('.bx-form-input-pgc-current .sys-icon').replaceWith($('<i></i>').addClass('sys-icon ' + oData.icon));
        if(typeof(bx_iconset_init_lucide) === 'function')
            bx_iconset_init_lucide();
    }
    if(oData.title)
        oChooser.find('.bx-form-input-pgc-title').text(oData.title);
    if(oData.label)
        oChooser.find('button.bx-form-input-pgc-current').attr({'aria-label': oData.label, 'title': oData.label});
};

BxDolForm.prototype._getDefaultParams = function() 
{
    var oDate = new Date();
    return {
        o: this._sObject,
        d: this._sDisplay,
        _t: oDate.getTime()
    };
};

BxDolForm.setCheckBoxValue = function (obj) {
    var oHidden = $(obj).parent('div').find('INPUT[type=hidden]')
    var val = 0;
    if ($(obj).attr("checked") == 'checked') {
        val = 1;
    }
    oHidden.val(val);
}

/** @} */
