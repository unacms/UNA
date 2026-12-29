/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * Edit mode of a page, for the operator. The page works as it does (links and menus lead where they lead); pointing at
 * something that can be edited shows a pencil at its corner, and the pencil edits it:
 * - a text, HTML or raw block turns into its edit form, right where it is. Saving draws the block again; Cancel or
 *   Escape puts it back as it was;
 * - the page's heading, a block's title, a menu item's title or description and a form field's caption are edited in
 *   a popup.
 * A click outside a form that nothing was changed in closes it.
 * Blocks, menu items and form fields have their own bar at their start side, apart from the pencil of a text. Its
 * grip: dragged by it, they go to another place among the others (a block to another cell of the page too), and the
 * arrow keys move them one place on. For the operator with Studio it also has a settings button, which opens Studio's
 * own Edit window of the menu item, the field or the block, with all its settings; and, after a line, a button of
 * the whole menu or form it is in.
 */
function BxDolPageInplaceEdit(oOptions) {
    this._sObjName = oOptions.sObjName == undefined ? 'oBxDolPageInplaceEdit' : oOptions.sObjName;
    this._sObject = oOptions.sObject;
    this._sActionUrl = oOptions.sActionUrl;
    this._aBlocks = oOptions.aBlocks || {};
    this._sTxtEdit = oOptions.sTxtEdit || '';
    this._sTxtEditText = oOptions.sTxtEditText || '';
    this._sTxtError = oOptions.sTxtError || '';
    this._sTxtLanguageUnsaved = oOptions.sTxtLanguageUnsaved || '';
    this._sTxtMove = oOptions.sTxtMove || '';
    this._sPageId = oOptions.sPageId || '';
    this._oCells = oOptions.oCells || {}; // the id of the element holding a cell of the page => the cell's number
    this._sCsrfToken = oOptions.sCsrfToken || '';
    this._oStudio = oOptions.oStudio || null; // Studio's Edit windows: what they are for, their buttons' texts, what they load; null without Studio
    this._oStudioLoaded = {}; // Studio's scripts loaded or being loaded: url => the loading

    this._sStorageKey = 'bx-page-inplace-edit';
    this._sClassOn = 'bx-page-inplace-edit-on';
    this._sClassBlock = 'bx-page-inplace-edit-block';
    this._sClassEditing = 'bx-page-inplace-edit-editing';

    this._sIdTextPopup = 'bx-page-inplace-text-popup';
    this._sIdBar = 'bx-page-inplace-edit-bar'; // the pencil's bar, at a text
    this._sIdObject = 'bx-page-inplace-edit-object'; // the object's bar: the grip and the settings buttons
    this._sIdPencil = 'bx-page-inplace-edit-pencil';
    this._sIdSettings = 'bx-page-inplace-edit-settings';
    this._sIdWhole = 'bx-page-inplace-edit-settings-whole';
    this._sIdOutline = 'bx-page-inplace-edit-outline';
    this._sIdGrip = 'bx-page-inplace-edit-grip';
    this._sIdDrop = 'bx-page-inplace-edit-drop';
    // classes of a menu item that are not its name
    this._aClassesNotName = ['bx-menu-item-inplace', 'bx-menu-item-inplace-info', 'bx-menu-item-icon-only', 'bx-menu-item-info', 'bx-menu-item-title'];

    this._oEditing = {}; // block id => the block's content before editing
    this._oText = null; // the text edited in the popup: {t, i, n, f, el}
    this._oHover = null; // what the pencil edits: a text, or a block's content {t: 'content', i: block id, el}
    this._iHideTimer = 0;
    this._oMove = null; // what the object's bar is at: {t: 'block', 'menu' or 'form', el, movable: the grip moves it, settings and whole: what its settings buttons open in Studio ({t, i, n, d}, the whole menu's or form's with el)}
    this._oDrag = null; // what is being dragged by the grip, and from where
    this._iGripTimer = 0;

    var $this = this;
    $(document).ready(function() {
        $this.init();
    });
}

/**
 * One edit mode for the window. The site moves to another page by changing the page's content only (htmx), and the
 * new page's code asks for the edit mode again: the one there is takes the new page (setPage) instead.
 */
BxDolPageInplaceEdit.getInstance = function(oOptions)
{
    var sName = oOptions.sObjName == undefined ? 'oBxDolPageInplaceEdit' : oOptions.sObjName;
    // Not instanceof: the new page may bring this file again, and with it another BxDolPageInplaceEdit.
    if(window[sName] && typeof window[sName].setPage == 'function')
        window[sName].setPage(oOptions);
    else
        window[sName] = new BxDolPageInplaceEdit(oOptions);

    return window[sName];
};

BxDolPageInplaceEdit.prototype.init = function()
{
    var $this = this;

    this._markPage();

    // The pencil and the outline are what the pointer is at; neither ever takes a click meant for the page.
    $(document).on('click', '#' + this._sIdPencil, function(oEvent) {
        oEvent.preventDefault();
        oEvent.stopPropagation();
        $this._editHovered();
    });

    $(document).on('click', '#' + this._sIdSettings, function(oEvent) {
        oEvent.preventDefault();
        oEvent.stopPropagation();
        $this.openStudio($this._oMove && $this._oMove.settings);
    });

    $(document).on('click', '#' + this._sIdWhole, function(oEvent) {
        oEvent.preventDefault();
        oEvent.stopPropagation();
        $this.openStudio($this._oMove && $this._oMove.whole);
    });

    // The outline shows what the button under the pointer is for: the item, the field or the block; the whole menu
    // or form for the last one. Off the bar it is the pencil's again.
    $(document).on('mouseenter focusin', '#' + this._sIdObject + ' button', function() {
        var oMove = $this._oMove;
        if(!oMove || $this._oDrag)
            return;

        var oWhat = this.id == $this._sIdWhole && oMove.whole ? oMove.whole.el : oMove.el;
        $this._showOutline(oWhat[0].getBoundingClientRect(), true);
    });
    $(document).on('mouseleave focusout', '#' + this._sIdObject, function() {
        $this._showOutline();
    });

    // The grip is held, not clicked: dragged, or moved with the arrow keys.
    $(document).on('pointerdown', '#' + this._sIdGrip, function(oEvent) {
        $this._startDrag(oEvent.originalEvent);
    });
    $(document).on('click', '#' + this._sIdGrip, function(oEvent) {
        oEvent.preventDefault();
        oEvent.stopPropagation();
    });
    $(document).on('keydown', '#' + this._sIdGrip, function(oEvent) {
        $this._onGripKey(oEvent);
    });
    document.addEventListener('pointermove', function(oEvent) {
        if($this._oDrag)
            $this._onDrag(oEvent.clientX, oEvent.clientY);
    });
    document.addEventListener('pointerup', function() {
        if($this._oDrag)
            $this._endDrag(true);
    });
    document.addEventListener('pointercancel', function() {
        if($this._oDrag)
            $this._endDrag(false);
    });

    // Where the pointer is, once a frame at most.
    var iFrame = 0, oLast = null;
    $(document).on('mousemove', function(oEvent) {
        oLast = oEvent;
        if(iFrame || $this._oDrag)
            return;

        iFrame = window.requestAnimationFrame(function() {
            iFrame = 0;
            $this._onPoint($(oLast.target), oLast.clientX, oLast.clientY);
            $this._onPointMove($(oLast.target));
        });
    });

    $(document).on('focusin', function(oEvent) {
        $this._onPoint($(oEvent.target));
        $this._onPointMove($(oEvent.target));
    });

    $(document).on('mouseleave', function() {
        $this._hidePencilSoon();
        $this._hideGripSoon();
    });

    $(window).on('resize scroll', function() {
        $this._hidePencil();
        if(!$this._oDrag)
            $this._hideGrip();
    });

    // Another page in place of this one (htmx).
    document.addEventListener('htmx:afterSettle', function() {
        $this._hidePencil();
        $this._markPage();
    });

    // A click outside an edit form that nothing was changed in closes it; caught before the page's own handlers.
    document.addEventListener('click', function(oEvent) {
        if($this._closeUnchanged($(oEvent.target))) {
            oEvent.preventDefault();
            oEvent.stopPropagation();
        }
    }, true);

    $(document).on('keydown', function(oEvent) {
        if(oEvent.key != 'Escape')
            return;

        if($this._oDrag) {
            $this._endDrag(false);
            return;
        }

        var oBlock = $(oEvent.target).closest('.' + $this._sClassEditing);
        if(oBlock.length)
            $this.cancel(Number.parseInt(oBlock.attr('id').replace('bx-page-block-', ''), 10));
        else
            $this._hidePencil();
    });

    this._setMode(this._getStoredMode());

    // The footer's Edit mode menu comes after this code in the page.
    $(function() {
        $this._markSwitch();
    });
};

