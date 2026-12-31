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
 * View entry menu
 */
class BxNotesMenuView extends BxBaseModTextMenuView
{
    public function __construct($aObject, $oTemplate = false)
    {
        $this->MODULE = 'bx_notes';
        parent::__construct($aObject, $oTemplate);
    }
}

/** @} */
