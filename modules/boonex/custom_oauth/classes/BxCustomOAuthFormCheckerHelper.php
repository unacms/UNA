<?php defined('BX_DOL') or die('hack attempt');

class BxCustomOAuthFormCheckerHelper
{
    public function checkProviders($sValue): bool
    {
        if (!is_string($sValue) || !is_object($oSettings = json_decode($sValue, false, 5))) {
            return false;
        }

        return count((array)$oSettings) === count(BxCustomOAuthProvider::configured($sValue));
    }
}