/**
 * The site came to another page without loading the window again: what was being edited is gone with the old
 * page, and the new page's blocks are the ones to edit.
 */
BxDolPageInplaceEdit.prototype.setPage = function(oOptions)
{
    if(this._oDrag)
        this._endDrag(false);

    this._hidePencil();
    this._hideGrip();
    this._oEditing = {};
    this._oText = null;

    this._sObject = oOptions.sObject;
    this._aBlocks = oOptions.aBlocks || {};
    this._sPageId = oOptions.sPageId || '';
    this._oCells = oOptions.oCells || {};
    if(oOptions.sCsrfToken)
        this._sCsrfToken = oOptions.sCsrfToken;
    this._oStudio = oOptions.oStudio || null;

    // The new page's code runs before the page is in its place: its blocks and its pencil are marked once it is.
    var $this = this;
    this._markPage();
    setTimeout(function() {
        $this._markPage();
    }, 0);

    this._setMode($('html').hasClass(this._sClassOn));
};

/**
 * The blocks of the page that can be edited, and one pencil and one outline in the page's body, outside what they
 * are at, so they never take part in its layout. The new page brings its own pencil: the first one stays.
 */
BxDolPageInplaceEdit.prototype._markPage = function()
{
    var $this = this;

    $.each(this._aBlocks, function(sId, sType) {
        $('#bx-page-block-' + sId).addClass($this._sClassBlock).attr('data-bx-inplace-edit', sType);
    });

    $.each([this._sIdBar, this._sIdObject], function(i, sId) {
        var oButtons = $('[id="' + sId + '"]');
        oButtons.slice(1).remove();
        oButtons.first().appendTo('body');
    });

    $.each([this._sIdOutline, this._sIdDrop], function(i, sId) {
        if(!$('#' + sId).length)
            $('<div id="' + sId + '" class="' + sId + '" aria-hidden="true"></div>').hide().appendTo('body');
    });
    $('#' + this._sIdOutline).show();
};

BxDolPageInplaceEdit.prototype.toggle = function()
{
    this.setMode(!$('html').hasClass(this._sClassOn));
};

/**
 * Turn the edit mode on or off, as the footer's Edit mode menu does (BxBaseMenuFooter::getInplaceEditMenu), and keep
 * it for the next pages.
 */
BxDolPageInplaceEdit.prototype.setMode = function(bOn)
{
    this._setMode(bOn);

    try {
        window.localStorage.setItem(this._sStorageKey, bOn ? '1' : '0');
    } catch(e) {}
};

BxDolPageInplaceEdit.prototype.edit = function(iBlockId)
{
    if(this._oEditing[iBlockId] !== undefined)
        return;

    var $this = this;
    var oBlock = $('#bx-page-block-' + iBlockId);
    var oContent = this._getContent(oBlock);
    if(!oContent.length)
        return;

    this._hidePencil();
    this._oEditing[iBlockId] = oContent.html();
    oBlock.addClass(this._sClassEditing);

    bx_loading(oBlock, true);
    $.get(this._sActionUrl, this._getParams(iBlockId), function(sData) {
        bx_loading(oBlock, false);

        var oData = $this._parseJson(sData);
        if(oData) {
            $this._restore(iBlockId);
            bx_alert(oData.msg ? oData.msg : $this._sTxtError);
            return;
        }

        oContent.html(sData).bxProcessHtml();
    }, 'html').fail(function() {
        bx_loading(oBlock, false);
        $this._restore(iBlockId);
        bx_alert($this._sTxtError);
    });
};

/**
 * Called by the edit form when it is shown: it is sent in the background, and a saved block is drawn again.
 */
BxDolPageInplaceEdit.prototype.bindForm = function(iBlockId)
{
    var $this = this;
    var oWrapper = $('#bx-page-inplace-edit-' + iBlockId);
    var oForm = oWrapper.find('form:first');

    oForm.ajaxForm({
        dataType: 'html',
        beforeSubmit: function() {
            bx_loading(oWrapper, true);
        },
        success: function(sData) {
            bx_loading(oWrapper, false);

            var oData = $this._parseJson(sData);
            if(oData && oData.code == 0) {
                delete $this._oEditing[iBlockId];
                $('#bx-page-block-' + iBlockId).removeClass($this._sClassEditing);
                loadDynamicBlock(iBlockId, location.href);
                return;
            }

            if(oData) {
                bx_alert(oData.msg ? oData.msg : $this._sTxtError);
                return;
            }

            // The form again, with what was wrong in it (an expired session, for one).
            oWrapper.parent().html(sData).bxProcessHtml();
        },
        error: function() {
            bx_loading(oWrapper, false);
            bx_alert($this._sTxtError);
        }
    });

    oWrapper.find('textarea:first').focus();

    // What the form holds once its editor is on, to tell later whether anything was changed.
    setTimeout(function() {
        oWrapper.data('bx-inplace-state', $this._getFormState(oForm));
    }, 1000);
};

/**
 * A text block's form, for another language: the form is asked for again with the text in that language. What was
 * changed and not saved is lost, so the operator is asked first.
 */
BxDolPageInplaceEdit.prototype.setLanguage = function(iBlockId, iLangId)
{
    var $this = this;
    var oWrapper = $('#bx-page-inplace-edit-' + iBlockId);
    var oForm = oWrapper.find('form:first');
    var oSelect = oForm.find('[name="language"]');

    var fLoad = function() {
        var oParams = $this._getParams(iBlockId);
        oParams.l = iLangId;

        bx_loading(oWrapper, true);
        $.get($this._sActionUrl, oParams, function(sData) {
            bx_loading(oWrapper, false);

            var oData = $this._parseJson(sData);
            if(oData) {
                bx_alert(oData.msg ? oData.msg : $this._sTxtError);
                return;
            }

            oWrapper.parent().html(sData).bxProcessHtml();
        }, 'html').fail(function() {
            bx_loading(oWrapper, false);
            bx_alert($this._sTxtError);
        });
    };

    if(!this._isChanged(oWrapper)) {
        fLoad();
        return;
    }

    bx_confirm(this._sTxtLanguageUnsaved, fLoad, function() {
        // the language the form is in
        oSelect.val(oSelect.find('option[selected]').val());
    });
};

/**
 * Edit the page's heading, a block's title, a menu item's title or description or a form field's caption in a popup.
 * @param oText {t: page, block, menu or form; i: the block's id, the menu item's name or the field's id; n: the menu;
 *      f: the menu item's field, title or info; el: what shows the text}
 */
BxDolPageInplaceEdit.prototype.editText = function(oText)
{
    var $this = this;

    var oParams = {o: this._sObject, a: 'inplace_text', t: oText.t, i: oText.i, _t: (new Date()).getTime()};
    if(oText.n)
        oParams.n = oText.n;
    if(oText.f)
        oParams.f = oText.f;

    this._hidePencil();
    this._oText = oText;

    $.get(this._sActionUrl, oParams, function(sData) {
        var oData = $this._parseJson(sData);
        if(oData) {
            bx_alert(oData.msg ? oData.msg : $this._sTxtError);
            return;
        }

        $('#' + $this._sIdTextPopup).remove();
        $(sData).hide().appendTo('body').bxProcessHtml().dolPopup({
            closeOnOuterClick: false,
            removeOnClose: true,
            onShow: function(oPopup) {
                $(oPopup).find('input[type=text]:first').focus().select();
            }
        });
    }, 'html').fail(function() {
        bx_alert($this._sTxtError);
    });
};

