/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

function processJsonData(oData) {
	var fContinue = function(oData) {
		if(oData && oData.reload != undefined && parseInt(oData.reload) == 1)
	    	document.location = document.location;

	    if(oData && oData.redirect != undefined && oData.redirect.length != 0)
	    	document.location = oData.redirect;

	    if(oData && oData.popup != undefined) {
	    	var oPopup = null;
	    	var oOptions = {
	            fog: {
					color: '#fff',
					opacity: .7
	            },
	            closeOnOuterClick: false
	        };

	    	if(typeof(oData.popup) == 'object') {
	    		oOptions = $.extend({}, oOptions, oData.popup.options);
	    		oPopup = $(oData.popup.html);
	    	}
	    	else 
	    		oPopup = $(oData.popup);

            if ('undefined' !== typeof(bx_editor_remove_all))
                bx_editor_remove_all($('#' + oPopup.attr('id')));
            
	    	$('#' + oPopup.attr('id')).remove();
	        oPopup.hide().prependTo('body').bxProcessHtml().dolPopup(oOptions);
	    }

	    if(oData && oData.form != undefined && oData.form_id != undefined)
	    	$('form#' + oData.form_id).replaceWith(oData.form).bxProcessHtml();

	    if (oData && oData.eval != undefined)
	        eval(oData.eval);
	};

	// A reply can name its interface sound: 'error', or {cue: 'success', emphasis: 'subtle'}. It plays now, before any alert.
	if(oData && oData.cue != undefined)
		bx_sound(typeof(oData.cue) == 'object' ? oData.cue.cue : oData.cue, typeof(oData.cue) == 'object' ? oData.cue : undefined);

	if(oData && oData.object != undefined && oData.grid != undefined)
		if(glGrids[oData.object] != undefined)
			glGrids[oData.object].processJson(oData);

	if(oData && oData.message != undefined && oData.message.length != 0)
		bx_alert(oData.message, function() {
			fContinue(oData);
		});
	else if(oData && oData.msg != undefined && oData.msg.length != 0)
		bx_alert(oData.msg, function() {
			fContinue(oData);
		});
    else if(oData && oData.toast != undefined && oData.toast.length != 0) {
        // A success doesn't block: it shows as a toast, on the next page when the reply reloads or redirects.
        if((oData.reload != undefined && Number.parseInt(oData.reload) == 1) || (oData.redirect != undefined && oData.redirect.length != 0))
            bx_toast_next_page(oData.toast);
        else
            bx_toast(oData.toast);

        fContinue(oData);
    }
	else
		fContinue(oData);
};

function getHtmlData( elem, url, callback, method, confirmation, values, loading)
{
    var fPerform = function() {
		// in most cases it is element ID, in other cases - object of jQuery
		if (typeof elem == 'string')
		    elem = '#' + elem; // create selector from ID

		var $block = $(elem);

		var blockPos = $block.css('position');

		$block.css('position', 'relative'); // set temporarily for displaying "loading icon"

        if ('undefined' === typeof(loading) || loading) {
    		bx_loading_content($block, true);
	    	var $loadingDiv = $block.find('.bx-loading-ajax');

    		var iLeftOff = parseInt(($block.innerWidth() / 2.0) - ($loadingDiv.outerWidth()  / 2.0));
	    	var iTopOff  = parseInt(($block.innerHeight() / 2.0) - ($loadingDiv.outerHeight()));
		    if (iTopOff<0) iTopOff = 0;

    		$loadingDiv.css({
	    	    position: 'absolute',
		        left: iLeftOff,
    		    top:  iTopOff
	    	});
        }

		// Scripts in the response are loaded without blocking the page, see bx_html_async.
		if (undefined != method && (method == 'post' || method == 'POST')) {
            if (typeof values == 'undefined')
                values = {};
		    $.post(url, values, function(data) {
		        bx_html_async($block, data, function() {
		            $block.css('position', blockPos).bxProcessHtml();

		            if (typeof callback == 'function')
		                callback.apply($block);
		        });
		    });		
		} 
		else {
		    $.get(url + '&_r=' + Math.random(), function(data) {
		        bx_html_async($block, data, function() {
		            $block.css('position', blockPos).bxProcessHtml();

		            if (typeof callback == 'function')
		                callback.apply($block.get(0));
		        });
		    }, 'html');
		}
    };

    if (typeof(confirmation) != 'undefined' && confirmation)
    	bx_confirm(_t('_Are_you_sure'), fPerform);
    else 
    	fPerform();
}

function loadDynamicBlockAutoPaginate (e, iStart, iPerPage, sAdditionalUrlParams, sStartParamName, sPerPageParamName) {

    sUrl = location.href;
    sStartParamName = typeof sStartParamName !== 'undefined' ?  sStartParamName : 'start';
    sPerPageParamName = typeof sPerPageParamName !== 'undefined' ?  sPerPageParamName : 'per_page';

    sUrl = sUrl.replace(/start=\d+/, '').replace(/per_page=\d+/, '').replace(/[&\?]+$/, '');
    sUrl = bx_append_url_params(sUrl, sStartParamName + '=' + parseInt(iStart) + '&' + sPerPageParamName + '=' + parseInt(iPerPage));
    if ('undefined' != typeof(sAdditionalUrlParams))
        sUrl = bx_append_url_params(sUrl, sAdditionalUrlParams);

	if ($(e).parents('.bx-search-result-block-pagination').length > 0){
		$([document.documentElement, document.body]).animate({
			scrollTop: $(e).parents('.bx-search-result-block-pagination').first().offset().top
		}, 500);
	}
    return loadDynamicBlockAuto(e, sUrl);
}

function loadDynamicBlockAutoSort (e, sort, sAdditionalUrlParams) {

    sUrl = location.href;
    console.log(sort);

    sUrl = sUrl.replace(/sort=\d+/, '').replace(/[&\?]+$/, '');
    sUrl = bx_append_url_params(sUrl, 'sort' + '=' + sort);
    if ('undefined' != typeof(sAdditionalUrlParams))
        sUrl = bx_append_url_params(sUrl, sAdditionalUrlParams);

    if ($(e).parents('.bx-search-result-block-pagination').length > 0){
        $([document.documentElement, document.body]).animate({
            scrollTop: $(e).parents('.bx-search-result-block-pagination').first().offset().top
        }, 500);
    }
    return loadDynamicBlockAuto(e, sUrl);
}

/**
 * This function reloads page block automatically, 
 * just provide any element inside the block and this function will reload the block.
 * @param e - element inside the block
 * @return true on success, or false on error - particularly, if block isn't found
 */
function loadDynamicBlockAuto(e, sUrl, oPostData) {
    var oContainer = $(e).parents('.bx-page-block-container:first:not(.no-dynamic)');
    var sId = oContainer.attr('id');

    if ('undefined' == typeof(sUrl))
        sUrl = location.href;

    if (!sId || !sId.length)
        return false;

    var aMatches = sId.match(/\-(\d+)$/);
    if (!aMatches || !aMatches[1])
        return false;

    var oPaginate = oContainer.find('.bx-paginate'); 
    if(oPaginate.length > 0) {
    	var iStart = parseInt(oPaginate.attr('bx-data-start'));
    	var iPerPage = parseInt(oPaginate.attr('bx-data-perpage'));

    	var oParams = {};
    	if(!isNaN(iStart) && sUrl.indexOf('start') == -1)
    		oParams.start = iStart;
    	if(!isNaN(iPerPage) && sUrl.indexOf('per_page') == -1)
    		oParams.per_page = iPerPage;

    	sUrl = bx_append_url_params(sUrl, oParams);
    }

    loadDynamicBlock(parseInt(aMatches[1]), sUrl, oPostData);
    return true;
}

/**
 * Reload the current page block to show or hide a form secret field.
 * Reveal is POSTed with a CSRF token so it cannot be triggered by a GET param alone.
 * When the form is not inside a page block, the whole page is reloaded via POST.
 */
function bx_form_secret_toggle(e) {
    var oToggle = $(e);
    var bHide = oToggle.closest('.bx-form-secret').hasClass('bx-form-secret-shown');
    var sField = oToggle.attr('bx_form_secret_field');
    var sCsrfToken = oToggle.attr('bx_form_secret_csrf');

    var sUrl = location.href;
    try {
        var oUrl = new URL(sUrl);
        oUrl.searchParams.delete('form_secret_reveal');
        oUrl.searchParams.delete('csrf_token');
        sUrl = oUrl.toString();
    } catch (oErr) {
        sUrl = sUrl.replace(/([?&])form_secret_reveal=[^&]*/g, '$1').replace(/([?&])csrf_token=[^&]*/g, '$1').replace(/[?&]$/, '');
    }

    if (bHide) {
        if (!loadDynamicBlockAuto(e, sUrl))
            location.href = sUrl;
        return false;
    }

    var oData = {form_secret_reveal: sField};
    if (sCsrfToken)
        oData.csrf_token = sCsrfToken;

    return loadDynamicBlockAuto(e, sUrl, oData);
}

function loadDynamicBlock(iBlockID, sUrl, oPostData) {
    
    var oCallback = null;
    if($('#bx-page-block-' + iBlockID + ' .bx-base-unit-showcase-wrapper').length){
        oCallback = bx_showcase_view_init;
    }
    if (typeof oPostData != 'undefined' && oPostData)
        getHtmlData($('#bx-page-block-' + iBlockID), bx_append_url_params(sUrl, 'dynamic=tab&pageBlock=' + iBlockID), oCallback, 'post', false, oPostData);
    else
        getHtmlData($('#bx-page-block-' + iBlockID), bx_append_url_params(sUrl, 'dynamic=tab&pageBlock=' + iBlockID), oCallback);
    return true;
}

function loadDynamicPopupBlock(iBlockID, sUrl) {
    if (!$('#dynamicPopup').length) {
        $('<div id="dynamicPopup" style="display:none;"></div>').prependTo('body');
    }

    $('#dynamicPopup').load(
        (sUrl + '&dynamic=popup&pageBlock=' + iBlockID),
        function() {
            $(this).dolPopup({
                left: 0,
                top: 0
            });
        }
    );
}

function closeDynamicPopupBlock() {
    $('#dynamicPopup').dolPopupHide();
}

function loadDynamicBlockAsync(iBlockID, sUrl, fCallback, bLoading, bLazyLoad) {
    if(!sUrl)
        sUrl = document.location.href;

    var fLoadBlock = function(iBlockID, sUrl) {
        if(fCallback == undefined || fCallback == true)
            fCallback = onAsyncBlockLoad;

        getHtmlData($('#bx-page-block-' + iBlockID), bx_append_url_params(sUrl, 'dynamic=tab&pageBlock=' + iBlockID), fCallback, 'post', false, {
            includedCss: JSON.stringify(aIncludedCss), 
            includedJs: JSON.stringify(aIncludedJs)
        }, (bLoading != undefined && bLoading == true));
    };

    if(bLazyLoad == undefined || bLazyLoad == true) {
        const oObserver = new IntersectionObserver((aEntries, obs) => {
            aEntries.forEach(oEntry => {
                if(oEntry.isIntersecting) {
                    const oElement = oEntry.target;

                    fLoadBlock(iBlockID, sUrl);

                    obs.unobserve(oElement);
                }
            });
        }, {
            root: null,        // viewport
            threshold: 0.1     // trigger when 10% visible
        });

        document.querySelectorAll('.bx-db-placeholder-async').forEach(oElement => {
            oObserver.observe(oElement);
        });
    }
    else
        $(document).ready(function() {
            fLoadBlock(iBlockID, sUrl);
        });
}

function onAsyncBlockLoad() {
    var oBlock = $(this);

    if(!oBlock.html()) 
        oBlock.remove();
}

/**
 * Translate string
 */
function _t(s, arg0, arg1, arg2) {
    if (!window.aDolLang || !aDolLang[s])
        return s;

    cs = aDolLang[s];
    cs = cs.replace(/\{0\}/g, arg0);
    cs = cs.replace(/\{1\}/g, arg1);
    cs = cs.replace(/\{2\}/g, arg2);
    return cs;
}

function showPopupAnyHtml(sUrl, sId) {

    var oPopupOptions = {};

    if (!sId || !sId.length)
        sId = 'login_div';

    $('#' + sId).remove();
    $('<div id="' + sId + '" style="display: none;"></div>').prependTo('body').load(
        sUrl.match('^http[s]{0,1}:\/\/') ? sUrl : sUrlRoot + sUrl,
        function() {
            $(this).dolPopup(oPopupOptions);
        }
    );
}

function bx_loading_svg(sType, sClass) {
	sClass = sClass != undefined && sClass.length > 0 ? sClass : '';

	if(sUseSvgLoading != undefined && sUseSvgLoading.length > 0)
		return sUseSvgLoading.replace(new RegExp('__type__','g'), sType).replace(new RegExp('__class__','g'), sClass);

	var s = '';
	s += '<svg version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" viewBox="0 0 520 520" class="' + sClass + '" style="enable-background:new 0 0 520 520;" xml:space="preserve">';
	s += '<g class="' + sType + '">';
	s += '<g class="inner">';
	s += '<path class="p1" d="M152,260C152,260,152,260,152,260c0-59.8,48.4-108.4,108.1-108.4c43.3,0,80.9,25.6,97.9,62.4V107.3c-28-18.3-61.9-28.9-98.1-28.9C159.8,78.4,78.6,159.9,78.6,260c0,59.5,28.4,112.4,73.4,145.6V260z"/>';
	s += '<path class="p2" d="M368,114.4V260c0,59.8-48.4,108.4-108.1,108.4c-43.3,0-80.9-25.6-97.9-62.4v106.7c28,18.3,61.9,28.9,98.1,28.9c100.1,0,181.3-81.4,181.3-181.6C441.4,200.5,413,147.6,368,114.4z"/>';
	s += '</g>';
	s += '<g class="outer">';
	s += '<path class="p1" d="M146.9,106.7c-8.1-15-36.9-29.9-68.9-27.3v124.2C90,164.3,114.6,130.5,146.9,106.7z"/>';
	s += '<path class="p2" d="M373.1,413.3c8.1,15,36.7,29.9,68.9,27.3V316.4C429.8,355.7,405.4,389.5,373.1,413.3z"/>';
	s += '</g>';
	s += '</g>';
	s += '</svg>';
	return s;
}

function bx_loading_animate (e, aOptions) {
    e = $(e);
    if (!e.length)
        return false;
    if (e.find('.bx-sys-spinner').length)
        return false;
    return new Spinner(aOptions).spin(e.get(0));
}

/*
 * The loading indicator is the "connecting" Thinking orb (thinking-orbs by Libraries.dev, MIT,
 * plugins_public/thinking-orbs): a constellation of dots that wires itself, drawn on a canvas
 * by the package's framework-free engine. The engine has hand-tuned designs for 64, 32 and
 * 20px; each orb takes the largest one its box fits (bx_loading_orb_size) or the size in its
 * data-bx-orb-size attribute.
 *
 * Its ink is the canvas's CSS color, the theme's neutral foreground (.bx-loading-orb in
 * common.css). Near dots take that colour and far ones fade towards the background: white
 * on a light page, black on a dark one (html.dark). Orbs repaint when the colour scheme
 * changes. With reduced motion the orb is one still frame.
 *
 * The engine loads only when the first orb is shown (bx_loading_orb_load).
 */
var glBxOrbs = {module: null, loading: null, items: [], raf: 0, observer: null};

function bx_loading_orb(iSize)
{
    return '<canvas class="bx-loading-orb" aria-hidden="true"' + (iSize ? ' data-bx-orb-size="' + iSize + '"' : '') + '></canvas>';
}

/**
 * Start every orb inside the element (or the element itself) that isn't running yet.
 */
function bx_loading_orb_start(oElement)
{
    $(oElement).find('canvas.bx-loading-orb').addBack('canvas.bx-loading-orb').each(function() {
        var oCanvas = this;
        if(oCanvas.getAttribute('data-bx-orb-on'))
            return;

        oCanvas.setAttribute('data-bx-orb-on', 1);

        // An engine that fails to load leaves the box empty; nothing else depends on it.
        bx_loading_orb_load().then(function(oModule) {
            bx_loading_orb_add(oCanvas, oModule);
        }).catch(function() {});
    });
}

function bx_loading_orb_load()
{
    if(!glBxOrbs.loading)
        // Transition pages have no sUrlRoot; their <base> is the site root.
        glBxOrbs.loading = import(new URL('plugins_public/thinking-orbs/thinking-orbs.min.js', typeof sUrlRoot != 'undefined' ? sUrlRoot : document.baseURI).href).then(function(oModule) {
            glBxOrbs.module = oModule;
            return oModule;
        }, function(oError) {
            glBxOrbs.loading = null;
            throw oError;
        });

    return glBxOrbs.loading;
}

/**
 * The largest tuned size that fits the orb's box, 64 at most.
 */
function bx_loading_orb_size(oCanvas)
{
    var iSize = parseInt(oCanvas.getAttribute('data-bx-orb-size'), 10);
    if(iSize == 64 || iSize == 32 || iSize == 20)
        return iSize;

    var oBox = oCanvas.parentNode;
    var iFit = oBox ? Math.min(oBox.clientWidth || 64, oBox.clientHeight || 64) : 64;
    return iFit >= 64 ? 64 : (iFit >= 32 ? 32 : 20);
}

function bx_loading_orb_add(oCanvas, oModule)
{
    if(!oCanvas.isConnected)
        return;

    var iSize = bx_loading_orb_size(oCanvas);
    var oPreset = oModule.resolvePreset('connecting', iSize);
    var fDpr = Math.min(2, window.devicePixelRatio || 1);

    oCanvas.width = Math.round(iSize * fDpr);
    oCanvas.height = Math.round(iSize * fDpr);
    oCanvas.style.width = oCanvas.style.height = iSize + 'px';

    var oOrb = {
        canvas: oCanvas,
        context: oCanvas.getContext('2d'),
        size: iSize,
        dpr: fDpr,
        frame: oModule.MODE_FRAMES[oPreset.mode],
        opts: oPreset.opts,
        speed: oPreset.speed,
        dark: false,
        tint: null
    };
    if(!oOrb.context)
        return;

    bx_loading_orb_theme(oOrb);

    // Orbs whose canvas has left the page go here as well: with reduced motion no loop runs to drop them.
    glBxOrbs.items = glBxOrbs.items.filter(function(oItem) {
        return oItem.canvas.isConnected;
    });
    glBxOrbs.items.push(oOrb);
    bx_loading_orb_watch();

    if(bx_loading_orb_still())
        bx_loading_orb_paint(oOrb, 0.6);
    else if(!glBxOrbs.raf)
        glBxOrbs.raf = requestAnimationFrame(bx_loading_orb_tick);
}

