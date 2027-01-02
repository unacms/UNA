<?php defined('BX_DOL') or die('hack attempt');

class BxDolContextContent
{
    public static function reviewers($iContext)
    {
        $oProfile = BxDolProfile::getInstance($iContext);
        if(!$oProfile || !$oProfile->isActive() || !BxDolModuleQuery::getInstance()->isEnabledByName($oProfile->getModule())) {
            return [];
        }

        $oGroup = BxDolModule::getInstance($oProfile->getModule());
        if(!($oGroup instanceof BxBaseModGroupsModule)) {
            return [];
        }

        $aGroup = $oGroup->_oDb->getContentInfoById($oProfile->getContentId());
        if(!$aGroup) {
            return [];
        }

        $aAdmins = $oGroup->serviceGetAdminsToManageContent($iContext);
        $aAdmins[] = (int)$aGroup[$oGroup->_oConfig->CNF['FIELD_AUTHOR']];
        return array_unique(array_filter($aAdmins));
    }

    public static function canReview($iContext)
    {
        $iViewer = bx_get_logged_profile_id();
        return $iViewer && in_array($iViewer, self::reviewers($iContext));
    }

    /**
     * Set the hold in the original write, before a feed or notification can see an active entry.
     * Turning approval off only changes future submissions.
     */
    public static function prepare($oModule, $iContext, &$aValues, $aOld = [], $sKind = 'entry')
    {
        $aConfig = $oModule->_oConfig->CNF;
        $sField = $aConfig['FIELD_STATUS_ADMIN'];
        $oQuery = BxDolContextContentQuery::getInstance();
        $aPrior = $aOld ? $oQuery->getEntry($oModule->getName(), $aOld[$aConfig['FIELD_ID']]) : [];
        $sStatus = $aOld[$sField] ?? 'active';
        if($sStatus == 'hidden') {
            $aValues[$sField] = 'hidden';
            return [];
        }

        $bSite = ($aValues[$sField] ?? '') == 'pending' || ($sStatus == 'pending' && (!$aPrior || $aPrior['site_pending']));
        $bHeld = $aPrior && !$aPrior['approved_datetime'] && $aPrior['context_profile_id'] == $iContext;
        if(!$bHeld && ($iContext <= 0 || !$oQuery->enabled($iContext) || self::canReview($iContext))) {
            if($bSite) {
                $aValues[$sField] = 'pending';
            } elseif($aPrior && $sStatus == 'pending') {
                $aValues[$sField] = 'active';
            }
            return [];
        }

        $aValues[$sField] = 'pending';
        return [
            'module' => $oModule->getName(),
            'object' => $aConfig['OBJECT_CONTENT_INFO'] ?? $oModule->getName(),
            'context' => (int)$iContext,
            'site' => (int)$bSite,
            'kind' => $sKind
        ];
    }

    public static function reviewUrl($iContext)
    {
        return BxDolPermalinks::getInstance()->permalink('page.php?i=manage-context-posts&profile_id=' . (int)$iContext);
    }

    public static function save($aReview, $iId)
    {
        $oQuery = BxDolContextContentQuery::getInstance();
        $aOld = $oQuery->getEntry($aReview['module'], $iId);
        $oQuery->enqueue($aReview, $iId);
        $iContext = $aReview['context'];
        if($aOld && !$aOld['approved_datetime'] && $aOld['context_profile_id'] == $iContext) {
            return;
        }

        $oConnection = BxDolConnection::getObjectInstance('sys_profiles_subscriptions');
        if(!$oConnection) {
            return;
        }

        $sUrl = bx_absolute_url(self::reviewUrl($iContext));
        $aReviewers = self::reviewers($iContext);
        $oConnection->primeConnections($iContext, $aReviewers);
        foreach($aReviewers as $iReviewer) {
            if($oConnection->isConnected($iReviewer, $iContext)) {
                sendMailTemplate('t_ContextReview', 0, $iReviewer, ['review_url' => $sUrl], BX_EMAIL_NOTIFY, true);
            }
        }
    }

    public static function module($sModule)
    {
        if(!BxDolModuleQuery::getInstance()->isEnabledByName($sModule)) {
            return false;
        }

        return BxDolModule::getInstance($sModule);
    }

    public static function approve($iContext, $iReview)
    {
        if(!self::canReview($iContext)) {
            return false;
        }

        $aReview = BxDolContextContentQuery::getInstance()->review($iContext, $iReview);
        $oModule = $aReview ? self::module($aReview['module']) : false;
        return $oModule && self::decide($oModule, $aReview, true);
    }

    // Called only from the module's existing privileged approval action or administration grid.
    // null delegates unrelated entries to their normal flow.
    public static function siteApproval($oModule, $iId)
    {
        $aReview = BxDolContextContentQuery::getInstance()->getEntry($oModule->getName(), $iId);
        if(!$aReview || ($aReview['approved_datetime'] && !$aReview['site_pending'])) {
            return null;
        }

        if($aReview['kind'] == 'entry' ? !$oModule->_isModerator() : !$oModule->isModerator()) {
            return false;
        }

        return self::decide($oModule, $aReview, false);
    }

    protected static function decide($oModule, $aReview, $bGroup)
    {
        $aConfig = $oModule->_oConfig->CNF;
        $sResult = BxDolContextContentQuery::getInstance()->decide($aReview, $aConfig, $bGroup);
        if($sResult != 'released') {
            return $sResult === 'held';
        }

        $iId = (int)$aReview['content_id'];
        if($aReview['kind'] == 'entry') {
            $aEntry = $oModule->_oDb->getContentInfoById($iId, true);
            if($aEntry && $aEntry[$aConfig['FIELD_STATUS']] == 'active') {
                $oModule->onApprove($aEntry);
            }
        }
        elseif($aReview['kind'] == 'repost') {
            $oModule->onRepost($iId);
        } else {
            $oModule->onPublished($iId);
        }

        return true;
    }
}
