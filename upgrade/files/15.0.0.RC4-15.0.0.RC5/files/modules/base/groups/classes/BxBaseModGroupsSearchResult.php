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

class BxBaseModGroupsSearchResult extends BxBaseModProfileSearchResult
{    
    protected $_bViewerVisibilityConditionAdded = false;

    public function __construct($sMode = '', $aParams = array())
    {
        if (!isset($aParams['unit_views'])) {
            if (!is_array($aParams))
                $aParams = [];
            $aParams['unit_views'] = array('gallery' => 'unit.html', 'showcase' => 'unit_with_cover_showcase.html');
        }
        parent::__construct($sMode, $aParams);
    }

    public function displaySearchBox ($sContent, $sPaginate = '')
    {
        $aResult = parent::displaySearchBox($sContent, $sPaginate);

        if(!empty($aResult['content']) && $this->oModule->_oConfig->getJsClass('main') != '') {
            $this->oModule->_oTemplate->addJs(['modules/base/groups/js/|main.js', 'main.js']);

            $aResult['content'] = $this->oModule->_oTemplate->getJsCode('main', [
                'sModule' => $this->oModule->getName()
            ], [
                'wrap' => true,
                'mask' => "if(window['{object}'] == undefined) window['{object}'] = new {class}({params});"
            ]) . $aResult['content'];
        }
        
        return $aResult;
    }

    public function processingAPI ($bForceGetData = false) 
    {
        $aResult = parent::processingAPI($bForceGetData);

        switch($this->_sMode) {
            case 'created_entries':
                if(isset($this->_aParams['author']))
                    $aResult['params']['author'] = $this->_aParams['author'];
                break;

            case 'joined_entries':
                if(isset($this->_aParams['joined_profile']))
                    $aResult['params']['joined_profile'] = $this->_aParams['joined_profile'];
                break;

            case 'followed_entries':
                if(isset($this->_aParams['followed_profile']))
                    $aResult['params']['followed_profile'] = $this->_aParams['followed_profile'];
                break;

            case 'context':
                if(isset($this->_aParams['context']))
                    $aResult['params']['context'] = $this->_aParams['context'];
                break;

            case 'connections':
                foreach(['object', 'type', 'profile', 'profile2', 'mutual'] as $sParam)
                    if(isset($this->_aParams[$sParam]))
                        $aResult['params'][$sParam] = $this->_aParams[$sParam];
                break;
        }
        
        return $aResult;
    }

    public function setConditionParams()
    {
        if (!$this->isError && !$this->_bViewerVisibilityConditionAdded && !empty($this->oModule)) {
            $this->addConditionsForPrivateContent($this->oModule->_oConfig->CNF, null);
        }

        parent::setConditionParams();
    }