/**
 * Called by the popup's form when it is shown: it is sent in the background, and the saved text is shown in place.
 */
BxDolPageInplaceEdit.prototype.bindTextForm = function()
{
    var $this = this;
    var oPopup = $('#' + this._sIdTextPopup);
    var oWrapper = oPopup.find('#bx-page-inplace-text');

    oWrapper.find('form:first').ajaxForm({
        dataType: 'html',
        beforeSubmit: function() {
            bx_loading(oWrapper, true);
        },
        success: function(sData) {
            bx_loading(oWrapper, false);

            var oData = $this._parseJson(sData);
            if(oData && oData.code == 0) {
                oPopup.dolPopupHide();
                $this._showText(oData);
                return;
            }

            if(oData) {
                bx_alert(oData.msg ? oData.msg : $this._sTxtError);
                return;
            }

            // The form again, with what was wrong in it.
            var oForm = $(sData).find('#bx-page-inplace-text');
            if(oForm.length)
                oWrapper.replaceWith(oForm);
        },
        error: function() {
            bx_loading(oWrapper, false);
            bx_alert($this._sTxtError);
        }
    });

    oWrapper.find('input[type=text]:first').focus();
    oWrapper.data('bx-inplace-state', this._getFormState(oWrapper.find('form:first')));
};

/**
 * Studio's Edit window for what a settings button is at, with all its settings: the page asks what Studio edits there
 * (performActionInplaceStudio), loads what the window needs, and Studio gives its window, as in Studio: a grid's
 * (grid.php), or the page builder's for a block. A save shows the page again with the change.
 * @param oTarget {t: menu_item, menu, field, form or block, i, n, d} (_getStudioTarget, _getStudioWhole)
 */
BxDolPageInplaceEdit.prototype.openStudio = function(oTarget)
{
    var $this = this;
    if(!oTarget || !this._isStudioKind(oTarget.t))
        return;

    this._hidePencil();

    var fError = function(oData) {
        bx_alert(oData && oData.msg ? oData.msg : $this._sTxtError);
    };

    var oParams = {o: this._sObject, a: 'inplace_studio', t: oTarget.t, i: oTarget.i || '', n: oTarget.n || '', d: oTarget.d || '', _t: (new Date()).getTime()};
    $.get(this._sActionUrl, oParams, function(oData) {
        if(!oData || oData.code != 0) {
            fError(oData);
            return;
        }

        var aCss = ($this._oStudio.aCss || []).concat(oData.css || []);
        var aJs = ($this._oStudio.aJs || []).concat(oData.js || []);
        $this._loadStudio(aCss, aJs).done(function() {
            if(oData.builder)
                $this._getStudioBuilder(oData.builder).performAction('block_edit', {id: oData.id});
            else
                $this._getStudioGrid(oData).actionWithId(oData.id, 'edit', {});
        }).fail(function() {
            fError();
        });
    }, 'json').fail(function() {
        fError();
    });
};

/**
 * Studio's styles and scripts a window needs, each once for the window: the scripts in order, as they need the ones
 * before them. A script whose global the page has already ({u: url, g: global}) is not loaded again.
 */
BxDolPageInplaceEdit.prototype._loadStudio = function(aCss, aJs)
{
    var $this = this;

    $.each(aCss, function(i, sUrl) {
        if(!$('link[href="' + sUrl + '"]').length)
            $('<link rel="stylesheet" type="text/css" />').attr('href', sUrl).appendTo('head');
    });

    var oLoad = $.Deferred().resolve();
    $.each(aJs, function(i, oJs) {
        oLoad = oLoad.then(function() {
            if(oJs.g && window[oJs.g] !== undefined)
                return true;

            if(!$this._oStudioLoaded[oJs.u])
                $this._oStudioLoaded[oJs.u] = $.ajax({url: oJs.u, dataType: 'script', cache: true}).fail(function() {
                    delete $this._oStudioLoaded[oJs.u]; // asked again the next time
                });

            return $this._oStudioLoaded[oJs.u];
        });
    });

    return oLoad;
};

/**
 * Studio's grid for its Edit window, without its table on the page: the window's form gives the grid what it saved
 * (glGrids, as in Studio), and the page comes again with the change. The other answers (an icon deleted in the
 * window, a field's type changed) change the window only. With Studio's script objects the window's fields call,
 * made as Studio's page makes them.
 */
BxDolPageInplaceEdit.prototype._getStudioGrid = function(oData)
{
    var oGrid = new BxDolGrid(oData.o, {
        csrf_token: this._sCsrfToken,
        query_append: oData.query_append || {},
        popup_options: {}
    });
    oGrid.setOnReload(function() {});

    var fProcess = oGrid.processJson;
    oGrid.processJson = function(oResult, sAction, isDisableLoading) {
        fProcess.call(this, oResult, sAction, isDisableLoading);
        if(sAction == 'edit' && oResult && oResult.grid !== undefined)
            location.reload();
    };

    window.glGrids = window.glGrids || {};
    window.glGrids[oData.o] = oGrid;

    $.each(oData.objects || [], function(i, oObject) {
        if(typeof window[oObject.class] == 'function')
            window[oObject.name] = new window[oObject.class](oObject.options);
    });

    return oGrid;
};

/**
 * Studio's page builder for a block's Edit window, without the builder on the page: its script's actions, not what
 * its constructor does to the builder's page. A save or a delete shows the page again with the change.
 */
BxDolPageInplaceEdit.prototype._getStudioBuilder = function(oBuilder)
{
    var oResult = Object.create(BxDolStudioBuilderPage.prototype);
    $.extend(oResult, {
        sActionUrl: oBuilder.url,
        sPageUrl: '',
        sObjName: oBuilder.object,
        sType: oBuilder.type,
        sPage: oBuilder.page,
        sAnimationEffect: 'fade',
        iAnimationSpeed: 'slow',
        oHtmlIds: oBuilder.html_ids || {},
        oLanguages: {},
        aSortingConf: {}
    });
    oResult.updateLayout = oResult.onDeleteBlock = function() {
        location.reload();
    };
    window[oBuilder.object] = oResult;

    // What Studio's page has for the builder's script: its page's object, its CSRF token, its texts.
    if(!window.oBxDolStudioPage)
        window.oBxDolStudioPage = {
            processJson: function(oData) {
                processJsonData(oData);
            }
        };
    if(typeof window.sStudioCsrfToken == 'undefined')
        window.sStudioCsrfToken = this._sCsrfToken;
    window.aDolLang = $.extend(window.aDolLang || {}, oBuilder.lang || {});

    return oResult;
};

BxDolPageInplaceEdit.prototype.cancel = function(iBlockId)
{
    this._restore(iBlockId);
};

BxDolPageInplaceEdit.prototype._restore = function(iBlockId)
{
    if(this._oEditing[iBlockId] === undefined)
        return;

    var oBlock = $('#bx-page-block-' + iBlockId);
    this._getContent(oBlock).html(this._oEditing[iBlockId]);
    delete this._oEditing[iBlockId];

    oBlock.removeClass(this._sClassEditing);
};

/**
 * The pointer (or the keyboard's focus) came to an element: the pencil goes to what can be edited there, if anything.
 * Near what the pencil is at already (the way from a text to its pencil, the pencil itself) it stays, so the pointer
 * gets to it; unless the pointer is right on another text.
 */
