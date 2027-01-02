<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Guides Guides
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Menu based category list.
 * @see BxDolMenu
 */
class BxGuidesMenuCategories extends BxBaseModTextMenuCategories
{
    public function __construct ($aObject, $oTemplate)
    {
        $this->_sModule = 'bx_guides';

        parent::__construct ($aObject, $oTemplate);
    }

    protected function _getExtendedInfo($iId)
    {
        return [];
    }
}

/** @} */
