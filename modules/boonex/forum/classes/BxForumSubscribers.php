<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

/** One profile follows one discussion. The two IDs can be the same number. */
class BxForumSubscribers extends BxDolConnection
{
    public function onRemoved($iInitiator, $iContent, $iMutual)
    {
        if (BxDolModuleQuery::getInstance()->isEnabledByName('bx_forum'))
            BxDolModule::getInstance('bx_forum')->_oDb->deleteReplyAlerts($iContent, $iInitiator);

        return parent::onRemoved($iInitiator, $iContent, $iMutual);
    }

    public function onDeleteContent($iIdContent)
    {
        if (BxDolModuleQuery::getInstance()->isEnabledByName('bx_forum'))
            BxDolModule::getInstance('bx_forum')->_oDb->deleteReplyAlerts($iIdContent);

        return parent::onDeleteContent($iIdContent);
    }

    public function onDeleteInitiator($iIdInitiator)
    {
        if (BxDolModuleQuery::getInstance()->isEnabledByName('bx_forum'))
            BxDolModule::getInstance('bx_forum')->_oDb->deleteProfileAlerts($iIdInitiator);

        return parent::onDeleteInitiator($iIdInitiator);
    }

    protected function _isAllowedInitiator($iInitiator, $iContent)
    {
        return $iInitiator > 0 && (int)$iInitiator === (int)bx_get_logged_profile_id();
    }

    protected function _checkAllowedConnect($iInitiator, $iContent, $isPerformAction = false, $isMutual = false, $isInvertResult = false, $isSwap = false, $isCheckExists = true)
    {
        $aDenied = ['code' => 1, 'message' => _t('_sys_txt_access_denied')];
        if (!$this->_isAllowedInitiator($iInitiator, $iContent) || $iContent <= 0 || $isSwap
            || !BxDolModuleQuery::getInstance()->isEnabledByName('bx_forum'))
            return $aDenied;

        // Removing one's own subscription must still work after access is withdrawn.
        if (!$isInvertResult) {
            $oInitiator = BxDolProfile::getInstance($iInitiator);
            if (!$oInitiator || !BxDolModuleQuery::getInstance()->isEnabledByName('bx_notifications'))
                return $aDenied;

            $mixedAllowed = $this->_checkAllowedConnectInitiator($oInitiator, $isPerformAction);
            if ($mixedAllowed !== CHECK_ACTION_RESULT_ALLOWED)
                return ['code' => 3, 'message' => $mixedAllowed];

            $oModule = BxDolModule::getInstance('bx_forum');
            $aEntry = $oModule->_oDb->getContentInfoById((int)$iContent);
            if (!$aEntry || (int)$aEntry[$oModule->_oConfig->CNF['FIELD_AUTHOR']] === (int)$iInitiator
                || $oModule->checkAllowedViewForProfile($aEntry, $iInitiator) !== CHECK_ACTION_RESULT_ALLOWED)
                return $aDenied;
        }

        if ($isCheckExists && (bool)$this->isConnected($iInitiator, $iContent) !== (bool)$isInvertResult)
            return $aDenied;

        return ['code' => 0, 'message' => null];
    }
}
