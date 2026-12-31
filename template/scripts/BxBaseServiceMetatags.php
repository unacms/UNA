<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 * @{
 */

define('BX_METATAGS_KEYWORDS_IN_CLOUD', 32); ///< default number of tags in tags cloud

/**
 * System services for metatags functionality.
 */
class BxBaseServiceMetatags extends BxDol
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * @page service Service Calls
     * @section bx_system_general System Services 
     * @subsection bx_system_general-metatags Metatags
     * @subsubsection bx_system_general-keywords_cloud keywords_cloud
     * 
     * @code bx_srv('system', 'keywords_cloud', ["bx_posts", "bx_posts"], 'TemplServiceMetatags'); @endcode
     * @code {{~system:keywords_cloud:TemplServiceMetatags["bx_posts", "bx_posts"]~}} @endcode
     * 
     * Get keywords cloud.
     * @param $sObject metatags object to get keywords cloud for
     * @param $mixedSection search section to refer when keyword is clicked, 
     *          set the same as $sObject to show content withing the module only, 
     *          it can be one value or array of values, leave empty to show 
     *          all possible content upon keyword click
     * @param $aParams additional params:
     *          - max_count: number of tags in keywords cloud, 
     *                  by default BX_METATAGS_KEYWORDS_IN_CLOUD
     *          - show_empty: show empty message or not when no data available
     *          
     * @return tags cloud HTML string
     * 
     * @see BxBaseServiceMetatags::serviceKeywordsCloud
     */
    /** 
     * @ref bx_system_general-keywords_cloud "keywords_cloud"
     */
    public function serviceKeywordsCloud($sObject, $mixedSection, $aParams = array())
    {
    	$iMaxCount = isset($aParams['max_count']) ? (int)$aParams['max_count'] : BX_METATAGS_KEYWORDS_IN_CLOUD;
    	$bShowEmpty = isset($aParams['show_empty']) ? (bool)$aParams['show_empty'] : false;
        $bMenuView = isset($aParams['menu_view']) ? (bool)$aParams['menu_view'] : false;
        
        $aContextInfo = bx_get_page_info();
        
        $aParams = ['menu_view' => $bMenuView];
        if ($aContextInfo !== false)
            $aParams['context_id'] = $aContextInfo['context_profile_id'];

        $sResult = BxDolMetatags::getObjectInstance($sObject)->getKeywordsCloud($mixedSection, $iMaxCount, false, $aParams);

        if(empty($sResult))
            return $bShowEmpty ? MsgBox(_t('_Empty')) : '';

        return $sResult;
    }

    public function serviceBrowseLabels($aParams = array())
    {
        return BxDolLabel::getInstance()->getLabelsBrowse($aParams);
    }

    /**
     * Latest located entries on enabled detail pages, grouped by proximity in Leaflet.
     * The optional service parameters narrow the sources and the candidate budget per source.
     */
    public function serviceContentMap($aObjects = [], $iPerObject = 10)
    {
        // Page and block cache keys are shared between viewers.
        $aBlock = BxDolPage::getBlockProcessing();
        if (bx_is_api() || !is_array($aObjects) || !empty($aBlock['cache_lifetime']))
            return '';
        if (!empty($aBlock['object'])) {
            $aPage = BxDolPageQuery::getPageObject($aBlock['object']);
            if (!$aPage || !empty($aPage['cache_lifetime']))
                return '';
        }

        $oMap = BxDolLocationMap::getObjectInstance(getParam('sys_location_map_default'), BxDolTemplate::getInstance());
        if (!$oMap || !is_callable([$oMap, 'getContentMap']))
            return '';

        $aPoints = $aSeen = [];
        foreach (BxDolPageQuery::getServiceBlocksWithPage('locations_map') as $aSource) {
            $sObject = $this->_getMapSource($aSource);
            if (!$sObject || isset($aSeen[$sObject]) || ($aObjects && !in_array($sObject, $aObjects, true)))
                continue;

            $aSeen[$sObject] = true;
            $oMetatags = BxDolMetatags::getObjectInstance($sObject);
            $sModule = $aSource['module'];
            if (!$oMetatags || $oMetatags->getModule() !== $sModule)
                continue;

            $aRows = $oMetatags->locationsGetMapCandidates(max(1, min(25, (int)$iPerObject)));
            if (!$aRows || !bx_is_srv($sModule, 'forms_helper'))
                continue;
            $oContent = BxDolContentInfo::getObjectInstance($sModule);
            $oHelper = bx_srv($sModule, 'forms_helper');
            $oView = $oHelper ? $oHelper->getObjectFormView() : false;
            if (!$oContent || !$oView)
                continue;

            $oModule = BxDolModule::getInstance($sModule);
            $sField = $oModule->_oConfig->CNF['FIELD_LOCATION'];
            $aInput = BxDolFormQuery::getInputByName($oView->aParams['object'], $sField);
            if (!$aInput)
                continue;

            $iScope = BxDolDb::openRowScope();
            try {
                if (is_callable([$oModule->_oDb, 'primeContentInfos']))
                    $oModule->_oDb->primeContentInfos(array_column($aRows, 'object_id'));

                foreach ($aRows as $aRow) {
                    $iId = (int)$aRow['object_id'];
                    if (!$oContent->isViewAllowed($iId) || !$this->_canSeeMapLocation($oContent, $iId, $oView, $aInput))
                        continue;

                    $sLink = $oContent->getContentLink($iId);
                    $sTitle = $oContent->getContentTitle($iId);
                    if (!is_string($sLink) || !str_starts_with($sLink, BX_DOL_URL_ROOT) || !is_string($sTitle) || trim($sTitle) === '')
                        continue;
                    $aPoints[] = ['lat' => (float)$aRow['lat'], 'lng' => (float)$aRow['lng'], 'title' => $sTitle, 'url' => $sLink];
                }
            } finally {
                BxDolDb::closeRowScope($iScope);
            }
        }

        return $aPoints ? $oMap->getContentMap($aPoints) : '';
    }

    protected function _canSeeMapLocation($oContent, $iId, $oView, $aInput)
    {
        if (empty($aInput['privacy']))
            return $oView->isInputVisible($aInput);

        $aEntry = $oContent->getContentInfo($iId, false);
        if (empty($aEntry) || !is_array($aEntry))
            return false;

        // A shared view may already hold the author of a different entry.
        $oForm = clone $oView;
        $oForm->setAuthorId(0);
        $oForm->initChecker($aEntry);
        return $oForm->getAuthorId() && $oForm->isInputVisible($aInput);
    }

    protected function _getMapSource($aSource)
    {
        $oAcl = BxDolAcl::getInstance();
        // HTML is shared across breakpoints. Do not disclose a pin hidden on any web layout.
        $aHidden = BxBasePage::getHiddenOnNamesAPI($aSource['hidden_on']);
        if (array_diff($aHidden, ['mobile-app']) || !$oAcl->isMemberLevelInSet($aSource['visible_for_levels'])
            || (!isAdmin() && !$oAcl->isMemberLevelInSet($aSource['page_levels']))
            || BxDolPage::isLockedFromUnauthenticated($aSource['uri']))
            return false;

        $aCall = BxDolService::decodeServiceCall($aSource['content']);
        if (($aCall['module'] ?? '') !== 'system' || ($aCall['class'] ?? '') !== 'TemplServiceMetatags'
            || ($aCall['method'] ?? '') !== 'locations_map' || !in_array($aCall['params'][1] ?? '', ['{id}', '{content_id}'], true))
            return false;

        $sModule = $aSource['module'];
        if (!BxDolModuleQuery::getInstance()->isEnabledByName($sModule))
            return false;
        $CNF = BxDolModule::getInstance($sModule)->_oConfig->CNF ?? [];
        if (empty($CNF['FIELD_LOCATION']) || ($CNF['URI_VIEW_ENTRY'] ?? '') !== $aSource['uri']
            || empty($CNF['OBJECT_METATAGS']) || $CNF['OBJECT_METATAGS'] !== ($aCall['params'][0] ?? ''))
            return false;

        return $CNF['OBJECT_METATAGS'];
    }

    /**
     * Get location map.
     * @param $sObject metatgs object to get keywords cloud for
     * @param $iId content id
     * @return map HTML string
     */
    public function serviceLocationsMap($sObject, $iId, $aParams = array())
    {
        $oMetatags = BxDolMetatags::getObjectInstance($sObject);
        if($oMetatags === false)
            return false;

        $sModule = $oMetatags->getModule();

        $aContentInfo = bx_srv($sModule, 'get_info', [$iId, false]);
        if(empty($aContentInfo) || !is_array($aContentInfo))
            return false;

        $oFormsHelper = bx_srv($sModule, 'forms_helper');
        $oFormView = $oFormsHelper->getObjectFormView();
        if(!$oFormView)
            return false;

        $CNF = &BxDolModule::getInstance($sModule)->_oConfig->CNF;

        $oFormView->initChecker($aContentInfo);
        if(empty($CNF['FIELD_LOCATION']) || !$oFormView->isInputVisible($CNF['FIELD_LOCATION']))
            return false;

        return $oMetatags->getLocationsMap($iId, $aParams);
    }

    /**
     * Get notification data for Notifications module - action Mention. 
     */
    public function serviceGetNotificationsPostMention($aEvent)
    {
        $iProfile = (int)$aEvent['object_owner_id'];
        $oProfile = BxDolProfile::getInstance($iProfile);
        if(!$oProfile)
            return [];

        $sEntrySample = $sEntryCaption = $sEntryText = '';
        $sEntryUrl = $sEntryUrlApi = '';
        if (($sModule = $aEvent['content']['module'] ?? false) && ($iContentId = $aEvent['content']['content_id'] ?? false)) {
            if ($sModule == 'sys_cmts') {
                $oCmts = BxDolCmts::getObjectInstanceByUniqId($iContentId);
                $aCmt = BxDolCmtsQuery::getCommentExtendedByUniqId($iContentId);
                if ($oCmts && $aCmt) {
                    $sEntrySample = '_cmt_txt_sample_comment_single';
                    $sEntryCaption = $oCmts->getViewSnippet($aCmt);
                    if ($this->_isViewAllowedForProfile($oCmts->getModule(), (int)$aCmt['cmt_object_id'], $iProfile))
                        $sEntryText = $oCmts->serviceGetText($aCmt['cmt_id']);

                    $sEntryUrl = $oCmts->getItemUrl($aCmt['cmt_id'], '{bx_url_root}');
                    $sEntryUrlApi = $oCmts->getItemUrlApi($aCmt['cmt_id'], '{bx_url_root}');
                }
            }
            else {
                if (bx_is_srv($sModule, 'module_sample'))
                    $sEntrySample = bx_srv($sModule, 'module_sample', []);

                if (bx_is_srv($sModule, 'get_title'))
                    $sEntryCaption = bx_srv($sModule, 'get_title', [$iContentId]);

                if (bx_is_srv($sModule, 'get_text') && $this->_isViewAllowedForProfile($sModule, (int)$iContentId, $iProfile))
                    $sEntryText = bx_srv($sModule, 'get_text', [$iContentId]);

                if (bx_is_srv($sModule, 'get_link') && ($sLink = bx_srv($sModule, 'get_link', [$iContentId])))
                    $sEntryUrl = str_replace(BX_DOL_URL_ROOT, '{bx_url_root}', $sLink);
            }
        }

        if(!$sEntryUrl)
            $sEntryUrl = '{bx_url_root}' . bx_append_url_params('searchKeyword.php', ['type' => 'mention', 'keyword' => $iProfile]);

        return [
            'entry_sample' => '_sys_profile_sample_single',
            'entry_url' => $sEntryUrl,
            'entry_url_api' => $sEntryUrlApi,
            'entry_caption' => $oProfile->getDisplayName(),
            'subentry_sample' => $sEntrySample,
            'subentry_caption' => $sEntryCaption,
            // the email shows the text the member was mentioned in
            'subentry_summary' => is_string($sEntryText) ? $sEntryText : '',
            'entry_author' => $iProfile,
            'lang_key' => '_sys_metatags_mention_added',
        ];
    }

    /**
     * Whether a profile may read a content. The mention email shows the text only to a member
     * who can read it: the notification's own access check knows the mention, not its content.
     */
    protected function _isViewAllowedForProfile($sModule, $iContentId, $iProfileId)
    {
        if (!$sModule || !$iContentId || !$iProfileId)
            return false;

        if (bx_is_srv($sModule, 'check_allowed_with_content_for_profile'))
            return bx_srv($sModule, 'check_allowed_with_content_for_profile', ['view', $iContentId, $iProfileId]) === CHECK_ACTION_RESULT_ALLOWED;

        // Timeline checks an event, not an id
        $oModule = BxDolModule::getInstance($sModule);
        if (!$oModule || !bx_is_srv($sModule, 'check_allowed_view_for_profile') || !method_exists($oModule->_oDb, 'getEvents'))
            return false;

        $aEntry = $oModule->_oDb->getEvents(['browse' => 'id', 'value' => $iContentId]);
        return !empty($aEntry) && bx_srv($sModule, 'check_allowed_view_for_profile', [$aEntry, false, $iProfileId]) === CHECK_ACTION_RESULT_ALLOWED;
    }
}

/** @} */
