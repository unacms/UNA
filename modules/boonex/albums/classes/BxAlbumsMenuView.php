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

/**
 * View entry menu
 */
class BxAlbumsMenuView extends BxBaseModTextMenuView
{
    public function __construct($aObject, $oTemplate = false)
    {
        $this->MODULE = 'bx_albums';
        parent::__construct($aObject, $oTemplate);

        $this->addMarkers(array('js_object' => $this->_oModule->_oConfig->getJsObject('main')));

        $sURI = bx_process_input(bx_get('i'));
        if ($sURI == 'view-album-media') {
            $iMediaId = (int)bx_get('id');
            $aMediaInfo = $this->_oModule->_oDb->getMediaInfoById($iMediaId);
            $this->addMarkers(array('media_id' => $iMediaId));

            $this->_aContentInfo = $aMediaInfo ? $this->_oModule->_oDb->getContentInfoById($aMediaInfo['content_id']) : false;
            if ($this->_aContentInfo)
                $this->addMarkers(array('content_id' => (int)$aMediaInfo['content_id']));
        }
    }

    protected function _isVisible($a)
    {
        if (!parent::_isVisible($a)) {
            return false;
        }
        if ($a['name'] !== 'set-profile-cover') {
            return true;
        }

        $iMediaId = (int)($this->_aMarkers['media_id'] ?? 0);
        $aPhoto = $this->_oModule->getProfileCoverPhoto($iMediaId);
        if (!$aPhoto || !($sUrl = $aPhoto['profile']->getUrl())) {
            return false;
        }

        $this->addMarkers(['cover_link' => bx_append_url_params($sUrl, [
            'cover_source' => $this->MODULE, 'cover_item' => $iMediaId,
        ])]);
        return true;
    }
}

/** @} */
