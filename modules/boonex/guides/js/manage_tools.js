/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Guides Guides
 * @ingroup     UnaModules
 *
 * @{
 */

function BxGuidesManageTools(oOptions)
{
    BxBaseModTextManageTools.call(this, oOptions);

    this._sObjName = oOptions.sObjName == undefined ? 'oBxGuidesManageTools' : oOptions.sObjName;
}

BxGuidesManageTools.prototype = Object.create(BxBaseModTextManageTools.prototype);
BxGuidesManageTools.prototype.constructor = BxGuidesManageTools;

/** @} */