/*
 * The visitor's accessibility preferences in this browser (the Accessibility menu in the footer and in "Your account"),
 * kept like the theme and the sounds level. Each is an on/off switch that starts at the system's setting
 * (prefers-contrast, prefers-reduced-motion); turning it saves the choice: localStorage 'bx-contrast' is 'more'
 * (Increase contrast on) or 'less' (off), 'bx-motion' is 'reduce' (Reduce motion on) or 'full' (off). <html> carries them as data-contrast and data-motion, set here in <head> before the page
 * is drawn, and the styles follow the attributes as they follow the system's settings (tailwind.css, common.css).
 */
var BX_A11Y_PREFS = {
    contrast: {key: 'bx-contrast', attr: 'data-contrast', values: ['more', 'less']},
    motion: {key: 'bx-motion', attr: 'data-motion', values: ['reduce', 'full']},
    density: {key: 'bx-density', attr: 'data-density', values: ['compact', 'default']}
};

/**
 * The visitor's choice for a preference ('contrast' or 'motion'): one of its values, or 'system'.
 */
function bx_a11y_pref(sName)
{
    var oPref = BX_A11Y_PREFS[sName];
    // A choice made on this page, kept also where the browser can't store it.
    if(oPref.chosen !== undefined)
        return oPref.chosen;

    var sValue = null;
    try {
        sValue = localStorage.getItem(oPref.key);
    }
    catch(e) {
        // no storage: the system's settings
    }

    return oPref.values.includes(sValue) ? sValue : 'system';
}

function bx_a11y_set_html()
{
    var oHtml = document.documentElement;
    for(var sName in BX_A11Y_PREFS) {
        var sValue = bx_a11y_pref(sName);
        if(sValue != 'system')
            oHtml.setAttribute(BX_A11Y_PREFS[sName].attr, sValue);
        else
            oHtml.removeAttribute(BX_A11Y_PREFS[sName].attr);
    }
}

bx_a11y_set_html();

/**
 * Sets a preference ('system' forgets the choice) and applies it at once, without a reload.
 */
function bx_a11y_set(sName, sValue)
{
    var oPref = BX_A11Y_PREFS[sName];
    if(!oPref)
        return;

    oPref.chosen = oPref.values.includes(sValue) ? sValue : 'system';
    try {
        if(oPref.chosen != 'system')
            localStorage.setItem(oPref.key, oPref.chosen);
        else
            localStorage.removeItem(oPref.key);
    }
    catch(e) {
        // no storage: the choice holds on this page only
    }

    bx_a11y_changed();
}

function bx_a11y_changed()
{
    bx_a11y_set_html();
    bx_reduced_motion_sync();
    bx_a11y_mark_switches();
}

/**
 * Sets the switches in every Accessibility menu (BxBaseFunctions::getAccessibilityMenu) to what applies now.
 */
function bx_a11y_mark_switches()
{
    if(typeof jQuery === 'undefined')
        return;

    $('[data-bx-a11y-switch]').each(function() {
        var bOn = bx_a11y_effective($(this).attr('data-bx-a11y-switch'));
        $(this).attr('data-bx-a11y-marked', '1').toggleClass('on', bOn).toggleClass('off', !bOn)
            .find('[role="switch"]').attr('aria-checked', bOn ? 'true' : 'false');
    });
}

/*
 * A switch is turned in the capture phase, before the forms' own switcher handler (jquery.webForms.js), which would
 * flip it back: it shows what applies, not a form value. A menu that came after the page loaded (a block loaded
 * later) is set before its popup opens.
 */
document.addEventListener('click', function(oEvent) {
    var oSwitch = oEvent.target.closest?.('[data-bx-a11y-switch] [role="switch"]');
    if(oSwitch) {
        oEvent.stopPropagation();
        oEvent.preventDefault();
        bx_a11y_toggle(oSwitch.closest('[data-bx-a11y-switch]').dataset.bxA11ySwitch);
        return;
    }

    if(document.querySelector('[data-bx-a11y-switch]:not([data-bx-a11y-marked])'))
        bx_a11y_mark_switches();
}, true);

/**
 * Whether a setting is on now: the visitor's choice, else what the browser (the system) asks for.
 */
function bx_a11y_effective(sName)
{
    var sPref = bx_a11y_pref(sName);
    if(sName == 'contrast')
        return sPref == 'system' ? !!window.matchMedia?.('(prefers-contrast: more)').matches : sPref == 'more';
    if(sName == 'density')
        return sPref == 'compact';

    return bx_prefers_reduced_motion();
}

/**
 * Turns a setting's switch: the opposite of what applies now becomes the visitor's choice (Off over the system's
 * setting too).
 */
function bx_a11y_toggle(sName)
{
    var bOn = !bx_a11y_effective(sName);
    if(sName == 'contrast')
        bx_a11y_set(sName, bOn ? 'more' : 'less');
    else if(sName == 'density')
        bx_a11y_set(sName, bOn ? 'compact' : 'default');
    else
        bx_a11y_set(sName, bOn ? 'reduce' : 'full');
}

// The switches follow the system's settings while there is no choice here.
['(prefers-contrast: more)', '(prefers-reduced-motion: reduce)'].forEach(function(sQuery) {
    window.matchMedia?.(sQuery).addEventListener?.('change', function() {
        bx_a11y_mark_switches();
    });
});

if(typeof jQuery !== 'undefined')
    $(document).ready(bx_a11y_mark_switches);

// A choice made in another tab applies here too.
window.addEventListener('storage', function(oEvent) {
    for(var sName in BX_A11Y_PREFS)
        if(oEvent.key === null || oEvent.key == BX_A11Y_PREFS[sName].key) {
            // the other tab's choice wins over one made here
            for(var sPref in BX_A11Y_PREFS)
                delete BX_A11Y_PREFS[sPref].chosen;
            return bx_a11y_changed();
        }
});

/**
 * Less motion: Reduce motion is on here (data-motion="reduce"), or the system asks for it and it isn't off here
 * (data-motion="full").
 */
function bx_prefers_reduced_motion()
{
    var sMotion = document.documentElement.dataset.motion;
    if(sMotion == 'reduce' || sMotion == 'full')
        return sMotion == 'reduce';

    return !!window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
}

/*
 * Less motion on request (Reduce motion, or the system's setting): jQuery's animations (fadeIn, slideDown, animate)
 * jump to their end and still call their callbacks. The styles do the same for CSS transitions and animations
 * (common.css). It follows the setting when it changes.
 */
function bx_reduced_motion_sync()
{
    if(typeof jQuery === 'undefined')
        return;

    jQuery.fx.off = bx_prefers_reduced_motion();
}

(function () {
    bx_reduced_motion_sync();

    if(window.matchMedia)
        window.matchMedia('(prefers-reduced-motion: reduce)').addEventListener('change', bx_reduced_motion_sync);
})();

function bx_loading_orb_still()
{
    return bx_prefers_reduced_motion();
}

/**
 * The scheme and ink of an orb: html.dark, and the canvas's CSS color as the engine's tint.
 */
