/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

function BxDolCreatePost(oOptions) {
    this._sObjName = oOptions.sObjName == undefined ? 'oBxDolCreatePost' : oOptions.sObjName;
    this._sRootUrl = oOptions.sRootUrl == undefined ? sUrlRoot : oOptions.sRootUrl;
    this._sDefault = oOptions.sDefault == undefined ? '' : oOptions.sDefault;
    this._sDefaultUri = oOptions.sDefaultUri == undefined ? '' : oOptions.sDefaultUri;
    this._iContextId = oOptions.iContextId == undefined ? 0 : oOptions.iContextId;
    this._oPreloadingList = oOptions.oPreloadingList == undefined ? [] : oOptions.oPreloadingList;
    this._oCustom = oOptions.oCustom == undefined ? {} : oOptions.oCustom;

    this._sAnimationEffect = oOptions.sAnimationEffect == undefined ? 'fade' : oOptions.sAnimationEffect;
    this._iAnimationSpeed = oOptions.iAnimationSpeed == undefined ? 'slow' : oOptions.iAnimationSpeed;

    this._aHtmlIds = oOptions.aHtmlIds == undefined ? {} : oOptions.aHtmlIds;

    // set here, not in init: init waits for document ready, and a click can come first
    this._oRequests = {};
    this._oInserts = {};

    var $this = this;
    $(document).ready(function() {
        $this.init();
    });
}

BxDolCreatePost.prototype.init = function () {
    var $this = this;

    // The form, its editor and uploaders are loaded on demand: when the member is about
    // to use the composer (pointer over it, focus, touch), and at the latest on click.
    $('.sys-cpf-form.sys-cpf-default').on('pointerenter focusin touchstart', function() {
        $this._loadForm($this._sDefault).done(function(oData) {
            if(oData?.content)
                $this._insertForm(oData);
        });
    });

    for(var sKey in this._oPreloadingList) {
        var sForm = '.sys-cpf-form.sys-cpf-' + sKey;
        if($(sForm).find('form').length != 0)
            continue;

        this._loadForm(sKey, this._oPreloadingList[sKey]).done(function(oData) {
            if(oData?.content)
                $this._insertForm(oData);
        });
    }
};

/**
 * Request the form of a module once; later calls get the same request.
 */
BxDolCreatePost.prototype._loadForm = function (sModuleName, sModuleUri) {
    if(this._oRequests[sModuleName])
        return this._oRequests[sModuleName];

    if(!sModuleUri)
        sModuleUri = sModuleName == this._sDefault ? this._sDefaultUri : '';
    if(!sModuleUri)
        return $.Deferred().reject().promise();

    var $this = this;
    var oRequest = $.get(
        this._sRootUrl + 'modules/?r=' + sModuleUri + '/get_create_post_form/', {
            ajax_mode: true,
            dynamic_mode: true,
            absolute_action_url: true,
            context_id: this._iContextId,
            custom: this._oCustom,
            _t: Date.now()
        },
        null,
        'json'
    ).fail(function() {
        // let the next attempt ask again
        delete $this._oRequests[sModuleName];
    });

    this._oRequests[sModuleName] = oRequest;
    return oRequest;
};

/**
 * Put a loaded form into its hidden wrapper once (the wrapper of the default module is in
 * the template already); later calls get the same promise, resolved with the wrapper.
 */
BxDolCreatePost.prototype._insertForm = function (oData) {
    if(this._oInserts[oData.module])
        return this._oInserts[oData.module];

    var oForm = $('.sys-cpf-form.sys-cpf-' + oData.module);
    if(oForm.length == 0) {
        oForm = $('<div class="sys-cpf-form sys-cpf-' + oData.module + '"></div>').hide();
        $('#sys-cpf-form > .sys-cpf-close').before(oForm);
    }

    var oDeferred = $.Deferred();
    var fWaitReady = function() {
        // Wait for any injected stylesheets and async rich-text editors (e.g. Editor.js) to finish
        // initializing before revealing the form, so the composer appears at its final height with no shift.
        var aLinks = Array.prototype.slice.call(oForm.get(0).querySelectorAll('link[rel="stylesheet"]'));
        var bHasHtmlEditor = oForm.find('textarea.bx-form-input-html').length > 0;
        var bEditorReady = !bHasHtmlEditor || oForm.find('[data-bx-editor-ready="1"], .ql-editor, .fr-element').length > 0;
        var iPendingCss = aLinks.filter(function(oLink) { return !oLink.sheet; }).length;

        if(iPendingCss === 0 && bEditorReady) {
            oDeferred.resolve(oForm);
            return;
        }

        var bDone = false;
        var iTimer = setTimeout(fFinish, 1500);
        function fFinish() {
            if(bDone)
                return;
            bDone = true;
            clearTimeout(iTimer);
            oForm.off('bx_editor_ready.sysCpf');
            oDeferred.resolve(oForm);
        }
        function fCheck() {
            if(iPendingCss <= 0 && bEditorReady)
                fFinish();
        }

        if(iPendingCss > 0) {
            aLinks.forEach(function(oLink) {
                if(oLink.sheet)
                    return;
                var fCssDone = function() {
                    iPendingCss--;
                    fCheck();
                };
                oLink.addEventListener('load', fCssDone, { once: true });
                oLink.addEventListener('error', fCssDone, { once: true });
            });
        }

        if(!bEditorReady) {
            oForm.on('bx_editor_ready.sysCpf', function() {
                bEditorReady = true;
                fCheck();
            });
        }
    };

    if(oForm.find('form').length)
        fWaitReady();
    else
        bx_html_async(oForm, oData.content, fWaitReady);

    this._oInserts[oData.module] = oDeferred.promise();
    return this._oInserts[oData.module];
};

