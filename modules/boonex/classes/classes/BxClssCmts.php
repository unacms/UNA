<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

class BxClssCmts extends BxTemplCmts
{
    private const SINGLE_ANSWER = 4;
    private array $aReviewPermissions = [];
    private array $aAnswerLocks = [];

    protected function _getFormPost($iCmtParentId = 0, $aDp = [])
    {
        // Leave the general posting permission intact. Replies depend on it too.
        // NEO reuses the top-level form for replies. Enforce its root limit at insert.
        if (!bx_is_api() && !$iCmtParentId && ($iStudent = $this->_getAuthorId())) {
            $oModule = BxDolModule::getInstance($this->getModule());
            $aClass = $oModule->_oDb->getContentInfoById($this->getId());
            if ((int)($aClass['cmts'] ?? 0) === self::SINGLE_ANSWER && $oModule->_oDb->hasAnswer($this->getId(), $iStudent, (int)$aClass['completed_when'] === BX_CLASSES_COMPLETED_WHEN_APPROVED)
                && !$this->isTeacher($oModule, $aClass, $iStudent) && $this->isPostAllowed()) {
                $sMessage = _t('_bx_classes_cmts_already_answered');
                return ['msg' => $sMessage];
            }
        }

        return parent::_getFormPost($iCmtParentId, $aDp);
    }

    protected function _insertComment($oForm, $iParentId, $aFields)
    {
        $iStudent = abs((int)$aFields['cmt_author_id']);
        $iClass = (int)$aFields['cmt_object_id'];
        if ($iParentId) {
            if ($iParentId < 0 || !$this->getCommentSimple($iParentId))
                return 0;

            return parent::_insertComment($oForm, $iParentId, $aFields);
        }

        $oModule = BxDolModule::getInstance($this->getModule());
        $oDb = $oModule->_oDb;
        $aClass = $oDb->getContentInfoById($iClass);
        if (!$aClass)
            return 0;

        $bSingle = (int)$aClass['cmts'] === self::SINGLE_ANSWER;
        $bReview = (int)$aClass['completed_when'] === BX_CLASSES_COMPLETED_WHEN_APPROVED;
        if ((!$bSingle && !$bReview) || $this->isTeacher($oModule, $aClass, $iStudent))
            return parent::_insertComment($oForm, $iParentId, $aFields);

        if (!$iStudent)
            return 0;
        if ($bReview)
            $aFields['cmt_answer'] = 'pending';
        if (!$bSingle)
            return parent::_insertComment($oForm, $iParentId, $aFields);

        // Check again inside the lock. Two browser tabs may have opened the same form.
        if (!$oDb->lockAnswer($iClass, $iStudent))
            return 0;

        try {
            if ($oDb->hasAnswer($iClass, $iStudent, $bReview))
                return '_bx_classes_cmts_already_answered';

            return parent::_insertComment($oForm, $iParentId, $aFields);
        } finally {
            $oDb->unlockAnswer($iClass, $iStudent);
        }
    }

    private function answerAudience($aAnswer)
    {
        $iProfile = bx_get_logged_profile_id();
        if (!$iProfile || empty($aAnswer['cmt_answer']) || (int)$aAnswer['cmt_object_id'] !== (int)$this->getId())
            return false;

        // Comment lists and reply previews can ask repeatedly within a single request.
        $sKey = $this->getId() . ':' . $iProfile;
        if (!isset($this->aReviewPermissions[$sKey])) {
            $oModule = BxDolModule::getInstance($this->getModule());
            $aClass = $oModule->_oDb->getContentInfoById($this->getId());
            $bView = $oModule->canSeeReviewedClass($aClass, $iProfile) && $this->isViewAllowed() === CHECK_ACTION_RESULT_ALLOWED;
            $this->aReviewPermissions[$sKey] = [
                'student' => $bView,
                'teacher' => $bView && $oModule->canReviewAnswers(-(int)$aClass['allow_view_to'], $iProfile)
            ];
        }
        $sAudience = abs((int)$aAnswer['cmt_author_id']) === (int)$iProfile ? 'student' : 'teacher';
        return $this->aReviewPermissions[$sKey][$sAudience] ? $sAudience : false;
    }

    protected function _getTmplVarsNotes($aCmt)
    {
        $aNotes = parent::_getTmplVarsNotes($aCmt);
        if (!($sAudience = $this->answerAudience($aCmt)))
            return $aNotes;

        $oModule = BxDolModule::getInstance($this->getModule());
        $aNotes['bx_if:show_notes']['condition'] = true;
        $aNotes['bx_if:show_notes']['content']['bx_repeat:notes'][] = [
            'style_prefix' => $this->_sStylePrefix,
            'bx_if:show_note_color' => ['condition' => false, 'content' => []],
            'item_note' => $oModule->_oTemplate->answerDecision($aCmt, $sAudience === 'teacher'
                && ($aCmt['cmt_status_admin'] ?? '') === BX_CMT_STATUS_ACTIVE)
        ];
        return $aNotes;
    }

    // The app also includes the parent row directly in reply previews.
    public function getCommentSimple($iCmtId)
    {
        $aRow = parent::getCommentSimple($iCmtId);
        if ($aRow && !$this->answerAudience($aRow)) {
            // Embed controls use this filtered row. Keep the edit decision private.
            $this->aAnswerLocks[(int)$iCmtId] = !empty($aRow['cmt_answer']);
            unset($aRow['cmt_answer']);
        }
        return $aRow;
    }

    public function getDataAPI($aData, $aParams = [])
    {
        if (!$this->answerAudience($aData))
            unset($aData['cmt_answer']);
        return parent::getDataAPI($aData, $aParams);
    }

    public function isEditAllowed($aCmt, $isPerformAction = false)
    {
        if (empty($aCmt['cmt_id']))
            return false;

        $iId = (int)$aCmt['cmt_id'];
        if (array_key_exists('cmt_answer', $aCmt))
            $bLocked = !empty($aCmt['cmt_answer']);
        elseif (isset($this->aAnswerLocks[$iId]))
            $bLocked = $this->aAnswerLocks[$iId];
        else {
            $aRow = parent::getCommentSimple($iId);
            $bLocked = !$aRow || !empty($aRow['cmt_answer']);
        }

        return !$bLocked && parent::isEditAllowed($aCmt, $isPerformAction);
    }

    protected function _getFormDirectEdit($aValues, $iCmtId)
    {
        $aAnswer = parent::getCommentSimple($iCmtId);
        if (!empty($aAnswer['cmt_answer']))
            return ['code' => 2, 'message' => '_cmt_err_cannot_perform_action'];
        return parent::_getFormDirectEdit($aValues, $iCmtId);
    }

    private function isTeacher($oModule, $aClass, $iStudent)
    {
        return $iStudent && ((int)$aClass['author'] === (int)$iStudent
            || $oModule->canReviewAnswers(-(int)$aClass['allow_view_to'], $iStudent));
    }
}
