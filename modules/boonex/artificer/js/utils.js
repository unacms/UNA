function BxArtificerUtils(oOptions)
{
    this._sActionUri = oOptions.sActionUri;
    this._sActionUrl = oOptions.sActionUrl;
    this._sObject = oOptions.sObject;
    this._aHtmlIds = undefined == oOptions.aHtmlIds ? {} : oOptions.aHtmlIds;  
    this._sColorScheme = undefined == oOptions.sColorScheme ? 'auto' : oOptions.sColorScheme;

    if(typeof htmx !== 'undefined') {
        // Restore the whole server-rendered shell on Back/Forward, including its menu state.
        htmx.on('htmx:before:history:restore', function() {
            if(document.querySelector('a[hx-sync="body:replace"]'))
                htmx.config.history = 'reload';
        });
        var oNavigation;
        htmx.on('htmx:before:request', function(evt) {
            var oContext = evt.detail.ctx;
            if(oContext.sourceElement.matches('a[hx-sync="body:replace"]')) {
                oNavigation = oContext;
            }
        });
        htmx.on('htmx:after:request', function(evt) {
            var oContext = evt.detail.ctx;
            if(!oContext.sourceElement.matches('a[hx-sync="body:replace"]'))
                return;
            // Page assets may finish loading after another navigation has started.
            if(oContext !== oNavigation || oContext.request.signal.aborted) {
                evt.preventDefault();
                return;
            }
            oContext.target = document.querySelector(oContext.sourceElement.getAttribute('hx-target'));
        });

        // 4xx and 5xx responses stay out of the page, same as htmx 2.
        htmx.config.noSwap = [204, 304, '4xx', '5xx'];
        htmx.on('htmx:before:settle', function(evt) {
            // outerHTML settle fires on the first inserted node. A leading
            // newline makes that a text node, which has no querySelectorAll.
            var aNodes = evt.target && evt.target.nodeType === 1 ? [evt.target] : ((evt.detail && evt.detail.newContent) || []);

            for(var i = 0; i < aNodes.length; i++) {
                var oNode = aNodes[i];
                if(!oNode || oNode.nodeType !== 1 || oNode.id == 'bx-content-preload')
                    continue;

                var oMeta = oNode.querySelector('template[data-bx-navigation-meta]');
                if(oMeta) {
                    document.title = oMeta.content.querySelector('title').textContent;
                    oNode.classList.add('bx-navigation-enter');
                    var sPageTags = 'link[rel="canonical"], link[type="application/json+oembed"], link[type="application/rss+xml"], meta[property^="og:"], meta[name^="twitter:"], meta[name="robots"], meta[name="keywords"], meta[name="description"], meta[name^="geo."], meta[name="ICBM"]';
                    document.head.querySelectorAll(sPageTags).forEach(oTag => oTag.remove());
                    document.head.append(...oMeta.content.querySelectorAll(sPageTags));
                    oMeta.remove();
                }

                $(oNode).bxProcessHtml();
            }
        });
    }

    this.init();
}

BxArtificerUtils.prototype.init = function()
{
    var $this = this;

    switch(this._sColorScheme) {
        case 'auto':
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', event => {
                $this.setColorSchemeIcon();
                $this.setColorSchemeHtml();
                $this.onColorSchemeChange();
            });
            break;

        case 'light_only':
            this.setColorScheme(1);
            break;

        case 'dark_only':
            this.setColorScheme(2);
            break;
    }    

    this.setColorSchemeHtml();

    $(document).ready(function() {
        $this.setColorSchemeIcon();
        $this.onColorSchemeChange();
    });
};

BxArtificerUtils.prototype.setColorScheme = function(iCode)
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

    this.setColorSchemeIcon();
    this.setColorSchemeHtml();
    this.onColorSchemeChange(iCode);
};

BxArtificerUtils.prototype.isColorSchemeDark = function()
{
    return localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches);
};

BxArtificerUtils.prototype.setColorSchemeHtml = function()
{
    if(this.isColorSchemeDark())
        $('html').addClass('dark')
    else
        $('html').removeClass('dark')
};

BxArtificerUtils.prototype.setColorSchemeIcon = function() 
{
    // Pages without the switch (the "Please wait" page after signing in) have none of the page scripts bxProcessHtml needs.
    var oCurrent = $('.bx-sb-theme-current');
    if(oCurrent.length)
        oCurrent.html('<i class="sys-icon ' + (this.isColorSchemeDark() ? 'moon' : 'sun') + '"></i>').bxProcessHtml();

    this.markColorSchemeSwitches();
};

/**
 * The visitor's choice: 0 follows the system, 1 is light, 2 is dark (the codes of setColorScheme).
 */
BxArtificerUtils.prototype.getColorSchemeCode = function()
{
    if(!('theme' in localStorage))
        return 0;

    return localStorage.theme === 'dark' ? 2 : 1;
};

