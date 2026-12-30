<?php defined('BX_DOL') or die('hack attempt');

class BxDolCronAccountSuspensions extends BxDolCron
{
    public function processing()
    {
        foreach (BxDolProfileQuery::getInstance()->getDueAccountSuspensions() as $aRow) {
            $oProfile = BxDolProfile::getInstance($aRow['id']);
            if ($oProfile) {
                $oProfile->setAccountSuspension(null, (int)$aRow['account_suspended_until']);
            }
        }
    }
}
