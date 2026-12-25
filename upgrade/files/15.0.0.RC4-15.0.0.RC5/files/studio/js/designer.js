/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaStudio UNA Studio
 * @{
 */
function BxDolStudioDesigner(oOptions) {
    this.sActionsUrl = oOptions.sActionUrl;
    this.sObjName = oOptions.sObjName == undefined ? 'oBxDolStudioDesigner' : oOptions.sObjName;
    this.sParamPrefix = oOptions.sParamPrefix == undefined ? 'dsg' : oOptions.sParamPrefix;
    this.sAnimationEffect = oOptions.sAnimationEffect == undefined ? 'fade' : oOptions.sAnimationEffect;
    this.iAnimationSpeed = oOptions.iAnimationSpeed == undefined ? 'slow' : oOptions.iAnimationSpeed;

    var $this = this;
    $(document).off('keydown.bxDsgVp').on('keydown.bxDsgVp', '.adm-dsg-fs-header .bx-std-segmented[role="tablist"]', function(oEvent) {
        $this.previewViewportKey(oEvent);
    });
}

/**
 * Designer > Template: a card's "Make default" button makes its template the site's one, after a confirmation
 * (the button's data-confirm). The page then reloads with the Default badge on it.
 */
BxDolStudioDesigner.prototype.makeDefault = function(sUri, oButton) {
    var $this = this;

    bx_confirm($(oButton).attr('data-confirm'), function() {
        $this._makeDefault(sUri, $(oButton).parents('form:first').find('input[name=csrf_token]').val());
    });
};

BxDolStudioDesigner.prototype._makeDefault = function(sUri, sCsrfToken) {
    var oDate = new Date();
    var aParams = {_t: oDate.getTime()};
    aParams[this.sParamPrefix + '_action'] = 'make_default';
    aParams[this.sParamPrefix + '_value'] = sUri;
    aParams['csrf_token'] = sCsrfToken;

    $.post(
        this.sActionsUrl,
        aParams,
        function(oData) {
            if(oData.code != 0 && oData.message.length > 0) {
                bx_alert(oData.message);
                return;
            }

            document.location.href = document.location.href; 
        },
        'json'
    );
};

BxDolStudioDesigner.prototype.deleteLogo = function(sName, oButton) {
    var $this = this;

    bx_confirm($(oButton).attr('data-confirm'), function() {
        var oDate = new Date();
        var aParams = {_t: oDate.getTime()};
        aParams[$this.sParamPrefix + '_action'] = 'delete_logo';
        aParams[$this.sParamPrefix + '_value'] = sName;
        aParams['csrf_token'] = $(oButton).parents('form:first').find('input[name=csrf_token]').val();

        $.post(
            $this.sActionsUrl,
            aParams,
            function(oData) {
                if(oData.code != 0 && oData.message.length > 0) {
                    bx_alert(oData.message);
                    return;
                }

                // Every preview may change (a dark slot shows the light image when it has none), so reload them all.
                document.location.reload();
            },
            'json'
        );
    });
};

/**
 * Shows the editor's code, saved or not, in the Landing page preview: posted to splash.php with the form's CSRF token,
 * which splash.php checks before it renders posted code for an admin.
 */
BxDolStudioDesigner.prototype.previewSplash = function(oButton, sFrame, sUrl) {
    var oForm = $(oButton).parents('form:first');
    var oCode = oForm.find('textarea[name=code]');
    var oEditor = oCode.nextAll('.CodeMirror').get(0);
    var sCode = oEditor && oEditor.CodeMirror ? oEditor.CodeMirror.getValue() : oCode.val();

    // A form of its own (forms don't nest), posted into the preview frame.
    var oPost = $('<form method="post" class="bx-std-hidden"></form>').attr({action: sUrl, target: sFrame});
    oPost.append($('<input type="hidden" name="code" />').val(sCode));
    oPost.append($('<input type="hidden" name="csrf_token" />').val(oForm.find('input[name=csrf_token]').val()));

    $('body').append(oPost);
    oPost.get(0).submit();
    oPost.remove();
};

/**
 * Full-screen code editor: moves the code editor of the form's sField textarea into a modal dialog, and back when the
 * dialog closes. The editor itself moves, so its text, history and cursor stay as they were.
 */
BxDolStudioDesigner.prototype.openCodeFullscreen = function(oButton, sDialog, sField) {
    var oDialog = document.getElementById(sDialog);
    var oEditor = $(oButton).parents('form:first').find('textarea[name="' + (sField || 'code') + '"]').nextAll('.CodeMirror').get(0);
    if(!oDialog || typeof(oDialog.showModal) != 'function' || !oEditor || !oEditor.CodeMirror)
        return;

    var oMarker = document.createComment('');
    var sHeight = oEditor.style.height;
    oEditor.parentNode.insertBefore(oMarker, oEditor);
    $(oDialog).find('.adm-dsg-fs-code').append(oEditor);

    $(oDialog).one('close', function() {
        oMarker.parentNode.replaceChild(oEditor, oMarker);
        oEditor.style.height = sHeight;
        oEditor.CodeMirror.refresh();
        oButton.focus();
    });

    oDialog.showModal();
    oEditor.CodeMirror.refresh();
    oEditor.CodeMirror.focus();
};

/**
 * Full-screen preview: a modal dialog with its own frame, showing the editor's code at a chosen viewport width.
 */
BxDolStudioDesigner.prototype.openPreviewFullscreen = function(oButton, sDialog, sFrame, sUrl) {
    var $this = this;
    var oDialog = document.getElementById(sDialog);
    if(!oDialog || typeof(oDialog.showModal) != 'function') {
        window.open(sUrl, '_blank', 'noopener');
        return;
    }

    // Dragging the frame's resize handle changes its width, and the window the room for it: keep the scale and controls in step.
    var oViewport = $(oDialog).find('.adm-dsg-fs-viewport').get(0);
    if(!oViewport.bxObserved && typeof(window.ResizeObserver) != 'undefined') {
        var oObserver = new ResizeObserver(function() {
            $this.syncPreviewViewport(oDialog);
        });
        oObserver.observe(oViewport);
        oObserver.observe($(oDialog).find('.adm-dsg-fs-stage').get(0));
        oViewport.bxObserved = true;
    }

    // The width field is in the settings form: leave it holding a valid width, or the browser blocks Save.
    $(oDialog).one('close', function() {
        var iWidth = parseInt(oViewport.style.width, 10) || 1280;
        $(oDialog).find('.adm-dsg-fs-width-input').val(Math.min(3840, Math.max(320, iWidth)));
        oButton.focus();
    });

    oDialog.showModal();
    this.syncPreviewViewport(oDialog);
    this.previewSplash(oButton, sFrame, sUrl);
};

/**
 * Sets the full-screen preview's width: a preset, a typed width, or no width (Custom), which moves focus to the width field.
 */
BxDolStudioDesigner.prototype.setPreviewViewport = function(oControl, iWidth) {
    var oDialog = $(oControl).closest('.adm-dsg-fs-viewer, dialog'); // the Template viewer, or the Landing preview dialog
    var oViewport = oDialog.find('.adm-dsg-fs-viewport').get(0);

    iWidth = parseInt(iWidth, 10);
    if(isNaN(iWidth)) {
        oViewport.setAttribute('data-custom', 1);
        this.syncPreviewViewport(oDialog.get(0));
        oDialog.find('.adm-dsg-fs-width-input').focus().select();
        return;
    }

    iWidth = Math.min(3840, Math.max(320, iWidth));
    if($(oControl).is('.adm-dsg-fs-width-input'))
        $(oControl).val(iWidth);

    oViewport.removeAttribute('data-custom');
    oViewport.style.width = iWidth + 'px';
    this.syncPreviewViewport(oDialog.get(0));
};

/**
 * Fits the full-screen preview into its stage: a width wider than the stage is scaled down, so the page still lays
 * out at that width. Then the width field, the zoom readout and the pressed preset follow.
 */
BxDolStudioDesigner.prototype.syncPreviewViewport = function(oDialog) {
    // A closed dialog, or a viewer not on screen, has no size to fit (its frame measures 0).
    if((oDialog.tagName == 'DIALOG' && !oDialog.open) || !oDialog.offsetWidth)
        return;

    var oStage = $(oDialog).find('.adm-dsg-fs-stage').get(0);
    var oViewport = $(oDialog).find('.adm-dsg-fs-viewport').get(0);
    var oStyle = window.getComputedStyle(oStage);
    var iRoomX = oStage.clientWidth - parseFloat(oStyle.paddingLeft) - parseFloat(oStyle.paddingRight);
    var iRoomY = oStage.clientHeight - parseFloat(oStyle.paddingTop) - parseFloat(oStyle.paddingBottom);

    var iSet = oViewport.offsetWidth;
    var fScale = iRoomX > 0 && iSet > iRoomX ? iRoomX / iSet : 1;

    oViewport.style.transform = fScale < 1 ? 'scale(' + fScale + ')' : '';
    oViewport.style.height = Math.round(iRoomY / fScale) + 'px';
    $(oViewport).toggleClass('adm-dsg-fs-scaled', fScale < 1);
    $(oDialog).find('.adm-dsg-fs-fit').css('width', Math.floor(iSet * fScale) + 'px');
    $(oDialog).find('.adm-dsg-fs-scale').text(Math.round(fScale * 100) + '%');

    var oInput = $(oDialog).find('.adm-dsg-fs-width-input');
    if(!oInput.is(':focus'))
        oInput.val(iSet);

    // A preset is on while its width is set and Custom wasn't chosen; Custom is on otherwise.
    var bCustom = oViewport.hasAttribute('data-custom');
    var oTabs = $(oDialog).find('.adm-dsg-fs-vp');
    var oPreset = oTabs.filter('[data-width="' + iSet + '"]');
    var oSelected = !bCustom && oPreset.length ? oPreset : oTabs.not('[data-width]');
    oTabs.not(oSelected).attr({'aria-selected': 'false', tabindex: -1});
    oSelected.attr({'aria-selected': 'true', tabindex: 0});
};

BxDolStudioDesigner.prototype.previewViewportKey = function(oEvent) {
    var aTabs = Array.from(oEvent.currentTarget.querySelectorAll('[role="tab"]'));
    var i = aTabs.indexOf(oEvent.target);
    switch(oEvent.key) {
        case 'Home': i = 0; break;
        case 'End': i = aTabs.length - 1; break;
        case 'ArrowRight': i = (i + 1) % aTabs.length; break;
        case 'ArrowLeft': i = (i + aTabs.length - 1) % aTabs.length; break;
        default: return;
    }
    oEvent.preventDefault();
    aTabs[i].focus();
    aTabs[i].click();
};

/**
 * Draws the PWA preview once the form is ready. The color pickers are built later (jquery.webForms), so their swatches
 * get their default colors when they appear.
 */
BxDolStudioDesigner.prototype.initPwaPreview = function(oForm) {
    var $this = this;
    if(!oForm)
        return;

    this.updatePwaPreview(oForm);
    if($(oForm).find('.minicolors-swatch').length || typeof(window.MutationObserver) == 'undefined')
        return;

    var oObserver = new MutationObserver(function() {
        if(!$(oForm).find('.minicolors-swatch').length)
            return;

        oObserver.disconnect();
        $this.updatePwaPreview(oForm);
    });
    oObserver.observe(oForm, {childList: true, subtree: true});
};

/**
 * Redraws the PWA preview from the form: a field left empty shows its default, which is its placeholder.
 */
BxDolStudioDesigner.prototype.updatePwaPreview = function(oForm) {
    var $this = this;
    var oPreview = $(oForm).find('.adm-dsg-pwa-previews');
    var fValue = function(sKey) {
        var oInput = $(oForm).find('[name="sys_pwa_manifest_' + sKey + '"]');
        var sValue = $.trim(oInput.val());
        return sValue !== '' ? sValue : (oInput.attr('placeholder') || '');
    };
    var fColor = function(sKey) {
        var sColor = fValue(sKey);
        return /^(#[0-9a-f]{3}|#[0-9a-f]{6}|rgba?\(.+\))$/i.test(sColor) ? sColor : $(oForm).find('[name="sys_pwa_manifest_' + sKey + '"]').attr('placeholder');
    };

    // The short name defaults to the app name, shortened (BxDolDesigns::getPwaShortName): its placeholder follows the name.
    var sName = fValue('name');
    $(oForm).find('[name="sys_pwa_manifest_short_name"]').attr('placeholder', $this.getPwaShortName(sName));

    oPreview.find('.adm-dsg-pwa-name').text(sName);
    oPreview.find('.adm-dsg-pwa-short-name').text(fValue('short_name'));

    var sBackground = fColor('background_color');
    oPreview.find('.adm-dsg-pwa-launch').css({'--adm-dsg-pwa-bg': sBackground, '--adm-dsg-pwa-ink': $this.getPwaInk(sBackground)});

    var sTheme = fColor('theme_color');
    oPreview.find('.adm-dsg-pwa-titlebar').css({'--adm-dsg-pwa-bg': sTheme, '--adm-dsg-pwa-ink': $this.getPwaInk(sTheme)});

    // An empty color field shows its default in the picker's swatch, not a blank one.
    $.each({'background_color': sBackground, 'theme_color': sTheme}, function(sKey, sColor) {
        var oInput = $(oForm).find('[name="sys_pwa_manifest_' + sKey + '"]');
        if($.trim(oInput.val()) === '')
            oInput.siblings('.minicolors-swatch').find('.minicolors-swatch-color').css({'background-color': sColor, 'opacity': 1});
    });
};

BxDolStudioDesigner.prototype.getPwaShortName = function(sName) {
    var aChars = Array.from(sName);
    if(aChars.length <= 12)
        return sName;

    var sWord = sName.split(/\s+/)[0];
    if(sWord && Array.from(sWord).length <= 12)
        return sWord;

    return aChars.slice(0, 12).join('');
};

/**
 * Near-black or white, whichever contrasts more with the color (the same rule as BxDolStudioDesigner::getInkFor).
 */
BxDolStudioDesigner.prototype.getPwaInk = function(sColor) {
    var aRgb = null;
    var aMatch = /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.exec(sColor || '');
    if(aMatch) {
        var sHex = aMatch[1].length == 3 ? aMatch[1].replace(/(.)/g, '$1$1') : aMatch[1];
        aRgb = [parseInt(sHex.substr(0, 2), 16), parseInt(sHex.substr(2, 2), 16), parseInt(sHex.substr(4, 2), 16)];
    }
    else if((aMatch = /^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/i.exec(sColor || '')))
        aRgb = [parseInt(aMatch[1], 10), parseInt(aMatch[2], 10), parseInt(aMatch[3], 10)];
    if(!aRgb)
        return '#18181b';

    var fLuminance = 0;
    $.each([0.2126, 0.7152, 0.0722], function(i, fWeight) {
        var fChannel = Math.min(255, aRgb[i]) / 255;
        fChannel = fChannel <= 0.03928 ? fChannel / 12.92 : Math.pow((fChannel + 0.055) / 1.055, 2.4);
        fLuminance += fWeight * fChannel;
    });

    return (fLuminance + 0.05) / (0.0099 + 0.05) > 1.05 / (fLuminance + 0.05) ? '#18181b' : '#ffffff';
};

/**
 * The Template page preview: the real site in a template, at the viewport chosen (setPreviewViewport fits it).
 */
BxDolStudioDesigner.prototype.initTemplateViewer = function(oViewer) {
    var $this = this;
    if(!oViewer)
        return;

    if(typeof(window.ResizeObserver) != 'undefined') {
        var oObserver = new ResizeObserver(function() {
            $this.syncPreviewViewport(oViewer);
        });
        oObserver.observe($(oViewer).find('.adm-dsg-fs-viewport').get(0));
        oObserver.observe($(oViewer).find('.adm-dsg-fs-stage').get(0));
    }
    this.syncPreviewViewport(oViewer);

    $(oViewer).find('.adm-dsg-tmpl-frame').on('load', function() {
        if($this.restoreTemplateInFrame(oViewer, this))
            return;

        $this.keepTemplateInFrame(oViewer, this);
        $this.syncTemplatePage(oViewer, this);
    });
};

/**
 * The Page list follows the frame: the page it is on, or "Other page" for one reached by a link that isn't in the list.
 */
BxDolStudioDesigner.prototype.syncTemplatePage = function(oViewer, oFrame) {
    var sPath = '';
    try {
        var oUrl = new URL(oFrame.contentWindow.location.href);
        oUrl.searchParams.delete('skin');
        oUrl.searchParams.delete('preview');
        sPath = oUrl.toString().replace(/\/$/, '');
    }
    catch(e) {
        return;
    }

    // The page the frame is on, listed or reached by a link: another template's Preview and "Open in a new tab" use it.
    $(oViewer).attr('data-page', sPath);
    $(oViewer).find('.adm-dsg-tmpl-open').attr('href', this.getTemplatePageUrl(oViewer));

    var oSelect = $(oViewer).find('.adm-dsg-tmpl-page');
    var oMatch = oSelect.find('option').filter(function() {
        return this.value && new URL(this.value, window.location.href).toString().replace(/\/$/, '') == sPath;
    }).first();

    if(oMatch.length) {
        oSelect.find('option.adm-dsg-tmpl-page-other').remove();
        oSelect.val(oMatch.val());
        return;
    }

    var oOther = oSelect.find('option.adm-dsg-tmpl-page-other');
    if(!oOther.length)
        oOther = $('<option class="adm-dsg-tmpl-page-other" value="" disabled></option>').text(oSelect.attr('data-other')).appendTo(oSelect);
    oOther.prop('selected', true);
};

/**
 * A redirect (a page that sends a signed-in member home, say) drops ?skin=...&preview=1, and the frame would show the
 * default template under another's name: reload that page in the previewed template, once per address.
 * @return true when the frame is being reloaded
 */
BxDolStudioDesigner.prototype.restoreTemplateInFrame = function(oViewer, oFrame) {
    var oUrl = null;
    try {
        oUrl = new URL(oFrame.contentWindow.location.href);
    }
    catch(e) {
        return false;
    }

    var sTemplate = $(oViewer).attr('data-template');
    if(oUrl.origin != window.location.origin || oUrl.searchParams.get('skin') == sTemplate)
        return false;

    oUrl.searchParams.set('skin', sTemplate);
    oUrl.searchParams.set('preview', '1');
    if($(oViewer).attr('data-restored') == oUrl.toString())
        return false; // the page drops the template again: show what it gives rather than loop

    $(oViewer).attr('data-restored', oUrl.toString());
    oFrame.contentWindow.location.replace(oUrl.toString());
    return true;
};

/**
 * Links followed in the frame keep the previewed template: ?skin=...&preview=1 lasts one page, it sets no cookie.
 */
BxDolStudioDesigner.prototype.keepTemplateInFrame = function(oViewer, oFrame) {
    var oDocument = null;
    try {
        oDocument = oFrame.contentDocument;
    }
    catch(e) {}
    if(!oDocument)
        return;

    oDocument.addEventListener('click', function(oEvent) {
        var oLink = oEvent.target && oEvent.target.closest ? oEvent.target.closest('a[href]') : null;
        if(!oLink || (oLink.target && oLink.target != '_self'))
            return;

        var oUrl = new URL(oLink.href, oDocument.baseURI);
        if(oUrl.origin != window.location.origin || !/^https?:$/.test(oUrl.protocol))
            return;

        oUrl.searchParams.set('skin', $(oViewer).attr('data-template'));
        oUrl.searchParams.set('preview', '1');
        oLink.href = oUrl.toString();
    }, true);
};

BxDolStudioDesigner.prototype.getTemplatePageUrl = function(oViewer) {
    var oUrl = new URL($(oViewer).attr('data-page') || $(oViewer).find('.adm-dsg-tmpl-page').val(), window.location.href);
    oUrl.searchParams.set('skin', $(oViewer).attr('data-template'));
    oUrl.searchParams.set('preview', '1');
    return oUrl.toString();
};

/**
 * Opens the chosen page in the frame, in the template being previewed.
 */
BxDolStudioDesigner.prototype.loadTemplatePage = function(oControl) {
    var oViewer = $(oControl).closest('.adm-dsg-tmpl-viewer');
    if($(oControl).is('.adm-dsg-tmpl-page') && $(oControl).val())
        oViewer.attr('data-page', $(oControl).val()); // a page chosen from the list
    var sUrl = this.getTemplatePageUrl(oViewer);

    oViewer.find('.adm-dsg-tmpl-frame').attr('src', sUrl);
    oViewer.find('.adm-dsg-tmpl-open').attr('href', sUrl);
};

/**
 * Reloads whatever page the frame is on now, which may be one reached by a link.
 */
BxDolStudioDesigner.prototype.reloadTemplatePage = function(oControl) {
    var oFrame = $(oControl).closest('.adm-dsg-tmpl-viewer').find('.adm-dsg-tmpl-frame').get(0);
    try {
        oFrame.contentWindow.location.reload();
    }
    catch(e) {
        this.loadTemplatePage(oControl);
    }
};

/**
 * Shows a template in the preview, on the page it is on: the template cards' Preview buttons.
 */
BxDolStudioDesigner.prototype.previewTemplate = function(oButton, sUri) {
    var oForm = $(oButton).parents('form:first');
    var oViewer = oForm.find('.adm-dsg-tmpl-viewer');

    oViewer.attr('data-template', sUri);
    oViewer.find('.adm-dsg-tmpl-viewer-title').text($(oButton).closest('.adm-dsg-tmpl-card').attr('data-title'));
    this.loadTemplatePage(oViewer.get(0)); // on the page the frame is on (data-page), not the one last chosen in the list

    oForm.find('.adm-dsg-tmpl-card [aria-pressed]').attr('aria-pressed', 'false');
    $(oButton).attr('aria-pressed', 'true');
};

/**
 * Full screen: the viewer moves into a modal dialog with its controls, and back when it closes. A moved frame reloads,
 * so it reopens the page it was on.
 */
BxDolStudioDesigner.prototype.openTemplateFullscreen = function(oButton, sDialog) {
    var $this = this;
    var oDialog = document.getElementById(sDialog);
    var oViewer = $(oButton).closest('.adm-dsg-tmpl-viewer').get(0);
    if(!oDialog || typeof(oDialog.showModal) != 'function' || !oViewer)
        return;

    var oFrame = $(oViewer).find('.adm-dsg-tmpl-frame');
    var fKeepPage = function() {
        try {
            oFrame.attr('src', oFrame.get(0).contentWindow.location.href);
        }
        catch(e) {}
    };

    var oMarker = document.createComment('');
    fKeepPage();
    oViewer.parentNode.insertBefore(oMarker, oViewer);
    oDialog.appendChild(oViewer);

    $(oDialog).one('close', function() {
        fKeepPage();
        oMarker.parentNode.replaceChild(oViewer, oMarker);
        $this.syncPreviewViewport(oViewer);
        oButton.focus();
    });

    oDialog.showModal();
    this.syncPreviewViewport(oViewer);
};

BxDolStudioDesigner.prototype.deleteIcon = function(sName, oButton) {
    var $this = this;

    bx_confirm($(oButton).attr('data-confirm'), function() {
        var oDate = new Date();
        var aParams = {_t: oDate.getTime()};
        aParams[$this.sParamPrefix + '_action'] = 'delete_icon';
        aParams[$this.sParamPrefix + '_value'] = sName;
        aParams['csrf_token'] = $(oButton).parents('form:first').find('input[name=csrf_token]').val();

        $.post(
            $this.sActionsUrl,
            aParams,
            function(oData) {
                if(oData.code != 0 && oData.message.length > 0) {
                    bx_alert(oData.message);
                    return;
                }

                // The preview now shows what replaces the icon: the default, or the other favicon.
                document.location.reload();
            },
            'json'
        );
    });
};

BxDolStudioDesigner.prototype.deleteCover = function(sType, oButton) {
    var $this = this;

    bx_confirm($(oButton).attr('data-confirm'), function() {
        var oDate = new Date();
        var aParams = {_t: oDate.getTime()};
        aParams[$this.sParamPrefix + '_action'] = 'delete_cover';
        aParams[$this.sParamPrefix + '_value'] = sType;
        aParams['csrf_token'] = $(oButton).parents('form:first').find('input[name=csrf_token]').val();

        $.post(
            $this.sActionsUrl,
            aParams,
            function(oData) {
                if(oData.code != 0 && oData.message.length > 0) {
                    bx_alert(oData.message);
                    return;
                }

                // The preview now shows the default cover.
                document.location.reload();
            },
            'json'
        );
    });
};

/**
 * Designer > Logo: a dark preview whose image hardly shows on the dark page (a dark logo that dark mode would show,
 * as uploaded for light mode) says so under it. Its opaque pixels are drawn on a canvas: when more than a third of
 * them are under 1.5:1 against the preview's background, the warning shows.
 */
BxDolStudioDesigner.prototype.checkLogoContrast = function() {
    var fLuminance = function(r, g, b) {
        var f = function(c) {
            c /= 255;
            return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
        };
        return 0.2126 * f(r) + 0.7152 * f(g) + 0.0722 * f(b);
    };

    var fCheck = function(oPreview, oImage) {
        var oStage = oPreview.find('.adm-dsg-lp-stage').get(0);
        var aBg = (getComputedStyle(oStage).backgroundColor.match(/\d+(\.\d+)?/g) || [24, 24, 27]).map(Number);
        var fBg = fLuminance(aBg[0], aBg[1], aBg[2]);

        var iW = 160, iH = Math.max(1, Math.round(160 * (oImage.naturalHeight || 1) / (oImage.naturalWidth || 1)));
        var oCanvas = document.createElement('canvas');
        oCanvas.width = iW;
        oCanvas.height = iH;
        var oCtx = oCanvas.getContext('2d', {willReadFrequently: true});

        var aData;
        try {
            oCtx.drawImage(oImage, 0, 0, iW, iH);
            aData = oCtx.getImageData(0, 0, iW, iH).data;
        }
        catch(e) {
            return; // an image from another site can't be read
        }

        var iOpaque = 0, iFaint = 0;
        for(var i = 0; i < aData.length; i += 4) {
            if(aData[i + 3] < 128)
                continue;

            iOpaque++;
            var fL = fLuminance(aData[i], aData[i + 1], aData[i + 2]);
            if((Math.max(fL, fBg) + 0.05) / (Math.min(fL, fBg) + 0.05) < 1.5)
                iFaint++;
        }

        if(iOpaque > 0 && iFaint / iOpaque > 0.33)
            oPreview.find('.adm-dsg-lp-warning').text(oPreview.parents('.adm-dsg-logo-previews:first').attr('data-low-contrast')).prop('hidden', false);
    };

    $('.adm-dsg-logo-previews .adm-dsg-logo-preview').each(function() {
        var oPreview = $(this);
        if(!oPreview.find('.adm-dsg-lp-stage').hasClass('adm-dsg-lp-dark'))
            return;

        var oImage = new Image();
        oImage.onload = function() {
            fCheck(oPreview, oImage);
        };

        var oImg = oPreview.find('.adm-dsg-lp-stage img').get(0);
        var oSvg = oPreview.find('.adm-dsg-lp-code svg').get(0);
        if(oImg)
            oImage.src = oImg.currentSrc || oImg.src;
        else if(oSvg) {
            // SVG code may paint with currentColor, the preview's text colour
            var oCopy = oSvg.cloneNode(true);
            oCopy.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
            oCopy.style.color = getComputedStyle(oSvg).color;
            oImage.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(new XMLSerializer().serializeToString(oCopy));
        }
    });
};

/**
 * Designer > Settings > Accent color: Studio takes the picked preset at once (its --bx-accent-* variables, which every
 * blue-* class reads), so the choice can be seen before it is saved. The select carries the presets in data-presets.
 */
BxDolStudioDesigner.prototype.previewAccent = function(oSelect) {
    var oPresets = {};
    try {
        oPresets = JSON.parse(oSelect.getAttribute('data-presets') || '{}');
    }
    catch(e) {
        return;
    }

    var oScale = oPresets[oSelect.value];
    if(!oScale)
        return;

    for(var sStep in oScale)
        document.documentElement.style.setProperty('--bx-accent-' + sStep, oScale[sStep]);
};

/**
 * Designer > Settings > Glass buttons (web): preset selection, slider readouts, reset, and live CSS preview.
 */
BxDolStudioDesigner.prototype._formatGlassValue = function(fValue, sUnit) {
    var sFormatted = String(Math.round(parseFloat(fValue) * 100) / 100);
    return sUnit ? (sFormatted + ' ' + sUnit) : sFormatted;
};

BxDolStudioDesigner.prototype._syncGlassPreview = function(oRoot) {
    if(!oRoot)
        return;

    var oSelect = oRoot.querySelector('select[name="sys_design_glass_web_preset"]');
    var bStandard = oSelect && oSelect.value === 'standard';
    oRoot.classList.toggle('adm-dsg-glass-disabled', !!bStandard);

    var aRanges = oRoot.querySelectorAll('input[type="range"][data-glass-key]');
    for(var i = 0; i < aRanges.length; i++) {
        var oInput = aRanges[i];
        var sKey = oInput.getAttribute('data-glass-key');
        var sUnit = oInput.getAttribute('data-glass-unit') || '';
        var sVal = oInput.value;
        var oValEl = oRoot.querySelector('[data-glass-value="' + sKey + '"]');
        if(oValEl)
            oValEl.textContent = this._formatGlassValue(sVal, sUnit);

        if(sKey === 'blur')
            oRoot.style.setProperty('--dsg-glass-blur', sVal + 'px');
        else if(sKey === 'tint')
            oRoot.style.setProperty('--dsg-glass-tint', sVal);
        else if(sKey === 'highlight')
            oRoot.style.setProperty('--dsg-glass-highlight', sVal);
        else if(sKey === 'border')
            oRoot.style.setProperty('--dsg-glass-border', sVal);
        else if(sKey === 'shadow')
            oRoot.style.setProperty('--dsg-glass-shadow', sVal);
        else if(sKey === 'shadow_softness')
            oRoot.style.setProperty('--dsg-glass-softness', sVal);
    }
};

BxDolStudioDesigner.prototype.applyGlassPreset = function(oSelect) {
    var oRoot = oSelect ? oSelect.closest('.adm-dsg-glass') : null;
    if(!oRoot)
        return;

    var oPresets = {};
    try {
        oPresets = JSON.parse(oRoot.getAttribute('data-presets') || '{}');
    }
    catch(e) {
        return;
    }

    var oPreset = oPresets[oSelect.value];
    if(oPreset) {
        var aRanges = oRoot.querySelectorAll('input[type="range"][data-glass-key]');
        for(var i = 0; i < aRanges.length; i++) {
            var sKey = aRanges[i].getAttribute('data-glass-key');
            if(oPreset[sKey] !== undefined)
                aRanges[i].value = String(oPreset[sKey]);
        }
    }

    this._syncGlassPreview(oRoot);
};

BxDolStudioDesigner.prototype.updateGlassSlider = function(oInput) {
    var oRoot = oInput ? oInput.closest('.adm-dsg-glass') : null;
    if(!oRoot)
        return;

    this._syncGlassPreview(oRoot);
};

BxDolStudioDesigner.prototype.resetGlassSettings = function(oButton) {
    var oRoot = oButton ? oButton.closest('.adm-dsg-glass') : null;
    if(!oRoot)
        return;

    var oSelect = oRoot.querySelector('select[name="sys_design_glass_web_preset"]');
    var sDefault = oRoot.getAttribute('data-default-preset') || 'standard';
    if(oSelect) {
        oSelect.value = sDefault;
        this.applyGlassPreset(oSelect);
    }
};
/** @} */
