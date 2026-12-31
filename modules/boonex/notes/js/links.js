/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Notes Notes
 * @ingroup     UnaModules
 *
 * @{
 */

function BxNotesLinks(oOptions)
{
    BxBaseModTextLinks.call(this, oOptions);

    this._sObjName = oOptions.sObjName == undefined ? 'oBxNotesLinks' : oOptions.sObjName;
}

BxNotesLinks.prototype = Object.create(BxBaseModTextLinks.prototype);
BxNotesLinks.prototype.constructor = BxNotesLinks;

/** @} */
