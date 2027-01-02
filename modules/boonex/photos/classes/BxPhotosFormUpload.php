<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Photos Files
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Files upload form
 */
class BxPhotosFormUpload extends BxBaseModFilesFormUpload
{
    protected $_bCanShareLocation;
    protected $_aSharedLocations = [];

    public function __construct($aInfo, $oTemplate = false)
    {
        $this->MODULE = 'bx_photos';
        parent::__construct($aInfo, $oTemplate);
    }

    protected function _getPhotoGhostTmplVars($aContentInfo = [])
    {
        $aVars = parent::_getPhotoGhostTmplVars($aContentInfo);
        $aVars['bx_if:share_gps'] = ['condition' => $this->canSharePhotoLocation(), 'content' => []];
        return $aVars;
    }

    protected function canSharePhotoLocation()
    {
        if ($this->_bIsApi || getParam('bx_photos_share_gps') !== 'on')
            return false;

        if (isset($this->_bCanShareLocation))
            return $this->_bCanShareLocation;

        // Only offer a location the uploader can change or remove later.
        $CNF = &$this->_oModule->_oConfig->CNF;
        $aForm = BxDolFormQuery::getFormArray($CNF['OBJECT_FORM_ENTRY'], $CNF['OBJECT_FORM_ENTRY_DISPLAY_EDIT']);
        $aField = $aForm['inputs'][$CNF['FIELD_LOCATION']] ?? [];
        $this->_bCanShareLocation = ($aField['type'] ?? '') === 'location' && BxDolForm::isVisible($aField);
        return $this->_bCanShareLocation;
    }

    protected function _associalFileWithContent($oStorage, $iFileId, $iProfileId, $iContentId, $sPictureField = '')
    {
        parent::_associalFileWithContent($oStorage, $iFileId, $iProfileId, $iContentId, $sPictureField);

        // Bind the choice to this form's newly created entry and its own file.
        if ($this->isSubmittedAndValid() && $this->getCleanValue('share_gps-' . (int)$iFileId) === '1' && $this->canSharePhotoLocation())
            $this->_aSharedLocations[$iContentId] = (int)$iFileId;
    }

    public function sharesPhotoLocation($iContentId, $iFileId)
    {
        return isset($this->_aSharedLocations[$iContentId]) && $this->_aSharedLocations[$iContentId] === (int)$iFileId;
    }
}

/** @} */
