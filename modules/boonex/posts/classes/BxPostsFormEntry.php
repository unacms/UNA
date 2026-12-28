<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Posts Posts
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Create/Edit entry form
 */
class BxPostsFormEntry extends BxBaseModTextFormEntry
{
    protected $_sGhostTemplateCover = 'form_ghost_template_cover.html';
	
    public function __construct($aInfo, $oTemplate = false)
    {
        $this->MODULE = 'bx_posts';

        parent::__construct($aInfo, $oTemplate);

        $sPhoto = $this->_oModule->_oConfig->CNF['FIELD_PHOTO'];
        if (isset($this->aInputs[$sPhoto])) {
            $this->aInputs[$sPhoto]['init_reordering'] = true;
        }
    }
}

/** @} */
