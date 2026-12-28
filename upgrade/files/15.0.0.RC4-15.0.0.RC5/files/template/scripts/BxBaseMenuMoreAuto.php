<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 *
 * @{
 */

if(!defined('BX_DEF_MENU_ITEM_MORE_AUTO'))
    define('BX_DEF_MENU_ITEM_MORE_AUTO', 'more-auto');

class BxBaseMenuMoreAuto extends BxTemplMenu
{
    public function __construct($aObject, $oTemplate = false)
    {
        parent::__construct($aObject, $oTemplate);
    }

    protected function _isMoreAuto()
    {
        if(parent::_isMoreAuto())
            return true;

        if($this->_bIsApi || $this->_bInApiCall)
            return false;

        if(is_bool($this->_bMoreAuto))
            return $this->_bMoreAuto;

        if(!isset($this->_aObject['menu_items']))
            $this->_aObject['menu_items'] = $this->getMenuItemsRaw();

        $sItem = BX_DEF_MENU_ITEM_MORE_AUTO;
        if(!empty($this->_aObject['menu_items'][$sItem]) && is_array($this->_aObject['menu_items'][$sItem]) && (int)$this->_aObject['menu_items'][$sItem]['active'] == 1)
            $this->_bMoreAuto = true;
        else
            $this->_bMoreAuto = false;

        return $this->_bMoreAuto;
    }
}

/** @} */
