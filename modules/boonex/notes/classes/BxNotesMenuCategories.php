<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Notes Notes
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Menu based category list.
 * @see BxDolMenu
 */
class BxNotesMenuCategories extends BxBaseModTextMenuCategories
{
    public function __construct ($aObject, $oTemplate)
    {
        $this->_sModule = 'bx_notes';

        parent::__construct ($aObject, $oTemplate);
    }

    protected function _getExtendedInfo($iId)
    {
        return [];
    }
}

/** @} */
