<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    BaseProfile Base classes for profile modules
 * @ingroup     UnaModules
 *
 * @{
 */

class BxBaseModProfileUploaderCrop extends BxTemplUploaderCrop
{
    protected $_sModule;
    protected $_oModule;

    protected $_bSubmitted;
    protected $_sImage;
    protected $_aOtherImages;

    public function __construct ($aObject, $sStorageObject, $sUniqId, $oTemplate)
    {
        if(!empty($this->_sModule) && empty($this->_oModule))
            $this->_oModule = BxDolModule::getInstance($this->_sModule);

        parent::__construct($aObject, $sStorageObject, $sUniqId, $oTemplate ? $oTemplate : $this->_oModule->_oTemplate);

        $this->_bSubmitted = false;
    }

    public function getUploaderJs($mixedGhostTemplate, $isMultiple = true, $aParams = [], $bDynamic = false)
    {
        $iContentId = (int)($aParams['content_id'] ?? 0);
        if (!$isMultiple && empty($aParams['on_upload_before']) && !empty($aParams['save_on_crop']) && $this->_canSaveCrop($iContentId)) {
            $sToken = self::getUploadToken('save_crop_' . $iContentId, $this->_sStorageObject, $this->_aObject['object']);
            $aParams['on_upload_before'] = $this->_oModule->_oTemplate->parseHtmlByName('profile_crop_save.html', [
                'token' => bx_js_string($sToken, BX_ESCAPE_STR_APOS)
            ]);
        }
        return parent::getUploaderJs($mixedGhostTemplate, $isMultiple, $aParams, $bDynamic);
    }

    protected function _canSaveCrop($iContentId)
    {
        $iViewer = (int)bx_get_logged_profile_id();
        if (!$iContentId || !$iViewer || $this->_bIsApi || empty($this->_sImage) || !self::isUploadTokenEnabled())
            return false;

        $CNF = &$this->_oModule->_oConfig->CNF;
        $oProfile = BxDolProfile::getInstanceByContentAndType($iContentId, $this->_oModule->getName());
        if (!$oProfile || (int)$oProfile->id() !== $iViewer)
            return false;

        $bCover = $this->_sImage === ($CNF['FIELD_COVER'] ?? null);
        if (!$bCover && $this->_sImage !== ($CNF['FIELD_PICTURE'] ?? null))
            return false;
        if ($this->_sStorageObject !== ($CNF[$bCover ? 'OBJECT_STORAGE_COVER' : 'OBJECT_STORAGE'] ?? null))
            return false;

        $aEntry = $this->_oModule->_oDb->getContentInfoById($iContentId);
        return $aEntry && $this->_oModule->checkAllowedEdit($aEntry) === CHECK_ACTION_RESULT_ALLOWED
            && (!$bCover || $this->_oModule->checkAllowedChangeCover($aEntry) === CHECK_ACTION_RESULT_ALLOWED);
    }

    protected function _onSingleWebUpload($oStorage, $iFileId, $iProfileId, $iContentId)
    {
        if (!isset($_POST['save_crop']))
            return;

        // Only a freshly stored file from this edit form may replace the image.
        // Restore, removal, new profiles and the separate cover widget stay unchanged.
        $sToken = $_POST['save_crop'];
        $aToken = is_string($sToken) && $sToken !== ''
            ? self::checkUploadToken($sToken, 'save_crop_' . (int)$iContentId, $this->_sStorageObject, $this->_aObject['object'])
            : false;
        if ($aToken && (int)$aToken['profile_id'] === (int)$iProfileId && (int)$iProfileId === (int)bx_get_logged_profile_id() && $this->_canSaveCrop($iContentId)) {
            $this->_oModule->serviceUpdateImage($this->_sImage, $iContentId, $iFileId);
            $aSaved = $this->_oModule->_oDb->getContentInfoById($iContentId, true);
            if ((int)($aSaved[$this->_sImage] ?? 0) === (int)$iFileId)
                return;
        }
        $oStorage->deleteFile($iFileId, $iProfileId);
        $this->appendUploadErrorMessage(_t('_sys_uploader_crop_err_upload'));
    }

    public function isSubmitted()
    {
        return $this->_bSubmitted;
    }

    public function setSubmitted($bSubmitted)
    {
        $this->_bSubmitted = (bool)$bSubmitted;
    }

    public function deleteGhostsForProfile($iProfileId, $mixedContent = false)
    {
        if(!$mixedContent)
            return parent::deleteGhostsForProfile($iProfileId, $mixedContent);

        $iCount = 0;

        $oStorage = BxDolStorage::getObjectInstance($this->_sStorageObject);
        if($oStorage === false)
            return $iCount;

        $iContentId = (int)(is_array($mixedContent) ? reset($mixedContent) : $mixedContent);
        $aContentInfo = $this->_oModule->_oDb->getContentInfoById($iContentId);

        $aGhosts = $oStorage->getGhosts($iProfileId, $mixedContent, $iContentId ? true : false);
        foreach ($aGhosts as $aFile) {
            // for requested image type delete only unassigned ghosts and currently set image will be deleted while saving
            // a new profile (content id 0) has no images yet
            if($aFile['id'] != ($aContentInfo[$this->_sImage] ?? 0) && !in_array($aFile['id'], array_map(function($sField) use ($aContentInfo) {
                return $aContentInfo[$sField] ?? 0;
            }, $this->_aOtherImages)))
                $iCount += $oStorage->deleteFile($aFile['id']);
        }

        return $iCount;
    }
    
    public function getGhosts($iProfileId, $sFormat, $sImagesTranscoder = false, $iContentId = false)
    {
        $s = parent::getGhosts($iProfileId, $sFormat, $sImagesTranscoder, $iContentId);
        if(!$s || !$iContentId) // if we're creating new profile return all ghosts
            return $s;

        $a = [];
        if($sFormat == 'array')
            $a = $s;
        else if($sFormat == 'json')
            $a = json_decode($s, true);
        if(!$a)
            return $s;

        // filter out thumbnails
        $iThreshold = 0;
        if(($iLifetime = BxDolStorage::getGhostLifetime()) != 0)
            $iThreshold = time() - $iLifetime;

        $aContentInfo = $this->_oModule->_oDb->getContentInfoById($iContentId);

        $aResult = [];
        foreach ($a as $aFile) {
            // for requested image type show only (1) currently set images and (2) unassigned ghosts by uploader
            if(($bCurrent = $aFile['file_id'] == $aContentInfo[$this->_sImage]) || (!in_array($aFile['file_id'], array_map(function($sField) use ($aContentInfo) {
                return $aContentInfo[$sField];
            }, $this->_aOtherImages)) && $aFile['uploader_id'] == $this->_iId)) {
                // delete outdated ghost if ghost lifetime is set
                if(!$bCurrent && $iThreshold && $aFile['file_created'] < $iThreshold) {
                    if(($oStorage = BxDolStorage::getObjectInstance($this->_sStorageObject)) !== false)
                        $oStorage->deleteFile($aFile['file_id']);

                    continue;
                }

                // put only the newest file in results in case of non-multiple mode and all files otherwise
                if(!$this->isMultiple()) {
                    if($this->_bIsApi && !$this->isSubmitted()) {
                        if($bCurrent)
                            $aResult = [
                                $aFile['file_id'] => $aFile
                            ];
                        else
                            continue;
                    }
                    else if(!$aResult || $aFile['file_created'] > reset($aResult)['file_created'])
                        $aResult = [
                            $aFile['file_id'] => $aFile
                        ];
                }
                else
                    $aResult[$aFile['file_id']] = $aFile;
            }
        }

        switch($sFormat) {
            case 'array':
               break;
            case 'json':
                $aResult = json_encode($aResult);
                break;
            default:
                $aResult = false; // html format is not suported for this data type
        }

        return $aResult;
    }

    protected function isAdmin ($iContentId = 0)
    {
        return $this->_oModule->_isModerator (false);
    }
}

/** @} */
