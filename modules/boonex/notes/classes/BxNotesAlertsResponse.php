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

class BxNotesAlertsResponse extends BxBaseModTextAlertsResponse
{
    public function __construct()
    {
        $this->MODULE = 'bx_notes';
        parent::__construct();
    }
}

/** @} */
