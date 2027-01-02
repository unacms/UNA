/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Guides Guides
 * @ingroup     UnaModules
 *
 * @{
 */

function BxGuidesPolls(oOptions)
{
    BxBaseModTextPolls.call(this, oOptions);

    this._sObjName = oOptions.sObjName == undefined ? 'oBxGuidesPolls' : oOptions.sObjName;
}

BxGuidesPolls.prototype = Object.create(BxBaseModTextPolls.prototype);
BxGuidesPolls.prototype.constructor = BxGuidesPolls;

/** @} */
