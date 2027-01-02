<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

class BxAutomatorCron extends BxDolCron
{
    public function processing()
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_automator')) {
            return;
        }

        $oDb = BxDolModule::getInstance('bx_automator')->_oDb;
        $iLimit = min(100, max(1, (int)getParam('bx_automator_batch')));
        $oFailure = null;
        foreach (['welcome', 'inactive'] as $sRule) {
            try {
                $iDays = (int)getParam('bx_automator_' . $sRule);
                $this->runRule($oDb, $sRule, $iDays, $iLimit, time());
            } catch (Throwable $oError) {
                $oFailure ??= $oError;
            }
        }
        // Give each rule a turn and still report failure to the cron monitor.
        if ($oFailure) {
            throw $oFailure;
        }
    }

    protected function runRule($oDb, $sRule, $iDays, $iLimit, $iNow)
    {
        $aProgress = $oDb->getProgress($sRule);
        $iDays = $iDays > 0 && $iDays <= 9999 ? $iDays : 0;
        $iCutoff = $iDays ? max(0, $iNow - $iDays * 86400) : 0;
        if (!$aProgress || (int)$aProgress['days'] !== $iDays) {
            $oDb->startRule($sRule, $iDays, $iCutoff);
            return;
        }
        if (!$iDays || $iCutoff < $aProgress['stamp']) {
            return;
        }

        $aBatch = $oDb->getBatch($aProgress, $iCutoff, $iLimit);
        foreach ($aBatch as $aEvent) {
            $iAccount = (int)$aEvent['id'];
            $iStamp = (int)$aEvent['stamp'];
            $sEmail = $oDb->getRecipient($sRule, $iAccount, $iStamp, $iCutoff);
            // sys_queue_email.email holds 64 characters. sendMail splits comma lists.
            $bEligible = $sEmail && get_mb_len($sEmail) <= 64 && bx_mb_strpos($sEmail, ',') === false
                && filter_var($sEmail, FILTER_VALIDATE_EMAIL);
            $aEmail = $bEligible ? $this->prepareEmail($sRule, $iAccount) : null;

            if (!$oDb->advance($aProgress, $iStamp, $iAccount)) {
                return;
            }
            $aProgress['stamp'] = $iStamp;
            $aProgress['account'] = $iAccount;

            if ($aEmail && !BxDolQueueEmail::getInstance()->addForSubscriber($iAccount, $sEmail, $aEmail['Subject'], $aEmail['Body'])) {
                throw new RuntimeException('Unable to queue Automator email for ' . $sRule);
            }
        }

        if (count($aBatch) < $iLimit && $iCutoff > $aProgress['stamp']) {
            $oDb->advance($aProgress, $iCutoff, 0);
        }
    }

    protected function prepareEmail($sRule, $iAccount)
    {
        $aEmail = BxDolEmailTemplates::getInstance()->parseTemplate('bx_automator_' . $sRule, [], $iAccount);
        if (!$aEmail || empty($aEmail['Subject']) || empty($aEmail['Body']) || bx_mb_strpos($aEmail['Body'], '{unsubscribe}') === false) {
            throw new RuntimeException('Invalid Automator template or missing unsubscribe marker for ' . $sRule);
        }

        return $aEmail;
    }
}
