<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 * @{
 */

/**
 * Menu representation.
 * @see BxDolMenu
 */
class BxBaseMenuAccountPopup extends BxTemplMenuCustom
{
    protected $_oProfile;

    public function __construct ($aObject, $oTemplate)
    {
        parent::__construct ($aObject, $oTemplate);

        $this->_oProfile = BxDolProfile::getInstance();
    }

    protected function _getCode($sTmplName, $aTmplVars)
    {
        if(!$this->_oProfile)
            return '';

        return parent::_getCode($sTmplName, $aTmplVars);
    }

    protected function _getMenuItemProfileActive ($aItem)
    {
        return $this->_oTemplate->parseHtmlByName('map_profile_active.html', [
            'profile_unit' => $this->_oProfile->getUnit()
        ]);
    }

    protected function _getMenuItemProfileNotifications ($aItem)
    {
        $sMenu = BxDolMenu::getObjectInstance('sys_account_notifications')->getCode();
        return $this->_oTemplate->parseHtmlByName('map_profile_notifications.html', [
            'bx_if:show_separator' => [
                'condition' => !BxBaseMenuAccountNotifications::hasSwitchProfileItem($sMenu),
                'content' => [],
            ],
            'menu' => $sMenu,
        ]);
    }

    protected function _getMenuItemProfileSwitcher ($aItem)
    {
        $aResult = bx_srv('system', 'account_profile_switcher', [], 'TemplServiceProfiles');
        return $aResult['content'];
    }

    protected function _getMenuItemProfileCreate ($aItem)
    {
        $oFooter = BxDolMenu::getObjectInstance('sys_footer');
        if(!$oFooter)
            return '';

        $sFooter = method_exists($oFooter, 'getCodeCompact') ? $oFooter->getCodeCompact() : $oFooter->getCode();
        if(!$sFooter)
            return '';

        return $this->_oTemplate->parseHtmlByName('map_profile_footer.html', [
            'menu' => $sFooter,
        ]);
    }
}

/** @} */
