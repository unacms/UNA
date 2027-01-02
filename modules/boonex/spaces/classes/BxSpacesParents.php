<?php defined('BX_DOL') or die('hack attempt');

/**
 * A request uses the child's entry ID and the parent's profile ID, just like
 * the parent_space field. Only approved links are visible to existing readers.
 */
class BxSpacesParents
{
    private $_oModule;
    private $_oDb;
    private $_aSelections = [];

    // The form inserts the content row first. The profile gets its ID later.
    public function rememberSelection($iChild, $iParentPid)
    {
        $this->_aSelections[$iChild] = $iParentPid;
    }

    public function afterCreation($iChild)
    {
        $iParentPid = $this->_aSelections[$iChild] ?? 0;
        unset($this->_aSelections[$iChild]);
        return !$iParentPid || $this->select($iChild, $iParentPid);
    }

    public function __construct($oModule)
    {
        $this->_oModule = $oModule;
        $this->_oDb = $oModule->_oDb;
    }

    public function token()
    {
        $sSession = BxDolSession::getInstance()->getId();
        if (!$sSession || !bx_get_logged_profile_id())
            return '';
        return BxDolKey::getInstance()->getNewKey([(int)bx_get_logged_profile_id()], (int)getParam('sys_security_form_token_lifetime'), 'space-link-' . $sSession);
    }

    public function validToken($sToken)
    {
        $sSession = BxDolSession::getInstance()->getId();
        if (!is_string($sToken) || !$sToken || !$sSession || !bx_get_logged_profile_id())
            return false;
        $oKeys = BxDolKey::getInstance();
        if ($oKeys->getKeyData($sToken, 'space-link-' . $sSession) !== [(int)bx_get_logged_profile_id()])
            return false;
        $oKeys->removeKey($sToken);
        return true;
    }

    public function canReview($aSpace)
    {
        if (!$aSpace || $aSpace['status'] !== 'active' || $aSpace['status_admin'] !== 'active'
            || $aSpace['profile_status'] !== 'active' || $this->_oModule->checkAllowedView($aSpace) !== CHECK_ACTION_RESULT_ALLOWED)
            return false;
        // Preview access through an invitation does not qualify for approval.
        $iViewer = (int)bx_get_logged_profile_id();
        if ($iViewer && $this->_oModule->isFanByGroupProfileId($aSpace['profile_id'], $iViewer))
            return true;
        $oPrivacy = BxDolPrivacy::getObjectInstance($this->_oModule->_oConfig->CNF['OBJECT_PRIVACY_VIEW']);
        return $oPrivacy && $oPrivacy->check($aSpace['id'], $iViewer);
    }

    public function canManage($aSpace, $iViewer)
    {
        if (!$iViewer || !$aSpace || empty($aSpace['profile_id']))
            return false;
        if ((int)$aSpace['author'] === (int)$iViewer)
            return true;

        $iSpace = (int)$aSpace['profile_id'];
        if (!$this->_oModule->_oConfig->isAdmins() || !$this->_oModule->isFanByGroupProfileId($iSpace, $iViewer))
            return false;

        $aRole = $this->_oDb->getRoles(['type' => 'by_gf_id', 'group_profile_id' => $iSpace, 'fan_id' => $iViewer]);
        if (empty($aRole['role']) || (!empty($aRole['expired']) && (int)$aRole['expired'] <= time()))
            return false;
        return !$this->_oModule->_oConfig->isRoles() || $this->_oModule->isRole((int)$aRole['role'], BX_BASE_MOD_GROUPS_ROLE_ADMINISTRATOR);
    }

    private function depth($aChild, $aParent)
    {
        if (!$aParent || empty($aParent['profile_id']))
            return false;
        $iDepth = $this->_oDb->parentDepth($aChild['profile_id'], $aParent['profile_id']);
        if (!$iDepth)
            return false;
        if (getParam($this->_oModule->_oConfig->CNF['PARAM_MULTILEVEL_HIERARCHY']) !== 'on'
            && ($iDepth > BX_SPS_LEVELS_LIMIT || ($aChild['id'] && $this->_oDb->getCountEntriesByParent($aChild['id']))))
            return false;
        return $iDepth;
    }

