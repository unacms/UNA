/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    BaseGeneral Base classes for text modules
 * @ingroup     UnaModules
 *
 * @{
 */

function BxBaseModGeneralPolls(oOptions) {
    this._sActionsUri = oOptions.sActionUri;
    this._sActionsUrl = oOptions.sActionUrl;
    this._sObjName = oOptions.sObjName == undefined ? 'oBxBaseModGeneralPolls' : oOptions.sObjName;
    this._iOwnerId = oOptions.iOwnerId == undefined ? 0 : oOptions.iOwnerId;
    this._iParentContentId = oOptions.iParentContentId == undefined ? 0 : oOptions.iParentContentId;
    this._sParentFormId = oOptions.sParentFormId == undefined ? '' : oOptions.sParentFormId;
    this._sEditorId = oOptions.sEditorId == undefined ? '' : oOptions.sEditorId;
    this._sAnimationEffect = oOptions.sAnimationEffect == undefined ? 'slide' : oOptions.sAnimationEffect;
    this._iAnimationSpeed = oOptions.iAnimationSpeed == undefined ? 'slow' : oOptions.iAnimationSpeed;
    this._aHtmlIds = oOptions.aHtmlIds == undefined ? {} : oOptions.aHtmlIds;
    this._oRequestParams = oOptions.oRequestParams == undefined ? {} : oOptions.oRequestParams;
}

BxBaseModGeneralPolls.prototype.initFlickity = function(oParent) {
    if(!oParent)
        return;

    if(typeof(oParent) == 'string')
        oParent = $(oParent);

    var sItemClass = 'bx-base-text-poll';
    var sItemsClass = 'bx-base-text-polls-showcase';

    var oItems = $(oParent).hasClass(sItemsClass) ? oParent : oParent.find('.' + sItemsClass);
    if(oItems.find('.' + sItemClass).length <= 1)
        return;

    oItems.flickity({
        cellSelector: 'div.' + sItemClass,
        cellAlign: 'left',
        imagesLoaded: true,
        wrapAround: true,
        pageDots: false
    });
};

BxBaseModGeneralPolls.prototype.initPollForm = function(sFormId)
{
    var $this = this;
    var oForm = $('#' + sFormId);

    oForm.ajaxForm({
        dataType: "json",
        clearForm: true,
        beforeSubmit: function (formData, jqForm, options) {
            window[$this._sObjName].beforePollFormSubmit(oForm);
        },
        success: function (oData) {
            window[$this._sObjName].afterPollFormSubmit(oForm, oData);
        }
    });
};

BxBaseModGeneralPolls.prototype.beforePollFormSubmit = function(oForm)
{
    this.loadingInButton($(oForm).children().find(':submit'), true);
};

BxBaseModGeneralPolls.prototype.afterPollFormSubmit = function (oForm, oData)
{
    var $this = this;
    var fContinue = function() {
        if(oData && oData.item != undefined) {
            $('#' + $this._aHtmlIds['add_poll_popup']).dolPopupHide({onHide: function(oPopup) {
                oPopup.remove();
            }});

            if(!$.trim(oData.item).length)
                return;

            var oItem = $(oData.item).hide();
            $('#' + $this._sParentFormId).find('#' + $this._aHtmlIds['add_poll_form_field']).append(oItem);
            oItem.bxProcessHtml();
            $('#' + $this._sParentFormId).find('#' + $this._aHtmlIds['add_poll_form_field']).find('#' + $this._aHtmlIds['poll'] + oData.id).bx_anim('show', $this._sAnimationEffect, $this._sAnimationSpeed);

            return;
        }

        if(oData && oData.form != undefined && oData.form_id != undefined) {
            $('#' + oData.form_id).replaceWith(oData.form);
            $('#' + oData.form_id).bxProcessHtml();
            $this.initPollForm(oData.form_id);

            return;
        }
    };

    this.loadingInButton($(oForm).find(':submit'), false);

    if(oData && oData.message != undefined)
        bx_alert(oData.message, fContinue);
    else
        fContinue();
};

BxBaseModGeneralPolls.prototype.embedPoll = function(oLink, iId) 
{
    var sEmbedUrl = this._sActionsUrl + 'embed_poll/' + iId;
    var sHtmlId = 'bx-base-general-poll-' + iId;

    bx_editor_insert_html (this._sEditorId, sHtmlId, '<iframe id="bx-base-text-embed-poll-' + iId + '" src="' + sEmbedUrl + '" frameborder="0" width="100%" height="240px"></iframe>');
};

BxBaseModGeneralPolls.prototype.deletePoll = function(oLink, iId, aEditors)
{
    var $this = this;

    bx_confirm('', function() {
        var oData = $this._getDefaultData();
        oData['id'] = iId;
console.log('#' + $this._sParentFormId, $('#' + $this._sParentFormId).find('#' + $this._aHtmlIds['poll'] + iId));
        var oPoll = $('#' + $this._sParentFormId).find('#' + $this._aHtmlIds['poll'] + iId);

        bx_loading(oPoll, true);

        if(typeof(bx_editor_remove_img) !== 'undefined') {
            bx_editor_remove_img (
                aEditors,
                ['iframe[src="' + $this._sActionsUrl + 'embed_poll/' + iId + '"]', '#bx-base-text-embed-poll-' + iId]
            );
        }

        jQuery.post (
            $this._sActionsUrl + 'delete_poll/',
            oData,
            function(oData) {
                var fContinue = function() {
                    if(oData && oData.code != undefined && oData.code == 0) {
                        oPoll.bx_anim('hide', $this._sAnimationEffect, $this._sAnimationSpeed, function() {
                            $(this).remove;
                        });
                    }
                };

                bx_loading(oPoll, false);

                if(oData && oData.message != undefined)
                    bx_alert(oData.message, fContinue);
                else
                    fContinue();
            },
            'json'
        );
    });

    return false;
};

BxBaseModGeneralPolls.prototype.showPollForm = function(oLink)
{
    var oData = this._getDefaultData();    
    oData['parent_cid'] = this._iParentContentId;

    $(window).dolPopupAjax({
        id: {value: this._aHtmlIds['add_poll_popup'], force: true},
        url: bx_append_url_params(this._sActionsUri + 'get_poll_form/', oData),
        closeOnOuterClick: false
    });

    return false;
};

BxBaseModGeneralPolls.prototype.changePollView = function(oLink, sView, iPollId, onComplete) {
    var $this = this;

    this.loadingInBox(oLink, true);

    jQuery.get (
        this._sActionsUrl + 'get_poll',
        {
            poll_id: iPollId,
            view: sView
        },
        function(oData) {
            if(oLink)
                $this.loadingInBox(oLink, false);

            if(!oData.content)
                return;

            var sPollId = $this._aHtmlIds['poll'] + iPollId;
            var sContentId = $this._aHtmlIds['poll_content'] + iPollId;

            var oPoll = $(oLink).parents('.bx-db-container:first').find('#' + sPollId);
            if(!oPoll.length)
                oPoll = $(oLink).parents('#' + sPollId + ':first');
            if(!oPoll.length)
                oPoll = $('#' + sPollId);

            if(!oPoll.length)
                return;

            var oContent = $(oLink).parents('.bx-db-container:first').find('#' + sContentId);
            if(!oContent.length)
                oContent = $(oLink).parents('.bx-base-text-poll:first').find('#' + sContentId);
            if(!oContent.length)
                oContent = $('#' + sContentId);

            if(!oContent.length)
                return;

            oContent.bx_anim('hide', $this._sAnimationEffect, $this._iAnimationSpeed, function() {
                $(this).replaceWith(oData.content);
                oPoll.bxProcessHtml();

                if(typeof onComplete === 'function')
                    onComplete(oPoll, iPollId, oData);
            });
            
            
        },
        'json'
    );
};

BxBaseModGeneralPolls.prototype.addPollAnswer = function(oButton, sName) {
    var oButton = $(oButton);

    var oSubentry = oButton.parents('#bx-form-element-' + sName).find('.bx-form-input-answer:hidden:first').clone();
    oButton.parents('.bx-form-input-answer-add:first').before(oSubentry.removeClass('bx-fi-answer-blank').find("input[type = 'text']").removeAttr('disabled').end());
};

BxBaseModGeneralPolls.prototype.deletePollAnswer = function(oButton) {
    $(oButton).parents('.bx-form-input-answer:first').remove();
};

BxBaseModGeneralPolls.prototype.onPollAnswerVote = function(oLink, oData, iPollId) {
    var $this = this;

    this.changePollView(oLink, 'results', iPollId, function(oPoll, iPollId, oData) {
        var sMenuLink = $this._aHtmlIds['poll_view_link_results'] + iPollId;
        var oMenuLink = $(oPoll).find('.bx-menu-inter:first #' + sMenuLink);
        if(oMenuLink.length > 0)
            oMenuLink.parent().siblings('.bx-menu-inter-act:visible').hide().siblings('.bx-menu-inter-pas:hidden').show().siblings('#' + sMenuLink + '-pas:visible').hide().siblings('#' + sMenuLink + '-act:hidden').show();
    });
};

BxBaseModGeneralPolls.prototype.loadingInButton = function(e, bShow) {
    if($(e).length)
        bx_loading_btn($(e), bShow);
    else
        bx_loading($('body'), bShow);	
};

BxBaseModGeneralPolls.prototype.loadingInBox = function(e, bShow) {
    var oParent = $(e).length ? $(e).parents('.bx-base-text-poll:first') : $('body'); 
    bx_loading(oParent, bShow);
};

BxBaseModGeneralPolls.prototype.loadingInBlock = function(e, bShow) {
    var oParent = $(e).length ? $(e).parents('.bx-db-container:first') : $('body'); 
    bx_loading(oParent, bShow);
};

BxBaseModGeneralPolls.prototype._getDefaultData = function() {
    var oDate = new Date();
    return jQuery.extend({}, this._oRequestParams, {_t:oDate.getTime()});
};

/** @} */