function bx_loading_orb_theme(oOrb)
{
    oOrb.dark = document.documentElement.classList.contains('dark');

    var aRgb = (window.getComputedStyle(oOrb.canvas).color || '').match(/rgba?\(\s*([\d.]+)[\s,]+([\d.]+)[\s,]+([\d.]+)/);
    oOrb.tint = aRgb ? {r: Number(aRgb[1]), g: Number(aRgb[2]), b: Number(aRgb[3])} : undefined;
}

function bx_loading_orb_paint(oOrb, fTime)
{
    var oContext = oOrb.context;
    oContext.setTransform(oOrb.dpr, 0, 0, oOrb.dpr, 0, 0);
    oContext.clearRect(0, 0, oOrb.size, oOrb.size);
    glBxOrbs.module.paintFrame(oContext, oOrb.frame(oOrb.size, fTime, oOrb.opts), oOrb.dark, oOrb.tint);
}

/**
 * One animation loop for all orbs. Orbs whose canvas has left the page are dropped, and the
 * loop stops when none are left. Browsers pause it in hidden tabs.
 */
function bx_loading_orb_tick()
{
    glBxOrbs.raf = 0;
    glBxOrbs.items = glBxOrbs.items.filter(function(oOrb) {
        return oOrb.canvas.isConnected;
    });
    if(!glBxOrbs.items.length || bx_loading_orb_still())
        return;

    var fNow = performance.now() / 1000;
    glBxOrbs.items.forEach(function(oOrb) {
        bx_loading_orb_paint(oOrb, fNow * oOrb.speed);
    });

    glBxOrbs.raf = requestAnimationFrame(bx_loading_orb_tick);
}

/**
 * Repaint in the new colours when html.dark comes or goes.
 */
function bx_loading_orb_watch()
{
    if(glBxOrbs.observer || typeof MutationObserver == 'undefined')
        return;

    glBxOrbs.observer = new MutationObserver(function() {
        glBxOrbs.items.forEach(function(oOrb) {
            bx_loading_orb_theme(oOrb);
            if(bx_loading_orb_still() && oOrb.canvas.isConnected)
                bx_loading_orb_paint(oOrb, 0.6);
        });
    });
    glBxOrbs.observer.observe(document.documentElement, {attributes: true, attributeFilter: ['class']});
}

/**
 * The template's SVG loading indicator instead of the orb (bUseSvgLoading in _header_js_spinner.html,
 * which pages such as Studio's login don't include).
 */
function bx_loading_use_svg()
{
    return typeof bUseSvgLoading != 'undefined' && bUseSvgLoading;
}

function bx_loading_btn (oElement, bEnable) {
    var oButton = $(oElement);
    var sClassHeight = oButton.hasClass('bx-btn-small') ? 'bx-btn-small-height' : 'bx-btn-height';

    if (oButton.children('div').size())
        oButton = oButton.children('div').first();

    if(!bEnable)
    	oButton.find('.bx-loading-ajax-btn').remove();
    else if (!oButton.find('.bx-loading-ajax-btn').length) {
    	oButton.append('<b class="bx-loading-ajax-btn ' + sClassHeight + '">' + (bx_loading_use_svg() ? bx_loading_svg('colored', sClassHeight) : bx_loading_orb(20)) + '</b>');

        if(!bx_loading_use_svg())
            bx_loading_orb_start(oButton.find('.bx-loading-ajax-btn'));
    }
}

function bx_loading_content (oElement, bEnable, isReplace) {
    var oBlock = $(oElement);
    var oLoading = $('<div class="bx-loading-ajax bx-def-z-index-front">' + (bx_loading_use_svg() ? bx_loading_svg('colored') : bx_loading_orb()) + '</div>');

    if(!bEnable)
    	oBlock.find(".bx-loading-ajax").remove();
    else if(!oBlock.find('.bx-loading-ajax').length) {
        if('undefined' != typeof(isReplace) && isReplace)
            oBlock.html(oLoading.addClass('static'));
        else
            oBlock.append(oLoading);

        if(!bx_loading_use_svg())
            bx_loading_orb_start(oLoading);
    }
}

function bx_loading (elem, b) {

    if (typeof elem == 'string')
        elem = '#' + elem;

    var block = $(elem);

    if (block.hasClass('bx-btn')) {
        bx_loading_btn (block, b);
        return;
    }

    if (1 == b || true == b) {

        bx_loading_content(block, b);

        e = block.find(".bx-loading-ajax");
        e.css('left', parseInt(block.width()/2.0 - e.width()/2.0));

        var he = e.outerHeight();
        var hc = block.outerHeight();

        if (block.css('position') != 'relative' && block.css('position') != 'absolute') {
            if (!block.data('css-save-position'))
                block.data('css-save-position', block.css('position'));
            block.css('position', 'relative');
        }

        if (hc > he) {
            e.css('top', parseInt(hc/2.0 - he/2.0));
        }

        if (hc < he) {
            if (!block.data('css-save-min-height'))
                block.data('css-save-min-height', block.css('min-height'));
            block.css('min-height', he);
            e.css('top', 0);
        }

    } else {

        if (block.data('css-save-position'))
            block.css('position', block.data('css-save-position'));

        if (block.data('css-save-min-height'))
            block.css('min-height', block.data('css-save-min-height'));

        bx_loading_content(block, b);

    }

}


/**
 * Center content with floating blocks.
 * sSel - jQuery selector of content to be centered
 * sBlockSel - jquery selector of blocks
 */
function bx_center_content (sSel, sBlockStyle, bListenOnResize) {

    var sId;
    if ($(sSel).parent().hasClass('bx-center-content-wrapper')) {
        sId = $(sSel).parent().attr('id');
    } else {
        sId = 'id' + (new Date()).getTime();
        $(sSel).wrap('<div id="'+sId+'" class="bx-center-content-wrapper"></div>');
    }

    var eCenter = $('#' + sId);
    var iAll = $('#' + sId + ' ' + sBlockStyle).size();
    var iWidthUnit = $('#' + sId + ' ' + sBlockStyle + ':first').outerWidth(true);
    var iWidthContainer = eCenter.innerWidth();           
    var iPerRow = parseInt(iWidthContainer/iWidthUnit);
    var iLeft = (iWidthContainer - (iAll > iPerRow ? iPerRow * iWidthUnit : iAll * iWidthUnit)) / 2;

    if (iWidthUnit > iWidthContainer)
        return;

    if ('undefined' != typeof(bListenOnResize) && bListenOnResize) {
        $(window).on('resize.bx-center-content', function () {
            bx_center_content(sSel, sBlockStyle);
        });
    }

    eCenter.css("padding-left", iLeft);
}

/**
 * Delegated tooltips also work inside menus loaded after the page. Keep the bubble
 * outside scrolling containers and never clamp it across its trigger.
 */
(function () {
    const selector = '[data-bx-tooltip]';
    const gap = 10, pad = 8;
    let anchor, bubble, timer;

    function hide() {
        clearTimeout(timer);
        bubble?.remove();
        anchor = bubble = null;
        window.removeEventListener('resize', position);
        window.removeEventListener('scroll', position, true);
    }

    function position() {
        if (!anchor?.isConnected || !bubble)
            return hide();

        const r = anchor.getBoundingClientRect();
        const {width, height} = bubble.getBoundingClientRect();
        const right = document.documentElement.clientWidth;
        const bottom = document.documentElement.clientHeight;
        const above = r.top - gap - height;
        const below = r.bottom + gap;
        const fitsTop = above >= pad;
        const fitsBottom = below + height <= bottom - pad;
        if ((!fitsTop && !fitsBottom) || r.bottom <= 0 || r.top >= bottom || !r.width)
            return hide();

        const top = fitsTop && (anchor.dataset.bxTooltipSide === 'top' || !fitsBottom);
        bubble.style.top = (top ? above : below) + 'px';
        bubble.style.left = Math.max(pad, Math.min((r.left + r.right - width) / 2, right - width - pad)) + 'px';
    }

    function show() {
        if (!anchor?.isConnected || anchor.getAttribute('aria-expanded') === 'true')
            return hide();

        bubble = document.createElement('div');
        bubble.className = 'bx-tooltip';
        bubble.setAttribute('role', 'tooltip');
        bubble.textContent = anchor.dataset.bxTooltip;
        document.body.appendChild(bubble);
        window.addEventListener('resize', position);
        window.addEventListener('scroll', position, true);
        position();
    }

    $(document).on('mouseenter focusin', selector, function (e) {
        const keyboard = e.type === 'focusin';
        if (keyboard ? !this.matches(':focus-visible') : !window.matchMedia('(hover: hover)').matches)
            return;

        hide();
        anchor = this;
        if (keyboard)
            show();
        else
            timer = setTimeout(show, 600);
    }).on('mouseleave focusout pointerdown click', selector, function () {
        if (anchor === this)
            hide();
    }).on('keydown', function (e) {
        if (e.key === 'Escape' && anchor)
            hide();
    });
})();

/**
 * Show pointer popup with menu from URL.
 * @param o - menu object name
 * @param e - element to show popup at
 * @param options - popup options
 * @param vars - additional GET variables
 */
function bx_menu_popup (o, e, options, vars) {
    var options = options || {};
    var vars = vars || {};

    if ('undefined' == typeof(e))
        e = window;

    //--- Only a trigger that names no target of its own is this popup's disclosure. A trigger carrying
    //--- aria-controls belongs to whatever it names - a sidebar, the search box - and that owner keeps
    //--- its state; writing to it from here would leave it describing the wrong thing.
    var bExpanded = e !== window && $(e).length != 0 && $(e).is('[aria-expanded]') && !$(e).is('[aria-controls]');
    var fOnBeforeShow = options.onBeforeShow, fOnHide = options.onHide;

    // the trigger is marked expanded before the popup shows: dolPopup focuses the popup's first item before
    // onShow, and a menu this one was opened from (bx_menu_popup_inline) reads the mark when focus leaves it.
    // A string onBeforeShow is handed back to dolPopup, which evaluates it; a string onHide has never been
    // supported on this path, since dolPopupAjax replaces onHide before dolPopup sees it
    var aExpanded = {};
    if(typeof fOnBeforeShow != 'string')
        aExpanded.onBeforeShow = function(oPopup) {
            if(bExpanded)
                $(e).attr('aria-expanded', 'true');

            // remembered on the popup: the hide handler dolPopup keeps is the one from the first show, whichever trigger opened it since
            oPopup.data('bx-popup-trigger', bExpanded ? $(e) : null);

            if(typeof fOnBeforeShow == 'function')
                fOnBeforeShow(oPopup);
        };

    if(typeof fOnHide != 'string')
        aExpanded.onHide = function(oPopup) {
            var oTrigger = oPopup.data('bx-popup-trigger');
            if(oTrigger)
                oTrigger.attr('aria-expanded', 'false');

            if(typeof fOnHide == 'function')
                fOnHide(oPopup);
        };

    var o = $.extend({}, $.fn.dolPopupDefaultOptions, {
        id: o,
        url: bx_append_url_params('menu.php', $.extend({o:o}, vars)),
        cssClass: 'bx-popup-menu'
    }, options, aExpanded);

    $(e).dolPopupAjax(o);
}

/**
 * Show pointer popup with menu from existing HTML.
 * @param jSel - jQuery selector for html to show in popup
 * @param e - element to show popup at
 * @param options - popup options
 */
function bx_menu_popup_inline (jSel, e, options) {
    if ($(jSel + ':visible').length) 
        $(jSel).dolPopupHide(); 
    else {
        var options = (options && typeof options === 'object') ? options : {};

        var bElement = e != undefined && $(e).length != 0;

        var bExpanded = bElement && $(e).is('[aria-expanded]');
        var fOnBeforeShow = options.onBeforeShow, fOnShow = options.onShow, fOnHide = options.onHide;

        // the trigger is marked expanded before the popup shows: dolPopup focuses the popup's first item before
        // onShow, and a menu this one was opened from (the account menu) reads the mark when focus leaves it.
        // A string onBeforeShow is left to dolPopup, which evaluates it
        var aBeforeShow = {};
        if(typeof fOnBeforeShow != 'string')
            aBeforeShow.onBeforeShow = function(oPopup) {
                if(bExpanded)
                    $(e).attr('aria-expanded', 'true');

                // remembered on the popup: the hide handler dolPopup keeps is the one from the first show, whichever trigger opened it since
                oPopup.data('bx-popup-trigger', bExpanded ? $(e) : null);

                if(typeof fOnBeforeShow == 'function')
                    fOnBeforeShow(oPopup);
            };

        var o = $.extend({}, $.fn.dolPopupDefaultOptions, options, aBeforeShow, {
            pointer: bElement ? $.extend({}, options.pointer, {el:$(e)}) : false,
            cssClass: 'bx-popup-menu',
            onShow: function(oPopup) {
                oPopup.find('a').each(function () {
                    $(this).off('click.bx-popup-menu');
                    // an item that opens a menu of its own (the footer's language or design switcher in the account
                    // menu) keeps this one open: that menu is placed at the item, which must still be on the page
                    if($(this).is('[aria-haspopup]'))
                        return;

                    $(this).on('click.bx-popup-menu', function() {
                        $(jSel).dolPopupHide();
                    });
                });

                // keyboard focus leaving the menu (Shift+Tab from its first item) closes it, as Escape and an outer click do
                oPopup.off('focusout.bx-popup-menu').on('focusout.bx-popup-menu', function(oEvent) {
                    var oTarget = oEvent.relatedTarget;
                    if(!oTarget || oPopup.get(0).contains(oTarget) || (bElement && $(e).get(0).contains && $(e).get(0).contains(oTarget)))
                        return;

                    // nor does focus moving into a menu opened from one of its items (that item is expanded); any
                    // other popup doesn't keep it open
                    if($(oTarget).closest('.bx-popup-applied').length && oPopup.find('[aria-haspopup][aria-expanded="true"]').length)
                        return;

                    $(jSel).dolPopupHide();
                });

                if(typeof fOnShow == 'function')
                    fOnShow(oPopup);
            },
            onHide: function(oPopup) {
                oPopup.off('focusout.bx-popup-menu');

                var oTrigger = oPopup.data('bx-popup-trigger');
                if(oTrigger && oTrigger.length)
                    oTrigger.attr('aria-expanded', 'false');

                if(typeof fOnHide == 'function')
                    fOnHide(oPopup);
            },
        });

        $(jSel).dolPopup(o);
    }
}

/**
 * Show pointer popup with menu from URL.
 * @param sObject - menu object name
 * @param oElement - element to show popup at
 * @param oOptions - popup options
 * @param oVars - additional GET variables
 */
function bx_menu_slide (sObject, oElement, sPosition, oOptions, oVars) {
    var oVars = oVars || {};
    var oOptions = oOptions || {};
    oOptions = $.extend({}, {parent: 'body', container: '.bx-sliding-menu-content'}, oOptions);

    var sId = '';
    var sIdSel = '';
    var sIdPfx = 'bx-sliding-menu-wrapper-';
    if(typeof(oOptions.id) != 'undefined')
    	switch(typeof(oOptions.id)) {
    		case 'string':
    			sId = sIdPfx + oOptions.id;
    			break;

    		case 'object':
    			sId = typeof(oOptions.id.force) != 'undefined' && oOptions.id.force ? oOptions.id.value : sIdPfx + oOptions.id.value;
    			break;
    	}
    else
    	sId = sIdPfx + parseInt(2147483647 * Math.random());

    sIdSel = '#' + sId;
    
    //--- If slider exists
    if ($(sIdSel).length) {
    	bx_menu_slide_inline (sIdSel, oElement, sPosition);
    	return;
    }
    //--- If slider doesn't exists
    else {
    	var oMenuLoading = $('#bx-sliding-menu-loading');
        if(!oMenuLoading || !oMenuLoading.length)
            return;

    	$('<div id="' + sId + '" style="display:none;">' + oMenuLoading.html() + '</div>').addClass(oMenuLoading.attr('class')).appendTo(oOptions.parent);

        var oLoading = $(sIdSel + ' .bx-sliding-menu-loading');
        bx_loading_content(oLoading, true, true);

        bx_menu_slide_inline (sIdSel, oElement, sPosition);
        
        var fOnLoad = function() {
        	bx_loading_content(oLoading, false);

        	$(sIdSel).bxProcessHtml().show();
        };

        $(sIdSel).find(oOptions.container).load(bx_append_url_params('menu.php', $.extend({o:sObject}, oVars)), function () {
            var f = function () {
            	if($(sIdSel).find('img').length > 0 && !$(sIdSel).find('img').get(0).complete)
            		$(sIdSel).find('img').load(fOnLoad);
            	else
            		fOnLoad();
            };
            setTimeout(f, 100); // TODO: better way is to check if item is animating before positioning it in the code where popup is positioning
        });
    }
    	
}

/**
 * Show sliding menu from existing HTML.
 * @param sMenu - jQuery object or selector for html to show in popup
 * @param e - element to click to open/close slider
 * @param sPosition - 'block' for sliding menu in blocks, 'site' - for sliding main menu
 */
function bx_menu_slide_inline (sMenu, e, sPosition) {
    var options = options || {};
    var eSlider = $(sMenu);

    if ('undefined' !== typeof (bx_menu_slide_inline_custom)) {
        return bx_menu_slide_inline_custom(sMenu, e, sPosition);
    }

    if ('undefined' == typeof(e))
        e = eSlider.data('data-control-btn');

    var eIcon = $(e).find('.sys-icon-a');    

    var fPositionElement = function (oElement) {
        eSlider.css({
            position: 'absolute',
            top: oElement.outerHeight(true),
            left: 0
        });
    };

    var fPositionBlock = function () {
        var eBlock = eSlider.parents('.bx-page-block-container');
        eSlider.css({
            position: 'absolute',
            top: eBlock.find('.bx-db-header').outerHeight(true),
            left: 0
            //width: eBlock.width() TODO: Commited to test. Remove if everything is OK.
        });
    };

    var fPositionSite = function () {
        var eToolbar = $('#bx-toolbar');
        eSlider.css({
            position: 'fixed',
            top: eToolbar.outerHeight(true) + (typeof iToolbarSubmenuTopOffset != 'undefined' ? parseInt(iToolbarSubmenuTopOffset) : 0),
            left: 0
        });
    };

    var fClose = function () {
        if (eIcon.length)
            (new Marka(eIcon[0])).set(eIcon.attr('data-icon-orig'));
        eSlider.slideUp()
    };

    var fOpen = function () {
        if (eIcon.length) {
            eIcon.attr('data-icon-orig', eIcon.attr('data-icon'));
            (new Marka(eIcon[0])).set('times');
        }

        if(typeof sPosition == 'object')
            fPositionElement(sPosition);
        else if(typeof sPosition == 'string' && sPosition == 'block')
            fPositionBlock();
        else
            fPositionSite();

        eSlider.slideDown();

        eSlider.data('data-control-btn', e);        
    };    
    
    if ('undefined' == typeof(sPosition))
        sPosition = 'block';

    if (eSlider.is(':visible')) {
        if(typeof(bx_sound) == 'function')
            bx_sound('close', {emphasis: 'subtle'});

        fClose();
        $(e).focus();

        $(document).off('click.bx-sliding-menu touchend.bx-sliding-menu');
        $(window).off('resize.bx-sliding-menu');
    }
    else {
        bx_menu_slide_close_all_opened();

        $(document).off('click.bx-sliding-menu touchend.bx-sliding-menu');
        $(window).off('resize.bx-sliding-menu');

        // Some templates (Artificer) draw a sidebar instead and keep this call on the trigger: no menu, no sound.
        if(eSlider.length && typeof(bx_sound) == 'function')
            bx_sound('open', {emphasis: 'subtle'});

        fOpen();
        eSlider.find('.bx-popup-content a:first').focus();
        eSlider.find('a').each(function () {
            $(this).off('click.bx-sliding-menu');
            $(this).on('click.bx-sliding-menu', function () {
                fClose();
            });
        });

        setTimeout(function () {

            var iWidthPrev = $(window).width();
            $(window).on('resize.bx-sliding-menu', function () {
                if ($(this).width() == iWidthPrev)
                    return;
                iWidthPrev = $(this).width();
                bx_menu_slide_close_all_opened();
            });
 
            $(document).on('click.bx-sliding-menu touchend.bx-sliding-menu', function (event) {
                if ($(event.target).parents('.bx-sliding-menu, .bx-sliding-menu-main, .bx-popup-slide-wrapper, .bx-db-header').length || $(event.target).filter('.bx-sliding-menu-main, .bx-popup-slide-wrapper, .bx-db-header').length || e === event.target)
                    event.stopPropagation();
                else
                    bx_menu_slide_close_all_opened();
            });

        }, 10);
    }
}

/**
 * Close all opened sliding menus
 */
function bx_menu_slide_close_all_opened () {
    $('.bx-sliding-menu:visible, .bx-sliding-menu-main:visible, .bx-popup-slide-wrapper:visible').each(function () {
        bx_menu_slide_inline('#' + this.id);
    });
}

/*
 * Note. oData.count_old and oData.count_new are also available and can be checked or used in notification popup.  
 */
function bx_menu_show_live_update(oData) {
    var sSelectorAddon = '.bx-menu-item-addon';

    // Something arrived (a notification, a message, a request): one ready, however many counters went up.
    if(parseInt(oData.count_new) > parseInt(oData.count_old))
        bx_sound('ready');

    //--- Update Child Menu Item
    if(oData.mi_child) {
        var oMenuItem = $('.bx-menu-object-' + oData.mi_child.menu_object + ' .bx-menu-item-' + oData.mi_child.menu_item);
        var oMenuItemAddon = oMenuItem.find(sSelectorAddon);

        if(oMenuItemAddon.length > 0)
            oMenuItemAddon.html(oData.count_new);
        else
            oMenuItem.append(oData.code.replace('{count}', oData.count_new));

        //+++ Check for 0 value
        oMenuItemAddon = oMenuItem.find(sSelectorAddon);
        if(parseInt(oData.count_new) > 0)
            oMenuItemAddon.show();
        else
            oMenuItemAddon.hide();
    }

    //--- Update Parent Menu Item
    if(oData.mi_parent) {
        var oMenuItem = $('.bx-menu-object-' + oData.mi_parent.menu_object + ' .bx-menu-item-' + oData.mi_parent.menu_item);
        var oMenuItemAddon = oMenuItem.find(sSelectorAddon);

        var sMediaType = bx_check_mq();
        if(sMediaType == 'mobile')
            sMediaType = 'phone';

        var iSum = 0;
        $('.bx-media-' + sMediaType + ' .bx-menu-object-' + oData.mi_child.menu_object + ' .bx-menu-item:not(.bx-def-media-' + sMediaType + '-hide) .bx-menu-item-addon').each(function() {
            iValue = parseInt($(this).html());
            if(iValue && iValue > 0)
                iSum += iValue;
        });

        if(oMenuItemAddon.length > 0)
            oMenuItemAddon.html(iSum);
        else
            oMenuItem.append(oData.code.replace('{count}', iSum));

        //+++ Check for 0 value
        oMenuItemAddon = oMenuItem.find(sSelectorAddon);
        if(iSum > 0)
            oMenuItemAddon.show();
        else
            oMenuItemAddon.hide();
    }
}

function bx_menu_show_more_less(oLink, sMenu, sSelectorParent) {
    if(!sSelectorParent)
        sSelectorParent = 'ul';

    var sClass = 'bx-mi-hidden';
    $(oLink).parents(sSelectorParent + ':first').find('.bx-mi-aux, .bx-psmi-show-more, .bx-psmi-show-less').toggleClass(sClass);

    $.get(sUrlRoot + 'menu.php', {
        o: sMenu, 
        a: 'set_collapsed', 
        v: $(oLink).parents(sSelectorParent + ':first').find('.bx-mi-aux').hasClass(sClass) ? 1 : 0
    });
}

function bx_menu_toggle_contents(oLink, sSelectorParent) {
    if(!sSelectorParent)
        sSelectorParent = '.bx-menu-contents';

    var sClass = 'bx-m-collapsed';
    var oParent = $(oLink).parents(sSelectorParent + ':first');

    oParent.toggleClass(sClass);
    oParent.siblings('.bx-menu-content').toggle();

    return false;
}

function bx_menu_toggle(oLink, sMenu, sMenuItem, sSelectorParent) {
    if(!sSelectorParent)
        sSelectorParent = 'li';

    var sClass = 'bx-mi-collapsed';
    var oParent = $(oLink).parents(sSelectorParent + ':first');

    oParent.toggleClass(sClass);

    $.get(sUrlRoot + 'menu.php', {
        o: sMenu, 
        a: 'set_collapsed_submenu',
        i: sMenuItem,
        v: oParent.hasClass(sClass) ? 1 : 0
    });
    
    return false;
}

function bx_menu_followings_load_more(oLink, sMenu, sContextModule, iStart, iPerPage) {
    var oLoadingParent = $(oLink).length ? $(oLink).parents('.bx-menu-item:first') : $('body'); 

    bx_loading(oLoadingParent, true);

    $.get(sUrlRoot + 'menu.php', {
        o: sMenu, 
        a: 'load_more', 
        v: sContextModule,
        start: iStart,
        per_page: iPerPage
    }, function(oData) {
        bx_loading(oLoadingParent, false);

        if(oData && oData.content != undefined)
            $(oLink).parents('.bx-menu-subitem:first').replaceWith(oData.content);
    }, 'json');
}

/**
 * Set ACL level for specified profile
 * @param iProfileId - profile id to set acl level for
 * @param iAclLevel - acl level id to assign to a given rofile
 */
function bx_set_acl_level (iProfileId, iAclLevel, mixedLoadingElement) {
    var bBulk = !$.isNumeric(iProfileId);
    var iAclCard = !bBulk && $('#sys-acl-profile-' + iProfileId).length > 0 ? 1 : 0;

    var bLoading = typeof(mixedLoadingElement) != 'undefined';
    if(bLoading)
        bx_loading($(mixedLoadingElement), true);

    $.post(sUrlRoot + 'menu.php', {o:'sys_set_acl_level', profile_id: iProfileId, level_id: iAclLevel, card:iAclCard}, function(oData) {
        bx_on_set_acl_level(oData, mixedLoadingElement);
    }, 'json');
}

/**
 * Reset ACL level for specified profile to Standard.
 * @param iProfileId - profile id to reset acl level for
 */
function bx_reset_acl_level (iProfileId, mixedLoadingElement) {
    var bBulk = !$.isNumeric(iProfileId);
    var iAclCard = !bBulk && $('#sys-acl-profile-' + iProfileId).length > 0 ? 1 : 0;

    var fPerform = function() {
        var bLoading = typeof(mixedLoadingElement) != 'undefined';
        if(bLoading)
            bx_loading($(mixedLoadingElement), true);

        $.post(sUrlRoot + 'menu.php', {o:'sys_set_acl_level', profile_id: iProfileId, level_id: 3, card: iAclCard}, function(oData) {
            bx_on_set_acl_level(oData, mixedLoadingElement);
        }, 'json');
    };

    bx_confirm(_t('_Are_you_sure'), fPerform);
}

function bx_on_set_acl_level(oData, oLoadingElement) {
    if(typeof(oLoadingElement) != 'undefined')
        bx_loading($(oLoadingElement), false);

    if(oData.msg != undefined && oData.msg.length) {
        bx_alert(oData.msg);
        return;
    }

    if($(oLoadingElement).hasClass('bx-popup-applied'))
        $(oLoadingElement).dolPopupHide().remove();

    if(typeof(oData.card) == 'object')
        for(var iField in oData.card) {
            var oCard = $(oData.card[iField]);
            $('#' + oCard.attr('id')).replaceWith(oCard.bxTime());
        }
}

/**
 * Set badge for specified content
 * @param sModule - current module for content
 * @param iContentId - content id to set badge for
 * @param iBadgeId - badge id to assign to a given content
 */
function bx_set_badge (sModule, iContentId, iBadgeId, mixedLoadingElement) {
   
    var bLoading = typeof(mixedLoadingElement) != 'undefined';
    if(bLoading)
        bx_loading($(mixedLoadingElement), true);
    $.post(sUrlRoot + 'menu.php', {o:'sys_set_badges', module: sModule, content_id: iContentId, badge_id: iBadgeId}, function(oData) {
        if(bLoading)
            bx_loading($(mixedLoadingElement), false);

        if(oData.msg != undefined && oData.msg.length) {
            bx_alert(oData.msg);
            return;
        }

        if($(mixedLoadingElement).hasClass('bx-popup-applied'))
            $(mixedLoadingElement).dolPopupHide().remove();

        if(typeof(oData.card) == 'object')
            for(var iField in oData.card) {
                var oCard = $(oData.card[iField]);
                $('#' + oCard.attr('id')).replaceWith(oCard);
            }
		
		$('.bx-base-bages-container').html(oData.html);
		
    }, 'json');
}

function bx_get_notes(oSource,  sModule, iContentId, oOptions, oVars) {
    var oOptions = oOptions || {};
    var oVars = oVars || {};

    $.post(
        sUrlRoot + 'modules/?r=' + sModule + '/get_notes/',
        $.extend({content_id: iContentId}, oVars),
        function(oData) {
            if(oData && oData.popup != undefined) {
                if(typeof(oData.popup) == 'string')
                    oData.popup = {html: oData.popup, options: {}};

                oData.popup.options = $.extend({}, $.fn.dolPopupDefaultOptions, oData.popup.options, {
                    id: sModule + '_notes_' + iContentId, 
                    closeOnOuterClick: false,
                    removeOnClose: true,
                    onBeforeShow: function(oPopup) {
                        $(oPopup).find('.bx-popup-element-close').removeClass('bx-def-media-desktop-hide bx-def-media-tablet-hide');
                    }
                }, oOptions);
            }
            
            processJsonData(oData);
        },
        'json'
    );
}

function bx_approve(oSource,  sModule, iContentId, oOptions, oVars) {
    var oOptions = oOptions || {};
    var oVars = oVars || {};

    var fPopupInit = function(oData) {
        if(oData && oData.popup != undefined) {
            if(typeof(oData.popup) == 'string')
                oData.popup = {html: oData.popup, options: {}};

            oData.popup.options = $.extend({}, $.fn.dolPopupDefaultOptions, oData.popup.options, {
                id: sModule + '_approve_' + iContentId, 
                closeOnOuterClick: false,
                removeOnClose: true,
                onBeforeShow: function(oPopup) {
                    $(oPopup).find('.bx-popup-element-close').removeClass('bx-def-media-desktop-hide bx-def-media-tablet-hide');

                    var oForm = $(oPopup).find('form');
                    if(oForm.length > 0) {
                        oForm.ajaxForm({ 
                            dataType: 'json',
                            beforeSubmit: function(aFormData, oForm, oOptions) {
                                bx_loading(oForm, true);
                            },
                            success: function(oData) {
                                $('.bx-popup-applied:visible').dolPopupHide();

                                fPopupInit(oData);

                                processJsonData(oData);
                            }
                        });
                    }
                }
            }, oOptions);
        }
    };

    $.post(
        sUrlRoot + 'modules/?r=' + sModule + '/approve/',
        $.extend({content_id: iContentId}, oVars),
        function(oData) {
            fPopupInit(oData);

            processJsonData(oData);
        },
        'json'
    );
}

function bx_showcase_init(sSelWrapper, sSelItem) {
    var oWrapper = $(sSelWrapper);

    if(oWrapper.closest('.bx-popup-wrapper').length != 0)
        return;

    oWrapper.each(function() {
        var sClassEnabled = 'bx-sc-enabled';
        var oShowcase = $(this);
        var oCells = oShowcase.find(sSelItem);

        if(oCells.width() * oCells.length <= oShowcase.parent().width()) {
            if(oShowcase.hasClass('flickity-enabled'))
                oShowcase.flickity('destroy').removeClass(sClassEnabled);

            return;
        }

        if(oShowcase.hasClass('flickity-enabled'))
            return;

        var oShowcaseOptions = {
            cellSelector: sSelItem,
            cellAlign: 'left',
            imagesLoaded: true,
            wrapAround: true,
            pageDots: false
        };

        var iGroupCells = oShowcase.attr('bx-sc-group-cells');
        if(iGroupCells != undefined)
            oShowcaseOptions.groupCells = parseInt(iGroupCells);

        oShowcase.on('ready.flickity', function() {
            $(this).addClass(sClassEnabled);
        }).flickity(oShowcaseOptions);
    });
}

function validateLoginForm(eForm) {
    return true;
}

/**
 * convert <time> tags to human readable format
 * @param sLang - use sLang localization
 * @param isAutoupdate - for internal usage only
 */
function bx_time(sLang, isAutoupdate, sRootSel) {
    if ('undefined' == typeof(sRootSel))
        sRootSel = 'body';
    var iAutoupdate = 22*60*60; // autoupdate time in realtime if less than 22 hours
    var sSel = 'time';

    if (typeof(sLang) != 'undefined')
        glBxTimeLang = sLang;
    else if(typeof(glBxTimeLang) != 'undefined')
        sLang = glBxTimeLang;

    if(!sLang)
        return;

    if ('undefined' != typeof(isAutoupdate) && isAutoupdate)
        sSel += '.bx-time-autoupdate';

    $(sRootSel).find(sSel).each(function () {
        var s;
        var sTime = $(this).attr('datetime');
        var iSecondsDiff = moment(sTime).unix() - moment().unix();
        if (iSecondsDiff < 0)
            iSecondsDiff = -iSecondsDiff;

        if (iSecondsDiff < $(this).attr('data-bx-autoformat'))
            s = moment(sTime).locale(sLang).fromNow(); // 'time ago' format
        else if (1 == $(this).attr('data-bx-utc'))
            s = moment.utc(sTime).locale(sLang).format($(this).attr('data-bx-format')); 
        else
            s = moment(sTime).locale(sLang).format($(this).attr('data-bx-format'));

        if (iSecondsDiff < iAutoupdate)
            $(this).addClass('bx-time-autoupdate');
        else
            $(this).removeClass('bx-time-autoupdate');

        $(this).html(s);
    });

    if ($('time.bx-time-autoupdate').size()) {
        setTimeout(function () {
            bx_time(sLang, true);
        }, 20000);
    }
}

(function($) {

    $.fn.bxTime = function() {
        bx_time(undefined, undefined, this);
        return this;
    };

    /**
     * process HTML which was added dynamicly on the page
     */ 
    $.fn.bxProcessHtml = function (oCallback) {
        var eElement = $(this);
        if ('undefined' !== typeof(eElement)) {
            // process js time
            eElement.bxTime();
            bx_process_links();
            
            // process web forms
            if ($.isFunction($.fn.addWebForms))
	            eElement.addWebForms();
            
            // process animating icons
        	bx_activate_anim_icons();

            // process syntax hightlighing
            if ('undefined' !== typeof(Prism) && eElement[0] && eElement[0].querySelectorAll)
                Prism.highlightAllUnder(eElement[0]);

            // process links
            bx_redirect_for_external_links(eElement);

            // flickity update
            setTimeout(function () {
                const oFlickity = eElement.find('.flickity-enabled');
                if (oFlickity.length)
                    oFlickity.flickity('resize');
            }, 250);
        }
        if ('undefined' !== typeof(oCallback)) {
            oCallback(eElement);
        }

        if (typeof glOnProcessHtml !== 'undefined' && glOnProcessHtml instanceof Array) {
            for (var i = 0; i < glOnProcessHtml.length; i++)
                if (typeof glOnProcessHtml[i] === "function")
                    glOnProcessHtml[i](this);
        }
        
        return this;
    };

    $.fn.bxCheckOverflowHeight = function(sClass, onFind) {
    	if(!sClass)
            sClass = 'bx-overflow';

        return this.each(function() {
            var oElement = $(this);
            if(oElement.hasClass(sClass) || oElement.css('overflow') != 'hidden')
            	return;

            if(oElement.find('img').length > 0) {
                var oImg = oElement.find('img:first').get(0);

                const oImgCopy = new Image();
                oImgCopy.src = oImg.src;
                oImgCopy.onload = function() {
                    var iHeightParent = oElement.height();
                    var iHeightImg = oImg.clientHeight;
                    var iOffsetTopImg = oImg.offsetTop;
                    if(iOffsetTopImg < iHeightParent && iOffsetTopImg + iHeightImg > iHeightParent)
                        oElement.css('max-height', (iOffsetTopImg + iHeightImg +  50) + 'px');

                    if(oElement.prop('scrollHeight') <= Math.ceil(oElement.height()))
                        return;

                    oElement.addClass(sClass);
                    if(typeof onFind === 'function')
                        onFind(oElement);
                }
            }
            else {
                if(oElement.prop('scrollHeight') <= Math.ceil(oElement.height()))
                    return;

                oElement.addClass(sClass);
                if(typeof onFind === 'function')
                    onFind(oElement);
            }
        });
    };

    $.fn.bxConvertEmbeds = function() {
        return this.each(function() {
            $(this).find(".bx-embed-link").each(function() {
                var oItem = $(this);
                oItem.html(oItem.attr('source'));
                $.getJSON(sUrlRoot + '/embed.php?', {a: 'get_link', l: oItem.attr('source')}, function(oData) {
                    oItem.html(oData.code)
                    if(oItem.find('a').length > 0)
                        bx_embed_link(oItem.find('a')[0]);
                });
            });
        });
    };
} (jQuery));


/**
 * Perform connections AJAX request. 
 * In case of error - it shows js alert with error message.
 * In case of success - the page is reloaded.
 * 
 * @param sObj - connections object
 * @param sAction - 'add', 'remove' or 'reject'
 * @param iContentId - content id, initiator is always current logged in user
 * @param bConfirm - show confirmation dialog
 */
function bx_conn_action(e, sObj, sAction, iContentId, bConfirm, fOnComplete) {
    var fPerform = function() {
		var aParams = {
		    obj: sObj,
		    act: sAction,
		    id: iContentId
		};
		var fCallback = function (data) {
		    bx_loading_btn(e, 0);
		    if ('object' != typeof(data))
		        return;
		    if (data.err) {
		        bx_alert(data.msg);
		    } else {
		        if ('function' == typeof(fOnComplete))
		            fOnComplete(data, e);
		        else if (!loadDynamicBlockAuto(e))
		            location.reload();
		        else
		            $('#bx-popup-ajax-wrapper-bx_persons_view_actions_more').remove();
		    }
		};
		
		bx_loading_btn(e, 1);
		
		$.ajax({
		    dataType: 'json',
		    url: sUrlRoot + 'conn.php',
		    data: aParams,
		    type: 'POST',
		    success: fCallback
		});
    };

    if (typeof(bConfirm) != 'undefined' && bConfirm)
    	bx_confirm(_t('_Are_you_sure'), fPerform);
    else
    	fPerform();
}

/**
 * Perform recommendations AJAX request. 
 * In case of error - it shows js alert with error message.
 * In case of success - the page is reloaded.
 * 
 * @param sObj - recommendation object
 * @param sAction - 'ignore'
 * @param iContentId - content id, initiator is always current logged in user
 * @param bConfirm - show confirmation dialog
 */
function bx_recommendation_action(e, sObj, sAction, iContentId, bConfirm, fOnComplete) {
    var fPerform = function() {
        var aParams = {
            obj: sObj,
            act: sAction,
            id: iContentId
        };

        var fCallback = function (data) {
            bx_loading_btn(e, 0);
            if ('object' != typeof(data))
                return;

            if (data.msg)
                bx_alert(data.msg);
            else {
                if ('function' == typeof(fOnComplete))
                    fOnComplete(data, e);
                else if (!loadDynamicBlockAuto(e))
                    location.reload();
            }
        };

        bx_loading_btn(e, 1);

        $.ajax({
            dataType: 'json',
            url: sUrlRoot + 'recommendation.php',
            data: aParams,
            type: 'POST',
            success: fCallback
        });
    };

    if (typeof(bConfirm) != 'undefined' && bConfirm)
    	bx_confirm(_t('_Are_you_sure'), fPerform);
    else
    	fPerform();
}

function bx_append_url_params (sUrl, mixedParams) {
    var sParams = sUrl.indexOf('?') == -1 ? '?' : '&';

    var sHash = '';
    if(sUrl.indexOf('#') != -1) {
        var oUrl = new URL(sUrl);
        if(oUrl.hash.length > 0) {
            sHash = oUrl.hash;
            sUrl = sUrl.replace(sHash, '');
        }
        else
            sUrl = sUrl.replace('#', '');
    }

    if(mixedParams instanceof Array) {
    	for(var i in mixedParams)
            sParams += i + '=' + mixedParams[i] + '&';
        sParams = sParams.substr(0, sParams.length-1);
    }
    else if(mixedParams instanceof Object) {
    	$.each(mixedParams, function(sKey, sValue) {
    		sParams += sKey + '=' + sValue + '&';
    	});
        sParams = sParams.substr(0, sParams.length-1);
    }
    else
        sParams += mixedParams;

    return sUrl + sParams + sHash;
}

function bx_search_extnded_sort(obj, url){
    location.href = url + '&sort=' +$(obj).val();
}

function bx_search_on_type (e, n, sFormSel, sResultsContSel, sLoadingContSel, bSortResults, iMinLen, onComplete, onCancel) {
    var oForm = $(e.target).parents(sFormSel + ':first');

    if ('undefined' != typeof(e)) {
        if(e.keyCode == 13) {
            oForm.find('input[name=live_search]').val(0);
            oForm.submit();
            return false;
        }

        if(e.keyCode == 27) { 
            if(typeof onCancel === 'function')
                onCancel(oForm);
        }
    }

    iMinLen = typeof(iMinLen) != 'undefined' ? parseInt(iMinLen) : 0;
    if(iMinLen > 0 && iMinLen > (oForm.find('input[name=keyword]').val().length + 1))
        return true;

    if ('undefined' != typeof(glBxSearchTimeoutHandler) && glBxSearchTimeoutHandler)
        clearTimeout(glBxSearchTimeoutHandler);

    glBxSearchTimeoutHandler = setTimeout(function () {
        bx_search (n, sFormSel, sResultsContSel, sLoadingContSel, bSortResults, onComplete);
    }, 500);

    return true;
}

function bx_search (n, sFormSel, sResultsContSel, sLoadingContSel, bSortResults, onComplete) {
    if ('undefined' == typeof(sLoadingContSel))
        sLoadingContSel = sResultsContSel;
    if ('undefined' == typeof(bSortResults))
        bSortResults = false;

    var sQuery = $('input', sFormSel).serialize();

    bx_loading($(sLoadingContSel), true);
    $.post(sUrlRoot + 'searchKeywordContent.php', sQuery, function(data) {
        bx_loading($(sLoadingContSel), false);

        if(!data)
            return;

        if (bSortResults) {
            var sAsk = $(data).filter(".bx-btn.sys-agents-ask");

            var aSortedUnits = $(data).find(".bx-def-unit-live-search").toArray().sort(function (a, b) {
                return b.getAttribute('data-ts') - a.getAttribute('data-ts');
            });

            data = '';
            if(sAsk.length)
                data += sAsk.get(0).outerHTML;

            $.each(aSortedUnits.slice(0, n), function (i, e) {
                data += e.outerHTML;
            });
            
            
        } 

        var oContainer = $(sResultsContSel);
        oContainer.html(data).bxProcessHtml();

        if(typeof onComplete === 'function')
            onComplete(oContainer, data);
    });

    return false;
}

function on_copyright_click()
{
	oDate = new Date();

	$(document).dolPopupAlert({
		message: _t('_copyright', oDate.getFullYear())
	});
}

function bx_activate_anim_icons(sColor)
{
    if(typeof(sColor) != 'undefined')
        glBxAnimIconColor = sColor;
    else if(typeof(glBxAnimIconColor) != 'undefined')
        sColor = glBxAnimIconColor;

    if(!sColor)
        return;

    $('.sys-icon-a').not('.marka').each(function () {
        var e = $(this);
        var m = new Marka(e.get(0)), r = e.attr('data-rotate'), c = e.attr('data-color');
        m.set(e.attr('data-icon')).rotate(r ? r : 'down').color(c ? c : sColor);
    });
}

function bx_get_param(s) {
    if (!window.aDolOptions || !aDolOptions[s])
        return false;

    return aDolOptions[s];
}

function bx_autocomplete_fields(iId, sUrl, sName, bShowImg, bOnlyOnce, onSelect){
	// The suggestions' list is jQuery UI's autocomplete: a field on a page without the whole library loads it first.
	if (jQuery.fn.autocomplete === undefined)
		return bx_jquery_ui(function () {
			if (jQuery.fn.autocomplete !== undefined)
				bx_autocomplete_fields(iId, sUrl, sName, bShowImg, bOnlyOnce, onSelect);
		});

	if (!$('#' + iId).hasClass('bx-form-input-autotoken'))
			$('#' + iId).addClass('bx-form-input-autotoken');
	
	$('#' + iId + ' input[type=text]').autocomplete({
		source: sUrl,
        focus: function(e, ui ) {
            $(this).val(ui.item.label); 
            e.preventDefault();
        },
		select: function(e, ui) {
			$(this).val(ui.item.label);
			$(this).trigger('superselect', ui.item);
					
			if (typeof onSelect === 'function')
				onSelect(ui);
			
			e.preventDefault();			
		}
	});
	if ($('#' + iId + ' .val').length > 0 && bOnlyOnce)
		$('#' + iId + ' input[type=text]').hide();
	$('#' + iId + ' input[type=text]').on('superselect', function(e, item) {
		$(this).hide();
		if ('undefined' != typeof(item)) {
			var sImage = '';
			if(bShowImg && item.unit != undefined)
				sImage = item.unit;
			else if(bShowImg && item.thumb != undefined)
				sImage = '<img class="bx-def-thumb bx-def-icon-size bx-def-margin-sec-right" src="' + item.thumb + '">';

			$(this).before('<b class="val bx-def-color-bg-hl bx-def-round-corners">' + sImage + item.label + '<i class="sys-icon x ltr:ml-1 rtl:mr-1"></i><input type="hidden" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" name="' + sName + (bOnlyOnce ? '' : '[]') + '" value="' + item.value + '" /></b>');
		}

		if (!bOnlyOnce)
		{
			fAutoShrinkInput();
			$(this).show();
			this.value = '';
		}

	}).on('keydown', function(e) {

		// if: comma,enter (delimit more keyCodes with | pipe)
		if (/(13)/.test(e.which))
			e.preventDefault();

	});

	$('#' + iId).on('click', 'b', function() {
		$(this).remove();
			
		if (bOnlyOnce)
			$('#' + iId + ' input[type=text]').val('').show();
		else
			fAutoShrinkInput();
	});

	fAutoShrinkInput = function () {
		var iWidthCont = $('#' + iId + '.bx-form-input-autotoken').innerWidth();
		var iWidthExisting = 0;
		$('#' + iId + '.bx-form-input-autotoken b').each(function () {
			iWidthExisting += $(this).outerWidth(true);
		});

		$('#' + iId + '.bx-form-input-autotoken input').innerWidth(parseInt(iWidthCont - iWidthExisting > 180 ? iWidthCont - iWidthExisting : 180) - 5);
	};

	if (!bOnlyOnce)
		fAutoShrinkInput();
	else
		$('#' + iId + '.bx-form-input-autotoken input').outerWidth('100%');
};

function bx_alert(sMessage, fOnClickOk, oParams)
{
    $(document).dolPopupAlert({
        message: sMessage,
        onClickOk: fOnClickOk,
        params: oParams
    });
}

function bx_confirm(sMessage, fOnClickYes, fOnClickNo, oParams)
{
    $(document).dolPopupConfirm({
        message: sMessage,
        onClickYes: fOnClickYes,
        onClickNo: fOnClickNo,
        params: oParams
    });
}

function bx_prompt(sMessage, sValue, fOnClickOk, fOnClickCancel, oParams)
{
    $(document).dolPopupPrompt({
        message: sMessage,
        value: sValue,
        onClickOk: fOnClickOk,
        onClickCancel: fOnClickCancel,
        params: oParams
    });
}

function bx_toast(sMessage, oParams)
{
    var oDate = new Date();
    var sId = 'bx-popup-toast';
    var sIdClone = sId + '-' + oDate.getTime();

    var oHolder = $('#' + sId + '-holder');
    var oAlert = oHolder.find('#' + sId).clone();
    oAlert.attr('id', sIdClone).find('.bx-pt-text').html(sMessage);
    oHolder.append(oAlert.bx_anim('show', 'fade', 'slow', function() {
        if(oParams && typeof(oParams.onShow) == 'function')
            oParams.onShow();
    }));

    setTimeout(function() {
        $('#' + sIdClone).bx_anim('hide', 'fade', 'slow', function() {
            $(this).remove();

            if(oParams && typeof(oParams.onHide) == 'function')
                oParams.onHide();
        })
    }, 1000 * (oParams && oParams.autoHide !== undefined ? parseInt(oParams.autoHide) : 3));
};

/**
 * Show a toast on the next page this tab opens: for a success that reloads or redirects.
 */
function bx_toast_next_page(sMessage)
{
    try {
        sessionStorage.setItem('bx-toast-next-page', sMessage);
    }
    catch(e) {
        // no storage (private window, blocked site data): the toast is skipped, the page still works
    }
}

$(document).ready(function() {
    var sMessage = null;
    try {
        sMessage = sessionStorage.getItem('bx-toast-next-page');
        if(sMessage)
            sessionStorage.removeItem('bx-toast-next-page');
    }
    catch(e) {
        // no storage: nothing to show
    }

    if(sMessage)
        bx_toast(sMessage);
});

function bx_is_color_scheme_dark()
{
    return localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches);
}

