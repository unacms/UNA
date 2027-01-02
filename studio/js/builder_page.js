/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaStudio UNA Studio
 * @{
 */
function BxDolStudioBuilderPage(oOptions) {
    this.sActionUrl = oOptions.sActionUrl;
    this.sPageUrl = oOptions.sPageUrl;
    this.sObjName = oOptions.sObjName == undefined ? 'oBxDolStudioBuilderPage' : oOptions.sObjName;
    this.sType = oOptions.sType == undefined ? '' : oOptions.sType;
    this.sPage = oOptions.sPage == undefined ? '' : oOptions.sPage;
    this.sAnimationEffect = oOptions.sAnimationEffect == undefined ? 'fade' : oOptions.sAnimationEffect;
    this.iAnimationSpeed = oOptions.iAnimationSpeed == undefined ? 'slow' : oOptions.iAnimationSpeed;
    this.oHtmlIds = oOptions.oHtmlIds == undefined ? {} : oOptions.oHtmlIds;
    this.oLanguages = oOptions.oLanguages == undefined ? {} : oOptions.oLanguages;

    this.aSortingConf = {
    	parent: '.adm-bp-cell-cnt',
    	parent_prefix: 'adm-bpc-',
        item: '.adm-bp-block',
        placeholder: 'adm-bp-block adm-bp-block-empty'
    };

    $('div.bx-std-pt-bp-types select').select2({
        templateSelection: d => d.text
    });

    $('div.bx-std-pt-bp-pages select').select2({
        templateResult: this.formatItemPage,
        templateSelection: d => d.text
    });

    var $this = this;
    $(document).ready(function() {
        $this.initSorting();
    });
}

/**
 * Blocks are dragged between the layout's cells by their icons.
 */
BxDolStudioBuilderPage.prototype.initSorting = function() {
    var $this = this;

    $($this.aSortingConf.parent).sortable({
        handle: $($this.aSortingConf.item + ' .adm-bpb-drag-handle'),
        items: $this.aSortingConf.item, 
        placeholder: $this.aSortingConf.placeholder,
        connectWith: $this.aSortingConf.parent,
        start: function(oEvent, oUi) {
            oUi.item.addClass('adm-bp-block-dragging').width(300);

            bx_sound('select'); // picked up
        },
        stop: function(oEvent, oUi) {
            oUi.item.removeClass('adm-bp-block-dragging');

            bx_sound('tap', {emphasis: 'strong'}); // dropped
            $this.reorder(oUi.item);
        }
    });
};

/**
 * Show the page's layout as the server sent it after blocks were added or edited, without reloading the page.
 */
BxDolStudioBuilderPage.prototype.updateLayout = function(oData) {
    var oContent = $(this.aSortingConf.parent + ':first').parents('.bx-std-block-content:first');
    if(!oData || typeof(oData.layout) != 'string' || oContent.length == 0) {
        window.location.href = this.parsePageUrl({page: this.sPage});
        return;
    }

    oContent.html(oData.layout);
    this.initSorting();
    oContent.bxProcessHtml();
};

BxDolStudioBuilderPage.prototype.formatItemPage = function(oItem) {
    if(!oItem.id) 
        return oItem.text;

    const sUrl = $(oItem.element).data('url');
    const iBlocks = $(oItem.element).data('blocks');
    const sBlocks = parseInt(iBlocks) >= 0 ? iBlocks : _t('_sys_not_available');

    return $(`
    <div class="adm-bp-page">
        <div>
            <div class="adm-bpp-ttl">${oItem.text}</div>
            <div class="adm-bpp-inf bx-def-font-meta">${sUrl || ''}</div>
        </div>
        <div class="adm-bpp-cnt">${sBlocks}</div>
    </div>
    `);
};

/**
 * Main page methods.
 */
BxDolStudioBuilderPage.prototype.onChangeType = function(oSelect) {
    document.location.href = this.parsePageUrl({type: $(oSelect).val()});
};

BxDolStudioBuilderPage.prototype.onChangePage = function(oSelect) {
    document.location.href = this.parsePageUrl({page: $(oSelect).val()});
};

BxDolStudioBuilderPage.prototype.getUri = function(oElement) {
    var mixedParams = {};

    var sUri = $('#' + this.oHtmlIds['uri_field_id']).val();
    if(sUri.length > 0)
        mixedParams['uri'] = sUri;
    else {
        var bGot = false;

        $.each(this.oLanguages, function(sKey, sValue) {
            mixedParams[sKey] = $('#bx-form-input-title-' + sKey).val();
            if(mixedParams[sKey].length > 0)
                bGot = true;
        });

        if(!bGot)
            return;
    }

    bx_loading(this.oHtmlIds['add_popup_id'], true);

    this.performAction('uri_get', mixedParams);
};

BxDolStudioBuilderPage.prototype.onGetUri = function(oData) {
    bx_loading(this.oHtmlIds['add_popup_id'], false);

    $('#' + this.oHtmlIds['uri_field_id']).val(oData.uri);
    $('#' + this.oHtmlIds['url_field_id']).val(oData.url);
};

BxDolStudioBuilderPage.prototype.onCreatePage = function(sType, sPage) {
    window.location.href = this.parsePageUrl({type: sType, page: sPage});
};

BxDolStudioBuilderPage.prototype.deletePage = function() {
    var $this = this;

    bx_confirm(aDolLang['_adm_bp_wrn_page_delete'], function() {
        $this.performAction('page_delete');
    });
};

BxDolStudioBuilderPage.prototype.reorder = function(oDraggable) {
    var $this = this;
    var oDate = new Date();

    var aParams = new Array();
    $(this.aSortingConf.parent).each(function(iIndex, oElement){
        var sId = $(oElement).attr('id');
        aParams.push($('#' + sId).sortable('serialize', {key: 'bp_items_' + sId.replace($this.aSortingConf.parent_prefix, '') + '[]'}));
    });

    $.post(
        this.sActionUrl + (this.sActionUrl.indexOf('?') == -1 ? '?' : '&') + aParams.join('&'),
        {
            bp_action: 'reorder',
            bp_page: $this.sPage,
            csrf_token: sStudioCsrfToken,
            _t:oDate.getTime()
        },
        function(oData) {
            if(oData.code != 0) {
                bx_sound('error');
                bx_alert(oData.message);
                return;
            }
        },
        'json'
    );

    return true;
};

/**
 * "Add Block" popup methods. 
 */
BxDolStudioBuilderPage.prototype.onChangeModule = function(sName, oLink) {
    var $this = this;
    var oDate = new Date();

    var sClass = 'bx-menu-tab-active';
    $(oLink).parents('.bx-std-pmen-item:first').addClass(sClass).siblings('.bx-std-pmen-item').removeClass(sClass);

    var sId = '#' + $this.oHtmlIds['block_list_id'] + sName;
    if($(sId).length != 0) {
        $('#' + this.oHtmlIds['block_lists_id'] + ' > div:visible').bx_anim('hide', this.sAnimationEffect, 0, function() {
            $(sId).show();
        });

        return;
    }

    bx_loading(this.oHtmlIds['create_block_popup_id'], true);

    $.post(
        this.sActionUrl,
        {
            bp_action: 'block_list',
            bp_module: sName,
            _t:oDate.getTime()
        },
        function(oData) {
            bx_loading($this.oHtmlIds['create_block_popup_id'], false);

            $('#' + $this.oHtmlIds['block_lists_id'] + ' > div:visible').bx_anim('hide', $this.sAnimationEffect, 0, function() {
                $(this).parent().append(oData.content).bxProcessHtml();
            });
        },
        'json'
    );
};

BxDolStudioBuilderPage.prototype.onSelectBlock = function(oCheckbox) {
    var iCounter = parseInt($('#adm-bp-cbf-counter').html());
    iCounter += $(oCheckbox).prop('checked') ? 1 : -1;

    $('#adm-bp-cbf-counter').html(iCounter);
};

BxDolStudioBuilderPage.prototype.onCreateBlock = function(oData) {
    $('#' + this.oHtmlIds['create_block_popup_id']).remove();

    this.updateLayout(oData);
};

BxDolStudioBuilderPage.prototype.onChangeVisibleFor = function(oSelect) {
    $(oSelect).parents('form:first').find('#bx-form-element-visible_for_levels').bx_anim($(oSelect).val() == 'all' ? 'hide' : 'show', this.sAnimationEffect, this.iAnimationSpeed);
};

BxDolStudioBuilderPage.prototype.onChangeDesignbox = function(oSelect) {
    // Only a Block Layout with a title or with padding has a size for it.
    var oForm = $(oSelect).parents('form:first');
    var sValue = $(oSelect).val();
    ['title', 'padding'].forEach((sPart) => {
        var aWith = ($(oSelect).attr('data-' + sPart) || '').split(',');
        oForm.find('#bx-form-element-' + sPart + '_size').bx_anim(aWith.includes(sValue) ? 'show' : 'hide', this.sAnimationEffect, this.iAnimationSpeed);
    });
};

BxDolStudioBuilderPage.prototype.onEditBlockBeforeShow = function(oPopup) {
    var oTextarea = $(oPopup).find("textarea.bx-form-input-textarea-codemirror[name = 'content']");
    if(oTextarea.length > 0)
        CodeMirror.fromTextArea(oTextarea.get(0), {
            lineNumbers: true,
            mode: "htmlmixed",
            htmlMode: true,
            matchBrackets: true
        }).on('blur', function(oEditor) {
            oEditor.save();
        });
};

BxDolStudioBuilderPage.prototype.onEditBlock = function(oData) {
    if ('undefined' !== typeof(bx_editor_remove_all))
        bx_editor_remove_all($('#' + this.oHtmlIds['edit_block_popup_id']));

    $('#' + this.oHtmlIds['edit_block_popup_id']).remove();

    this.updateLayout(oData);
};

BxDolStudioBuilderPage.prototype.onEditBlockCancel = function(oButton) {
    if ('undefined' !== typeof(bx_editor_remove_all))
        bx_editor_remove_all($(oButton).parents('form:first'));

    $('.bx-popup-applied:visible').dolPopupHide();
};

BxDolStudioBuilderPage.prototype.deleteBlock = function(iId) {
    var $this = this;

    bx_confirm(aDolLang['_adm_bp_wrn_page_block_delete'], function() {
        bx_loading($this.oHtmlIds['edit_block_popup_id'], true);
        $this.performAction('block_delete', {id:iId});
    });
};

BxDolStudioBuilderPage.prototype.onDeleteBlock = function(iId, oData) {
    bx_sound('close', {emphasis: 'strong'}); // a confirmed delete

    bx_loading(this.oHtmlIds['edit_block_popup_id'], false);
    $('.bx-popup-applied:visible').dolPopupHide();

    $('#' + this.oHtmlIds['block_id'] + iId).bx_anim('hide', this.sAnimationEffect, this.iAnimationSpeed, function() {
            $(this).remove();
    });
};

/**
 * A block's switches in the layout: on the site (active) and in the apps (active_api). Each saves when it is turned.
 */
BxDolStudioBuilderPage.prototype.switchBlock = function(oInput, iId, sField) {
    var oDate = new Date();

    $.post(
        this.sActionUrl,
        {
            bp_action: 'block_switch',
            bp_type: this.sType,
            bp_page: this.sPage,
            id: iId,
            field: sField,
            checked: oInput.checked ? 1 : 0,
            csrf_token: sStudioCsrfToken,
            _t: oDate.getTime()
        },
        function(oData) {
            processJsonData(oData);
        },
        'json'
    );
};

/**
 * Show the block's state as saved: both switches, and the block greyed out only when it is off on the site and in the apps.
 */
BxDolStudioBuilderPage.prototype.onSwitchBlock = function(iId, oData) {
    var oBlock = $('#' + this.oHtmlIds['block_id'] + iId);

    $.each(['active', 'active_api'], function(iIndex, sField) {
        var bOn = parseInt(oData[sField]) != 0;
        var oSwitcher = oBlock.find('input[name="bp_block_' + sField + '_' + iId + '"]').prop('checked', bOn).parents('.bx-switcher-cont:first');
        oSwitcher.toggleClass('on', bOn).toggleClass('off', !bOn).find('[role="switch"]').attr('aria-checked', bOn ? 'true' : 'false');
    });

    oBlock.toggleClass('adm-bpb-inactive', parseInt(oData.active) == 0 && parseInt(oData.active_api) == 0);
};

/**
 * "Settings" popup methods.
 */
BxDolStudioBuilderPage.prototype.onChangeSettingGroup = function(sName, oLink) {
    var $this = this;

    bx_sound('select');

    var sClass = 'bx-menu-tab-active';
    $(oLink).parents('.bx-std-pmen-item:first').addClass(sClass).siblings('.bx-std-pmen-item').removeClass(sClass);

    $('#' + this.oHtmlIds['settings_groups_id'] + ' > div:visible').bx_anim('hide', this.sAnimationEffect, 0, function() {
        const group = $('#' + $this.oHtmlIds['settings_group_id'] + sName);
        if (sName === 'layout' && group.length)
            $this.initRows(group[0]);
        group.show(function() {
            $(this).find('.CodeMirror').each(function() {
                this.CodeMirror.refresh();
            });
        });
    });
};

/**
 * Cover and Title tabs: "Same as section" shows what the section gives, any other choice the page's own settings.
 */
BxDolStudioBuilderPage.prototype.onChangeSameAsSection = function(oSelect) {
    var sGroup = $(oSelect).attr('name') == 'cover' ? 'cover' : 'title';
    var bSame = $(oSelect).val() == 'section';

    var oForm = $(oSelect).parents('form:first');
    oForm.find('.adm-bp-section-same-' + sGroup).toggle(bSame);
    oForm.find('.adm-bp-section-own-' + sGroup).toggle(!bSame);
};

BxDolStudioBuilderPage.prototype.editSection = function() {
    this.performAction('section_edit');
};

BxDolStudioBuilderPage.prototype.onChangeSectionTitle = function(oSelect) {
    $(oSelect).parents('form:first').find('.adm-bp-section-title-own').toggle($(oSelect).val() != 'cover');
};

BxDolStudioBuilderPage.prototype.onEditSection = function(oData) {
    // The page's settings again, with what the section now gives.
    this.performAction('page_edit');
};

BxDolStudioBuilderPage.prototype.onEditSectionCancel = function(oButton) {
    $(oButton).parents('.bx-popup-applied:visible:first').dolPopupHide({
        onHide: function(oPopup) {
            $(oPopup).remove();
        }
    });
};

// The layout picker is part of either the new page form or the edit form.
BxDolStudioBuilderPage.prototype.initRows = function(group) {
    const editor = group.querySelector('.adm-bp-rows');
    if (!editor || editor.dataset.ready)
        return;

    const list = editor.querySelector('.adm-bp-rows-list');
    const toggle = editor.querySelector('.adm-bp-custom');
    const add = editor.querySelector('.adm-bp-row-add');
    const saved = group.querySelector('[name="layout_rows"]');
    const refresh = () => {
        const custom = toggle.checked;
        editor.querySelector('.adm-bp-rows-editor').hidden = !custom;
        group.querySelectorAll('.adm-bp-layout').forEach(item => {
            item.classList.toggle('adm-bp-layout-active', !custom && item.id === this.oHtmlIds.layout_id + group.querySelector('[name="layout_id"]').value);
        });
        let cell = 0;
        const rows = Array.from(list.children, row => {
            const field = row.querySelector('.adm-bp-weights');
            field.disabled = !custom;
            const valid = field.value && new RegExp('^' + field.dataset.pattern + '$').test(field.value);
            field.setAttribute('aria-invalid', String(!valid));
            const full = row.querySelector('.adm-bp-edge').checked;
            const count = row.querySelector('.adm-bp-count');
            count.disabled = !custom;
            const preview = row.querySelector('.adm-bp-row-preview');
            preview.replaceChildren();
            preview.classList.toggle('px-4', !full);
            row.querySelector('.adm-bp-row-remove').disabled = list.children.length === 1;
            if (!valid)
                return '?';

            const weights = field.value.split(':');
            count.value = weights.length;
            preview.style.gridTemplateColumns = weights.map(n => 'minmax(0,' + n + 'fr)').join(' ');
            for (let i = 0; i < weights.length; i++) {
                const column = document.createElement('span');
                column.textContent = String(++cell);
                preview.append(column);
            }
            return (full ? '!' : '') + field.value;
        });
        add.disabled = rows.length >= Number(editor.dataset.maxRows);
        saved.value = custom ? rows.join(';') : '';
    };

    editor.addEventListener('input', event => {
        if (event.target.matches('.adm-bp-count')) {
            const field = event.target.closest('.adm-bp-row').querySelector('.adm-bp-weights');
            field.value = Array(Number(event.target.value)).fill(1).join(':');
        }
        refresh();
    });
    editor.addEventListener('click', event => {
        if (event.target.closest('.adm-bp-row-add') && !add.disabled) {
            const row = list.firstElementChild.cloneNode(true);
            row.querySelector('.adm-bp-weights').value = '1';
            row.querySelector('.adm-bp-edge').checked = false;
            list.append(row);
            refresh();
            row.querySelector('.adm-bp-weights').select();
        } else if (event.target.closest('.adm-bp-row-remove') && list.children.length > 1) {
            event.target.closest('.adm-bp-row').remove();
            refresh();
            add.focus();
        }
    });
    editor.dataset.ready = '1';
    refresh();
};

BxDolStudioBuilderPage.prototype.onChangeLayout = function(iId, oLink) {
    bx_sound('select');

    $('#' + this.oHtmlIds['settings_group_id'] + 'layout > .adm-bp-layout-active').removeClass('adm-bp-layout-active');
    $('#' + this.oHtmlIds['layout_id'] + iId).addClass('adm-bp-layout-active');
    const group = oLink.closest('.adm-bp-settings');
    group.querySelector('[name="layout_id"]').value = iId;
    group.querySelector('[name="layout_rows"]').value = '';
    const toggle = group.querySelector('.adm-bp-custom');
    toggle.checked = false;
    toggle.dispatchEvent(new Event('input', { bubbles: true }));
};

BxDolStudioBuilderPage.prototype.onSaveSettingsLayout = function() {
    window.location.href = this.parsePageUrl({page: this.sPage});
};

BxDolStudioBuilderPage.prototype.onCloseSettings = function() {
    $('.bx-popup-applied:visible').dolPopupHide({
        onHide: function(oPopup) {
            $(oPopup).remove();
        }
    });
};

/**
 * General methods.
 */
BxDolStudioBuilderPage.prototype.performAction = function(sAction, aParams) {
    var $this = this;
    var oDate = new Date();

    if(aParams == undefined)
        aParams = {};

    aParams.bp_action = sAction;
    aParams.bp_type = $this.sType;
    aParams.bp_page = $this.sPage;
    aParams.csrf_token = sStudioCsrfToken;
    aParams._t = oDate.getTime();

    if($('.bx-loading-ajax:visible').length == 0)
        bx_loading('bx-std-page-columns', true);

    $.post(
        this.sActionUrl,
        aParams,
        function(oData) {
            oBxDolStudioPage.processJson(oData);
        },
        'json'
    );
};

BxDolStudioBuilderPage.prototype.parsePageUrl = function(aParams) {
    var sType = aParams.type != undefined ? aParams.type : this.sType;
    var sPage = aParams.page != undefined ? aParams.page : '';

    return this.sPageUrl.replace('{0}', sType).replace('{1}', sPage);
};

BxDolStudioBuilderPage.prototype.changeDimension = function(oText) {
    var oText = $(oText);
    var sKey = oText.attr('name');
    var iValue = parseInt(oText.val());
    if(!iValue || iValue <= 0)
        return;

    var oUrl = oText.parents('.bx-uploader-ghost:first').find('.bx-ug-url');
    var aUrl = oUrl.val().split('?');
    var aPairs = aUrl[1].split('&');

    var aParams = {};
    var bUpdated = false;
    for(var i in aPairs) {
        var aPair = aPairs[i].split('=');

        aParams[aPair[0]] = aPair[1];
        if(aPair[0] == sKey) {
            aParams[aPair[0]] = iValue;
            bUpdated = true;
        }
    }

    if(!bUpdated)
        aParams[sKey] = iValue;

    oUrl.val(bx_append_url_params(aUrl[0], aParams));
};

BxDolStudioBuilderPage.prototype.deleteGhost = function(iFileId, sFileUrl, sFileIcon, aEditors, oUploaderInstance) {
    bx_editor_remove_img(aEditors, ['img[src="' + sFileIcon + '"]', 'img[src="' + sFileUrl + '"]', '#bx-base-text-img-' + iFileId, '#bx-base-text-icon-' + iFileId]);

    oUploaderInstance.deleteGhost(iFileId);
};

BxDolStudioBuilderPage.prototype.insertIntoPost = function(oButton, iFileId, sEditorId) {
    var sFileUrl = $(oButton).parents('.bx-uploader-ghost:first').find('.bx-ug-url').val();

    bx_editor_insert_img (sEditorId, 'bx-base-text-img-' + iFileId, sFileUrl, 'bx-base-text-img');
};

/** @} */
