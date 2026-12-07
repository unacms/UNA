<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Forum Forum
 * @ingroup     UnaModules
 *
 * @{
 */

/*
 * Module representation.
 */
class BxForumTemplate extends BxBaseModTextTemplate
{
    /**
     * Constructor
     */
    function __construct(&$oConfig, &$oDb)
    {
        $this->MODULE = 'bx_forum';
        parent::__construct($oConfig, $oDb);
    }

    public function entryBreadcrumb($aContentInfo, $aTmplVarsItems = array())
    {
    	$CNF = &BxDolModule::getInstance($this->MODULE)->_oConfig->CNF;

        $oPermalink = BxDolPermalinks::getInstance();
        $oCategory = BxDolCategory::getObjectInstance($CNF['OBJECT_CATEGORY']);

    	$aTmplVarsItems = array(array(
        	'url' => bx_append_url_params($oPermalink->permalink('page.php?i=' . $CNF['URI_CATEGORY_ENTRIES']), array(
        		'category' => $aContentInfo[$CNF['FIELD_CATEGORY']]
        	)),
        	'title' => $oCategory->getCategoryTitle($aContentInfo[$CNF['FIELD_CATEGORY']])
        ), array(
        	'url' => $oPermalink->permalink('page.php?i=' . $CNF['URI_VIEW_ENTRY'] . '&id=' . $aContentInfo[$CNF['FIELD_ID']]),
        	'title' => bx_process_output($aContentInfo[$CNF['FIELD_TITLE']])
        ));

    	return parent::entryBreadcrumb($aContentInfo, $aTmplVarsItems);
    }

    public function entryParticipants($aContentInfo, $iMaxVisible = 2, $sFloat = 'left')
    {
        $oModule = BxDolModule::getInstance($this->MODULE);
        $CNF = &$oModule->_oConfig->CNF;

        $iAuthorId = $aContentInfo[$CNF['FIELD_AUTHOR']];
        $aParticipants = $this->_oDb->getComments(array('type' => 'author_comments', 'object_id' => $aContentInfo[$CNF['FIELD_ID']]));
        $aParticipants[$iAuthorId] = !empty($aParticipants[$iAuthorId]) ? $aParticipants[$iAuthorId] + 1 : 1;

        // sort participants: first - current user, second - last replier, third - author, all others sorted by max number of posts
        $aParticipants = $oModule->sortParticipants($aParticipants, $aContentInfo['lr_profile_id'], $iAuthorId);
        $iParticipantsNum = count($aParticipants);

        // prepare template variables
        $aVarsPopup = array (
            'float' => 'none',
            'bx_repeat:participants' => array(),
            'bx_if:participants_more' => array(
                'condition' => false,
                'content' => array(),
            ),
        );
        $aVars = array (
            'float' => $sFloat,
            'bx_repeat:participants' => array(),
            'bx_if:participants_more' => array(
                'condition' => $iParticipantsNum > $iMaxVisible,
                'content' => array(
                    'popup' => '',
                    'title_more' => _t('_bx_forum_more', $iParticipantsNum - $iMaxVisible),
                    'float' => $sFloat,
                    'id' => $this->MODULE . '-popup-' . $aContentInfo[$CNF['FIELD_ID']],
                ),
            ),
        );
        $i = 0;
        foreach ($aParticipants as $iProfileId => $iComments) {
            $oProfile = BxDolProfile::getInstanceMagic($iProfileId);

            $aParticipant = array (
                'id' => $oProfile->id(),
                'unit' => $oProfile->getUnit(0, array('template' => 'unit_wo_info')),
                'float' => $sFloat,
                'class' => $iAuthorId == $iProfileId ? 'bx-forum-participant-author' : '',
            	'bx_if:replies_count' => array(
            		'condition' => $iComments > 0,
            		'content' => array(
            			'count' => $iComments
            		)
            	),
                'bx_if:last_replier' => array (
                    'condition' => ($aContentInfo['lr_profile_id'] == $iProfileId),
                    'content' => array (
                        'id' => $oProfile->id(),
                        'title' => bx_html_attribute(_t('_bx_forum_participant_last_replier')),
                    ),
                ),
                'bx_if:author'  => array (
                    'condition' => $iAuthorId == $iProfileId,
                    'content' => array (
                        'id' => $oProfile->id(),
                        'title' => bx_html_attribute(_t('_bx_forum_participant_author')),
                    ),
                ),
            );

            if ($i < $iMaxVisible)
                $aVars['bx_repeat:participants'][] = $aParticipant;
            if ($i >= $iMaxVisible)
                $aVarsPopup['bx_repeat:participants'][] = $aParticipant;

            ++$i;
        }

        if ($aVarsPopup['bx_repeat:participants']) {
            $aVars['bx_if:participants_more']['content']['popup'] = BxTemplFunctions::getInstance()->popupBox('', _t('_bx_forum_page_block_title_entry_participants'), $this->parseHtmlByName('participants.html', $aVarsPopup));
        }

        return $this->parseHtmlByName('participants.html', $aVars);
    }

	function getEntryAuthor($aRow)
    {
    	$oProfileAuthor = BxDolProfile::getInstanceMagic($aRow['author']);

    	return $this->parseHtmlByName('entry-author.html', array(
			'unit' => $oProfileAuthor->getUnit(0, array('template' => 'unit_wo_info')),
    	));
    }

    function getEntryPreview($aRow, $aParams = [])
    {
        if($this->_oModule->checkAllowedView($aRow) !== CHECK_ACTION_RESULT_ALLOWED) {
            return $this->parseHtmlByName('entry-preview-private.html', []);
        }

        return $this->parseHtmlByName('entry-preview.html', [
            'discussion_row' => $this->getDiscussionRow($aRow),
        ]);
    }

    public function getDiscussionRow($aRow)
    {
        return $this->parseHtmlByName('discussion-row.html', $this->_getDiscussionRowVars($aRow));
    }

    protected function _getDiscussionRowActivity($aRow, $oProfileAuthor)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        $iLastReplyCommentId = (int)($aRow[$CNF['FIELD_LR_COMMENT_ID']] ?? 0);
        $iLastReplyAuthor = (int)($aRow[$CNF['FIELD_LR_AUTHOR']] ?? 0);
        $bHasReply = $iLastReplyCommentId > 0 && $iLastReplyAuthor !== 0;

        if($bHasReply) {
            $oActor = BxDolProfile::getInstanceMagic($iLastReplyAuthor);
            $iActivityTs = (int)($aRow[$CNF['FIELD_LR_ADDED']] ?? 0);
            $sLangKey = '_bx_forum_txt_replied_ago';
        }
        else {
            $oActor = $oProfileAuthor;
            $iActivityTs = (int)($aRow[$CNF['FIELD_ADDED']] ?? 0);
            $sLangKey = '_bx_forum_txt_posted_ago';
        }

        $sActorName = bx_process_output($oActor->getDisplayName());
        $sTimeHtml = $iActivityTs > 0 ? bx_time_js($iActivityTs, BX_FORMAT_DATE) : '';

        return [
            'has_reply' => $bHasReply,
            'text' => _t($sLangKey, $sActorName, $sTimeHtml),
        ];
    }

    protected function _getDiscussionRowCategory($aRow)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        $iCategory = (int)($aRow[$CNF['FIELD_CATEGORY']] ?? 0);
        if(!$iCategory || empty($CNF['OBJECT_CATEGORY'])) {
            return '';
        }

        $oCategory = BxDolCategory::getObjectInstance($CNF['OBJECT_CATEGORY']);
        return $oCategory ? bx_process_output((string)$oCategory->getCategoryTitle($iCategory)) : '';
    }

    protected function _getDiscussionRowReactionsHtml($iId)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        if(empty($CNF['OBJECT_REACTIONS'])) {
            return '';
        }

        $oReaction = BxDolVote::getObjectInstance($CNF['OBJECT_REACTIONS'], $iId);
        if(!$oReaction || !$oReaction->isEnabled() || !$oReaction->isAllowedVote()) {
            return '';
        }

        return $oReaction->getElementInline([
            'show_do_vote_as_button' => false,
            'show_do_vote_as_button_small' => false,
            'show_do_vote_icon' => true,
            'show_do_vote_label' => false,
            'show_counter' => true,
            'show_counter_empty' => true,
            'show_counter_style' => 'simple',
            'show_counter_active' => false,
            'dynamic_mode' => true,
        ]);
    }

    protected function _getDiscussionRowMorePopup($aRow, $iId, $sUrl, $sPopupId)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        $oPermalinks = BxDolPermalinks::getInstance();

        $bCanEdit = ($this->_oModule->checkAllowedEdit($aRow) === CHECK_ACTION_RESULT_ALLOWED);
        $bCanDelete = ($this->_oModule->checkAllowedDelete($aRow) === CHECK_ACTION_RESULT_ALLOWED);

        $sEditUrl = $bCanEdit ? bx_absolute_url($oPermalinks->permalink('page.php?i=' . $CNF['URI_EDIT_ENTRY'] . '&id=' . $iId)) : '';
        $sDeleteUrl = $bCanDelete ? bx_absolute_url($oPermalinks->permalink('page.php?i=' . $CNF['URI_DELETE_ENTRY'] . '&id=' . $iId)) : '';

        $sMoreMenu = $this->parseHtmlByName('discussion-row-more.html', [
            'popup_id' => $sPopupId,
            'url_js' => bx_html_attribute(bx_js_string($sUrl)),
            'bx_if:can_edit' => [
                'condition' => $bCanEdit,
                'content' => ['edit_url' => $sEditUrl],
            ],
            'bx_if:can_delete' => [
                'condition' => $bCanDelete,
                'content' => ['delete_url' => $sDeleteUrl],
            ],
        ]);

        return BxTemplFunctions::getInstance()->popupBox($sPopupId, '', $sMoreMenu, true);
    }

    protected function _getDiscussionRowVars($aRow)
    {
        static $iRowSeq = 0;

        $this->addCss('main.css');

        $CNF = &$this->_oModule->_oConfig->CNF;
        $oPermalinks = BxDolPermalinks::getInstance();

        $iId = (int)($aRow[$CNF['FIELD_ID']] ?? 0);
        $sUrl = bx_absolute_url($oPermalinks->permalink('page.php?i=' . $CNF['URI_VIEW_ENTRY'] . '&id=' . $iId));
        $sCommentsUrl = $sUrl . '#cmts-box-' . $CNF['OBJECT_COMMENTS'] . '-' . $iId;

        $oProfileAuthor = BxDolProfile::getInstanceMagic((int)($aRow[$CNF['FIELD_AUTHOR']] ?? 0));
        $sAuthorAvatar = $oProfileAuthor->getUnit(0, ['template' => ['name' => 'unit_wo_info', 'size' => 'thumb']]);

        $sRawTitle = (string)($aRow[$CNF['FIELD_TITLE']] ?? '');
        $sTitleText = $sRawTitle !== '' ? $sRawTitle : _t('_Empty');
        $sTitle = $sRawTitle !== '' ? bx_process_output($sRawTitle) : _t('_Empty');

        $aActivity = $this->_getDiscussionRowActivity($aRow, $oProfileAuthor);
        $sCategory = $this->_getDiscussionRowCategory($aRow);
        $sReactionsHtml = $this->_getDiscussionRowReactionsHtml($iId);
        $iLikesCount = (int)($aRow['rvotes'] ?? ($aRow[$CNF['FIELD_VOTES']] ?? 0));
        $iCommentsCount = (int)($aRow[$CNF['FIELD_COMMENTS']] ?? 0);

        $sPopupId = 'bx-forum-row-more-' . $iId . '-' . (++$iRowSeq);
        $sMorePopup = $this->_getDiscussionRowMorePopup($aRow, $iId, $sUrl, $sPopupId);

        $bIsResolved = (int)($aRow[$CNF['FIELD_RESOLVABLE']] ?? 0) === 1 && (int)($aRow[$CNF['FIELD_RESOLVE']] ?? 0) === 1;

        return [
            'author_avatar' => $sAuthorAvatar,
            'url' => $sUrl,
            'comments_url' => $sCommentsUrl,
            'title' => $sTitle,
            'title_attr' => bx_html_attribute($sTitleText),
            'activity_text' => $aActivity['text'],
            'bx_if:has_reply' => [
                'condition' => $aActivity['has_reply'],
                'content' => [],
            ],
            'bx_if:has_category' => [
                'condition' => $sCategory !== '',
                'content' => ['category' => $sCategory],
            ],
            'bx_if:show_stick' => [
                'condition' => (int)($aRow[$CNF['FIELD_STICK']] ?? 0) === 1,
                'content' => ['stick_title' => bx_html_attribute(_t('_bx_forum_txt_entry_sticked'))],
            ],
            'bx_if:show_lock' => [
                'condition' => (int)($aRow[$CNF['FIELD_LOCK']] ?? 0) === 1,
                'content' => ['lock_title' => bx_html_attribute(_t('_bx_forum_txt_entry_locked'))],
            ],
            'bx_if:show_resolved' => [
                'condition' => $bIsResolved,
                'content' => ['resolved_title' => bx_html_attribute(_t('_bx_forum_grid_filter_resolved_resolved'))],
            ],
            'bx_if:reactions_interactive' => [
                'condition' => $sReactionsHtml !== '',
                'content' => ['reactions' => $sReactionsHtml],
            ],
            'bx_if:reactions_readonly' => [
                'condition' => $sReactionsHtml === '',
                'content' => ['likes_count' => $iLikesCount],
            ],
            'comments_count' => $iCommentsCount,
            'comments_title' => bx_html_attribute(_t('_bx_forum_page_block_title_entry_comments', $iCommentsCount)),
            'more_title' => bx_html_attribute(_t('_bx_forum_menu_item_title_system_more')),
            'more_popup_id' => $sPopupId,
            'more_popup' => $sMorePopup,
        ];
    }
    
    public function getJsCode($sType, $aParams = array(), $mixedWrap = true)
    {
        $CNF = $this->_oModule->_oConfig->CNF;
        if ($sType == 'main'){
            $aParams = array_merge(array(
                'sObjNameGrid' => $CNF['OBJECT_GRID'],
            ), $aParams);
        }
        return parent::getJsCode($sType, $aParams);
    }

    function getAuthorDesc ($aData, $oProfile)
    {
        return '';
    }

    function getAuthorAddon ($aData, $oProfile)
    {
        return '';
    }
    
    protected function _getDiscussionCardScoreHtml($iId)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        if($iId <= 0 || empty($CNF['OBJECT_SCORES'])) {
            return '';
        }

        $oScore = BxDolScore::getObjectInstance($CNF['OBJECT_SCORES'], $iId, true, $this);
        if(!$oScore || !$oScore->isEnabled()) {
            return '';
        }

        return $oScore->getElementInline([
            'show_counter' => true,
            'show_counter_empty' => true,
            'dynamic_mode' => true,
        ]);
    }

    protected function getUnit ($aData, $aParams = array())
    {
        $aTmplVars = parent::getUnit($aData, $aParams);

        $CNF = $this->_oModule->_oConfig->CNF;
        $sTemplateName = $aParams['template_name'] ?? 'unit.html';

        if($sTemplateName === 'unit.html') {
            $aTmplVars['discussion_row'] = $this->getDiscussionRow($aData);
            return $aTmplVars;
        }

        $this->addCss('main.css');

        $iId = (int)($aData[$CNF['FIELD_ID']] ?? 0);
        $iCategory = (int)($aData[$CNF['FIELD_CATEGORY']] ?? 0);
        $oCategory = !empty($CNF['OBJECT_CATEGORY']) ? BxDolCategory::getObjectInstance($CNF['OBJECT_CATEGORY']) : false;

        $sCategory = '';
        $sCategoryUrl = '';
        $sCategoryIcon = '';
        if($iCategory && $oCategory) {
            $sCategory = bx_process_output((string)$oCategory->getCategoryTitle($iCategory));
            $sCategoryUrl = (string)$oCategory->getCategoryUrl($iCategory);

            $aCategoryData = $this->_oModule->_oDb->getCategories(['type' => 'by_category', 'category' => $iCategory]);
            if(!empty($aCategoryData['icon'])) {
                $sCategoryIcon = $this->getImage($aCategoryData['icon'], ['class' => 'sys-icon']);
            }
        }

        $oProfile = BxDolProfile::getInstanceMagic((int)($aData[$CNF['FIELD_AUTHOR']] ?? 0));
        $sAuthorName = bx_process_output((string)$oProfile->getDisplayName());
        $sAuthorAvatarUnit = $oProfile->getUnit(0, ['template' => ['name' => 'unit_wo_info_links', 'size' => 'icon']]);

        $sUrl = $aTmplVars['content_url'] ?? '';
        $sCommentsUrl = $sUrl !== '' && !empty($CNF['OBJECT_COMMENTS']) ? $sUrl . '#cmts-box-' . $CNF['OBJECT_COMMENTS'] . '-' . $iId : $sUrl;
        $iCommentsCount = (int)($aData[$CNF['FIELD_COMMENTS']] ?? 0);

        $iAdded = (int)($aData[$CNF['FIELD_ADDED']] ?? 0);
        $sDate = $iAdded > 0 ? bx_time_js($iAdded, BX_FORMAT_DATE) : '';

        $bStick = (int)($aData[$CNF['FIELD_STICK']] ?? 0) === 1;
        $bLock = (int)($aData[$CNF['FIELD_LOCK']] ?? 0) === 1;
        $bResolved = (int)($aData[$CNF['FIELD_RESOLVABLE']] ?? 0) === 1 && (int)($aData[$CNF['FIELD_RESOLVE']] ?? 0) === 1;

        $sSummaryPlain = trim((string)($aTmplVars['summary_plain'] ?? ''));
        $sScoreHtml = $this->_getDiscussionCardScoreHtml($iId);

        $aTmplVars['author'] = $oProfile->getUnit();
        $aTmplVars['author_name'] = $sAuthorName;
        $aTmplVars['author_avatar_unit'] = $sAuthorAvatarUnit;
        $aTmplVars['category'] = $sCategory;
        $aTmplVars['category_icon'] = $sCategoryIcon;
        $aTmplVars['comments_url'] = $sCommentsUrl;
        $aTmplVars['comments_count'] = $iCommentsCount;
        $aTmplVars['comments_title'] = bx_html_attribute(_t('_bx_forum_page_block_title_entry_comments', $iCommentsCount));
        $aTmplVars['bx_if:has_top_meta'] = [
            'condition' => $sCategory !== '' || $bStick || $bLock || $bResolved || $sDate !== '',
            'content' => [
                'bx_if:has_category' => [
                    'condition' => $sCategory !== '',
                    'content' => [
                        'category' => $sCategory,
                        'category_url' => $sCategoryUrl,
                        'bx_if:has_category_icon' => [
                            'condition' => $sCategoryIcon !== '',
                            'content' => [
                                'category_icon' => $sCategoryIcon,
                            ],
                        ],
                    ],
                ],
                'bx_if:show_stick' => [
                    'condition' => $bStick,
                    'content' => ['stick_title' => bx_html_attribute(_t('_bx_forum_txt_entry_sticked'))],
                ],
                'bx_if:show_resolved' => [
                    'condition' => $bResolved,
                    'content' => ['resolved_title' => bx_html_attribute(_t('_bx_forum_grid_filter_resolved_resolved'))],
                ],
                'bx_if:show_lock' => [
                    'condition' => $bLock,
                    'content' => ['lock_title' => bx_html_attribute(_t('_bx_forum_txt_entry_locked'))],
                ],
                'bx_if:has_date' => [
                    'condition' => $sDate !== '',
                    'content' => ['date' => $sDate],
                ],
            ],
        ];
        $aTmplVars['bx_if:has_summary'] = [
            'condition' => $sSummaryPlain !== '',
            'content' => ['summary_plain' => $sSummaryPlain],
        ];
        $aTmplVars['bx_if:has_score'] = [
            'condition' => $sScoreHtml !== '',
            'content' => ['score' => $sScoreHtml],
        ];
        $aTmplVars['bx_if:thumb']['content']['badges'] = $aTmplVars['badges'];
        $aTmplVars['bx_if:no_thumb']['content']['badges'] = $aTmplVars['badges'];
        $aTmplVars['bx_if:no_thumb']['content']['title'] = $aTmplVars['title'];
        $aTmplVars['bx_if:no_thumb']['content']['summary_attr'] = $aTmplVars['bx_if:thumb']['content']['summary_attr'];

        return $aTmplVars;
    }
}

/** @} */
