/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

function BxDolPrivacy(oOptions) {
    this.BX_DOL_PG_FRIENDS_SELECTED = 6;
    this.BX_DOL_PG_RELATIONS_SELECTED = 8;

    this._sObject = oOptions.sObject;
    this._sObjName = oOptions.sObjName == undefined ? 'oBxDolPrivacy' : oOptions.sObjName;

    this._sRootUrl = oOptions.sRootUrl == undefined ? sUrlRoot : oOptions.sRootUrl;
    this._sActionsUri = 'privacy.php';
    this._sActionsUrl = this._sRootUrl + this._sActionsUri; // actions url address

    this._aGroupSettings = oOptions.aGroupSettings == undefined ? {} : oOptions.aGroupSettings;

    this._sAnimationEffect = oOptions.sAnimationEffect == undefined ? 'fade' : oOptions.sAnimationEffect;
    this._iAnimationSpeed = oOptions.iAnimationSpeed == undefined ? 'slow' : oOptions.iAnimationSpeed;
    this._aHtmlIds = oOptions.aHtmlIds == undefined ? {} : oOptions.aHtmlIds;

    this._iProfileId = 0;
    this._iContentId = 0;
}

BxDolPrivacy.prototype.loadGroupCustom = function(aParams)
{
    var $this = this;

    aParams = aParams || {};
    if(aParams && aParams.iProfileId != undefined)
        this._iProfileId = parseInt(aParams.iProfileId);

    if(aParams && aParams.iContentId != undefined)
        this._iContentId = parseInt(aParams.iContentId);

    if(aParams && aParams.aHtmlIds != undefined)
        this._aHtmlIds = $.extend({}, this._aHtmlIds, aParams.aHtmlIds);

    $(document).ready(function() {
        var oElement = $this._getSelectGroupElement();

        var iGroupId = 0;
        if(aParams && aParams.iGroupId != undefined)
            iGroupId = parseInt(aParams.iGroupId);

        if(!iGroupId && oElement && oElement.length > 0)
            iGroupId = parseInt($(oElement).val());

        if(!iGroupId || !$this._aGroupSettings[iGroupId])
            return;

        var oData = $.extend({}, $this._getDefaultParams(), {
            action: 'load_group_custom',
            profile_id: this._iProfileId,
            content_id: this._iContentId,
            group_id: iGroupId
        });

        $this._loadingInFormElement(oElement, true);

        $.get(
            $this._sActionsUrl, 
            oData,
            function(oData) {
                $this._loadingInFormElement(oElement, false);

                processJsonData(oData);
            }, 
            'json'
        );
    });
};

/** Keep the form's own select as the source of truth, including on cancel and load failure. */
BxDolPrivacy.prototype.chooseContext = function(trigger)
{
    const picker = trigger.closest('.sys-privacy-contexts');
    const select = picker.parentElement.querySelector('select.sys-privacy-group');
    if (!select || select.matches(':disabled'))
        return;

    const dialog = picker.querySelector('dialog');
    const search = dialog.querySelector('input');
    const results = dialog.querySelector('[data-results]');
    const status = dialog.querySelector('output');
    const more = dialog.querySelector('[data-more]');
    const size = Number(picker.dataset.pageSize);
    const title = trigger.querySelector('span').textContent;
    const items = new Map();
    let offset = 0, limit = size, hasMore = true, request, timer;

    const choose = (id, label) => {
        let option = Array.from(select.options).find(item => item.value === id);
        if (!option) {
            option = new Option(label, id);
            select.add(option);
        }
        select.value = id;
        dialog.close();
        select.dispatchEvent(new Event('change', {bubbles: true}));
    };

    const render = (fetchPage = false) => {
        const query = search.value.trim().toLocaleLowerCase();
        let matches = 0;
        results.replaceChildren();
        for (const [id, label] of items) {
            if (!label.toLocaleLowerCase().includes(query))
                continue;
            if (++matches > limit)
                break;

            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'bx-btn';
            button.textContent = label;
            button.setAttribute('aria-pressed', String(select.value === id));
            button.onclick = () => choose(id, label);
            results.append(button);
        }

        more.hidden = !hasMore && matches <= limit;
        if (!request)
            status.textContent = matches || hasMore ? '' : status.dataset.empty;
        // One page per interaction even if every candidate was filtered out.
        if (fetchPage && hasMore && matches < limit && !request)
            load();
    };

    const load = () => {
        more.disabled = true;
        status.textContent = status.dataset.loading;
        request = $.getJSON(this._sActionsUrl, {
            action: 'context_page', object: this._sObject, display: picker.dataset.display,
            module: trigger.dataset.module, offset
        }).done(page => {
            request = null;
            more.disabled = false;
            if (!Array.isArray(page?.items) || typeof page.more !== 'boolean') {
                status.textContent = status.dataset.error;
                return;
            }
            offset += size;
            hasMore = page.more;
            for (const item of page.items)
                items.set(String(item.key), item.value);
            render();
        }).fail((xhr, reason) => {
            request = null;
            more.disabled = false;
            if (reason !== 'abort')
                status.textContent = status.dataset.error;
        });
    };

    dialog.querySelector('strong').textContent = title;
    dialog.setAttribute('aria-label', title);
    dialog.querySelector('[data-close]').onclick = () => dialog.close();
    dialog.onclose = () => {
        clearTimeout(timer);
        request?.abort();
        results.replaceChildren();
    };
    more.onclick = () => {
        limit += size;
        render(true);
    };
    search.value = '';
    search.onkeydown = event => {
        if (event.key === 'Enter')
            event.preventDefault();
    };
    search.oninput = () => {
        clearTimeout(timer);
        limit = size;
        timer = setTimeout(() => render(true), 200);
    };
    dialog.showModal();
    search.focus();
    render(true);
};

