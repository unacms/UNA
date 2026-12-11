/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Podcasts Podcasts
 * @ingroup     UnaModules
 *
 * @{
 */

function BxPodcastsManageTools(oOptions)
{
    BxBaseModTextManageTools.call(this, oOptions);

    this._sObjName = oOptions.sObjName == undefined ? 'oBxPodcastsManageTools' : oOptions.sObjName;
}

BxPodcastsManageTools.prototype = Object.create(BxBaseModTextManageTools.prototype);
BxPodcastsManageTools.prototype.constructor = BxPodcastsManageTools;

/** @} */
