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

class BxGuidesGridAdministration extends BxBaseModTextGridAdministration
{
    public function __construct ($aOptions, $oTemplate = false)
    {
        $this->MODULE = 'bx_guides';
        parent::__construct ($aOptions, $oTemplate);
    }
}

/** @} */
