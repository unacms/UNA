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

class BxForumCmts extends BxTemplCmts
{
    protected $MODULE;
    protected $_oModule;

    public function __construct($sSystem, $iId, $iInit = 1)
    {
    	$this->MODULE = 'bx_forum';
    	$this->_oModule = BxDolModule::getInstance($this->MODULE);

        $this->_sTableImages = 'bx_forum_files';

        parent::__construct($sSystem, $iId, $iInit, $this->_oModule->_oTemplate);

        $this->_bPostQuote = true;
    }

    public function registerTranscoders()
    {
        parent::registerTranscoders();

        $aTranscoders = array(
            $this->getTranscoderPreviewName()
        );

        BxDolTranscoderImage::registerHandlersArray($aTranscoders);
    }

    public function unregisterTranscoders()
    {
        parent::unregisterTranscoders();

        $aTranscoders = array(
            $this->getTranscoderPreviewName()
        );

        BxDolTranscoderImage::unregisterHandlersArray($aTranscoders);
        BxDolTranscoderImage::cleanupObjectsArray($aTranscoders);
    }

    public function isPostAllowed($isPerformAction = false)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        $aContentInfo = $this->_oModule->_oDb->getContentInfoById($this->_iId);
        if (!$aContentInfo || !empty($aContentInfo[$CNF['FIELD_LOCK']]) || !empty($aContentInfo[$CNF['FIELD_REPLIES_PAUSED']]))
            return false;

        return parent::isPostAllowed($isPerformAction);
    }

    public function msgErrPostAllowed()
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        $aContentInfo = $this->_oModule->_oDb->getContentInfoById($this->_iId);
        if (!empty($aContentInfo[$CNF['FIELD_LOCK']]))
            return _t('_bx_forum_txt_entry_locked');
        if (!empty($aContentInfo[$CNF['FIELD_REPLIES_PAUSED']]))
            return _t('_bx_forum_txt_replies_paused');

        return parent::msgErrPostAllowed();
    }

    public function onPostAfter($iId, $aDp = [])
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $mixedResult = parent::onPostAfter($iId, $aDp);
        if($mixedResult === false)
            return $mixedResult;

        if(getParam($CNF['PARAM_AUTOSUBSCRIBE_REPLIED']) == 'on' && (int)($this->getCommentSimple($iId)['cmt_author_id'] ?? 0) > 0)
            BxDolConnection::getObjectInstance($CNF['OBJECT_CONNECTION_SUBSCRIBERS'])->actionAdd((int)$this->getId(), (int)$this->_getAuthorId());

        return $mixedResult;
    }

    public function getCommentsBlock($aBp = array(), $aDp = array())
    {
        $mixedBlock = parent::getCommentsBlock($aBp, $aDp);
        if(is_array($mixedBlock) && isset($mixedBlock['title']))
            $mixedBlock['title'] = _t('_bx_forum_page_block_title_entry_comments', $this->getCommentsCount());

        return $mixedBlock;
    }
    
    public function getCommentBlock($iCmtId = 0, $aBp = [], $aDp = [])
    {
        $sResult = parent::getCommentBlock($iCmtId, $aBp, $aDp);
        if(!empty($sResult))
            $this->_oModule->_oTemplate->addCss('main.css');

        return $sResult;
    }
    
    protected function _getCounterItems($iCmtsLimit, $iCmtsStart = 0)
    {
        $aContentInfo = $this->_oModule->_oDb->getContentInfoById($this->_iId);
        $a = $this->_oQuery->getCommentsBy(array('type' => 'object_id', 'object_id' => $this->getId(), 'order_way' => 'desc', 'start' => $iCmtsStart, 'per_page' => $iCmtsLimit * 4));
        return array_merge($a, [['cmt_author_id' => $aContentInfo['author']]]);
    }

    protected function _getForm($sAction, $iId, $aDp = [])
    {
        $oForm = parent::_getForm($sAction, $iId, $aDp);
        if ($sAction !== BX_CMT_ACTION_POST || isset($oForm->aInputs['cmt_anonymous']) || !isMember())
            return $oForm;

        // This exception only belongs to the original author of this anonymous thread.
        $iViewer = (int)$this->_getAuthorId();
        if (!$iViewer || (int)$this->getObjectAuthorId() !== -$iViewer)
            return $oForm;

        $CNF = &$this->_oModule->_oConfig->CNF;
        $aCreate = BxDolFormQuery::getFormArray($CNF['OBJECT_FORM_ENTRY'], $CNF['OBJECT_FORM_ENTRY_DISPLAY_ADD']);
        $aAnonymous = $aCreate['inputs'][$CNF['FIELD_ANONYMOUS']] ?? [];
        if (!$aAnonymous || !BxDolForm::isVisible($aAnonymous))
            return $oForm;

        $aField = BxDolFormQuery::getInputByName($this->_sFormObject, 'cmt_anonymous');
        if (!$aField || BxDolFormQuery::getDisplayInputForStudio($this->_sFormDisplayPost, $aField['id']))
            return $oForm;

        // Comment forms are shared across discussions. Do not carry the switch to the next thread.
        $oForm = clone $oForm;
        $aSwitch = [
            'type' => $aField['type'], 'name' => $aField['name'], 'caption' => _t($aField['caption']),
            'value' => '1', 'checked' => true,
        ];
        $aInputs = [];
        foreach ($oForm->aInputs as $sName => $aInput) {
            if ($sName === 'cmt_submit')
                $aInputs['cmt_anonymous'] = $aSwitch;
            $aInputs[$sName] = $aInput;
        }
        // Studio may group the submit button inside a custom input set.
        $aInputs['cmt_anonymous'] ??= $aSwitch;
        $oForm->aInputs = $aInputs;
        return $oForm;
    }

    protected function _getFormObject($sAction = BX_CMT_ACTION_POST)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $oResult = parent::_getFormObject($sAction);
        if(!isset($oResult->aInputs['cmt_image']))
            return $oResult;

        $oResult->aInputs['cmt_image']['storage_object'] = $CNF['OBJECT_STORAGE_CMTS']; 
        $oResult->aInputs['cmt_image']['images_transcoder'] = $CNF['OBJECT_IMAGES_TRANSCODER_PREVIEW_CMTS'];
        $oResult->aInputs['cmt_image']['upload_buttons_titles'] = array('Simple' => 'paperclip', 'HTML5' => 'paperclip');

        return $oResult;
    }
}

/** @} */
