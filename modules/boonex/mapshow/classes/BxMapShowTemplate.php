<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    MapShow Members Map
 * @ingroup     UnaModules
 *
 * @{
 */

class BxMapShowTemplate extends BxBaseModGeneralTemplate
{
    public function getMap($aAreas, $sControl)
    {
        $oMap = BxDolLocationMap::getObjectInstance('sys_leaflet', $this);
        $sProvider = getParam('sys_location_leaflet_provider');
        if (!$oMap || !isset(BxDolLocationMapLeaflet::getProviders()[$sProvider]))
            return $sControl;

        $oMap->addCssJs();
        $this->addJs(['map.js']);
        $aConfig = [
            'provider' => $sProvider,
            'lat' => (float)getParam('bx_mapshow_default_center_lat_coordinate'),
            'lng' => (float)getParam('bx_mapshow_default_center_lon_coordinate'),
            'zoom' => (float)getParam('bx_mapshow_default_zoom'),
            'interval' => (int)getParam('bx_mapshow_interval_refresh_new_users_in_seconds'),
            'url' => BX_DOL_URL_ROOT . $this->_oConfig->getBaseUri() . 'GetMapPoints/',
            'areas' => $aAreas,
        ];

        return $this->parseHtmlByName('map.html', [
            'config' => htmlspecialchars(json_encode($aConfig), ENT_QUOTES, 'UTF-8'),
            'control' => $sControl,
            'id' => 'bx-mapshow-' . bin2hex(random_bytes(8)),
            'total' => array_sum(array_column($aAreas, 'members')),
        ]);
    }
}

/** @} */
