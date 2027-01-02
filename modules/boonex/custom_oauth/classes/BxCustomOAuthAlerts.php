<?php defined('BX_DOL') or die('hack attempt');

class BxCustomOAuthAlerts extends BxDolAlertsResponse
{
    public function response($o)
    {
        if ($o->sUnit === 'account' && $o->sAction === 'delete' && BxDolModuleQuery::getInstance()->isEnabledByName('bx_custom_oauth')) {
            BxDolModule::getInstance('bx_custom_oauth')->_oDb->deleteLinks((int)$o->iObject);
        }
    }
}