BxDolPageInplaceEdit.prototype._onPoint = function(oElement, iX, iY)
{
    if(!$('html').hasClass(this._sClassOn))
        return;

    if(oElement.closest('#' + this._sIdBar).length) {
        this._keepPencil();
        return;
    }

    // At the object's bar: its buttons are for the object, not for the text, and its outline is theirs.
    if(oElement.closest('#' + this._sIdObject).length) {
        if(this._oHover) {
            this._keepPencil();
            this._oHover = null;
            $('#' + this._sIdBar).removeClass('bx-page-inplace-edit-bar-on');
        }
        return;
    }

    var oTarget = this._getTarget(oElement);
    var bText = !!oTarget && oTarget.t != 'content';
    if(bText && iX !== undefined && !this._isIn(oTarget.rect, iX, iY, 2)) {
        // In an item, but not at its text (at its icon, say): the content of the block around it, if anything.
        oTarget = this._getTarget(oElement, true);
        bText = false;
    }

    var oHover = this._oHover;
    var bHoverText = !!oHover && oHover.t != 'content';

    // Off a text, but still in its menu item, its field or its title: the bar stays, it does not come and go on the
    // way along a menu.
    if(bHoverText && !bText && this._isAtHome(oHover, oElement)) {
        this._keepPencil();
        return;
    }

    // On the way from what the bar is at to the bar, only another text right under the pointer takes it.
    if(oHover && iX !== undefined && this._isIn(this._getZone(oHover), iX, iY, 0) && (!bText || this._isSame(oTarget, oHover))) {
        this._keepPencil();
        return;
    }

    if(!oTarget) {
        this._hidePencilSoon();
        return;
    }

    // From a text to the block around it: in a while, as when the bar hides, not at once.
    if(!bText && bHoverText) {
        this._hidePencilSoon(oTarget);
        return;
    }

    this._keepPencil();
    if(!oHover || !this._isSame(oTarget, oHover))
        this._showPencil(oTarget);
};

/**
 * Whether the element is in what the bar's text belongs to: its menu item, its field's row, the text itself.
 */
BxDolPageInplaceEdit.prototype._isAtHome = function(oHover, oElement)
{
    var oHome = oHover.el;
    if(oHover.t == 'menu')
        oHome = oHover.el.closest('li');
    else if(oHover.t == 'form')
        oHome = oHover.el.closest('[data-bx-inplace-input]');

    return oHome.length > 0 && oElement.length > 0 && (oHome[0] === oElement[0] || $.contains(oHome[0], oElement[0]));
};

/**
 * What can be edited where the element is: a text (the innermost one), else the content of a block that can be
 * edited, else null. With where it is on the screen (rect): the text itself, not the box it is in.
 * @param bNoText the block's content only, not a text
 */
BxDolPageInplaceEdit.prototype._getTarget = function(oElement, bNoText)
{
    if(oElement.closest('#' + this._sIdTextPopup + ', .bx-popup-applied, .' + this._sClassEditing).length)
        return null;

    var oTarget = bNoText ? null : this._getText(oElement);
    if(oTarget) {
        oTarget.rect = this._getTextRect(oTarget.el);
        return oTarget.rect ? oTarget : null;
    }

    var oBlock = oElement.closest('.' + this._sClassBlock);
    if(oBlock.length) {
        var oContent = this._getContent(oBlock);
        if(oContent.length && oContent.is(':visible'))
            return {t: 'content', i: Number.parseInt(oBlock.attr('id').replace('bx-page-block-', ''), 10), el: oContent, rect: oContent[0].getBoundingClientRect()};
    }

    return null;
};

BxDolPageInplaceEdit.prototype._isSame = function(oA, oB)
{
    return oA.el[0] === oB.el[0] && oA.f === oB.f;
};

/**
 * Where the text is on the screen: around its words, not the whole width of the box they are in; null when it
 * shows none (an icon only, a label for screen readers only).
 */
BxDolPageInplaceEdit.prototype._getTextRect = function(oElement)
{
    var oRect = null;
    var oWalker = document.createTreeWalker(oElement[0], NodeFilter.SHOW_TEXT);
    var oRange = document.createRange();
    for(var oNode = oWalker.nextNode(); oNode; oNode = oWalker.nextNode()) {
        if(!oNode.nodeValue.trim())
            continue;

        oRange.selectNodeContents(oNode);
        var r = oRange.getBoundingClientRect();
        if(r.width < 3 || r.height < 3)
            continue;

        // A label clipped away to be read by screen readers only. Not '.hidden': with 'lg:block' it shows on
        // wide screens, and text that does not show has no size anyway.
        var oParent = $(oNode.parentNode);
        if(oParent.css('clip') == 'rect(0px, 0px, 0px, 0px)' || oParent.closest('.sr-only').length)
            continue;

        oRect = oRect ? {
            left: Math.min(oRect.left, r.left),
            top: Math.min(oRect.top, r.top),
            right: Math.max(oRect.right, r.right),
            bottom: Math.max(oRect.bottom, r.bottom)
        } : {left: r.left, top: r.top, right: r.right, bottom: r.bottom};
    }

    return oRect;
};

/**
 * Where the pointer keeps the pencil where it is: what it is at, the pencil, and the way between them.
 */
BxDolPageInplaceEdit.prototype._getZone = function(oHover)
{
    var r = oHover.rect;
    var p = $('#' + this._sIdBar)[0].getBoundingClientRect();

    return {
        left: Math.min(r.left, p.left) - 4,
        top: Math.min(r.top, p.top) - 4,
        right: Math.max(r.right, p.right) + 4,
        bottom: Math.max(r.bottom, p.bottom) + 4
    };
};

BxDolPageInplaceEdit.prototype._isIn = function(oRect, iX, iY, iPad)
{
    return iX >= oRect.left - iPad && iX <= oRect.right + iPad && iY >= oRect.top - iPad && iY <= oRect.bottom + iPad;
};

/**
 * The pencil at what the pointer is at, and the outline around it: next to a text, where it covers no other link; on
 * the top end corner of a block's content. Neither covers the text, so a link is still clicked where it was.
 */
BxDolPageInplaceEdit.prototype._showPencil = function(oTarget)
{
    this._oHover = oTarget;

    var r = oTarget.rect;
    var bRtl = this._isRtl($(oTarget.el));
    var iWidth = document.documentElement.clientWidth;
    var bContent = oTarget.t == 'content';

    var sTxtEdit = bContent ? this._sTxtEdit : this._sTxtEditText;
    $('#' + this._sIdPencil).attr({'aria-label': sTxtEdit, 'title': sTxtEdit});

    this._showOutline();

    var oBar = $('#' + this._sIdBar);
    var iW = oBar.outerWidth() || 28, iH = oBar.outerHeight() || 28;

    var iLeft, iTop;
    if(bContent) {
        // On the top end corner of the block's content, in the room around it rather than over its text.
        iLeft = bRtl ? r.left - iW / 2 : r.right - iW / 2;
        iTop = r.top - iH / 2;
    }
    else {
        // Next to the text where nothing else that is clicked is: after it, above or below its end, before it.
        var iMiddle = r.top + Math.min(r.bottom - r.top, 40) / 2 - iH / 2;
        var iEnd = bRtl ? r.left : r.right - iW;
        var aPlaces = [
            [bRtl ? r.left - 6 - iW : r.right + 6, iMiddle],
            [iEnd, r.top - iH - 4],
            [iEnd, r.bottom + 4],
            [bRtl ? r.right + 6 : r.left - 6 - iW, iMiddle]
        ];

        iLeft = aPlaces[0][0];
        iTop = aPlaces[0][1];
        for(var i = 0; i < aPlaces.length; i++)
            if(this._isFree(aPlaces[i][0], aPlaces[i][1], iW, iH, oTarget)) {
                iLeft = aPlaces[i][0];
                iTop = aPlaces[i][1];
                break;
            }
    }

    iLeft = Math.max(4, Math.min(iLeft, iWidth - iW - 4));
    iTop = Math.max(4, iTop);

    oBar.css({
        left: iLeft + window.scrollX,
        top: iTop + window.scrollY
    }).addClass('bx-page-inplace-edit-bar-on');
};