function bx_get_color_scheme()
{
    return 'theme' in localStorage ? localStorage.theme : 'auto';    
}

function bx_set_color_scheme(iCode)
{
    switch(iCode) {
        case 0:
            localStorage.removeItem('theme');
            break;

        case 1:
            localStorage.theme = 'sun'
            break;

        case 2:
            localStorage.theme = 'dark'
            break;
    }

    //--- Change scheme.
    bx_set_color_scheme_html();

    //--- Notify global handlers.
    if(typeof glOnColorSchemeChange === 'undefined' || !(glOnColorSchemeChange instanceof Array)) 
        return;

    if(typeof iCode === 'undefined' || !iCode)
        iCode = bx_is_color_scheme_dark() ? 2 : 1;

    for(var i = 0; i < glOnColorSchemeChange.length; i++)
        if(typeof glOnColorSchemeChange[i] === 'function')
            glOnColorSchemeChange[i](iCode);
}

// Both calendar templates use FullCalendar's public hooks. Keep the
// module's own labels and classes when supplied.
function bx_calendar_options(oDefaults, oOptions)
{
    var oGuest = document.body.classList.contains('bx-user-unauthorized') ? {
        // A null hint uses the localized button text in all three views.
        todayHint: null,
        navLinkClass: 'bx-calendar-date',
        eventClass: 'bx-calendar-event',
        // FullCalendar 7 uses eventContrastColor on the site's translucent event background.
        eventContrastColor: 'currentColor',
        dayCellTopClass: function(oDay) {
            return oDay.isOther ? 'bx-calendar-day-heading bx-calendar-adjacent' : 'bx-calendar-day-heading';
        }
    } : {};

    return $.extend({}, oDefaults, oGuest, oOptions);
}