    protected function addConditionsForPrivateContent($CNF, $oProfile, $aCustomGroup = array()) 
    {
        $bCanApply = !$this->_bViewerVisibilityConditionAdded
            && !empty($CNF['OBJECT_PRIVACY_VIEW'])
            && !empty($CNF['TABLE_ENTRIES'])
            && !empty($CNF['FIELD_ALLOW_VIEW_TO']);
        $oPrivacy = $bCanApply ? BxDolPrivacy::getObjectInstance($CNF['OBJECT_PRIVACY_VIEW']) : false;
        if (!$oPrivacy) {
            return;
        }

        $iViewerId = (int)bx_get_logged_profile_id();
        $bIsModerator = $iViewerId > 0 && $this->oModule->_isModeratorForProfile(false, $iViewerId);
        $bAllowedViewAcl = $bIsModerator || $this->_isViewerAllowedViewEntry($iViewerId);

        $aMembershipInfo = BxDolAcl::getInstance()->getMemberMembershipInfo($iViewerId);
        $iViewerLevelId = (int)($aMembershipInfo['id'] ?? 0);

        $aPublicGroups = $this->_collectAllowedPublicPrivacyGroups($oPrivacy, $oProfile, $aCustomGroup, $iViewerId, $iViewerLevelId);

        $sTableFans = '';
        if (!empty($CNF['OBJECT_CONNECTIONS']) && ($oConnection = BxDolConnection::getObjectInstance($CNF['OBJECT_CONNECTIONS'])) !== false) {
            $sTableFans = (string)$oConnection->getTable();
        }

        $sSqlPart = $this->oModule->_oDb->getViewVisibilityAsSQLPart([
            'table' => $CNF['TABLE_ENTRIES'],
            'field_id' => $CNF['FIELD_ID'] ?? 'id',
            'field_author' => $CNF['FIELD_AUTHOR'] ?? '',
            'field_privacy' => $CNF['FIELD_ALLOW_VIEW_TO'],
            'profile_table' => ($this->aCurrent['table'] ?? '') === 'sys_profiles' ? 'sys_profiles' : '',
            'viewer_id' => $iViewerId,
            'is_moderator' => $bIsModerator,
            'is_admin' => $iViewerId > 0 && isAdmin(),
            'allowed_view_acl' => $bAllowedViewAcl,
            'privacy_object' => $CNF['OBJECT_PRIVACY_VIEW'],
            'public_groups' => $aPublicGroups,
            'viewer_level_id' => $iViewerLevelId,
            'memberships_selected_active' => $this->_isPrivacyGroupActive($oPrivacy, BX_DOL_PG_MEMBERSHIPS_SELECTED),
            'table_fans' => $sTableFans,
            'table_invites' => $CNF['TABLE_INVITES'] ?? '',
        ]);

        if ($sSqlPart !== '') {
            $this->aCurrent['restriction_sql'] = ($this->aCurrent['restriction_sql'] ?? '') . $sSqlPart;
        }

        $this->_bViewerVisibilityConditionAdded = true;
        $this->setProcessPrivateContent(false);
    }

    protected function _isViewerAllowedViewEntry($iViewerId)
    {
        $aCheck = checkActionModule($iViewerId, 'view entry', $this->oModule->getName(), false);
        return ($aCheck[CHECK_ACTION_RESULT] ?? null) === CHECK_ACTION_RESULT_ALLOWED;
    }

    protected function _isPrivacyGroupActive($oPrivacy, $iGroupId)
    {
        $aGroup = $oPrivacy->getGroupsBy(['type' => 'id', 'id' => $iGroupId]);
        return !empty($aGroup) && is_array($aGroup) && (int)$aGroup['active'] === 1;
    }

    protected function _collectAllowedPublicPrivacyGroups($oPrivacy, $oProfile, $aCustomGroup, $iViewerId, $iViewerLevelId)
    {
        $aPublicGroups = array_merge(
            $this->_isPrivacyGroupActive($oPrivacy, BX_DOL_PG_ALL) ? [BX_DOL_PG_ALL] : [],
            $oPrivacy->getPartiallyVisiblePrivacyGroups(),
            (array)$aCustomGroup
        );

        if ($iViewerId > 0 && $this->_isPrivacyGroupActive($oPrivacy, BX_DOL_PG_MEMBERS)) {
            $aPublicGroups[] = BX_DOL_PG_MEMBERS;
        }

        if ($iViewerId > 0 && $oProfile && $this->_isPrivacyGroupActive($oPrivacy, BX_DOL_PG_FRIENDS) && $oPrivacy->checkFriends($oProfile->id(), $iViewerId)) {
            $aPublicGroups[] = BX_DOL_PG_FRIENDS;
        }

        if ($iViewerLevelId > 0) {
            $aPublicGroups[] = 'ml' . $iViewerLevelId;
        }

        $sContextPrivacy = $this->_getVisibleContextPrivacyValue($iViewerId);
        if ($sContextPrivacy !== '') {
            $aPublicGroups[] = $sContextPrivacy;
        }

        return $aPublicGroups;
    }

