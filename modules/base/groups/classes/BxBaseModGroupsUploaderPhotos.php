<?php defined('BX_DOL') or die('hack attempt');

class BxBaseModGroupsUploaderPhotos extends BxTemplUploaderHTML5
{
    protected $_sModule;

    public function handleUploads($iProfileId, $mixedFiles, $isMultiple = true, $iContentId = false, $bPrivate = true)
    {
        // The gallery is always multi-file and private, including uploads through the API.
        if($iContentId && !$this->isAdmin($iContentId))
            $iContentId = 0;

        return parent::handleUploads($iProfileId, $mixedFiles, true, $iContentId, true);
    }

    protected function isAdmin($iContentId = 0)
    {
        if(!$iContentId || !BxDolModuleQuery::getInstance()->isEnabledByName($this->_sModule))
            return false;

        $oModule = BxDolModule::getInstance($this->_sModule);
        if($this->_sStorageObject !== $oModule->_oConfig->CNF['OBJECT_STORAGE_PHOTOS'])
            return false;

        $aEntry = $oModule->_oDb->getContentInfoById((int)$iContentId);
        return $aEntry && $oModule->checkAllowedEdit($aEntry) === CHECK_ACTION_RESULT_ALLOWED;
    }
}
