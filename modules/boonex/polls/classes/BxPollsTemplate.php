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

/*
 * Module representation.
 */
class BxPollsTemplate extends BxBaseModTextTemplate
{
    /**
     * Constructor
     */
    function __construct(&$oConfig, &$oDb)
    {
        $this->MODULE = 'bx_polls';
        parent::__construct($oConfig, $oDb);
    }

    public function embedEntry($mixedContentInfo, $aParams = array())
    {
        $oModule = $this->getModule();
        $CNF = &$oModule->_oConfig->CNF;

        $aContentInfo = is_array($mixedContentInfo) ? $mixedContentInfo : $this->_oDb->getContentInfoById((int)$mixedContentInfo);
        if(empty($aContentInfo) || !is_array($aContentInfo))
            return;

        /**
         * Anonymous voting MUST be enabled for Embeded poll,
         * because a list of voters cannot be correctly displayed
         * in Embeded iframe.
         */
        $aContentInfo[$CNF['FIELD_ANONYMOUS_VOTING']] = 1;

        $aBlock = $this->{$oModule->isPerformed((int)$aContentInfo[$CNF['FIELD_ID']]) ? 'entryResults' : 'entrySubentries'}($aContentInfo);

        $this->addJs(array('entry.js'));
        $this->addCss(array('entry.css'));

        $oTemplate = BxDolTemplate::getInstance();
        $oTemplate->addCssStyle($CNF['STYLES_POLLS_EMBED_CLASS'], $CNF['STYLES_POLLS_EMBED_CONTENT']);
        $oTemplate->setPageNameIndex(BX_PAGE_EMBED);
        $oTemplate->setPageHeader($this->getTitleAuto($aContentInfo));
        $oTemplate->setPageContent('page_main_code', $this->getJsCode('entry', array(
            'bEmbed' => true
        )) . $aBlock['content']);
        $oTemplate->getPageCode();
        exit;
    }

    public function getJsCode($sType, $aParams = array(), $bWrap = true)
    {
        $aParams = array_merge(array(
            'aHtmlIds' => $this->_oConfig->getHtmlIds()
        ), $aParams);

        return parent::getJsCode($sType, $aParams, $bWrap);
    }

    public function entrySubentries ($aData, $bDynamic = false)
    {
        $mixedContent = $this->_getGetBlockContentSubentries($aData, $bDynamic);
        if($this->_bIsApi)
            return $mixedContent;

        if(empty($mixedContent))
            return '';

    	return array(
            'content' => $mixedContent,
            'menu' => $this->_getGetBlockMenu($aData, 'subentries')
        );
    }

    public function entryResults($aData, $bDynamic = false)
    {
        $mixedContent = $this->_getGetBlockContentResults($aData, $bDynamic);
        if($this->_bIsApi)
            return $mixedContent;

        if(empty($mixedContent))
            return '';

        return array(
            'content' => $mixedContent,
            'menu' => $this->_getGetBlockMenu($aData, 'results')
        );
    }

    public function entryTextAndSubentries($aData, $bForceDisplaySubentries = false)
    {
        $oModule = $this->getModule();
        $CNF = &$oModule->_oConfig->CNF;

        $aTmplVars = parent::getTmplVarsText($aData);

        if($this->_bIsApi) {
            $bPerformed = $oModule->isPerformed($aData['id']);

            return [
                'id' => $aData['id'],
                'title' => $this->_oConfig->getTitle($aData),
                'image' => !empty($aTmplVars['image']) ? $aTmplVars['image'] : '',
                'object' => $CNF['OBJECT_VOTES_SUBENTRIES'],
                'subentries' => $this->_getGetBlockContentSubentries($aData),
                'results' => $this->_getGetBlockContentResults($aData),
                'is_hidden_results' => (int)$aData[$CNF['FIELD_HIDDEN_RESULTS']] == 1,
                'is_performed' => $bPerformed,
                'value' => $bPerformed ? $oModule->getPerformedValue($aData['id']) : 0
            ];
        }

        $sMethod = '_getGetBlockContent';
        $sMenuItem = '';
        if(!$bForceDisplaySubentries && $oModule->isPerformed($aData[$CNF['FIELD_ID']])) {
            $sMethod .= 'Results';
            $sMenuItem = 'results';
        }
        else {
            $sMethod .= 'Subentries';
            $sMenuItem = 'subentries';
        };

        $sSubentries = $this->$sMethod($aData);

        $aTmplVars = array_merge($aTmplVars, array(
            'menu' => 'delete',
            'bx_if:show_subentries' => array(
                'condition' => !empty($sSubentries),
                'content' => array(
                    'entry_subentries' => $sSubentries
                )
            )
        ));

        return array(
            'content' => $this->parseHtmlByName('entry-text-subentries.html', $aTmplVars),
            'menu' => $this->_getGetBlockMenu($aData, $sMenuItem)
        );
    }

