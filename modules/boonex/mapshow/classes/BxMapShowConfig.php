<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    MapShow Members Map
 * @ingroup     UnaModules
 *
 * @{
 */

class BxMapShowConfig extends BxBaseModGeneralConfig
{
    public function __construct($aModule)
    {
        parent::__construct($aModule);
        $this->CNF = ['TABLE_ENTRIES' => $aModule['db_prefix'] . 'shares'];
    }
}

/** @} */
