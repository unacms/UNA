<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Convos Convos
 * @ingroup     UnaModules
 *
 * @{
 */

/*
 * Module representation.
 */
class BxCnvTemplate extends BxBaseModTextTemplate
{
    /**
     * Constructor
     */
    function __construct(&$oConfig, &$oDb)
    {
        $this->MODULE = 'bx_convos';
        parent::__construct($oConfig, $oDb);
    }

    public function entryCollaborators($aContentInfo, $iMaxVisible = 2)
    {
        $aProfiles = $this->_oDb->getCollaboratorPage($aContentInfo, bx_get_logged_profile_id(), 0, $iMaxVisible + 1);
        $iCount = count($aProfiles);
        if($iCount > $iMaxVisible) {
            array_pop($aProfiles);
            $iCount = $this->_oDb->getCollaboratorCount($aContentInfo['id']);
        }

        return $this->parseHtmlByName('collaborators.html', [
            'layout' => 'justify-end space-x-2',
            'bx_repeat:collaborators' => $this->participantItems($aContentInfo, $aProfiles),
            'bx_if:collaborators_more' => [
                'condition' => $iCount > $iMaxVisible,
                'content' => [
                    'url' => bx_html_attribute($this->participantsUrl($aContentInfo['id'], $iMaxVisible)),
                    'title_more' => _t('_bx_cnv_more', $iCount - $iMaxVisible),
                ],
            ],
        ]);
    }

    private function participantsUrl(int $iContentId, int $iShown): string
    {
        return BX_DOL_URL_ROOT . $this->_oConfig->getBaseUri() . 'participants/' . $iContentId . '/' . $iShown . '/';
    }

    public function participantsPage(array $aContentInfo, int $iShown, int $iStart): string
    {
        $oPager = new BxTemplPaginate([
            'start' => $iStart,
            'page_url' => $this->participantsUrl($aContentInfo['id'], $iShown) . '{start}',
            'on_change_page' => 'bx_cnv_participants_page(this)',
        ]);
        $aProfiles = $this->_oDb->getCollaboratorPage($aContentInfo, bx_get_logged_profile_id(), $iShown + $iStart, $oPager->getPerPage() + 1);
        $oPager->setNumFromDataArray($aProfiles);

        return $this->parseHtmlByName('participants_page.html', [
            'title' => _t('_bx_cnv_page_block_title_entry_collaborators'),
            'profiles' => $this->parseHtmlByName('collaborators.html', [
                'layout' => 'flex-wrap gap-2',
                'bx_repeat:collaborators' => $this->participantItems($aContentInfo, $aProfiles),
                'bx_if:collaborators_more' => ['condition' => false, 'content' => []],
            ]),
            'paginate' => $oPager->getSimplePaginate(),
        ]);
    }

    private function participantItems(array $aContentInfo, array $aProfiles): array
    {
        $CNF = &$this->_oConfig->CNF;
        $aItems = [];
        foreach($aProfiles as $iProfileId) {
            $oProfile = BxDolProfile::getInstanceMagic($iProfileId);

            $aItems[] = array (
                'id' => $oProfile->id(),
                'unit' => $oProfile->getUnit(0, array('template' => 'unit_wo_info')),
                'class' => $aContentInfo[$CNF['FIELD_AUTHOR']] == $iProfileId ? 'bx-cnv-collaborator-author' : '',
                'bx_if:last_replier' => array (
                    'condition' => ($aContentInfo['last_reply_profile_id'] == $iProfileId),
                    'content' => array (
                        'id' => $oProfile->id(),
                        'title' => bx_html_attribute(_t('_bx_cnv_collaborator_last_replier')),
                    ),
                ),
                'bx_if:author'  => array (
                    'condition' => $aContentInfo[$CNF['FIELD_AUTHOR']] == $iProfileId,
                    'content' => array (
                        'id' => $oProfile->id(),
                        'title' => bx_html_attribute(_t('_bx_cnv_collaborator_author')),
                    ),
                ),
            );
        }
        return $aItems;
    }

    function getAuthorDesc ($aData, $oProfile)
    {
        $oModule = BxDolModule::getInstance($this->MODULE);
        if ($aData['last_reply_timestamp'] == $aData[$oModule->_oConfig->CNF['FIELD_ADDED']])
            return bx_time_js($aData[$oModule->_oConfig->CNF['FIELD_ADDED']], BX_FORMAT_DATE);

        return _t('_bx_cnv_author_desc', bx_time_js($aData[$oModule->_oConfig->CNF['FIELD_ADDED']], BX_FORMAT_DATE), bx_time_js($aData['last_reply_timestamp'], BX_FORMAT_DATE));
    }

    function getMessageLabel ($iCount, $r, $oProfileLast = null)
    {
        $oModule = BxDolModule::getInstance($this->MODULE);

        if (!$oProfileLast) {
            $oProfileLast = BxDolProfile::getInstance($r['last_reply_profile_id']);
            if (!$oProfileLast)
                $oProfileLast = BxDolProfileUndefined::getInstance();
        }

        if (!isset($r['unread_messages']))
            $r['unread_messages'] = $r['comments'] - $r['read_comments'];

        $bReadByAll = true;
        $aCollaborators = $oModule->_oDb->getCollaborators($r['id']);
        foreach ($aCollaborators as $iReadComments) {
            if ($r['comments'] - $iReadComments) {
                $bReadByAll = false;
                break;
            }
        }

        if (!isset($r['unread_messages']))
            $r['unread_messages'] = $r['comments'] - $r['read_comments'];

        return $this->parseHtmlByName('message_label.html', array (
            'count' => $iCount,
            'bx_if:unread_messages' => array (
                'condition' => $r['unread_messages'] > 0,
                'content' => array (
                    'unread_messages' => $r['unread_messages'],
                ),
            ),
            'bx_if:viewer_is_last_replier' => array (
                'condition' => !$bReadByAll && $oProfileLast->id() == bx_get_logged_profile_id(),
                'content' => array (),
            ),
            'bx_if:is_read_by_all' => array (
                'condition' => $bReadByAll,
                'content' => array (),
            ),
        ));
    }

    function getMessagesPreviews ($a)
    {
        if (empty($a))
            return MsgBox(_t('_Empty'));

        $oModule = BxDolModule::getInstance($this->MODULE);

        $aVars = array(
            'see_all_url' => bx_absolute_url(BxDolPermalinks::getInstance()->permalink($oModule->_oConfig->CNF['URL_HOME'])),
            'bx_repeat:messages' => array(),
        );
        foreach ($a as $r) {

            $oProfileAuthor = BxDolProfile::getInstance($r['author']);
            if (!$oProfileAuthor)
                $oProfileAuthor = BxDolProfileUndefined::getInstance();

            $oProfileLast = BxDolProfile::getInstance($r['last_reply_profile_id']);
            if (!$oProfileLast)
                $oProfileLast = BxDolProfileUndefined::getInstance();

            $sText = strmaxtextlen($r['text'], 90);
            $sTextCmt = strmaxtextlen($r['cmt_text'], 50);

            $aVars['bx_repeat:messages'][] = array (
                'id' => $r['id'],
                'url' => bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=' . $oModule->_oConfig->CNF['URI_VIEW_ENTRY'] . '&id=' . $r['id'])),
                'text' => $sText ? $sText : $oProfileAuthor->getDisplayName(),
                'cmt_text' => $sTextCmt,
                'unread_messages' => $r['unread_messages'],
                'last_reply_time_and_replier' => _t('_bx_cnv_x_date_by_x_replier', bx_time_js($r['last_reply_timestamp'], BX_FORMAT_DATE), $oProfileLast->getDisplayName()),
                'font_weight' => $r['unread_messages'] > 0 ? 'bold' : 'normal',
                'label' => $this->getMessageLabel($r['comments'] + 1, $r, $oProfileLast),

                'author_id' => $oProfileAuthor->id(),
                'author_url' => $oProfileAuthor->getUrl(),
                'author_title' => $oProfileAuthor->getDisplayName(),
                'author_title_attr' => bx_html_attribute($oProfileAuthor->getDisplayName()),
                'author_thumb_url' => $oProfileAuthor->getThumb(),

                'last_replier_id' => $oProfileLast->id(),
                'last_replier_url' => $oProfileLast->getUrl(),
                'last_replier_title' => $oProfileLast->getDisplayName(),
                'last_replier_title_attr' => bx_html_attribute($oProfileLast->getDisplayName()),
                'last_replier_thumb_url' => $oProfileLast->getThumb(),
            );
        }
        return $this->parseHtmlByName('messages_previews.html', $aVars);
    }

    function entryMessagePreviewInGrid ($r)
    {
        $oModule = BxDolModule::getInstance($this->MODULE);

        $oProfileLast = BxDolProfile::getInstance($r['last_reply_profile_id']);
        if (!$oProfileLast)
            $oProfileLast = BxDolProfileUndefined::getInstance();

        $sText = strmaxtextlen($r['text'], 100);
        $sTextCmt = $r['cmt_text'] ? strmaxtextlen($r['cmt_text'], 100) : '';

        if (!isset($r['unread_messages']))
            $r['unread_messages'] = $r['comments'] - $r['read_comments'];

        $aVars = array (
            'url' => bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=' . $oModule->_oConfig->CNF['URI_VIEW_ENTRY'] . '&id=' . $r['id'])),
            'text' => $sText ? $sText : _t('_Empty'),
            'cmt_text' => $sTextCmt,
            'last_reply_time_and_replier' => _t('_bx_cnv_x_date_by_x_replier', bx_time_js($r['last_reply_timestamp'], BX_FORMAT_DATE), $oProfileLast->getDisplayName()),
            'bx_if:unread_messages' => array (
                'condition' => $r['unread_messages'] > 0,
                'content' => array (),
            ),
        );
        $aVars['bx_if:unread_messages2'] = $aVars['bx_if:unread_messages'];
        return $this->parseHtmlByName('message_preview_in_grid.html', $aVars);
    }

    function getAuthorAddon ($aData, $oProfile)
    {
        return '';
    }

	public function entryBreadcrumb($aContentInfo, $aTmplVarsItems = array())
    {
        $CNF = &BxDolModule::getInstance($this->MODULE)->_oConfig->CNF;

        $oPermalink = BxDolPermalinks::getInstance();

        $oAuthor = BxDolProfile::getInstance($aContentInfo[$CNF['FIELD_AUTHOR']]);
		if(!$oAuthor)
			$oAuthor = BxDolProfileUndefined::getInstance();

        $sText = strmaxtextlen($aContentInfo[$CNF['FIELD_TEXT']], 50);
        $iFolder = $this->_oDb->getConversationFolder($aContentInfo[$CNF['FIELD_ID']], bx_get_logged_profile_id());

    	$aTmplVarsItems = array(array(
        	'url' => bx_absolute_url($oPermalink->permalink($CNF['URL_FOLDER'] . $iFolder)),
        	'title' => _t($CNF['T']['txt_folder_' . $iFolder])
        ), array(
        	'url' => bx_absolute_url($oPermalink->permalink('page.php?i=' . $CNF['URI_VIEW_ENTRY'] . '&id=' . $aContentInfo[$CNF['FIELD_ID']])),
        	'title' => $sText ? $sText : $oAuthor->getDisplayName(),
        ));

    	return parent::entryBreadcrumb($aContentInfo, $aTmplVarsItems);
    }
}

/** @} */
