<?php defined('BX_DOL') or die('hack attempt');

class BxAppointmentsAlerts extends BxDolAlertsResponse
{
    public function response($alert)
    {
        if ($alert->sUnit === 'profile' && $alert->sAction === 'delete'
            && BxDolModuleQuery::getInstance()->isEnabledByName('bx_appointments')) {
            BxDolModule::getInstance('bx_appointments')->_oDb->removeProfile((int)$alert->iObject);
        }
    }
}
