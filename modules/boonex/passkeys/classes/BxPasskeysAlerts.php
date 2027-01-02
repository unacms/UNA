<?php defined('BX_DOL') or die('hack attempt');

class BxPasskeysAlerts extends BxDolAlertsResponse
{
    public function response($o)
    {
        if ($o->sUnit == 'account' && $o->sAction == 'delete' && BxDolModuleQuery::getInstance()->isEnabledByName('bx_passkeys')) {
            BxDolModule::getInstance('bx_passkeys')->_oDb->revoke((int)$o->iObject);
        }
    }
}
