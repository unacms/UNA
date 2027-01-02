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
 * 'Guides manage tools' menu.
 */
class BxGuidesMenuManageTools extends BxBaseModTextMenuManageTools
{

    public function __construct($aObject, $oTemplate = false)
    {
        $this->MODULE = 'bx_guides';
        parent::__construct($aObject, $oTemplate);
    }
}

/** @} */
