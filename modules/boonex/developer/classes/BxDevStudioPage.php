<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Developer Developer
 * @ingroup     UnaModules
 *
 * @{
 */

class BxDevStudioPage extends BxTemplStudioModule
{
    protected $oModule;
    protected $sUrl;

    function __construct($sModule, $mixedPageName, $sPage = "")
    {
        parent::__construct($sModule, $mixedPageName, $sPage);

        $this->aPageCodeNoWrap = array('polyglot', 'forms', 'navigation', 'pages');

        $this->oModule = BxDolModule::getInstance($this->sModule);

        $this->sUrl = BX_DOL_URL_STUDIO . 'module.php?name=%s&page=%s';
    }

    function getPageMenu($aMenu = [], $aMarkers = [])
    {
        $oTemplate = BxDolStudioTemplate::getInstance();

        $this->aMenuItems = [];
        $tools = $this->oModule->aTools;
        if ($this->canCloneModule()) {
            $tools[] = ['name' => BX_DEV_TOOLS_CLONE_MODULE, 'title' => '_bx_dev_clone_title', 'icon' => 'bx-dev-mi-clone.svg'];
        }
        foreach($tools as $aTool) {
            $this->aMenuItems[] = [
                'name' => $aTool['name'],
                'icon' => $aTool['icon'],
                'link' => sprintf($this->sUrl, $this->sModule, $aTool['name']),
                'title' => $aTool['title'],
                'selected' => $aTool['name'] == $this->sPage
            ];
        }

        $oMenu = new BxTemplStudioMenu(['template' => 'menu_main_dev.html', 'menu_items' => $this->aMenuItems], $this->oModule->_oTemplate);

        $sActions = $this->bPageMenuTitle ? $this->getPageCaptionActions() : '';

        return $this->oModule->_oTemplate->parseHtmlByName('page_menu.html', [
            'bx_if:show_title' => [
                'condition' => (bool)$sActions,
                'content' => [
                    'actions_onclick' => $sActions,
                    'actions_icon' => $oTemplate->getIconUrl('mi-cog.svg'),
                ]
            ],
            'menu' => $oMenu->getCode()
        ]);
    }

    private function canCloneModule(): bool
    {
        if (!getLoggedId() || !isAdmin() || !$this->oModule->_oConfig->isEnabled()) {
            return false;
        }
        $roles = BxDolStudioRolesUtils::getInstance();
        return $roles->isPageAllowed($this->sModule) && $roles->isActionAllowed(BX_SRA_MANAGE_APPS);
    }

    protected function getCloneModule()
    {
        $this->oModule->_oTemplate->addStudioInjection('injection_body_style', 'text', ' bx-dev-page-body-single');
        if (!$this->canCloneModule()) {
            return MsgBox(_t('_Access denied'));
        }

        bx_import('CloneArchive', $this->aModule);
        bx_import('ModuleClone', $this->aModule);
        $modules = BxDolModuleQuery::getInstance()->getModules();
        $source = is_string($_POST['clone_source'] ?? null) ? $_POST['clone_source'] : '';
        $error = '';
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            if (!self::isWriteRequest()) {
                return MsgBox(_t('_sys_txt_form_submission_error_csrf_expired'));
            }

            $target = is_string($_POST['clone_target'] ?? null) ? $_POST['clone_target'] : '';
            try {
                $bytes = BxDevCloneArchive::build($source, $target, $modules);
                header('Cache-Control: private, no-store');
                header('X-Content-Type-Options: nosniff');
                header('Content-Type: application/zip');
                header('Content-Disposition: attachment; filename="' . $target . '.zip"');
                echo $bytes;
                exit;
            } catch (DomainException $e) {
                $error = _t('_bx_dev_clone_name_error');
            } catch (InvalidArgumentException | BxDevCloneException $e) {
                $error = _t('_bx_dev_clone_error');
            }
        }

        return $this->cloneForm($modules, $source, $error);
    }

    private function cloneForm(array $modules, string $source, string $error): array|string
    {
        $sources = BxDevCloneArchive::sources($modules);
        if (!$sources) {
            return MsgBox(_t('_bx_dev_clone_empty'));
        }

        $form = new BxTemplStudioFormView([
            'form_attrs' => [
                'id' => 'bx-dev-clone-module', 'method' => 'post',
                'action' => sprintf($this->sUrl, $this->sModule, BX_DEV_TOOLS_CLONE_MODULE)
            ],
            'inputs' => [
                'clone_source' => [
                    'type' => 'select', 'name' => 'clone_source', 'caption' => _t('_bx_dev_clone_source'),
                    'values' => $sources, 'value' => isset($sources[$source]) ? $source : array_key_first($sources)
                ],
                'clone_target' => [
                    'type' => 'text', 'name' => 'clone_target', 'caption' => _t('_bx_dev_clone_target'),
                    'attrs' => ['maxlength' => 20, 'required' => 'required', 'pattern' => '[a-z][a-z0-9]{1,18}s'],
                    'info' => _t('_bx_dev_clone_help')
                ],
                'download' => ['type' => 'submit', 'name' => 'download', 'value' => _t('_bx_dev_clone_download')]
            ]
        ]);
        return [
            'caption' => '_bx_dev_clone_title',
            'content' => $this->oModule->_oTemplate->parseHtmlByName('clone_module.html', [
                'message' => $error ? MsgBox($error) : '',
                'form' => $form->getCode()
            ])
        ];
    }


    protected function getSettings()
    {
        $oOptions = new BxTemplStudioOptions('system', 'hidden');
        $oOptions->enableManage(true);

        if(($mixedResult = $oOptions->checkAction()) !== false) {
            echoJson($mixedResult);
            exit;
        }

        $this->aPageCss = array_merge($this->aPageCss, $oOptions->getCss());
        $this->aPageJs = array_merge($this->aPageJs, $oOptions->getJs());
        return $this->oModule->_oTemplate->displayPageSettings($this->sPage, $oOptions);
    }

    protected function getForms()
    {
        $sPage = bx_get('form_page');
        $sPage = $sPage !== false ? bx_process_input($sPage) : '';

        bx_import('Forms', $this->aModule);
        $oContent = new BxDevForms(array(
            'page' => $sPage,
            'url' => sprintf($this->sUrl, $this->sModule, BX_DEV_TOOLS_FORMS),
        ));

        if(($mixedResult = $oContent->checkAction()) !== false) {
            echoJson($mixedResult);
            exit;
        }

        return $this->oModule->_oTemplate->displayPageContent($this->sPage, $oContent);
    }

    protected function getNavigation()
    {
        $sPage = bx_get('nav_page');
        $sPage = $sPage !== false ? bx_process_input($sPage) : '';

        bx_import('Navigation', $this->aModule);
        $oContent = new BxDevNavigation(array(
            'page' => $sPage,
            'url' => sprintf($this->sUrl, $this->sModule, BX_DEV_TOOLS_NAVIGATION),
        ));

        if(($mixedResult = $oContent->checkAction()) !== false) {
            echoJson($mixedResult);
            exit;
        }

        return $this->oModule->_oTemplate->displayPageContent($this->sPage, $oContent);
    }

    protected function getPages()
    {
        $sType = bx_get('bp_type');
        $sType = $sType !== false ? bx_process_input($sType) : '';

        $sPage = bx_get('bp_page');
        $sPage = $sPage !== false ? bx_process_input($sPage) : '';

        bx_import('BuilderPage', $this->aModule);
        $oContent = new BxDevBuilderPage(array(
            'type' => $sType,
            'page' => $sPage,
            'url' => sprintf($this->sUrl, $this->sModule, BX_DEV_TOOLS_PAGES),
        ));

        if(($mixedResult = $oContent->checkAction()) !== false) {
            echoJson($mixedResult);
            exit;
        }

        return $this->oModule->_oTemplate->displayPageContent($this->sPage, $oContent);
    }

    protected function getPolyglot()
    {
        $sType = bx_get('pgt_type');
        $sType = $sType !== false ? bx_process_input($sType) : '';

        $sPage = bx_get('pgt_page');
        $sPage = $sPage !== false ? bx_process_input($sPage) : 'manager';

        bx_import('Polyglot', $this->aModule);
        $oContent = new BxDevPolyglot(array(
            'page' => $sPage,
            'url' => sprintf($this->sUrl, $this->sModule, BX_DEV_TOOLS_POLYGLOT),
        ));

        if(($mixedResult = $oContent->checkAction()) !== false) {
            echoJson($mixedResult);
            exit;
        }

        return $this->oModule->_oTemplate->displayPageContent($this->sPage, $oContent);
    }

    protected function getPermissions()
    {
        $sPage = bx_get('prm_page');
        $sPage = $sPage !== false ? bx_process_input($sPage) : '';

        bx_import('Permissions', $this->aModule);
        $oContent = new BxDevPermissions(array(
            'page' => $sPage,
            'url' => sprintf($this->sUrl, $this->sModule, BX_DEV_TOOLS_PERMISSIONS),
        ));

        if(($mixedResult = $oContent->checkAction()) !== false) {
            echoJson($mixedResult);
            exit;
        }

        return $this->oModule->_oTemplate->displayPageContent($this->sPage, $oContent);
    }
}

/** @} */