/**
 * The outline: around what the pencil is at (its text, or its block's content), or around what a button of the
 * object's bar is for while the pointer is on it (a menu item, a field, a block; the whole menu or form).
 * @param oRect where the object is on the screen; nothing for what the pencil is at, or no outline without it
 * @param bBlock a box (an object, a block's content), not a text
 */
BxDolPageInplaceEdit.prototype._showOutline = function(oRect, bBlock)
{
    var oOutline = $('#' + this._sIdOutline);
    var oHover = this._oHover;
    if(!oRect && !oHover) {
        oOutline.removeClass('bx-page-inplace-edit-outline-on');
        return;
    }

    var r = oRect || oHover.rect;
    if(!oRect)
        bBlock = oHover.t == 'content';

    var iPad = bBlock ? 6 : 3;
    oOutline.toggleClass('bx-page-inplace-edit-outline-block', !!bBlock).css({
        left: r.left - iPad + window.scrollX,
        top: r.top - iPad + window.scrollY,
        width: r.right - r.left + iPad * 2,
        height: r.bottom - r.top + iPad * 2
    }).addClass('bx-page-inplace-edit-outline-on');
};

BxDolPageInplaceEdit.prototype._isStudioKind = function(sKind)
{
    return !!this._oStudio && $.inArray(sKind, this._oStudio.aKinds || []) != -1;
};

/**
 * What Studio edits for what the object's bar is at (performActionInplaceStudio): a menu item Studio has, a form's
 * field in its display, a block; null without Studio for it.
 */
BxDolPageInplaceEdit.prototype._getStudioTarget = function(oMove)
{
    var oStudio = null;
    switch(oMove.t) {
        case 'menu':
            // An item the site marks as Studio's (BxBaseMenu::_getInplaceEditClasses), not one a class adds.
            var sMenu = this._getMenuObject(oMove.el), sItem = this._getClassValue(oMove.el, 'bx-menu-item-');
            if(sMenu && sItem && (oMove.el.hasClass('bx-menu-item-inplace') || oMove.el.hasClass('bx-menu-item-inplace-info')))
                oStudio = {t: 'menu_item', i: sItem, n: sMenu};
            break;

        case 'form':
            if(oMove.el.attr('data-bx-inplace-display'))
                oStudio = {t: 'field', i: oMove.el.attr('data-bx-inplace-field'), d: oMove.el.attr('data-bx-inplace-display')};
            break;

        case 'block':
            if(/^bx-page-block-\d+$/.test(oMove.el.attr('id')))
                oStudio = {t: 'block', i: oMove.el.attr('id').replace('bx-page-block-', '')};
            break;
    }

    return oStudio && this._isStudioKind(oStudio.t) ? oStudio : null;
};

/**
 * The whole menu or form the object is in, as Studio edits it: {t, n or d, el}; null for a block.
 */
BxDolPageInplaceEdit.prototype._getStudioWhole = function(oMove)
{
    var oWhole = null;
    if(oMove.t == 'menu') {
        var oMenu = oMove.el.closest('[class*="bx-menu-object-"]');
        if(oMenu.length && oMenu.is(':visible'))
            oWhole = {t: 'menu', n: this._getMenuObject(oMove.el), el: oMenu};
    }
    else if(oMove.t == 'form') {
        var oForm = oMove.el.closest('form');
        if(oForm.length && oMove.el.attr('data-bx-inplace-display'))
            oWhole = {t: 'form', d: oMove.el.attr('data-bx-inplace-display'), el: oForm};
    }

    return oWhole && this._isStudioKind(oWhole.t) ? oWhole : null;
};

/**
 * The edit mode's bars over the page: the pencil's and the object's.
 */
BxDolPageInplaceEdit.prototype._getButtons = function()
{
    return '#' + this._sIdBar + ', #' + this._sIdObject;
};

/**
 * Whether the pencil there would be in the window and cover nothing else that is clicked (another link, a button, a
 * field): only the text it is for, or what is around it.
 */
BxDolPageInplaceEdit.prototype._isFree = function(iLeft, iTop, iW, iH, oTarget)
{
    var iWidth = document.documentElement.clientWidth, iHeight = document.documentElement.clientHeight;
    if(iLeft < 4 || iTop < 4 || iLeft + iW > iWidth - 4 || iTop + iH > iHeight - 4)
        return false;

    var oOwn = oTarget.el.closest('li').length ? oTarget.el.closest('li') : oTarget.el;
    var sInteractive = 'a, button, input, select, textarea, label, summary, [role="button"], [onclick], [tabindex]:not([tabindex="-1"])';
    var aPoints = [[0.5, 0.5], [0.1, 0.1], [0.9, 0.1], [0.1, 0.9], [0.9, 0.9]];
    for(var i = 0; i < aPoints.length; i++) {
        var aElements = document.elementsFromPoint(iLeft + iW * aPoints[i][0], iTop + iH * aPoints[i][1]);
        var oElement = null;
        for(var j = 0; j < aElements.length; j++)
            if(aElements[j].id != this._sIdOutline && !$(aElements[j]).closest(this._getButtons()).length) {
                oElement = aElements[j];
                break;
            }

        if(!oElement)
            return false;

        var oInteractive = $(oElement).closest(sInteractive);
        if(oInteractive.length && !$.contains(oOwn[0], oInteractive[0]) && oOwn[0] !== oInteractive[0] && !$.contains(oInteractive[0], oOwn[0]))
            return false;

        // The Edit mode bar and the like, fixed over the page.
        if($(oElement).closest('.bx-popup-applied').length)
            return false;
    }

    return true;
};

/**
 * The bar hides in a while, unless the pointer comes back to it (_keepPencil); or goes to the block around what it
 * was at, when the pointer is there by then.
 * @param oNext the block's content ({t: 'content'}), or nothing to hide the pencil
 */
BxDolPageInplaceEdit.prototype._hidePencilSoon = function(oNext)
{
    var $this = this;

    this._oSoon = oNext || null;
    if(this._iHideTimer)
        return;

    this._iHideTimer = setTimeout(function() {
        var oSoon = $this._oSoon;
        $this._hidePencil();
        if(oSoon && $.contains(document.documentElement, oSoon.el[0]) && $('html').hasClass($this._sClassOn))
            $this._showPencil(oSoon);
    }, 400);
};

BxDolPageInplaceEdit.prototype._keepPencil = function()
{
    clearTimeout(this._iHideTimer);
    this._iHideTimer = 0;
    this._oSoon = null;
};

BxDolPageInplaceEdit.prototype._hidePencil = function()
{
    this._keepPencil();
    this._oHover = null;

    $('#' + this._sIdOutline).removeClass('bx-page-inplace-edit-outline-on');
    $('#' + this._sIdBar).removeClass('bx-page-inplace-edit-bar-on');
};

BxDolPageInplaceEdit.prototype._editHovered = function()
{
    var oTarget = this._oHover;
    if(!oTarget)
        return;

    if(oTarget.t == 'content')
        this.edit(oTarget.i);
    else
        this.editText(oTarget);
};

/**
 * Close the edit forms the click is outside of, when nothing was changed in them: the caption's popup, and blocks
 * being edited. Returns true when the click closed the popup, so it does nothing else.
 */
BxDolPageInplaceEdit.prototype._closeUnchanged = function(oElement)
{
    var $this = this;

    // The pencil, and alerts and confirmations over the form, belong to it.
    if(oElement.closest(this._getButtons() + ', #bx-popup-alert, #bx-popup-confirm, #bx-popup-prompt').length)
        return false;

    var oPopup = $('#' + this._sIdTextPopup + ':visible');
    if(oPopup.length) {
        if(oElement.closest(oPopup).length)
            return false;

        if(!this._isChanged(oPopup.find('#bx-page-inplace-text'))) {
            oPopup.dolPopupHide();
            return true;
        }

        return false;
    }

    $.each(Object.keys(this._oEditing), function(i, sBlockId) {
        var oBlock = $('#bx-page-block-' + sBlockId);
        if(oElement.closest(oBlock).length)
            return;

        if(!$this._isChanged(oBlock.find('.bx-page-inplace-edit-form:first')))
            $this.cancel(Number.parseInt(sBlockId, 10));
    });

    return false;
};