// Keep a single live form and menu as the member opens and closes the composer.
BxDolCreatePost.prototype._setActiveBox = function(active) {
    if (active && !this._oActiveBox) {
        var form = document.getElementById('sys-create-post-form');
        var passive = form.closest('.bx-db-container');
        var template = form.previousElementSibling;
        if (!passive || !template || !template.matches('.sys-cpf-active-box'))
            return;

        var box = template.content.firstElementChild.cloneNode(true);
        box.classList.add('bx-db-title-compact');
        var menu = passive.querySelector('.bx-db-menu');
        var marker = document.createComment('composer menu');
        if (menu) {
            menu.before(marker);
            box.querySelector('.bx-db-header').append(menu);
        }
        passive.after(box);
        box.querySelector('.bx-db-content').append(form);
        passive.hidden = true;
        this._oActiveBox = {box, passive, template, form, menu, marker};
    } else if (!active && this._oActiveBox) {
        var state = this._oActiveBox;
        state.template.after(state.form);
        if (state.menu)
            state.marker.replaceWith(state.menu);
        state.box.remove();
        state.passive.hidden = false;
        this._oActiveBox = null;
    }
};

BxDolCreatePost.prototype.getForm = function (sModuleName, sModuleUri, oElement) {
    var $this = this;

    var request = this._activeRequest = {};
    var oTab = $(oElement);
    var sTabActive = 'bx-menu-tab-active';
    oTab.parents('.bx-db-menu:first').find('li.' + sTabActive).removeClass(sTabActive);
    oTab.parents('li:first').addClass(sTabActive);
    oTab.parents('.bx-popup-applied:visible').dolPopupHide();

    $('.sys-cpf-form:visible').hide({
        duration: 0,
        complete: function() {
            $('#sys-cpf-form > .sys-cpf-close:visible').hide();

            var fRestore = function() {
                if ($this._activeRequest !== request)
                    return;
                $this._placeholderInBlock(oElement, false);
                $this._setActiveBox(false);
                $('.sys-cpf-form.sys-cpf-default').show();
                var menu = $('.bx-menu-object-sys_create_post');
                menu.children('.bx-menu-tab-active').removeClass(sTabActive);
                menu.children('.bx-menu-item-' + $this._sDefault).addClass(sTabActive);
            };
            var fRevealForm = function(oForm) {
                if ($this._activeRequest !== request)
                    return;
                $this._placeholderInBlock(oElement, false);
                $this._setActiveBox(true);
                oForm.show().bxProcessHtml();
                var oClose = oForm.siblings('.sys-cpf-close');
                var oActions = oForm.find('.bx-tl-composer-actions');
                if (oActions.length) {
                    if (!oActions.children('.sys-cpf-close').length)
                        oClose.clone().appendTo(oActions);
                    oActions.children('.sys-cpf-close').show();
                    oClose.hide();
                } else
                    oClose.show();

                var oEditor = oForm.find('#bx-form-element-text textarea:visible, #bx-form-element-text [contenteditable="true"]:visible').first();
                (oEditor.length ? oEditor : oForm.find('form :input:visible, [contenteditable="true"]:visible').first()).trigger('focus');
            };

            if($this._oInserts[sModuleName]) {
                if($this._oInserts[sModuleName].state() === 'pending')
                    $this._placeholderInBlock(oElement, true);
                $this._oInserts[sModuleName].done(fRevealForm);
            }
            else if(!$('.sys-cpf-form.sys-cpf-' + sModuleName + ' form').length) {
                $this._placeholderInBlock(oElement, true);

                $this._loadForm(sModuleName, sModuleUri).done(function(oData) {
                    if(!oData?.content) {
                        fRestore();
                        return;
                    }

                    $this._insertForm(oData).done(fRevealForm);
                }).fail(fRestore);
            }
            else
                fRevealForm($('.sys-cpf-form.sys-cpf-' + sModuleName));
        }
    });

    return false;
};

BxDolCreatePost.prototype.hideForm = function(oElement) {
    $(oElement).parents('.sys-cpf-close:first').hide();

    var sTabActive = 'bx-menu-tab-active';
    var sTabDefault = 'bx-menu-item-' + this._sDefault;

    var $this = this;
    var oMiActive = $(oElement).parents('.bx-db-container:first').find('ul > li.' + sTabActive);
    var bMiChange = !oMiActive.hasClass(sTabDefault);

    if(bMiChange)
        oMiActive.removeClass(sTabActive);

    $('.sys-cpf-form:visible').hide({
        duration: 0,
        complete: function() {
            $this._setActiveBox(false);
            var oDefault = $('.sys-cpf-form.sys-cpf-default').show();

            if(bMiChange)
                $('.' + sTabDefault).addClass(sTabActive);

            oDefault.find('.sys-cpf-trigger').first().trigger('focus');
        }
    });
};

BxDolCreatePost.prototype._loading = function(e, bShow) {
    var oParent = $(e).length ? $(e) : $('body'); 
    bx_loading(oParent, bShow);
};

BxDolCreatePost.prototype._loadingInBlock = function(e, bShow) {
    var oParent = $(e).length ? $(e).parents('.bx-db-container:first') : $('body'); 
    bx_loading(oParent, bShow);
};

BxDolCreatePost.prototype._placeholderInBlock = function(e, bShow) {
    var oPlaceholder = null;
    if($(e).length) 
        oPlaceholder = $(e).parents('.bx-db-container:first').find('.sys-cpf-form.sys-cpf-loading'); 

    if(!oPlaceholder)
        return _loadingInBlock(e, bShow);

    if(bShow)
        oPlaceholder.show();
    else
        oPlaceholder.hide();
};

/** @} */
