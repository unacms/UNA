<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Persons Persons
 * @ingroup     UnaModules
 *
 * @{
 */

class BxPersonsMenuSnippetMeta extends BxBaseModProfileMenuSnippetMeta
{
    public function __construct($aObject, $oTemplate = false)
    {
        $this->_sModule = 'bx_persons';

        parent::__construct($aObject, $oTemplate);
    }

    protected function _getMenuItemMessageFriend($aItem)
    {
        if(!$this->_bCard || $this->_bIsApi || !$this->_oContentProfile || !isLogged() || !$this->_buttonsCounterCheck()
            || !$this->_isVisibleInContext($aItem) || !$this->_oModule->_oConfig->isFriends())
            return false;

        $iRecipient = $this->_oContentProfile->id();
        $oFriends = BxDolConnection::getObjectInstance('sys_profiles_friends');
        if(!$oFriends || !$oFriends->isConnected(bx_get_logged_profile_id(), $iRecipient, true))
            return false;

        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_messenger')
            || $this->_oModule->checkAllowedCompose($this->_aContentInfo) !== CHECK_ACTION_RESULT_ALLOWED
            || !bx_srv('bx_messenger', 'is_contact_allowed', [$iRecipient]))
            return false;

        $this->addMarkers(['profile_id' => $iRecipient]);
        $aItem = BxTemplMenu::_getMenuItem($aItem);
        if(empty($aItem['link']) || empty($aItem['title']))
            return false;

        $bFirst = $this->_isCardFirstButton();
        $sButton = $this->getUnitMetaItemButton($this->_getCardButtonContent($aItem['title'], $aItem['icon']), [
            'class' => $this->_getButtonClass($aItem),
            'href' => $aItem['link'],
            'aria-label' => $aItem['title']
        ]);

        return $sButton !== false ? [$sButton, $this->_getButtonItemClass($bFirst)] : false;
    }
}

/** @} */