BxDolPrivacy.prototype.selectGroup = function(oElement)
{
    $('#' + this._aHtmlIds['group_custom_element']).remove();

    var iGroupId = parseInt($(oElement).val());
    if(!this._aGroupSettings[iGroupId] || !this._aGroupSettings[iGroupId]['js_method_create_group'])
        return;

    var sMethodCreateGroup = 'selectMembers';
    if(this._aGroupSettings[iGroupId]['js_method_create_group'])
        sMethodCreateGroup = this._aGroupSettings[iGroupId]['js_method_create_group'];

    this[sMethodCreateGroup](oElement, iGroupId);
};

BxDolPrivacy.prototype.onSelectGroup = function(oData)
{
    var oElement = this._getSelectGroupElement();

    if(oData && oData.content != undefined && oElement.length > 0)
        oElement.after(oData.content);
};

BxDolPrivacy.prototype.editGroup = function(oElement)
{
    var iGroupId = parseInt($(oElement).parents('.bx-form-element:first').find('.sys-privacy-group').val());

    var sMethodCreateGroup = 'selectMembers';
    if(this._aGroupSettings[iGroupId]['js_method_create_group'])
        sMethodCreateGroup = this._aGroupSettings[iGroupId]['js_method_create_group'];

    this[sMethodCreateGroup](oElement, iGroupId, {
        popup_only: 1
    });
};

BxDolPrivacy.prototype.selectMembers = function(oElement, iGroupId, aParams)
{
    var $this = this;
    var oData = $.extend({}, $this._getDefaultParams(), {action: 'select_members', group_id: iGroupId}, (aParams || {}));

    this._loadingInFormElement(oElement, true);

    $.get(
        this._sActionsUrl, 
        oData,
        function(oData) {
            $this._loadingInFormElement(oElement, false);

            processJsonData(oData);
        }, 
        'json'
    );
};

BxDolPrivacy.prototype.onSelectUsers = function(oData)
{
    $('#' + this._aHtmlIds['group_custom_element']).remove();

    this.onSelectGroup(oData);
};

BxDolPrivacy.prototype.selectMemberships = function(oElement, iGroupId, aParams)
{
    var $this = this;
    var oData = $.extend({}, $this._getDefaultParams(), {action: 'select_memberships', group_id: iGroupId}, (aParams || {}));

    this._loadingInFormElement(oElement, true);

    $.get(
        this._sActionsUrl, 
        oData,
        function(oData) {
            $this._loadingInFormElement(oElement, false);

            processJsonData(oData);
        }, 
        'json'
    );
};

BxDolPrivacy.prototype.onSelectMemberships = function(oData)
{
    $('#' + this._aHtmlIds['group_custom_element']).remove();

    this.onSelectGroup(oData);
};

BxDolPrivacy.prototype._loading = function(e, bShow)
{
    var oParent = $(e).length ? $(e) : $('body'); 
    bx_loading(oParent, bShow);
};

BxDolPrivacy.prototype._loadingInBlock = function(e, bShow)
{
    var oParent = $(e).length ? $(e).parents('.bx-db-content:first') : $('body'); 
    bx_loading(oParent, bShow);
};

BxDolPrivacy.prototype._loadingInFormElement = function(e, bShow)
{
    var oParent = $(e).length ? $(e).parents('.bx-form-element:first') : $('body'); 
    bx_loading(oParent, bShow);
};

BxDolPrivacy.prototype._getSelectGroupElement = function()
{
    return $('#' + this._aHtmlIds['form'] + ' #' + this._aHtmlIds['group_element'] + ' .sys-privacy-group');
};

BxDolPrivacy.prototype._getDefaultParams = function() 
{
    var oDate = new Date();
    return {
        profile_id: this._iProfileId,
        content_id: this._iContentId,
        object: this._sObject,
        _t: oDate.getTime()
    };
};

/** @} */
