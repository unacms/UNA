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

    protected function _getMenuItemEditPersonsProfile($aItem)
    {
        return $this->_getOwnAction($aItem, 'checkAllowedEdit');
    }

    protected function _getMenuItemPersonsProfileFriends($aItem)
    {
        return $this->_getOwnAction($aItem, 'checkAllowedFriendsView');
    }

    protected function _getOwnAction($aItem, $sCheck)
    {
        // Edit rights alone also cover moderators and other profiles on the same account.
        if(!$this->_oContentProfile || $this->_oContentProfile->id() != bx_get_logged_profile_id()
            || !$this->_isVisibleInContext($aItem) || empty($aItem['link'])
            || $this->_oModule->$sCheck($this->_aContentInfo) !== CHECK_ACTION_RESULT_ALLOWED)
            return false;

        $this->addMarkers(['profile_id' => (int)$this->_oContentProfile->id()]);
        $aItem = $this->_replaceMarkers($aItem);
        $sUrl = bx_absolute_url($this->_oPermalinks->permalink($aItem['link']));
        if(!str_starts_with($sUrl, BX_DOL_URL_ROOT) || !preg_match('~^/[^/\\\\\s]~', bx_api_get_relative_url($sUrl)))
            return false;

        $sTitle = _t($aItem['title']);
        list($sIcon) = $this->_getMenuIcon($aItem);
        if($this->_bIsApi)
            return $this->_getMenuItemAPI($aItem, ['display' => 'button'], [
                'card_action' => true,
                'link' => bx_api_get_relative_url($sUrl),
                'title' => $sTitle,
                'icon' => $sIcon ? BxDolIconset::getObjectInstance()->getIcon($sIcon) : '',
            ]);

        $bFirst = $this->_isCardFirstButton();
        $sButton = $this->getUnitMetaItemButton($this->_getCardButtonContent($sTitle, $sIcon), [
            'class' => $this->_getButtonClass($aItem),
            'href' => $sUrl,
            'title' => $sTitle,
            'aria-label' => $sTitle,
        ]);

        return $sButton ? [$sButton, $this->_getButtonItemClass($bFirst)] : false;
    }
}

/** @} */
