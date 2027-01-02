<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

class BxDolStorageCloudinary extends BxDolStorage
{
    private BxDolCloudinary $oCloud;

    public function __construct($aObject, ?BxDolCloudinary $oCloud = null)
    {
        parent::__construct($aObject);
        $this->oCloud = $oCloud ?? new BxDolCloudinary(
            trim((string)getParam('sys_storage_cloudinary_cloud')),
            trim((string)getParam('sys_storage_cloudinary_key')),
            trim((string)getParam('sys_storage_cloudinary_secret')),
            (string)getParam('sys_storage_cloudinary_region')
        );
    }

    public function isInstalled()
    {
        return extension_loaded('curl');
    }

    public function getFileUrlById($iFileId)
    {
        $aFile = $this->_oDb->getFileById($iFileId);
        return $aFile ? $this->fileUrl($aFile) : false;
    }

    public function download($sRemoteId, $sToken = false, $bForceDownloadDialog = 'auto')
    {
        $this->setErrorCode(BX_DOL_STORAGE_ERR_OK);
        $aFile = $this->_oDb->getFileByRemoteId($sRemoteId);
        if (!$aFile) {
            $this->setErrorCode(BX_DOL_STORAGE_ERR_FILE_NOT_FOUND);
            return false;
        }
        if ($aFile['private'] && !$this->_oDb->isTokenValid($aFile['id'], $sToken)) {
            $this->setErrorCode(BX_DOL_STORAGE_ERR_PERMISSION_DENIED);
            return false;
        }

        $sUrl = $this->fileUrl($aFile, $bForceDownloadDialog !== 'auto' && $bForceDownloadDialog);
        if (!$sUrl) {
            $this->setErrorCode(BX_DOL_STORAGE_ERR_ENGINE_GET);
            return false;
        }
        if ($aFile['private'])
            header('Cache-Control: private, no-store');
        header('Location: ' . $sUrl);
        return parent::download($aFile);
    }

    public function setFilePrivate($iFileId, $isPrivate = true)
    {
        $aFile = $this->_oDb->getFileById($iFileId);
        if (!$aFile) {
            $this->setErrorCode(BX_DOL_STORAGE_ERR_FILE_NOT_FOUND);
            return false;
        }

        $isPrivate = (bool)$isPrivate;
        if ((bool)$aFile['private'] === $isPrivate)
            return true;

        $sFrom = $this->assetId($aFile['path'], !$isPrivate);
        $sTo = $this->assetId($aFile['path'], $isPrivate);
        if (!$sFrom || !$sTo || !$this->oCloud->move($sFrom, $sTo, $isPrivate)) {
            $this->setErrorCode(BX_DOL_STORAGE_ERR_ENGINE_ADD);
            return false;
        }

        if (parent::setFilePrivate($iFileId, $isPrivate))
            return true;

        // Try to restore the original delivery type if the metadata update fails.
        if (!$this->oCloud->move($sTo, $sFrom, !$isPrivate))
            bx_log('sys_storage_cloudinary', 'Could not restore delivery type for ' . $this->getObject() . ' file ' . (int)$iFileId, BX_LOG_ERR);
        return false;
    }

    protected function genRemoteNamePath($sPath, $sLocalId, $sExt)
    {
        return $sPath . $sLocalId . '.' . (preg_match('/^[a-zA-Z0-9]+$/D', $sExt) ? $sExt : 'bin');
    }

    protected function addFileToEngine($sTmpFile, $sLocalId, $sName, $isPrivate, $iProfileId)
    {
        $sPath = $this->genPath($sLocalId, $this->_aObject['levels']);
        $sId = $this->assetId($this->genRemoteNamePath($sPath, $sLocalId, $this->getFileExt($sName)), (bool)$isPrivate);
        return $sId && $this->oCloud->upload($sId, (bool)$isPrivate, $sTmpFile);
    }

    protected function deleteFileFromEngine($sFilePath, $isPrivate)
    {
        $sId = $this->assetId($sFilePath, (bool)$isPrivate);
        if ($sId && $this->oCloud->remove($sId, (bool)$isPrivate))
            return true;

        $this->setErrorCode(BX_DOL_STORAGE_ERR_UNLINK);
        return false;
    }

    private function assetId(string $sPath, bool $bPrivate): string
    {
        if (!preg_match('/^[a-zA-Z0-9_-]+$/D', $this->getObject())
            || !preg_match('~^(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_-]+\.[a-zA-Z0-9]+$~D', $sPath))
            return '';

        return 'una/' . $this->getObject() . ($bPrivate ? '/protected/' : '/public/') . $sPath;
    }

    private function fileUrl(array $aFile, bool $bAttachment = false): string|false
    {
        $bPrivate = (bool)$aFile['private'];
        $sId = $this->assetId($aFile['path'], $bPrivate);
        if (!$sId)
            return false;

        return $this->oCloud->url($sId, $bPrivate, (int)$this->_aObject['token_life'], $bAttachment) ?: false;
    }
}
