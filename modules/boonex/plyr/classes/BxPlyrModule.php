<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Plyr Plyr player integration
 * @ingroup     UnaModules
 *
 * @{
 */

class BxPlyrModule extends BxDolModule
{
    function __construct(&$aModule)
    {
        parent::__construct($aModule);
    }

    public function serviceGetSettingsCheckerHelper()
    {
        bx_import('AdTag', $this->_aModule);
        bx_import('FormCheckerHelper', $this->_aModule);
        return 'BxPlyrFormCheckerHelper';
    }
}

/** @} */
