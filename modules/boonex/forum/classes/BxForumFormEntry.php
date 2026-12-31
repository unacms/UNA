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

/**
 * Create/Edit entry form
 */
class BxForumFormEntry extends BxBaseModTextFormEntry
{
    protected $_sGhostTemplateCover = 'form_ghost_template_cover.html';

    public function __construct($aInfo, $oTemplate = false)
    {
        $this->MODULE = 'bx_forum';

        parent::__construct($aInfo, $oTemplate);
    }

    public function initChecker($aValues = [], $aSpecificValues = [])
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        $sField = $CNF['FIELD_REPLIES_PAUSED'];
        if ($this->aFormAttrs['method'] !== BX_DOL_FORM_METHOD_SPECIFIC && isset($this->aInputs[$sField], $aValues[$CNF['FIELD_ID']])) {
            if (!$this->isDiscussionAuthor($aValues))
                unset($this->aInputs[$sField]);
            else
                $this->aInputs[$sField]['checked'] = !empty($aValues[$sField]);
        }

        return parent::initChecker($aValues, $aSpecificValues);
    }

    protected function isDiscussionAuthor($aEntry)
    {
        $iViewer = (int)bx_get_logged_profile_id();
        return $iViewer > 0 && $iViewer === abs((int)($aEntry[$this->_oModule->_oConfig->CNF['FIELD_AUTHOR']] ?? 0));
    }

    protected function prepareReplyPause(&$aValues, $aEntry = null)
    {
        $sField = $this->_oModule->_oConfig->CNF['FIELD_REPLIES_PAUSED'];
        // Service edits can supply values directly. Never let one bypass the form or change another author's choice.
        $bProvided = array_key_exists($sField, $aValues);
        unset($aValues[$sField]);
        if (!isset($this->aInputs[$sField]) || !BxDolForm::isVisible($this->aInputs[$sField])
            || ($aEntry !== null && !$this->isDiscussionAuthor($aEntry)))
            return;
        // addData supplies form fields through initChecker and passes only metadata to insert.
        // On partial edits the values being saved remain authoritative.
        if ($this->aFormAttrs['method'] === BX_DOL_FORM_METHOD_SPECIFIC && !$bProvided
            && ($aEntry !== null || !array_key_exists($sField, (array)$this->getSpecificValues())))
            return;

        $aValues[$sField] = (int)in_array($this->getCleanValue($sField), ['1', 1, true], true);
    }

    public function insert($aValsToAdd = [], $isIgnore = false)
    {
    	$CNF = $this->_oModule->_oConfig->CNF;

        $this->prepareReplyPause($aValsToAdd);
        return parent::insert(array_merge($aValsToAdd, [
            'lr_timestamp' => time(),
            'lr_profile_id' => (isset($CNF['FIELD_ANONYMOUS']) && isset($this->aInputs[$CNF['FIELD_ANONYMOUS']]) && $this->getCleanValue($CNF['FIELD_ANONYMOUS']) ? -1 : 1) * bx_get_logged_profile_id()
        ]), $isIgnore);
    }

    public function update ($iContentId, $aValsToAdd = [], &$aTrackTextFieldsChanges = null)
    {
        $CNF = $this->_oModule->_oConfig->CNF;

        $aContentInfo = $this->_oModule->_oDb->getContentInfoById ($iContentId);
        if (isset($CNF['FIELD_ANONYMOUS']) && isset($this->aInputs[$CNF['FIELD_ANONYMOUS']]) && !$aContentInfo['lr_comment_id'])
            $aValsToAdd['lr_profile_id'] = ($this->getCleanValue($CNF['FIELD_ANONYMOUS']) ? -1 : 1) * abs($aContentInfo['lr_profile_id']);

        $this->prepareReplyPause($aValsToAdd, $aContentInfo);
        return parent::update ($iContentId, $aValsToAdd, $aTrackTextFieldsChanges);
    }
    
    public function delete ($iContentId, $aContentInfo = array())
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $mixedResult = parent::delete($iContentId, $aContentInfo);
        if($mixedResult !== false) {
            if(!empty($CNF['OBJECT_CONNECTION_SUBSCRIBERS']))
                BxDolConnection::getObjectInstance($CNF['OBJECT_CONNECTION_SUBSCRIBERS'])->onDeleteContent($iContentId);
        }

        return $mixedResult;
    }
}

/** @} */
