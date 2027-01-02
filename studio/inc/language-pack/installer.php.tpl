<?php defined('BX_DOL') or die('hack attempt');

class Lang{{slug}}Installer extends BxDolStudioInstaller
{
    public function install($aParams, $bAutoEnable = false)
    {
        // The base installer attempts cleanup before checking for an existing module.
        $sUri = $this->_aConfig['home_uri'];
        if ($this->oDb->getModuleByUri($sUri, false) || (new BxDolStudioLanguagesUtilsQuery())->getLanguageId($sUri, false)) {
            return [
                'code' => BX_DOL_STUDIO_IU_RCE_ALREADY_PERFORMED,
                'message' => _t('_adm_err_modules_already_installed'),
                'result' => false,
            ];
        }
        return parent::install($aParams, $bAutoEnable);
    }

    private function requireOwner(): ?array
    {
        $aModule = $this->oDb->getModuleByUri($this->_aConfig['home_uri'], false);
        if ($aModule && $aModule['path'] === $this->_aConfig['home_dir'] && $aModule['name'] === $this->_aConfig['name']) {
            return null;
        }
        return [
            'code' => BX_DOL_STUDIO_IU_RCE_NOT_FOUND,
            'message' => _t('_adm_err_modules_module_not_installed'),
            'result' => false,
        ];
    }

    public function enable($aParams)
    {
        return $this->requireOwner() ?? parent::enable($aParams);
    }

    public function disable($aParams)
    {
        return $this->requireOwner() ?? parent::disable($aParams);
    }

    public function uninstall($aParams, $bAutoDisable = false)
    {
        return $this->requireOwner() ?? parent::uninstall($aParams, $bAutoDisable);
    }
}
