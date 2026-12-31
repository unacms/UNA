<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    BaseGroups Base classes for groups modules
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Group profile forms functions
 */
class BxBaseModGroupsFormsEntryHelper extends BxBaseModProfileFormsEntryHelper
{
    // A confirmed batch goes through the same per-person invitation and notification hooks.
    const INVITE_BATCH_MAX = 50;
    const INVITE_SEARCH_PAGES = 4;
    protected $_aInviteRecipients;

    public function __construct($oModule)
    {
        parent::__construct($oModule);
    }
    
    public function getObjectFormInvite ($sDisplay = false)
    {
    	$CNF = &$this->_oModule->_oConfig->CNF;

        if($sDisplay === false)
            $sDisplay = $CNF['OBJECT_FORM_ENTRY_DISPLAY_INVITE'];

        $oForm = BxDolForm::getObjectInstance($CNF['OBJECT_FORM_ENTRY'], $sDisplay, $this->_oModule->_oTemplate);
        if($this->_bAjaxMode)
            $oForm->setAjaxMode($this->_bAjaxMode);

        if($this->_bAbsoluteActionUrl)
            $this->_setAbsoluteActionUrl('edit', $oForm);

        return $oForm;
    }

    protected function getInviteRecipients($sAudience, $iContext, $iLimit, $iAfter, &$iNext)
    {
        $iInviter = bx_get_logged_profile_id();
        if(!$iInviter || !$iContext)
            return [];

        $aTypes = [];
        $aFavorites = $sAudience === 'favorites' ? BxDolFavorite::getSystems() : [];
        foreach(bx_srv('system', 'get_modules_by_type', ['profile']) as $aModule) {
            $sName = $aModule['name'];
            if(!bx_srv($sName, 'act_as_profile'))
                continue;

            $aTypes[$sName] = '';
            if($sAudience === 'favorites') {
                $sObject = BxDolModule::getInstance($sName)->_oConfig->CNF['OBJECT_FAVORITES'] ?? '';
                $aFavorite = $aFavorites[$sObject] ?? [];
                if(!empty($aFavorite['is_on']))
                    $aTypes[$sName] = $aFavorite['table_track'];
            }
        }

        $aRecipients = [];
        $iNext = 0;
        // Limit work when member-specific privacy hooks reject many candidates.
        for($iPage = 0; $iPage < self::INVITE_SEARCH_PAGES; $iPage++) {
            $aIds = $this->_oModule->_oDb->getInviteCandidates($sAudience, $iInviter, $iContext, $aTypes, $iAfter, $iLimit);
            foreach($aIds as $iId) {
                $oProfile = BxDolProfile::getInstance($iId);
                if($oProfile && $oProfile->checkAllowedProfileView() === CHECK_ACTION_RESULT_ALLOWED &&
                    $oProfile->checkAllowedProfileContact() === CHECK_ACTION_RESULT_ALLOWED)
                    $aRecipients[] = (int)$iId;
                if(count($aRecipients) >= $iLimit)
                    return $aRecipients;
            }
            if(count($aIds) < $iLimit)
                return $aRecipients;
            $iAfter = (int)end($aIds);
        }
        $iNext = $iAfter;
        return $aRecipients;
    }