function bx_set_color_scheme_html()
{
    if(bx_is_color_scheme_dark())
        $('html').addClass('dark')
    else
        $('html').removeClass('dark')
}

/*
 * The browser's own chrome (a phone's address bar, an installed app's title bar) takes its colour from
 * <meta name="theme-color">. A template's default one can name its dark colour in data-bx-dark: it is used while
 * <html> has the "dark" class, whoever sets it. A colour set in Designer > PWA has no dark value and stays as set;
 * it comes first in <head>, so browsers use it.
 */
function bx_sync_theme_color()
{
    var bDark = document.documentElement.classList.contains('dark');

    // The bundled FullCalendar palette inherits its colours from this attribute.
    document.querySelectorAll('[data-bx-calendar]').forEach(function (oCalendar) {
        oCalendar.dataset.colorScheme = bDark ? 'dark' : 'light';
    });

    document.querySelectorAll('meta[name="theme-color"][data-bx-dark]').forEach(function (oMeta) {
        if(oMeta.dataset.bxLight === undefined)
            oMeta.dataset.bxLight = oMeta.getAttribute('content');

        var sColor = bDark ? oMeta.dataset.bxDark : oMeta.dataset.bxLight;
        if(oMeta.getAttribute('content') !== sColor)
            oMeta.setAttribute('content', sColor);
    });
}

if(typeof MutationObserver !== 'undefined')
    new MutationObserver(bx_sync_theme_color).observe(document.documentElement, {attributes: true, attributeFilter: ['class']});
document.addEventListener('DOMContentLoaded', bx_sync_theme_color);

/*
 * Hides an onboarding checklist (the "Get started" block, BxDolTours) for the account: its Hide button. tour.php keeps
 * it under the checklist's menu, so it shows again only from the account menu ("Get started").
 */
function bx_onboarding_hide(oButton, sMenu)
{
    $.post(sUrlRoot + 'tour.php', {action: 'seen', tour: sMenu});

    oButton.closest('.bx-page-block-container')?.remove();

    // Focus would be lost with the button, so it goes to the page's main content.
    var oMain = document.querySelector('main');
    if(oMain) {
        if(!oMain.hasAttribute('tabindex'))
            oMain.setAttribute('tabindex', '-1');
        oMain.focus({preventScroll: true});
    }
}

/*
 * Chart.js text and grid lines in the page's colours, light or dark: the body's text colour, and gray lines.
 */
function bx_chart_theme_defaults()
{
    if(typeof Chart == 'undefined')
        return;

    var bDark = document.documentElement.classList.contains('dark');
    Chart.defaults.color = getComputedStyle(document.body).color;
    Chart.defaults.borderColor = bDark ? 'rgb(255 255 255 / 0.1)' : 'rgb(0 0 0 / 0.08)';
}

/*
 * Colours of chart series, as NEO's --chart-* (palette-schemes.css): the site's accent (--bx-accent-*, Designer's
 * Accent color), then cyan, amber, pink, green, violet and a few more, the light or the dark scheme's set; each has
 * 3:1 against cards. Returns iCount colours, repeating the set when there are more series.
 */
function bx_chart_series_colors(iCount, fAlpha)
{
    var bDark = document.documentElement.classList.contains('dark');
    var sAccent = (getComputedStyle(document.documentElement).getPropertyValue(bDark ? '--bx-accent-400' : '--bx-accent-600') || '').trim() || (bDark ? '96 165 250' : '37 99 235');
    var aSet = bDark
        ? [sAccent, '103 232 249', '252 211 77', '249 168 212', '134 239 172', '196 181 253', '253 186 116', '94 234 212', '165 180 252', '203 213 225', '253 164 175']
        : [sAccent, '8 145 178', '217 119 6', '219 39 119', '22 163 74', '124 58 237', '234 88 12', '13 148 136', '79 70 229', '100 116 139', '225 29 72'];

    var aResult = [];
    for(var i = 0; i < iCount; i++)
        aResult.push('rgb(' + aSet[i % aSet.length] + (fAlpha !== undefined ? ' / ' + fAlpha : '') + ')');

    return aResult;
}

/*
 * The "Write the first post" step of a "Get started" checklist (its menu item's onclick): opens the post form of the
 * "Add new..." block on the same page instead of reloading it. That block loads when it scrolls into view, so it is
 * scrolled to and its form is opened once it is there. A page without the block goes to the homepage, which opens it.
 */
function bx_onboarding_post(bStay)
{
    var bReduce = bx_prefers_reduced_motion();
    var fOpen = function(oForm) {
        oForm.scrollIntoView({block: 'center', behavior: bReduce ? 'auto' : 'smooth'});
        oForm.click();
    };

    var fTrigger = function(oRoot) {
        return oRoot.querySelector('.sys-cpf-default .sys-cpf-trigger') || oRoot.querySelector('.sys-cpf-default');
    };
    var oForm = fTrigger(document); // the "Add new..." block's closed form
    if(oForm) {
        fOpen(oForm);
        return false;
    }

    // the block is still a placeholder (block_async_create_post.html)
    var oPlaceholder = document.querySelector('.sys-cpf-placeholder');
    var oBlock = oPlaceholder ? oPlaceholder.closest('.bx-page-block-container') : null;
    if(oBlock) {
        oPlaceholder.scrollIntoView({block: 'center', behavior: bReduce ? 'auto' : 'smooth'});

        var oObserver = new MutationObserver(function() {
            var oLoaded = fTrigger(oBlock);
            if(!oLoaded)
                return;

            oObserver.disconnect();
            fOpen(oLoaded);
        });
        oObserver.observe(oBlock, {childList: true, subtree: true});
        setTimeout(function() {
            oObserver.disconnect();
        }, 10000);

        return false;
    }

    if(!bStay)
        location.href = sUrlRoot + '#bx-compose';
    return false;
}

/*
 * The homepage opened from "Write the first post" on another page (#bx-compose): opens the post form there.
 */
$(document).ready(function() {
    if(location.hash != '#bx-compose')
        return;

    history.replaceState(null, '', location.pathname + location.search);
    bx_onboarding_post(true);
});

/*
 * Introduction tours (BxDolTours): the Studio tour, built on Shepherd (plugins_public/shepherd). A step is drawn as a
 * standard popup (popup_box.html): the popup surface and ring (bx-popup-box, bx-popup-color-bg, bx-popup-border), its
 * header with the title as an h2 and the popup's close button with the close icon, the text as popup content, and
 * Back / Next as small buttons (bx-btn bx-btn-small, Next primary). template/css/tour.css holds only what a tour adds:
 * Shepherd's showing and hiding, the pointer in the popup's colour, and the dimmed page.
 *
 * bx_tour(oOptions) returns the Shepherd tour:
 *   name       'studio', as BxDolTours knows it
 *   steps      [{id, title, text, element, on}]; a step whose element is missing is left out
 *   autostart  start now (the account hasn't closed or finished this tour yet)
 *   inert      selector of the page behind the overlay: inert while a step is open, so Tab
 *              and screen readers stay inside the step
 *   close_icon selector of a <template> holding the popup's close icon
 *   labels     {back, next, done, close, step} with step as "{0} of {1}"
 *
 * Every step can be closed (its close button or Esc). Closing or finishing the tour is kept for
 * the account (tour.php), so it doesn't start by itself again; ?tour=1 in the address and
 * the "Introduction Tour" item of the Studio account popup start it.
 *
 * The page is dimmed by the tour's own overlay (bx_tour_spotlight): the step's element shows
 * through a rounded opening with soft edges, a little wider than the element. Shepherd's
 * overlay is kept, unseen, to keep clicks off the page.
 */
function bx_tour(oOptions)
{
    var oLabels = oOptions.labels || {};
    var bStill = bx_prefers_reduced_motion();

    var oTour = new Shepherd.Tour({
        useModalOverlay: true,
        exitOnEsc: true,
        keyboardNavigation: true,
        defaultStepOptions: {
            classes: 'bx-tour bx-def-z-index-modal bx-popup-box bx-popup-color-bg bx-popup-border',
            cancelIcon: {enabled: true, label: oLabels.close || ''},
            canClickTarget: false,
            scrollTo: {behavior: bStill ? 'auto' : 'smooth', block: 'center'},
            modalOverlayOpeningPadding: 12,
            modalOverlayOpeningRadius: 20
        }
    });

    var aSteps = (oOptions.steps || []).filter(function(oStep) {
        return oStep.element === undefined || (oStep.element && $(oStep.element).length);
    });

    aSteps.forEach(function(oStep, iIndex) {
        var bLast = iIndex == aSteps.length - 1;

        var aButtons = [];
        if(iIndex > 0)
            aButtons.push({text: oLabels.back, action: oTour.back, classes: 'bx-btn bx-btn-small'});
        aButtons.push({text: bLast ? oLabels.done : oLabels.next, action: bLast ? oTour.complete : oTour.next, classes: 'bx-btn bx-btn-small bx-btn-primary'});

        oTour.addStep({
            id: oStep.id,
            title: oStep.title,
            text: oStep.text,
            attachTo: oStep.element === undefined ? undefined : {element: $(oStep.element).get(0), on: oStep.on || 'bottom'},
            buttons: aButtons,
            when: {
                show: function() {
                    var oElement = this.getElement();
                    bx_tour_popup(oElement, oOptions, aSteps.length > 1 ? (oLabels.step || '{0} / {1}').replace('{0}', iIndex + 1).replace('{1}', aSteps.length) : '');

                    // Keyboard and screen readers start in the step (Tab, Esc, the arrow keys), not on the inert page.
                    setTimeout(function() {
                        if(oElement?.isConnected && !oElement.contains(document.activeElement))
                            oElement.focus({preventScroll: true});
                    }, 0);
                }
            }
        });
    });

    var fInert = function(bOn) {
        var oPage = oOptions.inert ? document.querySelector(oOptions.inert) : null;
        if(oPage)
            oPage.inert = bOn;
    };
    var fEnd = function() {
        fInert(false);
        bx_tour_spotlight(null);

        $.post(sUrlRoot + 'tour.php', {action: 'seen', tour: oOptions.name});
    };

    oTour.on('show', function(oEvent) {
        fInert(true);
        bx_tour_spotlight(oEvent.step);
    });
    oTour.on('cancel', fEnd);
    oTour.on('complete', fEnd);

    var bForced = /[?&]tour=1(&|$)/.test(window.location.search);
    if(bForced && window.history.replaceState)
        window.history.replaceState(null, '', window.location.pathname);

    if(aSteps.length && (bForced || oOptions.autostart))
        oTour.start();

    return oTour;
}

/**
 * Give a step Shepherd has drawn the parts of a standard popup (popup_box.html), once per step.
 */
function bx_tour_popup(oElement, oOptions, sProgress)
{
    if(!oElement || oElement.classList.contains('bx-tour-ready'))
        return;
    oElement.classList.add('bx-tour-ready');

    var oHeader = oElement.querySelector('.shepherd-header');
    if(oHeader)
        oHeader.classList.add('bx-popup-header');

    // The popup's title is an h2; Shepherd names the step by the title's id.
    var oTitle = oElement.querySelector('.shepherd-title');
    if(oTitle && oTitle.tagName != 'H2') {
        var oH2 = document.createElement('h2');
        oH2.id = oTitle.id;
        oH2.className = oTitle.className;
        oH2.textContent = oTitle.textContent;
        oTitle.replaceWith(oH2);
    }

    var oClose = oElement.querySelector('.shepherd-cancel-icon');
    var oIcon = oOptions.close_icon ? document.querySelector(oOptions.close_icon) : null;
    if(oClose) {
        oClose.classList.add('bx-popup-element-close');
        if(oIcon?.content) {
            oClose.textContent = '';
            oClose.appendChild(oIcon.content.cloneNode(true));
        }
    }

    var oText = oElement.querySelector('.shepherd-text');
    if(oText)
        oText.classList.add('bx-popup-content', 'p-4', 'text-base', 'text-gray-700', 'dark:text-gray-300');

    // Back and Next at the end of the footer, "2 of 5" at its start.
    var oFooter = oElement.querySelector('.shepherd-footer');
    if(oFooter) {
        oFooter.classList.add('flex', 'items-center', 'justify-end', 'gap-2', 'px-4', 'pb-4');
        if(sProgress) {
            var oProgress = document.createElement('span');
            oProgress.className = 'bx-tour-progress mr-auto text-sm tabular-nums text-gray-600 dark:text-gray-400';
            oProgress.textContent = sProgress;
            oFooter.insertBefore(oProgress, oFooter.firstChild);
        }
    }

    // The pointer takes the popup's surface.
    var oArrow = oElement.querySelector('.shepherd-arrow');
    if(oArrow)
        oArrow.classList.add('bx-popup-color-bg');
}

var glBxTourSpotlight = {svg: null, hole: null, step: null, raf: 0, from: null, rect: null, start: 0};

/**
 * Dim the page around the step's element, or all of it for a step without one; null removes the overlay.
 * The opening follows its element as the page scrolls and glides from one step's element to the next.
 */
function bx_tour_spotlight(oStep)
{
    var o = glBxTourSpotlight;

    if(!oStep) {
        cancelAnimationFrame(o.raf);
        if(o.svg)
            o.svg.remove();
        document.body.classList.remove('bx-tour-on');
        o.svg = o.hole = o.step = o.rect = o.from = null;
        o.raf = 0;
        return;
    }

    if(!o.svg) {
        var sNs = 'http://www.w3.org/2000/svg';
        o.svg = document.createElementNS(sNs, 'svg');
        o.svg.setAttribute('class', 'bx-tour-overlay');
        o.svg.setAttribute('aria-hidden', 'true');
        o.svg.innerHTML = '<defs>'
            + '<filter id="bx-tour-soft" x="-50%" y="-50%" width="200%" height="200%"><feGaussianBlur stdDeviation="7" /></filter>'
            + '<mask id="bx-tour-mask"><rect width="100%" height="100%" fill="#fff" /><rect class="bx-tour-hole" fill="#000" filter="url(#bx-tour-soft)" /></mask>'
            + '</defs>'
            + '<rect class="bx-tour-dim" width="100%" height="100%" mask="url(#bx-tour-mask)" />';
        o.hole = o.svg.querySelector('.bx-tour-hole');
        document.body.appendChild(o.svg);
        document.body.classList.add('bx-tour-on');
    }

    o.step = oStep;
    o.from = o.rect;
    o.start = performance.now();

    if(!o.raf)
        o.raf = requestAnimationFrame(bx_tour_spotlight_tick);
}

function bx_tour_spotlight_tick(fNow)
{
    var o = glBxTourSpotlight;
    o.raf = 0;
    if(!o.svg || !o.step)
        return;

    // Where the opening belongs now: around the step's element, or nothing in the middle of the screen.
    var iPad = 12, oElement = o.step.getTarget && o.step.getTarget();
    var oTo = {x: window.innerWidth / 2, y: window.innerHeight / 2, w: 0, h: 0};
    if(oElement && oElement.isConnected) {
        var oBox = oElement.getBoundingClientRect();
        oTo = {x: oBox.left - iPad, y: oBox.top - iPad, w: oBox.width + 2 * iPad, h: oBox.height + 2 * iPad};
    }

    var bStill = bx_prefers_reduced_motion();
    var f = o.from && !bStill ? Math.min(1, (fNow - o.start) / 260) : 1;
    f = 1 - Math.pow(1 - f, 3);

    var oFrom = o.from || oTo;
    o.rect = {x: oFrom.x + (oTo.x - oFrom.x) * f, y: oFrom.y + (oTo.y - oFrom.y) * f, w: oFrom.w + (oTo.w - oFrom.w) * f, h: oFrom.h + (oTo.h - oFrom.h) * f};
    if(f >= 1)
        o.from = null;

    o.hole.setAttribute('x', o.rect.x);
    o.hole.setAttribute('y', o.rect.y);
    o.hole.setAttribute('width', Math.max(0, o.rect.w));
    o.hole.setAttribute('height', Math.max(0, o.rect.h));
    o.hole.setAttribute('rx', Math.min(20, o.rect.w / 2, o.rect.h / 2));

    o.raf = requestAnimationFrame(bx_tour_spotlight_tick);
}

