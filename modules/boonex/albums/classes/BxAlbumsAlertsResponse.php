<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Albums Albums
 * @ingroup     UnaModules
 *
 * @{
 */

class BxAlbumsAlertsResponse extends BxBaseModTextAlertsResponse
{
    public function __construct()
    {
        $this->MODULE = 'bx_albums';
        parent::__construct();
    }

    public function response($oAlert)
    {
        if ('bx_albums_files' == $oAlert->sUnit && 'file_deleted' == $oAlert->sAction)
            BxDolService::call($this->MODULE, 'delete_file_associations', array($oAlert->iObject));

        if ($oAlert->sUnit === 'system' && $oAlert->sAction === 'cover_crop_source'
            && $oAlert->aExtras['source'] === $this->MODULE && $oAlert->iSender === bx_get_logged_profile_id()) {
            $aPhoto = $this->_oModule->getProfileCoverPhoto((int)$oAlert->iObject);
            if ($aPhoto) {
                $oImage = BxDolTranscoderImage::getObjectInstance($this->_oModule->_oConfig->CNF['OBJECT_IMAGES_TRANSCODER_BIG']);
                if ($oImage) {
                    $oAlert->aExtras['image'] = [
                        'url' => $oImage->getFileUrl($aPhoto['file_id']),
                        'label' => _t('_bx_albums_menu_item_title_set_profile_cover'),
                    ];
                }
            }
        }

        parent::response($oAlert);
    }

    protected function _onVideoTranscoded($iGhostId, $bResult, $aParams = array())
    {
        return parent::_onVideoTranscoded($iGhostId, $bResult, array('storage' => $this->_oModule->_oConfig->CNF['OBJECT_STORAGE']));
    }
}

/** @} */
