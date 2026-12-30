/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Albums Albums
 * @ingroup     UnaModules
 *
 * @{
 */

Array.prototype.indexOfMediaObject = function (iMediaId) {
    var iLength = this.length;
    for (var i=0 ; i < iLength ; ++i) {
        if (iMediaId == this[i]['media-id'])
            return i;
    }
    return -1;
}

function bx_albums_open_gallery(eve, e, sContext, aItems) {
    
    eve.preventDefault ? eve.preventDefault() : eve.returnValue = false;

    var options = {};

    var fnProcessRetina = function (o) {
        var dpr = ((window.glBxDisableRetina !== undefined && window.glBxDisableRetina) || window.devicePixelRatio === undefined ? 1 : window.devicePixelRatio);
        if (dpr < 2)
            return o;
        o.w *= 2;
        o.h *= 2;
        return o;
    }

    if (!aItems.length) // no images - no concert!
        return false;

    options.dataSource = aItems;
    options.pswpModule = PhotoSwipe;
    options.preload = [1,2];
    options.showHideAnimationType = 'none';

    options.mainClass = 'bx-def-z-index-overlay';
    var lightbox = new PhotoSwipeLightbox(options);
    lightbox.init();

    lightbox.addFilter('numItems', (numItems) => {
        return aItems.length;
    });
    lightbox.addFilter('itemData', (itemData, index) => {
        return aItems[index];
    });
    const actions = $(e).closest('.bx-layout-wrapper').find('[data-album-actions]').filter(function() {
        return this.dataset.albumActions === e.dataset.mediaId && $(this).is(':visible');
    }).first();
    const block = actions.closest('.bx-page-block-container');
    if (block.length)
        bx_albums_gallery_actions(lightbox, block, actions);

    lightbox.on('close', () => {
        const { pswp }  = lightbox;
        bx_albums_reload_page(pswp.currSlide.data.url, pswp.currSlide.data.alt, true, true);
    });

    lightbox.loadAndOpen(aItems.indexOfMediaObject($(e).attr('data-media-id')));
}

// Reuse the current Studio block. Request the same block on the destination
// page for other slides so the page checks access and renders the correct media menu.
function bx_albums_gallery_actions(lightbox, block, actions) {
    const blockId = block.attr('id')?.match(/^bx-page-block-(\d+)$/)?.[1];
    if (!blockId)
        return;

    const original = actions.closest('.bx-db-container', block[0])[0] || actions[0];
    const marker = document.createComment('album actions');
    let request, panel, timer;
    const clear = () => {
        clearTimeout(timer);
        request?.abort();
        if (marker.parentNode)
            marker.replaceWith(original);
        $(panel).empty();
    };

    lightbox.on('keydown', event => {
        if ($(event.originalEvent.target).closest('.bx-popup-applied').length)
            event.preventDefault();
    });
    lightbox.on('uiRegister', () => {
        lightbox.pswp.ui.registerElement({
            name: 'album-actions',
            appendTo: 'root',
            isButton: false,
            onInit: element => {
                panel = element;
                panel.classList.add('bx-popup-width', 'bx-popup-color-bg', 'bx-def-border-radius-block');
                element.addEventListener('click', event => event.stopPropagation());
            }
        });
    });
    lightbox.on('change', () => {
        clear();
        const slide = lightbox.pswp.currSlide.data;
        if (!panel || !slide.src)
            return;

        const id = String(slide['media-id']);
        if (id === actions[0].dataset.albumActions) {
            original.replaceWith(marker);
            panel.append(original);
            return;
        }

        const url = new URL(slide.url, location.href);
        if (url.origin !== location.origin)
            return;

        url.searchParams.set('dynamic', 'tab');
        url.searchParams.set('pageBlock', blockId);
        const render = html => {
            if (!panel.isConnected || slide !== lightbox.pswp?.currSlide.data)
                return;

            const template = document.createElement('template');
            template.innerHTML = html;
            if (template.content.querySelector('base, title:not(svg title)') ||
                template.content.querySelector('[data-album-actions]')?.dataset.albumActions !== id)
                return;

            const target = document.createElement('div');
            panel.append(target);
            bx_html_async(target, html, () => {
                if (target.isConnected)
                    $(target).bxProcessHtml();
            });
        };
        timer = setTimeout(() => {
            request = $.get(url.href, render, 'html');
        }, 150);
    });
    lightbox.on('close', clear);
}

function bx_albums_reload_page(sUrl, sTitle, bChangeHistory, bChangeContent) {

    // if HTML5 history API isn't supported then use href attribute in the link
    if (!(window.history && history.pushState))
        return true; // when onclick returns true, page is reloaded using href attribute

    // reload all blocks on the page using AJAX
    if ('undefined' === typeof(bChangeContent) || bChangeContent) {
        $('.bx-layout-wrapper .bx-page-block-container').each(function () {
            var iId = parseInt($(this).attr('id').replace('bx-page-block-',''));
            if (iId)
                loadDynamicBlock(iId, sUrl);
        });
    }

    if (glBxAlbumsActualUrl == sUrl)
        return false;

    // remember actual url, to not load it twice
    glBxAlbumsActualUrl = sUrl;

    // change history
    if ('undefined' === typeof(bChangeHistory) || bChangeHistory) {
        if ('undefined' === typeof(sTitle))
            sTitle = null;
        if (window.History && History.Adapter) {
            History.pushState({title:sTitle, url:sUrl}, sTitle, sUrl);
        } else {
            history.pushState({bxAlbumsTitle: sTitle}, '', sUrl);
            glBxAlbumsActualUrl = location.href;
            if (sTitle)
                document.title = sTitle;
        }
    }

    return false; // when onclick returns false, href attr isn't used
}

$(document).ready(function () {
    glBxAlbumsActualUrl = location.href;

    if (!window.History || !History.Adapter) {
        var sInitialTitle = document.title;
        $(window).off('popstate.bxAlbums').on('popstate.bxAlbums', function (event) {
            // HTMX can replace the viewer without unloading the window.
            var oState = event.originalEvent && event.originalEvent.state;
            if ((oState && oState.htmx) || !$('.bx-albums-media-view').length)
                return;

            // A fragment change within the same picture needs no block reload.
            if (glBxAlbumsActualUrl.split('#')[0] === location.href.split('#')[0])
                return;

            document.title = oState && oState.bxAlbumsTitle || sInitialTitle;
            bx_albums_reload_page(location.href, document.title, false);
        });
        return;
    }

    // listen when we press back and forward buttons in browser
    History.Adapter.bind(window, 'statechange', function(event) { 
        var oState = History.getState();        
        if ('undefined' === typeof(oState) || glBxAlbumsActualUrl == oState.url)
            return;

        if ($('.pswp:visible').length && 'undefined' !== typeof(glBxAlbumsGallery)) {
            var a = /id=(\d+)/.exec(document.location);
            if (a && a.length > 0 && a[1]) {
                for (var i in glBxAlbumsGallery.items) {
                    if (glBxAlbumsGallery.items[i]['media-id'] != a[1])
                        continue;
                    glBxAlbumsGallery._bx_albums_skip_history = true;
                    glBxAlbumsGallery.goTo(i);
                    break;
                }
                        
            }
        } else {
            bx_albums_reload_page(oState.url, oState.title, false);
        }
    });
});

/** @} */
