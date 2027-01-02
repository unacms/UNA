<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Guides Guides
 * @ingroup     UnaModules
 *
 * @{
 */

class BxGuidesVotePollAnswers extends BxBaseModTextVotePollAnswers
{
    public function __construct($sSystem, $iId, $iInit = 1)
    {
        $this->_sModule = 'bx_guides';

        parent::__construct($sSystem, $iId, $iInit);
    }
}

/** @} */
