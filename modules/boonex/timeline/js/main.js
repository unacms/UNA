/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Timeline Timeline
 * @ingroup     UnaModules
 *
 * @{
 */

function BxTimelineMain() {
    this.sIdPost = '#bx-timeline-post';
    this.sIdPostForm = 'form#bx_timeline_post';

    this.sId = '#bx-timeline';

    this.sSP = 'bx-tl';
    this.sClassView = this.sSP + '-view';
    this.sClassMasonry = this.sSP + '-masonry';
    this.sClassItems = this.sSP + '-items';
    this.sClassItem = this.sSP + '-item';
    this.sClassItemCnt = this.sSP + '-item-cnt';
    this.sClassDividerToday = this.sSP + '-divider-today';
    this.sClassItemContent = this.sSP + '-item-content';
    this.sClassItemComments = this.sSP + '-item-comments-holder';
    this.sClassItemImages = this.sSP + '-item-images';
    this.sClassItemImage = this.sSP + '-item-image';
    this.sClassItemVideos = this.sSP + '-item-videos';
    this.sClassItemVideo = this.sSP + '-item-video';
    this.sClassItemAttachments = this.sSP + '-item-attachments';
    this.sClassItemAttachment = this.sSP + '-item-attachment';
    this.sClassSample = this.sSP + '-sample';
    this.sClassBlink = this.sSP + '-blink';
    this.sClassJumpTo = this.sSP + '-jump-to';

    this.oView = null;
    this.bViewTimeline = false;
    this.bViewOutline = false;
    this.bViewItem = false;

    this._iLimitAttachLinks = 0;
    this._sLimitAttachLinksErr = '';
    this._oAttachedLinks = {};
    //--- Links whose preview could not be made: they are not asked for again while the form is open.
    this._oAttachLinksFailed = {};
    //--- How long a form waits for a link's preview (ms) before it lets the post go without it.
    this._iAttachLinkTimeout = 15000;
}

BxTimelineMain.prototype.updateOptions = function(oOptions) {
    var $this = this;
    Object.keys(oOptions).map(function(sOption) {
        var sField = '_' + sOption;
        if($this[sField] != undefined)
            $this[sField] = oOptions[sOption];
    });
};

BxTimelineMain.prototype.initView = function() {
    //Do some basic initialization here.
};

BxTimelineMain.prototype.initVideos = function(oParent) {
    oParent.find('iframe').load(function() {
        $(this).height(($(this).contents().find('video').height()) + 'px');
    });
};

BxTimelineMain.prototype.isMasonry = function() {
    return this.oView.find('.' + this.sClassItems).hasClass(this.sClassMasonry);
};

BxTimelineMain.prototype.isMasonryEmpty = function() {
    return this.oView.find('.' + this.sClassItems + ' .' + this.sClassItem).length == 0;
};

BxTimelineMain.prototype.initMasonry = function(onComplete) {
    var $this = this;
    var oHolder = this.oView.find('.' + this.sClassItems);

    var oItems = oHolder.find('.' + this.sClassItem);
    if(oItems.length == 0) 
        return;

    oItems.resize(function(){
            $this.reloadMasonry();
    }).find('.bx-tl-item-text .bx-tl-content').bxCheckOverflowHeight(this.sSP + '-overflow', function(oElement) {
            $this.onFindOverflow(oElement);
    });

    oHolder.addClass(this.sClassMasonry).masonry({
      itemSelector: '.' + this.sClassItem,
      columnWidth: '.' + this.sSP + '-grid-sizer'
    }).masonry('once', 'layoutComplete', function() {
        if(typeof onComplete === 'function')
            onComplete(oItems);
    });
};

BxTimelineMain.prototype.destroyMasonry = function() {
    this.oView.find('.' + this.sClassItems).removeClass(this.sClassMasonry).masonry('destroy');
};

BxTimelineMain.prototype.appendMasonry = function(oItems, onComplete) {
    var $this = this;
    var oItems = $(oItems);
    oItems.resize(function(){
            $this.reloadMasonry();
    }).find('iframe').load(function() {
            $this.reloadMasonry();
    }).find('img.' + this.sSP + '-item-image').load(function() {
            $this.reloadMasonry();
    });

    var oHolder = this.oView.find('.' + this.sClassItems).masonry('layout').append(oItems);
    if(!this.isMasonry())
        this.initMasonry(onComplete);
    else
        oHolder.masonry('appended', oItems).masonry('layout').masonry('once', 'layoutComplete', function() {
            if(typeof onComplete === 'function')
                onComplete(oItems);
        });
};

BxTimelineMain.prototype.prependMasonry = function(oItems, onComplete) {
    var $this = this;
    var oItems = $(oItems);
    oItems.resize(function(){
        $this.reloadMasonry();
    }).find('iframe').load(function() {
        $this.reloadMasonry();
    }).find('img.' + this.sSP + '-item-image').load(function() {
        $this.reloadMasonry();
    });

    var oHolder = this.oView.find('.' + this.sClassItems).masonry('layout').prepend(oItems);
    if(!this.isMasonry())
        this.initMasonry(onComplete);
    else
        oHolder.masonry('prepended', oItems).masonry('layout').masonry('once', 'layoutComplete', function() {
            if(typeof onComplete === 'function')
                onComplete(oItems);
        });
};

BxTimelineMain.prototype.removeMasonry = function(oItems, onRemove) {
    var $this = this;
    var oItems = $(oItems);

    var oHolder = this.oView.find('.' + this.sClassItems);
    if(typeof onRemove === 'function')
        oHolder.masonry('once', 'removeComplete', onRemove);

    oHolder.masonry('remove', oItems).masonry('layout');
};

BxTimelineMain.prototype.reloadMasonry = function() {
    this.oView.find('.' + this.sClassItems).masonry('reloadItems').masonry('layout');
};

BxTimelineMain.prototype.initFlickityImages = function(oParent, sSelectorItemImage) {
    var sItem = sSelectorItemImage ? sSelectorItemImage : 'div.' + this.sClassItemImage;
    if(oParent.find(sItem).length <= 1)
        return;

    var oCarousel = oParent;
    this.initFlickityImageCells(oCarousel, sItem);
    this.syncFlickityFocus(oCarousel);
};

BxTimelineMain.prototype.initFlickityImageCells = function(oCarousel, sItem) {
    var oImages = oCarousel.find(sItem + ' img');
    // imagesLoaded probes src even when the browser chose another srcset candidate.
    // The slide's own load event below already resizes the carousel.
    var bResponsiveGuest = document.body.classList.contains('bx-user-unauthorized') && oImages.is('[srcset]');

    oCarousel.flickity({
        cellSelector: sItem,
        cellAlign: 'left',
        imagesLoaded: !bResponsiveGuest,
        wrapAround: true,
        pageDots: false
    });

    oImages.on('load error', function() {
        oCarousel.flickity('resize');
    });
};

BxTimelineMain.prototype.initFlickityVideos = function(oParent) {
    var sItem = 'div.' + this.sClassItemVideo;
    if(oParent.find(sItem).length <= 1)
        return;

    var oCarousel = oParent;

    oCarousel.flickity({
        cellSelector: sItem,
        cellAlign: 'left',
        imagesLoaded: true,
        wrapAround: true,
        pageDots: false
    });
    this.syncFlickityFocus(oCarousel);

    oCarousel.find(sItem + ' video').each(function() {
        this.addEventListener('loadedmetadata', function() {
            oCarousel.flickity('resize');
        }, true);
    });
};

BxTimelineMain.prototype.initFlickityAttachments = function(oParent) {
    var sItem = 'div.' + this.sClassItemAttachment;
    if(oParent.find(sItem).length <= 1)
        return;

    var oCarousel = oParent;
    this.initFlickityImageCells(oCarousel, sItem);
    this.syncFlickityFocus(oCarousel);

    oCarousel.find(sItem + ' video').each(function() {
        this.addEventListener('loadedmetadata', function() {
            oCarousel.flickity('resize');
        }, true);
    });
};

/**
 * Flickity hides the slides that aren't showing from assistive technology (aria-hidden), but the links and players in
 * them stay in the tab order, so Tab would stop on something nobody can see or hear. They leave it while their slide
 * is hidden and come back when it shows; the Previous and Next buttons reach them.
 */
BxTimelineMain.prototype.syncFlickityFocus = function(oCarousel) {
    var sFocusable = 'a[href], button, input, select, textarea, iframe, audio[controls], video[controls], [tabindex]';

    var fSync = function() {
        oCarousel.find('.flickity-cell').each(function() {
            var bHidden = this.getAttribute('aria-hidden') == 'true';

            $(this).find(sFocusable).each(function() {
                var oElement = $(this);
                var bOut = oElement.is('[data-bx-tabindex]');
                if(bHidden && !bOut)
                    oElement.attr('data-bx-tabindex', oElement.attr('tabindex') || '').attr('tabindex', '-1');
                else if(!bHidden && bOut) {
                    var sTabindex = oElement.attr('data-bx-tabindex');
                    oElement.removeAttr('data-bx-tabindex');
                    if(sTabindex)
                        oElement.attr('tabindex', sTabindex);
                    else
                        oElement.removeAttr('tabindex');
                }
            });
        });
    };

    oCarousel.on('select.flickity', fSync);
    fSync();
};

BxTimelineMain.prototype.initFlickity = function(oView) {
    var $this = this;

    //--- init Flickity for images (may be used in header section)
    oView.find('.' + this.sClassItem + ' .' + this.sClassItemImages + '.' + this.sSP + '-ii-gallery').each(function() {
        $this.initFlickityImages($(this));
    });

    //--- init Flickity for videos (may be used in header section)
    oView.find('.' + this.sClassItem + ' .' + this.sClassItemVideos + '.' + this.sSP + '-iv-gallery').each(function() {
        $this.initFlickityVideos($(this));
    });

    //--- init Flickity for attachments (images and video in attachments seation)
    oView.find('.' + this.sClassItem + ' .' + this.sClassItemAttachments + '.' + this.sSP + '-ia-gallery').each(function() {
        $this.initFlickityAttachments($(this));
    });

    //--- init Flickity for attachments (files in attachments seation) - DISABLED for now
    if(this._bScrollForFiles) {
        oView.find('.' + this.sClassItem + ' .' + this.sClassItemAttachments + '.' + this.sSP + '-iaf-gallery').each(function() {
            $this.initFlickityAttachments($(this));
        });
    }
};

BxTimelineMain.prototype.initFlickityByItem = function(oItem) {
    //--- init Flickity for images (may be used in header section)
    var oGalleryImages = $(oItem).find('.' + this.sClassItemImages + '.' + this.sSP + '-ii-gallery');
    if(oGalleryImages.length > 0)
        this.initFlickityImages(oGalleryImages);

    //--- init Flickity for videos (may be used in header section)
    var oGalleryVideos = $(oItem).find('.' + this.sClassItemVideos + '.' + this.sSP + '-iv-gallery');
    if(oGalleryVideos.length > 0)
        this.initFlickityVideos(oGalleryVideos);

    //--- init Flickity for attachments (images and video in attachments seation)
    var oGalleryAttachments = $(oItem).find('.' + this.sClassItemAttachments + '.' + this.sSP + '-ia-gallery');
    if(oGalleryAttachments.length > 0)
        this.initFlickityAttachments(oGalleryAttachments);
};

BxTimelineMain.prototype.initTrackerInsertSpace = function(sFormId, iEventId)
{
    var $this = this;
    var oForm = $('#' + sFormId);
    var oTextarea = oForm.find('textarea');

    // An edit form tracks links on the view, but the Delete button belongs to the post controller.
    oForm.data('bx_link_tracker', this);
    this._oAttachedLinks = {};
    this._oAttachLinksFailed = {};
    // Only actual cards occupy slots when reopening an edit or a validation error.
    oForm.find('input[name="link[]"]').each(function() {
        $this._oAttachedLinks['id:' + this.value] = this.value;
    });
    if(!iEventId && oForm.find('input[name="preview_removed"]').val() === '1')
        this.parseContent(oForm, iEventId, oTextarea.val() || '', false);

    if (typeof window.glOnSpaceEnterInEditor === 'undefined')
        window.glOnSpaceEnterInEditor = [];    

    window.glOnSpaceEnterInEditor.push(function(sData, sSelector) {
        if(!oTextarea.is(sSelector))
            return;

        $this.parseContent(oForm, iEventId, sData, true);
    });
};

BxTimelineMain.prototype.initTrackerInsertImage = function(sFormId)
{
    var $this = this;

    var oForm = $('#' + sFormId);
    var oTextarea = oForm.find('textarea');
    
    if (typeof window.glOnInsertImageInEditor === 'undefined')
        window.glOnInsertImageInEditor = [];

    window.glOnInsertImageInEditor.push(function (oFile, sSelector) {
        if(!oTextarea.is(sSelector))
            return false;
        
        const oFormData = new FormData();
        oFormData.append('file', oFile);
        oFormData.append('u', $this._sAutoUploader);
        oFormData.append('uid', $this._sAutoUploaderId);

        fetch($this._sActionsUrl + 'auto_attach_insertion/', {method: "POST", body: oFormData})
        .then(response => response.json())
        .then(result => {
            processJsonData(result)
        });
        return true;
    });
};

BxTimelineMain.prototype.dismissLinkPreview = function(oForm, oItem, sUrl)
{
    // Keep the URL in the editor, without submitting the old ID during the hide animation.
    const input = oItem.find('input[name="link[]"]');
    delete this._oAttachedLinks['id:' + input.val()];
    input.remove();
    const dismissed = oForm.data('bx_ignored_preview_urls') || new Set();
    for (const url of [sUrl, oItem.data('bx_preview_source')]) {
        if (!url)
            continue;
        dismissed.add(url);
        delete this._oAttachedLinks[url];
    }
    oForm.data('bx_ignored_preview_urls', dismissed);
    oForm.find('input[name="preview_removed"]').val('1');
};

BxTimelineMain.prototype.parseContent = function(oForm, iId, sData, bPerformAttach)
{
    var oExp, aMatch = null;
    const ignored = oForm.data('bx_ignored_preview_urls') || new Set();
    if(!bPerformAttach)
        oForm.data('bx_ignored_preview_urls', ignored);

    oExp = new RegExp(bx_get_regexp('tag'), "ig");
    sData = sData.replace(oExp, '');

    oExp = new RegExp(bx_get_regexp('mention'), "ig");
    sData = sData.replace(oExp, '');

    oExp = new RegExp(bx_get_regexp('url'), "ig");
    while(aMatch = oExp.exec(sData)) {
        var sUrl = aMatch[0].replace(/^(\s|(&nbsp;))+|(\s|(&nbsp;))+$/gm,'');        
        // Existing text may include plain links with no corresponding card.
        if(!bPerformAttach)
            ignored.add(sUrl);
        if(ignored.has(sUrl))
            continue;

        if(!sUrl.length || this._oAttachedLinks[sUrl] != undefined || this._oAttachLinksFailed[sUrl] != undefined || (this._iLimitAttachLinks != 0 && Object.keys(this._oAttachedLinks).length >= this._iLimitAttachLinks))
            continue;

        //--- Mark that 'attach link' process was started.
        this._oAttachedLinks[sUrl] = 0;

        this.lockForm(oForm);
        this.addAttachLink(oForm, iId, sUrl);
    }
};

BxTimelineMain.prototype.lockForm = function(oForm)
{
    if(this.isLockedForm(oForm))
        return;

    oForm.attr('bx_form_locked', 1).find('input[type="submit"],button[type="submit"]').addClass('bx-btn-disabled');
};

BxTimelineMain.prototype.unlockForm = function(oForm)
{
    if(!this.isLockedForm(oForm))
        return;

    oForm.removeAttr('bx_form_locked').find('input[type="submit"],button[type="submit"]').removeClass('bx-btn-disabled');
};

BxTimelineMain.prototype.isLockedForm = function(oForm)
{
    return oForm.attr('bx_form_locked') == 1;
};

/**
 * A link's preview was asked for: the form waits for it (see parseContent, which locks the form).
 */
BxTimelineMain.prototype.onAttachLinkStart = function(oForm)
{
    oForm.data('bx_links_pending', (Number.parseInt(oForm.data('bx_links_pending'), 10) || 0) + 1);
};

/**
 * A link's preview came, or will not come (no preview for the page, the request failed or took
 * too long). The form is unlocked once none of its links is waited for, so a failed preview
 * never keeps a post from being sent, and one preview that came doesn't unlock the form while
 * another is still on its way.
 */
BxTimelineMain.prototype.onAttachLinkEnd = function(oForm, sUrl, mixedId)
{
    if(mixedId) {
        this._oAttachedLinks[sUrl] = mixedId;
    }
    else {
        //--- It takes no place among the attached links, and is not asked for on every Space again.
        delete this._oAttachedLinks[sUrl];
        this._oAttachLinksFailed[sUrl] = 1;
    }

    var iPending = Math.max((Number.parseInt(oForm.data('bx_links_pending'), 10) || 0) - 1, 0);
    oForm.data('bx_links_pending', iPending);
    if(iPending == 0) {
        this.unlockForm(oForm);
    }
};

BxTimelineMain.prototype.addAttachLink = function(oElement, iId, sUrl)
{
    if(!sUrl || (this._iLimitAttachLinks != 0 && Object.keys(this._oAttachedLinks).length > this._iLimitAttachLinks))
        return;

    var $this = this;
    var oForm = $(oElement);
    var oData = this._getDefaultData();
    oData['url'] = sUrl;
    if(iId != undefined)
        oData['event_id'] = iId;

    this.onAttachLinkStart(oForm);

    jQuery.ajax({
        type: 'POST',
        url: this._sActionsUrl + 'add_attach_link/',
        data: oData,
        dataType: 'json',
        //--- The site reads the linked page, which may answer slowly or never.
        timeout: this._iAttachLinkTimeout
    }).done(function(oData) {
        var iEventId = 0;
        if(oData?.event_id != undefined) {
            iEventId = Number.parseInt(oData.event_id, 10);
        }

        if(!oData?.id || !oData.item || !String(oData.item).trim().length) {
            $this.onAttachLinkEnd(oForm, sUrl, 0);
            return;
        }

        // The provider can return a different URL from the one in the editor.
        var oItem = $(oData.item).data('bx_preview_source', sUrl).hide();
        $('#' + $this._aHtmlIds['attach_link_form_field'] + iEventId).prepend(oItem).find('#' + oItem.attr('id')).bx_anim('show', $this._sAnimationEffect, $this._sAnimationSpeed, function() {
            $(this).bxProcessHtml();
        });

        //--- Mark that 'attach link' process was finished.
        $this.onAttachLinkEnd(oForm, sUrl, oData.id);
    }).fail(function() {
        //--- A network error, an error page, a timeout: the post goes without this preview.
        $this.onAttachLinkEnd(oForm, sUrl, 0);
    });
};

BxTimelineMain.prototype.onFindOverflow = function(oElement) {
    $(oElement).after($(oElement).parents('.' + this.sClassView + ':first').find('.' + this.sSP + '-content-show-more:hidden:first').clone().show());
};

BxTimelineMain.prototype.loadingInButton = function(e, bShow) {
    if($(e).length)
        bx_loading_btn($(e), bShow);
    else
        bx_loading($('body'), bShow);	
};

BxTimelineMain.prototype.loadingInItem = function(e, bShow) {
    var oParent = $('body');
    if($(e).length)
        oParent = !$(e).hasClass(this.sClassItem) ? $(e).parents('.' + this.sClassItem + ':first') : $(e);

    bx_loading(oParent.find('.' + this.sClassItemCnt), bShow);
};

BxTimelineMain.prototype.loadingInBlock = function(e, bShow) {
    var oParent = $(e).length ? $(e).parents('.bx-db-container:first') : $('body'); 
    bx_loading(oParent, bShow);
};

BxTimelineMain.prototype.loadingInBlockHeaderCustom = function(e, bShow) {
    var oParent = $(e).length ? $(e).parents('.bx-tl-v-header:first') : $('body'); 
    bx_loading(oParent, bShow);
};

BxTimelineMain.prototype.loadingInPopup = function(e, bShow) {
    var oParent = $(e).length ? $(e).parents('.bx-popup-content:first') : $('body'); 
    bx_loading(oParent, bShow);
};

BxTimelineMain.prototype.loadingIn = function(e, bShow) {
    var oElement = $(e);
    var bElement = oElement.length > 0;

    if(bElement && oElement.hasClass('bx-btn'))
        this.loadingInButton(e, bShow);
    else if(bElement && (oElement.hasClass(this.sClassItem) || oElement.parents('.' + this.sClassItem + ':first').length > 0))
        this.loadingInItem(e, bShow);
    else if(bElement && oElement.parents('.bx-popup-content:first').length > 0)
        this.loadingInPopup(e, bShow);
    else if(bElement && oElement.parents('.bx-db-container:first').length > 0)
        this.loadingInBlock(e, bShow);
    else if(bElement && oElement.parents('.bx-tl-v-header:first').length > 0)
        this.loadingInBlockHeaderCustom(e, bShow);
    else 
        bx_loading($('body'), bShow);
};

BxTimelineMain.prototype._loading = function(e, bShow) {
    var oParent = $(e).length ? $(e) : $('body'); 
    bx_loading(oParent, bShow);
};

BxTimelineMain.prototype._getViewObject = function(oElement) {
    oElement = $(oElement);

    var oView = oElement;
    if(oView.hasClass(this.sClassView))
        return oView;

    oView = oElement.parents('.' + this.sClassView + ':first');
    if(oView.hasClass(this.sClassView))
        return oView;

    oView = oElement.parents('.bx-page-block-container:first').find('.' + this.sClassView + ':first');
    if(oView.hasClass(this.sClassView))
        return oView;

    return null;
};

BxTimelineMain.prototype._getView = function(oElement) {
    var oView = this._getViewObject(oElement);
    if(!oView || oView.length == 0)
        return '';

    if(oView.hasClass(this.sClassView + '-item'))
        return 'item';

    if(oView.hasClass(this.sClassView + '-timeline'))
        return 'timeline';

    if(oView.hasClass(this.sClassView + '-outline'))
        return 'outline';

    if(oView.hasClass(this.sClassView + '-search'))
        return 'search';

    return '';
};

BxTimelineMain.prototype._getName = function(oData, oRules)
{
    oRules = jQuery.extend({}, oRules);

    var bWithView = oRules.with_view === undefined || oRules.with_view === true;
    var bWithType = oRules.with_type === undefined || oRules.with_type === true;
    var bWithOwner = oRules.with_owner !== undefined && oRules.with_owner === true;
    var sGlue = oRules.glue !== undefined && oRules.glue ? oRules.glue : '_';

    var aAddons = [];
    if(oData['name'])
        aAddons.push(oData['name']);
    else {
        if(bWithView && oData['view'])
            aAddons.push(oData['view']);

        if(bWithType && oData['type'])
            aAddons.push(oData['type']);
    }

    if(bWithOwner)
        aAddons.push(this._iOwnerId);

    return aAddons.length > 0 ? aAddons.join(sGlue) : '';
};

BxTimelineMain.prototype._getHtmlId = function(sKey, oData, oRules)
{
    oRules = jQuery.extend({}, oRules);

    var bWhole = oRules.whole === undefined || oRules.whole === true;
    var bHash = oRules.hash === undefined || oRules.hash === true;
    var sGlue = oRules.glue !== undefined && oRules.glue ? oRules.glue : '_';

    var sHtmlId = this.sId  + sGlue + sKey + sGlue + this._getName(oData, oRules) + (!bWhole ? sGlue : '');
    if(!bHash)
        sHtmlId = sHtmlId.substr(1);

    return sHtmlId.replace(new RegExp(sGlue, 'g'), '-');
};

BxTimelineMain.prototype._getDefaultData = function() {
    var oDate = new Date();
    return jQuery.extend({}, this._oRequestParams, {_t:oDate.getTime()});
};


BxTimelineMain.prototype._getPost = function(oView, iId, aParams) {
    var $this = this;
    var oData = this._getDefaultData();
    oData = jQuery.extend({}, oData, {js_object: this._sObjName, id: iId}, aParams != undefined ? aParams : {});

    this.loadingInBlock(oView, true);

    jQuery.post (
        this._sActionsUrl + 'get_post/',
        oData,
        function(oData) {
            $this.loadingInBlock(oView, false);

            processJsonData(oData);
        },
        'json'
    );
};

/**
 * Allows to attache callback functions on Get Post event
 * @param oView
 * @param iId
 * @param aParams
 */
BxTimelineMain.prototype.onGetPost = function(oView, iId, aParams) {
    const mixedCallback = this.aGetPostCallbacks;

    if (!mixedCallback)
        return;

    if (typeof mixedCallback === 'function')
        mixedCallback(oView, iId, aParams);

    if (Array.isArray(mixedCallback)){
        for (let i in mixedCallback) {
            if (typeof mixedCallback[i] === 'function')
                mixedCallback[i](oView, iId, aParams);
        }
    }
}
