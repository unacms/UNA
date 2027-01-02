<?php defined('BX_DOL') or die('hack attempt');

class BxAssessmentsAlerts extends BxDolAlertsResponse
{
    public function response($alert)
    {
        if ($alert->sUnit === 'profile' && $alert->sAction === 'delete'
            && BxDolModuleQuery::getInstance()->isEnabledByName('bx_assessments')) {
            BxDolModule::getInstance('bx_assessments')->_oDb->removeProfile((int)$alert->iObject);
        }
    }
}