    public function getTitleAuto($aData, $iMaxLen = 32, $sEllipsisSign = '...')
    {
        $sResult = $this->getTitle($aData);
        if(strlen($sResult) > 0 && $iMaxLen > 0)
            $sResult = strmaxtextlen($sResult, $iMaxLen, $sEllipsisSign);

        return $sResult;
    }

    public function getTitle($aData, $mixedProcessOutput = BX_DATA_TEXT)
    {
        $sResult = $this->_oConfig->getTitle($aData);
        if($mixedProcessOutput !== false && !empty($sResult))
            $sResult = bx_process_output($sResult, (int)$mixedProcessOutput);

        return $sResult;
    }

    public function getSummary($aData, $sTitle = '', $sText = '', $sUrl = '')
    {
        $oModule = $this->getModule();
        $CNF = &$oModule->_oConfig->CNF;

        $aBlock = $this->{$oModule->isPerformed($aData[$CNF['FIELD_ID']]) ? 'entryResults' : 'entrySubentries'}($aData);

        return $aBlock['content'];
    }

    protected function getUnit ($aData, $aParams = [])
    {
        $CNF = &$this->getModule()->_oConfig->CNF;

        $aResult = parent::getUnit($aData, $aParams);

        $sTemplate = 'unit';
        if(isset($aParams['template_name']))
            $sTemplate = $this->_getUnitName($aData, $aParams['template_name']);

        if(in_array($sTemplate, ['unit', 'unit_full']) && $aResult['bx_if:thumb']['condition']) {
            $oImagesTranscoder = BxDolTranscoderImage::getObjectInstance($CNF['OBJECT_IMAGES_TRANSCODER_COVER']);
            if($oImagesTranscoder && ($sPhotoCover = $oImagesTranscoder->getFileUrl($aData[$CNF['FIELD_THUMB']])))
                $aResult['bx_if:thumb']['content'] = array_merge($aResult['bx_if:thumb']['content'], [
                    'thumb_url' => $sPhotoCover,
                    'gallery_url' => $sPhotoCover
                ]);
        }

        if(($oMenuMeta = BxDolMenu::getObjectInstance($CNF['OBJECT_MENU_SNIPPET_META'], $this)) !== false) {
            $oMenuMeta->setContent($aData);

            $aResult = array_merge($aResult, [
                'bx_if:meta' => [
                    'condition' => true,
                    'content' => [
                        'meta' => $oMenuMeta->getCode()
                    ]
                ],
            ]);
        }

        return $aResult;
    }

    protected function getUnitThumbAndGallery ($aData)
    {
        list($sPhotoThumb, $sPhotoGallery) = parent::getUnitThumbAndGallery($aData);

        return array($sPhotoGallery, $sPhotoGallery);
    }

    protected function _getGetBlockMenu($aData, $sSelected = '')
    {
        $oModule = $this->getModule();
        $CNF = &$oModule->_oConfig->CNF;

        $sJsObject = $this->_oConfig->getJsObject('entry');
        $iContentId = $aData[$CNF['FIELD_ID']];

        $aBlocks = array(
            'subentries' => true, 
            'results' => (int)$aData[$CNF['FIELD_HIDDEN_RESULTS']] == 0 || $oModule->isPerformed($iContentId)
        );

        $aMenu = array();
        foreach($aBlocks as $sBlock => $bActive) {
            if(!$bActive) 
                continue;

            $sId = $this->_oConfig->getHtmlIds('block_link_' . $sBlock) . $aData['salt'];
            if(!empty($sSelected) && $sSelected == $sBlock)
                $sSelected = $sId;

            $aMenu[] = array('id' => $sId, 'name' => $sId, 'class' => '', 'link' => 'javascript:void(0)', 'onclick' => 'javascript:' . $sJsObject . '.changeBlock(this, \'' . $sBlock . '\', ' . bx_js_string(json_encode(array('content_id' => $iContentId, 'salt' => $aData['salt']))) . ')', 'target' => '_self', 'title' => _t('_bx_polls_menu_item_view_' . $sBlock));
        }

        if(count($aMenu) <= 1)
            return '';

        $sMenu = $this->_oConfig->getHtmlIds('block_menu');
        $oMenu = new BxTemplMenuInteractive(array('object' => $sMenu, 'menu_id' => $sMenu . '-' . $aData['salt'], 'menu_items' => $aMenu, 'template' => 'menu_interactive_vertical.html'));
        if(!empty($sSelected))
            $oMenu->setSelected('', $sSelected);

        return $oMenu;
    }
    