/**
 * The footer's Theme item shows the visitor's choice (System, Light or Dark) and every colour scheme menu marks it.
 * The Lucide iconset draws icons as <svg> with the same classes, so a drawn icon is replaced and redrawn.
 */
BxArtificerUtils.prototype.markColorSchemeSwitches = function()
{
    var iCode = this.getColorSchemeCode();
    var sIcon = ['eclipse', 'sun', 'moon'][iCode];
    var bRedraw = false;

    $('[data-bx-color-scheme-switch]').find('.sys-icon.eclipse, .sys-icon.sun, .sys-icon.moon').each(function() {
        if($(this).hasClass(sIcon))
            return;

        if(this.tagName.toLowerCase() == 'i')
            $(this).removeClass('eclipse sun moon').addClass(sIcon);
        else {
            $(this).replaceWith($('<i>').addClass('sys-icon ' + sIcon));
            bRedraw = true;
        }
    });

    $('[data-bx-color-scheme]').each(function() {
        var bCurrent = Number.parseInt($(this).attr('data-bx-color-scheme'), 10) === iCode;
        $(this).attr('aria-current', bCurrent ? 'true' : null).closest('li').toggleClass('bx-menu-tab-active', bCurrent);
    });

    if(bRedraw && typeof(bx_iconset_init_lucide) == 'function')
        bx_iconset_init_lucide();
};

BxArtificerUtils.prototype.onColorSchemeChange = function(iCode) 
{
    if(typeof glOnColorSchemeChange === 'undefined' || !(glOnColorSchemeChange instanceof Array)) 
        return;

    if(typeof iCode === 'undefined' || !iCode)
        iCode = this.isColorSchemeDark() ? 2 : 1;

    for(var i = 0; i < glOnColorSchemeChange.length; i++)
        if(typeof glOnColorSchemeChange[i] === "function")
            glOnColorSchemeChange[i](iCode);
};

BxArtificerUtils.prototype.getColorSchemeMenu = function(oTrigger) {
    bx_menu_popup_inline('#bx-sb-theme-switcher-menu', oTrigger || $('.bx-sb-theme-current').get(0), {
        moveToDocRoot: true
    });
};

BxArtificerUtils.prototype.getAddContentMenu = function(sMenu, e, sPosition) {
    $('.bx-popup-applied:visible').dolPopupHide();

    bx_menu_popup_inline(sMenu, e, {});
};

/**
 * The account menu: a popup under the member's avatar, at the header's end (sys_account_popup, menu_account_popup.html),
 * as the apps have it. Opening it closes the other header popups, and its button closes it again.
 */
BxArtificerUtils.prototype.getAccountMenu = function(sMenu, e, oPointer) {
    $('.bx-popup-applied:visible').not(sMenu).dolPopupHide();

    // the header's avatar opens it under itself, at its end; the Application sidebar's account, at the sidebar's foot, above itself
    bx_menu_popup_inline(sMenu, e, {pointer: $.extend({align: 'right'}, oPointer || {})});
};

BxArtificerUtils.prototype.getNotificationsMenu = function(sMenu, e, sPosition, oOptions) {
    $('.bx-popup-applied:visible').dolPopupHide();

    oOptions = $.extend({}, {pointer: {align:'right'}, cssClass: ''}, oOptions);

    bx_menu_popup(sMenu, e, oOptions);
};

BxArtificerUtils.prototype.mmenuClickAl = function(oElement) {
    var sClass = 'bx-menu-tab-active';
    var oItem = $(oElement).parent().addClass(sClass);

    oItem.siblings().removeClass(sClass);
    oItem.siblings('.bx-menu-item-more-auto').find('li').removeClass(sClass);

    oItem.parents('li:first').siblings().removeClass(sClass);
    if(oItem.closest('.bx-popup-applied.bx-popup-menu').length)
        $('.bx-popup-applied:visible').dolPopupHide();
};

BxArtificerUtils.prototype.submenuClickAl = function(oElement) {
    var sClass = 'bx-menu-tab-active';
    var oItem = $(oElement).parent().addClass(sClass);

    // Keep the current page in sync after an in-place section change, including items moved under More.
    var oSection = oItem.closest('.bx-menu-main-submenu');
    if(oSection.length) {
        oSection.find('a[aria-current="page"]').removeAttr('aria-current');
        $(oElement).attr('aria-current', 'page');
        oSection.children('.bx-menu-item-more-auto').toggleClass('bx-mma-has-active', oItem.parents('.bx-menu-item-more-auto').length > 0);
    }

    oItem.siblings().removeClass(sClass);
    oItem.siblings('.bx-menu-item-more-auto').find('li').removeClass(sClass);

    oItem.parents('li:first').siblings().removeClass(sClass);
    if(oItem.closest('.bx-popup-applied.bx-popup-menu').length)
        $('.bx-popup-applied:visible').dolPopupHide();

    var sSidebar = 'site';
    if(bx_sidebar_active(sSidebar))
        bx_sidebar_toggle(sSidebar);
};