/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Notes Notes
 * @ingroup     UnaModules
 *
 * @{
 */

function BxNotesPolls(oOptions)
{
    BxBaseModTextPolls.call(this, oOptions);

    this._sObjName = oOptions.sObjName == undefined ? 'oBxNotesPolls' : oOptions.sObjName;
}

BxNotesPolls.prototype = Object.create(BxBaseModTextPolls.prototype);
BxNotesPolls.prototype.constructor = BxNotesPolls;

/** @} */
