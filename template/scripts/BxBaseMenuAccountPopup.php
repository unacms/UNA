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

    /**
     * Only describe the signed-in account's own profiles. The switcher hook
     * can add delegated profiles belonging to other accounts.
     */
    public static function getProfileDetails(array $aProfiles)
    {
        $iAccount = (int)getLoggedId();
        if (!$iAccount)
            return [];

        $aOwned = array_filter($aProfiles, static fn($oProfile) => (int)$oProfile->getAccountId() === $iAccount);
        $aLevels = BxDolAcl::getInstance()->getProfileLevelTitles($aOwned);
        $aTypes = $aDetails = [];
        foreach ($aOwned as $oProfile) {
            $sModule = $oProfile->getModule();
            if (!isset($aTypes[$sModule])) {
                $sKey = bx_is_srv($sModule, 'module_sample') ? bx_srv($sModule, 'module_sample') : '';
                $sType = $sKey ? _t($sKey) : '';
                $aTypes[$sModule] = !$sType || $sType === $sKey ? '' :
                    mb_strtoupper(get_mb_substr($sType, 0, 1), 'UTF-8') . get_mb_substr($sType, 1, get_mb_len($sType));
            }

            $iId = $oProfile->id();
            $aDetails[$iId] = implode(' · ', array_unique(array_filter([$aTypes[$sModule], $aLevels[$iId] ?? ''])));
        }
        return $aDetails;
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