    protected function _getVisibleContextPrivacyValue($iViewerId)
    {
        if (empty($this->aCurrent['restriction']['context']['value'])) {
            return '';
        }

        $iContextVal = (int)$this->aCurrent['restriction']['context']['value'];
        $oContextProfile = $iContextVal < 0 ? BxDolProfile::getInstance(-$iContextVal) : false;
        if (!$oContextProfile) {
            return '';
        }

        $sContextModule = $oContextProfile->getModule();
        $bAllowed = BxDolRequest::serviceExists($sContextModule, 'check_space_privacy_for_profile')
            && bx_srv($sContextModule, 'check_space_privacy_for_profile', [$oContextProfile->getContentId(), $iViewerId]) === CHECK_ACTION_RESULT_ALLOWED;

        return $bAllowed ? (string)$iContextVal : '';
    }

    protected function addConditionsForAuthorStatus($CNF)
    {
        return;
    }

    protected function addConditionsForCf($CNF)
    {
        if(empty($CNF['FIELD_CF']))
            return;

        $oCf = BxDolContentFilter::getInstance();
        if(!$oCf->isEnabled()) 
            return;

        $aConditions = $oCf->getConditions($this->aCurrent['join']['profile']['table'], $CNF['FIELD_CF']);
        if(!empty($aConditions) && is_array($aConditions))
            $this->aCurrent['restriction'] = array_merge($this->aCurrent['restriction'], $aConditions);
    }

    protected function _setAuthorConditions($sMode, $aParams, &$oProfileAuthor)
    {
        $CNF = &$this->oModule->_oConfig->CNF;

        if(!($oProfileAuthor = BxDolProfile::getInstance((int)$aParams['author']))) 
            return !($this->isError = true);

        $iProfileAuthor = $oProfileAuthor->id();
        $this->aCurrent['restriction']['owner']['value'] = $iProfileAuthor;

        if(!empty($aParams['per_page']))
            $this->aCurrent['paginate']['perPage'] = is_numeric($aParams['per_page']) ? (int)$aParams['per_page'] : (int)getParam($aParams['per_page']);

        $this->sBrowseUrl = 'page.php?i=' . $CNF['URI_JOINED_ENTRIES'] . '&profile_id={profile_id}';
        $this->aCurrent['title'] = _t($CNF['T']['txt_all_entries_by_author']);
        $this->aCurrent['rss']['link'] = 'modules/?r=' . $this->oModule->_oConfig->getUri() . '/rss/' . $sMode . '/' . $iProfileAuthor;

        return true;
    }

    protected function _setFavoriteConditions($sMode, $aParams, &$oProfileAuthor)
    {
        $CNF = &$this->oModule->_oConfig->CNF;

        if(!($oProfileAuthor = BxDolProfile::getInstance((int)$aParams['user']))) 
            return !($this->isError = true);

        $iListId = 0;
        if(isset($aParams['list_id']))
            $iListId = (int)$aParams['list_id'];

        $iProfileAuthor = $oProfileAuthor->id();
        $oFavorite = $this->oModule->getObjectFavorite();
        if(!$oFavorite || (!$oFavorite->isPublic() && $iProfileAuthor != bx_get_logged_profile_id())) 
            return !($this->isError = true);

        $aConditions = $oFavorite->getConditionsTrack($CNF['TABLE_ENTRIES'], 'id', $iProfileAuthor, $iListId);
        if(!empty($aConditions) && is_array($aConditions)) {
            if(empty($this->aCurrent['restriction']) || !is_array($this->aCurrent['restriction']))
                $this->aCurrent['restriction'] = [];
            $this->aCurrent['restriction'] = array_merge($this->aCurrent['restriction'], $aConditions['restriction']);

            if(empty($this->aCurrent['join']) || !is_array($this->aCurrent['join']))
                $this->aCurrent['join'] = [];
            $this->aCurrent['join'] = array_merge($this->aCurrent['join'], $aConditions['join']);
        }

        $this->sBrowseUrl = 'page.php?i=' . $CNF['URI_JOINED_ENTRIES'] . '&profile_id={profile_id}';
        $this->aCurrent['title'] = _t($CNF['T']['txt_all_entries_by_author']);
        $this->aCurrent['rss']['link'] = 'modules/?r=' . $this->oModule->_oConfig->getUri() . '/rss/' . $sMode . '/' . $iProfileAuthor;

        return true;
    }

