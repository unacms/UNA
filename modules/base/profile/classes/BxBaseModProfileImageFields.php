<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * Save a profile form's registered images on the site and in the API.
 */
trait BxBaseModProfileImageFields
{
    protected $_aImageFields = [];

    /**
     * Only module-registered image columns present on this display can be saved.
     */
    public function getProfileImageFields()
    {
        return array_keys(array_intersect_key($this->_aImageFields, $this->aInputs));
    }

    public function processProfileImages($iContentId, $bAdd, $bApi)
    {
        foreach ($this->getProfileImageFields() as $sField) {
            $this->processFiles($sField, $iContentId, $bAdd);
            if ($bAdd) {
                continue;
            }

            if ($bApi) {
                $this->processFilesFlagsApi($sField, $iContentId);
            }

            if (($aChanged = $this->isTrackFieldChanged($sField, true)) !== false) {
                $this->processFileDeletion($sField, $aChanged['old']);
            }
        }
    }

    public function processFilesFlagsApi($sFieldFile, $iContentId)
    {
        if (!isset($this->aInputs[$sFieldFile]) || ($this->aInputs[$sFieldFile]['multiple'] ?? true)) {
            return false;
        }

        $aContentInfo = $this->_oModule->_oDb->getEntriesBy(['type' => 'id', 'id' => $iContentId]);
        if (!isset($aContentInfo[$sFieldFile])) {
            return false;
        }

        $mixedFileIds = $this->getCleanValue($sFieldFile);
        if ($mixedFileIds === '') {
            $iFileId = 0;
        } elseif (is_array($mixedFileIds)) {
            $iFileId = (int)reset($mixedFileIds);
        } else {
            return false;
        }

        if ($iFileId == $aContentInfo[$sFieldFile] || !$this->_oModule->_oDb->updateContentPictureById($iContentId, 0, $iFileId, $sFieldFile)) {
            return false;
        }

        $this->_processTrackFields($iContentId);
        return true;
    }
}
