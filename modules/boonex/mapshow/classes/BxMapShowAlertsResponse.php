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

class BxMapShowAlertsResponse extends BxDolAlertsResponse
{
    public function response($oAlert)
    {
        if ($oAlert->sUnit != 'profile' || !in_array($oAlert->sAction, ['delete', 'edit'], true))
            return;

        if (BxDolModuleQuery::getInstance()->isEnabledByName('bx_mapshow'))
            BxDolModule::getInstance('bx_mapshow')->_oDb->withdraw((int)$oAlert->iObject);
    }
}

/** @} */
