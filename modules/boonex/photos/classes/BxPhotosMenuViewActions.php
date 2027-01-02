<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Photos Photos
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * View entry social actions menu
 */
class BxPhotosMenuViewActions extends BxBaseModTextMenuViewActions
{
    public function __construct($aObject, $oTemplate = false)
    {
        $this->_sModule = 'bx_photos';

        parent::__construct($aObject, $oTemplate);
    }

    public function setContentId($iContentId)
    {
        parent::setContentId($iContentId);

        // Both menus are in the DOM while the previous photo fades out.
        $sPrefix = str_replace('_', '-', $this->_sObject);
        $this->_aHtmlIds['main'] = $sPrefix . '-' . $this->_iContentId;
        $this->_aHtmlIds['more_auto_popup'] = $sPrefix . '-ma-popup-' . $this->_iContentId;
        $this->_sJsObjectMoreAuto = 'oMenuMoreAuto' . bx_gen_method_name($this->_sObject) . $this->_iContentId;
    }

    protected function _getMenuItemEditPhoto($aItem)
    {
        return $this->_getMenuItemByNameActions($aItem);
    }

    protected function _getMenuItemDeletePhoto($aItem)
    {
        return $this->_getMenuItemByNameActions($aItem);
    }
}

/** @} */