    public function validSelection($iChild, $iParentPid)
    {
        $iViewer = (int)bx_get_logged_profile_id();
        $aChild = $iChild ? $this->_oDb->getContentInfoById($iChild) : ['id' => 0, 'profile_id' => 0, 'parent_space' => 0];
        if (!$aChild || !$iViewer)
            return false;
        if ((int)$aChild['parent_space'] === $iParentPid)
            return true;
        if ($iChild && !$this->canManage($aChild, $iViewer))
            return false;
        if (!$iParentPid)
            return true;
        $aParent = $this->_oDb->getContentInfoByProfileId($iParentPid);
        return $this->depth($aChild, $aParent) && ($this->canManage($aParent, $iViewer)
            || ((string)$aParent['allow_view_to'] === (string)BX_DOL_PG_ALL && $this->canReview($aParent)));
    }

    public function select($iChild, $iParentPid)
    {
        $iViewer = (int)bx_get_logged_profile_id();
        $aNotify = null;
        $bResult = $this->_oDb->withHierarchyLock(function () use ($iViewer, $iChild, $iParentPid, &$aNotify) {
            $aChild = $this->_oDb->getContentInfoById($iChild, true);
            if (!$this->canManage($aChild, $iViewer))
                return false;
            if ((int)$aChild['parent_space'] === $iParentPid)
                return true;
            if (!$iParentPid)
                return $this->_oDb->moveSpace($aChild, 0, 0);

            $aParent = $this->_oDb->getContentInfoByProfileId($iParentPid);
            $iDepth = $this->depth($aChild, $aParent);
            if (!$iDepth)
                return false;
            if ($this->canManage($aParent, $iViewer))
                return $this->_oDb->moveSpace($aChild, $iParentPid, $iDepth);

            // Match the picker. Do not send requests to private spaces by ID.
            if ((string)$aParent['allow_view_to'] !== (string)BX_DOL_PG_ALL || !$this->canReview($aParent))
                return false;
            $aOld = $this->_oDb->getParentRequest($iChild);
            if ($aOld && (int)$aOld['parent_pid'] === $iParentPid
                && $this->canManage($aChild, (int)$aOld['sender_pid']))
                return true;
            if (!$this->_oDb->insertParentRequest($aChild, $iParentPid, $iViewer))
                return false;
            $aNotify = $aParent;
            return true;
        });

        if ($bResult && $aNotify)
            sendMailTemplate('bx_spaces_parent_request', 0, $aNotify['author'], [
                'EntryUrl' => $this->_oModule->_oConfig->getViewEntryUrl($aNotify) . '#bx-space-requests'
            ], BX_EMAIL_NOTIFY);
        return $bResult;
    }

    public function decide($sAction, $iChild, $iParentPid, $iRequest)
    {
        $iViewer = (int)bx_get_logged_profile_id();
        if (!$iViewer || !$iChild || !$iParentPid || !in_array($sAction, ['approve', 'decline', 'cancel', 'detach'], true))
            return false;

        return $this->_oDb->withHierarchyLock(function () use ($sAction, $iChild, $iParentPid, $iRequest, $iViewer) {
            $aChild = $this->_oDb->getContentInfoById($iChild, true);
            $aParent = $this->_oDb->getContentInfoByProfileId($iParentPid);
            if (!$aChild || !$aParent)
                return false;
            $bCancel = $sAction === 'cancel';
            if (!$this->canManage($bCancel ? $aChild : $aParent, $iViewer))
                return false;

            if ($sAction === 'detach')
                return (int)$aChild['parent_space'] === $iParentPid && $this->_oDb->moveSpace($aChild, 0, 0);

            $aRequest = $this->_oDb->getParentRequest($iChild);
            if (!$aRequest || (int)$aRequest['id'] !== $iRequest || (int)$aRequest['parent_pid'] !== $iParentPid)
                return false;
            if ($bCancel || $sAction === 'decline')
                return $this->_oDb->clearParentRequest($iChild);

            if ($sAction !== 'approve' || (int)$aRequest['previous_pid'] !== (int)$aChild['parent_space']
                || !$this->canManage($aChild, (int)$aRequest['sender_pid'])
                || !$this->canReview($aChild))
                return false;

            $iDepth = $this->depth($aChild, $aParent);
            return $iDepth && $this->_oDb->moveSpace($aChild, $iParentPid, $iDepth);
        });
    }
}
