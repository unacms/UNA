/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Events Events
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Event intervals sub-form
 */
function BxDolEventsIntervals (options) {

    this.init(options);
};

BxDolEventsIntervals.prototype.init = function (options) {

    this._sUniqId = options.uniq_id;
    this._iNext = 0;
    this._aSubmitted = options.submitted || [];

    this._sJsInstanceName = options.js_instance_name;

    this._sResultContainerId = 'bx-form-input-reoccurring-intervals-forms-' + this._sUniqId;

    this._sTemplateGhost = options.template_ghost;
    this._sTemplateErrorGhosts = options.template_error ? options.template_error : '<div class="bx-informer-msg-error bx-def-padding-sec bx-def-round-corners bx-def-margin-sec-top">{error}</div>';

    this._iContentId = undefined == options.content_id || '' == options.content_id ? '' : parseInt(options.content_id);
};

BxDolEventsIntervals.prototype._getUrlWithStandardParams = function () {
    return sUrlRoot + 'modules/?r=events/intervals&uid=' + this._sUniqId;
};

BxDolEventsIntervals.prototype.getCurrentIntervalsCount = function () {
    return $('#' + this._sResultContainerId + ' .bx-events-interval-ghost').length;
};

BxDolEventsIntervals.prototype.addEmptyGhost = function () {
    this._addInterval({});
};

BxDolEventsIntervals.prototype._addInterval = function (values) {
    var id = parseInt(values.interval_id, 10) || 0;
    // Unsaved rules need distinct keys when mixed with existing rows on a failed submit.
    var key = id || --this._iNext;
    var html = this._sTemplateGhost.replace(/{js_instance_name}/g, this._sJsInstanceName)
        .replace(/{interval_id}/g, id).replace(/{file_id}/g, key).replace(/{repeat_\w+}/g, '');
    var row = $(html).attr('id', this._sResultContainerId + '-' + key);
    row.find('select, input[name="repeat_stop[]"]').each(function () {
        var name = this.name.replace(/\[\]$/, '');
        if (values[name] === undefined || values[name] === '')
            return;

        // UNA renders the wildcard (0) as an empty option. A select without a
        // selection is omitted on submit and shifts every later rule one slot.
        $(this).val(values[name]);
        if (this.tagName === 'SELECT' && this.selectedIndex < 0)
            this.selectedIndex = 0;
    });
    var preset = row.find('select[name="repeat_preset[]"]');
    var fields = row.find('select').not(preset).closest('.bx-form-element');
    preset.on('change', function () {
        fields.toggle(!this.value || this.value === 'custom');
    }).trigger('change');

    $('#' + this._sResultContainerId).append(row);
    row.addWebForms();
};

BxDolEventsIntervals.prototype.restoreGhosts = function () {
    var self = this;
    if (this._aSubmitted.length) {
        this._aSubmitted.forEach(function (row) { self._addInterval(row); });
        return;
    }
    if (!this._iContentId)
        return;

    var url = this._getUrlWithStandardParams() + '&f=json&a=restore&c=' + this._iContentId;
    bx_loading(this._sResultContainerId, true);
    $.getJSON(url, function (rows) {
        $.each(rows, function (_, row) { self._addInterval(row); });
    }).always(function () { bx_loading(self._sResultContainerId, false); });
};

BxDolEventsIntervals.prototype.deleteGhost = function (e, iIntervalId) {

    if (0 == parseInt(iIntervalId)) {
        $(e).parents().filter('.bx-events-interval-ghost').slideUp(function () {
            $(this).remove();
        });
    }
    else {

        var sUrl = this._getUrlWithStandardParams() + '&a=delete&id=' + iIntervalId;
        var $this = this;

        var sIntervalContainerId = $(e).closest('.bx-events-interval-ghost').attr('id');
        bx_loading(sIntervalContainerId, true);

        $.post(sUrl, function (sMsg) {
            bx_loading(sIntervalContainerId, false);
            if ('ok' == sMsg) {
                $('#' + sIntervalContainerId).slideUp('slow', function () {
                    $(this).remove();
                });
            } else {
                $('#' + $this._sResultContainerId).prepend($this._sTemplateErrorGhosts.replace('{error}', sMsg));
            }
        });
    }
};

/** @} */
