<?php defined('BX_DOL') or die('hack attempt');

class BxReferralsAlerts extends BxDolAlertsResponse
{
    public function response($oAlert)
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_referrals')) {
            return;
        }

        $db = BxDolModule::getInstance('bx_referrals')->_oDb;
        if ($oAlert->sUnit === 'profile' && $oAlert->sAction === 'delete') {
            $db->removeProfile((int)$oAlert->iObject);
        }
        if ($oAlert->sUnit === 'bx_groups_fans' && $oAlert->sAction === 'connection_removed') {
            $db->removeMembership((int)$oAlert->aExtras['content'], (int)$oAlert->aExtras['initiator']);
        }
    }
}