/**
 * Whether the form in this wrapper holds anything other than it did when it was shown.
 */
BxDolPageInplaceEdit.prototype._isChanged = function(oWrapper)
{
    if(!oWrapper.length)
        return false;

    var sState = oWrapper.data('bx-inplace-state');
    if(sState === undefined)
        return false;

    return this._getFormState(oWrapper.find('form:first')) !== sState;
};

BxDolPageInplaceEdit.prototype._getFormState = function(oForm)
{
    // The code editor keeps its text to itself until it is saved to its field.
    oForm.find('.CodeMirror').each(function() {
        if(this.CodeMirror)
            this.CodeMirror.save();
    });

    return oForm.find('textarea, input[type="text"], input[type="checkbox"]').map(function() {
        return this.type == 'checkbox' ? (this.checked ? '1' : '0') : this.value;
    }).get().join('|');
};

/**
 * The text an element is in: the page's heading, a block's title, a form field's caption, or a menu item's
 * description or title; or null.
 */
BxDolPageInplaceEdit.prototype._getText = function(oElement)
{
    // The page's heading, in its cover.
    var oHeading = oElement.closest('h1');
    if(oHeading.length && oHeading.closest('.bx-cover-title, .bx-cover').length)
        return {t: 'page', i: '0', el: oHeading};

    var oTitle = oElement.closest('.bx-dbt-ttl');
    if(oTitle.length) {
        var oBlock = oTitle.closest('[id^="bx-page-block-"]');
        if(oBlock.length)
            return {t: 'block', i: oBlock.attr('id').replace('bx-page-block-', ''), el: oTitle};
    }

    var oCaption = oElement.closest('.bx-form-caption');
    if(oCaption.length) {
        var oRow = oCaption.closest('[data-bx-inplace-input]');
        if(oRow.length)
            return {t: 'form', i: oRow.attr('data-bx-inplace-input'), el: oCaption};
    }

    // A menu item the site marks as one the edit mode can change (BxBaseMenu::_getInplaceEditClasses): its
    // description, or its title.
    var oItem = oElement.closest('li[class*="bx-menu-item-"]');
    if(oItem.length) {
        var oMenu = oItem.closest('[class*="bx-menu-object-"]');
        var sMenu = this._getClassValue(oMenu, 'bx-menu-object-');
        var sItem = this._getClassValue(oItem, 'bx-menu-item-');
        if(sMenu && sItem) {
            var oInfo = oElement.closest('.bx-menu-item-info');
            if(oInfo.length && oInfo.closest('li')[0] === oItem[0])
                return oItem.hasClass('bx-menu-item-inplace-info') ? {t: 'menu', i: sItem, n: sMenu, f: 'info', el: oInfo} : null;

            if(!oItem.hasClass('bx-menu-item-inplace'))
                return null;

            // The title itself where the menu marks it (an item with a description), else the item's link.
            var oTitle = oItem.find('.bx-menu-item-title:first');
            if(!oTitle.length)
                oTitle = oItem.find('a:first');

            return {t: 'menu', i: sItem, n: sMenu, f: 'title', el: oTitle.length ? oTitle : oItem};
        }
    }

    return null;
};

/**
 * The rest of the element's first class with this prefix: the menu's object or the item's name.
 */
BxDolPageInplaceEdit.prototype._getClassValue = function(oElement, sPrefix)
{
    if(!oElement.length)
        return '';

    var aClasses = (oElement.attr('class') || '').split(/\s+/);
    for(var i = 0; i < aClasses.length; i++)
        if(aClasses[i].indexOf(sPrefix) === 0 && aClasses[i].length > sPrefix.length && $.inArray(aClasses[i], this._aClassesNotName) == -1)
            return aClasses[i].substring(sPrefix.length);

    return '';
};

/**
 * Show the saved text where it was edited. Text with markers or markup, a change of a shared text, the page's
 * heading (the window's title has it too) and a caption of a form show after the page comes again.
 */