    /** Preview is read-only. A changed audience always needs a new confirmation. */
    protected function prepareInviteAudience($oForm, $iContentId)
    {
        $sAudience = $oForm->getCleanValue('invite_audience');
        if($sAudience === '' || $sAudience === false || $sAudience === null) {
            if(!$oForm->getCleanValue('invite_revision'))
                return true;

            $oForm->aInputs['invite_revision']['value'] = '';
            $oForm->aInputs['invite_cursor']['value'] = '';
            $oForm->aInputs['initial_members']['value'] = [];
            return false;
        }

        if(!is_string($sAudience) || !isset($oForm->aInputs['invite_audience']['values'][$sAudience]))
            return false;

        $oContext = BxDolProfile::getInstanceByContentAndType($iContentId, $this->_oModule->getName());
        if(!$oContext)
            return false;

        $iLimit = min(self::INVITE_BATCH_MAX, max(1, (int)getParam('sys_profiles_search_limit')));
        // Keep the last scanned private profile ID out of the form. A cursor
        // only resumes discovery, never authorization or confirmation.
        $aScope = [bx_get_logged_profile_id(), $oContext->id(), $sAudience];
        $sCursor = $oForm->getCleanValue('invite_cursor');
        $iAfter = 0;
        if($sCursor) {
            $aScan = BxDolSession::getInstance()->getValue('invite_audience_scan');
            if($aScan && $aScan['scope'] === $aScope && $aScan['cursor'] === $sCursor)
                $iAfter = $aScan['after'];
            else
                $oForm->aInputs['invite_cursor']['value'] = '';
        }
        $aIds = $this->getInviteRecipients($sAudience, $oContext->id(), $iLimit + 1, $iAfter, $iNext);
        $bMore = count($aIds) > $iLimit;
        if($bMore)
            array_pop($aIds);

        $aMembers = &$oForm->aInputs['initial_members'];
        if(!$aIds) {
            $aMembers['value'] = [];
            $oForm->aInputs['invite_revision']['value'] = '';
            if($iNext) {
                $sCursor = bin2hex(random_bytes(16));
                BxDolSession::getInstance()->setValue('invite_audience_scan', ['scope' => $aScope, 'cursor' => $sCursor, 'after' => $iNext]);
                $oForm->aInputs['invite_cursor']['value'] = $sCursor;
                $oForm->aInputs['do_submit']['value'] = _t('_sys_show_more');
            }
            else {
                $oForm->aInputs['invite_cursor']['value'] = '';
                if($iAfter)
                    BxDolSession::getInstance()->unsetValue('invite_audience_scan');
                $aMembers['error'] = _t('_sys_form_profile_input_audience_empty');
            }
            return false;
        }

        $sRevision = hash('sha256', json_encode([$aScope, $aIds]));
        $aSelected = $oForm->getCleanValue('initial_members');
        if($this->_bIsApi && is_string($aSelected))
            $aSelected = explode(',', $aSelected);
        if($oForm->getCleanValue('invite_revision') === $sRevision && (!$aSelected || $aSelected === [''])) {
            $aMembers['value'] = [];
            $aMembers['error'] = _t('_Enter_value_here');
            return false;
        }
        if($oForm->getCleanValue('invite_revision') === $sRevision && is_array($aSelected)) {
            if(count($aSelected) <= $iLimit && count(array_filter($aSelected, 'is_scalar')) === count($aSelected)
                && !array_diff($aSelected, $aIds)) {
                $aSelected = array_unique($aSelected);
                $this->_aInviteRecipients = array_map('intval', $aSelected);
                return true;
            }
        }

        $oForm->aInputs['invite_revision']['value'] = $sRevision;
        $aMembers['value'] = $aIds;
        $aMembers['info'] = $bMore ? _t('_sys_form_profile_input_audience_more', $iLimit) : _t('_sys_form_profile_input_audience_review');
        $aMembers['caption'] = _t('_sys_form_profile_input_audience_count', count($aIds));
        $oForm->aInputs['do_submit']['value'] = _t('_sys_send');
        return false;
    }


