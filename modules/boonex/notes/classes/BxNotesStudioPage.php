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

class BxNotesStudioPage extends BxTemplStudioModule
{
    protected $_sModule;
    protected $_oModule;

    public function __construct($sModule, $mixedPageName, $sPage = "")
    {
        $this->_sModule = 'bx_notes';
        $this->_oModule = BxDolModule::getInstance($this->_sModule);

        parent::__construct($sModule, $mixedPageName, $sPage);
    }
}

/** @} */
