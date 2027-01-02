/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Photos Photos
 * @ingroup     UnaModules
 *
 * @{
 */

function BxPhotosMain(oOptions) {
	this._sActionUrl = oOptions.sActionUrl;
	this._sActionUri = oOptions.sActionUri;
    this._sObjName = oOptions.sObjName == undefined ? 'oBxPhotosMain' : oOptions.sObjName;

    this._sAnimationEffect = oOptions.sAnimationEffect == undefined ? 'fade' : oOptions.sAnimationEffect;
    this._iAnimationSpeed = oOptions.iAnimationSpeed == undefined ? 'slow' : oOptions.iAnimationSpeed;

    this._aHtmlIds = oOptions.aHtmlIds == undefined ? {} : oOptions.aHtmlIds;
    this._oRequestParams = oOptions.oRequestParams == undefined ? {} : oOptions.oRequestParams;
}

// Search can combine categories, keywords and custom filters. Navigate the
// cards actually shown in this results block, in the order they were rendered.
BxPhotosMain.prototype.viewSearchEntry = function(oLink, iId) {
    var oResults = oLink.closest('.bx-search-result-block');
    if (!oResults)
        return true;

    this._aSearchIds = Array.from(oResults.querySelectorAll('[data-bx-photo-id]'), function(oCard) {
        return Number(oCard.dataset.bxPhotoId);
    });
    return this.viewEntry(iId, 'search');
};

BxPhotosMain.prototype.viewEntry = function(iId, sMode, oParams) {
    if (sMode === 'search' && this._aSearchIds) {
        var iIndex = this._aSearchIds.indexOf(iId);
        if (iIndex >= 0)
            oParams = {previous: this._aSearchIds[iIndex - 1] || 0, next: this._aSearchIds[iIndex + 1] || 0};
    }

	var oData = $.extend({}, this._getDefaultData(), {id: iId, mode: sMode}, (oParams != undefined ? oParams : {}));

	$(".bx-popup-full-screen.bx-popup-applied:visible").dolPopupHide();

	$(window).dolPopupAjax({
		id: {value: this._aHtmlIds['view_entry_brief_popup'] + iId, force: true},
		url: bx_append_url_params(this._sActionUri + 'view_entry_brief', oData),
		removeOnClose: true,
		fullScreen: true
	});

	return false;
};

BxPhotosMain.prototype._getDefaultData = function() {
	var oDate = new Date();

    return {
		_t:oDate.getTime()
    };
};
/** @} */
