<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

class BxRoomsInstaller extends BxDolStudioInstaller
{
    public function uninstall($aParams, $bAutoDisable = false)
    {
        // Direct CLI uninstall can skip the disable step that removes the page and Home block.
        $aModule = $this->oDb->getModuleByUri($this->_aConfig['home_uri']);
        return parent::uninstall($aParams, !empty($aModule['enabled']));
    }
}
