/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT 
 * @defgroup    Tasks Tasks
 * @ingroup     UnaModules
 *
 * @{
 */

function BxTasksTimer(oOptions) {
    this._sActionsUrl = oOptions.sActionUrl;
    this._sObjName = oOptions.sObjName == undefined ? 'oBxTasksTimer' : oOptions.sObjName;

    this._sAnimationEffect = oOptions.sAnimationEffect == undefined ? 'fade' : oOptions.sAnimationEffect;
    this._iAnimationSpeed = oOptions.iAnimationSpeed == undefined ? 'slow' : oOptions.iAnimationSpeed;

    this._aHtmlIds = oOptions.aHtmlIds == undefined ? {} : oOptions.aHtmlIds;
    this._oRequestParams = oOptions.oRequestParams == undefined ? {} : oOptions.oRequestParams;

    this._sName = oOptions.sName == undefined ? '' : oOptions.sName;
    this._bMulti = oOptions.bMulti == undefined ? false : oOptions.bMulti;

    this._aTimers = [];
}

BxTasksTimer.prototype.init = function (iContentId, iProfileId, bStarted) {
    var $this = this;

    $(document).ready(function () {
        if(bStarted)
            $this._setTimer(iContentId, iProfileId);
    });

    //--- Logging time (report.php of the time object) pauses the timer on the server before anything
    //--- else: when that request fails, the timer must stop counting here too.
    if(!this._bErrorHandler) {
        this._bErrorHandler = true;

        $(document).ajaxError(function(oEvent, oXhr, oSettings) {
            if(oSettings && oSettings.url && oSettings.url.indexOf('report.php') != -1 && oSettings.url.indexOf('sys=bx_tasks_time') != -1)
                $this._clearTimers();
        });
    }
};

BxTasksTimer.prototype.start = function (oSource, iContentId, iProfileId) {
    if(this._bMulti)
        this.pauseAll();

    this._performAction(oSource, 'start', iContentId, iProfileId);
};

BxTasksTimer.prototype.pause = function (oSource, iContentId, iProfileId) {
    this._clearTimer(iContentId, iProfileId);

    this._performAction(oSource, 'pause', iContentId, iProfileId);
};

BxTasksTimer.prototype.pauseAll = function () {
    if(!this._aTimers)
        return;

    for(var sKey in this._aTimers) {
        var aKey = sKey.split('-');
        if(!aKey || aKey.length != 2)
            continue;
        
        var oTimer = $('#' + this._aHtmlIds['timer'] + aKey[0] + '-' + aKey[1]);
        if(!oTimer || !oTimer.length)
            continue;

        this.pause(oTimer.get(0), aKey[0], aKey[1]);
    }
};

BxTasksTimer.prototype.resume = function (oSource, iContentId, iProfileId) {
    if(this._bMulti)
        this.pauseAll();

    this._performAction(oSource, 'resume', iContentId, iProfileId);
};

BxTasksTimer.prototype.reload = function (oSource, iContentId, iProfileId) {
    this._clearTimer(iContentId, iProfileId);

    this._performAction(oSource, 'reload', iContentId, iProfileId);
};

BxTasksTimer.prototype.log = function (oSource, iContentId, iProfileId) {
    this._clearTimer(iContentId, iProfileId);

    this._performAction(oSource, 'log', iContentId, iProfileId);
};

BxTasksTimer.prototype.logAll = function (oSource, iProfileId) {
    this._performAction(oSource, 'log_all', 0, iProfileId);
};

BxTasksTimer.prototype.clear = function (oSource, iContentId, iProfileId) {
    var $this = this;

    bx_confirm('', function() {
        $this._clearTimer(iContentId, iProfileId);

        $this._performAction(oSource, 'clear', iContentId, iProfileId);
    });
};

BxTasksTimer.prototype.clearAll = function (oSource, iProfileId) {
    var $this = this;

    bx_confirm('', function() {
        $this._performAction(oSource, 'clear_all', 0, iProfileId);
    });
};

BxTasksTimer.prototype.onPerformActionStart = function(oData) {
    this._onPerformActionAndSet(oData);
};

BxTasksTimer.prototype.onPerformActionPause = function(oData) {
    this._onPerformAction(oData);
};

BxTasksTimer.prototype.onPerformActionResume = function(oData) {
    this._onPerformActionAndSet(oData);
};

BxTasksTimer.prototype.onPerformActionReload = function(oData) {
    if(oData && oData.started)
        this._onPerformActionAndSet(oData);
    else
        this._onPerformAction(oData);
};

BxTasksTimer.prototype.onPerformActionLog = function(oData) {
    this._onPerformAction(oData);
};

BxTasksTimer.prototype.onPerformActionClear = function(oData) {
    this._onPerformAction(oData);
};

BxTasksTimer.prototype.loadingInButton = function(e, bShow) {
    if($(e).length)
        bx_loading_btn($(e), bShow);
    else
        bx_loading($('body'), bShow);
};

BxTasksTimer.prototype.loadingInTimer = function(e, bShow) {
    var oParent = $(e).length ? $(e).parents('.bx-tasks-timer:first') : $('body'); 
    bx_loading(oParent, bShow);
};

BxTasksTimer.prototype.loadingInBlock = function(e, bShow) {
    var oParent = $(e).length ? $(e).parents('.bx-db-container:first') : $('body'); 
    bx_loading(oParent, bShow);
};

BxTasksTimer.prototype._performAction = function (oSource, sAction, iContentId, iProfileId) {
    var $this = this;
    var oDate = new Date();

    this.loadingInTimer(oSource, true);

    $.get(
        this._sActionsUrl + 'process_timer/' + sAction + '/' + iContentId + '/' + iProfileId, 
        {
            name: $this._sName,
            _t: oDate.getTime()
        },
        function(oData) {
            $this.loadingInTimer(oSource, false);

            processJsonData(oData);
        },
        'json'
    ).fail(function() {
        //--- the server's state is unknown now: stop counting rather than show time that isn't tracked
        $this.loadingInTimer(oSource, false);

        if(iContentId)
            $this._clearTimer(iContentId, iProfileId);
        else
            $this._clearTimers();

        bx_alert(_t('_sys_txt_error_occured'));
    });

    return false;
};

BxTasksTimer.prototype._onPerformActionAndSet = function(oData) {
    if(oData && oData.content != undefined) {
        var sTimer = '#' + this._aHtmlIds['timer'] + oData.content_id + '-' + oData.profile_id;
        $(sTimer).replaceWith(oData.content);

        this._setTimer(oData.content_id, oData.profile_id, $(sTimer));        
    }
};

BxTasksTimer.prototype._onPerformAction = function(oData) {
    if(oData && oData.content != undefined)
        $('#' + this._aHtmlIds['timer'] + oData.content_id + '-' + oData.profile_id).replaceWith(oData.content);
};

BxTasksTimer.prototype._setTimer = function(iContentId, iProfileId, oTimer) {
    var $this = this;

    this._clearTimer(iContentId, iProfileId);

    if(!oTimer)
        oTimer = $('#' + this._aHtmlIds['timer'] + iContentId + '-' + iProfileId);

    this._aTimers[iContentId + '-' + iProfileId] = setInterval(function() {
        var oH = oTimer.find('.bx-tasks-th');
        var oM = oTimer.find('.bx-tasks-tm');
        var oS = oTimer.find('.bx-tasks-ts');

        var iS = parseInt(oS.html()) + 1;
        if(iS == 60) {
            iS = 0;

            var iM = parseInt(oM.html()) + 1;
            if(iM == 60) {
                iM = 0;

                oH.html($this._padDigits(parseInt(oH.html()) + 1, 2));
            }
            oM.html($this._padDigits(iM, 2));
        }
        oS.html($this._padDigits(iS, 2));
    }, 1000);
};

BxTasksTimer.prototype._clearTimer = function(iContentId, iProfileId) {
    var sTimer = iContentId + '-' + iProfileId;
    if(!this._aTimers[sTimer]) 
        return;

    clearInterval(this._aTimers[sTimer]);
    delete this._aTimers[sTimer];
};

BxTasksTimer.prototype._clearTimers = function() {
    if(!this._aTimers)
        return;

    for(var sKey in this._aTimers)
        clearInterval(this._aTimers[sKey]);

    this._aTimers = [];
};

BxTasksTimer.prototype._padDigits = function(iNumber, iDigits) {
    return Array(Math.max(iDigits - String(iNumber).length + 1, 0)).join(0) + iNumber;
};
