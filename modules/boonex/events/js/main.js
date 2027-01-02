/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Events Events
 * @ingroup     UnaModules
 *
 * @{
 */

function BxEventsMain(oOptions) {
    BxBaseModGroupsMain.call(this, oOptions);

    this._sObjName = oOptions.sObjName == undefined ? 'oBxEventsMain' : oOptions.sObjName;

    this._oBrowsingFiltersPopupOptionsDefaults = jQuery.extend(this._oBrowsingFiltersPopupOptionsDefaults,  {
        onShow: function(oPopup) {
            bx_set_browser_timezone(oPopup);
            $(oPopup).find("[name = 'cancel']").focus();
        }
    });   
}

BxEventsMain.prototype = Object.create(BxBaseModGroupsMain.prototype);
BxEventsMain.prototype.constructor = BxEventsMain;

BxEventsMain.prototype.onChangeBrowsingFiltersByDate = function(oElement) {
    var sAction = $(oElement).val() == 'date_range' ? 'show' : 'hide';

    $(oElement).parents('.bx-form-element-wrapper:first').siblings('.date-range').each(function() {
        $(this).bx_anim(sAction);
    });
};

BxEventsMain.prototype.applyBrowsingFilter = function(oElement, oRequestParams)
{
    var oFilters = $(oElement).parents('.bx-base-general-browsing-filters:first');

    if(oRequestParams == undefined)
        oRequestParams = {};

    oRequestParams.by_location_country = oFilters.find("[name='by_location_country']").val();
    oRequestParams.by_location_state = oFilters.find("input[name='by_location_state']").val();
    oRequestParams.by_location_city = oFilters.find("input[name='by_location_city']").val();

    oRequestParams.by_date = oFilters.find("input[name='by_date']:checked").val();
    if(oRequestParams.by_date == 'date_range') {
        oRequestParams.date_start = oFilters.find("input[name='date_start']").val();
        oRequestParams.date_end = oFilters.find("input[name='date_end']").val();
    }
    oRequestParams.timezone = oFilters.find("input[name='timezone']").val();

    BxBaseModGroupsMain.prototype.applyBrowsingFilter.call(this, oElement, oRequestParams);
};
/** @} */
