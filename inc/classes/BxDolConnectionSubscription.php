<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

class BxDolConnectionSubscription extends BxTemplConnection
{
    protected array $aHasPrivateFollows = [];
    protected array $aPrivateTargets = [];

    // A private follow is a personal feed preference. Never return it through
    // public relationships, counters, connection hooks or permission checks.
    public function hasOwnPrivateFollows(int $iViewer): bool
    {
        if (!$iViewer || $iViewer !== (int)bx_get_logged_profile_id() || getParam('sys_private_follows') === false) {
            return false;
        }

        return $this->aHasPrivateFollows[$iViewer] ??= $this->_oQuery->hasPrivateFollows($iViewer);
    }

    public function isFollowingPrivately(int $iTarget): bool
    {
        $iViewer = (int)bx_get_logged_profile_id();
        if ($iTarget <= 0 || !$this->hasOwnPrivateFollows($iViewer)) {
            return false;
        }
        return $this->aPrivateTargets[$iViewer][$iTarget] ??= $this->_oQuery->hasPrivateFollows($iViewer, $iTarget);
    }

    public function getOwnFollowsJoin(int $iViewer, bool $bGrid = true): string
    {
        return $this->hasOwnPrivateFollows($iViewer) ? $this->_oQuery->getOwnFollowsJoin($iViewer, $bGrid) : '';
    }

    public function addConnection($iInitiator, $iContent, $aParams = [])
    {
        // Fail closed for old cached anonymous-follow buttons and auto-follow hooks.
        if (bx_get('anon') == '1' || (getParam('sys_private_follows') !== false && $this->_oQuery->hasPrivateFollows($iInitiator, $iContent))) {
            return false;
        }

        return parent::addConnection($iInitiator, $iContent, $aParams);
    }

    public function actionAddPrivate()
    {
        return $this->changePrivateFollow(true);
    }

    public function actionRemovePrivate()
    {
        return $this->changePrivateFollow(false);
    }

    protected function changePrivateFollow(bool $bAdd): array
    {
        $iViewer = (int)bx_get_logged_profile_id();
        $iTarget = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$iViewer || $iTarget <= 0 || $iViewer === $iTarget || getParam('sys_private_follows') === false
            || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest'
            || !is_string($_POST['token'] ?? null) || !BxDolForm::isCsrfTokenValid($_POST['token'], false)) {
            return ['err' => true, 'msg' => _t('_sys_txt_access_denied')];
        }

        $this->_iInitiator = $iViewer;
        $this->_iContent = $iTarget;
        unset($this->aHasPrivateFollows[$iViewer], $this->aPrivateTargets[$iViewer][$iTarget]);
        return $bAdd
            ? $this->_action($iViewer, $iTarget, 'addPrivateFollow', '_sys_conn_err_connection_already_exists')
            : $this->_action($iViewer, $iTarget, 'removePrivateFollow', '_sys_conn_err_connection_does_not_exists');
    }

    protected function checkAllowedAddPrivateFollow($iViewer, $iTarget)
    {
        $oTarget = BxDolProfile::getInstance($iTarget);
        $oBans = BxDolConnection::getObjectInstance('sys_profiles_bans');
        if (getParam('sys_private_follows') !== 'on' || !$oTarget || !$oTarget->isActive()
            || $oTarget->checkAllowedProfileView() !== CHECK_ACTION_RESULT_ALLOWED
            || $oBans->isConnected($iViewer, $iTarget) || $oBans->isConnected($iTarget, $iViewer)) {
            return _t('_sys_txt_access_denied');
        }

        return bx_srv($oTarget->getModule(), 'check_allowed_with_content', ['subscribe_add', $oTarget->getContentId()]);
    }

    protected function addPrivateFollow($iViewer, $iTarget)
    {
        if (!$this->_oQuery->addPrivateFollow($iViewer, $iTarget)) {
            return false;
        }
        $this->_checkAllowedConnectInitiator(BxDolProfile::getInstance($iViewer), true);
        return true;
    }

    protected function checkAllowedRemovePrivateFollow($iViewer, $iTarget)
    {
        // Withdrawal remains possible after a setting or permission change.
        return $iTarget > 0 && $iViewer === (int)bx_get_logged_profile_id() ? CHECK_ACTION_RESULT_ALLOWED : _t('_sys_txt_access_denied');
    }

    protected function removePrivateFollow($iViewer, $iTarget)
    {
        return $this->_oQuery->removePrivateFollow($iViewer, $iTarget);
    }

    public function onModuleProfileDeleteInitiatorAndContent($sModuleName)
    {
        if (getParam('sys_private_follows') !== false) {
            $this->_oQuery->clearPrivateFollowsForModule($sModuleName);
            $this->aHasPrivateFollows = $this->aPrivateTargets = [];
        }
        return parent::onModuleProfileDeleteInitiatorAndContent($sModuleName);
    }

    public function onDeleteInitiatorAndContent($iId)
    {
        if (getParam('sys_private_follows') !== false) {
            $this->_oQuery->clearPrivateFollows($iId);
            $this->aHasPrivateFollows = $this->aPrivateTargets = [];
        }
        return parent::onDeleteInitiatorAndContent($iId);
    }
}
