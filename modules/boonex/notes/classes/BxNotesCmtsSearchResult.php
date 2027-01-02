<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Notes Notes
 * @ingroup     UnaModules
 *
 * @{
 */

class BxNotesCmtsSearchResult extends BxBaseModGeneralCmtsSearchResult
{
    public function __construct($sMode = '', $aParams = array())
    {
        $this->sModule = 'bx_notes';

        parent::__construct($sMode, $aParams);

        $this->aCurrent['title'] = _t('_bx_notes_page_block_title_browse_cmts');
    }
}

/** @} */