    protected function _getGetBlockContentSubentries($aData, $bDynamic = false)
    {
        $CNF = &$this->getModule()->_oConfig->CNF;

        $aSubentries = $this->_oDb->getSubentries(array('type' => 'entry_id', 'entry_id' => $aData[$CNF['FIELD_ID']]));
        if($this->_bIsApi) {
            // The ballot never contains scoring information.
            $bHidden = !empty($aData[$CNF['FIELD_HIDDEN_RESULTS']]) && !$this->getModule()->isPerformed($aData[$CNF['FIELD_ID']]);
            foreach($aSubentries as $i => $aRow) {
                unset($aSubentries[$i]['weight']);
                if($bHidden)
                    unset($aSubentries[$i]['votes'], $aSubentries[$i]['rate']);
            }
            return $aSubentries;
        }

        if(empty($aSubentries) || !is_array($aSubentries))
            return '';

        $aTmplVarsSubentries = array();
        foreach($aSubentries as $aSubentry) {
            $oVotes = BxDolVote::getObjectInstance($CNF['OBJECT_VOTES_SUBENTRIES'], $aSubentry['id']);
            $oVotes->setEntry($aData);

            $aTmplVarsSubentries[] = array(
                'subentry' => $oVotes->getElementBlock(array(
                    'dynamic_mode' => $bDynamic
                ))
            );
        }

    	return $this->parseHtmlByName('subentries.html', array(
            'html_id' => $this->_oConfig->getHtmlIds('content') . $aData[$CNF['FIELD_ID']],
            'bx_repeat:subentries' => $aTmplVarsSubentries,
            'bx_if:show_public' => array(
                'condition' => (int)$aData[$CNF['FIELD_ANONYMOUS_VOTING']] == 0,
                'content' => array()
            )
        ));
    }
    
    protected function _getGetBlockContentResults($aData, $bDynamic = false)
    {
        $oModule = $this->getModule();
        $CNF = &$oModule->_oConfig->CNF;

        $bAnonymous = (int)$aData[$CNF['FIELD_ANONYMOUS_VOTING']] == 1;
        $bHiddenResults = (int)$aData[$CNF['FIELD_HIDDEN_RESULTS']] == 1;

        $iContentId = (int)$aData[$CNF['FIELD_ID']];
        $aSubentries = $this->_oDb->getSubentries(['type' => 'entry_id', 'entry_id' => $iContentId]);
        if(empty($aSubentries) || !is_array($aSubentries))
            return $this->_bIsApi ? [] : '';

        if($bHiddenResults && !$oModule->isPerformed($iContentId))
            return $this->_bIsApi ? [] : '';
        
        $iTotal = 0;
        $iPoints = 0;
        $bWeighted = false;
        foreach($aSubentries as $aSubentry) {
            $iTotal += $aSubentry['votes'];
            $iPoints += (int)$aSubentry['weight'] * (int)$aSubentry['votes'];
            $bWeighted = $bWeighted || (int)$aSubentry['weight'] !== 1;
        }

        $aTmplVarsSubentries = array();
        foreach($aSubentries as $aSubentry) {
            $oVotes = BxDolVote::getObjectInstance($CNF['OBJECT_VOTES_SUBENTRIES'], $aSubentry['id']);
            $oVotes->setEntry($aData);

            $fPercent = $iTotal > 0 ? 100 * (float)$aSubentry['votes']/$iTotal : 0;
            $iAnswerPoints = (int)$aSubentry['weight'] * (int)$aSubentry['votes'];
            $aTmplVarsSubentries[] = array_merge([
                'title' => bx_process_output($aSubentry['title']),
                'width' => (int)round($fPercent) . '%',
                'percent' => _t('_bx_polls_txt_subentry_vote_percent', $iTotal > 0 ? round($fPercent, 2) : 0),
            ], ($this->_bIsApi ? [
                'weight' => (int)$aSubentry['weight'],
                'points' => $iAnswerPoints,
                'votes' => $oVotes->getCounterAPI(['show_counter_empty' => true, 'show_counter_in_brackets' => false]),
            ] : [
                'points' => $bWeighted ? _t('_bx_polls_txt_vote_points', $iAnswerPoints) : '',
                'votes' => $oVotes->getCounter(['show_counter_empty' => true, 'show_counter_in_brackets' => false]),
                'js_code' => $oVotes->getJsScript(['dynamic_mode' => $bDynamic])
            ]));
        }

        return $this->_bIsApi ? $aTmplVarsSubentries : $this->parseHtmlByName('subentries_results.html', array(
            'html_id' => $this->_oConfig->getHtmlIds('content') . $iContentId,
            'bx_repeat:subentries' => $aTmplVarsSubentries,
            'bx_if:weighted' => [
                'condition' => $bWeighted,
                'content' => ['total_points' => _t('_bx_polls_txt_total_points', $iPoints)],
            ],
        ));
    }
}

/** @} */
