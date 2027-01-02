/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Guides Guides
 * @ingroup     UnaModules
 *
 * @{
 */

function BxGuidesLinks(oOptions)
{
    BxBaseModTextLinks.call(this, oOptions);

    this._sObjName = oOptions.sObjName == undefined ? 'oBxGuidesLinks' : oOptions.sObjName;
}

BxGuidesLinks.prototype = Object.create(BxBaseModTextLinks.prototype);
BxGuidesLinks.prototype.constructor = BxGuidesLinks;

/** @} */
