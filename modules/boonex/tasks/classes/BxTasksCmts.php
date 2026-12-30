<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT 
 * @defgroup    Tasks Tasks
 * @ingroup     UnaModules
 *
 * @{
 */

class BxTasksCmts extends BxTemplCmts
{
    protected $_sModule;
    protected $_oModule;

    protected $_iAuthorAuto;
    protected $_bQuestion = false;
    protected $_bAuto = false;

    public function __construct($sSystem, $iId, $iInit = 1)
    {
        $this->_sModule = 'bx_tasks';
        $this->_oModule = BxDolModule::getInstance($this->_sModule);

        $this->_sTableImages = 'bx_tasks_files';

        parent::__construct($sSystem, $iId, $iInit, $this->_oModule->_oTemplate);        

        $this->_iAuthorAuto = (int)getParam('sys_profile_bot');

        $this->_aT = array_merge($this->_aT, [
            'block_comments_title' => '_bx_tasks_page_block_title_entry_comments'
        ]);
    }

    public function addAuto($aText)
    {
        $aValues = [
            'cmt_author_id' => $this->_iAuthorAuto,
            'cmt_parent_id' => 0,
            'cmt_text' => json_encode($aText)
        ];

        $this->_bAuto = true;
        try {
            return $this->add($aValues);
        }
        finally {
            $this->_bAuto = false;
        }
    }

    /**
     * The module's own message links profiles, whoever is signed in: nobody is when the cron writes
     * one, and a guest may not post links on most sites, which refused the message.
     */
    protected function _getForm($sAction, $iId, $aDp = [])
    {
        $oForm = parent::_getForm($sAction, $iId, $aDp);
        // the form is shared by the request's comments: set each time
        if(isset($oForm->aInputs['cmt_text']))
            $oForm->aInputs['cmt_text']['skip_domain_check'] = $this->_bAuto;

        return $oForm;
    }

    /**
     * Posts the viewer's question about the task (BxTasksModule::askQuestion): it answers none itself.
     */
    public function addQuestion($sText)
    {
        $this->_bQuestion = true;
        try {
            return $this->add(['cmt_text' => $sText, 'cmt_parent_id' => 0]);
        }
        finally {
            $this->_bQuestion = false;
        }
    }

    /**
     * The task's activity on logged time ("X reported that 1:20 was spent") holds Logged time:
     * only the one who logged it and those who see everybody's Logged time get it, clients and other members don't.
     */
    public function getCommentsArray ($iVParentId, $sFilter, $aOrder, $iStart = 0, $iCount = -1)
    {
        $aCmts = parent::getCommentsArray($iVParentId, $sFilter, $aOrder, $iStart, $iCount);
        if(empty($aCmts) || !is_array($aCmts))
            return $aCmts;

        return array_values(array_filter($aCmts, function($aCmt) {
            if(!isset($aCmt['cmt_author_id'], $aCmt['cmt_text']))
                $aCmt = $this->getCommentRow((int)$aCmt['cmt_id']) ?: $aCmt;

            return !$this->_isTimeCommentHidden($aCmt);
        }));
    }

    /**
     * A comment asked for by its id (the app's comment_id, a link to it) is hidden as in the list.
     */
    public function getCommentStructure($iCmtId, $aBp = [], $aDp = [])
    {
        if($this->_isTimeCommentHidden($this->getCommentRow((int)$iCmtId)))
            return false;

        return parent::getCommentStructure($iCmtId, $aBp, $aDp);
    }

    public function getViewText($mixedItem)
    {
        if(!is_array($mixedItem))
            $mixedItem = $this->getCommentSimple((int)$mixedItem);

        if(empty($mixedItem) || !is_array($mixedItem))
            return '';

        if (!empty($mixedItem['cmt_deleted']))
            return _t('_sys_cmts_deleted');

        if($this->_isAutoComment($mixedItem) && isset($mixedItem['cmt_text']))
            $mixedItem['cmt_text'] = $this->_getAutoCommentText($mixedItem['cmt_text']);

        return $this->_prepareTextForOutput($mixedItem['cmt_text'], (int)$mixedItem['cmt_id']);
    }

    public function getComment($mixedCmt, $aBp = [], $aDp = [])
    {
        $aCmt = !is_array($mixedCmt) ? $this->getCommentRow((int)$mixedCmt) : $mixedCmt;
        if(!$aCmt || $this->_isTimeCommentHidden($aCmt))
            return '';

        if($this->_isAutoComment($aCmt))
            $aDp = array_merge($aDp ?? [], [
                'class_comment' => $this->_sStylePrefix . '-auto'
            ]);

        return parent::getComment($aCmt, $aBp, $aDp);
    }

    public function getCommentPrivate($mixedCmt, $aBp = [], $aDp = [])
    {
        $aCmt = !is_array($mixedCmt) ? $this->getCommentRow((int)$mixedCmt) : $mixedCmt;
        if(!$aCmt)
            return '';

        return $this->_oTemplate->parseHtmlByName('comment_private.html', [
            'system' => $this->_sSystem,
            'style_prefix' => $this->_sStylePrefix,
            'js_object' => $this->_sJsObjName,
            'id' => $aCmt['cmt_id'],
        ]);
    }

    public function getDataAPI($aData, $aParams = [])
    {
        $aResult = parent::getDataAPI($aData, $aParams);

        if($this->_isAutoComment($aData)) {
            if(isset($aResult['cmt_text']))
                $aResult['cmt_text'] = $this->_getAutoCommentText($aResult['cmt_text']);

            unset($aResult['menu_actions'], $aResult['menu_manage']);
        }

        return $aResult;
    }

    /**
     * The task's activity on logged time ("X reported that 1:20 was spent") holds Logged time: only the one who
     * logged it and those who see everybody's Logged time get it. Entries logged before the logger's id was stored
     * are hidden from everybody else.
     */
    protected function _isTimeCommentHidden($aCmt)
    {
        if(empty($aCmt) || !is_array($aCmt) || !$this->_isAutoComment($aCmt))
            return false;

        $aText = json_decode($aCmt['cmt_text'] ?? '', true);
        if(($aText['key'] ?? '') != '_bx_tasks_txt_msg_report_time_for_date')
            return false;

        $iViewerId = bx_get_logged_profile_id();
        if(!empty($aText['markers']['author_id']) && (int)$aText['markers']['author_id'] == $iViewerId)
            return false;

        return !$this->_oModule->getTimeRightsByContentId($this->getId(), $iViewerId)['view_logged_any'];
    }

    protected function _getHeaderBox(&$aCmt, $aBp = [], $aDp = [])
    {
        return !$this->_isAutoComment($aCmt) ? parent::_getHeaderBox($aCmt, $aBp, $aDp) : '';
    }

    protected function _getCountersBox(&$aCmt, $aBp = [], $aDp = [])
    {
        return !$this->_isAutoComment($aCmt) ? parent::_getCountersBox($aCmt, $aBp, $aDp) : '';
    }

    protected function _getActionsBox(&$aCmt, $aBp = [], $aDp = [])
    {
        return !$this->_isAutoComment($aCmt) ? parent::_getActionsBox($aCmt, $aBp, $aDp) : '';
    }

    protected function _getAttachments($aCmt)
    {
        return !$this->_isAutoComment($aCmt) ? parent::_getAttachments($aCmt) : ($this->_bIsApi ? [] : '');
    }

    protected function _getTmplVarsAuthor($aCmt)
    {
        return !$this->_isAutoComment($aCmt) ? parent::_getTmplVarsAuthor($aCmt) : [
            'author_unit' => ''
        ];
    }

    protected function _getTmplVarsText($aCmt)
    {
        $aTmplVarsText = parent::_getTmplVarsText($aCmt);

        if($this->_isAutoComment($aCmt) && isset($aTmplVarsText['text']))
            $aTmplVarsText['text'] = $this->_getAutoCommentText($aTmplVarsText['text'], $aCmt['cmt_time']);

        return $aTmplVarsText;
    }

    /**
     * Any comment but the site's own lines answers the question a task waits for.
     */
    public function onPostAfter($iCmtId, $aDp = [])
    {
        $mixedResult = parent::onPostAfter($iCmtId, $aDp);

        if($mixedResult !== false && !$this->_bQuestion && ($aCmt = $this->_oQuery->getCommentSimple((int)$this->getId(), $iCmtId)) && !$this->_isAutoComment($aCmt))
            $this->_oModule->answerQuestion((int)$this->getId(), abs((int)$aCmt['cmt_author_id']), $iCmtId);

        return $mixedResult;
    }

    /**
     * A deleted question waits for no answer.
     */
    public function remove($iCmtId)
    {
        $aResult = parent::remove($iCmtId);
        if(empty($aResult['msg']))
            $this->_oModule->_oDb->clearQuestion((int)$this->getId(), (int)$iCmtId);

        return $aResult;
    }

    public function removeContent($iCmtId)
    {
        $aResult = parent::removeContent($iCmtId);
        if (!empty($aResult['id']))
            $this->_oModule->_oDb->clearQuestion((int)$this->getId(), (int)$iCmtId);

        return $aResult;
    }

    protected function _callAlert($sUnit, $sAction, $iObjectId, $iSender = false, $aExtras = [])
    {
        if($iSender && $iSender == $this->_iAuthorAuto)
            return;

        return bx_alert($sUnit, $sAction, $iObjectId, $iSender, $aExtras);
    }

    protected function _prepareAlertParams($aCmt)
    {
        $aResult = parent::_prepareAlertParams($aCmt);
        if($this->_isAutoComment($aCmt) && isset($aResult['comment_text']))
            $aResult['comment_text'] = $this->_getAutoCommentText($aResult['comment_text']);

        return $aResult;
    }

    protected function _isAutoComment($aCmt)
    {
        return (int)$aCmt['cmt_author_id'] == $this->_iAuthorAuto;
    }

    protected function _getAutoCommentText($sTextCode, $iDate = false)
    {
        $aText = json_decode($sTextCode, true);

        $sText = isset($aText['key']) ? _t($aText['key']) : '';
        if(($aMarkers = $aText['markers'] ?? false) && is_array($aMarkers)) {
            if(($sValue = $aMarkers['value'] ?? false) && substr($sValue, 0, 1) == '_')
                $aMarkers['value'] = _t($sValue);

            $sText = bx_replace_markers($sText, $aMarkers);
        }

        if($iDate !== false)
            $sText = _t('_bx_tasks_txt_msg_format', $sText, bx_time_js((int)$iDate, BX_FORMAT_DATE, true));

        return $sText;
    }

    protected function _getFormObject($sAction = BX_CMT_ACTION_POST)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        $sFldImage = 'cmt_image';

        $oResult = parent::_getFormObject($sAction);
        if(!isset($oResult->aInputs[$sFldImage]))
            return $oResult;

        $oResult->aInputs[$sFldImage] = array_merge($oResult->aInputs[$sFldImage], [
            'storage_object' => $CNF['OBJECT_STORAGE_CMTS'],
            'images_transcoder' => '',
            'upload_buttons_titles' => ['HTML5' => 'paperclip']
        ]);

        return $oResult;
    }
}

/** @} */