BxDolPageInplaceEdit.prototype._showText = function(oData)
{
    var oText = this._oText;
    this._oText = null;

    var sText = oData.text || '';
    if(!oText || oData.everywhere || /[<{&]/.test(sText) || oText.t == 'form' || oText.t == 'page') {
        location.reload();
        return;
    }

    if(oText.t == 'block') {
        oText.el.text(sText);
        return;
    }

    // The item wherever the menu shows it (a menu can be drawn twice: in the bar and under More).
    var bShown = true;
    $('.bx-menu-object-' + oText.n + ' li.bx-menu-item-' + oText.i).each(function() {
        if(oText.f == 'info') {
            var oInfo = $(this).find('.bx-menu-item-info:first');
            if(oInfo.length)
                oInfo.text(sText);
            else
                bShown = false;
            return;
        }

        var oLink = $(this).find('a:first');
        oLink.filter('[title]').attr('title', sText);
        oLink.filter('[aria-label]').attr('aria-label', sText);

        var oTitle = $(this).find('.bx-menu-item-title:first');
        if(oTitle.length)
            oTitle.text(sText);
        else if(oLink.length && !oLink.children().length)
            oLink.text(sText);
        else
            bShown = false;
    });

    if(!bShown)
        location.reload();
};

BxDolPageInplaceEdit.prototype._setMode = function(bOn)
{
    $('html').toggleClass(this._sClassOn, bOn);
    this._markSwitch();

    if(!bOn) {
        if(this._oDrag)
            this._endDrag(false);

        this._hidePencil();
        this._hideGrip();
    }
};

/**
 * The footer's Edit mode menu marks the mode the page is in, as the Sounds menu marks the level.
 */
BxDolPageInplaceEdit.prototype._markSwitch = function()
{
    var sMode = $('html').hasClass(this._sClassOn) ? 'on' : 'off';

    $('[data-bx-inplace-edit-option]').each(function() {
        var bCurrent = $(this).attr('data-bx-inplace-edit-option') == sMode;
        $(this).attr('aria-current', bCurrent ? 'true' : null).closest('li').toggleClass('bx-menu-tab-active', bCurrent);
    });

    $('[data-bx-inplace-edit-switch]').each(function() {
        var oOption = $('[data-bx-inplace-edit-option="' + sMode + '"]:first');
        if(oOption.length)
            $(this).attr({'aria-label': oOption.text().trim(), title: oOption.text().trim()});
    });
};

BxDolPageInplaceEdit.prototype._getStoredMode = function()
{
    try {
        return window.localStorage.getItem(this._sStorageKey) == '1';
    } catch(e) {
        return false;
    }
};

/**
 * An answer that is JSON (an error, or a saved form) rather than a form's HTML.
 */
BxDolPageInplaceEdit.prototype._parseJson = function(sData)
{
    if(typeof(sData) == 'object')
        return sData;

    if(typeof(sData) != 'string' || sData.charAt(0) != '{')
        return null;

    try {
        return JSON.parse(sData);
    } catch(e) {
        return null;
    }
};

/**
 * The pointer (or the keyboard's focus) came to an element: the object's bar goes to the menu item, the field or the
 * block there, if anything, and stays while the pointer is on either bar.
 */
BxDolPageInplaceEdit.prototype._onPointMove = function(oElement)
{
    if(!$('html').hasClass(this._sClassOn) || this._oDrag)
        return;

    if(oElement.closest(this._getButtons()).length) {
        this._keepGrip();
        return;
    }

    var oMove = this._getMovable(oElement);
    if(!oMove) {
        this._hideGripSoon();
        return;
    }

    this._keepGrip();
    if(!this._oMove || this._oMove.el[0] !== oMove.el[0])
        this._showGrip(oMove);
};

/**
 * The object where the element is, the innermost: a form's field, a menu item, a block of the page; or null. One
 * that can be moved (it has another of its kind to change places with) or that Studio has settings of.
 */
BxDolPageInplaceEdit.prototype._getMovable = function(oElement)
{
    if(oElement.closest(this._getButtons() + ', #' + this._sIdTextPopup + ', .bx-popup-applied, .' + this._sClassEditing).length)
        return null;

    var aKinds = [
        {t: 'form', el: oElement.closest('[data-bx-inplace-field]')},
        {t: 'menu', el: oElement.closest('li[class*="bx-menu-item-"]')},
        {t: 'block', el: oElement.closest('[id^="bx-page-block-"]')}
    ];
    for(var i = 0; i < aKinds.length; i++) {
        var oMove = aKinds[i];
        if(oMove.el.length && this._setObject(oMove))
            return oMove;
    }

    return null;
};

/**
 * What the object's bar has for the object: whether its grip moves it, and what its settings buttons open. False
 * when it has nothing.
 */
BxDolPageInplaceEdit.prototype._setObject = function(oMove)
{
    var oSiblings = this._getSiblings(oMove);
    oMove.movable = oSiblings.length > 1 && oSiblings.index(oMove.el) >= 0;
    oMove.settings = this._getStudioTarget(oMove);
    oMove.whole = this._getStudioWhole(oMove);

    return oMove.movable || !!oMove.settings || !!oMove.whole;
};

/**
 * What it changes places with, itself included, in the order they are in: the fields of the same form display, the
 * items of the same menu and level, the blocks of the same cell of the page.
 */
BxDolPageInplaceEdit.prototype._getSiblings = function(oMove)
{
    var $this = this;
    var oParent = oMove.el.parent();

    switch(oMove.t) {
        case 'form':
            var sDisplay = oMove.el.attr('data-bx-inplace-display');
            return oParent.children('[data-bx-inplace-field]').filter(function() {
                return $(this).attr('data-bx-inplace-display') === sDisplay;
            });

        case 'menu':
            if(!this._getMenuObject(oMove.el))
                return $();

            // The menu's own More (more-auto) holds the items that don't fit: it isn't one of them, and it stays last.
            return oParent.children('li').filter(function() {
                var sName = $this._getClassValue($(this), 'bx-menu-item-');
                return sName !== '' && sName !== 'more-auto';
            });

        case 'block':
            if(!this._getCell(oParent))
                return $();

            return this._getBlocks(oParent);
    }

    return $();
};

BxDolPageInplaceEdit.prototype._getBlocks = function(oCell)
{
    return oCell.children('[id^="bx-page-block-"]');
};

BxDolPageInplaceEdit.prototype._getBlockIds = function(oCell)
{
    return this._getBlocks(oCell).map(function() {
        return this.id.replace('bx-page-block-', '');
    }).get();
};

BxDolPageInplaceEdit.prototype._getMenuObject = function(oItem)
{
    return this._getClassValue(oItem.closest('[class*="bx-menu-object-"]'), 'bx-menu-object-');
};

/**
 * The number of the page's cell this element holds, or 0 when it is not one.
 */
BxDolPageInplaceEdit.prototype._getCell = function(oCell)
{
    if(!oCell.is('.bx-layout-cell') || !this._sPageId || !oCell.closest('#' + this._sPageId).length)
        return 0;

    return Number.parseInt(this._oCells[oCell.attr('id')], 10) || 0;
};

/**
 * The page's cells, each with its number.
 */
BxDolPageInplaceEdit.prototype._getCells = function()
{
    var $this = this;

    return $('#' + this._sPageId + ' .bx-layout-cell').filter(function() {
        return $this._getCell($(this)) > 0;
    });
};

/**
 * The object's bar on the start side of the object: at the top corner of a block, in the middle of a field or an
 * item, half over its edge, so the way from it to the bar stays over it. It has the grip for what can be moved, and
 * the buttons of Studio's windows the operator has: the object's, and the whole menu's or form's.
 */
BxDolPageInplaceEdit.prototype._showGrip = function(oMove)
{
    var r = oMove.el[0].getBoundingClientRect();
    if(!r.width || !r.height) {
        this._hideGrip();
        return;
    }

    if(oMove.movable === undefined)
        this._setObject(oMove);
    this._oMove = oMove;

    var oBar = $('#' + this._sIdObject);
    var sTxt = this._oStudio ? this._oStudio.sTxt : '';
    var bMenu = !!oMove.whole && oMove.whole.t == 'menu';
    var sTxtWhole = oMove.whole ? (bMenu ? this._oStudio.sTxtMenu : this._oStudio.sTxtForm) : '';

    $('#' + this._sIdGrip).prop('hidden', !oMove.movable).attr({'aria-label': this._sTxtMove, 'title': this._sTxtMove});
    $('#' + this._sIdSettings).prop('hidden', !oMove.settings).attr({'aria-label': sTxt, 'title': sTxt});
    // An icon for each: the template's icons are drawn once, their classes change nothing after.
    $('#' + this._sIdWhole).prop('hidden', !oMove.whole).attr({'aria-label': sTxtWhole, 'title': sTxtWhole})
        .find('[data-bx-inplace-whole]').each(function() {
            $(this).prop('hidden', $(this).attr('data-bx-inplace-whole') != (bMenu ? 'menu' : 'form'));
        });

    // The bar shows its first button only until the pointer comes to it (page_inplace_edit.css).
    oBar.children('button').removeClass('bx-page-inplace-edit-bar-first').not('[hidden]').first().addClass('bx-page-inplace-edit-bar-first');

    // Placed by its first button: the others come after it, over the object.
    var iSize = oBar.outerHeight() || 28;
    var bRtl = this._isRtl(oMove.el);
    var iLeft = (bRtl ? r.right : r.left) - iSize / 2;
    var iTop = oMove.t == 'block' ? r.top - iSize / 2 : r.top + r.height / 2 - iSize / 2;

    iLeft = Math.max(4, Math.min(iLeft, document.documentElement.clientWidth - iSize - 4));
    iTop = Math.max(4, iTop);

    oBar.css({
        left: iLeft + window.scrollX,
        top: iTop + window.scrollY
    }).addClass('bx-page-inplace-edit-bar-on');
};

BxDolPageInplaceEdit.prototype._hideGripSoon = function()
{
    var $this = this;

    if(this._iGripTimer || this._oDrag)
        return;

    this._iGripTimer = setTimeout(function() {
        $this._hideGrip();
    }, 400);
};

BxDolPageInplaceEdit.prototype._keepGrip = function()
{
    clearTimeout(this._iGripTimer);
    this._iGripTimer = 0;
};

BxDolPageInplaceEdit.prototype._hideGrip = function()
{
    this._keepGrip();
    this._oMove = null;

    $('#' + this._sIdObject).removeClass('bx-page-inplace-edit-bar-on');
};

BxDolPageInplaceEdit.prototype._isRtl = function(oElement)
{
    return $('html').attr('dir') == 'rtl' || oElement.closest('[dir="rtl"]').length > 0;
};

/**
 * The grip is taken: what it is at follows the pointer until it is let go (_endDrag).
 */
BxDolPageInplaceEdit.prototype._startDrag = function(oEvent)
{
    if(!this._oMove || (oEvent.button !== undefined && oEvent.button !== 0))
        return;

    oEvent.preventDefault();

    var oMove = this._oMove;
    this._oDrag = {
        t: oMove.t,
        el: oMove.el,
        before: this._getState(oMove),
        parent: oMove.el.parent(),
        next: oMove.el.next(),
        place: null
    };

    try {
        document.getElementById(this._sIdGrip).setPointerCapture(oEvent.pointerId);
    } catch(e) {}

    this._hidePencil();
    $('html').addClass('bx-page-inplace-edit-dragging');
    oMove.el.addClass('bx-page-inplace-edit-moving');
};

BxDolPageInplaceEdit.prototype._onDrag = function(iX, iY)
{
    var oPlace = this._getDropPlace(iX, iY);
    this._oDrag.place = oPlace;

    var oDrop = $('#' + this._sIdDrop);
    if(!oPlace) {
        oDrop.hide();
        return;
    }

    oDrop.css({
        left: oPlace.line.left + window.scrollX,
        top: oPlace.line.top + window.scrollY,
        width: oPlace.line.width,
        height: oPlace.line.height
    }).show();
};

/**
 * Where the dragged one would go with the pointer here: the list it would be in (parent), what it would be before
 * (null at the end) and the line that shows it.
 */
BxDolPageInplaceEdit.prototype._getDropPlace = function(iX, iY)
{
    var oDrag = this._oDrag;
    var oParent = oDrag.parent;

    // A block goes to the cell nearest to the pointer.
    if(oDrag.t == 'block') {
        var iBest = -1;
        this._getCells().each(function() {
            var r = this.getBoundingClientRect();
            var iDistance = Math.hypot(Math.max(r.left - iX, 0, iX - r.right), Math.max(r.top - iY, 0, iY - r.bottom));
            if(iBest < 0 || iDistance < iBest) {
                iBest = iDistance;
                oParent = $(this);
            }
        });
    }

    var oList = oDrag.t == 'block' ? this._getBlocks(oParent) : this._getSiblings(oDrag);
    oList = oList.filter(':visible').not(oDrag.el);

    var aRects = oList.map(function() {
        return this.getBoundingClientRect();
    }).get();

    var bRow = oDrag.t == 'menu' && aRects.length > 1 && Math.abs(aRects[0].top - aRects[1].top) < aRects[0].height / 2;
    var bRtl = this._isRtl(oParent);

    var iBefore = aRects.length;
    for(var i = 0; i < aRects.length; i++) {
        var r = aRects[i];
        var bHere = bRow
            ? iY < r.top || (iY <= r.bottom && (bRtl ? iX > r.right - r.width / 2 : iX < r.left + r.width / 2))
            : iY < r.top + r.height / 2;
        if(bHere) {
            iBefore = i;
            break;
        }
    }

    var oLine;
    var p = oParent[0].getBoundingClientRect();
    if(bRow) {
        var rRow = aRects[Math.min(iBefore, aRects.length - 1)];
        var bEnd = iBefore == aRects.length;
        var iEdge = bEnd ? (bRtl ? rRow.left : rRow.right) : (bRtl ? rRow.right : rRow.left);
        oLine = {left: iEdge - 1.5, top: rRow.top, width: 3, height: rRow.height};
    }
    else {
        var iLineY;
        if(!aRects.length)
            iLineY = p.top + 4;
        else if(iBefore < aRects.length)
            iLineY = aRects[iBefore].top - 3;
        else
            iLineY = aRects[aRects.length - 1].bottom + 1;

        oLine = {left: p.left, top: iLineY, width: p.width, height: 3};
    }

    return {
        parent: oParent,
        before: iBefore < oList.length ? oList[iBefore] : null,
        after: iBefore == oList.length && oList.length ? oList[oList.length - 1] : null,
        line: oLine
    };
};

/**
 * The grip is let go: dropped, what it moved goes to its new place and the new order is saved; else it stays.
 */
BxDolPageInplaceEdit.prototype._endDrag = function(bDrop)
{
    var oDrag = this._oDrag;
    this._oDrag = null;

    $('html').removeClass('bx-page-inplace-edit-dragging');
    oDrag.el.removeClass('bx-page-inplace-edit-moving');
    $('#' + this._sIdDrop).hide();

    if(!bDrop || !oDrag.place)
        return;

    var oPlace = oDrag.place;
    if(oPlace.before)
        $(oPlace.before).before(oDrag.el);
    else if(oPlace.after)
        $(oPlace.after).after(oDrag.el);
    else
        oPlace.parent.prepend(oDrag.el);

    this._saveOrder(oDrag);
    this._showGrip({t: oDrag.t, el: oDrag.el});
};

/**
 * The arrow keys on the grip move what it is at one place back or on.
 */
BxDolPageInplaceEdit.prototype._onGripKey = function(oEvent)
{
    var oMove = this._oMove;
    var aKeys = {ArrowUp: -1, ArrowLeft: -1, ArrowDown: 1, ArrowRight: 1};
    if(!oMove || this._oDrag || aKeys[oEvent.key] === undefined)
        return;

    oEvent.preventDefault();

    var iStep = aKeys[oEvent.key];
    if((oEvent.key == 'ArrowLeft' || oEvent.key == 'ArrowRight') && this._isRtl(oMove.el))
        iStep = -iStep;

    var oList = this._getSiblings(oMove);
    var iIndex = oList.index(oMove.el);
    var oOther = oList.eq(iIndex + iStep);
    if(iIndex + iStep < 0 || !oOther.length)
        return;

    var oDrag = {t: oMove.t, el: oMove.el, before: this._getState(oMove), parent: oMove.el.parent(), next: oMove.el.next()};
    if(iStep < 0)
        oOther.before(oMove.el);
    else
        oOther.after(oMove.el);

    this._saveOrder(oDrag);
    this._showGrip(oMove);
};

/**
 * The order of the list the item is in, as the server takes it.
 */
BxDolPageInplaceEdit.prototype._getState = function(oMove)
{
    var $this = this;
    var oList = this._getSiblings(oMove);

    switch(oMove.t) {
        case 'form':
            return {
                d: oMove.el.attr('data-bx-inplace-display'),
                items: oList.map(function() { return $(this).attr('data-bx-inplace-field'); }).get()
            };

        case 'menu':
            return {
                n: this._getMenuObject(oMove.el),
                items: oList.map(function() { return $this._getClassValue($(this), 'bx-menu-item-'); }).get()
            };

        case 'block':
            var oCells = {};
            oCells[this._getCell(oMove.el.parent())] = this._getBlockIds(oMove.el.parent());
            return {cells: oCells};
    }

    return {};
};

/**
 * Save the new order of the list the item went to (and of the cell a block left). When nothing changed nothing is
 * sent; when it is not saved the item goes back to where it was.
 */
BxDolPageInplaceEdit.prototype._saveOrder = function(oDrag)
{
    var $this = this;
    var oMove = {t: oDrag.t, el: oDrag.el};
    var oState = this._getState(oMove);

    if(oDrag.t == 'block') {
        var iFrom = this._getCell(oDrag.parent);
        if(iFrom && oState.cells[iFrom] === undefined)
            oState.cells[iFrom] = this._getBlockIds(oDrag.parent);
    }

    if(JSON.stringify(oState) === JSON.stringify(oDrag.before))
        return;

    var fRestore = function(sMsg) {
        if(oDrag.next.length && oDrag.next.parent()[0] === oDrag.parent[0])
            oDrag.next.before(oDrag.el);
        else
            oDrag.parent.append(oDrag.el);

        $this._hideGrip();
        bx_alert(sMsg || $this._sTxtError);
    };

    $.post(this._sActionUrl, $.extend({
        o: this._sObject,
        a: 'inplace_order',
        t: oDrag.t,
        csrf_token: this._sCsrfToken
    }, oState), function(oData) {
        if(!oData || Number.parseInt(oData.code, 10) !== 0)
            fRestore(oData && oData.msg);
    }, 'json').fail(function() {
        fRestore();
    });
};

/**
 * The block's own content, inside its design box: the box's title and menu stay.
 */
BxDolPageInplaceEdit.prototype._getContent = function(oBlock)
{
    return oBlock.find('.bx-page-raw-container, .bx-page-html-container, .bx-page-lang-container').first();
};

BxDolPageInplaceEdit.prototype._getParams = function(iBlockId)
{
    return {
        o: this._sObject,
        a: 'inplace_edit',
        b: iBlockId,
        _t: (new Date()).getTime()
    };
};

/** @} */
