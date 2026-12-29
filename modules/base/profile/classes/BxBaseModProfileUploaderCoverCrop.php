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

require_once('BxBaseModProfileUploaderCrop.php');

class BxBaseModProfileUploaderCoverCrop extends BxBaseModProfileUploaderCrop
{
    public function __construct ($aObject, $sStorageObject, $sUniqId, $oTemplate)
    {
        parent::__construct($aObject, $sStorageObject, $sUniqId, $oTemplate ? $oTemplate : $this->_oModule->_oTemplate);

        $this->_sUploaderFormTemplate = 'uploader_form_crop_cover.html';
        $this->_sPreviewShape = self::PREVIEW_COVER;
        
        $CNF = $this->_oModule->_oConfig->CNF;

        $this->_sImage = $CNF['FIELD_COVER'];
        $this->_aOtherImages = [$CNF['FIELD_PICTURE']];
        if(!empty($CNF['FIELD_BADGE']))
            $this->_aOtherImages[] = $CNF['FIELD_BADGE'];
    }

    /** Offer an existing image to the standard editor. Only confirming the crop uploads a new copy. */
    public function getUploaderJs($mixedGhostTemplate, $isMultiple = true, $aParams = array(), $bDynamic = false)
    {
        $sSource = bx_get('cover_source');
        $iItem = filter_var(bx_get('cover_item'), FILTER_VALIDATE_INT);
        if (is_string($sSource) && $sSource !== '' && $iItem > 0 && !$isMultiple && !empty($aParams['latest'])
            && $this->isOwnCover((int)($aParams['content_id'] ?? 0))) {
            $aSource = [];
            // The selected provider resolves its own item for the current viewer. Never accept a URL from the request.
            bx_alert('system', 'cover_crop_source', $iItem, bx_get_logged_profile_id(), [
                'source' => $sSource, 'image' => &$aSource,
            ]);
            if (!empty($aSource['url'])) {
                $aParams['bx_if:cover_source'] = [
                    'condition' => true,
                    'content' => [
                        'uploader' => $this->getNameJsInstanceUploader(),
                        'image' => json_encode($aSource, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
                    ],
                ];
            }
        }

        return parent::getUploaderJs($mixedGhostTemplate, $isMultiple, $aParams, $bDynamic);
    }

    private function isOwnCover(int $iContentId): bool
    {
        $oProfile = BxDolProfile::getInstance();
        return $oProfile && $oProfile->getModule() === $this->_oModule->getName() && (int)$oProfile->getContentId() === $iContentId;
    }
}

/** @} */
