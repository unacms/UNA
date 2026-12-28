<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 * @{
 */

/**
 * OneSignal integration.
 * @see BxDolPush
 */
class BxBasePushOneSignal extends BxDolPushOneSignal
{
    /**
     * OneSignal Web SDK v16 (the loader of the page part, it works with `window.OneSignalDeferred`).
     */
    const SDK_URL = 'https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js';

    /**
     * Path of the service worker (`onesignal_sw.js.php` in the site root) from the root of the domain, the site can be in a subfolder.
     */
    public function getServiceWorkerPath($sUrlRoot = BX_DOL_URL_ROOT)
    {
        $aUrl = parse_url($sUrlRoot);
        $sPath = !empty($aUrl['path']) ? trim($aUrl['path'], '/') : '';

        return '/' . ($sPath !== '' ? $sPath . '/' : '') . 'onesignal_sw.js.php';
    }

    protected function _getCodePageHeader()
    {
        if($this->_bCodeAdded || !$this->_sAppId)
            return '';

        $iProfileId = bx_get_logged_profile_id();
        if(empty($iProfileId))
            return '';

        $aTags = self::getTags($iProfileId);
        if(!$aTags)
            return '';

        $sJsObject = 'oBxDolPushOneSignal';

        $this->_oTemplate->addJs([
            self::SDK_URL,
            'BxDolPushOneSignal.js',
        ]);

        $this->_bCodeAdded = true;
        return $this->_oTemplate->_wrapInTagJsCode("var " . $sJsObject . " = new BxDolPushOneSignal(" . json_encode([
            'sObjName' => $sJsObject,
            'sSiteName' => getParam('site_title'),
            'aTags' => $aTags,
            'sAppId' => $this->_sAppId,
            'sSafariWebId' => $this->_sSafariWebId,
            'sServiceWorkerPath' => $this->getServiceWorkerPath(),
            'sTxtNotificationRequest' => _t('_sys_push_notification_request', getParam('site_title')),
            'sTxtNotificationRequestYes' => _t('_sys_push_notification_request_yes'),
            'sTxtNotificationRequestNo' => _t('_sys_push_notification_request_no'),
        ]) . ");");
    }
}

/** @} */