/*
 * Interface sounds are Cuelume's cues (plugins_public/cuelume, MIT): one cue per
 * interface job, picked by the "Which cue?" table at https://cuelume.dev/agents.md.
 * Controls carry data-cuelume-* attributes, which Cuelume's bind() plays as they
 * are pressed; outcomes call bx_sound(). Nothing plays on hover, on page load, or
 * per item of a burst.
 *
 * Settings > Global > Sounds (BxDolSounds, passed to bx_sound_init) picks where
 * sounds play, the sound set, the volume, a set or silence for each kind of action,
 * and the level people start at. Each visitor picks their own level for this
 * browser: full, quiet or off (bx_sound_set_level). The module loads only once a
 * sound can play, and not before the page itself (bx_sound_load_later).
 */
var glBxSounds = {url: '', config: null, module: null, cuelume: null, readyAt: 0, restore: null};

/**
 * The kind of action each cue belongs to (its set or silence in the settings). Likes, reactions, ratings, favorites
 * and follows say so themselves: group 'reactions' in bx_sound(), or data-bx-sound-group on a control.
 */
var aBxSoundGroups = {tap: 'buttons', select: 'choices', toggle: 'choices', open: 'menus', close: 'menus', navigate: 'navigation', loading: 'navigation', success: 'results', warning: 'results', error: 'results', ready: 'notifications', attention: 'notifications'};

/**
 * The attributes bind() plays, and the cue each one plays when it doesn't name another.
 */
var aBxSoundAttributes = {'data-cuelume-tap': 'tap', 'data-cuelume-select': 'select', 'data-cuelume-toggle': 'toggle', 'data-cuelume-open': 'open', 'data-cuelume-close': 'close', 'data-cuelume-navigate': 'navigate'};

/**
 * The cue Settings > Sounds plays for each kind of action as it is changed.
 */
var aBxSoundSamples = {buttons: 'tap', choices: 'toggle', reactions: 'toggle', menus: 'open', navigation: 'navigate', results: 'success', notifications: 'ready'};

/**
 * Quiet plays at this share of the volume.
 */
var BX_SOUND_QUIET = 0.4;

function bx_sound_init(sUrl, oConfig)
{
    glBxSounds.url = sUrl;
    glBxSounds.config = oConfig;

    if(bx_sound_is_on())
        bx_sound_load_later();

    $(document).ready(function() {
        bx_sound_mark_switches();
    });
}

/**
 * Load the module off the page's critical path: a low-priority preload once the page has loaded (import() alone
 * always fetches at high priority), then import() takes it from there. The visitor's first press or key loads it at
 * once if that comes sooner; that press itself is silent, it comes before bind().
 */
function bx_sound_load_later()
{
    var aEvents = ['pointerdown', 'keydown'];
    var fLoad = function() {
        aEvents.forEach(function(sEvent) {
            window.removeEventListener(sEvent, fLoad, true);
        });

        // A module that fails to load leaves the page silent; nothing else depends on it.
        bx_sound_load().catch(function() {});
    };
    var fPreload = function() {
        var oLink = document.createElement('link');
        if(!oLink.relList || !oLink.relList.supports('modulepreload'))
            return fLoad();

        oLink.rel = 'modulepreload';
        oLink.href = glBxSounds.url;
        oLink.setAttribute('fetchpriority', 'low');
        oLink.onload = oLink.onerror = fLoad;
        document.head.appendChild(oLink);
    };

    aEvents.forEach(function(sEvent) {
        window.addEventListener(sEvent, fLoad, true);
    });

    if(document.readyState == 'complete')
        fPreload();
    else
        window.addEventListener('load', fPreload);
}

function bx_sound_load()
{
    if(!glBxSounds.url)
        return Promise.reject(new Error('Interface sounds are not set up on this page.'));

    if(!glBxSounds.module)
        glBxSounds.module = import(glBxSounds.url).then(function(oCuelume) {
            glBxSounds.cuelume = oCuelume;
            bx_sound_apply();

            // Ahead of bind(), which listens on document: the kind of action decides how this one press sounds.
            ['pointerdown', 'click', 'keydown', 'keyup', 'change'].forEach(function(sEvent) {
                window.addEventListener(sEvent, bx_sound_gate, true);
            });
            oCuelume.bind();

            return oCuelume;
        });

    return glBxSounds.module;
}

/**
 * The visitor's level: their own pick in this browser, or where the settings start everyone; off where sounds are off.
 */
function bx_sound_level()
{
    var oConfig = glBxSounds.config;
    if(!oConfig || !oConfig.on)
        return 'off';

    try {
        var sLevel = localStorage.getItem('bx-sounds');
        if(sLevel == 'full' || sLevel == 'quiet' || sLevel == 'off')
            return sLevel;
    }
    catch(e) {}

    return oConfig.level;
}

function bx_sound_is_on()
{
    return bx_sound_level() != 'off';
}

function bx_sound_volume()
{
    return glBxSounds.config.volume * (bx_sound_level() == 'quiet' ? BX_SOUND_QUIET : 1);
}

/**
 * The set a kind of action plays: its own, the main one, or 'off'.
 */
function bx_sound_set(sGroup)
{
    var oGroups = glBxSounds.config.groups || {};
    return sGroup && oGroups[sGroup] ? oGroups[sGroup] : glBxSounds.config.set;
}

/**
 * Cuelume's settings for this page. A press that needs other ones changes them for itself (bx_sound_gate).
 */
function bx_sound_apply()
{
    glBxSounds.restore = null;

    if(!glBxSounds.cuelume)
        return;

    glBxSounds.cuelume.setTheme(glBxSounds.config.set);
    glBxSounds.cuelume.setVolume(bx_sound_volume());
}

/**
 * Runs before bind() for each event that can press a marked control: a kind of action with a set of its own plays in
 * it, and one that is off, or a visitor who turned sounds off, plays nothing. Cuelume reads the set and volume as it
 * plays, so they are back to the page's own on the next tick.
 */
function bx_sound_gate(oEvent)
{
    if(!glBxSounds.cuelume || !(oEvent.target instanceof Element))
        return;

    var oControl = oEvent.target.closest(Object.keys(aBxSoundAttributes).map(function(sAttribute) {
        return '[' + sAttribute + ']';
    }).join(','));
    if(!oControl)
        return;

    var sSet = bx_sound_is_on() ? bx_sound_set(bx_sound_group(oControl)) : 'off';
    if(sSet == glBxSounds.config.set)
        return;

    if(sSet == 'off')
        glBxSounds.cuelume.setVolume(0);
    else
        glBxSounds.cuelume.setTheme(sSet);

    if(!glBxSounds.restore)
        glBxSounds.restore = setTimeout(bx_sound_apply, 0);
}

/**
 * The kind of action of a marked control: data-bx-sound-group on it or around it, otherwise the one of its cue.
 */
function bx_sound_group(oControl)
{
    var oGroup = oControl.closest('[data-bx-sound-group]');
    if(oGroup)
        return oGroup.getAttribute('data-bx-sound-group');

    for(var sAttribute in aBxSoundAttributes) {
        if(!oControl.hasAttribute(sAttribute))
            continue;

        var sCue = oControl.getAttribute(sAttribute);
        return aBxSoundGroups[aBxSoundGroups[sCue] ? sCue : aBxSoundAttributes[sAttribute]];
    }

    return '';
}

/**
 * Play the cue for an outcome, e.g. bx_sound('success', {emphasis: 'subtle'}) once a form is saved. `group` names
 * the kind of action when the cue alone doesn't ('reactions' for a like). Arrivals ('ready') that come together,
 * like several live updates in one poll, play once.
 */
function bx_sound(sCue, oOptions)
{
    if(!bx_sound_is_on())
        return;

    var sSet = bx_sound_set(oOptions && oOptions.group ? oOptions.group : aBxSoundGroups[sCue]);
    if(sSet == 'off')
        return;

    if(sCue == 'ready') {
        var iNow = Date.now();
        if(iNow - glBxSounds.readyAt < 2000)
            return;

        glBxSounds.readyAt = iNow;
    }

    bx_sound_load().then(function(oCuelume) {
        oCuelume.play(sCue, $.extend({}, oOptions, {theme: sSet}));
    }, function() {});
}

/**
 * The reply to an AJAX form: error when UNA refuses it (a non-zero code, or the form or a popup back with a field
 * error), a subtle success when it says the form went through (code 0, a redirect, a reload or a script to run).
 * A reply that names its own sound (`cue`) gets only that one, from processJsonData; a reply that only carries a
 * message plays nothing, since a message alone can say either.
 */
function bx_sound_form_reply(oData)
{
    if(!oData || oData.cue != undefined)
        return;

    var mixedPopup = oData.popup && typeof(oData.popup) == 'object' ? oData.popup.html : oData.popup;
    if((oData.code != undefined && Number.parseInt(oData.code) != 0) || bx_sound_has_field_error(oData.form) || bx_sound_has_field_error(mixedPopup))
        bx_sound('error');
    else if(oData.code != undefined || oData.toast != undefined || oData.redirect != undefined || oData.reload != undefined || oData.eval != undefined)
        bx_sound('success', {emphasis: 'subtle'});
}

/**
 * Whether a form's HTML came back with a field error in it.
 */
function bx_sound_has_field_error(sHtml)
{
    return typeof(sHtml) == 'string' && $('<div>' + sHtml + '</div>').find('.bx-form-warn').toArray().some(function(oWarn) {
        return oWarn.textContent.trim().length > 0;
    });
}

/**
 * The visitor's level of interface sounds in this browser: 'full', 'quiet' or 'off'. A new level that can be heard
 * answers from the same click, which also lets the browser start audio; off is heard as silence.
 */
function bx_sound_set_level(sLevel)
{
    if(!glBxSounds.config || !glBxSounds.config.on)
        return;

    var aLevels = ['off', 'quiet', 'full'];
    var iFrom = aLevels.indexOf(bx_sound_level());
    try {
        localStorage.setItem('bx-sounds', sLevel);
    }
    catch(e) {}

    bx_sound_mark_switches();

    if(sLevel == 'off') {
        // Whatever still rings stops at once; the module stays ready for the next level.
        if(glBxSounds.cuelume) {
            glBxSounds.cuelume.setEnabled(false);
            glBxSounds.cuelume.setEnabled(true);
        }
        return;
    }

    bx_sound_load().then(function() {
        bx_sound_apply();
        bx_sound('toggle', {direction: aLevels.indexOf(sLevel) > iFrom ? 'forward' : 'back'});
    }, function() {});
}

/**
 * The account menu's Sounds item steps through the levels: full, quiet, off.
 */
function bx_sound_toggle(oSwitch)
{
    bx_sound_set_level({full: 'quiet', quiet: 'off', off: 'full'}[bx_sound_level()]);
}

/**
 * Show the visitor's level on every Sounds control: the account menu item's name and icon (volume-2, volume-1,
 * volume-x; the Lucide iconset redraws it from a new <i>), and the checked option of Studio's radio group. Where
 * sounds are off for everyone, the item goes away.
 */
function bx_sound_mark_switches()
{
    var oConfig = glBxSounds.config;
    var sLevel = bx_sound_level();
    var sIcon = {full: 'volume-2', quiet: 'volume-1', off: 'volume-x'}[sLevel];
    var bRedraw = false;

    $('[data-bx-sounds-switch]').each(function() {
        if(!oConfig || !oConfig.on) {
            $(this).closest('li').hide();
            return;
        }

        $(this).attr({'aria-label': oConfig.labels[sLevel], title: oConfig.labels[sLevel]});

        $(this).find('.sys-icon.volume-2, .sys-icon.volume-1, .sys-icon.volume-x').each(function() {
            if($(this).hasClass(sIcon))
                return;

            if(this.tagName.toLowerCase() == 'i')
                $(this).removeClass('volume-2 volume-1 volume-x').addClass(sIcon);
            else {
                $(this).replaceWith($('<i>').addClass('sys-icon ' + sIcon));
                bRedraw = true;
            }
        });
    });

    $('[data-bx-sounds-level]').each(function() {
        var bChecked = $(this).attr('data-bx-sounds-level') == sLevel;
        $(this).attr('aria-checked', bChecked ? 'true' : 'false').attr('tabindex', bChecked ? '0' : '-1');
    });

    // The options of the footer's Sounds menu (BxBaseMenuFooter::getSoundsMenu): links, so every one stays in the tab order.
    $('[data-bx-sounds-option]').each(function() {
        var bCurrent = $(this).attr('data-bx-sounds-option') == sLevel;
        $(this).attr('aria-current', bCurrent ? 'true' : null).closest('li').toggleClass('bx-menu-tab-active', bCurrent);
    });

    if(bRedraw && typeof(bx_iconset_init_lucide) == 'function')
        bx_iconset_init_lucide();
}

/**
 * Settings > Sounds: a choice plays as it is made, with the set and volume picked in the form, before it is saved and
 * even while sounds are off here.
 */
function bx_sound_preview(oSelect)
{
    var oForm = $(oSelect).closest('form');
    var fValue = function(sName) {
        return oForm.find('[name="sys_sounds_' + sName + '"]').val();
    };

    var sOption = $(oSelect).attr('data-bx-sound-option');
    var sValue = $(oSelect).val();
    var sSet = fValue('set') || 'default';
    var fVolume = (parseInt(fValue('volume')) || 100) / 100;
    var sCue = 'toggle';

    if(sOption == 'level') {
        if(sValue == 'off')
            return;
        if(sValue == 'quiet')
            fVolume *= BX_SOUND_QUIET;
    }
    else if(aBxSoundSamples[sOption]) {
        if(sValue == 'off')
            return;
        if(sValue)
            sSet = sValue;
        sCue = aBxSoundSamples[sOption];
    }

    bx_sound_load().then(function(oCuelume) {
        // play() takes the volume now; the page's own is back at once.
        oCuelume.setVolume(fVolume);
        oCuelume.play(sCue, {theme: sSet});
        bx_sound_apply();
    }, function() {});
}

$(document).ready(function() {
    // A cached menu can still carry the Sounds item where sounds are off for everyone.
    if(!glBxSounds.config)
        $('[data-bx-sounds-switch]').closest('li').hide();
});

/**
 * Links that only run a script carry role="button" (BxBaseMenu::_getMenuAttrs, BxDolTemplate::parseLink and the
 * action counters). Like a real button they answer the Space key too: on release, and the press doesn't scroll.
 * Templates that draw one with its own onclick call this from onkeydown/onkeyup; the rest get it delegated below.
 */
function bx_button_key(oEvent, eButton)
{
    if(oEvent.key != ' ')
        return;

    oEvent.preventDefault();
    if(oEvent.type == 'keyup')
        eButton.click();
}

$(document).on('keydown keyup', 'a[role="button"]:not([onkeyup])', function(oEvent) {
    bx_button_key(oEvent, this);
});

function bx_is_mouse()
{
    return matchMedia('(pointer:fine)').matches;
}

function bx_is_touch_device()
{
    return (('ontouchstart' in window) || (navigator.maxTouchPoints > 0) || (navigator.msMaxTouchPoints > 0));
}

/**
 * Check if mobile or desktop device.
 */
