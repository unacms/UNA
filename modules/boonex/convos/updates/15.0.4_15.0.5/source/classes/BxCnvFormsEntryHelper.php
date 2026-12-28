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

/**
 * Entry forms helper functions
 */
class BxCnvFormsEntryHelper extends BxBaseModTextFormsEntryHelper
{
    public function __construct($oModule)
    {
        parent::__construct($oModule);
    }

    public function deleteData ($iContentId, $aContentInfo = false, $oProfile = null, $oForm = null)
    {
        $iProfileId = bx_get_logged_profile_id();
        if(!$iProfileId)
            return _t('_sys_txt_access_denied');

        if($sErrorMsg = $this->_oModule->deleteConvoForever ($iContentId, $iProfileId))
            return $sErrorMsg;

        if($sResult = $this->onDataDeleteAfter ($iContentId, $aContentInfo, $oProfile))
            return $sResult;

        /**
         * @hooks
         * @hookdef hook-bx_convos-deleted 'bx_convos', 'deleted' - hook on delete conversation
         * - $unit_name - equals `bx_convos`
         * - $action - equals `deleted` 
         * - $object_id - conversation id
         * @hook @ref hook-bx_convos-deleted
         */
        bx_alert($this->_oModule->getName(), 'deleted', $iContentId);

        return '';
    }

    public function onDataAddAfter ($iAccountId, $iContentId)
    {
        if ($s = parent::onDataAddAfter($iAccountId, $iContentId))
            return $s;

        if (!($aContentInfo = $this->_oModule->_oDb->getContentInfoById($iContentId)))
            return MsgBox(_t('_sys_txt_error_occured'));

        $CNF = $this->_oModule->_oConfig->CNF;

        // send notification to all collaborators
        $oProfile = BxDolProfile::getInstance($aContentInfo[$CNF['FIELD_AUTHOR']]);
        $aCollaborators = $this->_oModule->_oDb->getCollaborators($aContentInfo[$CNF['FIELD_ID']]);
        foreach ($aCollaborators as $iCollaborator => $iReadComments) {
            if ($iCollaborator == $oProfile->id())
                continue;
            sendMailTemplate('bx_cnv_new_message', 0, $iCollaborator, array(
                'SenderDisplayName' => $oProfile->getDisplayName(),
                'SenderUrl' => $oProfile->getUrl(),
                'Message' => $aContentInfo[$CNF['FIELD_TEXT']],
                'PageUrl' => bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=' . $CNF['URI_VIEW_ENTRY'] . '&id=' . $aContentInfo[$CNF['FIELD_ID']])),
                'PageTitle' => strmaxtextlen($aContentInfo[$CNF['FIELD_TEXT']], 100),
            ), BX_EMAIL_NOTIFY);
        }
            
        return '';
    }

    protected function _getProfileAndContentData ($iContentId)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        
        list ($oProfile, $aContentInfo) = parent::_getProfileAndContentData($iContentId);
        if (!$aContentInfo)
            return array($oProfile, $aContentInfo);

        $aCollaborators = $this->_oModule->_oDb->getCollaborators($aContentInfo[$CNF['FIELD_ID']]);
        if ($aCollaborators)
            $aContentInfo['recipients'] = array_keys($aCollaborators);

        return array($oProfile, $aContentInfo);
    }
}

/** @} */
