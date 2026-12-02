<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 * @{
 */

/**
 * Site main menu representation.
 */
class BxBaseMenuSite extends BxTemplMenu
{
    protected $_bSiteMenuInPanel;
    protected $_bApplicationMenu;

    protected $_aHideFromSiteMenuInPanel;

    public function __construct ($aObject, $oTemplate)
    {
        parent::__construct ($aObject, $oTemplate);

        // Main menu's list and Site menu's (the visitors' menu): the same drawing
        $this->_bSiteMenuInPanel = in_array($this->_sObject, ['sys_site_in_panel', 'sys_site_visitor_in_panel']);
        $this->_bApplicationMenu = $this->_sObject == 'sys_application';

        $this->_aHideFromSiteMenuInPanel = ['more-auto'];
    }

    public function getCode ()
    {
        $sClass = 'bx-sliding-menu-main';
        $sStyle = 'display:none';
        if($this->_bSiteMenuInPanel || $this->_bApplicationMenu) {
            $sClass = 'bx-sliding-smenu-main';
            $sStyle = '';
        }

        return $this->_oTemplate->parseHtmlByName('menu_main_sliding.html', [
            // Site menu takes Main menu's place, so it has its id: the menu button, the styles and templates' scripts find it by that.
            'id' => 'bx-sliding-menu-' . ($this->_sObject == 'sys_site_visitor' ? 'sys_site' : $this->_sObject),
            'class' => $sClass,
            'style' => $sStyle,
            'content' => parent::getCode(),
        ]);
    }
    
    protected function _getMenuItem ($a)
    {
        //--- Hide '[More Auto]' from Site Menu in Panel
        if($this->_bSiteMenuInPanel && in_array($a['name'], $this->_aHideFromSiteMenuInPanel))
            return false;

        return parent::_getMenuItem ($a);
    }
}

/** @} */
