/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Podcasts Podcasts
 * @ingroup     UnaModules
 *
 * @{
 */

function BxPodcastsMain(oOptions) {
    this._sActionsUrl = oOptions.sActionUrl;
    this._sObjName = oOptions.sObjName == undefined ? 'oBxPodcastsMain' : oOptions.sObjName;

    this._sAnimationEffect = oOptions.sAnimationEffect == undefined ? 'fade' : oOptions.sAnimationEffect;
    this._iAnimationSpeed = oOptions.iAnimationSpeed == undefined ? 'slow' : oOptions.iAnimationSpeed;

    this._aHtmlIds = oOptions.aHtmlIds == undefined ? {} : oOptions.aHtmlIds;
    this._oRequestParams = oOptions.oRequestParams == undefined ? {} : oOptions.oRequestParams;

    var $this = this;
    $(document).ready(function() {
    	$this.init();
    });
}

BxPodcastsMain.prototype.init = function() {
    $('.bx-podcasts-unit-images').flickity({
        cellSelector: '.bx-podcasts-unit-image',
        cellAlign: 'left',
        imagesLoaded: true,
        wrapAround: true,
        pageDots: false
    });
};

BxPodcastsMain.prototype.editMedia = function(oButton, iId) {
    var $this = this;
    var oDate = new Date();

    this.loadingInButton(oButton, true);

    $.get(
        this._sActionsUrl + 'edit_media/' + iId, 
        {
            _t: oDate.getTime()
        },
        function(oData) {
            $this.loadingInButton(oButton, false);

            processJsonData(oData);
        },
        'json'
    );
};

BxPodcastsMain.prototype.onEditMedia = function(oData) {
    if(oData && oData.content != undefined)
        $('#' + this._oHtmlIds['subentry_votes'] + oData.content.subentry_id).html(oData.content.votes_formated);
};

BxPodcastsMain.prototype.deleteMedia = function(oButton, iId) {
    var $this = this;
    var oDate = new Date();

    this.loadingInButton(oButton, true);

    $.get(
        this._sActionsUrl + 'delete_media/' + iId, 
        {
            _t: oDate.getTime()
        },
        function(oData) {
            $this.loadingInButton(oButton, false);

            processJsonData(oData);
        },
        'json'
    );
};

BxPodcastsMain.prototype.moveMedia = function(oButton, iId) {
    var $this = this;
    var oDate = new Date();

    this.loadingInButton(oButton, true);

    $.get(
        this._sActionsUrl + 'move_media/' + iId, 
        {
            _t: oDate.getTime()
        },
        function(oData) {
            $this.loadingInButton(oButton, false);

            processJsonData(oData);
        },
        'json'
    );
};

BxPodcastsMain.prototype.loadingInButton = function(e, bShow) {
    if($(e).length)
        bx_loading_btn($(e), bShow);
    else
        bx_loading($('body'), bShow);
};

/** @} */
