<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

trait BxDolCmtsVoteGuard
{
    // Older clients can still have a vote button open after a moderator removes the content.
    public function vote($aVoteData = [], $aRequestParamsData = [])
    {
        $aObject = $this->_oQuery->getObjectInfo($this->getId());
        if (!$aObject || !empty($aObject['content_deleted']))
            return ['code' => BX_DOL_OBJECT_ERR_ACCESS_DENIED, 'message' => _t('_sys_txt_access_denied')];

        return parent::vote($aVoteData, $aRequestParamsData);
    }

    protected function _isAllowedVoteByObject($aObject)
    {
        if (!empty($aObject['content_deleted']))
            return false;

        $oCmts = BxDolCmts::getObjectInstanceByUniqId($aObject['id'], true, $this->_oTemplate);
        if(!$oCmts)
            return false;

        return $oCmts->isViewAllowed() === CHECK_ACTION_RESULT_ALLOWED;
    }
}

/** @} */
