<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 * @{
 */

/**
 * @see BxDolVote, BxDolVoteLikes
 */
class BxBaseVoteReactions extends BxDolVoteReactions
{
    protected $_sTmplNameBySummary;
    protected $_sTmplContentCounterWrapper = '';

    public function __construct($sSystem, $iId, $iInit = true, $oTemplate = false)
    {
        parent::__construct($sSystem, $iId, $iInit, $oTemplate);

        $this->_sJsClsName .= 'Reactions';

        $sHtmlId = str_replace(array('_' , ' '), array('-', '-'), $sSystem) . '-' . $iId;
        $this->_aHtmlIds = array_merge($this->_aHtmlIds, array(
            'main' => 'bx-vr-' . $sHtmlId,
            'do_menu' => 'bx-vr-do-menu-' . $sHtmlId,
            'do_popup' => 'bx-vr-do-popup-' . $sHtmlId
        ));

        $this->_aElementDefaults = [
            'show_do_vote_as_button' => false,
            'show_do_vote_as_button_small' => false,
            'show_do_vote_icon' => true,
            'show_do_vote_label' => false,
            'show_counter' => false,
            'show_counter_only' => true,
            'show_counter_empty' => true,
            'show_counter_style' => self::$_sCounterStyleDivided, //--- Alloved styles are 'simple', 'divided' and 'compound'
            'show_legend' => false,
            'show_script' => true
        ];
        $this->_aElementDefaultsApi = array_merge($this->_aElementDefaults, [
            'show_counter' => true,
            'show_counter_style' => self::$_sCounterStyleCompound
        ]);
        $this->_aElementParamsApi = array_merge($this->_aElementParamsApi, ['t']);

        $this->_sTmplNameBySummary = 'vote_by_summary_reactions.html';
        $this->_sTmplNameByList = 'vote_by_list_reactions.html';

        $this->_sTmplContentDoActionLabel = $this->_oTemplate->getHtml('vote_do_vote_label_reactions.html');
        $this->_sTmplContentCounterLabel = $this->_oTemplate->getHtml('vote_counter_label_reactions.html');
        $this->_sTmplContentCounterWrapper = $this->_oTemplate->getHtml('vote_counter_wrapper_reactions.html');
    }

    public function getJsClick($iValue = 0)
    {
        if(empty($iValue))
            $iValue = $this->getValue();

        $sResult = '';
        if($this->_bQuickMode || ($this->_bSingleMode && !$this->isFreeEmojiAllowed()))
            $sResult = $this->getJsClickDo($this->_aDataList[$this->_sDefault]['name'], $iValue);
        else
            $sResult = $this->getJsObjectName() . '.toggleDoPopup(this, ' . $iValue . ')';

        return $sResult;
    }

    public function getJsClickDo($sReaction, $iValue = 0)
    {
        if(empty($iValue))
            $iValue = $this->getValue();

        return $this->getJsObjectName() . '.vote(this, ' . $iValue . ', \'' . $sReaction . '\')';
    }

    public function getJsClickCounter($aParams = array())
    {
        $sJsObject = $this->getJsObjectName();
        $sJsMethod = 'toggleByPopup';

        if(isset($aParams['show_counter_style']) && in_array($aParams['show_counter_style'], array(self::$_sCounterStyleCompound, self::$_sCounterStyleSimple)))
            return $sJsObject . '.' . $sJsMethod . '(this)';

        $sReaction = !empty($aParams['reaction']) ? $aParams['reaction'] : $this->_sDefault;
        return $sJsObject . '.' . $sJsMethod . '(this, \'' . $sReaction . '\')';
    }

    public function getCounter($aParams = [])
    {
        $aParams = array_merge($this->_aElementDefaults, $aParams);

        //--- 'Split counters' setting, as in the API: a counter per reaction, or one total. A page that asks for
        //--- the 'simple' counter (a bare number) keeps it.
        if($aParams['show_counter_style'] != self::$_sCounterStyleSimple)
            $aParams['show_counter_style'] = $this->isSplitCounters() ? self::$_sCounterStyleDivided : self::$_sCounterStyleCompound;

        $sDefault = $aParams['show_counter_style'];
        $sCounterStyle = $aParams['show_counter_style'];

        $sMethodPrefix = '_getCounter';
        $sMethod = $sMethodPrefix . bx_gen_method_name($sCounterStyle);
        if(!method_exists($this, $sMethod))
            $sMethod = $sMethodPrefix . bx_gen_method_name($sDefault);

        return $this->$sMethod($aParams);
    }

    public function getCounterAPI($aParams = [])
    {
        $aParams = array_merge($this->_aElementDefaultsApi, $aParams);

        $aVote = $this->_getVote();
        $aReactions = $this->getCountedReactions($aVote);

        $aItems = [];
        foreach($aReactions as $sName) {
            $aReaction = $this->getReaction($sName);
            $iCount = (int)$aVote['count_' . $sName];
            $sUse = $aReaction !== false ? $this->getReactionUse($aReaction) : 'emoji';
            $sColorRaw = (string)($aReaction !== false ? ($aReaction['color'] ?? '') : '');
            $aItem = [
                'name' => $sName,
                'count' => $iCount,
                'sum' => $aVote['sum_' . $sName],
                'rate' => $aVote['rate_' . $sName],
                'use' => $sUse,
                'icon' => $aReaction !== false ? $this->_getIconAPI($aReaction) : '',
                'color' => $sColorRaw !== '' ? (BxDolApiV2Map::reactionColor($sColorRaw) ?? '') : '',
                'color_dark' => $sColorRaw !== '' ? (BxDolApiV2Map::reactionColorDark($sColorRaw) ?? '') : '',
                'emoji' => $aReaction !== false ? $aReaction['emoji'] : '',
                'title' => $aReaction !== false ? _t($aReaction['title']) : ''
            ];
            if($aReaction !== false && $sUse === 'image' && !empty($aReaction['image']))
                $aItem['image'] = $this->_getImageAPI($aReaction['image']);

            $aItems[] = $aItem;
        }

        //--- 'Split counters' setting: a counter per reaction.
        if($this->isSplitCounters())
            $sStyle = self::$_sCounterStyleDivided;
        else
            $sStyle = !empty($aParams['show_counter_style']) ? $aParams['show_counter_style'] : $this->_aElementDefaults['show_counter_style'];

        return ['type' => $sStyle, 'items' => $aItems];
    }

    public function _getCounterSimple($aParams = array())
    {
        $bDynamicMode = isset($aParams['dynamic_mode']) && (bool)$aParams['dynamic_mode'] === true;
        $bShowCounterEmpty = isset($aParams['show_counter_empty']) && (bool)$aParams['show_counter_empty'] === true;
        $bShowScript = !isset($aParams['show_script']) || (bool)$aParams['show_script'] === true;

        $bVote = $this->_isVote();
        $aVote = $this->_getVote();
        $aReactions = $this->getCountedReactions($aVote);

        $sClass = isset($aParams['class_counter']) ? $aParams['class_counter'] : '';
        if(isset($aParams['show_do_vote_as_button_small']) && (bool)$aParams['show_do_vote_as_button_small'] === true)
            $sClass .= ' bx-btn-small-height';
        else if(isset($aParams['show_do_vote_as_button']) && (bool)$aParams['show_do_vote_as_button'] === true)
            $sClass .= ' bx-btn-height';

        $aParams['id_counter'] = '';

        // A count shown as the action's label (a menu's Counters `count`) is text: pressing it is the action's press.
        $bActive = !isset($aParams['show_counter_active']) || (bool)$aParams['show_counter_active'] === true;

        $iResultC = $iResultS = 0;
        foreach($aReactions as $sName) {
            $iResultC += (int)$aVote['count_' . $sName];
            $iResultS += (int)$aVote['sum_' . $sName];
        }

        $aParams = array_merge($aParams, array(
            'show_counter_active' => false,
            'show_counter_label_icon' => false,
            'show_counter_label_text' => true,
            'class_counter' => ' total-count ' . $sClass,
            'reaction' => '',
            'vote' => array(
                'count' => $iResultC,
                'sum' => $iResultS,
                'rate' => $iResultC > 0 ? round($iResultS / $iResultC, 2) : 0,
            )
        ));

        return $this->_oTemplate->parseHtmlByContent($this->_getTmplContentCounterWrapper(), array(
            'html_id' => $this->_aHtmlIds['counter'],
            'style_prefix' => $this->_sStylePrefix,
            'class' => $this->_aHtmlIds['counter'] . (!$bVote && !$bShowCounterEmpty ? ' bx-vc-hidden' : ''),
            'type' => $this->_sType,
            'style' => self::$_sCounterStyleSimple,
            'bx_if:show_link' => array(
                'condition' => $bActive,
                'content' => array(
                    'href' => 'javascript:void(0)',
                    'onclick' => 'javascript:' . $this->getJsClickCounter($aParams),
                    'title' => bx_html_attribute($this->_getTitleDoBy($aParams)),
                    'counter' => $bActive ? parent::getCounter(array_merge($aParams, array('show_script' => false))) : '',
                )
            ),
            'bx_if:show_text' => array(
                'condition' => !$bActive,
                'content' => array(
                    // BxDolVoteReactions.js passes a press on it to the action's own control.
                    'text_class' => 'bx-vote-counter-do cursor-pointer',
                    'counter' => !$bActive ? parent::getCounter(array_merge($aParams, array('show_script' => false))) : '',
                )
            ),
            'script' => $bShowScript ? $this->getJsScript($aParams) : ''
        ));
    }

    public function _getCounterDivided($aParams = array())
    {
        $bDynamicMode = isset($aParams['dynamic_mode']) && (bool)$aParams['dynamic_mode'] === true;
        $bShowCounterEmpty = isset($aParams['show_counter_empty']) && (bool)$aParams['show_counter_empty'] === true;
        $bShowScript = !isset($aParams['show_script']) || (bool)$aParams['show_script'] === true;

        $bVote = $this->_isVote();
        $aVote = $this->_getVote();
        $aReactions = $this->getCountedReactions($aVote);

        $sClass = isset($aParams['class_counter']) ? $aParams['class_counter'] : '';
        if(isset($aParams['show_do_vote_as_button_small']) && (bool)$aParams['show_do_vote_as_button_small'] === true)
            $sClass .= ' bx-btn-small-height';
        else if(isset($aParams['show_do_vote_as_button']) && (bool)$aParams['show_do_vote_as_button'] === true)
            $sClass .= ' bx-btn-height';
        $sClass .= ' bx-def-margin-sec-right';

        $aParams['id_counter'] = '';

        $sResult = '';
        foreach($aReactions as $sName) {
            $iCount = (int)$aVote['count_' . $sName];

            $aParams['class_counter'] = ($iCount == 0 && (!$bShowCounterEmpty || $sName != $this->_sDefault || $bVote) ? ' bx-vc-hidden' : '') . ' ' . $sName . ' ' . $sClass;
            $aParams['reaction'] = $sName;
            $aParams['vote'] = array(
                'count' => $iCount,
                'sum' => $aVote['sum_' . $sName],
                'rate' => $aVote['rate_' . $sName],
            );

            $sResult .= parent::getCounter(array_merge($aParams, array('show_script' => false)));
        }

        return $this->_oTemplate->parseHtmlByContent($this->_getTmplContentCounterWrapper(), array(
            'html_id' => $this->_aHtmlIds['counter'],
            'style_prefix' => $this->_sStylePrefix,
            'class' => $this->_aHtmlIds['counter'] . (!$bVote && !$bShowCounterEmpty ? ' bx-vc-hidden' : ''),
            'type' => $this->_sType,
            'style' => self::$_sCounterStyleDivided,
            'bx_if:show_link' => array(
                'condition' => false,
                'content' => array()
            ),
            'bx_if:show_text' => array(
                'condition' => true,
                'content' => array(
                    'text_class' => '',
                    'counter' => $sResult,
                )
            ),
            'script' => $bShowScript ? $this->getJsScript($aParams) : ''
        ));
    }

    public function _getCounterCompound($aParams = array())
    {
        $bDynamicMode = isset($aParams['dynamic_mode']) && (bool)$aParams['dynamic_mode'] === true;
        $bShowCounterEmpty = isset($aParams['show_counter_empty']) && (bool)$aParams['show_counter_empty'] === true;
        $bShowScript = !isset($aParams['show_script']) || (bool)$aParams['show_script'] === true;

        $bVote = $this->_isVote();
        $aVote = $this->_getVote();
        $aReactions = $this->getCountedReactions($aVote);

        $sClass = isset($aParams['class_counter']) ? $aParams['class_counter'] : '';
        if(isset($aParams['show_do_vote_as_button_small']) && (bool)$aParams['show_do_vote_as_button_small'] === true)
            $sClass .= ' bx-btn-small-height';
        else if(isset($aParams['show_do_vote_as_button']) && (bool)$aParams['show_do_vote_as_button'] === true)
            $sClass .= ' bx-btn-height';

        $aParams['id_counter'] = '';

        $sResult = '';
        $iResultC = $iResultS = 0;
        foreach($aReactions as $sName) {
            $iCount = (int)$aVote['count_' . $sName];

            $aParams = array_merge($aParams, array(
                'show_counter_active' => false,
                'show_counter_label_icon' => true,
                'show_counter_label_text' => false,
                'class_counter' => ($iCount == 0 && (!$bShowCounterEmpty || $sName != $this->_sDefault || $bVote) ? ' bx-vc-hidden' : '') . ' ' . $sName . ' ' . $sClass,
                'reaction' => $sName,
                'vote' => array(
                    'count' => $iCount,
                    'sum' => $aVote['sum_' . $sName],
                    'rate' => $aVote['rate_' . $sName],
                )
            ));

            $iResultC += $iCount;
            $iResultS += (int)$aVote['sum_' . $sName];
            $sResult .= trim(parent::getCounter(array_merge($aParams, [
                'show_script' => false
            ])));
        }

        $aParams = array_merge($aParams, array(
            'show_counter_active' => false,
            'show_counter_label_icon' => false,
            'show_counter_label_text' => true,
            'class_counter' => ' total-count ' . $sClass,
            'reaction' => '',
            'vote' => array(
                'count' => $iResultC,
                'sum' => $iResultS,
                'rate' => $iResultC > 0 ? round($iResultS / $iResultC, 2) : 0,
            )
        ));
        $sResult .= parent::getCounter(array_merge($aParams, array('show_script' => false)));

        $sClassWrapper = 'sys-action-counter';
        if(isset($aParams['show_counter_only']) && (bool)$aParams['show_counter_only'] === true)
            $sClassWrapper .= ' sys-ac-only';

        $sClassWrapper .= ' ' . $this->_aHtmlIds['counter'] . (!$bVote && !$bShowCounterEmpty ? ' bx-vc-hidden' : '');

        return $this->_oTemplate->parseHtmlByContent($this->_getTmplContentCounterWrapper(), array(
            'html_id' => $this->_aHtmlIds['counter'],
            'style_prefix' => $this->_sStylePrefix,
            'class' => $sClassWrapper,
            'type' => $this->_sType,
            'style' => self::$_sCounterStyleCompound,
            'bx_if:show_link' => array(
                'condition' => true,
                'content' => array(
                    'href' => 'javascript:void(0)',
                    'onclick' => 'javascript:' . $this->getJsClickCounter($aParams),
                    'title' => bx_html_attribute($this->_getTitleDoBy($aParams)),
                    'counter' => $sResult,
                )
            ),
            'bx_if:show_text' => array(
                'condition' => false,
                'content' => array()
            ),
            'script' => $bShowScript ? $this->getJsScript($aParams) : ''
        ));
    }

    public function getElement($aParams = array())
    {
        $sClass = $this->_sStylePrefix . '-' . $this->_sType;
        if(isset($aParams['show_do_vote_as_button_small']) && (bool)$aParams['show_do_vote_as_button_small'] === true)
            $sClass .=  '-button-small';
        else if(isset($aParams['show_do_vote_as_button']) && (bool)$aParams['show_do_vote_as_button'] === true)
            $sClass .= '-button';

        $aParams['class_element'] = isset($aParams['class_element']) ? $aParams['class_element'] : '';
        $aParams['class_element'] .= ' ' . $sClass;

        return parent::getElement($aParams);
    }
    
    public function getElementAPI($aParams = [])
    {
        $aReactions = $this->getReactions();

        $aT = [];
        foreach($aReactions as $sName)
            $aT[$sName] = _t($this->_aDataList[$sName]['title']);

        $aResult = parent::getElementAPI(array_merge($aParams, [
            't' => $aT
        ]));

        if(is_array($aResult) && isset($aResult['type']))
            $aResult['options'] = $this->getOptionsAPI();

        return $aResult;
    }

    /**
     * Reactions settings and the list, for clients that build their own picker.
     */
    public function getOptionsAPI()
    {
        $aItems = [];
        foreach($this->getReactions(true) as $sName => $aReaction) {
            if($sName === $this->_sDefault)
                continue;

            $sUse = $this->getReactionUse($aReaction);
            $sColorRaw = (string)($aReaction['color'] ?? '');
            $aItem = [
                'name' => $sName,
                'title' => _t($aReaction['title']),
                'use' => $sUse,
                'icon' => $this->_getIconAPI($aReaction),
                'color' => $sColorRaw !== '' ? (BxDolApiV2Map::reactionColor($sColorRaw) ?? '') : '',
                'color_dark' => $sColorRaw !== '' ? (BxDolApiV2Map::reactionColorDark($sColorRaw) ?? '') : '',
                'emoji' => $aReaction['emoji'],
            ];
            if($sUse === 'image' && !empty($aReaction['image']))
                $aItem['image'] = $this->_getImageAPI($aReaction['image']);

            $aItems[] = $aItem;
        }

        return [
            'mode' => $this->getMode(),
            'display' => $this->getDisplay(),
            'default' => $this->getDefaultReaction(),
            'per_user' => $this->getPerUser(),
            'split_counters' => $this->isSplitCounters(),
            'items' => $aItems,
        ];
    }

    protected function _getIconAPI($aReaction)
    {
        $sRaw = trim((string)($aReaction['icon'] ?? ''));
        if($sRaw === '')
            return '';

        $sLucide = BxDolApiV2Map::reactionIcon($sRaw);
        return $sLucide !== null ? $sLucide : $sRaw;
    }

    protected function _getImageAPI($sImage)
    {
        $sImage = trim((string)$sImage);
        if($sImage === '')
            return '';

        if(stripos($sImage, '<svg') === 0)
            return $sImage;

        list($sIconFont, $sIconUrl, $sIconA, $sIconHtml) = BxTemplFunctions::getInstanceWithTemplate($this->_oTemplate)->getIcon($sImage);
        if(!empty($sIconUrl))
            return bx_absolute_url($sIconUrl);

        if(!empty($sIconHtml) && stripos(trim($sIconHtml), '<svg') === 0)
            return trim($sIconHtml);

        return '';
    }

    public function getPerformedByAPI($aParams = [])
    {
        if (!$this->isAllowedVoteViewVoters())
            return ['code' => BX_DOL_OBJECT_ERR_ACCESS_DENIED, 'message' => $this->msgErrAllowedVoteViewVoters()];

        $aObject = $this->_oQuery->getObjectInfo($this->getId());
        if (empty($aObject) || !is_array($aObject) || !$this->_isAllowedVoteByObject($aObject))
            return ['code' => BX_DOL_OBJECT_ERR_ACCESS_DENIED, 'message' => _t('_sys_txt_access_denied')];

        if(!empty($aParams['reaction']))
            $aReactions = $this->getReaction($aParams['reaction']) !== false ? [$aParams['reaction']] : [];
        else
            $aReactions = $this->getCountedReactions($this->_getVote());

        $aResult = [];
        foreach($aReactions as $sReaction) {
            $aValues = $this->_oQuery->getPerformed(['type' => 'by', 'object_id' => $this->getId(), 'reaction'=> $sReaction]);

            $aTmplUsers = [];
            foreach($aValues as $mValue) {
                $mValue = is_array($mValue) ? $mValue : ['author_id' => (int)$mValue, 'reaction' => ''];

                $aTmplUsers[] = BxDolProfile::getData($mValue['author_id']);
            }

            $aResult[$sReaction] = $aTmplUsers;
        }

        return [
            'performed_by' => $aResult
        ];
    }

    /**
     * Internal methods.
     */
    protected function _prepareParamsData($aParams)
    {
        return parent::_prepareParamsData(array_merge([
            'bQuickMode' => $this->_bQuickMode,
            'bSingleMode' => $this->_bSingleMode && !$this->isFreeEmojiAllowed(),
            'bEmojiPicker' => $this->isFreeEmojiAllowed()
        ], $aParams));
    }

    protected function _isShowDoVote($aParams, $isAllowedVote, $bCount)
    {
        $bResult = parent::_isShowDoVote($aParams, $isAllowedVote, $bCount);
        if(!$bResult)
            return $bResult;

        return $isAllowedVote;
    }

    protected function _getDoVote($aParams = array(), $isAllowedVote = true)
    {
        $bUndo = $this->isUndo();
    	$bVoted = isset($aParams['is_voted']) && (bool)$aParams['is_voted'] === true;
        $bShowDoVoteAsButtonSmall = isset($aParams['show_do_vote_as_button_small']) && (bool)$aParams['show_do_vote_as_button_small'] === true;
        $bShowDoVoteAsButton = !$bShowDoVoteAsButtonSmall && isset($aParams['show_do_vote_as_button']) && (bool)$aParams['show_do_vote_as_button'] === true;

        //--- With several reactions per person allowed, one can add more until the limit.
        $aReactionsBy = $bVoted ? $this->getReactionsBy($this->getId(), $this->_getAuthorId()) : [];
        $bDisabled = !$isAllowedVote || ($bVoted && !$bUndo && count($aReactionsBy) >= $this->getPerUser());

        $sClass = '';
        if($bShowDoVoteAsButton)
            $sClass = ' bx-btn';
        else if ($bShowDoVoteAsButtonSmall)
            $sClass = ' bx-btn bx-btn-small';

        $iValue = 0;
        $sReaction = '';
        $sJsClick = '';
        if(!$bDisabled) {
            if($bVoted && $bUndo) {
                $sClass = ' ' . $this->_sStylePrefix . '-voted' . $sClass;

                $iValue = $aParams['track']['value'];
                $sReaction = $aParams['track']['reaction'];
                $sJsClick = $this->getJsClickDo($sReaction, $iValue);
            }
            else {
                $iValue = $this->getValue();
                $sReaction = $this->_aDataList[$this->_sDefault]['name'];
                $sJsClick = $this->getJsClick($iValue);
            }
        }
        else
            $sClass .= $bShowDoVoteAsButton || $bShowDoVoteAsButtonSmall ? ' bx-btn-disabled' : ' ' . $this->_sStylePrefix . '-disabled';

        if($this->_bIsApi)
            return [
                'is_undo' => $bUndo,
                'is_voted' => $bVoted,
                'is_disabled' => $bDisabled,
                'value' => $iValue,
                'reaction' => $bVoted ? ($sReaction !== '' ? $sReaction : $aParams['track']['reaction']) : $this->_sDefault,
                'reactions' => $aReactionsBy,
                'default' => $this->getDefaultReaction(),
                'title' => _t($this->_getTitleDoWithTrack($bVoted, $aParams['track'])),
            ];

        return $this->_oTemplate->parseLink('javascript:void(0)', $this->_getDoVoteLabel($aParams), array(
            'class' => $this->_sStylePrefix . '-do-vote' . $sClass,
            'title' => _t($this->_getTitleDoWithTrack($bVoted, $aParams['track'])),
            'onclick' => $sJsClick,
            'bx-vote-reaction' => $sReaction,
            'bx-vote-value' => $iValue,
        ));
    }

    protected function _getDoVoteLabel($aParams = array())
    {
    	$bVoted = isset($aParams['is_voted']) && (bool)$aParams['is_voted'] === true;
        $aTrack = $bVoted ? $aParams['track'] : [];

        $sReaction = $bVoted ? $aTrack['reaction'] : $this->_sDefault;
        $aReaction = $this->getReaction($sReaction);

        $sUse = $this->getReactionUse($aReaction);
        if(!$bVoted && $sUse === 'emoji' && !empty($aReaction['icon']))
            $sUse = 'icon';
        
        return $this->_oTemplate->parseHtmlByContent($this->_getTmplContentDoActionLabel(), array(
            'style_prefix' => $this->_sStylePrefix,
            'bx_if:show_icon' => [
                'condition' => isset($aParams['show_do_vote_icon']) && (bool)$aParams['show_do_vote_icon'] === true,
                'content' => [
                    'style_prefix' => $this->_sStylePrefix,
                    'bx_if:show_as_icon' => [
                        'condition' => $sUse == 'icon',
                        'content' => [
                            'name' => $sUse == 'icon' ? $this->_getIconDoWithTrack($bVoted, $aTrack) : '',
                        ]
                    ],
                    'bx_if:show_as_emoji' => [
                        'condition' => $sUse == 'emoji',
                        'content' => [
                            'emoji' => $sUse == 'emoji' ? $this->_getEmojiDoWithTrack($bVoted, $aTrack) : '',
                        ]
                    ],
                    'bx_if:show_as_image' => [
                        'condition' => $sUse == 'image',
                        'content' => [
                            'image' => $sUse == 'image' ? $this->_getImageDoWithTrack($bVoted, $aTrack) : '',
                        ]
                    ],
                ]
            ],
            'bx_if:show_text' => array(
                'condition' => isset($aParams['show_do_vote_label']) && (bool)$aParams['show_do_vote_label'] === true,
                'content' => array(
                    'style_prefix' => $this->_sStylePrefix,
                    'text' => _t($this->_getTitleDoWithTrack($bVoted, $aTrack))
                )
            )
        ));
    }

    public function _getDoVoteMenu($iValue = 0)
    {
        if(empty($iValue))
            $iValue = $this->getValue();

        $oMenu = BxTemplMenu::getObjectInstance($this->_sMenuDoVote);
        if(!$oMenu)
            return false;

        $oMenu->setParams(array(
            'object' => &$this,
            'value' => $iValue,
        ));
        return $oMenu;
    }

    public function _getDoVotePopup($iValue = 0)
    {
        $oMenu = $this->_getDoVoteMenu($iValue);
        if($oMenu === false)
            return '';

        return $oMenu->getCode();
    }

    protected function _getCounterLabel($iCount, $aParams = array())
    {
        $sReaction = !empty($aParams['reaction']) ? $aParams['reaction'] : $this->_sDefault;
        $aReaction = $this->getReaction($sReaction);

        $sUse = $this->getReactionUse($aReaction);

        return $this->_oTemplate->parseHtmlByContent($this->_getTmplContentCounterLabel(), array(
            'style_prefix' => $this->_sStylePrefix,
            'bx_if:show_icon' => array(
                'condition' => !isset($aParams['show_counter_label_icon']) || (bool)$aParams['show_counter_label_icon'] === true,
                'content' => array(
                    'style_prefix' => $this->_sStylePrefix,
                    'bx_if:show_as_icon' => [
                        'condition' => $sUse == 'icon',
                        'content' => [
                            'name' => $sUse == 'icon' ? $this->getIcon($sReaction) : '',
                        ]
                    ],
                    'bx_if:show_as_emoji' => [
                        'condition' => $sUse == 'emoji',
                        'content' => [
                            'emoji' => $sUse == 'emoji' ? $this->getEmoji($sReaction) : '',
                        ]
                    ],
                    'bx_if:show_as_image' => [
                        'condition' => $sUse == 'image',
                        'content' => [
                            'image' => $sUse == 'image' ? $this->getImage($sReaction) : '',
                        ]
                    ],
                    'title_attr' => bx_html_attribute($aReaction !== false ? _t($aReaction['title']) : ''),
                )
            ),
            'bx_if:show_text' => array(
                'condition' => !isset($aParams['show_counter_label_text']) || (bool)$aParams['show_counter_label_text'] === true,
                'content' => array(
                    'style_prefix' => $this->_sStylePrefix,
                    'text' => parent::_getCounterLabel($iCount)
                )
            )
        ));
    }

    protected function _getVotedBy($aParams = array())
    {
        if(!isset($aParams['reaction']))
            return $this->_getVotedBySummary($aParams);

        $aReactions = $this->getReactions(true);

        $bSummary = $aParams['reaction'] == 'summary';

        $aBrowseParams = array('type' => 'by', 'object_id' => $this->getId());
        if(!$bSummary)
            $aBrowseParams['reaction'] = $aParams['reaction'];

        $aValues = $this->_oQuery->getPerformed($aBrowseParams);

        $aTmplUsers = array();
        foreach($aValues as $mValue) {
            $mValue = is_array($mValue) ? $mValue : array('author_id' => (int)$mValue, 'reaction' => '');

            $aTmplReaction = [];
            if($bSummary) {
                $sUse = $this->getReactionUse($mValue['reaction']);

                $aTmplReaction = [
                    'style_prefix' => $this->_sStylePrefix,
                    'bx_if:show_as_icon' => [
                        'condition' => $sUse == 'icon',
                        'content' => [
                            'name' => $sUse == 'icon' ? $this->getIcon($mValue['reaction']) : '',
                        ]
                    ],
                    'bx_if:show_as_emoji' => [
                        'condition' => $sUse == 'emoji',
                        'content' => [
                            'emoji' => $sUse == 'emoji' ? $this->getEmoji($mValue['reaction']) : '',
                        ]
                    ],
                    'bx_if:show_as_image' => [
                        'condition' => $sUse == 'image',
                        'content' => [
                            'image' => $sUse == 'image' ? $this->getImage($mValue['reaction']) : '',
                        ]
                    ],
                ];
            }
            
            list($sUserName, $sUserUrl, $sUserIcon, $sUserUnit) = $this->_getAuthorInfo($mValue['author_id']);
            $aTmplUsers[] = array(
                'style_prefix' => $this->_sStylePrefix,
                'user_unit' => $sUserUnit,
                'bx_if:show_reaction' => array(
                    'condition' => $bSummary,
                    'content' => $aTmplReaction
                )
            );
        }

        if(empty($aTmplUsers))
            $aTmplUsers = MsgBox(_t('_Empty'));

        return $this->_oTemplate->parseHtmlByName($this->_sTmplNameByList, array(
            'style_prefix' => $this->_sStylePrefix,
            'class' => ' ' . $this->_sStylePrefix . '-bl-' . $aParams['reaction'],
            'bx_repeat:list' => $aTmplUsers
        ));
    }

    protected function _getVotedBySummary($aParams = array())
    {
        $sJsObject = $this->getJsObjectName();

        $sTxtSummary = _t('_vote_do_by_summary');
        $aReactions = array_merge(['summary' => []], $this->getReactions(true));

        $aMenuItems = array();
        $aTmplVarsLists = array();
        foreach ($aReactions as $sReaction => $aReaction) {
            if($sReaction == $this->_sDefault)
                continue;

            $bSummary = $sReaction == 'summary';
            $sUse = !$bSummary ? $this->getReactionUse($aReaction) : 'emoji';
            
            $sIcon = '';
            switch($sUse) {
                case 'icon':
                    $sIcon = $this->_oTemplate->parseIcon($this->getIcon($sReaction));
                    break;

                case 'emoji':
                    $sIcon = $this->getEmoji($sReaction);
                    break;

                case 'image':
                    $sIcon = $this->getImage($sReaction);
                    break;
            }

            $sTitle = !$bSummary ? $sIcon : $sTxtSummary;
            $sTitleAttr = !$bSummary ? _t('_vote_do_by_x_reaction', _t($this->_aDataList[$sReaction]['title'])) : $sTxtSummary;

            $sName = $this->_sStylePrefix . '-' . $sReaction;
            $aMenuItems[] = array('id' => $sName, 'name' => $sName, 'class' => '', 'link' => 'javascript:void(0)', 'onclick' => 'javascript:' . $sJsObject . '.changeVotedBy(this, \'' . $sReaction . '\')', 'target' => '_self', 'title' => $sTitle, 'title_attr' => $sTitleAttr, 'active' => 1);

            $aTmplVarsLists[] = array(
                'content' => $this->_getVotedBy(array('reaction' => $sReaction))
            );
        }

        $oMenu = new BxTemplMenuInteractive(array('template' => 'menu_interactive_vertical.html', 'menu_id'=> $this->_sStylePrefix . '-voted-by', 'menu_items' => $aMenuItems));
        $oMenu->setSelected('', $this->_sStylePrefix . '-summary');

        return $this->_oTemplate->parseHtmlByName($this->_sTmplNameBySummary, array(
            'style_prefix' => $this->_sStylePrefix,
            'title' => '',
            'menu' => $oMenu->getCode(),
            'bx_repeat:lists' => $aTmplVarsLists
        ));
    }

    protected function _getTmplContentCounterWrapper()
    {
        return $this->_sTmplContentCounterWrapper;
    }
}

/** @} */
