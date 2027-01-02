<?php defined('BX_DOL') or die('hack attempt');

class BxTravelerAlerts extends BxDolAlertsResponse
{
    public function response($oAlert)
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_traveler')) {
            return;
        }

        $db = BxDolModule::getInstance('bx_traveler')->_oDb;
        if ($oAlert->sUnit === 'profile' && $oAlert->sAction === 'delete') {
            $db->removeProfile((int)$oAlert->iObject);
        }
        if ($oAlert->sUnit === 'sys_profiles_friends' && $oAlert->sAction === 'connection_removed') {
            $db->endFriendship((int)$oAlert->aExtras['initiator'], (int)$oAlert->aExtras['content']);
        }
    }
}
