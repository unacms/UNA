<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Forum Forum
 * @ingroup     UnaModules
 *
 * @{
 */

class BxCnlStudioPage extends BxTemplStudioModule
{
    protected $_sModule;
    protected $_oModule;

    function __construct($sModule, $mixedPageName, $sPage = "")
    {
    	$this->_sModule = 'bx_channels';
    	$this->_oModule = BxDolModule::getInstance($this->_sModule);

        parent::__construct($sModule, $mixedPageName, $sPage);
    }

    private function canImport(): bool
    {
        return $this->isAccessAllowed() && BxDolStudioRolesUtils::getInstance()->isActionAllowed(BX_SRA_MANAGE_APPS)
            && BxDolModuleQuery::getInstance()->isEnabledByName($this->_sModule);
    }

    public function checkAction()
    {
        if(bx_get($this->sParamPrefix . '_action') !== 'import_hashtags') {
            return parent::checkAction();
        }

        return $this->importHashtags();
    }

    private function importHashtags(): array
    {
        if(!self::isWriteRequest()) {
            return self::getWriteRequestError();
        }
        if(!$this->canImport()) {
            return self::getAccessDeniedError();
        }

        $sSource = bx_get('source');
        $iAfter = bx_get('after');
        $aResult = ['code' => 1, 'message' => _t('_adm_mod_err_cannot_process_action')];
        if(is_string($sSource) && is_numeric($iAfter)) {
            bx_import('ImportQuery', $this->_oModule->_aModule);
            $aResult = BxCnlImportQuery::runBatch($this->_oModule, $sSource, (int)$iAfter);
        }
        return $aResult;
    }

    protected function getSettings()
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $sMsg = '';
        if((int)getParam($CNF['PARAM_DEFAULT_AUTHOR']) == 0) {
            $sMsg .= MsgBox(_t('_bx_channels_msg_empty_author'));
        }

        if($this->canImport()) {
            $this->aPageJs[] = $this->_oModule->_oTemplate->getJsUrl('import_hashtags.js');
            $sMsg .= $this->_oModule->_oTemplate->parseHtmlByName('import_hashtags.html', [
                'module' => $this->_sModule,
                'action' => $this->sParamPrefix . '_action',
                'progress' => bx_html_attribute(_t('_bx_channels_import_progress')),
                'complete' => bx_html_attribute(_t('_bx_channels_import_done')),
                'error' => bx_html_attribute(_t('_adm_mod_err_cannot_process_action')),
            ]);
        }

        return $sMsg . parent::getSettings();
    }
}

/** @} */
