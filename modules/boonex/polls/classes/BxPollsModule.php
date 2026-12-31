<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Polls Polls
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Polls module
 */
class BxPollsModule extends BxBaseModTextModule
{
    function __construct(&$aModule)
    {
        parent::__construct($aModule);

        $CNF = &$this->_oConfig->CNF;
        $this->_aSearchableNamesExcept = array_merge($this->_aSearchableNamesExcept, array(
             $CNF['FIELD_ANONYMOUS_VOTING'],
             $CNF['FIELD_MULTIPLE_ANSWERS'],
             $CNF['FIELD_ALLOW_WRITE_IN'],
             $CNF['FIELD_HIDDEN_RESULTS']
        ));
    }

    /**
     * ACTION METHODS
     */
    public function actionSubmitBallot()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($_POST['content_id'] ?? null) || !ctype_digit($_POST['content_id'])
            || !is_string($_POST['csrf_token'] ?? null)
            || !BxDolForm::isCsrfTokenValid($_POST['csrf_token'])) {
            echoJson(['code' => 403, 'message' => _t('_sys_txt_access_denied')]);
            return;
        }

        $aResult = $this->submitBallot((int)($_POST['content_id'] ?? 0), $_POST['option_ids'] ?? [], $_POST['write_in'] ?? '');
        if ($aResult['code'])
            $aResult['csrf_token'] = BxDolForm::getCsrfToken();

        echoJson($aResult);
    }

    /** Issue a session token only on demand. Feed entries may be cached. */
    public function servicePollBallot()
    {
        $aDenied = ['code' => 403, 'message' => _t('_sys_txt_access_denied')];
        if (!$this->_bIsApi || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !bx_get_logged_profile_id()
            || !is_string($_POST['content_id'] ?? null) || !ctype_digit($_POST['content_id']))
            return $aDenied;

        $iId = (int)$_POST['content_id'];
        if (($_POST['prepare'] ?? '') === '1') {
            $aEntry = $this->_oDb->getContentInfoById($iId, true);
            if (!$this->canSubmitBallot($aEntry) || $this->isPerformed($iId))
                return $aDenied;
            return ['code' => 0, 'token' => (string)BxDolForm::getCsrfToken()];
        }

        if (!is_string($_POST['csrf_token'] ?? null) || !BxDolForm::isCsrfTokenValid($_POST['csrf_token']))
            return $aDenied;

        $aResult = $this->submitBallot($iId, $_POST['option_ids'] ?? [], $_POST['write_in'] ?? '');
        if (!$aResult['code'])
            $aResult['results'] = $this->serviceGetBlockResults($iId);
        return $aResult;
    }

    public function canSubmitBallot($aEntry)
    {
        if (!$this->usesBallot($aEntry) || $aEntry['status'] !== 'active' || $aEntry['status_admin'] !== 'active'
            || $this->checkAllowedView($aEntry) !== CHECK_ACTION_RESULT_ALLOWED || $this->isAllowedVote() !== CHECK_ACTION_RESULT_ALLOWED)
            return false;

        $oVote = BxDolVote::getObjectInstance($this->_oConfig->CNF['OBJECT_VOTES_SUBENTRIES'], 0);
        return $oVote && $oVote->isEnabled();
    }

    public function usesBallot($aEntry)
    {
        return !empty($aEntry['multiple_answers']) || !empty($aEntry['allow_write_in']);
    }

    public function submitBallot($iEntry, $aChoices, $sNew)
    {
        $CNF = &$this->_oConfig->CNF;
        $aDenied = ['code' => 403, 'message' => _t('_sys_txt_access_denied')];
        $aInvalid = ['code' => 422, 'message' => _t('_bx_polls_ballot_error')];
        $aEntry = $this->_oDb->getContentInfoById($iEntry, true);
        if (!$this->canSubmitBallot($aEntry))
            return $aDenied;

        if (!is_array($aChoices) || !array_is_list($aChoices) || !is_string($sNew))
            return $aInvalid;
        $aIds = [];
        foreach ($aChoices as $mChoice) {
            if ((!is_string($mChoice) && !is_int($mChoice)) || !preg_match('/^[1-9][0-9]{0,9}$/D', (string)$mChoice) || isset($aIds[$mChoice]))
                return $aInvalid;
            $aIds[$mChoice] = (int)$mChoice;
        }

        $sNew = trim($sNew);
        if ($sNew !== '') {
            if (!$aEntry['allow_write_in'] || get_mb_len($sNew) > 255 || BxDolFormCheckerHelper::checkIsSpam($sNew, 'text'))
                return $aInvalid;
            if (!is_string($sNew) || trim($sNew) === '' || preg_match('/[<>[:cntrl:]]/u', $sNew) !== 0)
                return $aInvalid;
            $sNew = bx_process_input(trim($sNew));
            if ($sNew === '' || get_mb_len($sNew) > 255)
                return $aInvalid;
        }
        $iCount = count($aIds) + (int)($sNew !== '');
        if (!$iCount || ($iCount > 1 && !$aEntry['multiple_answers']))
            return $aInvalid;

        $oVote = BxDolVote::getObjectInstance($CNF['OBJECT_VOTES_SUBENTRIES'], 0);
        $iVoter = (int)bx_get_logged_profile_id();
        $aResult = $this->_oDb->recordBallot($aEntry, $iVoter, bx_get_ip_hash(getVisitorIP()), array_values($aIds), $sNew, $oVote->getValue());
        if (!$aResult)
            return $aInvalid;
        if (!empty($aResult['duplicate']))
            return ['code' => 409, 'message' => _t('_vote_err_duplicate_vote')];

        $this->isAllowedVote(true);
        $oVote->notifyBallot($aResult['tracks'], (int)$aEntry['author'], $iVoter);
        return ['code' => 0];
    }

    public function actionGetBlock()
    {
        $iContentId = (int)bx_get('content_id');
        $sBlock = bx_process_input(bx_get('block'));

        $sMethod = 'serviceGetBlock' . bx_gen_method_name($sBlock);
        if(!method_exists($this, $sMethod))
            return echoJson(array());

        $aBlock = $this->$sMethod($iContentId, true);
        if(empty($aBlock) || !is_array($aBlock))
            return echoJson(array());

        return echoJson(array(
        	'content' => $aBlock['content']
        ));
    }
    
    public function actionEmbed($iContentId, $sUnitTemplate = '', $sAddCode = '')
    {
        $this->_oTemplate->addJs(array('entry.js'));
        $this->_oTemplate->addCss(array('entry.css'));
        return parent::actionEmbed($iContentId, 'unit_embed_common.html', $this->_oTemplate->getJsCode('entry'));
    }

    public function actionEmbedEntry($iId = 0)
    {
        $aContent = $this->_getContent($iId);
        if (!$aContent)
            return;
        [, $aContentInfo] = $aContent;
        if (!$this->isEntryActive($aContentInfo) || $this->checkAllowedView($aContentInfo) !== CHECK_ACTION_RESULT_ALLOWED)
            return;

        $aParams = bx_get_with_prefix('param');
        array_walk($aParams, function(&$sValue) {
            $sValue = bx_process_input($sValue);
        });
        
        $this->_oTemplate->embedEntry($aContentInfo, $aParams);
    }


    /**
     * SERVICE METHODS
     */
    public function serviceGetSafeServices()
    {
        return array_merge(parent::serviceGetSafeServices(), [
            'PollBallot' => '',
            'GetBlockSubentries' => '',
            'GetBlockResults' => '',
        ]);
    }

    /**
     * @page service Service Calls
     * @section bx_polls Polls
     * @subsection bx_polls-page_blocks Page Blocks
     * @subsubsection bx_polls-get_results_search_extended get_results_search_extended
     * 
     * @code bx_srv('bx_polls', 'get_results_search_extended', [...]); @endcode
     * 
     * Get page block with the results of Extended Search.
     *
     * @param $aParams an array with search params.
     * @return HTML string with block content to display on the site. All necessary CSS and JS files are automatically added to the HEAD section of the site HTML.
     * 
     * @see BxPollsModule::serviceGetResultsSearchExtended
     */
    /** 
     * @ref bx_polls-get_results_search_extended "get_results_search_extended"
     */
    public function serviceGetResultsSearchExtended($aParams)
    {
        $this->_oTemplate->addJs(array('entry.js'));
        $this->_oTemplate->addCss(array('entry.css'));
        return $this->_oTemplate->getJsCode('entry') . BxDolService::call('system', 'get_results', array($aParams), 'TemplSearchExtendedServices');
    }

    /**
     * @page service Service Calls
     * @section bx_polls Polls
     * @subsection bx_polls-page_blocks Page Blocks
     * @subsubsection bx_polls-get_block_subentries get_block_subentries
     * 
     * @code bx_srv('bx_polls', 'get_block_subentries', [...]); @endcode
     * 
     * Get page block with poll questions.
     *
     * @param $iContentId (optional) poll's ID. If empty value is provided, an attempt to get it from GET/POST arrays will be performed.
     * @param $bForceDisplay (optional) if true is passed then the block will be displayed as is (without checking whether user answered the poll or not).
     * @return HTML string with block content to display on the site or false if there is no enough input data. All necessary CSS and JS files are automatically added to the HEAD section of the site HTML.
     * 
     * @see BxPollsModule::serviceGetBlockSubentries
     */
    /** 
     * @ref bx_polls-get_block_subentries "get_block_subentries"
     */
    public function serviceGetBlockSubentries($iContentId = 0, $bForceDisplay = false)
    {
        $mixedContent = $this->_getContent($iContentId);
        if($mixedContent === false)
            return $this->_bIsApi ? [] : '';

        list($iContentId, $aContentInfo) = $mixedContent;

        if(!$bForceDisplay && $this->isPerformed($iContentId))
            return $this->serviceGetBlockResults($iContentId);

        if(!$this->isEntryActive($aContentInfo))
            return $this->_bIsApi ? [] : '';

        if(($mixedCheck = $this->checkAllowedView($aContentInfo)) !== CHECK_ACTION_RESULT_ALLOWED)
            return $this->_bIsApi ? [] : $mixedCheck;

        return $this->_serviceTemplateFunc('entrySubentries', $iContentId);
    }

    /**
     * @page service Service Calls
     * @section bx_polls Polls
     * @subsection bx_polls-page_blocks Page Blocks
     * @subsubsection bx_polls-get_block_results get_block_results
     * 
     * @code bx_srv('bx_polls', 'get_block_results', [...]); @endcode
     * 
     * Get page block with poll results.
     *
     * @param $iContentId (optional) poll's ID. If empty value is provided, an attempt to get it from GET/POST arrays will be performed.
     * @return HTML string with block content to display on the site or false if there is no enough input data. All necessary CSS and JS files are automatically added to the HEAD section of the site HTML.
     * 
     * @see BxPollsModule::serviceGetBlockResults
     */
    /** 
     * @ref bx_polls-get_block_results "get_block_results"
     */
    public function serviceGetBlockResults($iContentId = 0)
    {
        $mixedContent = $this->_getContent($iContentId);
        if($mixedContent === false)
            return $this->_bIsApi ? [] : '';

        list($iContentId, $aContentInfo) = $mixedContent;

        if(!$this->isEntryActive($aContentInfo))
            return $this->_bIsApi ? [] : '';

        if(($mixedCheck = $this->checkAllowedView($aContentInfo)) !== CHECK_ACTION_RESULT_ALLOWED)
            return $this->_bIsApi ? [] : $mixedCheck;

        return $this->_serviceTemplateFunc('entryResults', $iContentId);
    }

    /**
     * @page service Service Calls
     * @section bx_polls Polls
     * @subsection bx_polls-page_blocks Page Blocks
     * @subsubsection bx_polls-get_block_text_and_subentries get_block_text_and_subentries
     * 
     * @code bx_srv('bx_polls', 'get_block_text_and_subentries', [...]); @endcode
     * 
     * Get page block with poll question and answers with possibility to switch to results.
     *
     * @param $iContentId (optional) poll's ID. If empty value is provided, an attempt to get it from GET/POST arrays will be performed.
     * @param $bForceDisplay (optional) if true is passed then the block will be displayed as is (without checking whether user answered the poll or not).
     * @return HTML string with block content to display on the site or false if there is no enough input data. All necessary CSS and JS files are automatically added to the HEAD section of the site HTML.
     * 
     * @see BxPollsModule::serviceGetBlockTextAndSubentries
     */
    /** 
     * @ref bx_polls-get_block_text_and_subentries "get_block_text_and_subentries"
     */
    public function serviceGetBlockTextAndSubentries($iContentId = 0, $bForceDisplaySubentries = false)
    {
        if (!$iContentId)
            $iContentId = bx_process_input(bx_get('id'), BX_DATA_INT);
        if (!$iContentId)
            return false;

        $mixedContent = $this->_getContent($iContentId);
        if($mixedContent === false)
            return false;

        list($iContentId, $aContentInfo) = $mixedContent;

        $mixedResult = $this->_oTemplate->entryTextAndSubentries($aContentInfo, $bForceDisplaySubentries);

        return $this->_bIsApi ? [bx_api_get_block('entity_poll', $mixedResult)] : $mixedResult;
    }
    
    /**
     * @see BxBaseModTextModule::primeTimelinePosts; and the polls' answers, their votes and
     * whether the viewer answered each.
     */
    public function primeTimelinePosts($aContentIds)
    {
        $aIds = parent::primeTimelinePosts($aContentIds);

        $CNF = &$this->_oConfig->CNF;
        $this->_oDb->primeSubentriesByEntries($aIds, bx_get_logged_profile_id());

        $aSubentries = [];
        foreach($aIds as $iId)
            $aSubentries = array_merge($aSubentries, array_keys($this->_oDb->getSubentries(['type' => 'entry_id_pairs', 'entry_id' => (int)$iId])));
        // the votes object of an answer (primed above) reads the votes of all of them
        if($aSubentries && !empty($CNF['OBJECT_VOTES_SUBENTRIES']) && ($oVotes = BxDolVote::getObjectInstance($CNF['OBJECT_VOTES_SUBENTRIES'], (int)$aSubentries[0])))
            $oVotes->getQueryObject()->primeVotes($aSubentries);

        return $aIds;
    }

    /**
     * PERMISSION METHODS
     */
    public function isAllowedVote($isPerformAction = false)
    {
        $aCheck = checkActionModule($this->_iProfileId, 'vote entry', $this->getName(), false);
        if ($aCheck[CHECK_ACTION_RESULT] !== CHECK_ACTION_RESULT_ALLOWED)
            return $aCheck[CHECK_ACTION_MESSAGE];

        return CHECK_ACTION_RESULT_ALLOWED;
    }

    public function isPerformed($iObjectId, $iAuthorId = 0, $iAuthorIp = 0)
    {
        if(empty($iAuthorId)) {
            $iAuthorId = bx_get_logged_profile_id();
            $iAuthorIp = bx_get_ip_hash(getVisitorIP());
        }

        return $this->_oDb->isPerformed($iObjectId, $iAuthorId, $iAuthorIp);
    }
    
    public function getPerformedValue($iObjectId, $iAuthorId = 0)
    {
        if(empty($iAuthorId))
            $iAuthorId = bx_get_logged_profile_id();

        return $this->_oDb->getPerformedValue($iObjectId, $iAuthorId);
    }


    /**
     * INTERNAL METHODS
     */
    protected function _getContent($iContentId = 0, $sFuncGetContent = 'getContentInfoById')
    {
        $mixedResult = parent::_getContent($iContentId, $sFuncGetContent);
        if(empty($mixedResult) || !is_array($mixedResult)) 
            return $mixedResult;

        list($iContentId, $aContentInfo) = $mixedResult;

        if (is_string(bx_get('salt')) && ctype_digit(bx_get('salt')))
            $aContentInfo['salt'] = bx_get('salt');
    
        return array($iContentId, $aContentInfo);
    }

    protected function _getContentForTimelinePost($aEvent, $aContentInfo, $aBrowseParams = array())
    {
        $aResult = parent::_getContentForTimelinePost($aEvent, $aContentInfo, $aBrowseParams);

        if($this->_bIsApi) 
            return array_merge($aResult, $this->_oTemplate->entryTextAndSubentries($aContentInfo));

        $CNF = &$this->_oConfig->CNF;
        $bDynamic = isset($aBrowseParams['dynamic_mode']) && $aBrowseParams['dynamic_mode'] === true;

        $sInclude = '';
        $sInclude .= $this->_oTemplate->addCss(array('main.css'), $bDynamic);

        $aBlock = $this->_oTemplate->{$this->isPerformed($aContentInfo[$CNF['FIELD_ID']]) ? 'entryResults' : 'entrySubentries'}($aContentInfo, $bDynamic);

        $aResult['title'] = $this->_oConfig->getTitle($aContentInfo);
        $aResult['text'] = '';
        $aResult['raw'] = ($bDynamic ? $sInclude : '') . $this->_getTimelinePollEmbed((int)$aContentInfo[$CNF['FIELD_ID']], $aResult['title']);

        return $aResult;
    }

    protected function _getTimelinePollEmbed($iContentId, $sTitle)
    {
        $sTitle = trim($sTitle);
        return $this->_oTemplate->parseHtmlByName('unit_embed.html', array(
            'html_id' => $this->_oConfig->getHtmlIds('embed') . $iContentId,
            'embed_title' => htmlspecialchars_adv($sTitle !== '' ? $sTitle : _t('_bx_polls_menu_item_title_view_entry_submenu_entry')),
            'embed_url' => BX_DOL_URL_ROOT . bx_append_url_params($this->_oConfig->getBaseUri() . 'embed_entry/', array(
                'id' => $iContentId
            ))
        ));
    }

    public function decodeDataAPI($aData, $aParams = [])
    {
        $CNF = $this->_oConfig->CNF;

        $aResult = parent::decodeDataAPI($aData, $aParams);
        if(is_array($aResult))
            $aResult = array_merge($aResult, [
                'title' => strip_tags($aData[$CNF['FIELD_TEXT']]),
            ]);

        return $aResult;
    }
}

/** @} */
