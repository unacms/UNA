/**
 * OneSignal Web SDK v16 integration.
 * The SDK itself is loaded by BxBasePushOneSignal, the service worker is onesignal_sw.js.php in the site root.
 */
function BxDolPushOneSignal(oOptions) {
    this._sObjName = oOptions.sObjName == undefined ? 'oBxDolPushOneSignal' : oOptions.sObjName;
    this._sSiteName = oOptions.sSiteName == undefined ? '' : oOptions.sSiteName;
    this._aTags = oOptions.aTags == undefined ? {} : oOptions.aTags;
    this._sAppId = oOptions.sAppId == undefined ? '' : oOptions.sAppId;
    this._sSafariWebId = oOptions.sSafariWebId == undefined ? '' : oOptions.sSafariWebId;
    this._sServiceWorkerPath = oOptions.sServiceWorkerPath == undefined ? '/onesignal_sw.js.php' : oOptions.sServiceWorkerPath;

    this._sTxtNotificationRequest = oOptions.sTxtNotificationRequest == undefined ? 'Would you like to get notifications' : oOptions.sTxtNotificationRequest;
    this._sTxtNotificationRequestYes = oOptions.sTxtNotificationRequestYes == undefined ? 'Yes' : oOptions.sTxtNotificationRequestYes;
    this._sTxtNotificationRequestNo = oOptions.sTxtNotificationRequestNo == undefined ? 'No' : oOptions.sTxtNotificationRequestNo;

    var $this = this;
    $(document).ready(function() {
    	$this.init();
    });
}

BxDolPushOneSignal.prototype.init = function() {
    var $this = this;

    window.OneSignalDeferred = window.OneSignalDeferred || [];
    OneSignalDeferred.push(async function(OneSignal) {
        var oInit = {
            appId: $this._sAppId,
            serviceWorkerPath: $this._sServiceWorkerPath,
            /* This registers the worker at the root scope, which is allowed by the HTTP header "Service-Worker-Allowed: /" */
            serviceWorkerParam: { scope: '/' },
            promptOptions: {
                slidedown: {
                    prompts: [{
                        type: 'push',
                        autoPrompt: true,
                        text: {
                            /* actionMessage limited to 90 characters */
                            actionMessage: $this._sTxtNotificationRequest,
                            /* acceptButton and cancelButton limited to 15 characters */
                            acceptButton: $this._sTxtNotificationRequestYes,
                            cancelButton: $this._sTxtNotificationRequestNo
                        }
                    }]
                }
            }
        };
        if($this._sSafariWebId)
            oInit.safari_web_id = $this._sSafariWebId;

        try {
            await OneSignal.init(oInit);
        }
        catch(e) {
            /* the SDK can be initialized already, for example when the page is reloaded with AJAX */
            if(!e || !e.message || e.message.indexOf('already initialized') == -1)
                throw e;
        }

        var aTags = $.extend({}, $this._aTags);
        if('undefined' !== typeof(aTags['email'])) {
            if(aTags['email'])
                OneSignal.User.addEmail(aTags['email']);
            delete aTags['email'];
            delete aTags['email_hash'];
        }

        /* set tags for OneSignal, some of these tags will be used to send notification */
        OneSignal.User.addTags(aTags);
    });

    if(navigator.userAgent.indexOf('gonative') > -1) {
        var json = JSON.stringify($this._aTags);
        $(document).ready(function () {
            window.location.href='gonative://registration/send?customData=' + encodeURIComponent(json);        
        });
    }
};
