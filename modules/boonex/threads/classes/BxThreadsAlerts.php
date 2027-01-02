<?php defined('BX_DOL') or die('hack attempt');

class BxThreadsAlerts extends BxDolAlertsResponse
{
    public function response($alert)
    {
        if ($alert->sUnit === 'profile' && $alert->sAction === 'delete'
            && BxDolModuleQuery::getInstance()->isEnabledByName('bx_threads')) {
            BxDolModule::getInstance('bx_threads')->_oDb->removeProfile((int)$alert->iObject);
        }
    }
}
