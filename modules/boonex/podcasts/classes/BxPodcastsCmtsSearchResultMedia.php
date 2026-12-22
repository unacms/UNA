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

class BxPodcastsCmtsSearchResultMedia extends BxBaseModGeneralCmtsSearchResult
{
    function __construct($sMode = '', $aParams = array())
    {
    	$this->sModule = 'bx_podcasts';

        parent::__construct($sMode, $aParams);

        $this->aCurrent['title'] = _t('_bx_podcasts_page_block_title_browse_cmts_media');

        $this->sModuleObjectComments = $this->oModule->_oConfig->CNF['OBJECT_COMMENTS_MEDIA'];

        $this->aCurrent['name'] = $this->oModule->_oConfig->getName() . '_cmts_media';
        $this->aCurrent['table'] = $this->oModule->_oConfig->getDbPrefix() . 'cmts_media';

        $this->_joinTableUniqueIds();
    }
}

/** @} */
