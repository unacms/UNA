<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Photos Photos
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Entry forms helper functions
 */
class BxPhotosFormsEntryHelper extends BxBaseModFilesFormsEntryHelper
{
    public function __construct($oModule)
    {
        $this->_sDisplayForFormAdd ='bx_photos_entry_upload';
        $this->_sObjectNameForFormAdd ='bx_photos_upload';

        parent::__construct($oModule);
    }

    public function onDataEditAfter ($iContentId, $aContentInfo, $aTrackTextFieldsChanges, $oProfile, $oForm)
    {
        $this->updateExif($iContentId, $aContentInfo);
        return parent::onDataEditAfter($iContentId, $aContentInfo, $aTrackTextFieldsChanges, $oProfile, $oForm);
    }
    
    public function onDataAddAfter ($iAccountId, $iContentId)
    {
        $aContentInfo = $this->_oModule->_oDb->getContentInfoById($iContentId);
        if ($aContentInfo) {
            $CNF = &$this->_oModule->_oConfig->CNF;
            $bShare = !$this->_bIsApi && empty($aContentInfo[$CNF['FIELD_LOCATION']])
                && ($oForm = $this->getObjectFormAdd()) && $oForm instanceof BxPhotosFormUpload
                && $oForm->sharesPhotoLocation($iContentId, $aContentInfo[$CNF['FIELD_THUMB']]);
            $this->updateExif($iContentId, $aContentInfo, $bShare);
        }
       
        return parent::onDataAddAfter($iAccountId, $iContentId);
    }
    
    public function onDataDeleteAfter($iContentId, $aContentInfo, $oProfile)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        if (!empty($CNF['OBJECT_METATAGS_MEDIA_CAMERA'])) {
            $oMetatags = BxDolMetatags::getObjectInstance($CNF['OBJECT_METATAGS_MEDIA_CAMERA']);
            $oMetatags->onDeleteContent($aContentInfo['id']);
        }
        return parent::onDataDeleteAfter ($iContentId, $aContentInfo, $oProfile);
    }
            
    /** Convert EXIF degrees, minutes and seconds to a coarse location for the normal location field. */
    public static function photoLocation(array $aExif)
    {
        $fLat = self::coordinate($aExif, 'GPSLatitude', 'N', 'S', 90);
        $fLng = self::coordinate($aExif, 'GPSLongitude', 'E', 'W', 180);
        if ($fLat === false || $fLng === false || (!$fLat && !$fLng))
            return false;

        return BxDolMetatags::locationsParseComponents([$fLat, $fLng, '', '', '', '', '', '']);
    }

    private static function coordinate($aExif, $sKey, $sPositive, $sNegative, $iLimit)
    {
        $sRef = $aExif[$sKey . 'Ref'] ?? '';
        $aParts = $aExif[$sKey] ?? [];
        if (!in_array($sRef, [$sPositive, $sNegative], true) || !is_array($aParts) || count($aParts) !== 3 || !array_is_list($aParts))
            return false;

        $fDegrees = 0;
        foreach ($aParts as $i => $sPart) {
            if (!is_string($sPart) || !preg_match('~^([0-9]{1,10})/([0-9]{1,10})$~D', $sPart, $aMatch) || !(int)$aMatch[2])
                return false;

            $fPart = (int)$aMatch[1] / (int)$aMatch[2];
            if ($i && $fPart >= 60)
                return false;
            $fDegrees += $fPart / (60 ** $i);
        }

        if ($fDegrees > $iLimit)
            return false;

        $fRounded = round($sRef === $sNegative ? -$fDegrees : $fDegrees, 2);
        return $fRounded == 0.0 ? 0.0 : $fRounded;
    }

    public function updateExif($iContentId, $aContentInfo, $bShare = false)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        $oStorage = BxDolStorage::getObjectInstance($CNF['OBJECT_STORAGE']);
        $oTranscoder = BxDolTranscoderImage::getObjectInstance($CNF['OBJECT_IMAGES_TRANSCODER_PREVIEW']);
        
        if (!$oStorage || !$oTranscoder)
            return false;
        $aInfo = bx_get_image_exif_and_size($oStorage, $oTranscoder, $aContentInfo[$CNF['FIELD_THUMB']]);
        $aExif = $aInfo['exif'] !== '' ? unserialize($aInfo['exif'], ['allowed_classes' => false]) : [];
        $aFields = [$CNF['FIELD_EXIF'] => $aInfo['exif']];
        if ($bShare && is_array($aExif) && ($aLocation = self::photoLocation($aExif))) {
            $oLocation = BxDolMetatags::getObjectInstance($CNF['OBJECT_METATAGS']);
            if ($oLocation && $oLocation->locationsIsEnabled() && !$oLocation->locationGet($iContentId))
                $aFields[$CNF['FIELD_LOCATION']] = serialize($aLocation);
        }
        $this->_oModule->_oDb->updateEntries($aFields, [$CNF['FIELD_ID'] => $iContentId]);

        // The multi-file upload path bypasses the single-entry metadata step.
        if (isset($aFields[$CNF['FIELD_LOCATION']]))
            $this->_oModule->processMetasAdd($iContentId);

        if ($aContentInfo && isset($aExif['Make']) && !empty($CNF['OBJECT_METATAGS_MEDIA_CAMERA'])) {
		    $oMetatags = BxDolMetatags::getObjectInstance($CNF['OBJECT_METATAGS_MEDIA_CAMERA']);
            if ($oMetatags->keywordsIsEnabled()){
		        $oMetatags->keywordsAddOne($aContentInfo['id'], $oMetatags->keywordsCameraModel($aExif));
			}
        }
    }
}

/** @} */