    protected function _updateCurrentForJoinedEntries($sMode, $aParams, &$oJoinedProfile)
    {
        $CNF = &$this->oModule->_oConfig->CNF;

        if(!($oJoinedProfile = BxDolProfile::getInstance((int)$aParams['joined_profile'])))
            return !($this->isError = true);

        $sDbPrefix = $this->oModule->_oConfig->getDbPrefix();

        $this->aCurrent['join']['fans'] = [
            'type' => 'INNER',
            'table' => $sDbPrefix . 'fans',
            'mainField' => 'id',
            'onField' => 'content',
            'joinFields' => ['initiator'],
        ];

        $this->aCurrent['restriction']['fans'] = ['value' => $oJoinedProfile->id(), 'field' => 'initiator', 'operator' => '=', 'table' => $sDbPrefix . 'fans'];

        $this->sBrowseUrl = 'page.php?i=' . $CNF['URI_JOINED_ENTRIES'] . '&profile_id={profile_id}';
        $this->aCurrent['title'] = ($sKey = 'txt_joined_entries') && !empty($CNF['T'][$sKey]) ? _t($CNF['T'][$sKey]) : '';
        $this->aCurrent['rss']['link'] = 'modules/?r=' . $this->oModule->_oConfig->getUri() . '/rss/' . $sMode . '/' . $oJoinedProfile->id();

        return true;
    }

    protected function _updateCurrentForContext($sMode, $aParams, &$oProfileContext)
    {
        $CNF = &$this->oModule->_oConfig->CNF;

        if(!($oProfileContext = BxDolProfile::getInstance((int)$aParams['context'])))
            return !($this->isError = true);

        $iProfileIdContext = $oProfileContext->id();
        $this->aCurrent['restriction']['context'] = [
            'value' => -$iProfileIdContext,
            'field' => $CNF['FIELD_ALLOW_VIEW_TO'],
            'operator' => '=',
            'table' => $CNF['TABLE_ENTRIES']
        ];

        if(!empty($aParams['per_page']))
            $this->aCurrent['paginate']['perPage'] = is_numeric($aParams['per_page']) ? (int)$aParams['per_page'] : (int)getParam($aParams['per_page']);

        $this->sBrowseUrl = 'page.php?i=' . $CNF['URI_ENTRIES_BY_CONTEXT'] . '&profile_id={profile_id}';
        $this->aCurrent['title'] = _t($CNF['T']['txt_all_entries_by_context']);
        $this->aCurrent['rss']['link'] = 'modules/?r=' . $this->oModule->_oConfig->getUri() . '/rss/' . $sMode . '/' . $iProfileIdContext;

        return true;
    }
    
    protected function _updateCurrentForFollowedEntries($sMode, $aParams, &$oJoinedProfile)
    {
        $CNF = &$this->oModule->_oConfig->CNF;

        if(!($oJoinedProfile = BxDolProfile::getInstance((int)$aParams['followed_profile'])))
            return !($this->isError = true);

        $this->aCurrent['join']['followed'] = [
            'type' => 'INNER',
            'table' => 'sys_profiles_conn_subscriptions',
            'mainField' => 'id',
            'onField' => 'content',
            'joinFields' => ['initiator'],
        ];

        $this->aCurrent['restriction']['followed'] = ['value' => $oJoinedProfile->id(), 'field' => 'initiator', 'operator' => '=', 'table' => 'sys_profiles_conn_subscriptions'];

        $this->sBrowseUrl = 'page.php?i=' . $CNF['URI_FOLLOWED_ENTRIES'] . '&profile_id={profile_id}';
        $this->aCurrent['title'] = ($sKey = 'txt_followed_entries') && !empty($CNF['T'][$sKey]) ? _t($CNF['T'][$sKey]) : '';
        $this->aCurrent['rss']['link'] = 'modules/?r=' . $this->oModule->_oConfig->getUri() . '/rss/' . $sMode . '/' . $oJoinedProfile->id();

        return true;
    }
}

/** @} */