    public function inviteForm ($iContentId, $sDisplay = false, $sCheckFunction = false, $bErrorMsg = true)
    {
        if (!$sCheckFunction)
            $sCheckFunction = 'checkAllowedInvite';

        $CNF = &$this->_oModule->_oConfig->CNF;

        // get content data and profile info
        list($oProfile, $aContentInfo) = $this->_getProfileAndContentData($iContentId);

        if(!$aContentInfo)
            return $bErrorMsg ? ($this->_bIsApi ? [bx_api_get_msg('_sys_txt_error_entry_is_not_defined')] : MsgBox('_sys_txt_error_entry_is_not_defined')) : '';

        // check access
        if(($sMsg = $this->_oModule->$sCheckFunction($aContentInfo)) !== CHECK_ACTION_RESULT_ALLOWED)
            return $bErrorMsg ? ($this->_bIsApi ? [bx_api_get_msg($sMsg)] : MsgBox($sMsg)) : '';

        // check and display form
        $oForm = $this->getObjectFormInvite($sDisplay);

        if(!$oForm)
            return $bErrorMsg ? ($this->_bIsApi ? [bx_api_get_msg('_sys_txt_error_occured')] : MsgBox(_t('_sys_txt_error_occured'))) : '';

        $this->_aInviteRecipients = null;
        $bAudience = !empty($CNF['INVITE_AUDIENCES']) && bx_get_logged_profile_id()
            && isset($oForm->aInputs['initial_members'], $oForm->aInputs['do_submit'])
            && BxDolForm::isVisible($oForm->aInputs['initial_members']);
        if($bAudience) {
            $oForm->aInputs = [
                'invite_audience' => [
                    'type' => 'select', 'name' => 'invite_audience', 'caption' => _t('_sys_form_profile_input_audience_choose'),
                    'values' => [
                        '' => _t('_sys_form_profile_input_audience_manual'),
                        'friends' => _t('_sys_menu_item_title_con_friends'),
                        'followers' => _t('_sys_menu_item_title_con_followers'),
                        'favorites' => _t('_sys_form_profile_input_audience_favorites'),
                    ],
                ],
                'invite_cursor' => ['type' => 'hidden', 'name' => 'invite_cursor', 'value' => ''],
                'invite_revision' => ['type' => 'hidden', 'name' => 'invite_revision', 'value' => ''],
            ] + $oForm->aInputs;

            // A cleared picker can start another preview or return to individual selection.
            $oForm->aInputs['initial_members']['required'] = 0;
            if($oForm->getCleanValue('invite_audience') || $oForm->getCleanValue('invite_revision'))
                unset($oForm->aInputs['initial_members']['checker']);
        }

        $oForm->initChecker($aContentInfo);
        if (!$oForm->isSubmittedAndValid() || ($bAudience && !$this->prepareInviteAudience($oForm, $iContentId)))
            return $this->_bIsApi ? [bx_api_get_block('form', $oForm->getCodeAPI(), ['ext' => ['name' => $this->_oModule->getName(), 'request' => ['url' => '/api.php?r=' . $this->_oModule->getName() . '/entity_invite&params[]=' . $iContentId . '&params[]=' . $sDisplay, 'immutable' => true]]])] : $oForm->getCode();

        $this->onDataInviteBefore($aContentInfo[$CNF['FIELD_ID']], $aContentInfo);

        if (!$oForm->update($aContentInfo[$CNF['FIELD_ID']])) {
            if (!$oForm->isValid())
                return $this->_bIsApi ? [bx_api_get_block('form', $oForm->getCodeAPI(), ['ext' => ['name' => $this->_oModule->getName(), 'request' => ['url' => '/api.php?r=' . $this->_oModule->getName() . '/entity_invit&params[]=' . $iContentId . '&params[]=' . $sDisplay, 'immutable' => true]]])] : $oForm->getCode();
            else
                return $this->_bIsApi ?  [bx_api_get_msg('_sys_txt_error_entry_update')] : MsgBox(_t('_sys_txt_error_entry_update'));
        }

        list($oProfile, $aContentInfo) = $this->_getProfileAndContentData($iContentId);

        $sResult = $this->onDataInviteAfter($aContentInfo[$CNF['FIELD_ID']], $aContentInfo);
        if($sResult)
            return $sResult;

        // Perform ACL action
        $this->_oModule->$sCheckFunction($aContentInfo, true);

        // Redirect
         if (bx_is_api())
            return [$this->redirectAfterEdit($aContentInfo)];
        else
        $this->redirectAfterEdit($aContentInfo);
    }

    protected function _getProfileAndContentData ($iContentId)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $aContentInfo = $this->_oModule->_oDb->getContentInfoById($iContentId);
        if(!$aContentInfo)
            return array(false, false);

