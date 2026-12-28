<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 * @{
 */

class BxBasePageConnections extends BxTemplPage
{
    public function __construct($aObject, $oTemplate)
    {
        parent::__construct($aObject, $oTemplate);

        $iProfileId = bx_get_logged_profile_id();
        if(!$iProfileId)
            return;

        if(($oMenuSubmenu = BxDolMenu::getObjectInstance('sys_site_submenu')) !== false) {
            $sMenuSubmenu = 'sys_con_submenu';

            // The section's title, not the page's: the tabs reload only the block, so a page's own title stayed
            // as the heading after switching to another list. The apps take the same title from the menu.
            $aMenu = BxDolMenuQuery::getMenuObject($sMenuSubmenu);
            $sTitle = !empty($aMenu['title']) ? $aMenu['title'] : $this->_aObject['title'];

            $oMenuSubmenu->setObjectSubmenu($sMenuSubmenu, [
                'title' => _t($sTitle),
                'link' => BX_DOL_URL_ROOT . BxDolPermalinks::getInstance()->permalink('page.php?i=network'),
                'icon' => ''
            ]);
            $oMenuSubmenu->setDisplayAddons(true);
        }

        $this->addMarkers([
            'profile_id' => $iProfileId
        ]);
    }
}

/** @} */
