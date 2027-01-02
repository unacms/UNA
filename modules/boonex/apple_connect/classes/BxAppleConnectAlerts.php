<?php defined('BX_DOL') or die('hack attempt');

class BxAppleConnectAlerts extends BxDolAlertsResponse
{
    public function response($o)
    {
        if ($o->sUnit === 'account' && $o->sAction === 'delete' && BxDolModuleQuery::getInstance()->isEnabledByName('bx_apple_connect')) {
            BxDolModule::getInstance('bx_apple_connect')->_oDb->unlinkAccount((int)$o->iObject);
        }
    }
}