        $oProfile = BxDolProfile::getInstanceMagic($aContentInfo[$CNF['FIELD_AUTHOR']]);
        return array($oProfile, $aContentInfo);
    }

    protected function _processPermissionsCheckForViewDataForm ($aContentInfo, $oProfile)
    {
        $sMsg = parent::_processPermissionsCheckForViewDataForm ($aContentInfo, $oProfile);

        $oPrivacy = BxDolPrivacy::getObjectInstance($this->_oModule->_oConfig->CNF['OBJECT_PRIVACY_VIEW']);
        if ($sMsg && $oPrivacy->isPartiallyVisible($aContentInfo[$this->_oModule->_oConfig->CNF['FIELD_ALLOW_VIEW_TO']]))
            return '';

        return $sMsg;
    }

    public function onDataAddAfter ($iAccountId, $iContentId)
    {
        if($s = parent::onDataAddAfter($iAccountId, $iContentId))
            return $s;

        $oGroupProfile = BxDolProfile::getInstanceByContentAndType($iContentId, $this->_oModule->_oConfig->getName());
        if(!$oGroupProfile)
            return '';

        $mInitialMembers = bx_get('initial_members');
        if($this->_bIsApi && $mInitialMembers && is_string($mInitialMembers))
            $mInitialMembers = explode(',', $mInitialMembers);

        $this->makeAuthorAdmin($oGroupProfile, $mInitialMembers);

        $this->inviteMembers($oGroupProfile, $mInitialMembers);

        return '';
    }

    public function onDataEditAfter ($iContentId, $aContentInfo, $aTrackTextFieldsChanges, $oProfile, $oForm)
    {
        if($s = parent::onDataEditAfter($iContentId, $aContentInfo, $aTrackTextFieldsChanges, $oProfile, $oForm))
            return $s;

        $oGroupProfile = BxDolProfile::getInstanceByContentAndType($iContentId, $this->_oModule->_oConfig->getName());
        if(!$oGroupProfile)
            return ''; 

        $this->inviteMembers ($oGroupProfile, bx_get('initial_members'));

        return '';
    }

    public function onDataInviteBefore ($iContentId, $aContentInfo)
    {
        return '';
    }

    public function onDataInviteAfter ($iContentId, $aContentInfo)
    {
        $oGroupProfile = BxDolProfile::getInstanceByContentAndType($iContentId, $this->_oModule->_oConfig->getName());
        if(!$oGroupProfile)
            return '';

        $this->inviteMembers($oGroupProfile, $this->_aInviteRecipients ?? bx_get('initial_members'));

        return '';
    }   
    
    protected function redirectAfterEdit($aContentInfo, $sUrl = '')
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $sUrl = '';
        if(bx_get('initial_members')) {
            if(isset($CNF['URL_ENTRY_MANAGE']))
                $sUrl = $CNF['URL_ENTRY_MANAGE'];
            else if(isset($CNF['URL_ENTRY_FANS']))
                $sUrl = $CNF['URL_ENTRY_FANS'];

            $sUrl = bx_append_url_params($sUrl, ['profile_id' => $aContentInfo['profile_id']]);
        }
        else
            $sUrl = 'page.php?i=' . $CNF['URI_VIEW_ENTRY'] . '&id=' . $aContentInfo[$CNF['FIELD_ID']];

        /**
         * @hooks
         * @hookdef hook-bx_base_groups-redirect_after_edit '{module_name}', 'redirect_after_edit' - hook to override redirect URL which is used after content changing
         * It's equivalent to @ref hook-bx_base_general-redirect_after_edit
         * @hook @ref hook-bx_base_groups-redirect_after_edit
         */
        bx_alert($this->_oModule->getName(), 'redirect_after_edit', 0, false, [
            'content' => $aContentInfo,
            'override_result' => &$sUrl,
        ]);

        if($this->_bIsApi)
            return bx_api_get_block('redirect', ['uri' => bx_api_get_relative_url(BxDolPermalinks::getInstance()->permalink($sUrl))]);

        $this->_redirectAndExit($sUrl);
    }
    
    public function onDataDeleteAfter ($iContentId, $aContentInfo, $oProfile)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $oGroupProfile = BxDolProfile::getInstanceByContentAndType($iContentId, $this->_oModule->_oConfig->getName());

        if(isset($CNF['TABLE_QUESTIONS'], $CNF['TABLE_ANSWERS']))
            $this->_oModule->_oDb->deleteQuestionnaires($iContentId);

        if ($oGroupProfile && isset($CNF['TABLE_ADMINS']))
            $this->_oModule->_oDb->deleteAdminsByGroupId($oGroupProfile->id());

        if (isset($CNF['OBJECT_CONNECTIONS']) && $oGroupProfile && ($oConnection = BxDolConnection::getObjectInstance($CNF['OBJECT_CONNECTIONS'])))
            $oConnection->onDeleteInitiatorAndContent($oGroupProfile->id());

        if((isset($CNF['OBJECT_PRIVACY_VIEW']) && $oPrivacyView = BxDolPrivacy::getObjectInstance($CNF['OBJECT_PRIVACY_VIEW'])) !== false)
            $oPrivacyView->deleteGroupCustomByContentId($iContentId);

        if((isset($CNF['OBJECT_PRIVACY_POST']) && $oPrivacyPost = BxDolPrivacy::getObjectInstance($CNF['OBJECT_PRIVACY_POST'])) !== false)
            $oPrivacyPost->deleteGroupCustomByContentId($iContentId);

        return '';
    }

    protected function inviteMembers ($oGroupProfile, $aInitialProfiles)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        if(empty($CNF['OBJECT_CONNECTIONS']) || !$aInitialProfiles)
            return;

        $oConnection = BxDolConnection::getObjectInstance($CNF['OBJECT_CONNECTIONS']);
        if(!$oConnection)
            return;

        $iGroupId = $oGroupProfile->id();

        if (!is_array($aInitialProfiles))
			$aInitialProfiles = [$aInitialProfiles];
        
        // insert invited members, so they will join without confirmation
        foreach($aInitialProfiles as $iProfileId) {
            $oProfile = BxDolProfile::getInstance($iProfileId);
            if(!$oProfile)
                continue;

            if($oConnection->isConnected($iGroupId, $iProfileId, true) || $oConnection->isConnected($iGroupId, $iProfileId))
                continue;

            $this->_oModule->serviceAddMutualConnection ($iGroupId, $iProfileId, true);            
        }
    }

    /**
     * Make author admin if their is in initial invitations list
     * @param $oGroupProfile group id
     * @param $aInitialProfiles array of initial profile ids
     * @return nothing
     */ 
    protected function makeAuthorAdmin ($oGroupProfile, $aInitialProfiles)
    {
        $iAuthorProfileId = 0;
        if($oGroupProfile && ($sModule = $oGroupProfile->getModule()) && ($sMethod = 'get_author') && bx_is_srv($sModule, $sMethod))
            $iAuthorProfileId = bx_srv($sModule, $sMethod, [$oGroupProfile->getContentId()]);
        if(!$iAuthorProfileId)
            return;

        if(!is_array($aInitialProfiles))
            $aInitialProfiles = [];
        if(!in_array($iAuthorProfileId, $aInitialProfiles))
            $aInitialProfiles[] = $iAuthorProfileId;

        $this->makeAdmin($iAuthorProfileId, $oGroupProfile, $aInitialProfiles);
    }

    /**
     * Make profile admin if he is in initial invitations list
     * @param $iProfileId profile id
     * @param $oGroupProfile group id
     * @param $aInitialProfiles array of initial profile ids
     * @return nothing
     */ 
    protected function makeAdmin ($iProfileId, $oGroupProfile, $aInitialProfiles)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        if (!isset($CNF['OBJECT_CONNECTIONS']) || !$CNF['OBJECT_CONNECTIONS'] || !is_array($aInitialProfiles) || !in_array($iProfileId, $aInitialProfiles))
            return;

        if (!($oConnection = BxDolConnection::getObjectInstance($CNF['OBJECT_CONNECTIONS'])))
            return;

        if (!$oConnection->isConnected($oGroupProfile->id(), (int)$iProfileId))
            $oConnection->addConnection($oGroupProfile->id(), (int)$iProfileId);
        if (!$oConnection->isConnected((int)$iProfileId, $oGroupProfile->id()))
            $oConnection->addConnection((int)$iProfileId, $oGroupProfile->id());

        if (!$this->_oModule->_oDb->isAdmin ($oGroupProfile->id(), $iProfileId))
            $this->_oModule->_oDb->toAdmins ($oGroupProfile->id(), $iProfileId);
    }
}

/** @} */