function bx_check_mq()
{
    if (typeof glOnCheckMq === 'function') {
        return glOnCheckMq();
    }

    return window.getComputedStyle(document.querySelector('body'), '::before').getPropertyValue('content').replace(/'/g, "").replace(/"/g, "");
}

/**
 * This function loads the passed list of CSS files. In case when this function is called for dynamic loading 
 * of the same file but many times it allows to avoid multiply loadings of the same file.
 */
function bx_get_style(mixedUrl)
{
    if(typeof(mixedUrl) === 'string')
        mixedUrl = new Array(mixedUrl);

    for(let i = 0; i < mixedUrl.length; i++) {
        if(mixedUrl[i] === undefined || !mixedUrl[i].length || $("link[href = '" + mixedUrl[i] + "']").length > 0)
            continue;

        $("head").append($("<link rel='stylesheet' href='" + mixedUrl[i] + "' type='text/css' />"));
    }
}

/**
 * This function loads the passed list of js files and executes callback function when the all files are loaded.
 * In case when this function is called for dynamic loading of the same file but many times (like Plyr video init)
 * it allows to avoid multiply loadings of the same file.
 */
/**
 * Put HTML that may carry <script src> tags into an element without blocking the page.
 * jQuery's .html() fetches such scripts with a synchronous XMLHttpRequest. Here they are
 * loaded first as script elements (in parallel, run in order), then the rest of the HTML
 * is inserted and its inline scripts run as before. Scripts already on the page are skipped.
 * @param oElement - element or selector to put HTML into
 * @param sHtml - HTML string
 * @param fCallback - optional, called with the element as `this` after HTML is inserted
 */
function bx_html_async (oElement, sHtml, fCallback)
{
    var oTarget = $(oElement);
    var fInsert = function () {
        oTarget.html(sHtml);
        if (typeof(fCallback) === 'function')
            fCallback.apply(oTarget.get(0) || oTarget);
    };

    if ('string' !== typeof(sHtml) || !/<script[^>]+src\s*=/i.test(sHtml) || !('content' in document.createElement('template'))) {
        fInsert();
        return;
    }

    var oTemplate = document.createElement('template');
    oTemplate.innerHTML = sHtml;

    var aUrls = [];
    oTemplate.content.querySelectorAll('script[src]').forEach(function (oScript) {
        var sType = oScript.getAttribute('type');
        if (sType && !/^(text|application)\/(java|ecma)script$/i.test(sType))
            return;

        aUrls.push(oScript.src);
        oScript.remove();
    });
    sHtml = oTemplate.innerHTML;

    bx_load_scripts_in_order(aUrls, fInsert);
}

/**
 * Load scripts by adding script elements: downloads run in parallel, scripts run in the
 * given order, and nothing blocks the page. A script is loaded once per page, a second
 * request for it waits for the first one.
 * @param aUrls - script URLs
 * @param fCallback - called when all of them have run or failed
 */
function bx_load_scripts_in_order (aUrls, fCallback)
{
    if (!window.glBxScriptElements)
        window.glBxScriptElements = {};
    var oLoading = window.glBxScriptElements;

    var aWait = [];
    $.each(aUrls, function (i, sUrl) {
        var sKey = bx_script_key(sUrl);
        if (oLoading[sKey]) {
            aWait.push(oLoading[sKey]);
            return;
        }
        if (bx_script_is_on_page(sKey))
            return;

        var oDeferred = $.Deferred();
        var oScript = document.createElement('script');
        oScript.src = sUrl;
        oScript.async = false; // keeps the order of execution
        oScript.onload = function () {
            oDeferred.resolve();
        };
        oScript.onerror = function () {
            // forget a failed script, so that the next request for it downloads it again
            delete oLoading[sKey];
            oScript.remove();
            oDeferred.resolve();
        };
        oLoading[sKey] = oDeferred.promise();
        aWait.push(oLoading[sKey]);
        document.head.appendChild(oScript);
    });

    if (!aWait.length) {
        fCallback();
        return;
    }

    $.when(...aWait).always(fCallback);
}

/**
 * Script URL without the cache busting parameters (rev, _), to compare scripts.
 */
function bx_script_key (sUrl)
{
    try {
        var oUrl = new URL(sUrl, document.baseURI);
        oUrl.searchParams.delete('rev');
        oUrl.searchParams.delete('_');
        return oUrl.href;
    }
    catch (e) {
        return sUrl;
    }
}

function bx_script_is_on_page (sKey)
{
    for (var oScript of document.scripts)
        if (oScript.src && bx_script_key(oScript.src) == sKey)
            return true;

    return 'undefined' !== typeof(aIncludedJs) && Array.isArray(aIncludedJs) && aIncludedJs.map(bx_script_key).indexOf(sKey) != -1;
}

/**
 * Run code that needs jQuery UI's widgets (sortable, slider, autocomplete). Every page has its position utility
 * alone; the pages that use a widget add the whole library, and content that arrives later without it (a grid or a
 * form in a popup) gets it here, once, before the code runs.
 */
function bx_jquery_ui (fCallback)
{
    if (jQuery.fn.sortable !== undefined && jQuery.fn.autocomplete !== undefined)
        return fCallback();

    bx_get_scripts([sUrlRoot + 'plugins_public/jquery-ui/jquery-ui.min.js'], fCallback);
}

function bx_get_scripts (aFiles, fCallback)
{
    let iCounter = 0;
    const
        iLength = aFiles.length,
        fHandler = function() {
            if (iCounter++ >= (iLength-1) && typeof(fCallback) === 'function')
                fCallback();
            else
                fExecute(aFiles[iCounter]);
        },
        // Check if js file is not loaded yet then start to load it and returns Promise.
        // All functions which try to load the same file will wait for loading of the file
        // and then continue to work
        fExecute = function(sFile) {
            if ('undefined' === typeof(glBxLoadedScripts[sFile]))
                glBxLoadedScripts[sFile] = { complete : $.bxGetCachedScript(sFile).done(fHandler) };
            else
                glBxLoadedScripts[sFile].complete.then(fHandler);
        };

    if ('undefined' === typeof(glBxLoadedScripts))
        glBxLoadedScripts = {};

    fExecute(aFiles[iCounter]);
}

jQuery.bxGetCachedScript = function(sUrl, oOptions) 
{
    oOptions = $.extend(oOptions || {}, {
        dataType: "script",
        cache: true,
        url: sUrl
    });

    return jQuery.ajax(oOptions);
};

function bx_is_selector_in_stylesheet(sSel)
{
    var a = [];
    var aSs = document.styleSheets;
    for (var sSheet = 0; sSheet < aSs.length; sSheet++) {
        var ruleList = document.styleSheets[sSheet].cssRules;
        for (var rule = 0; rule < ruleList.length; rule++)
           a.push(ruleList[rule].selectorText);
    }
    return -1 !== a.indexOf(sSel);
}

/**
 * Show another icon in place of one: a new `<i class="sys-icon ...">` (with an emoji inside, if given) replaces it,
 * and the icon set draws it. The Lucide set has replaced each <i> with an <svg>, so changing the classes of what
 * is there now changes nothing on screen.
 * @param oIcons - the icon elements (a jQuery set, an element or a selector)
 * @param sClasses - the icon's classes after sys-icon: its name and its own classes (`thumbs-up sys-icon-filled`)
 * @param sHtml - an emoji to show instead of a drawing
 */
function bx_set_icon(oIcons, sClasses, sHtml)
{
    var bChanged = false;
    $(oIcons).each(function() {
        $(this).replaceWith($('<i>').attr('class', 'sys-icon ' + sClasses).html(sHtml || ''));
        bChanged = true;
    });

    if(bChanged && typeof window.bx_iconset_init_lucide === 'function')
        bx_iconset_init_lucide();
}

function bx_copy_to_clipboard(s, onSuccess, onFail)
{
    if ("undefined" === typeof(onSuccess))
        onSuccess = function (){};
    if ("undefined" === typeof(onFail))
        onFail = function (){};

    const oClip = navigator.clipboard;
    if ("undefined" !== typeof(oClip)) {
        navigator.clipboard.writeText(s).then(onSuccess, onFail);
    } 
    else {
        if (document.execCommand) {
            const el = document.createElement("input");
            el.value = s;
            document.body.append(el);

            el.select();
            el.setSelectionRange(0, s.length);

            if (document.execCommand("copy")) {
                onSuccess();
            }

            el.remove();
        }
        else {
            onFail();
        }
    }
}

function bx_regexp_escape(s) 
{
    return s
        .replace(/[|\\{}()[\]^$+*?.]/mg, '\\$&')
        .replace(/-/mg, '\\x2d');
}

function bx_get_regexp(sType) 
{
    var o = {
        tag:"(<([^>]+bx-tag[^>]+)>)",
        mention: "(<([^>]+bx-mention-link[^>]+)>)",
        url: "(([A-Za-z]{3,9}:(?:\\/\\/)?)(?:[\\-;:&=\\+\\$,\\w]+@)?[A-Za-z0-9\\.\\-]+|(?:www\\.|[\\-;:&=\\+\\$,\\w]+@)[A-Za-z0-9\\.\\-]+)((?:\\/[\\+~%#\\/\\.\\w\\-_!\\(\\)]*)?\\??(?:[\\-\\+=&;%@\\.\\w_]*)#?(?:[\\.\\!\\/\\w]*))?"
    };

    return o[sType];
}

function bx_process_links()
{
    // process links in container
    $('.bx-lnk-cnt .bx-lnk-src:not(.bx-inited)').each(function() {
        $(this).addClass('bx-inited');
        var sUrl = $(this).prop('href');
        $(this).parents('.bx-lnk-cnt').first().addClass('cursor-pointer').click(function(oEvent){
            if ($(oEvent.target).closest('a').length == 0 && $(oEvent.target).closest('button').length == 0 && $(oEvent.target).closest('form').length == 0 &&  $(oEvent.target).closest('input').length == 0){
                location.href = sUrl;
            }
        });
    });
}


function bx_redirect_for_external_links (e)
{
    if ('undefined' === typeof(aDolOptions.sys_confirmation_before_redirect) || 'on' !== aDolOptions.sys_confirmation_before_redirect)
        return;

    var aExclude = ['javascript:', 'about:', sUrlRoot];
    var sPattern = 'a';
    $(aExclude).each(function () {
        sPattern += ':not([href^="' + this + '"])';
    });
    if ('undefined' !== typeof(aDolOptions.sys_storage_s3_endpoint) && aDolOptions.sys_storage_s3_endpoint.length)
        sPattern += ':not([href^="https://' + aDolOptions.sys_storage_s3_endpoint + '"])';

    sPattern += ":is([href^='http://'],[href^='https://'])";

    if ('undefined' === typeof(e))
        e = $('document');

    e.find(sPattern).each(function() {
        if ($(this).attr('href').match(/s3\.amazonaws\.com/))
            return;
            
        $(this).on('contextmenu', function(e) {
            e.preventDefault();
        });
        $(this).on('click', function() {
        	var $this = $(this);
            bx_redirect_for_external_links_open($this.attr('href'));
	        return false;
        });
    });
}

function bx_redirect_for_external_links_open (sHref)
{
    //bx_confirm(_t('_sys_redirect_confirmation', sHref).replace(/\&quot;/g, ''), function () {
    //    window.open(sHref, '_blank').focus();
    //});
    window.open(sUrlRoot + 'page.php?i=redirect&url=' + encodeURIComponent(sHref), '_blank').focus();
}

function bx_agents_action(oElement, sTool, sAction, aParams)
{
    var oDate = new Date();
    var sQueryUrl = sUrlRoot + 'agents.php';
    var oQueryParams = jQuery.extend({}, {t: sTool, a: sAction, _t:oDate.getTime()}, aParams != undefined ? aParams : {});

    bx_loading_btn(oElement, true);

    jQuery.post (
        sQueryUrl,
        oQueryParams,
        function(oData) {
            bx_loading_btn(oElement, false);

            processJsonData(oData);
        },
        'json'
    );
}

function bx_get_focusable(oContext = 'document')
{
    return Array.from(oContext.querySelectorAll('button, [href], input:not([type="hidden"]), textarea, select, [tabindex]:not(.bx-focus-trap, [tabindex="-1"])')).filter(function(oElement) { 
        return !$(oElement).closest(':hidden').length; 
    });
}

function bx_clicked_stack_register()
{
    const iStackMaxLenth = 3;

    $('a,button').filter(function(iIndex, oElement) {
        return !$(oElement).closest('.bx-sidebar').length;
    }).on('click', function() {
        if(typeof window.glClickedStack === 'undefined')
            window.glClickedStack = [];    

        window.glClickedStack.push(this);

        if(window.glClickedStack && window.glClickedStack.length > iStackMaxLenth)
            window.glClickedStack = window.glClickedStack.slice(-iStackMaxLenth);
    });
}

function bx_clicked_stack_lenth()
{
    return window.glClickedStack ? window.glClickedStack.length : 0;
}

function bx_clicked_stack_get()
{
    const iLenth = bx_clicked_stack_lenth();
    return iLenth > 0 ? window.glClickedStack[iLenth - 1] : false;
}

function bx_clicked_stack_pop()
{
    return window.glClickedStack && window.glClickedStack.length > 0 ? window.glClickedStack.pop() : false;
}

/**
 * Overlay scrollbar for a scroll box inside a rounded frame (Studio blocks, popup menus): the box's native bar is hidden and an SVG over
 * the frame draws a track and a thumb along the box's right edge and round the frame's corners where the box meets them, so the bar
 * follows the panel's shape. The thumb shows while the pointer is over the frame or the box scrolls (see common.css); it isn't dragged,
 * the box still scrolls by wheel, touch and keyboard. The SVG is redrawn on scroll, on resize and when the content changes. The bar
 * keeps clear of the box's scroll-padding at the top and bottom, the part a fixed header or footer covers.
 *
 * @param oScroller - the element that scrolls (overflow-y: auto)
 * @param oFrame - the rounded element the bar is drawn over: the scroller itself or an ancestor
 * @param oClasses - class names, to keep a caller's own styles: svg, track, thumb, scroller (hides the native bar), scrolling (on the
 *                   frame while the box scrolls), hover (on the frame, shows the bar on hover); an empty name adds nothing.
 *                   Also inset: how far the bar's centre line is from the frame's edge, 6px unless given (the 4px bar with a 4px gap).
 */
function bx_scrollbar_overlay(oScroller, oFrame, oClasses)
{
    if(!oScroller || !oFrame || oScroller.bxScrollbar)
        return;

    var c = $.extend({
        svg: 'bx-scrollbar',
        track: 'bx-scrollbar-track',
        thumb: 'bx-scrollbar-thumb',
        scroller: 'bx-scrollbar-scroller',
        scrolling: 'bx-scrollbar-scrolling',
        hover: 'bx-scrollbar-hover',
        inset: 6
    }, oClasses || {});

    var sNs = 'http://www.w3.org/2000/svg';
    var oSvg = document.createElementNS(sNs, 'svg');
    oSvg.setAttribute('class', c.svg);
    oSvg.setAttribute('aria-hidden', 'true');
    oSvg.style.cssText = 'position: absolute; top: 0; left: 0; width: 100%; height: 100%; overflow: visible; pointer-events: none;'; // never in the flow, even before its stylesheet loads
    var oTrack = document.createElementNS(sNs, 'path');
    oTrack.setAttribute('class', c.track);
    oTrack.setAttribute('fill', 'none');
    var oThumb = document.createElementNS(sNs, 'path');
    oThumb.setAttribute('class', c.thumb);
    oThumb.setAttribute('fill', 'none');
    oSvg.appendChild(oTrack);
    oSvg.appendChild(oThumb);
    oFrame.insertBefore(oSvg, oFrame.firstChild); // first, so a scroll box that is the frame's :last-child stays it

    if(getComputedStyle(oFrame).position === 'static')
        oFrame.style.position = 'relative';
    $(oFrame).addClass(c.hover);
    $(oScroller).addClass(c.scroller);

    var oState = {scroller: oScroller, frame: oFrame, svg: oSvg, track: oTrack, thumb: oThumb, timer: null, mutation: null, inset: c.inset};
    oScroller.bxScrollbar = oState;

    var oResize = null, oMutation = null;
    var fUpdate = function() {
        if(!oScroller.isConnected) { // a popup that was removed
            if(oResize)
                oResize.disconnect();
            if(oMutation)
                oMutation.disconnect();
            $(window).off('resize', fUpdate);
            return;
        }

        bx_scrollbar_overlay_update(oState);
    };

    oScroller.addEventListener('scroll', function() {
        fUpdate();
        if(!c.scrolling)
            return;

        $(oFrame).addClass(c.scrolling);
        clearTimeout(oState.timer);
        oState.timer = setTimeout(function() {
            $(oFrame).removeClass(c.scrolling);
        }, 800);
    }, {passive: true});
    if(window.ResizeObserver) {
        oResize = new ResizeObserver(fUpdate);
        oResize.observe(oScroller);
    }
    if(window.MutationObserver) {
        oMutation = new MutationObserver(function() {
            clearTimeout(oState.mutation);
            oState.mutation = setTimeout(fUpdate, 50);
        });
        oMutation.observe(oScroller, {childList: true, subtree: true, attributes: true});
    }
    $(window).on('resize', fUpdate);

    fUpdate();
}

function bx_scrollbar_overlay_update(o)
{
    var oScroller = o.scroller, iRange = oScroller.scrollHeight - oScroller.clientHeight;
    if(iRange <= 1) {
        o.svg.style.display = 'none';
        return;
    }
    o.svg.style.display = '';

    // The frame's own units: a popup scales in, so its rects are scaled for a moment while the SVG inside it scales along with it.
    var fW = o.frame.offsetWidth, fH = o.frame.offsetHeight;
    var oRf = o.frame.getBoundingClientRect(), oRs = oScroller.getBoundingClientRect();
    var fScale = oRf.width > 0 && fW > 0 ? oRf.width / fW : 1;
    var fTop = (oRs.top - oRf.top) / fScale, fBottom = (oRs.bottom - oRf.top) / fScale, fRight = (oRs.right - oRf.left) / fScale;

    var oCss = getComputedStyle(oScroller), oCssFrame = getComputedStyle(o.frame);
    fTop += Number.parseFloat(oCss.scrollPaddingTop) || 0;
    fBottom -= Number.parseFloat(oCss.scrollPaddingBottom) || 0;

    // A corner follows the scroll box's own radius or, where the box meets the frame's edge, the frame's.
    var fRadiusT = fTop < 1 ? (Number.parseFloat(oCss.borderTopRightRadius) || Number.parseFloat(oCssFrame.borderTopRightRadius) || 0) : 0;
    var fRadiusB = Number.parseFloat(oCss.borderBottomRightRadius) || (fBottom > fH - 1 ? Number.parseFloat(oCssFrame.borderBottomRightRadius) || 0 : 0);

    // The bar's centre line, in from the edge (6px: 4px wide with a 4px gap). The corners' radii are the frame's less this inset, so the
    // bar runs parallel to the frame's edge round them.
    var fInset = o.inset || 6;
    var fRt = Math.max(fRadiusT - fInset, 0), fRb = Math.max(fRadiusB - fInset, 0);
    var fX = fRight - fInset;

    // Smooth corners (corner-shape: squircle, Designer > Settings > Corners) are superellipses: the bar follows that curve, not an arc.
    var fPowerT = bx_scrollbar_overlay_power(fRadiusT > 0 && Number.parseFloat(oCss.borderTopRightRadius) ? oCss : oCssFrame, 'Top');
    var fPowerB = bx_scrollbar_overlay_power(Number.parseFloat(oCss.borderBottomRightRadius) ? oCss : oCssFrame, 'Bottom');

    // round the top corner when the scroll box starts at the frame's top, down the right edge, round the bottom corner
    var sPath = 'M' + (fX - fRt) + ' ' + (fTop + fInset) + bx_scrollbar_overlay_turn(fRight, fTop, fRadiusT, fInset, fPowerT, false);
    sPath += ' L' + fX + ' ' + (fBottom - fInset - fRb) + bx_scrollbar_overlay_turn(fRight, fBottom, fRadiusB, fInset, fPowerB, true);

    o.svg.setAttribute('viewBox', '0 0 ' + fW + ' ' + fH);
    o.track.setAttribute('d', sPath);
    o.thumb.setAttribute('d', sPath);

    var fLength = o.thumb.getTotalLength();
    var fThumb = Math.max(fLength * oScroller.clientHeight / oScroller.scrollHeight, 24);
    var fOffset = (fLength - fThumb) * oScroller.scrollTop / iRange;
    o.thumb.setAttribute('stroke-dasharray', fThumb + ' ' + fLength);
    o.thumb.setAttribute('stroke-dashoffset', -fOffset);
}

/**
 * Overlay scrollbars for the popup contents in oContext (a popup being shown, see jquery.dolPopup.js) that scroll, such as the header's
 * More and account menus, drawn over the popup's rounded box. Studio keeps the native bar in its popups.
 */
/**
 * The exponent of a right corner's curve: 2 for a round corner (an arc), 2^K for corner-shape: superellipse(K), so 4 for a squircle.
 * Browsers without corner-shape draw arcs.
 */
function bx_scrollbar_overlay_power(oCss, sSide)
{
    var sShape = oCss['corner' + sSide + 'RightShape'] || '';
    if(sShape == 'squircle')
        return 4;

    var aMatch = /^superellipse\(\s*([\d.]+)\s*\)$/.exec(sShape);
    var fK = aMatch ? Number.parseFloat(aMatch[1]) : 1;
    return fK > 1 && Number.isFinite(fK) ? Math.pow(2, fK) : 2;
}

/**
 * The bar's way round a right corner of the frame (radius fRadius, at the frame's top or bottom edge fEdge): nothing for a square
 * corner, an arc for a round one, the superellipse's own curve for a smooth one. A smooth corner too small for the inset
 * (under three times it) gets the arc: moved inwards, its curve would fold over itself.
 */
function bx_scrollbar_overlay_turn(fRight, fEdge, fRadius, fInset, fPower, bBottom)
{
    var fR = Math.max(fRadius - fInset, 0);
    if(fR <= 0)
        return '';

    if(fPower > 2 && fRadius >= 3 * fInset)
        return bx_scrollbar_overlay_corner(fRight - fRadius, bBottom ? fEdge - fRadius : fEdge + fRadius, fRadius, fInset, fPower, bBottom);

    var fX = fRight - fInset;
    return ' A' + fR + ' ' + fR + ' 0 0 1 ' + (bBottom ? (fX - fR) + ' ' + (fEdge - fInset) : fX + ' ' + (fEdge + fInset + fR));
}

/**
 * A right corner of the bar's centre line: the frame's superellipse corner (centre fCx, fCy; radius fR; exponent fPower) moved inwards
 * by the inset along its normal, so the bar stays parallel to the edge all the way round. Line segments: from the top edge to the
 * right edge (top corner) or from the right edge to the bottom edge (bottom corner).
 */
function bx_scrollbar_overlay_corner(fCx, fCy, fR, fInset, fPower, bBottom)
{
    var iSteps = 16, sPath = '';
    for(var i = bBottom ? 0 : 1; i <= iSteps; i++) {
        var fT = (bBottom ? iSteps - i : i) / iSteps * Math.PI / 2;

        // a point of |u|^p + |v|^p = 1 in the corner's quadrant (u to the right, v away from the centre vertically) and its normal
        var fU = Math.pow(Math.sin(fT), 2 / fPower), fV = Math.pow(Math.cos(fT), 2 / fPower);
        var fNu = Math.pow(fU, fPower - 1), fNv = Math.pow(fV, fPower - 1), fN = Math.hypot(fNu, fNv) || 1;

        var fX = fCx + fR * fU - fInset * fNu / fN;
        var fY = fR * fV - fInset * fNv / fN;
        sPath += ' L' + fX.toFixed(2) + ' ' + (bBottom ? fCy + fY : fCy - fY).toFixed(2);
    }

    return sPath;
}

function bx_scrollbar_overlay_popups(oContext)
{
    $(oContext).not('.bx-std *').find('.bx-popup-content').each(function() {
        var sOverflow = getComputedStyle(this).overflowY;
        if(sOverflow === 'auto' || sOverflow === 'scroll')
            // 2px from the popup's edge: menu items end 8px from it, so 2px stay clear between the 4px bar and a highlighted item.
            bx_scrollbar_overlay(this, $(this).closest('.bx-popup').get(0) || this, {inset: 4});
    });
}

/**
 * Menus: one highlight follows the pointer from item to item instead of each item lighting up on its own. It is
 * the list's ::before (.bx-menu-highlight-list: tailwind.css for popups, Artificer's general.css for the header's
 * main menu), set to the item under the pointer, or the one focused from the keyboard, through CSS variables; it
 * slides between items and fades out when the pointer leaves the list. Touch has no hover: taps don't move it.
 *
 * Popup menus get it as they open (jquery.dolPopup.js), the menus on the page on load.
 * @param oContext - a popup, or an element with popups in it
 */
function bx_menu_highlight(oContext)
{
    $(oContext).not('.bx-std *').find('.bx-popup ul').filter(function() {
        var oList = $(this);
        return !oList.is('.bx-menu-hor, .bx-menu-custom-hor, .bx-menu-list-desc-cards, .bx-menu-highlight-list') && oList.children('li').find('a').length > 1;
    }).each(function(iIndex, eList) {
        bx_menu_highlight_list(eList);
    });

    bx_menu_highlight_blocks(oContext);
}

function bx_menu_highlight_blocks(oContext)
{
    var oScope = oContext ? $(oContext) : $(document);
    var sSelector = '#bx-toolbar ul.bx-menu-main, ul.bx-menu-object-sys_homepage, ul.bx-menu-object-sys_profile_stats, ul.bx-menu-vertical-more-less, ul.bx-menu-object-bx_forum_categories, ul.bx-menu-profile-followings, ul.bx-menu-pf-subitems, .bx-db-content > ul.bx-menu-ver, .bx-category-list, .bx-ads-categories-cnt';
    var oMatches = oScope.find(sSelector).add(oScope.filter(sSelector));

    oMatches.not('.bx-std *, .bx-popup *, .bx-menu-hor, .bx-menu-custom-hor, .bx-menu-highlight-list').each(function(iIndex, eList) {
        var sItemSel = eList.tagName === 'UL' ? 'li' : '.bx-category-list-item, .bx-ads-category';
        if($(eList).children(sItemSel).find('a').length > 1)
            bx_menu_highlight_list(eList);
    });
}

$(document).ready(function() {
    // The header's main menu, the homepage's apps grid, vertical block menus, and category lists.
    bx_menu_highlight_blocks(document);

    // Re-attach on dynamic / HTMX page swaps.
    $(document).on('htmx:afterSwap htmx:afterSettle', function(oEvent) {
        var oOrig = oEvent && oEvent.originalEvent;
        var oTarget = (oOrig && oOrig.detail && oOrig.detail.target) || (oEvent && oEvent.detail && oEvent.detail.target) || (oEvent && oEvent.target) || document;
        bx_menu_highlight_blocks(oTarget);
    });

    // The header's main menu: the current tab's pill slides to the next current tab (styled in Artificer's general.css).
    $('#bx-toolbar ul.bx-menu-main').not('.bx-std *, .bx-popup *, .bx-menu-current-pill').each(function(iIndex, eList) {
        bx_menu_current_pill(eList);
    });
});

/**
 * The header's main menu: the current tab's fill is one pill, the list's ::after, that slides to the new current tab when
 * it changes without a page load (HTMX navigation: BxArtificerUtils::mmenuClickAl moves bx-menu-tab-active), as NEO's
 * tabs do. It is placed through CSS variables, as the hover highlight (bx_menu_highlight_list). A page load, a new
 * width or the More fit put it in place at once; only a change of the current tab slides it.
 * @param eList - the menu's ul
 */
function bx_menu_current_pill(eList)
{
    var oList = $(eList).addClass('bx-menu-current-pill');
    var iFrame = 0, eCurrent = null, bResized = false;

    var fPlace = function() {
        iFrame = 0;

        var oItem = oList.children('li.bx-menu-tab-active').filter(':visible').first();
        if(!oItem.length) {
            oList.removeClass('bx-menu-current-on');
            eCurrent = null;
            return;
        }

        var oListBox = eList.getBoundingClientRect(), oBox = oItem.get(0).getBoundingClientRect();
        if(!oBox.width || !oBox.height)
            return;

        // a slide to another tab while the pill shows; a page load or a new width put it in place at once. Another call for
        // the same tab (a class or size change during the slide) leaves the slide as it is.
        var bJump = !oList.hasClass('bx-menu-current-on') || bResized;
        if(bJump || eCurrent !== oItem.get(0))
            oList.toggleClass('bx-menu-current-jump', bJump);
        eCurrent = oItem.get(0);
        bResized = false;

        // the list may be scaled or moved (the header's centring transform): back to its own pixels, as the hover highlight
        var fScale = eList.offsetWidth && Math.abs(oListBox.width - eList.offsetWidth) >= 1 ? oListBox.width / eList.offsetWidth : 1;
        eList.style.setProperty('--bx-menu-current-x', ((oBox.left - oListBox.left) / fScale - eList.clientLeft) + 'px');
        eList.style.setProperty('--bx-menu-current-y', ((oBox.top - oListBox.top) / fScale - eList.clientTop) + 'px');
        eList.style.setProperty('--bx-menu-current-w', (oBox.width / fScale) + 'px');
        eList.style.setProperty('--bx-menu-current-h', (oBox.height / fScale) + 'px');

        if(bJump) {
            // laid out in place before it shows, so the next change slides from here
            eList.getBoundingClientRect();
            oList.addClass('bx-menu-current-on');
        }
    };

    var fSchedule = function() {
        if(!iFrame)
            iFrame = window.requestAnimationFrame(fPlace);
    };

    // the tabs' classes (the current one, the More fit) and the list's (the fit done); not the list's style, where the
    // pill's place is written
    if('MutationObserver' in window)
        new MutationObserver(fSchedule).observe(eList, {attributes: true, attributeFilter: ['class'], subtree: true});

    if('ResizeObserver' in window)
        new ResizeObserver(fSchedule).observe(eList);

    $(window).on('resize', function() {
        bResized = true;
        fSchedule();
    });
    // HTMX navigation marks the next current tab after its swap (BxArtificerUtils::mmenuClickAl)
    $(document).on('htmx:afterSettle', fSchedule);

    fSchedule();
}

function bx_menu_highlight_list(eList)
{
    var oList = $(eList).addClass('bx-menu-highlight-list');
    var sItemSel = eList.tagName === 'UL' ? 'li' : '.bx-category-list-item, .bx-ads-category';
    var sSkipSel = '.bx-menu-no-highlight, .bx-menu-item-switch-profile, .bx-menu-item-logout, .bx-menu-tab-active, .bx-menu-item-active';

    // Inside a popup or nested subitems list that hangs from this list: not this list's to light.
    var fHanging = function(eTarget) {
        var ePopup = $(eTarget).closest('.bx-popup').get(0);
        if(ePopup && $.contains(eList, ePopup))
            return true;

        var eNested = $(eTarget).closest('.bx-menu-highlight-list').get(0);
        return !!eNested && eNested !== eList && $.contains(eList, eNested);
    };

    var fItem = function(eTarget) {
        if(fHanging(eTarget) || $(eTarget).closest('.bx-menu-no-highlight').length)
            return null;

        var oSwitchRow = $(eTarget).closest('.bx-map-switch-row');
        if(oSwitchRow.length && $.contains(eList, oSwitchRow.get(0)) && oSwitchRow.is(':visible'))
            return oSwitchRow.get(0);

        var oItem = $(eTarget).closest(oList.children(sItemSel));
        if(!oItem.length || !oItem.is(':visible') || oItem.is(sSkipSel) || !oItem.find('a').length)
            return null;

        return oItem.get(0);
    };

    var fMove = function(eItem) {
        var oItem = $(eItem);
        var eMeasure = oItem.children('.bx-menu-item-cnt').children('.bx-menu-item-link').get(0) || eItem;
        var oListBox = eList.getBoundingClientRect(), oBox = eMeasure.getBoundingClientRect();

        // the first item it lights fades in where it is (.bx-menu-highlight-jump transitions only the opacity), later
        // ones slide to theirs
        var bJump = !oList.hasClass('bx-menu-highlight-on');
        oList.toggleClass('bx-menu-highlight-jump', bJump);

        // boxes are on screen, so scaled while the popup grows in: back to the list's own pixels. offsetWidth is a whole
        // number, so a list 189.8px wide is under a pixel off it without being scaled: taking that for a scale would
        // put the highlight further off its item the lower the item is.
        var fScale = eList.offsetWidth && Math.abs(oListBox.width - eList.offsetWidth) >= 1 ? oListBox.width / eList.offsetWidth : 1;
        eList.style.setProperty('--bx-menu-highlight-x', ((oBox.left - oListBox.left) / fScale - eList.clientLeft) + 'px');
        eList.style.setProperty('--bx-menu-highlight-y', ((oBox.top - oListBox.top) / fScale - eList.clientTop) + 'px');
        eList.style.setProperty('--bx-menu-highlight-w', (oBox.width / fScale) + 'px');
        eList.style.setProperty('--bx-menu-highlight-h', (oBox.height / fScale) + 'px');

        if(bJump) {
            // laid out at its first item before it shows: otherwise the next move, which ends the jump, doesn't slide
            eList.getBoundingClientRect();
            oList.addClass('bx-menu-highlight-on');
        }
    };

    oList.on('pointerover', function(oEvent) {
        if(oEvent.originalEvent?.pointerType === 'touch')
            return;

        var oTarget = $(oEvent.target);
        var eItem = fItem(oEvent.target);
        if(eItem)
            fMove(eItem);
        else if(!oTarget.is('.bx-map-switch-list') && (fHanging(oEvent.target) || oTarget.closest('.bx-menu-no-highlight').length || oTarget.closest(oList.children(sItemSel)).is(sSkipSel)))
            oList.removeClass('bx-menu-highlight-on');
    }).on('pointerleave', function() {
        oList.removeClass('bx-menu-highlight-on');
    }).on('focusin', function(oEvent) {
        var oTarget = $(oEvent.target);
        var eItem = fItem(oEvent.target);
        if(eItem && oTarget.is(':focus-visible'))
            fMove(eItem);
        else if(oTarget.closest('.bx-menu-no-highlight').length || oTarget.closest(oList.children(sItemSel)).is(sSkipSel))
            oList.removeClass('bx-menu-highlight-on');
    }).on('focusout', function(oEvent) {
        if(!oEvent.relatedTarget || !$.contains(eList, oEvent.relatedTarget))
            oList.removeClass('bx-menu-highlight-on');
    });
}

/**
 * Block header segmented tabs (.bx-db-menu ul.bx-menu-hor / ul.bx-menu-custom-hor, tailwind.css):
 * Studio's segmented switcher on site blocks — the selected tab's raised plate is the track's ::before,
 * placed under the active li via --bx-seg-x and --bx-seg-w so it slides when bx-menu-tab-active moves.
 */
(function() {
    if(!('MutationObserver' in window))
        return;

    var sTrackSel = '.bx-db-menu ul.bx-menu-hor:not(.bx-menu-submenu-more-auto), .bx-db-menu ul.bx-menu-custom-hor:not(.bx-menu-submenu-more-auto)';

    var isTabTrack = function(oTrack) {
        if(!oTrack || oTrack.getAttribute('aria-hidden') === 'true' || oTrack.closest('.bx-std, .bx-popup'))
            return false;
        return !!oTrack.querySelector(':scope > li.bx-stl-mil-sm, :scope > li > a.bx-stl-mil-sm, :scope > li > div > a.bx-stl-mil-sm');
    };

    var place = function(oTrack) {
        var oTab = oTrack.querySelector(':scope > li.bx-menu-tab-active, :scope > li.bx-mma-has-active');
        if(!oTab || !oTab.offsetWidth) {
            oTrack.style.setProperty('--bx-seg-w', '0px');
            oTrack.dataset.bxSeg = 'empty';
            return;
        }

        oTrack.style.setProperty('--bx-seg-x', oTab.offsetLeft + 'px');
        oTrack.style.setProperty('--bx-seg-w', oTab.offsetWidth + 'px');
        if(oTrack.dataset.bxSeg === undefined || oTrack.dataset.bxSeg === 'empty') {
            oTrack.dataset.bxSeg = '1';
            oTrack.getBoundingClientRect(); // first placement applies before the slide transition turns on
            oTrack.dataset.bxSeg = 'on';
        }
    };

    var oResize = 'ResizeObserver' in window ? new ResizeObserver(function(aEntries) {
        aEntries.forEach(function(oEntry) {
            place(oEntry.target);
        });
    }) : null;

    // Studio's More menus handle overflow themselves. Other block tabs keep
    // their native scroller, with buttons only when the full row cannot fit.
    var initScroll = function() {
        var oBox = this;
        var oPrev = oBox.previousElementSibling;
        var oNext = oBox.nextElementSibling;
        if(oBox.bxScroll || !oPrev || !oNext || !oPrev.matches('.bx-db-scroll') || !oNext.matches('.bx-db-scroll'))
            return;

        // Keep keyboard focus on the button when it reaches an edge.
        var disable = function(oButton, bDisabled) {
            oButton.setAttribute('aria-disabled', String(bDisabled));
            oButton.classList.toggle('bx-btn-disabled', bDisabled);
        };
        var edges = function() {
            var iOffset = Math.abs(oBox.scrollLeft);
            disable(oPrev, iOffset < 1);
            disable(oNext, iOffset >= oBox.scrollWidth - oBox.clientWidth - 1);
        };
        var update = function() {
            if(!oBox.isConnected)
                return;
            // Add the buttons' widths back so widening the box can remove them.
            var iWidth = oBox.clientWidth + oPrev.offsetWidth + oNext.offsetWidth;
            // In an extremely narrow column leave room for the menu itself.
            var iButton = parseFloat(getComputedStyle(oPrev).minWidth) || 0;
            var bOverflow = iWidth > 0 && iWidth >= 3 * iButton && oBox.scrollWidth > iWidth + 1;
            oBox.parentElement.toggleAttribute('data-bx-overflow', bOverflow);
            oPrev.hidden = oNext.hidden = !bOverflow;
            if(bOverflow)
                edges();
        };
        var move = function() {
            if(this.getAttribute('aria-disabled') === 'true')
                return;
            var iDirection = getComputedStyle(oBox).direction === 'rtl' ? -1 : 1;
            oBox.scrollBy(iDirection * (this === oNext ? 1 : -1) * oBox.clientWidth, 0);
        };

        oPrev.addEventListener('click', move);
        oNext.addEventListener('click', move);
        oBox.addEventListener('scroll', edges, {passive: true});
        var oSize = new ResizeObserver(update);
        var observe = function() {
            oSize.disconnect();
            oSize.observe(oBox);
            Array.from(oBox.children).forEach(function(oChild) { oSize.observe(oChild); });
        };
        observe();
        new MutationObserver(observe).observe(oBox, {childList: true});
        oBox.bxScroll = true;
    };

    var init = function(oRoot) {
        if(!oRoot || document.body.classList.contains('bx-std'))
            return;

        if(oResize) {
            var sBoxes = '.bx-db-menu-tab:not(.bx-db-menu-tab-more-auto)';
            $(oRoot).find(sBoxes).addBack(sBoxes).each(initScroll);
        }

        $(oRoot).find(sTrackSel).addBack(sTrackSel).each(function() {
            if(this.bxSeg || !isTabTrack(this))
                return;

            this.bxSeg = true;
            place(this);
            if(oResize)
                oResize.observe(this);
        });
    };

    $(document).ready(function() {
        if(document.body.classList.contains('bx-std'))
            return;

        init(document.body);

        new MutationObserver(function(aMutations) {
            aMutations.forEach(function(oMutation) {
                if(oMutation.type === 'attributes') {
                    var oParent = oMutation.target.parentElement;
                    if(oParent && oParent.bxSeg)
                        place(oParent);
                }
                else {
                    if(oMutation.target.bxSeg)
                        place(oMutation.target);
                    if(oResize) {
                        oMutation.removedNodes.forEach(function(oNode) {
                            if(oNode.nodeType !== 1 || oNode.isConnected)
                                return;

                            var unobserve = function(oTrack) {
                                if(oTrack.bxSeg) {
                                    oResize.unobserve(oTrack);
                                    delete oTrack.bxSeg;
                                }
                            };
                            unobserve(oNode);
                            oNode.querySelectorAll('ul').forEach(unobserve);
                        });
                    }
                    oMutation.addedNodes.forEach(function(oNode) {
                        if(oNode.nodeType === 1)
                            init(oNode);
                    });
                }
            });
        }).observe(document.body, {subtree: true, childList: true, attributes: true, attributeFilter: ['class', 'style']});
    });
})();

/** @} */
