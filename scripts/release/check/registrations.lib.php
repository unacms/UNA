<?php defined('BX_DOL') or die();

/**
 * One-off release check. Only return actions for completely missing registrations.
 * Existing disabled items and partial Reputation configurations belong to the operator.
 */
final class RegistrationCheckQuery
{
    public static function alerts(int $iHandler): array
    {
        return BxDolDb::getInstance()->getAll("SELECT `unit`, `action` FROM `sys_alerts` WHERE `handler_id`=:id", ['id' => $iHandler]);
    }

    public static function feedNames(string $sSet): array
    {
        return BxDolDb::getInstance()->getColumn("SELECT `name` FROM `sys_menu_items` WHERE `set_name`=:set", ['set' => $sSet]);
    }
}

final class RegistrationCheck
{
    public static function reputationState(array $aData, array $aHandlers, array $aAlerts): string
    {
        $iPresent = $iTotal = 0;
        foreach($aData['handlers'] ?? [] as $aRow) {
            ++$iTotal;
            if(isset($aHandlers[$aRow['alert_unit']][$aRow['alert_action']]))
                ++$iPresent;
        }
        if(!$iTotal)
            return 'none';

        foreach($aData['alerts'] ?? [] as $aRow) {
            ++$iTotal;
            if(isset($aAlerts[$aRow['unit']][$aRow['action']]))
                ++$iPresent;
        }

        return !$iPresent ? 'missing' : ($iPresent === $iTotal ? 'complete' : 'partial');
    }

    public static function canApply(array $aKeys, array $aPlan): bool
    {
        return !empty($aKeys) && !array_diff($aKeys, array_keys(array_filter($aPlan)));
    }

    public static function scan(?string $sOnly = null): array
    {
        $oQuery = BxDolModuleQuery::getInstance();
        $oPayments = BxDolPayments::getInstance();
        $sPayment = $oPayments->getActive();
        $bPayment = $sPayment && $oQuery->isEnabledByName($sPayment)
            && bx_is_srv($sPayment, 'get_modules_with_payments') && bx_is_srv($sPayment, 'update_dependent_modules');
        // The ordinary service result is cached for the rest of this PHP process.
        $aPaid = $bPayment ? bx_srv($sPayment, 'get_modules_with_payments', [], 'Module', true) : false;

        $oTimeline = $oQuery->isEnabledByName('bx_timeline') ? BxDolModule::getInstance('bx_timeline') : null;
        $aFeeds = $oTimeline ? RegistrationCheckQuery::feedNames($oTimeline->_oConfig->getObject('menu_set_feeds')) : [];

        $oReputation = $oQuery->isEnabledByName('bx_reputation') ? BxDolModule::getInstance('bx_reputation') : null;
        $aHandlers = $aAlerts = $aPlan = [];
        if($oReputation) {
            $iHandler = $oReputation->_oDb->getAlertHandlerId();
            if(!$iHandler)
                throw new RuntimeException('Missing Reputation alert handler');
            foreach($oReputation->_oDb->getHandlers(['type' => 'all']) as $aRow)
                $aHandlers[$aRow['alert_unit']][$aRow['alert_action']] = true;
            foreach(RegistrationCheckQuery::alerts($iHandler) as $aRow)
                $aAlerts[$aRow['unit']][$aRow['action']] = true;
        }

        foreach($oQuery->getModulesBy(['type' => 'modules', 'active' => 1]) as $aModule) {
            $sName = $aModule['name'];
            if($sOnly !== null && $sName !== $sOnly)
                continue;
            $sUri = $aModule['uri'];
            if(is_array($aPaid) && !in_array($sName, $aPaid, true) && bx_is_srv($sName, 'get_payment_data')) {
                $aData = bx_srv($sName, 'get_payment_data');
                if(($aData['name'] ?? '') === $sName)
                    $aPlan['payment:' . $sName] = static fn() => bx_srv($sPayment, 'update_dependent_modules', [$sName, true]);
            }

            $bContext = $oQuery->isModuleContext($sName);
            if($oTimeline && $bContext && !in_array($sUri, $aFeeds, true))
                $aPlan['feed:' . $sName] = static fn() => $oTimeline->serviceFeedsMenuAdd($sName);

            if(!$oReputation || !($bContext || $oQuery->isModuleContent($sName)) || !bx_is_srv($sName, 'get_reputation_data'))
                continue;

            $sState = self::reputationState((array)bx_srv($sName, 'get_reputation_data'), $aHandlers, $aAlerts);
            if($sState === 'missing')
                $aPlan['reputation:' . $sName] = static fn() => $oReputation->serviceAddHandlers($sUri);
            elseif($sState === 'partial')
                $aPlan['reputation:' . $sName] = null;
        }

        ksort($aPlan);
        return $aPlan;
    }
}
