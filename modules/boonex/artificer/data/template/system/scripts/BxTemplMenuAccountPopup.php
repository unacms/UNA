<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaTemplate UNA Template Classes
 * @{
 */

/**
 * @see BxDolMenu
 */
class BxTemplMenuAccountPopup extends BxBaseMenuAccountPopup
{
    public function __construct ($aObject, $oTemplate)
    {
        parent::__construct ($aObject, $oTemplate);
    }

    protected function _getMenuItemProfileActive ($aItem)
    {
        $bOwnProfile = BxBaseMenuAccountNotifications::isViewingOwnProfile($this->_oProfile);
        $sAvatar = $this->_oProfile->getUnit(0, ['template' => ['name' => 'unit_wo_info_links', 'size' => 'icon']]);

        return $this->_oTemplate->parseHtmlByName('map_profile_active.html', [
            'details' => htmlspecialchars(self::getProfileDetails([$this->_oProfile])[$this->_oProfile->id()] ?? ''),
            'avatar' => $sAvatar,
            'title' => bx_process_output($this->_oProfile->getDisplayName()),
            'url' => $this->_oProfile->getUrl(),
            'class_active' => $bOwnProfile ? ' bx-menu-tab-active' : '',
            'attrs' => $bOwnProfile ? ' aria-current="page"' : '',
        ]);
    }
}

/** @} */
