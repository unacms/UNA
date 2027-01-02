<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

class BxRoomsModule extends BxDolModule
{
    public function serviceRecent()
    {
        return $this->directory(true);
    }

    public function serviceDirectory()
    {
        return $this->directory(false);
    }

    protected function messenger()
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_messenger'))
            return false;

        $oMessenger = BxDolModule::getInstance('bx_messenger');
        return $oMessenger && $oMessenger->_oConfig->CNF['ENABLE-JITSI'] && !$oMessenger->_oConfig->CNF['JITSI-ONLY-FOR-PRIVATE']
            && $oMessenger->_oConfig->isLiveKit() && $oMessenger->getLiveKit()->isConfigured()
            ? $oMessenger : false;
    }

    protected function viewer()
    {
        $iViewer = bx_get_logged_profile_id();
        $oProfile = $iViewer ? BxDolProfile::getInstance($iViewer) : false;
        return $oProfile && $oProfile->isActive() ? $oProfile : false;
    }

    protected function visibleHost($iHost)
    {
        $oHost = BxDolProfile::getInstance($iHost);
        return $oHost && $oHost->isActive() && $oHost->checkAllowedProfileView() === CHECK_ACTION_RESULT_ALLOWED
            && $oHost->checkAllowedProfileContact() === CHECK_ACTION_RESULT_ALLOWED ? $oHost : false;
    }

    protected function directory($bRecent)
    {
        if (bx_is_api() || BxDolService::isExternalCall($this->getName(), $bRecent ? 'recent' : 'directory')
            || !($oViewer = $this->viewer()))
            return false;

        $oMessenger = $this->messenger();
        if (!$oMessenger)
            return !$bRecent && isAdmin() ? MsgBox(_t('_bx_rooms_configuration')) : false;

        $sUrl = bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=rooms'));
        $sAction = bx_get('bx_rooms_action', 'post');
        if (!$bRecent && $sAction !== false) {
            if (!$this->validPost())
                return MsgBox(_t('_sys_txt_form_submission_error_csrf_expired'));

            $iId = (int)bx_get('room_id', 'post');
            if ($sAction === 'unlist')
                $this->_oDb->unlist($oViewer->id(), $iId);
            else
                return $this->enter($oMessenger, $oViewer, $sAction, $iId, $sUrl);
        }

        $iViewer = (int)$oViewer->id();
        $aMine = $this->_oDb->getByHost($iViewer);
        $bCreate = $oMessenger->_oConfig->isAllowedAction(BX_MSG_ACTION_CREATE_VC, $iViewer, false) === true;
        $bJoin = $oMessenger->_oConfig->isAllowedAction(BX_MSG_ACTION_JOIN_TALK_VC, $iViewer, false) === true;
        if (!$bCreate && !$bJoin && !$aMine)
            return false;

        $iBefore = $bRecent ? 0 : max(0, (int)bx_get('before', 'get'));
        $iLimit = min(48, max(1, (int)getParam($bRecent ? 'bx_rooms_home_limit' : 'bx_rooms_limit')));
        [$aRooms, $iNext] = $bJoin ? $this->rooms($iViewer, $iBefore, $iLimit) : [[], 0];
        return $this->_oTemplate->directory($sUrl, $bCreate, $aMine, $aRooms, $bRecent, $iBefore, $iNext);
    }

    // Keep the work per request bounded even when every host is hidden.
    protected function rooms($iViewer, $iBefore, $iLimit)
    {
        $aItems = [];
        $aPage = $this->_oDb->getPage($iBefore, $iLimit * 2 + 1);
        $iLast = 0;
        foreach ($aPage as $iIndex => $aRoom) {
            if (count($aItems) === $iLimit || $iIndex >= $iLimit * 2)
                return [$aItems, $iLast];

            $iLast = (int)$aRoom['id'];
            $iHost = (int)$aRoom['host'];
            if ($iHost !== $iViewer && ($oHost = $this->visibleHost($iHost)))
                $aItems[$iLast] = $oHost;
        }
        return [$aItems, 0];
    }

    protected function validPost()
    {
        $sToken = bx_get('csrf_token', 'post');
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && is_string($sToken)
            && BxDolForm::isCsrfTokenValid($sToken);
    }

    protected function enter($oMessenger, $oViewer, $sAction, $iId, $sUrl)
    {
        $iViewer = (int)$oViewer->id();
        $bStart = $sAction === 'create';
        $aRoom = $bStart ? [] : $this->_oDb->getListed($iId);
        if (!$bStart && ($sAction !== 'join' || !$aRoom || (int)$aRoom['host'] === $iViewer
            || !$this->visibleHost($aRoom['host'])))
            return MsgBox(_t('_bx_rooms_closed'));

        $sPermission = $bStart ? BX_MSG_ACTION_CREATE_VC : BX_MSG_ACTION_JOIN_TALK_VC;
        if ($oMessenger->_oConfig->isAllowedAction($sPermission, $iViewer, false) !== true) {
            return MsgBox(_t('_sys_txt_access_denied'));
        }

        $bCreated = false;
        if ($bStart) {
            $aRoom = $this->_oDb->reserve($iViewer, $bCreated);
        }
        if (!$aRoom)
            return MsgBox(_t('_bx_rooms_closed'));

        $oLiveKit = $oMessenger->getLiveKit();
        $sToken = $oLiveKit->getToken('una-rooms-' . $aRoom['room'], $iViewer, $oViewer->getDisplayName(), [
            'avatar' => $oViewer->hasImage() ? $oViewer->getAvatar() : '',
            'color' => BxDolTemplate::getColorHex($iViewer),
        ]);
        // Rejoining an existing room does not use another creation allowance.
        if (!$sToken || ((!$bStart || $bCreated) && $oMessenger->_oConfig->isAllowedAction($sPermission, $iViewer, true) !== true)) {
            if ($bCreated) {
                $this->_oDb->unlist($iViewer, $aRoom['id']);
            }
            return MsgBox(_t($sToken ? '_sys_txt_access_denied' : '_bx_rooms_closed'));
        }

        header('Cache-Control: private, no-store');
        $aSession = [
            'url' => $oLiveKit->getUrl(), 'token' => $sToken, 'back' => $sUrl,
            'error' => _t('_bx_messenger_jisti_connection_error'),
        ];
        if ($bStart) {
            $aSession['presence'] = [
                'url' => BX_DOL_URL_ROOT . $this->_oConfig->getBaseUri() . 'presence/',
                'id' => (int)$aRoom['id'],
                'csrf' => BxDolForm::getCsrfToken(),
                'retry' => BxDolForm::getCsrfToken(),
                'leave' => BxDolForm::getCsrfToken(),
                'interval' => BxRoomsDb::LEASE_SECONDS * 1000 / 3,
            ];
        }

        return $oMessenger->_oTemplate->getLiveKitCall(0, _t('_bx_rooms'), ['room_session' => $aSession]);
    }

    public function actionPresence()
    {
        $bOk = $this->validPost() && ($oViewer = $this->viewer());
        $iId = (int)bx_get('room_id', 'post');
        $bLeave = bx_get('unlist', 'post') === '1';
        if ($bOk && $bLeave) {
            // Removing one's own listing remains possible after calls are disabled.
            $bOk = $this->_oDb->unlist($oViewer->id(), $iId);
        } elseif ($bOk) {
            $bOk = ($oMessenger = $this->messenger())
                && $oMessenger->_oConfig->isAllowedAction(BX_MSG_ACTION_CREATE_VC, $oViewer->id(), false) === true
                && $this->_oDb->publish($oViewer->id(), $iId);
        }
        header('Cache-Control: private, no-store');
        $aResult = ['ok' => (bool)$bOk, 'csrf' => $bOk && !$bLeave ? BxDolForm::getCsrfToken() : false];
        if ($bOk && !$bLeave && bx_get('retry', 'post') === '1') {
            $aResult['retry'] = BxDolForm::getCsrfToken();
        }
        echoJson($aResult);
    }
}
