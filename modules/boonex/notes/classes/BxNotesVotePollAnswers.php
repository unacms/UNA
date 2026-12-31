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

class BxNotesVotePollAnswers extends BxBaseModTextVotePollAnswers
{
    public function __construct($sSystem, $iId, $iInit = 1)
    {
        $this->_sModule = 'bx_notes';

        parent::__construct($sSystem, $iId, $iInit);
    }
}

/** @} */
