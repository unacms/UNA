<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

/**
 * Endorsements use the existing field vote and track, keyed by the nested skill.
 */
class BxPersonsVoteSkills extends BxTemplVoteLikes
{
    private function getOwner($iObjectId = 0)
    {
        $aField = $this->_oQuery->getObjectInfo($iObjectId ?: $this->getId());
        if (!$aField || $aField['module'] !== 'bx_persons' || $aField['object_form'] !== 'bx_person' || $aField['field_name'] !== 'skills'
            || !BxDolModuleQuery::getInstance()->isEnabledByName($aField['module'])) {
            return false;
        }

        return BxDolModule::getInstance($aField['module'])->getVisibleSkillOwner($aField);
    }

    public function getObjectAuthorId($iObjectId = 0)
    {
        $oOwner = $this->getOwner($iObjectId);
        return $oOwner ? $oOwner->id() : 0;
    }

    public function isAllowedVote($isPerformAction = false)
    {
        if (!isMember()) {
            return false;
        }

        $oViewer = BxDolProfile::getInstance();
        $oOwner = $this->getOwner();
        if (!$oViewer || !$oViewer->isActive() || !$oOwner || $oViewer->getAccountId() == $oOwner->getAccountId()) {
            return false;
        }

        // Withdrawal consumes no quota, even when the member can no longer add a vote.
        return $this->canAddEndorsement($isPerformAction)
            || (!$isPerformAction && $this->isPerformed($this->getId(), $oViewer->id()));
    }

    protected function canAddEndorsement($isPerformAction)
    {
        return isAdmin() || $this->checkAction('vote', $isPerformAction);
    }

    public function vote($aVoteData = [], $aRequestParamsData = [])
    {
        // The generic undo path skips the add-vote check.
        if (!$this->isEnabled() || !$this->isAllowedVote()) {
            return ['code' => BX_DOL_OBJECT_ERR_ACCESS_DENIED, 'message' => $this->msgErrAllowedVote()];
        }

        return parent::vote($aVoteData, $aRequestParamsData);
    }

    public function isAllowedVoteViewVoters($isPerformAction = false)
    {
        return $this->getOwner() && parent::isAllowedVoteViewVoters($isPerformAction);
    }

    protected function _isAllowedVoteByObject($aObject)
    {
        return (bool)$this->getOwner();
    }

    protected function _isShowDoVote($aParams, $isAllowedVote, $bCount)
    {
        return $isAllowedVote && parent::_isShowDoVote($aParams, $isAllowedVote, $bCount);
    }

    protected function _getTitleDo($bVoted)
    {
        return $bVoted ? '_bx_persons_skill_undo' : '_bx_persons_skill_endorse';
    }

    protected function _getTitleDoBy($aParams = [])
    {
        return _t('_bx_persons_skill_endorsed_by');
    }
}
