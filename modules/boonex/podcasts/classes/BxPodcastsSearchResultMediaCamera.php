<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Podcasts Podcasts
 * @ingroup     UnaModules
 *
 * @{
 */

bx_import('SearchResultMedia', 'bx_podcasts');

class BxPodcastsSearchResultMediaCamera extends BxPodcastsSearchResultMedia
{

    function __construct($sMode = '', $aParams = array())
    {
        parent::__construct($sMode, $aParams);
        $this->aCurrent['name'] = 'bx_podcasts_media_camera';
        $this->aCurrent['object_metatags'] = 'bx_podcasts_media_camera';
    }
}

/** @} */
