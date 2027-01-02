<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    BaseFile Base classes for files modules
 * @ingroup     UnaModules
 *
 * @{
 */

class BxBaseModFilesModule extends BxBaseModTextModule
{
    protected const TIMELINE_GALLERY_PREVIEW = false;

    /**
     * A list may use the same still as a browse card when the level lacks View.
     * A private entry, a custom denial or a disabled browse action stays hidden.
     */
    public function getTimelineBrowsePreview($iId)
    {
        if(!static::TIMELINE_GALLERY_PREVIEW || $this->checkAllowedBrowse() !== CHECK_ACTION_RESULT_ALLOWED)
            return false;

        $aCheck = checkActionModule($this->_iProfileId, 'view entry', $this->getName());
        if($aCheck[CHECK_ACTION_RESULT] !== CHECK_ACTION_RESULT_NOT_ALLOWED)
            return false;

        $CNF = &$this->_oConfig->CNF;
        $aEntry = $this->_oDb->getContentInfoById($iId);
        if(!$aEntry || $aEntry[$CNF['FIELD_STATUS']] !== 'active' || $aEntry[$CNF['FIELD_STATUS_ADMIN']] !== 'active')
            return false;

        // The ordinary view check stops at the ACL error, before checking entry privacy.
        $oPrivacy = BxDolPrivacy::getObjectInstance($CNF['OBJECT_PRIVACY_VIEW']);
        if(!$oPrivacy || !$oPrivacy->check($iId, $this->_iProfileId))
            return false;

        if($this->_applyViewOverride($aEntry, false, CHECK_ACTION_RESULT_ALLOWED) !== CHECK_ACTION_RESULT_ALLOWED)
            return false;

        $aImage = $this->_getTimelineGalleryCopy($aEntry);
        return [
            'title' => $aEntry[$CNF['FIELD_TITLE']],
            'images' => $aImage ? [[
                'id' => $aImage['id'],
                'src' => $aImage['url'],
                'width' => $aImage['width'],
                'height' => $aImage['height'],
            ]] : [],
        ];
    }

    /** getFileUrl can return the original in API mode. Use only a gallery copy. */
    protected function _getTimelineGalleryCopy($aEntry)
    {
        $CNF = &$this->_oConfig->CNF;
        $iThumb = (int)$aEntry[$CNF['FIELD_THUMB']];
        $oGallery = BxDolTranscoderImage::getObjectInstance($CNF['OBJECT_IMAGES_TRANSCODER_GALLERY']);
        if(!$iThumb || !$oGallery || !($aCopy = $oGallery->getFileMetaImage($iThumb)))
            return false;

        return ['id' => $iThumb] + $aCopy;
    }

    public function __construct(&$oConfig)
    {
        parent::__construct($oConfig);
    }
    
    public function serviceGetFile ($iContentId, $aParams = []) 
    {
        $CNF = &$this->_oConfig->CNF;

        $aContentInfo = $this->_oDb->getContentInfoById($iContentId);
        if(empty($aContentInfo) || !is_array($aContentInfo))
            return false;

        $sStorage = '';
        if(!empty($aParams['storage']))
            $sStorage = $aParams['storage'];
        else if(!empty($CNF['OBJECT_STORAGE']))
            $sStorage = $CNF['OBJECT_STORAGE'];
        else 
            return false;

        $oStorage = BxDolStorage::getObjectInstance($sStorage);
        if(!$oStorage)
            return false;

        $sFieldFileId = '';
        if(!empty($aParams['field']))
            $sFieldFileId = $aParams['field'];
        else if(!empty($CNF['FIELD_FILE_ID']))
            $sFieldFileId = $CNF['FIELD_FILE_ID'];
        else 
            return false;

        return $oStorage->getFile($aContentInfo[$sFieldFileId]);
    }
}

/** @} */
