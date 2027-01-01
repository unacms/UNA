<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

class BxClssCmts extends BxTemplCmts
{
    private const SINGLE_ANSWER = 4;

    protected function _getFormPost($iCmtParentId = 0, $aDp = [])
    {
        // Leave the general posting permission intact. Replies depend on it too.
        if (!$iCmtParentId && ($iStudent = $this->_getAuthorId()) && $this->isPostAllowed()) {
            $oDb = $this->getLimitedStudentDb($iStudent);
            if ($oDb && $oDb->hasAnswer($this->getId(), $iStudent)) {
                $sMessage = _t('_bx_classes_cmts_already_answered');
                return bx_is_api() ? bx_api_get_msg($sMessage) : ['msg' => $sMessage];
            }
        }

        return parent::_getFormPost($iCmtParentId, $aDp);
    }

    protected function _insertComment($oForm, $iParentId, $aFields)
    {
        $iStudent = (int)$aFields['cmt_author_id'];
        $iClass = (int)$aFields['cmt_object_id'];
        if ($iParentId) {
            if ($iParentId < 0 || !$this->getCommentSimple($iParentId))
                return 0;

            return parent::_insertComment($oForm, $iParentId, $aFields);
        }

        $oDb = $this->getLimitedStudentDb($iStudent);
        if (!$oDb)
            return parent::_insertComment($oForm, $iParentId, $aFields);

        // Check again inside the lock. Two browser tabs may have opened the same form.
        if (!$iStudent || !$oDb->lockAnswer($iClass, $iStudent))
            return 0;

        try {
            if ($oDb->hasAnswer($iClass, $iStudent))
                return 0;

            return parent::_insertComment($oForm, $iParentId, $aFields);
        } finally {
            $oDb->unlockAnswer($iClass, $iStudent);
        }
    }

    private function getLimitedStudentDb($iStudent)
    {
        $oModule = BxDolModule::getInstance($this->_aSystem['module']);
        $aClass = $oModule->_oDb->getContentInfoById($this->getId());
        if (!$aClass || (int)$aClass['cmts'] !== self::SINGLE_ANSWER)
            return null;

        if ($iStudent && ((int)$aClass['author'] === (int)$iStudent || $oModule->serviceIsClassAdmin($aClass, $iStudent)))
            return null;

        return $oModule->_oDb;
    }
}
