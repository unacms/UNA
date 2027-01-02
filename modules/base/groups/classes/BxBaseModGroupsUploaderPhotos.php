<?php defined('BX_DOL') or die('hack attempt');

class BxBaseModGroupsUploaderPhotos extends BxTemplUploaderHTML5
{
    protected $_sModule;

    protected function getGalleryModule()
    {
        if(!BxDolModuleQuery::getInstance()->isEnabledByName($this->_sModule))
            return false;

        $oModule = BxDolModule::getInstance($this->_sModule);
        return $this->_sStorageObject === $oModule->_oConfig->CNF['OBJECT_STORAGE_PHOTOS'] ? $oModule : false;
    }

    public function handleUploads($iProfileId, $mixedFiles, $isMultiple = true, $iContentId = false, $bPrivate = true)
    {
        return parent::handleUploads($iProfileId, $mixedFiles, true, $iContentId, true);
    }

    protected function storeUpload($oStorage, $iProfileId, $iContentId, $bPrivate)
    {
        if(!$iProfileId || !($oModule = $this->getGalleryModule()))
            return false;

        $iFileId = parent::storeUpload($oStorage, $iProfileId, 0, true);
        if($iFileId && $iContentId > 0 && !$oModule->_oDb->stageGalleryPhoto($iFileId, $iProfileId, $iContentId)) {
            $oStorage->deleteFile($iFileId);
            return false;
        }
        return $iFileId;
    }

    protected function getGhostFiles($oStorage, $iProfileId, $mixedContent)
    {
        if(!$iProfileId || !($oModule = $this->getGalleryModule()))
            return [];

        $iContentId = (int)(is_array($mixedContent) ? reset($mixedContent) : $mixedContent);
        // A token authorizes the pending upload. Only a signed-in editor
        // can also see the saved gallery in the edit form.
        $bSaved = (int)$iProfileId === (int)bx_get_logged_profile_id() && $this->isAdmin($iContentId);
        return $oModule->_oDb->getGalleryPhotos($iContentId, $iProfileId, $bSaved);
    }

    protected function isAdmin($iContentId = 0)
    {
        if(!$iContentId || !($oModule = $this->getGalleryModule()))
            return false;

        $aEntry = $oModule->_oDb->getContentInfoById((int)$iContentId);
        return $aEntry && $oModule->checkAllowedEdit($aEntry) === CHECK_ACTION_RESULT_ALLOWED;
    }
}
