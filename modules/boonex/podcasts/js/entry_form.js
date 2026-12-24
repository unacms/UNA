/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Podcasts Podcasts
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * The form of a podcast: the rows that depend on how its episodes are added - the uploaders of a podcast
 * whose episodes are uploaded here, the feed's URL of a podcast whose episodes come from a feed.
 */
function BxPodcastsEntryForm(oOptions) {
    this._sFormId = oOptions.sFormId == undefined ? '' : oOptions.sFormId;
    this._sSourceName = oOptions.sSourceName == undefined ? 'source' : oOptions.sSourceName;
    this._aRows = oOptions.aRows == undefined ? {} : oOptions.aRows;

    var $this = this;
    $(document).ready(function() {
        $this.init();
    });
}

BxPodcastsEntryForm.prototype.init = function() {
    var $this = this;

    var $oSource = this._getSource();
    if(!$oSource.length)
        return;

    $oSource.on('change', function() {
        $this.switchRows($(this).val());
    });

    this.switchRows($oSource.val());
};

BxPodcastsEntryForm.prototype.switchRows = function(sValue) {
    for(var sKey in this._aRows) {
        var aNames = this._aRows[sKey];
        if(typeof aNames == 'string')
            aNames = [aNames];

        if(!aNames || typeof aNames.length == 'undefined')
            continue;

        for(var i = 0; i < aNames.length; i++) {
            var $oRow = $('#bx-form-element-' + aNames[i]);
            if(!$oRow.length)
                continue;

            if(sKey == sValue)
                $oRow.show();
            else
                $oRow.hide();
        }
    }
};

BxPodcastsEntryForm.prototype._getSource = function() {
    var $oSource = this._sFormId ? $('#' + this._sFormId).find('[name="' + this._sSourceName + '"]') : $();

    return $oSource.length ? $oSource : $('[name="' + this._sSourceName + '"]');
};

/** @} */
