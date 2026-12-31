/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Notes Notes
 * @ingroup     UnaModules
 *
 * @{
 */

function BxNotesManageTools(oOptions)
{
    BxBaseModTextManageTools.call(this, oOptions);

    this._sObjName = oOptions.sObjName == undefined ? 'oBxNotesManageTools' : oOptions.sObjName;
}

BxNotesManageTools.prototype = Object.create(BxBaseModTextManageTools.prototype);
BxNotesManageTools.prototype.constructor = BxNotesManageTools;

/** @} */
