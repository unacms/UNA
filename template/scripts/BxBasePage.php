<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 * @{
 */

require_once(BX_DIRECTORY_PATH_INC . 'design.inc.php');

/**
 * Page representation.
 * @see BxDolPage
 */
class BxBasePage extends BxDolPage
{
    protected $_oTemplate;

    protected $_sStorage; //--- Storage object for page's images like custom cover, HTML block attachments, etc.
    protected $_oPageCacheObject = null;
    protected $_oBlockCacheObject = null;
    
    protected $_sJsClassName = '';
    protected $_sJsObjectName = '';
    protected $_aHtmlIds = [];

    protected $_bStickyColumns = false;

    /** A block's title already stands as the page's heading (_setBlockTitleAsHeading). */
    protected $_bHeadingBlock = false;

    protected $_bSubPage = false;

    private const WEB_API_SCREENS = ['phone', 'tablet', 'desktop'];
    private $_sWebScreen = '';
    private $_aReloadOn = [];
    private $_aDeferredBlocks = [];
    private $_bDeferredOnly = false;

    protected $_aMetaImages = []; //--- Size and twitter card of page meta images by url, @see _getMetaImage

    public function __construct ($aObject, $oTemplate)
    {
        parent::__construct ($aObject);

        if ($oTemplate)
            $this->_oTemplate = $oTemplate;
        else
            $this->_oTemplate = BxDolTemplate::getInstance();

        $this->_sStorage = 'sys_images';
        
        $this->_sJsClassName = 'BxDolPage';
        $this->_sJsObjectName = 'oBxDolPage';
        
        $this->_bStickyColumns = isset($this->_aObject['sticky_columns']) && $this->_aObject['sticky_columns'] == 1;

        $sHtmlId = str_replace(array('_' , ' '), array('-', '-'), $this->_sObject);
        $this->_aHtmlIds = array(
            'help_popup' => $sHtmlId . '-help-popup-',
        );
        $this->addMarkers(array('site_title' => getParam('site_title')));
        if (isLogged() && $oProfile = BxDolProfile::getInstance()) {
            $this->addMarkers([
                'logged_profile_id' => $oProfile->id(),
                'logged_profile_cid' => $oProfile->getContentId(),
                'logged_account_id' => $oProfile->getAccountId(),
                'logged_profile_module' => $oProfile->getModule(),
                'logged_display_name' => $oProfile->getDisplayName(),
                'logged_profile_url' => $oProfile->getUrl(),
            ]);
        }
        if (isset($GLOBALS['bxReplaceableMarkersPages'])) {
            $this->addMarkers($GLOBALS['bxReplaceableMarkersPages']);
        }
    }

    public function performActionGetHelp ()
    {
        $iBlockId = (int)bx_get('block_id');
        if(empty($iBlockId))
            return;

        $aBlock = $this->_oQuery->getPageBlock($iBlockId);
        if(empty($aBlock) || !is_array($aBlock) || empty($aBlock['help']))
            return;

        echo $this->_oTemplate->parseHtmlByName('designbox_help_popup.html', array(
            'content' => _t($aBlock['help'])
        ));
    }
    
    public function performActionGetShare ()
    {
        $aEmbedData = BxDolPage::getEmbedData(bx_get('url'));
        if(!isset($aEmbedData['url'])) 
            return; 

        $sMenu = '';
        if(getParam('sys_a2a_enable') != 'on') {
            if(($oMenu = BxDolMenu::getObjectInstance('sys_social_sharing')) !== false) {
                $oMenu->addMarkers([
                    'url' => $aEmbedData['url'],
                    'img_url_encoded' => '',
                    'title_encoded' => ''
                ]);
                // in the popup each service is a row with its mark and name, as in other popup menus
                $oMenu->setTemplateById(6); // menu_vertical.html
                $sMenu = $oMenu->getCode();
            }
        }
        else
            $sMenu = getParam('sys_a2a_code');

        echo PopupBox('sys_share_popup', _t('_sys_txt_share_popup_header'), $this->_oTemplate->parseHtmlByName('designbox_share_popup.html', [
            'url' => bx_process_output($aEmbedData['url']),
            'menu' => $sMenu,
            'code' => htmlspecialchars($aEmbedData['html']),
        ]), true);
    }
    
    public function performActionEmbed ()
    {
        $aCover = $this->getPageCoverImage();
        $sTitle = $this->_getPageTitle();
        $this->_oTemplate->getEmbed($this->_oTemplate->parseHtmlByName('embed_card.html', [
            'title' => $sTitle,
            'url' => BxDolPermalinks::getInstance()->permalink($this->_aObject['url']),
            'bx_if:thumb' => [
                'condition' => $this->isPageCover() && count($aCover) > 0,
                'content' => [
                    'title' => $sTitle,
                    'url' => BxDolPermalinks::getInstance()->permalink($this->_aObject['url']),
                    'background' => BxDolCover::getInstance(BxDolTemplate::getInstance())->getCoverImageUrl($aCover)
                ],
            ],
            'bx_if:no_thumb' => [
                'condition' => count($aCover) == 0 || !$this->isPageCover(),
                'content' => [
                    'title' => $sTitle,
                    'url' => BxDolPermalinks::getInstance()->permalink($this->_aObject['url']),
                ]
            ]
        ]
        ));
    }

    public function performActionCreativeSave()
    {
        if(!$this->isAllowedCreativeManage())
            return echoJson(['code' => 1]);

        $iId = 0;
        $sContent = '';
        if(($iId = bx_get('b')) === false || ($sContent = bx_get('c')) === false)
            return echoJson(['code' => 2]);

        $iId = bx_process_input($iId, BX_DATA_INT);
        $sContent = bx_process_input($sContent, BX_DATA_HTML);
        if(!$this->_oQuery->setPageBlockContent($iId, $sContent))
            return echoJson(['code' => 3]);

        return echoJson(['code' => 0]);
    }

    public function isAllowedCreativeManage()
    {
        return isAdmin();
    }

    /**
     * In place editing of a text, HTML or raw block on the site: GET gives the block's edit form, its POST saves
     * the block and answers {code: 0}. Only for the operator who may (BxDolPage::isInplaceEditAllowed).
     */
    public function performActionInplaceEdit()
    {
        if(!self::isInplaceEditAllowed()) {
            echoJson(['code' => 1, 'msg' => _t('_sys_page_inplace_edit_err_not_allowed')]);
            return;
        }

        $aBlock = $this->getInplaceEditBlock((int)bx_get('b'));
        if(!$aBlock) {
            echoJson(['code' => 2, 'msg' => _t('_sys_page_inplace_edit_err_not_found')]);
            return;
        }

        // A text block is edited in one language at a time: `l` when the form is asked for, `language` when it is sent.
        $iLangId = 0;
        if($aBlock['type'] == 'lang') {
            $iLangId = (int)(bx_get('language') !== false ? bx_get('language') : bx_get('l'));
            if(!isset($this->_getInplaceTextLanguages()[$iLangId]))
                $iLangId = 0;
        }

        $oForm = $this->_getInplaceEditForm($aBlock, false, $iLangId);
        $oForm->initChecker();
        if($oForm->isSubmittedAndValid()) {
            if(!$this->saveInplaceEdit($aBlock, (string)$oForm->getCleanValue('content'), $iLangId)) {
                echoJson(['code' => 3, 'msg' => _t('_sys_page_inplace_edit_err_save')]);
                return;
            }

            echoJson(['code' => 0, 'block_id' => (int)$aBlock['id']]);
            return;
        }

        header('Content-type: text/html; charset=utf-8');
        echo $this->_oTemplate->parseHtmlByName('page_inplace_edit_form.html', [
            'block_id' => (int)$aBlock['id'],
            'js_object' => $this->_getInplaceEditJsObject(),
            'form' => $oForm->getCode(true),
        ]);
    }

    /**
     * In place editing of a caption on the site: the page's heading, a block's title, a menu item's title or a form
     * field's caption, all of them language strings. GET gives the edit form in a popup; its POST saves the text and
     * answers {code: 0, text, everywhere}. The target is `t` with `i`: the page, a block of this page and its id, a
     * menu item and its name (`n` is its menu, `f` its title or its description, `info`), a form field and its id.
     * The form has the text in every language of the site.
     */
    public function performActionInplaceText()
    {
        if(!self::isInplaceEditAllowed()) {
            echoJson(['code' => 1, 'msg' => _t('_sys_page_inplace_edit_err_not_allowed')]);
            return;
        }

        $aTarget = $this->getInplaceTextTarget((string)bx_get('t'), (string)bx_get('i'), (string)bx_get('n'), (string)bx_get('f'));
        if(!$aTarget) {
            echoJson(['code' => 2, 'msg' => _t('_sys_page_inplace_edit_err_not_found')]);
            return;
        }

        $oForm = $this->_getInplaceTextForm($aTarget);
        $oForm->initChecker();
        if($oForm->isSubmittedAndValid()) {
            $bEverywhere = $aTarget['uses'] > 1 && (int)$oForm->getCleanValue('everywhere') == 1;

            $aTexts = [];
            foreach(array_keys($this->_getInplaceTextLanguages()) as $iLangId)
                $aTexts[$iLangId] = (string)$oForm->getCleanValue('text_' . $iLangId);

            $sText = $this->saveInplaceText($aTarget, $aTexts, $bEverywhere);
            if($sText === false) {
                echoJson(['code' => 3, 'msg' => _t('_sys_page_inplace_edit_err_save')]);
                return;
            }

            echoJson(['code' => 0, 'text' => $sText, 'everywhere' => $bEverywhere]);
            return;
        }

        header('Content-type: text/html; charset=utf-8');
        echo BxTemplFunctions::getInstance()->popupBox('bx-page-inplace-text-popup', _t('_sys_page_inplace_edit_text'), $this->_oTemplate->parseHtmlByName('page_inplace_text_form.html', [
            'js_object' => $this->_getInplaceEditJsObject(),
            'form' => $oForm->getCode(true),
        ]));
    }

    /**
     * In place reordering on the site, a POST with the CSRF token (`csrf_token`): `t` is what is moved, block (the
     * page's blocks, `cells`: cell number => block ids as the cell shows them now), menu (`n` the menu object,
     * `items`: item names) or form (`d` the form's display, `items`: field ids). Answers {code: 0}.
     */
    public function performActionInplaceOrder()
    {
        $aResult = ['code' => 0];
        if(!self::isInplaceEditAllowed()) {
            $aResult = ['code' => 1, 'msg' => _t('_sys_page_inplace_edit_err_not_allowed')];
        }
        else if(!self::isInplaceWriteRequest()) {
            $aResult = ['code' => 4, 'msg' => _t('_sys_txt_form_submission_error_csrf_expired')];
        }
        else {
            $mItems = bx_get('items');
            $aItems = is_array($mItems) ? array_values($mItems) : [];
            switch((string)bx_get('t')) {
                case 'block':
                    $mCells = bx_get('cells');
                    $bResult = $this->saveInplaceBlocksOrder(is_array($mCells) ? $mCells : []);
                    break;

                case 'menu':
                    $bResult = $this->saveInplaceMenuOrder((string)bx_get('n'), $aItems);
                    break;

                case 'form':
                    $bResult = $this->saveInplaceFormOrder((string)bx_get('d'), $aItems);
                    break;

                default:
                    $bResult = false;
            }

            if(!$bResult)
                $aResult = ['code' => 3, 'msg' => _t('_sys_page_inplace_edit_err_save')];
        }

        echoJson($aResult);
    }

    /**
     * Studio's own Edit window for what the edit mode points at, with all its settings. `t` is what it is
     * (BxDolPage::INPLACE_STUDIO_KINDS): menu_item (`n` its menu, `i` its name), menu (`n`), field (`d` its form's
     * display, `i` its id), form (`d` one of its displays) or block (`i` its id).
     * Answers {code: 0, id, js: scripts the window needs, css} with, for a grid's window, o: the Studio grid,
     * query_append: what the grid's actions need and objects: Studio's script objects its fields call; the page
     * then asks the grid (grid.php) for its Edit window, as Studio does. For a block, builder: Studio's page builder
     * the page asks for the block's window, as Studio does.
     */
    public function performActionInplaceStudio()
    {
        $sKind = (string)bx_get('t');
        if(!self::isInplaceEditAllowed() || !self::isInplaceStudioAllowed($sKind)) {
            echoJson(['code' => 1, 'msg' => _t('_sys_page_inplace_edit_err_not_allowed')]);
            return;
        }

        $sId = (string)bx_get('i');
        $aResult = false;
        switch($sKind) {
            case 'menu_item':
                $aResult = $this->getInplaceStudioMenuItem((string)bx_get('n'), $sId);
                break;
            case 'menu':
                $aResult = $this->getInplaceStudioMenu((string)bx_get('n'));
                break;
            case 'field':
                $aResult = $this->getInplaceStudioField((string)bx_get('d'), (int)$sId);
                break;
            case 'form':
                $aResult = $this->getInplaceStudioForm((string)bx_get('d'));
                break;
            case 'block':
                $aResult = $this->getInplaceStudioBlock((int)$sId);
                break;
        }

        if(!$aResult) {
            echoJson(['code' => 2, 'msg' => _t('_sys_page_inplace_edit_err_not_found')]);
            return;
        }

        echoJson(array_merge(['code' => 0, 'js' => [], 'css' => []], $aResult));
    }

    /**
     * The menu's item as Studio's grid of menu items edits it.
     * @param string $sMenu menu object
     * @param string $sName item name
     * @return array|false ['o', 'id', 'query_append', 'js', 'objects']
     */
    public function getInplaceStudioMenuItem($sMenu, $sName)
    {
        $aMenu = $sMenu !== '' ? BxDolMenuQuery::getMenuObject($sMenu) : false;
        if(empty($aMenu['set_name']) || $sName === '')
            return false;

        $aItem = BxDolMenuQuery::getMenuItemByName($aMenu['set_name'], $sName);
        if(!$aItem)
            return false;

        // The window's fields call Studio's script of menu items (a submenu shown in a popup, say).
        return $this->_getInplaceStudioGrid('menu_item', $aItem['id'], ['module' => $aItem['module'], 'set' => $aMenu['set_name']], 'navigation_items.js', 'BxDolStudioNavigationItems', BX_DOL_URL_STUDIO . 'builder_menu.php?page=items');
    }

    /**
     * The menu as Studio's grid of menus edits it.
     * @param string $sMenu menu object
     * @return array|false
     */
    public function getInplaceStudioMenu($sMenu)
    {
        $aMenu = $sMenu !== '' ? BxDolMenuQuery::getMenuObject($sMenu) : false;
        if(empty($aMenu['id']))
            return false;

        return $this->_getInplaceStudioGrid('menu', (int)$aMenu['id'], [], 'navigation_menus.js', 'BxDolStudioNavigationMenus', BX_DOL_URL_STUDIO . 'builder_menu.php?page=menus');
    }

    /**
     * The form's field as Studio's grid of fields edits it: in the display it is shown in.
     * @param string $sDisplay display name
     * @param int $iInputId the field's id (sys_form_inputs)
     * @return array|false
     */
    public function getInplaceStudioField($sDisplay, $iInputId)
    {
        $aField = $sDisplay !== '' && $iInputId ? BxDolFormQuery::getDisplayInputForStudio($sDisplay, $iInputId) : false;
        if(!$aField)
            return false;

        return $this->_getInplaceStudioGrid('field', $aField['di_id'], ['module' => $aField['module'], 'object' => $aField['object'], 'display' => $sDisplay], 'forms_fields.js', 'BxDolStudioFormsFields', BX_DOL_URL_STUDIO . 'builder_forms.php?page=fields');
    }

    /**
     * The form as Studio's grid of forms edits it.
     * @param string $sDisplay one of its displays
     * @return array|false
     */
    public function getInplaceStudioForm($sDisplay)
    {
        $aForm = $sDisplay !== '' ? BxDolFormQuery::getFormByDisplay($sDisplay) : false;
        if(!$aForm)
            return false;

        return $this->_getInplaceStudioGrid('form', $aForm['id'], [], 'forms_forms.js', 'BxDolStudioFormsForms', BX_DOL_URL_STUDIO . 'builder_forms.php?page=forms');
    }

    /**
     * The block as Studio's page builder edits it, on the builder's page of the block's page.
     * @param int $iBlockId block id
     * @return array|false ['id', 'builder', 'js', 'css']
     */
    public function getInplaceStudioBlock($iBlockId)
    {
        $aBlock = $iBlockId ? $this->_oQuery->getBlockById($iBlockId) : false;
        if(empty($aBlock) || !is_array($aBlock) || (int)$aBlock['cell_id'] <= 0)
            return false;

        // Its constants come with the class.
        $oBuilder = new BxTemplStudioBuilderPage('', $aBlock['object']);
        $oStudio = BxDolStudioTemplate::getInstance();

        $aJs = [
            ['u' => BX_DOL_URL_PLUGINS_PUBLIC . 'codemirror/codemirror.min.js', 'g' => 'CodeMirror'],
            ['u' => $oStudio->getJsUrlWithRevision('builder_page.js'), 'g' => 'BxDolStudioBuilderPage'],
        ];
        $aCss = [BX_DOL_URL_PLUGINS_PUBLIC . 'codemirror/codemirror.css'];

        // A creative block is edited in its visual builder.
        if($aBlock['type'] == BX_DOL_STUDIO_BP_BLOCK_CREATIVE) {
            $aCss[] = BX_DOL_URL_PLUGINS_PUBLIC . 'grapesjs/grapes.min.css';
            foreach(['grapes.min.js', 'grapesjs-blocks-basic.js', 'grapesjs-style-bg.js', 'grapesjs-preset-webpage.min.js'] as $sFile)
                $aJs[] = ['u' => BX_DOL_URL_PLUGINS_PUBLIC . 'grapesjs/' . $sFile, 'g' => ''];
        }

        return [
            'id' => (int)$aBlock['id'],
            'builder' => [
                'object' => $oBuilder->getPageJsObject(),
                'url' => BX_DOL_URL_STUDIO . 'builder_page.php',
                'type' => BX_DOL_STUDIO_BP_TYPE_DEFAULT,
                'page' => $aBlock['object'],
                'html_ids' => $oBuilder->getHtmlIds(),
                'lang' => ['_adm_bp_wrn_page_block_delete' => _t('_adm_bp_wrn_page_block_delete')],
            ],
            'js' => $aJs,
            'css' => $aCss,
        ];
    }

    /**
     * What the page needs to open a Studio grid's Edit window: the grid, the row, what its actions need, and Studio's
     * script whose object the window's fields call, made as Studio's page makes it.
     */
    protected function _getInplaceStudioGrid($sKind, $iId, $aQueryAppend, $sJsFile, $sJsClass, $sPageUrl)
    {
        $sObject = self::INPLACE_STUDIO_KINDS[$sKind];
        $oStudio = BxDolStudioTemplate::getInstance();

        return [
            'o' => $sObject,
            'id' => (int)$iId,
            'query_append' => (object)$aQueryAppend,
            'js' => [['u' => $oStudio->getJsUrlWithRevision($sJsFile), 'g' => $sJsClass]],
            'objects' => [[
                'name' => 'o' . $sJsClass,
                'class' => $sJsClass,
                'options' => ['sActionUrl' => BX_DOL_URL_ROOT . 'grid.php', 'sPageUrl' => $sPageUrl, 'sObjNameGrid' => $sObject],
            ]],
        ];
    }

    /**
     * Studio's own Edit window for what the apps' edit mode points at, as an API form, or the result of saving it.
     * Studio's grid (or its page builder, for a block) makes the window as it does in Studio, and its form is taken
     * instead of shown (BxBaseStudioFormView::startCapture), so the apps get every setting Studio has.
     * @param string $sKind menu_item, menu, field, form or block
     * @param array $aTarget n (menu), i (item name, field id or block id), d (form display)
     * @param array|null $aValues the form's values to save, null to get the form
     * @return array {code: 0, title, form} for the form (also when the values were not valid: with its errors),
     *      {code: 0, saved: true} once saved, else {code, msg}
     */
    public function getInplaceStudioFormAPI($sKind, $aTarget, $aValues = null)
    {
        if(!self::isInplaceEditAllowed() || !self::isInplaceStudioAllowed($sKind))
            return ['code' => 1, 'msg' => _t('_sys_page_inplace_edit_err_not_allowed')];

        $sId = isset($aTarget['i']) ? (string)$aTarget['i'] : '';
        $sMenu = isset($aTarget['n']) ? (string)$aTarget['n'] : '';
        $sDisplay = isset($aTarget['d']) ? (string)$aTarget['d'] : '';

        $aStudio = false;
        switch($sKind) {
            case 'menu_item':
                $aStudio = $this->getInplaceStudioMenuItem($sMenu, $sId);
                break;
            case 'menu':
                $aStudio = $this->getInplaceStudioMenu($sMenu);
                break;
            case 'field':
                $aStudio = $this->getInplaceStudioField($sDisplay, (int)$sId);
                break;
            case 'form':
                $aStudio = $this->getInplaceStudioForm($sDisplay);
                break;
            case 'block':
                $aStudio = $this->getInplaceStudioBlock((int)$sId);
                break;
        }

        $aErrorNotFound = ['code' => 2, 'msg' => _t('_sys_page_inplace_edit_err_not_found')];
        if(!$aStudio)
            return $aErrorNotFound;

        // The window as it is now: its form, with the values it has.
        list($oForm, $sTitle) = $this->_runInplaceStudio($aStudio, null);
        if(!$oForm)
            return $aErrorNotFound;

        if($aValues === null)
            return ['code' => 0, 'title' => $sTitle, 'form' => $this->_getInplaceStudioFormCodeAPI($oForm, $sKind)];

        list($oForm, $sTitle, $mixedResult) = $this->_runInplaceStudio($aStudio, $this->_getInplaceStudioSubmitted($oForm, $aValues));
        if($mixedResult === true)
            return ['code' => 0, 'saved' => true];

        // Not valid: the window again, with its errors.
        if($oForm)
            return ['code' => 0, 'title' => $sTitle, 'form' => $this->_getInplaceStudioFormCodeAPI($oForm, $sKind)];

        return ['code' => 3, 'msg' => is_string($mixedResult) && $mixedResult !== '' ? $mixedResult : _t('_sys_page_inplace_edit_err_save')];
    }

    /**
     * Run Studio's Edit action for the window, as grid.php or Studio's page builder does, with the values posted (or
     * none, to get the window), and take its form instead of its code.
     * @param array $aStudio the window (getInplaceStudio*)
     * @param array|null $aPost the values the form is posted with
     * @return array [the form shown or null, the window's title, true when saved or the error's text]
     */
    protected function _runInplaceStudio($aStudio, $aPost)
    {
        $aGlobals = [$_GET, $_POST, $_REQUEST, $_SERVER['REQUEST_METHOD'] ?? null];

        $bBuilder = isset($aStudio['builder']);
        $aGet = $bBuilder
            ? ['bp_action' => 'block_edit', 'id' => (int)$aStudio['id'], 'bp_page' => $aStudio['builder']['page']]
            : array_merge((array)$aStudio['query_append'], ['o' => $aStudio['o'], 'a' => 'edit', 'ids' => [(int)$aStudio['id']]]);

        $_GET = $aGet;
        $_POST = $aPost !== null ? $aPost : [];
        $_REQUEST = array_merge($_GET, $_POST);
        $_SERVER['REQUEST_METHOD'] = $aPost !== null ? 'POST' : 'GET';

        $mixedResult = null;
        $sOutput = '';
        BxTemplStudioFormView::startCapture();
        ob_start();
        try {
            if($bBuilder) {
                $oBuilder = new BxTemplStudioBuilderPage('', $aStudio['builder']['page']);
                $mixedResult = BxDolAdminLog::runStudioAction($oBuilder, function () use ($oBuilder) {
                    return $oBuilder->checkAction();
                });
            }
            else {
                // A new grid each time: it reads the request when it is made.
                unset($GLOBALS['bxDolClasses']['BxDolGrid!' . $aStudio['o']]);
                $oGrid = BxDolGrid::getObjectInstance($aStudio['o'], BxDolStudioTemplate::getInstance());
                if($oGrid) {
                    if(method_exists($oGrid, 'init'))
                        $oGrid->init();

                    BxDolAdminLog::runGrid($oGrid, 'edit', true, function () use ($oGrid) {
                        $oGrid->performActionEdit();
                    });
                }
            }
        }
        finally {
            $sOutput = ob_get_clean();
            $oForm = BxTemplStudioFormView::stopCapture();

            list($_GET, $_POST, $_REQUEST, $sMethod) = $aGlobals;
            if($sMethod !== null)
                $_SERVER['REQUEST_METHOD'] = $sMethod;
            else
                unset($_SERVER['REQUEST_METHOD']);
        }

        // A grid answers in JSON, the page builder with an array.
        if(!$bBuilder)
            $mixedResult = json_decode((string)$sOutput, true);

        $bSaved = is_array($mixedResult) && (isset($mixedResult['grid']) || isset($mixedResult['eval']));
        $mixedError = is_array($mixedResult) && isset($mixedResult['msg']) ? strip_tags((string)$mixedResult['msg']) : '';

        $sTitle = '';
        if(is_array($mixedResult) && isset($mixedResult['popup'])) {
            $sPopup = is_array($mixedResult['popup']) ? (string)($mixedResult['popup']['html'] ?? '') : (string)$mixedResult['popup'];
            // The window's title is its heading (popup_box.html).
            if(preg_match('/<h2[^>]*>(.*?)<\/h2>/su', $sPopup, $aMatch))
                $sTitle = trim(html_entity_decode(strip_tags($aMatch[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        return [$bSaved ? null : $oForm, $sTitle, $bSaved ? true : $mixedError];
    }

    /**
     * The values to post a Studio form with: those the apps sent, and for each field they did not send (one the
     * window has and the apps don't show: a file, a translation's key) its value as it is now, so nothing is lost.
     * @param BxBaseStudioFormView $oForm the form as it is now
     * @param array $aValues the values the apps sent
     * @return array
     */
    protected function _getInplaceStudioSubmitted($oForm, $aValues)
    {
        $aResult = [];
        foreach($this->_getInplaceStudioInputs($oForm->aInputs) as $sName => $aInput) {
            $sType = isset($aInput['type']) ? $aInput['type'] : '';
            if(in_array($sType, ['submit', 'reset', 'button', 'value', 'custom', 'file', 'block_header', 'block_end']))
                continue;

            $bSent = array_key_exists($sName, $aValues);

            // A switcher is on when it is sent at all.
            if(in_array($sType, ['switcher', 'checkbox'])) {
                $bOn = $bSent ? !in_array($aValues[$sName], [false, 0, '0', '', null, 'false'], true) : !empty($aInput['checked']);
                if($bOn)
                    $aResult[$sName] = isset($aInput['value']) ? $aInput['value'] : 1;

                continue;
            }

            if(in_array($sType, ['text_translatable', 'textarea_translatable'])) {
                // The key stays, the texts come per language. A language the apps didn't send keeps its text: Studio
                // checks every language (BxDolStudioForm::checkLengthTranslatable).
                $sValue = isset($aInput['value']) ? (string)$aInput['value'] : '';
                $aResult[$sName] = $sValue;

                $oLanguage = BxDolStudioLanguagesUtils::getInstance();
                $aStrings = $sValue !== '' ? $oLanguage->getLanguageString($sValue) : [];
                foreach($oLanguage->getLanguagesInfo() as $aLanguage) {
                    $sLangName = $sName . '-' . $aLanguage['name'];
                    if(array_key_exists($sLangName, $aValues) && !is_array($aValues[$sLangName]))
                        $aResult[$sLangName] = (string)$aValues[$sLangName];
                    else if(isset($aStrings[$aLanguage['id']]['string']))
                        $aResult[$sLangName] = (string)$aStrings[$aLanguage['id']]['string'];
                    else if(is_array($aStrings) && empty($aStrings))
                        $aResult[$sLangName] = $sValue; // a text, not a key: the same in every language
                }

                continue;
            }

            if($bSent)
                $aResult[$sName] = $aValues[$sName];
            else if(isset($aInput['value']))
                $aResult[$sName] = $aInput['value'];
        }

        // The request itself is the operator's: never a token they send.
        unset($aResult['csrf_token']);
        if(($sToken = BxDolForm::getCsrfToken()) !== false)
            $aResult['csrf_token'] = $sToken;

        $sSubmit = isset($oForm->aParams['db']['submit_name']) ? $oForm->aParams['db']['submit_name'] : 'do_submit';
        $aResult[is_array($sSubmit) ? reset($sSubmit) : $sSubmit] = 1;

        return $aResult;
    }

    /**
     * A form's inputs by name, those in sets of inputs too.
     */
    protected function _getInplaceStudioInputs($aInputs)
    {
        $aResult = [];
        foreach($aInputs as $sKey => $aInput) {
            if(!is_array($aInput))
                continue;

            if(isset($aInput['type']) && $aInput['type'] == 'input_set') {
                $aResult = array_merge($aResult, $this->_getInplaceStudioInputs(array_filter($aInput, 'is_numeric', ARRAY_FILTER_USE_KEY)));
                continue;
            }

            if(!empty($aInput['name']))
                $aResult[$aInput['name']] = $aInput;
        }

        return $aResult;
    }

    /**
     * A Studio form for the apps: its API code, with what the apps can't show left out (Studio's own controls in HTML,
     * file fields, buttons that run Studio's scripts) and the texts of its translated fields in every language.
     * A field's type stays as it is: changing it changes the window, which the apps don't redraw.
     * @param BxBaseStudioFormView $oForm
     * @param string $sKind what the window is for
     * @return array
     */
    protected function _getInplaceStudioFormCodeAPI($oForm, $sKind)
    {
        // A field's type is changed in Studio only (its window shows it as type_display).
        if($sKind == 'field')
            foreach(['type', 'type_display'] as $sName)
                if(isset($oForm->aInputs[$sName]))
                    $oForm->aInputs[$sName] = array_merge($oForm->aInputs[$sName], ['type' => 'hidden', 'attrs' => []]);

        // The apps' form, whatever request Studio's window was made in.
        $oForm->setApiMode(true);
        $aForm = $oForm->getCodeAPI();
        if(empty($aForm['inputs']) || !is_array($aForm['inputs']))
            return $aForm;

        $oLanguage = BxDolStudioLanguagesUtils::getInstance();
        $aLanguages = $oLanguage->getLanguagesInfo();

        foreach($aForm['inputs'] as $sKey => $aInput) {
            $sType = isset($aInput['type']) ? $aInput['type'] : '';
            if(in_array($sType, ['custom', 'file'])) {
                unset($aForm['inputs'][$sKey]);
                continue;
            }

            if($sType == 'input_set') {
                foreach($aInput as $mixedKey => $aSetInput)
                    if(is_numeric($mixedKey) && is_array($aSetInput) && in_array($aSetInput['type'] ?? '', ['reset', 'button']))
                        unset($aForm['inputs'][$sKey][$mixedKey]);

                continue;
            }

            if(in_array($sType, ['text_translatable', 'textarea_translatable'])) {
                $aStrings = !empty($aInput['value']) ? $oLanguage->getLanguageString($aInput['value']) : [];

                $aValues = [];
                foreach($aLanguages as $aLanguage) {
                    $sValue = isset($aStrings[$aLanguage['id']]['string']) ? $aStrings[$aLanguage['id']]['string'] : '';
                    if($sValue === '' && isset($aInput['values'][$aLanguage['name']]))
                        $sValue = $aInput['values'][$aLanguage['name']];

                    $aValues[$aLanguage['name']] = (string)$sValue;
                }

                $aForm['inputs'][$sKey]['type'] = 'text_translatable';
                $aForm['inputs'][$sKey]['values'] = $aValues;
            }

            // Studio says '0' for a field that isn't required: the apps read any string as true.
            if(isset($aInput['required']))
                $aForm['inputs'][$sKey]['required'] = !empty($aInput['required']);

            // Studio's scripts aren't on the apps' pages.
            if(isset($aInput['attrs']) && is_array($aInput['attrs']))
                $aForm['inputs'][$sKey]['attrs'] = array_diff_key($aInput['attrs'], array_flip(['onchange', 'onChange', 'onclick', 'onClick']));
        }

        return $aForm;
    }

    /**
     * A caption the apps' edit mode edits in place, with its form: its text in every language of the site.
     * @param array $aTarget t (page, block, menu or form), i, n (menu), f (title or info)
     * @return array {code: 0, title, uses, form}, else {code, msg}
     */
    public function getInplaceTextFormAPI($aTarget)
    {
        if(!self::isInplaceEditAllowed())
            return ['code' => 1, 'msg' => _t('_sys_page_inplace_edit_err_not_allowed')];

        $aText = $this->_getInplaceTextTargetAPI($aTarget);
        if(!$aText)
            return ['code' => 2, 'msg' => _t('_sys_page_inplace_edit_err_not_found')];

        $aForm = $this->_getInplaceTextForm($aText)->getCodeAPI();
        if(isset($aForm['inputs']['controls']) && is_array($aForm['inputs']['controls']))
            foreach($aForm['inputs']['controls'] as $mixedKey => $aControl)
                if(is_numeric($mixedKey) && is_array($aControl) && ($aControl['type'] ?? '') == 'reset')
                    unset($aForm['inputs']['controls'][$mixedKey]);

        return [
            'code' => 0,
            'title' => _t('_sys_page_inplace_edit_text'),
            'uses' => (int)$aText['uses'],
            'form' => $aForm,
        ];
    }

    /**
     * Save a caption the apps' edit mode edited in place.
     * @param array $aTarget as getInplaceTextFormAPI
     * @param array $aValues text_<language id> => text, and everywhere (change a shared key for every caption)
     * @return array {code: 0, text: the saved text in the current language}, else {code, msg}
     */
    public function saveInplaceTextAPI($aTarget, $aValues)
    {
        if(!self::isInplaceEditAllowed())
            return ['code' => 1, 'msg' => _t('_sys_page_inplace_edit_err_not_allowed')];

        $aText = $this->_getInplaceTextTargetAPI($aTarget);
        if(!$aText)
            return ['code' => 2, 'msg' => _t('_sys_page_inplace_edit_err_not_found')];

        $aTexts = [];
        foreach(array_keys($this->_getInplaceTextLanguages()) as $iLangId)
            if(isset($aValues['text_' . $iLangId]) && is_string($aValues['text_' . $iLangId]))
                $aTexts[$iLangId] = $aValues['text_' . $iLangId];

        $bEverywhere = $aText['uses'] > 1 && !empty($aValues['everywhere']) && !in_array($aValues['everywhere'], ['0', 'false'], true);

        $sText = $this->saveInplaceText($aText, $aTexts, $bEverywhere);
        if($sText === false)
            return ['code' => 3, 'msg' => _t('_sys_page_inplace_edit_text_err_empty')];

        return ['code' => 0, 'text' => $sText, 'everywhere' => $bEverywhere];
    }

    protected function _getInplaceTextTargetAPI($aTarget)
    {
        if(!is_array($aTarget))
            return false;

        $sField = isset($aTarget['f']) ? (string)$aTarget['f'] : 'title';
        return $this->getInplaceTextTarget((string)($aTarget['t'] ?? ''), (string)($aTarget['i'] ?? ''), (string)($aTarget['n'] ?? ''), $sField !== '' ? $sField : 'title');
    }

    /**
     * Save the order the apps' edit mode moved something into.
     * @param array $aData t: block (cells: cell number => block ids), menu (n: menu object, items: item names) or
     *      form (d: the form's display, items: field ids)
     * @return array {code: 0}, else {code, msg}
     */
    public function saveInplaceOrderAPI($aData)
    {
        if(!self::isInplaceEditAllowed())
            return ['code' => 1, 'msg' => _t('_sys_page_inplace_edit_err_not_allowed')];

        $aItems = isset($aData['items']) && is_array($aData['items']) ? array_values($aData['items']) : [];
        switch((string)($aData['t'] ?? '')) {
            case 'block':
                $bResult = $this->saveInplaceBlocksOrder($this->_getInplaceCellsAPI(isset($aData['cells']) && is_array($aData['cells']) ? $aData['cells'] : []));
                break;

            case 'menu':
                $bResult = $this->saveInplaceMenuOrder((string)($aData['n'] ?? ''), $aItems);
                break;

            case 'form':
                $bResult = $this->saveInplaceFormOrder((string)($aData['d'] ?? ''), $aItems);
                break;

            default:
                $bResult = false;
        }

        return $bResult ? ['code' => 0] : ['code' => 3, 'msg' => _t('_sys_page_inplace_edit_err_save')];
    }

    /**
     * The apps name a cell as the page's API does: its number, cell_<number>, or the name its layout gives it
     * (cell_center). A named cell is the one its first block is in now.
     */
    protected function _getInplaceCellsAPI($aCells)
    {
        $aPlaces = null;
        $aResult = [];
        foreach($aCells as $mCell => $mIds) {
            $sCell = (string)$mCell;
            if(strncmp($sCell, 'cell_', 5) == 0)
                $sCell = substr($sCell, 5);

            if(!is_numeric($sCell)) {
                if($aPlaces === null)
                    $aPlaces = $this->_oQuery->getPageBlocksPlaces($this->_sObject);

                $iFirst = is_array($mIds) && $mIds ? (int)reset($mIds) : 0;
                if(!isset($aPlaces[$iFirst]))
                    return []; // not a block of this page

                $sCell = $aPlaces[$iFirst]['cell_id'];
            }

            $aResult[(int)$sCell] = $mIds;
        }

        return $aResult;
    }

    /**
     * A change is a POST with a valid CSRF token, which stays for the next change.
     */
    public static function isInplaceWriteRequest()
    {
        if(!isset($_SERVER['REQUEST_METHOD']) || strtoupper($_SERVER['REQUEST_METHOD']) != 'POST')
            return false;

        $sToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? bx_process_input($_POST['csrf_token']) : '';
        return BxDolForm::isCsrfTokenValid($sToken, false);
    }

    /**
     * The page's blocks in the order its cells show them now. Each cell sent gets the blocks it shows, in that order;
     * the blocks it doesn't show this operator (hidden for their level, on this screen) keep their places among them.
     * @param array $aCells cell number => block ids
     * @return boolean
     */
    public function saveInplaceBlocksOrder($aCells)
    {
        if(!self::isInplaceEditAllowed() || empty($aCells))
            return false;

        $aPlaces = $this->_oQuery->getPageBlocksPlaces($this->_sObject);
        $iCells = (int)$this->_aObject['cells_number'];

        $aShown = [];
        foreach($aCells as $mCell => $mIds) {
            $iCell = (int)$mCell;
            if($iCell < 1 || $iCell > $iCells || !is_array($mIds))
                return false;

            $aShown[$iCell] = array_map('intval', array_values($mIds));
            foreach($aShown[$iCell] as $iId)
                if(!isset($aPlaces[$iId]))
                    return false; // not a block of this page
        }

        $aMoved = array_fill_keys(array_merge(...array_values($aShown)), true);
        if(count($aMoved) != count(array_merge(...array_values($aShown))))
            return false; // a block in two places

        foreach($aShown as $iCell => $aIds) {
            $aAll = [];
            foreach($aPlaces as $iId => $aPlace)
                if($aPlace['cell_id'] == $iCell)
                    $aAll[$iId] = $aPlace['order'];

            foreach(self::getInplaceOrder($aAll, $aIds, $aMoved) as $iId => $iOrder) {
                if($aPlaces[$iId]['cell_id'] == $iCell && $aPlaces[$iId]['order'] == $iOrder)
                    continue;

                if(!$this->_oQuery->setPageBlockPlace($iId, $iCell, $iOrder))
                    return false;
            }
        }

        $this->cleanCache(true);
        return true;
    }

    /**
     * A menu's items in the order the menu shows them now; the items it doesn't show keep their places. The items
     * are of one level of the menu's set.
     * @param string $sMenu menu object
     * @param array $aNames item names
     * @return boolean
     */
    public function saveInplaceMenuOrder($sMenu, $aNames)
    {
        $aMenu = $sMenu !== '' ? BxDolMenuQuery::getMenuObject($sMenu) : false;
        if(!self::isInplaceEditAllowed() || empty($aMenu['set_name']) || count($aNames) < 2)
            return false;

        $aItems = BxDolMenuQuery::getMenuItemsOrder($aMenu['set_name']);
        $aByName = [];
        foreach($aItems as $iId => $aItem)
            if(!isset($aByName[$aItem['name']]))
                $aByName[$aItem['name']] = $iId;

        // Items a class adds to the menu (not in its set) aren't moved: the others are.
        $aShown = [];
        foreach($aNames as $sName)
            if(is_string($sName) && isset($aByName[$sName]))
                $aShown[] = $aByName[$sName];

        if(count($aShown) < 2)
            return false;

        $iParentId = $aItems[$aShown[0]]['parent_id'];
        $aAll = [];
        foreach($aItems as $iId => $aItem)
            if($aItem['parent_id'] == $iParentId)
                $aAll[$iId] = $aItem['order'];

        if(count(array_unique($aShown)) != count($aShown) || array_diff($aShown, array_keys($aAll)))
            return false; // twice, or items of another level

        foreach(self::getInplaceOrder($aAll, $aShown) as $iId => $iOrder)
            if($aAll[$iId] != $iOrder && !BxDolMenuQuery::setMenuItemOrder($iId, $iOrder))
                return false;

        bx_alert('system', 'menu_items_changed', 0, 0, ['set' => $aMenu['set_name']]);
        bx_content_cache_del_by_prefix('menu_');
        $this->cleanCache(true);
        return true;
    }

    /**
     * A form's fields in the order the form shows them now; the fields it doesn't show keep their places.
     * @param string $sDisplay the form's display
     * @param array $aIds field ids (sys_form_inputs)
     * @return boolean
     */
    public function saveInplaceFormOrder($sDisplay, $aIds)
    {
        if(!self::isInplaceEditAllowed() || $sDisplay === '' || count($aIds) < 2)
            return false;

        $aInputs = BxDolFormQuery::getDisplayInputsOrder($sDisplay);
        $aByInput = [];
        $aAll = [];
        foreach($aInputs as $iId => $aInput) {
            $aByInput[$aInput['input_id']] = $iId;
            $aAll[$iId] = $aInput['order'];
        }

        $aShown = [];
        foreach($aIds as $mId) {
            if(!isset($aByInput[(int)$mId]))
                return false; // not a field of this display
            $aShown[] = $aByInput[(int)$mId];
        }

        if(count(array_unique($aShown)) != count($aShown))
            return false;

        foreach(self::getInplaceOrder($aAll, $aShown) as $iId => $iOrder)
            if($aAll[$iId] != $iOrder && !BxDolFormQuery::setDisplayInputOrder($iId, $iOrder))
                return false;

        $this->cleanCache(true);
        return true;
    }

    /**
     * The new order of a list after some of its items were moved: the items shown take the places shown items had, in
     * the order they are shown now, and the others (not shown) stay where they were. An item shown that wasn't in
     * the list (moved in from another) comes after; one moved out to another list leaves it.
     * The numbers stay close to the old ones, and grow: nothing else moves for them.
     * @param array $aAll id => order, as the list is
     * @param array $aShown ids, as they are shown now
     * @param array $aMoved id => true for every item shown in any list; one here and not in $aShown left this list
     * @return array id => order
     */
    public static function getInplaceOrder($aAll, $aShown, $aMoved = [])
    {
        $aIsShown = array_fill_keys($aShown, true);
        $aList = [];
        $i = 0;
        foreach(array_keys($aAll) as $mId) {
            if(isset($aIsShown[$mId])) {
                $aList[] = $aShown[$i++];
            }
            else if(!isset($aMoved[$mId])) {
                $aList[] = $mId;
            }
        }
        for($iCount = count($aShown); $i < $iCount; $i++)
            $aList[] = $aShown[$i];

        $aOld = array_values(array_intersect_key($aAll, array_flip($aList)));
        sort($aOld);

        $aResult = [];
        $iPrev = null;
        foreach($aList as $k => $mId) {
            $iOrder = $aOld[$k] ?? ($iPrev !== null ? $iPrev + 1 : 1);
            if($iPrev !== null && $iOrder <= $iPrev)
                $iOrder = $iPrev + 1;

            $aResult[$mId] = $iOrder;
            $iPrev = $iOrder;
        }

        return $aResult;
    }

    /**
     * A caption the operator may edit in place, or false.
     * @param string $sType page (this page's heading), block (a block of this page), menu (a menu item) or form (a form field)
     * @param string $sId the block's id, the menu item's name or the form field's id
     * @param string $sMenu the menu object, for a menu item
     * @param string $sField the menu item's title or its description (info)
     * @return array|false type, id (the block's, menu item's or field's id), key (its language key, or its text when
     *      it has none), uses (how many captions, titles and text blocks share the key) and, for the page and a menu
     *      item, field (the one shown); fixed when the key itself is always changed (the footer's copyright notice)
     */
    public function getInplaceTextTarget($sType, $sId, $sMenu = '', $sField = 'title')
    {
        if(!self::isInplaceEditAllowed())
            return false;

        $aTarget = false;
        switch($sType) {
            case 'page':
                // The page's heading: its custom title where it has one in this language, else its title.
                $sField = 'title';
                $sCustom = isset($this->_aObject['cover_title']) ? trim((string)$this->_aObject['cover_title']) : '';
                if($sCustom !== '' && strcmp(_t($sCustom), $sCustom) != 0)
                    $sField = 'cover_title';

                $aTarget = ['id' => (int)$this->_aObject['id'], 'key' => $this->_aObject[$sField], 'field' => $sField];
                break;

            case 'block':
                $aBlock = $this->_oQuery->getPageBlock((int)$sId);
                if(!empty($aBlock) && is_array($aBlock) && (int)$aBlock['cell_id'] > 0 && (int)$aBlock['active'])
                    $aTarget = ['id' => (int)$aBlock['id'], 'key' => $aBlock['title']];
                break;

            case 'menu':
                $aMenu = BxDolMenuQuery::getMenuObject($sMenu);
                if(empty($aMenu))
                    break;

                if(!in_array($sField, ['title', 'info']))
                    $sField = 'title';

                $aItems = (new BxDolMenuQuery($aMenu))->getMenuItemsFromSet($aMenu['set_name']);
                if(empty($aItems[$sId]))
                    break;

                // The footer's copyright notice shows its own string, not the item's title (BxBaseMenuFooter::getCopyright):
                // that string is changed, markers and all, as the footer reads no other key.
                if($sMenu == 'sys_footer' && $aItems[$sId]['name'] == 'copyright') {
                    $aTarget = ['id' => (int)$aItems[$sId]['id'], 'key' => '_sys_txt_copyright_full', 'field' => 'title', 'fixed' => true];
                    break;
                }

                $aTarget = ['id' => (int)$aItems[$sId]['id'], 'key' => $aItems[$sId][$sField], 'field' => $sField];
                break;

            case 'form':
                $aInput = BxDolFormQuery::getInputById((int)$sId);
                if(!empty($aInput) && is_array($aInput))
                    $aTarget = ['id' => (int)$aInput['id'], 'key' => $aInput['caption']];
                break;
        }

        if(!$aTarget || trim((string)$aTarget['key']) === '')
            return false;

        $aTarget['type'] = $sType;
        $aTarget['key'] = trim((string)$aTarget['key']);
        $aTarget['uses'] = $this->_isInplaceTextKey($aTarget['key']) && empty($aTarget['fixed']) ? (int)$this->_oQuery->getLanguageKeyUses($aTarget['key']) : 0;

        return $aTarget;
    }

    /**
     * The caption's text in a language, as it is stored, markers and all.
     * @param array $aTarget the caption (getInplaceTextTarget)
     * @param int $iLangId the language, the current one when it is 0
     * @return string
     */
    public function getInplaceTextSource($aTarget, $iLangId = 0)
    {
        if(!$this->_isInplaceTextKey($aTarget['key']))
            return $aTarget['key'];

        return $this->_getInplaceString($aTarget['key'], $iLangId);
    }

    /**
     * Save a caption edited in place. A key only this caption uses is changed. A key other captions share is changed
     * for all of them only when the operator says so ($bEverywhere); otherwise the caption gets a key of its own, with
     * the text of the languages not given as it was. A caption without a key gets one.
     * @param array $aTarget the caption (getInplaceTextTarget)
     * @param string|array $mText the new text in the current language, or language id => text; a language left
     *      empty keeps its text, the current one may not be left empty
     * @param boolean $bEverywhere change a shared key for every caption that uses it
     * @return string|false the saved text in the current language
     */
    public function saveInplaceText($aTarget, $mText, $bEverywhere = false)
    {
        $oLanguage = BxDolStudioLanguagesUtils::getInstance();
        $oLanguages = BxDolLanguages::getInstance();
        $iLangId = (int)$oLanguages->getCurrentLangId();

        $aTexts = [];
        foreach(is_array($mText) ? $mText : [$iLangId => $mText] as $iId => $sText)
            if(($sText = trim((string)bx_process_input($sText, BX_DATA_HTML))) !== '')
                $aTexts[(int)$iId] = $sText;

        if(!isset($aTexts[$iLangId]))
            return false;

        $sText = $aTexts[$iLangId];

        $sKey = $aTarget['key'];
        $bIsKey = $this->_isInplaceTextKey($sKey);
        if($bIsKey && ($aTarget['uses'] <= 1 || $bEverywhere)) {
            foreach($aTexts as $iId => $sString)
                // An unchanged string isn't written: Studio counts writing it as a failure (no row changed).
                if(strcmp($sString, $this->_getInplaceString($sKey, $iId)) != 0)
                    if($oLanguage->updateLanguageStringKeepCategory($sKey, $sString, $iId) === false)
                        return false;
        }
        else {
            $sNewKey = $this->_getInplaceTextNewKey($aTarget);

            $aStrings = [];
            foreach(array_keys($oLanguages->getLanguages(true)) as $iId) {
                $sString = isset($aTexts[$iId]) ? $aTexts[$iId] : '';
                if($sString === '' && $bIsKey) {
                    $aString = $oLanguage->getLanguageString($sKey, $iId);
                    $sString = isset($aString['string']) ? (string)$aString['string'] : '';
                }

                $aStrings[$iId] = $sString !== '' ? $sString : $sText;
            }

            if($oLanguage->addLanguageString($sNewKey, $aStrings) === false || !$this->_setInplaceTextKey($aTarget, $sNewKey))
                return false;

            $sKey = $sNewKey;
        }

        // The strings of this request were read before.
        $GLOBALS['LANG'][$sKey] = $sText;

        // Menus keep their code with the texts in it, and a string may be shown in any of them.
        $this->cleanCache(true);
        bx_content_cache_del_by_prefix('menu_');

        /**
         * @hooks
         * @hookdef hook-system-page_inplace_text 'system', 'page_inplace_text' - an operator saved the page's heading, a block's title, a menu item's title or a form field's caption on the page itself
         * - $unit_name - equals `system`
         * - $action - equals `page_inplace_text`
         * - $object_id - the page's, block's, menu item's or form field's id
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `page_name` - [string] page object name
         *      - `type` - [string] page, block, menu or form
         *      - `key_old` - [string] the language key before the change
         *      - `key` - [string] the language key now: the same one, or the caption's own new key
         *      - `field` - [string] the menu item's title or info, the page's title or cover_title
         *      - `text` - [string] the saved text in the current language
         *      - `texts` - [array] language id => the text given for it
         * @hook @ref hook-system-page_inplace_text
         */
        bx_alert('system', 'page_inplace_text', $aTarget['id'], false, [
            'page_name' => $this->_sObject,
            'type' => $aTarget['type'],
            'field' => isset($aTarget['field']) ? $aTarget['field'] : '',
            'key_old' => $aTarget['key'],
            'key' => $sKey,
            'text' => $sText,
            'texts' => $aTexts,
        ]);

        return $sText;
    }

    protected function _isInplaceTextKey($sKey)
    {
        return get_mb_substr($sKey, 0, 1) == '_' && !preg_match('/\s/u', $sKey);
    }

    /**
     * A language string as it is stored, in a language (the current one when it is 0).
     */
    protected function _getInplaceString($sKey, $iLangId = 0)
    {
        $oLanguages = BxDolLanguages::getInstance();
        $iCurrent = (int)$oLanguages->getCurrentLangId();
        if(!$iLangId)
            $iLangId = $iCurrent;

        $aString = BxDolStudioLanguagesUtils::getInstance()->getLanguageString($sKey, $iLangId);
        if(isset($aString['string']))
            return (string)$aString['string'];

        return $iLangId == $iCurrent ? _t($sKey) : '';
    }

    /**
     * The site's languages, id => title, the current one first.
     */
    protected function _getInplaceTextLanguages()
    {
        $oLanguages = BxDolLanguages::getInstance();
        $iCurrent = (int)$oLanguages->getCurrentLangId();

        $aLanguages = $oLanguages->getLanguages(true, true);
        if(!is_array($aLanguages))
            $aLanguages = [];

        $aResult = [$iCurrent => isset($aLanguages[$iCurrent]) ? $aLanguages[$iCurrent] : $oLanguages->getLangTitle($iCurrent)];
        foreach($aLanguages as $iId => $sTitle)
            if((int)$iId != $iCurrent)
                $aResult[(int)$iId] = $sTitle;

        return $aResult;
    }

    /**
     * A key of the caption's own, as Studio names a block's text key: `_sys_page_cover_title_<id>`, `_sys_bpb_title_<id>`,
     * `_sys_menu_item_title_<id>`, `_sys_menu_item_info_<id>` or `_sys_form_input_caption_<id>`, with a number after
     * it when that key is taken.
     */
    protected function _getInplaceTextNewKey($aTarget)
    {
        $aPrefixes = ['page' => '_sys_page_cover_title_', 'block' => '_sys_bpb_title_', 'menu' => '_sys_menu_item_title_', 'form' => '_sys_form_input_caption_'];
        if($aTarget['type'] == 'menu' && isset($aTarget['field']) && $aTarget['field'] == 'info')
            $aPrefixes['menu'] = '_sys_menu_item_info_';

        $oLanguage = BxDolStudioLanguagesUtils::getInstance();
        $sBase = $aPrefixes[$aTarget['type']] . $aTarget['id'];
        for($i = 1, $sKey = $sBase; $oLanguage->getLanguageString($sKey); $i++)
            $sKey = $sBase . '_' . $i;

        return $sKey;
    }

    protected function _setInplaceTextKey($aTarget, $sKey)
    {
        switch($aTarget['type']) {
            case 'page':
                return $this->_oQuery->setPageTitle($aTarget['id'], $aTarget['field'], $sKey);
            case 'block':
                return $this->_oQuery->setPageBlockTitle($aTarget['id'], $sKey);
            case 'menu':
                return BxDolMenuQuery::setMenuItemText($aTarget['id'], $aTarget['field'], $sKey);
            case 'form':
                return BxDolFormQuery::setInputCaption($aTarget['id'], $sKey);
        }

        return false;
    }

    /**
     * The popup's form for a caption: its text in every language of the site, the current one first, and, for a key
     * other captions share, whether to change it for all of them.
     */
    protected function _getInplaceTextForm($aTarget)
    {
        $aParams = ['o' => $this->_sObject, 'a' => 'inplace_text', 't' => $aTarget['type'], 'i' => (string)bx_get('i')];
        if($aTarget['type'] == 'menu') {
            $aParams['n'] = (string)bx_get('n');
            $aParams['f'] = $aTarget['field'];
        }

        $aLanguages = $this->_getInplaceTextLanguages();
        $bLanguages = count($aLanguages) > 1;

        $aInputs = [];
        $bFirst = true;
        foreach($aLanguages as $iLangId => $sTitle) {
            $sName = 'text_' . $iLangId;
            $aInputs[$sName] = [
                'type' => 'text',
                'name' => $sName,
                'caption' => $bLanguages ? $sTitle : _t('_sys_page_inplace_edit_text_caption'),
                'value' => $this->getInplaceTextSource($aTarget, $iLangId),
                'required' => $bFirst,
                'attrs' => [
                    'id' => 'bx-page-inplace-text-input-' . $iLangId,
                    'autocomplete' => 'off',
                ],
            ];

            // The current language may not be left empty; another one left empty keeps its text.
            if($bFirst)
                $aInputs[$sName]['checker'] = [
                    'func' => 'Avail',
                    'error' => _t('_sys_page_inplace_edit_text_err_empty'),
                ];

            $bFirst = false;
        }

        if($aTarget['uses'] > 1)
            $aInputs['everywhere'] = [
                'type' => 'switcher',
                'name' => 'everywhere',
                'caption' => _t('_sys_page_inplace_edit_text_everywhere'),
                'info' => _t('_sys_page_inplace_edit_text_shared', $aTarget['uses'] - 1),
                'value' => 1,
                'checked' => false,
            ];

        $aInputs['controls'] = [
            'type' => 'input_set',
            [
                'type' => 'submit',
                'name' => 'do_save',
                'value' => _t('_sys_page_inplace_edit_save'),
            ],
            [
                'type' => 'reset',
                'name' => 'do_cancel',
                'value' => _t('_Cancel'),
                'attrs' => [
                    'class' => 'bx-def-margin-sec-left',
                    'onclick' => "$(this).parents('.bx-popup-applied:first').dolPopupHide(); return false;",
                ],
            ],
        ];

        return new BxTemplFormView([
            'form_attrs' => [
                'id' => 'bx-page-inplace-text-form',
                'name' => 'bx-page-inplace-text-form',
                'action' => bx_append_url_params(BX_DOL_URL_ROOT . 'page.php', $aParams),
                'method' => 'post',
            ],
            'params' => [
                'db' => [
                    'submit_name' => 'do_save',
                ],
            ],
            'inputs' => $aInputs,
        ]);
    }

    /**
     * A block of this page the operator may edit in place, or false.
     * @param int $iBlockId block id
     * @param boolean $bIsApi a block of the apps (`active_api`), else of the site (`active`)
     * @return array|false the block
     */
    public function getInplaceEditBlock($iBlockId, $bIsApi = false)
    {
        if(!$iBlockId || !self::isInplaceEditAllowed())
            return false;

        $aBlock = $this->_oQuery->getPageBlock($iBlockId);
        if(empty($aBlock) || !is_array($aBlock) || (int)$aBlock['cell_id'] <= 0 || !self::isInplaceEditType($aBlock['type']))
            return false;

        if(!(int)$aBlock[$bIsApi ? 'active_api' : 'active'])
            return false;

        return $aBlock;
    }

    /**
     * What the operator edits: the block's HTML as it is stored, markers and all, or, for a text block, its text in
     * a language.
     * @param array $aBlock the block
     * @param int $iLangId the text block's language, the current one when it is 0
     * @return string
     */
    public function getInplaceEditSource($aBlock, $iLangId = 0)
    {
        if($aBlock['type'] != 'lang')
            return (string)$aBlock['content'];

        $sKey = trim((string)$aBlock['content']);
        if($sKey === '')
            return '';

        return $this->_getInplaceString($sKey, $iLangId);
    }

    /**
     * Save a block edited in place, as Studio saves it: HTML is cleaned as Studio's form cleans it, a text block
     * changes its language string in one language, and the page's cached code is dropped.
     * @param array $aBlock the block
     * @param string $sContent the new HTML or text
     * @param int $iLangId the text block's language, the current one when it is 0
     * @return boolean
     */
    public function saveInplaceEdit($aBlock, $sContent, $iLangId = 0)
    {
        $sContent = bx_process_input($sContent, BX_DATA_HTML);

        $iBlockId = (int)$aBlock['id'];
        if($aBlock['type'] == 'lang') {
            $oLanguage = BxDolStudioLanguagesUtils::getInstance();
            $iCurrent = (int)BxDolLanguages::getInstance()->getCurrentLangId();
            if(!$iLangId)
                $iLangId = $iCurrent;

            $sKey = trim((string)$aBlock['content']);
            if($sKey === '') {
                // A text block without text yet gets its key as Studio gives it, with the text in every language.
                $sKey = '_sys_bpb_content_' . $iBlockId;
                if($oLanguage->addLanguageString($sKey, $sContent) === false || !$this->_oQuery->setPageBlockContent($iBlockId, $sKey))
                    return false;
            }
            else
                $oLanguage->updateLanguageStringKeepCategory($sKey, $sContent, $iLangId);

            // The strings of this request were read before: the block is drawn again with the new text.
            if($iLangId == $iCurrent)
                $GLOBALS['LANG'][$sKey] = $sContent;

            BxDolPage::setLangBlockReviewed($sKey);
        }
        else if(!$this->_oQuery->setPageBlockContentWithText($iBlockId, $sContent, trim(strip_tags($sContent))))
            return false;

        $this->cleanCache(true);

        /**
         * @hooks
         * @hookdef hook-system-page_block_inplace_edit 'system', 'page_block_inplace_edit' - an operator saved a text, HTML or raw block on the page itself
         * - $unit_name - equals `system`
         * - $action - equals `page_block_inplace_edit`
         * - $object_id - block id
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `page_name` - [string] page object name
         *      - `block` - [array] the block as it was before the change
         *      - `content` - [string] the saved HTML or text
         *      - `language` - [int] the language a text block was saved in, 0 for other blocks
         * @hook @ref hook-system-page_block_inplace_edit
         */
        bx_alert('system', 'page_block_inplace_edit', $iBlockId, false, [
            'page_name' => $this->_sObject,
            'block' => $aBlock,
            'content' => $sContent,
            'language' => $aBlock['type'] == 'lang' ? (int)$iLangId : 0,
        ]);

        return true;
    }

    /**
     * The block's content for the apps after it was edited in place, as the page gives it.
     * @param int $iBlockId block id
     * @return array|false
     */
    public function getInplaceEditBlockAPI($iBlockId)
    {
        $aBlock = $this->getInplaceEditBlock($iBlockId, true);
        if(!$aBlock)
            return false;

        return $this->{'_getBlock' . bx_gen_method_name($aBlock['type'])}($aBlock);
    }

    /**
     * The edit mode switch and the editable blocks of the page, for the operator who may edit them. Every page has
     * captions to edit (block titles, menu items, form fields), so the switch is on every page.
     * Outside the page's cache: the page's code is the same for every viewer.
     */
    protected function _getInplaceEditCode()
    {
        if(!self::isInplaceEditAllowed())
            return '';

        $aBlocks = $this->_oQuery->getPageBlocksTypesByTypes(self::INPLACE_EDIT_TYPES);

        $this->_oTemplate->addJs(['jquery.form.min.js', 'BxDolPageInplaceEdit.js']);
        $this->_oTemplate->addCss('page_inplace_edit.css');

        $sJsObject = $this->_getInplaceEditJsObject();
        return $this->_oTemplate->parseHtmlByName('page_inplace_edit.html', [
            'js_object' => $sJsObject,
            'js_options' => json_encode([
                'sObjName' => $sJsObject,
                'sObject' => $this->_sObject,
                'sActionUrl' => BX_DOL_URL_ROOT . 'page.php',
                'aBlocks' => (object)array_map('strval', is_array($aBlocks) ? $aBlocks : []),
                // Moving blocks between the page's cells: its layout, and which of its cells holds which cell of the page.
                'sPageId' => 'bx-page-' . $this->_aObject['uri'],
                'oCells' => (object)$this->_getInplaceCells(),
                'sCsrfToken' => (string)BxDolForm::getCsrfToken(),
                'sTxtMove' => _t('_sys_page_inplace_edit_move'),
                'sTxtEdit' => _t('_sys_page_inplace_edit_block'),
                'sTxtEditText' => _t('_sys_page_inplace_edit_text'),
                'sTxtError' => _t('_sys_page_inplace_edit_err_save'),
                'sTxtLanguageUnsaved' => _t('_sys_page_inplace_edit_language_unsaved'),
                'oStudio' => $this->_getInplaceStudioOptions(),
            ]),
        ]);
    }

    /**
     * Studio's Edit windows the operator may open from the edit mode (performActionInplaceStudio): the kinds of things
     * their Studio role lets them edit there, the buttons' texts, and what every window needs (the grid's script,
     * Studio's form styles and scripts); null for an operator without any.
     */
    protected function _getInplaceStudioOptions()
    {
        $aKinds = array_values(array_filter(array_keys(self::INPLACE_STUDIO_KINDS), [self::class, 'isInplaceStudioAllowed']));
        if(empty($aKinds))
            return null;

        $oStudio = BxDolStudioTemplate::getInstance();
        return [
            'aKinds' => $aKinds,
            'sTxt' => _t('_sys_page_inplace_edit_settings'),
            'sTxtMenu' => _t('_sys_page_inplace_edit_settings_menu'),
            'sTxtForm' => _t('_sys_page_inplace_edit_settings_form'),
            'aCss' => [
                $oStudio->getCssUrlWithRevision('forms.css'),
                BX_DOL_URL_PLUGINS_PUBLIC . 'flag-icon-css/css/flag-icon.min.css',
            ],
            'aJs' => [
                ['u' => $this->_oTemplate->getJsUrlWithRevision('BxDolGrid.js'), 'g' => 'BxDolGrid'],
                ['u' => $oStudio->getJsUrlWithRevision('forms.js'), 'g' => ''],
            ],
        ];
    }

    protected function _getInplaceEditJsObject()
    {
        return 'oBxDolPageInplaceEdit';
    }

    /**
     * The cells of the page's layout: the id of the element that holds each cell of the page (bx-layout-cell-2 holds
     * cell 1 in the wiki's layout) => the cell's number. Read from the layout's template, the rows it includes too.
     * @return array
     */
    protected function _getInplaceCells()
    {
        $sHtml = (string)$this->_oTemplate->getHtml($this->_aObject['template']);
        $sHtml = preg_replace_callback('/<bx_include_auto:([^\s\/>]+)\s*\/>/', function($a) {
            return (string)$this->_oTemplate->getHtml($a[1]);
        }, $sHtml);

        // The cell's element, the tags inside it before the cell's marker, but not another cell's element.
        preg_match_all('/id="(bx-layout-cell-\d+)"[^>]*>\s*(?:<(?![^>]*class="bx-layout-cell")[^>]*>\s*)*__cell_(\d+)__/', $sHtml, $aMatches, PREG_SET_ORDER);

        $aResult = [];
        $iCells = (int)$this->_aObject['cells_number'];
        foreach($aMatches as $aMatch)
            if((int)$aMatch[2] >= 1 && (int)$aMatch[2] <= $iCells && !isset($aResult[$aMatch[1]]))
                $aResult[$aMatch[1]] = (int)$aMatch[2];

        return $aResult;
    }

    /**
     * The block's edit form for the apps, which draw it with their own editor and send its content to
     * set_page_block_source (BxBaseServicePages).
     * @param array $aBlock the block
     * @return array
     */
    public function getInplaceEditFormAPI($aBlock)
    {
        return $this->_getInplaceEditForm($aBlock, true)->getCodeAPI();
    }

    /**
     * The form a block is edited with in place: the site's HTML editor for text and HTML blocks, the code editor
     * for raw ones. A text block on a site with several languages is edited in the one chosen above the editor.
     */
    protected function _getInplaceEditForm($aBlock, $bIsApi = false, $iLangId = 0)
    {
        $iBlockId = (int)$aBlock['id'];

        $aInputs = [];

        $aLanguages = $aBlock['type'] == 'lang' && !$bIsApi ? $this->_getInplaceTextLanguages() : [];
        if(count($aLanguages) > 1)
            $aInputs['language'] = [
                'type' => 'select',
                'name' => 'language',
                'caption' => _t('_sys_page_inplace_edit_language'),
                'values' => $aLanguages,
                'value' => $iLangId ? $iLangId : array_key_first($aLanguages),
                'tr_attrs' => ['class' => 'bx-page-inplace-edit-language'],
                'attrs' => [
                    'onchange' => $this->_getInplaceEditJsObject() . '.setLanguage(' . $iBlockId . ', this.value)',
                ],
            ];

        $aContent = [
            'type' => 'textarea',
            'name' => 'content',
            'value' => $this->getInplaceEditSource($aBlock, $iLangId),
            'required' => '0',
            'attrs' => [
                'id' => 'bx-page-inplace-edit-content-' . $iBlockId,
            ],
        ];

        if($aBlock['type'] == 'raw') {
            $aContent['code'] = 1;
            if(!$bIsApi)
                $aContent['attrs']['class'] = 'bx-form-input-textarea-codemirror';
        }
        else {
            $aContent['html'] = 2;
            $aContent['html_toggle'] = true;
        }

        $aForm = [
            'form_attrs' => [
                'id' => 'bx-page-inplace-edit-form-' . $iBlockId,
                'name' => 'bx-page-inplace-edit-form-' . $iBlockId,
                'action' => bx_append_url_params(BX_DOL_URL_ROOT . 'page.php', ['o' => $this->_sObject, 'a' => 'inplace_edit', 'b' => $iBlockId]),
                'method' => 'post',
            ],
            'params' => [
                'db' => [
                    'submit_name' => 'do_save',
                ],
            ],
            'inputs' => $aInputs + [
                'content' => $aContent,
                'controls' => [
                    'type' => 'input_set',
                    'name' => 'controls',
                    // they float at the bottom of the window while the block goes on below it
                    'tr_attrs' => ['class' => 'bx-page-inplace-edit-controls'],
                    [
                        'type' => 'submit',
                        'name' => 'do_save',
                        'value' => _t('_sys_page_inplace_edit_save'),
                    ],
                    [
                        'type' => 'reset',
                        'name' => 'do_cancel',
                        'value' => _t('_Cancel'),
                        'attrs' => [
                            'class' => 'bx-def-margin-sec-left',
                            'onclick' => $this->_getInplaceEditJsObject() . '.cancel(' . $iBlockId . '); return false;',
                        ],
                    ],
                ],
            ],
        ];

        // The apps put their own Cancel next to Save.
        if($bIsApi)
            $aForm['inputs']['controls'] = [
                'type' => 'submit',
                'name' => 'do_save',
                'value' => _t('_sys_page_inplace_edit_save'),
            ];

        return new BxTemplFormView($aForm);
    }

    /**
     * Very similar to BxBasePage::getCode
     * but adds css and js files which are needed for the corect page display
     */ 
    public function getCodeDynamic ()
    {
        // TODO: remake to use use collect* template methods

        $oTemplate = BxDolTemplate::getInstance();

        // get js&css before the page code is generated
        $aCssBefore = $oTemplate->getCss();
        $aJsBefore = $oTemplate->getJs();

        // generate page code
        $sContent = $this->getCode();

        // get js&css after the page code is generated
        $aCssAfter = $oTemplate->getCss();
        $aJsAfter = $oTemplate->getJs();

        // compare files which were added before and after page code is generated
        $f = function ($a1, $a2) {
            return strcasecmp($a1['url'], $a2['url']);
        };
        $aCssNew = array_udiff($aCssAfter, $aCssBefore, $f);
        $aJsNew = array_udiff($aJsAfter, $aJsBefore, $f);

        // add newly added js&css files in static mode
        $sCss = $sJs = '';
        foreach ($aCssNew as $a)
            $sCss .= $oTemplate->addCss($a['url'], true);
        foreach ($aJsNew as $a)
            $sJs .= $oTemplate->addJs($a['url'], true);

        return $sJs . $sCss . $sContent;
    }

    public function getIncludes ()
    {
        $oTemplate = BxDolTemplate::getInstance();

        // generate page code
        $this->getCode();

        // get js&css after the page code is generated
        $aCss = $oTemplate->getCss();
        $aJs = $oTemplate->getJs();

        // add js&css files in static mode
        $sResult = '';
        foreach ($aCss as $a)
            $sResult .= $oTemplate->addCss($a['url'], true);
        foreach ($aJs as $a)
            $sResult .= $oTemplate->addJs($a['url'], true);
        
        // add js translations
        $sResult .= $oTemplate->getJsTranslation(true);

        return $sResult;
    }
    
    /**
     * Get page code with automatic caching, adding necessary css/js files and system template vars.
     * @return string.
     */
    public function getCode ()
    {
        if (bx_get('dynamic') && ($iBlockId = (int)bx_get('pageBlock'))) {

            if (self::isLockedFromUnauthenticated($this->_aObject['uri']) || self::isLockedFromNoProfile($this->_aObject['uri']) || !$this->_isVisiblePage($this->_aObject)) {
                header('HTTP/1.0 403 Forbidden');
                exit;
            }

            /**
             * @hooks
             * @hookdef hook-system-page_output_block 'system', 'page_output_block' - hook with page block data to be output
             * - $unit_name - equals `system`
             * - $action - equals `page_output_block`
             * - $object_id - not used
             * - $sender_id - not used
             * - $extra_params - array of additional params with the following array keys:
             *      - `page_name` - [string] page object name
             *      - `page_object` - [object] an instance of page class, @see BxDolPage 
             *      - `page_query` - [object] an instance of page related query class
             *      - `block_id` - [int] block id
             * @hook @ref hook-system-page_output_block
             */
            bx_alert('system', 'page_output_block', 0, false, [
                'page_name' => $this->_sObject,
                'page_object' => $this,
                'page_query' => $this->_oQuery,
                'block_id' => (int)$iBlockId,
            ]);

            header( 'Content-type:text/html;charset=utf-8' );

            BxDolTemplate::getInstance()->collectingStart();

            $s = $this->_getBlockOnlyCode($iBlockId);

            $sCss = bx_get('includedCss');
            $sJs = bx_get('includedJs');
            echo BxDolTemplate::getInstance()->collectingEndGetCode($sCss ? @json_decode($sCss) : [], $sJs ? @json_decode($sJs) : []);

            echo $s;
            exit;
        }

        if (($mixedAvailable = $this->_isAvailablePage($this->_aObject)) !== true) 
            return $this->_getPageNotFoundMsg($mixedAvailable);

        if (($mixedVisible = $this->_isVisiblePage($this->_aObject)) !== true) {
            BxDolTemplate::getInstance()->resetPageMeta();
            return $this->_getPageAccessDeniedMsg($mixedVisible);
        }

        $this->_addJsCss();

        if (!$this->_bSubPage) {
            $this->_addSysTemplateVars();

            $this->_selectMenu();

            $this->_setSubmenu(array());
        }

        if (bx_is_dbg() || !getParam('sys_page_cache_enable') || !$this->_aObject['cache_lifetime'] || (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST')) {
            $sPageCode = $this->_getPageCode();
        }
        else {
            $oCache = $this->_getPageCacheObject();
            $sKey = $this->_getPageCacheKey();
            $sKeyCssJs = 'cssjs_' . $sKey;

            $mixedRet = $oCache->getData($sKey, $this->_aObject['cache_lifetime']);
            $aRetCssJs = $oCache->getData($sKeyCssJs, $this->_aObject['cache_lifetime']);

            if ($mixedRet !== null && $aRetCssJs !== null) {
                BxDolTemplate::getInstance()->collectingStart();                
                BxDolTemplate::getInstance()->collectingInject($aRetCssJs['css'], $aRetCssJs['js']);
                $sPageCode = BxDolTemplate::getInstance()->collectingEndGetCode();
                $sPageCode .= $mixedRet;
            } else {

                BxDolTemplate::getInstance()->collectingStart();

                $sPageCode = $this->_getPageCode();

                $aPageCssJs = BxDolTemplate::getInstance()->collectingEndGetCode(array(), array(), 'array');

                $oCache->setData($sKey, $sPageCode, $this->_aObject['cache_lifetime']);
                $oCache->setData($sKeyCssJs, $aPageCssJs, $this->_aObject['cache_lifetime']);
            }
        }
        
        /**
         * @hooks
         * @hookdef hook-system-page_output 'system', 'page_output' - hook with page data to be output
         * - $unit_name - equals `system`
         * - $action - equals `page_output`
         * - $object_id - not used
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `page_name` - [string] page object name
         *      - `page_object` - [object] an instance of page class, @see BxDolPage 
         *      - `page_query` - [object] an instance of page related query class
         *      - `page_code` - [string] by ref, final page code to be output, can be overridden in hook processing
         *      - `sub_page` - [boolean] if the page is used as subpage of some parent page
         * @hook @ref hook-system-page_output
         */
        bx_alert('system', 'page_output', 0, false, [
            'page_name' => $this->_sObject,
            'page_object' => $this,
            'page_query' => $this->_oQuery,
            'page_code' => &$sPageCode,
            'page_code_ref' => &$sPageCode,
            'sub_page' => $this->_bSubPage,
        ]);

        if (!$this->_bSubPage)
            $sPageCode .= $this->getJsScript() . $this->_getInplaceEditCode();

        return $sPageCode;
    }
    
    public function getJsClassName()
    {
        return $this->_sJsClassName;
    }

    public function getJsObjectName()
    {
        return $this->_sJsObjectName;
    }
    
    function _wrapInTagJsCode($sCode)
    {
        return "<script language=\"javascript\">\n<!--\n" . $sCode . "\n-->\n</script>";
    }

    public function getJsScript()
    {
        $sJsObjName = $this->getJsObjectName();
        $sJsObjClass = $this->getJsClassName();
        $sCode = "if(window['" . $sJsObjName . "'] == undefined) var " . $sJsObjName . " = new " . $sJsObjClass . "(" . json_encode(array(
            'sObjName' => $sJsObjName,
            'sObject' => $this->_sObject,
            'sRootUrl' => BX_DOL_URL_ROOT,
            'aHtmlIds' => $this->_aHtmlIds,
            'isStickyColumns' => $this->_bStickyColumns
        )) . ");";

        return $this->_wrapInTagJsCode($sCode);
    }

    /**
     * Is page cover enabled.
     * @return string
     */
    /**
     * A page without a cover whose block is titled as the page (Sign in, Sign up, Forgot password) has one heading:
     * the block's title becomes the page's `<h1>`, in place of the hidden one the empty cover gives (BxBaseCover).
     * Not where a block of the page has an `<h1>` in its content (_setHeadingBlockByContent, called first): that
     * block is the heading, and the titled block keeps its `<h2>`.
     * @param array $aBlock the block
     * @param string $sCode the block's code in its design box
     * @return string the code
     */
    protected function _setBlockTitleAsHeading($aBlock, $sCode)
    {
        if($this->_bHeadingBlock || $this->isPageTitle())
            return $sCode;

        $sPageTitle = mb_strtolower(trim(strip_tags($this->_getPageTitle())));
        $sBlockTitle = mb_strtolower(trim(strip_tags($this->getBlockTitle($aBlock))));
        if($sPageTitle === '' || $sPageTitle !== $sBlockTitle)
            return $sCode;

        $sCode = preg_replace('#<h2 class="bx-dbt-ttl">(.*?)</h2>#s', '<h1 class="bx-dbt-ttl">$1</h1>', $sCode, 1, $iCount);
        if($iCount) {
            $this->_bHeadingBlock = true;
            BxDolCover::getInstance()->setPageHasHeading();
        }

        return $sCode;
    }

    public function isPageCover()
    {
        return self::isShownToViewer($this->_aObject['cover'], isLogged());
    }

    /**
     * Whether a part of the page set to one of Studio's audiences (Cover, Title) shows to this viewer.
     * @param mixed $mixedMode 0 disabled, 1 enabled for all, 2 for guests only, 3 for members only; true or false
     *        where a page sets it in code (setPageCover)
     * @param bool $bMember the viewer is signed in
     * @return bool
     */
    public static function isShownToViewer($mixedMode, $bMember)
    {
        if(is_bool($mixedMode))
            return $mixedMode;

        switch((int)$mixedMode) {
            case 1: //--- Enabled for all
                return true;

            case 2: //--- Enabled for visitors only
                return !$bMember;

            case 3: //--- Enabled for members only
                return (bool)$bMember;
        }

        return false;
    }

    /**
     * Who sees the page's title (Studio > Pages > page > Title), as `cover`: 0 disabled, 1 all, 2 guests, 3 members.
     * A page whose title was never set (NULL, as every page before the title had settings of its own) follows its
     * cover: the title shows where the cover shows, to the same viewers, and not where covers are off in Studio >
     * Designer > Cover.
     * @return mixed the mode, or the cover's (an int, or a bool a page set in code); 0 where it follows a cover that
     *         is off for the whole site
     */
    public function getPageTitleMode()
    {
        if(isset($this->_aObject['title_show']) && $this->_aObject['title_show'] !== '')
            return (int)$this->_aObject['title_show'];

        return BxDolCover::getInstance()->isEnabled() ? $this->_aObject['cover'] : 0;
    }

    /**
     * Whether the page shows its title to this viewer (Studio > Pages > page > Title), with or without its cover.
     * @return bool
     */
    public function isPageTitle()
    {
        return self::isShownToViewer($this->getPageTitleMode(), isLogged());
    }

    /**
     * The screen sizes the page's title is hidden on (Studio > Pages > page > Title hidden on), BX_DB_HIDDEN_* bits as
     * the cover's. A page whose title was never set follows its cover's.
     * @return int
     */
    public function getPageTitleHiddenOn()
    {
        if(isset($this->_aObject['title_hidden_on']))
            return (int)$this->_aObject['title_hidden_on'];

        return $this->getPageCoverHiddenOn();
    }

    /**
     * The screen sizes the page's cover is hidden on (Studio > Pages > Cover: "Cover hidden on"), a set of
     * BX_DB_HIDDEN_* bits as a block's "Hidden on".
     * @return int
     */
    public function getPageCoverHiddenOn()
    {
        return isset($this->_aObject['cover_hidden_on']) ? (int)$this->_aObject['cover_hidden_on'] : 0;
    }

    /**
     * Names of the screen sizes a set of BX_DB_HIDDEN_* bits hides on, as the apps get them: phone, tablet, desktop,
     * mobile-app.
     * @return array
     */
    public static function getHiddenOnNamesAPI($iHiddenOn)
    {
        $aNames = [];
        foreach([BX_DB_HIDDEN_PHONE => 'phone', BX_DB_HIDDEN_TABLET => 'tablet', BX_DB_HIDDEN_DESKTOP => 'desktop', BX_DB_HIDDEN_MOBILE => 'mobile-app'] as $iBit => $sName)
            if((int)$iHiddenOn & pow(2, $iBit - 1))
                $aNames[] = $sName;

        return $aNames;
    }

    public function setSubPage($b = true)
    {
        $this->_bSubPage = $b;
    }

    public function setPageCover($bCover = true)
    {
        $this->_aObject['cover'] = (bool)$bCover;
    }

	public function getPageCoverImage($bTranscoder = true)
    {
    	$iId = (int)$this->_aObject['cover_image'];
    	if(empty($iId)) {
    		$iId = (int)getParam('sys_site_cover_common');
    		if(empty($iId))
    			return array();
    	}

    	$aResult = array(
    		'id' => $iId
    	);
    	if($bTranscoder)
    		$aResult['transcoder'] = BX_DOL_TRANSCODER_OBJ_COVER;
    	else 
    		$aResult['object'] = $this->_sStorage;

    	return $aResult;
    }

    /**
     * The page's cover band for the apps, as the site draws it above the page's title and tabs (cover.html): the
     * picture, else the template's art. None where the site draws no page cover: covers off in Studio > Designer >
     * Cover, the page's cover off for this viewer, the home page (its own cover, `cover_home`) and the pages of an
     * entry or a profile, whose cover is the entry's or the profile's (`cover_block`).
     * @return array image (the page's cover picture, else the site's common cover; '' for none) and image_default
     *         (the template's art for a cover without a picture: light and dark URLs); [] for no band
     */
    public function getPageCoverBandAPI()
    {
        $oCover = BxDolCover::getInstance();
        if(!$oCover->isEnabled() || !$this->isPageCover() || $oCover->isCover())
            return [];

        // The owner's own list of a profile's items (owner=1) has the page's own band, as on the site: a page that shows
        // its owner's cover has set it (isCover above).
        if($this instanceof BxBasePageHome || $this instanceof BxBaseModGeneralPageEntry)
            return [];

        $sImage = '';
        if(($aCover = $this->getPageCoverImage()))
            $sImage = (string)BxDolCover::getCoverImageUrl($aCover);

        list($sArtLight, $sArtDark) = BxDolCover::getDefaultArt(BxDolModuleQuery::getInstance()->getModuleByUri($this->_oTemplate->getCode()));

        return [
            'image' => $sImage,
            'image_default' => [
                'light' => $sArtLight,
                'dark' => $sArtDark,
            ],
        ];
    }

    /**
     * The "add" action of this page: the + at the end of a section's title row on the site (cover.html) and the "Add"
     * button the apps draw from `menu.add_url` (getPageAPI), so the two always agree. Only on pages of a content, a
     * context or a profile module with a create page ("Add person" on People: an account with no profile may create
     * one), and only for a viewer who may create that item type (the create page's check).
     * @return array ['url' => absolute URL of the create page, 'title' => "Add organization", 'icon' => Lucide name], or an empty array
     */
    public function getAddEntryAction()
    {
        $sModule = !empty($this->_aObject['module']) ? $this->_aObject['module'] : '';
        if(!$sModule || $sModule == 'system' || !BxDolModuleQuery::getInstance()->isEnabledByName($sModule))
            return [];

        // Not on a page the viewer can't open (an operator's Administration page): the apps show its 403 card there.
        if($this->_isAvailablePage($this->_aObject) !== true || $this->_isVisiblePage($this->_aObject) !== true)
            return [];

        if(!bx_srv('system', 'is_module_content', [$sModule]) && !bx_srv('system', 'is_module_context', [$sModule]) && !bx_srv('system', 'is_module_profile', [$sModule])) {
            return [];
        }

        $oModule = BxDolModule::getInstance($sModule);
        if(!$oModule || !($aAdd = self::getAddEntryParams($oModule)) || !$aAdd['allowed'])
            return [];

        return [
            'url' => bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=' . $aAdd['url'])),
            'title' => $aAdd['title'],
            'icon' => $aAdd['icon'],
        ];
    }

    /**
     * The search this page opens: the search window with the page's scope, from the Search button of its title row (or
     * tab row) on the site, and in the apps from the page's `search` (the section actions in the header on phones, the
     * section's Search on wider screens). A section's pages search their module; a context's pages (a group, an event, a
     * space: its own page or its tabs, `profile_id`) search what is posted in it, its module's tab that module only; a
     * person's pages what they created. Nothing where the module isn't searched (Studio > Search), the section's Search
     * is off, or the viewer may not see the context.
     * @return array ['section' => module or '', 'context' => profile id or 0, 'author' => profile id or 0, 'title' => button label], or an empty array
     */
    public function getSearchAction()
    {
        if(!$this->isSectionSearch())
            return [];

        if($this->_isAvailablePage($this->_aObject) !== true || $this->_isVisiblePage($this->_aObject) !== true)
            return [];

        $oSearch = BxDolSearchUnified::getInstance();
        $sModule = !empty($this->_aObject['module']) ? $this->_aObject['module'] : '';

        // the profile the page is about: its `profile_id`, or the entry a context or profile module's page shows
        $oProfile = false;
        if(($iProfileId = (int)bx_get('profile_id')) > 0)
            $oProfile = BxDolProfile::getInstance($iProfileId);
        else if(($iContentId = (int)bx_get('id')) > 0 && $sModule && $sModule != 'system' && (bx_srv('system', 'is_module_context', [$sModule]) || bx_srv('system', 'is_module_profile', [$sModule])))
            $oProfile = BxDolProfile::getInstanceByContentAndType($iContentId, $sModule);

        $aResult = ['section' => '', 'context' => 0, 'author' => 0, 'title' => ''];
        if($oProfile && ($sProfileModule = $oProfile->getModule()) && $sProfileModule != 'system') {
            if(bx_srv('system', 'is_module_context', [$sProfileModule])) {
                if(!($aContext = $oSearch->getContextInfo($oProfile->id())))
                    return [];
                $aResult['context'] = $aContext['id'];
                $aResult['title'] = _t('_sys_search_action_context', $aContext['title']);
            }
            else if(($aAuthor = $oSearch->getProfileInfo($oProfile->id())) && $oProfile->checkAllowedProfileView() === CHECK_ACTION_RESULT_ALLOWED) {
                $aResult['author'] = $aAuthor['id'];
                $aResult['title'] = _t('_sys_search_action_context', $aAuthor['title']);
            }
        }

        // a module's page: the module, unless it is the context's own module (a group's page searches the group); a system page
        // (Explore, the dashboard) is no section: its search is the header's global one, not the system's "Pages" search
        if($sModule && $sModule != 'system' && ($sModuleTitle = $oSearch->getModuleSearchTitle($sModule)) !== '' && (!$oProfile || $oProfile->getModule() != $sModule)) {
            $aResult['section'] = $sModule;
            if(!$aResult['title'])
                $aResult['title'] = _t('_sys_search_action_section', mb_strtolower($sModuleTitle));
        }

        // a page that is neither a module's nor about a profile: the header's global search is there
        if(!$aResult['section'] && !$aResult['context'] && !$aResult['author'])
            return [];

        return $aResult;
    }

    /**
     * A content or context module's create page and its add label, and whether the viewer may create that item type.
     * @param BxDolModule $oModule
     * @return array ['url' => page URI, 'title' => "Add organization", 'icon' => Lucide name, 'allowed' => bool], or an empty array when the module
     *      has no create page
     */
    public static function getAddEntryParams($oModule)
    {
        $CNF = &$oModule->_oConfig->CNF;

        $sUri = '';
        if(!empty($CNF['URI_ADD_ENTRY']))
            $sUri = $CNF['URI_ADD_ENTRY'];
        else if(!empty($CNF['URI_EDIT_ENTRY']))
            $sUri = str_replace('edit-', 'create-', $CNF['URI_EDIT_ENTRY']);
        if(!$sUri)
            return [];

        // The module's own add icon, which tells its button from the site's Add menu: the icon of the create item in the
        // module's "My" menu (Studio > Navigation; the menu object's item set), a Lucide name, as both the site and the apps
        // draw it. A module without one, or with an uploaded picture or markup there, keeps the plus.
        $sIcon = '';
        if(!empty($CNF['OBJECT_MENU_ACTIONS_MY_ENTRIES']) && ($aMenu = BxDolMenuQuery::getMenuObject($CNF['OBJECT_MENU_ACTIONS_MY_ENTRIES'])) && !empty($aMenu['set_name']))
            $sIcon = trim(BxDolMenuQuery::getMenuItemIconByLink($aMenu['set_name'], 'page.php?i=' . $sUri));
        if(!preg_match('/^[a-z][a-z0-9]*(-[a-z0-9]+)*$/', $sIcon))
            $sIcon = 'plus';

        $sTitle = _t('_sys_txt_add');
        if(!empty($CNF['T']['txt_sample_single']) && ($sSample = _t($CNF['T']['txt_sample_single'])) !== $CNF['T']['txt_sample_single'])
            $sTitle = _t('_sys_txt_add_entry', $sSample);

        // Guests never get it; members exactly as the create page checks them (addDataForm: checkAllowedAdd, which is
        // ACL "create entry" with its count and period limits and, for profiles, the account's profile limit), only
        // checked here: the create page counts the action when the entry is saved. An account with no profile is checked
        // at the Account level, which may create a profile.
        // A module without that ACL action (Channels: made from hashtags) has no button: checking it would stop the page.
        $bAllowed = isLogged() && method_exists($oModule, 'checkAllowedAdd')
            && BxDolAcl::getInstance()->getMembershipActionId('create entry', $oModule->getName())
            && $oModule->checkAllowedAdd() === CHECK_ACTION_RESULT_ALLOWED;

        return [
            'url' => $sUri,
            'title' => $sTitle,
            'icon' => $sIcon,
            'allowed' => $bAllowed,
        ];
    }

    public function getPageCoverParams()
    {
        $aParams = [
            'title' => $this->_getPageTitle(),
            'actions' => '',
            'bx_if:image' => [
                'condition' => false,
                'content' => []
            ],
            'bx_if:icon' => [
                'condition' => false,
                'content' => []
            ],
        ];

        if(($oMenuSubmenu = BxDolMenu::getObjectInstance('sys_site_submenu')) !== false) {
            $aCoverParams = $oMenuSubmenu->getPageCoverParams();
            if(!empty($aCoverParams) && is_array($aCoverParams))
                $aParams = $aCoverParams;
        }

        $aParams['title'] = self::getCustomTitle(isset($aParams['title']) ? $aParams['title'] : '', isset($this->_aObject['cover_title']) ? $this->_aObject['cover_title'] : '');

    	return $aParams;
    }

    /**
     * The page's title with its custom title (Studio > Pages > page > Title > Custom title, `cover_title`): the custom
     * one where it has a translation in the viewer's language, else the page's or its section's own.
     * @param string $sTitle the page's or its section's title
     * @param string $sCustomKey the custom title's language key, '' for none
     * @return string
     */
    public static function getCustomTitle($sTitle, $sCustomKey)
    {
        if(empty($sCustomKey))
            return $sTitle;

        $sCustom = _t($sCustomKey);
        return $sCustom && strcmp($sCustom, $sCustomKey) != 0 ? $sCustom : $sTitle;
    }

    /**
     * Get block title.
     * @return string
     */
    public function getBlockTitle ($aBlock)
    {
        return $this->_replaceMarkers(_t($aBlock['title']), array('block_id' => $aBlock['id']));
    }

    /**
     * Get block description.
     * @return string
     */
    public function getBlockDescription ($aBlock)
    {
        return $this->_replaceMarkers(_t($aBlock['description']), ['block_id' => $aBlock['id']]);
    }

    /**
     * Get block icon.
     * @return string
     */
    public function getBlockIcon ($aBlock)
    {
        return $aBlock['icon'] ?? '';
    }

    /**
     * Get block header icon: the larger icon before the block's title and description. getBlockIcon is the title
     * icon, the small one on the title's line.
     * @return string
     */
    public function getBlockHeaderIcon ($aBlock)
    {
        return $aBlock['header_icon'] ?? '';
    }

    /**
     * Get help control if help is available for the block.
     * @return string
     */
    public function getBlockHelp ($aBlock)
    {
        if(empty($aBlock['help']) || empty(strip_tags(_t($aBlock['help']))))
            return '';

        return $this->_oTemplate->parseHtmlByName('designbox_help.html', array(
            'js_object' => $this->_sJsObjectName,
            'block_id' => $aBlock['id']
        ));
    }

    /**
     * Get code to load block asyncroniously
     * @param $aBlock block code
     * @param $iAsync if greater than 0 the it defines loading indicator for the block
     * @return HTML code string
     */
    public function getBlockAsyncCode($aBlock, $iAsync)
    {
        $aContentPlaceholder = $this->_oQuery->getPageBlockContentPlaceholder($iAsync);
        if (!$aContentPlaceholder)
            return _t('_sys_txt_error_occured');
        $oTemplate = $this->_oTemplate;
        if ('system' != $aContentPlaceholder['module']) {
            $oModule = BxDolModule::getInstance($aContentPlaceholder['module']);
            if (!$oModule)
                return _t('_sys_txt_error_occured');
            $oTemplate = $oModule->_oTemplate;
        }
        return $oTemplate->parseHtmlByName($aContentPlaceholder['template'], $aBlock);
    }

    /**
     * Get page array with all cells and blocks
     */
    /**
     * The view a client records when the page shows (BxDolView::getRecordData), false for a page of no content.
     */
    /**
     * The header for this page's layout and this viewer for the apps (getPageAPI): Designer's layout, the main menu and
     * the toolbar with its button size and shape, and the menu's outline for placeholders while it loads ('' menu: none, and no outline).
     * @return array
     */
    protected function _getHeaderAPI()
    {
        $iType = $this->getType();
        $sMenu = BxDolTemplate::getHeaderMenu($iType);

        $mixedOutline = null;
        if($sMenu !== '' && ($oMenu = BxDolMenu::getObjectInstance($sMenu)) && method_exists($oMenu, 'getOutlineAPI'))
            $mixedOutline = $oMenu->getOutlineAPI();

        // The toolbar's button size and shape, so the apps size its placeholders like its buttons while it loads.
        $sToolbar = BxDolTemplate::getHeaderToolbar($iType);
        $aToolbar = BxDolMenuQuery::getMenuObject($sToolbar);

        return BxDolTemplate::getHeaderLayout($iType) + [
            'menu' => $sMenu,
            'toolbar' => $sToolbar,
            'toolbar_look' => [
                'button_size' => $aToolbar['button_size'] ?? '',
                'button_shape' => $aToolbar['button_shape'] ?? '',
            ],
            'menu_outline' => $mixedOutline,
        ];
    }

    protected function _getViewsRecordData()
    {
        return false;
    }

    /**
     * Web documents can defer width-dependent blocks until the browser measures its screen. Keep page overrides
     * and restore the instance for any other caller in the same request.
     */
    public function getPageForScreenAPI($aBlocks, $sScreen, $bDeferredOnly = false, $bContentOnly = false)
    {
        if (($sScreen !== 'defer' && !in_array($sScreen, self::WEB_API_SCREENS, true)) || BxDolSplash::getPlatformFromRequest() !== 'web')
            return $bContentOnly ? $this->getPageContentAPI($aBlocks) : $this->getPageAPI($aBlocks);

        $sPrevious = $this->_sWebScreen;
        $aPrevious = $this->_aReloadOn;
        $aDeferred = $this->_aDeferredBlocks;
        $bPrevious = $this->_bDeferredOnly;
        try {
            $this->_sWebScreen = $sScreen;
            $this->_aReloadOn = [];
            $this->_aDeferredBlocks = [];
            $this->_bDeferredOnly = $bDeferredOnly && $sScreen !== 'defer';
            $aPage = $bContentOnly ? $this->getPageContentAPI($aBlocks) : $this->getPageAPI($aBlocks);
            if ($this->_aReloadOn && isset($aPage['elements'])) {
                $aPage['reload_on'] = array_values($this->_aReloadOn);
            }
            if ($this->_aDeferredBlocks && isset($aPage['elements'])) {
                $aPage['deferred_blocks'] = $this->_aDeferredBlocks;
            }
            return $aPage;
        } finally {
            $this->_sWebScreen = $sPrevious;
            $this->_aReloadOn = $aPrevious;
            $this->_aDeferredBlocks = $aDeferred;
            $this->_bDeferredOnly = $bPrevious;
        }
    }

    /** A nested page renders in the parent's screen context. Keep the positions in the destination cell. */
    protected function getSubpageCellAPI($oPage, $sSource, $sDestination)
    {
        $aPage = $oPage instanceof BxBasePage
            ? $oPage->getPageForScreenAPI([], $this->_sWebScreen, $this->_bDeferredOnly, true)
            : $oPage->getPageContentAPI();
        if (!empty($aPage['reload_on']))
            $this->_aReloadOn += array_intersect(self::WEB_API_SCREENS, $aPage['reload_on']);

        foreach ($aPage['deferred_blocks'] ?? [] as $sTier => $aCells)
            if (isset($aCells[$sSource]))
                $this->_aDeferredBlocks[$sTier][$sDestination] = $aCells[$sSource];

        return $aPage['elements'][$sSource] ?? [];
    }

    public function getPageAPI ($aBlocks = [])
    {
        if(!defined('BX_API_PAGE'))
            define('BX_API_PAGE', true);

        $aGetParams = bx_get('params');
        $bGetParams = $aGetParams !== false;

        $sQueryString = '';
        if($bGetParams && !empty($aGetParams[2]) && ($_aGetParams = json_decode($aGetParams[2], true)) && is_array($_aGetParams)) {
            $sQueryString = http_build_query($_aGetParams);

            parse_str($sQueryString, $aQueryString);
            $_GET = array_merge($_GET, $aQueryString);
        }

        $bLogged = isLogged();
        $bIsAvailable = $this->_isAvailablePage($this->_aObject);
        $bIsVisible = $this->_isVisiblePage($this->_aObject);
        //TODO: If page isn't Available or isn't Visible then we should exit with related Error Codes immediately.

        // A site locked from guests (sys_lock_from_unauthenticated) opens them its exception pages only: page.php sends them
        // to the login form, clients (NEO and link previews made from it) get 403 and nothing of the page's content.
        $bIsLocked = self::isLockedFromUnauthenticated($this->_aObject['uri']);
        if($bIsLocked)
            $bIsVisible = false;

        // Clients (NEO link previews among them) get nothing of the content of a page the viewer can't open.
        $bIsAllowed = $bIsAvailable === true && $bIsVisible === true;

        $sMetaTitle = $bIsAllowed ? $this->_getPageMetaTitle() : '';
        $sName = $bIsAllowed ? $this->_getPageTitle() : getParam('site_title');
        $sMetaImage = $bIsAllowed ? $this->_getPageMetaImage() : '';
        $aMetaImage = $sMetaImage ? $this->getMetaImageInfo($sMetaImage) : [];
        $sUri = $this->_aObject['uri'];
        $sUrl = ($bGetParams && !empty($aGetParams[0]) ? $aGetParams[0] : $sUri) . ($sQueryString != '' ? '?' . $sQueryString : '');
        $sModule = $this->getModule();
        // A guest's home is the splash where Studio > Designer > Splash turns it on for the asking app (X-Neo-Platform).
        $sSplashPlatform = BxDolSplash::getPlatformFromRequest();
        $bSplash = !$bLogged && $sUri == 'home' && BxDolSplash::getInstance()->isEnabledForApp($sSplashPlatform);

        // A closed page has no blocks either: the blocks of a pending entry show it, NEO shows the error by page_status.
        // A guest's home also has its sign-in and join blocks while they are off for the apps, marked `splash_only`: the
        // splash draws them, also one an app forces on itself (NEO's `layout.use_splash_page`), the home page doesn't.
        $aSourcesOff = !$bLogged && $sUri == 'home' ? BxDolSplash::AUTH_BLOCKS : [];
        $aElements = $bIsAllowed ? $this->getPageBlocksAPI($aBlocks, $aSourcesOff) : [];

        if(!$bLogged && !in_array($sUri, ['home', 'login', 'create-account']) && ($sAutoProfile = getParam('sys_account_default_profile_type'))) {
            $sRedirect = getParam($sAutoProfile . '_redirect_aadd');
            if($sRedirect == 'last') {
                $aAutoProfileConfig = bx_srv($sAutoProfile, 'module_config');
                if($sUri != ($aAutoProfileConfig['URI_ADD_ENTRY'] ?? ''))
                    BxDolSession::getInstance()->setValue('custom-referrer', $sUrl);
            }
        }

        $a = [
            'id' => $this->_aObject['id'],
            'title' => $sMetaTitle ? $sMetaTitle : $sName,
            'name' => $sName,
            'description' => $bIsAllowed ? htmlspecialchars(BxTemplFunctions::getInstance()->getMetaText($this->_getPageMetaDesc()), ENT_QUOTES | ENT_HTML5, 'UTF-8') : '',
            'keywords' => $bIsAllowed ? $this->_getPageMetaKeywords() : '',
            'image' => $sMetaImage,
            // Link preview data clients can't make of the fields above.
            'meta' => [
                'image_width' => (int)($aMetaImage['width'] ?? 0),
                'image_height' => (int)($aMetaImage['height'] ?? 0),
                'card' => $sMetaImage ? ($aMetaImage['card'] ?? 'summary_large_image') : 'summary',
                'og_type' => $bIsAllowed ? $this->_getPageMetaType() : 'website',
                // The page's rule for search engines (Studio > Pages > page > Robots meta), such as 'noindex'.
                'robots' => $this->_getPageMetaRobots(),
            ],
            'uri' => $sUri,
            'url' => $sUrl,
            'author' => $this->_aObject['author'],
            'added' => $this->_aObject['added'],
            'module' => $sModule,
            // The page's own content, for the apps to record its view once it shows (TemplViewServices::record).
            'views' => $bIsAllowed ? ($this->_getViewsRecordData() ?: null) : null,
            'type' => $this->getType (),
            // The header for this page's layout and this viewer, as Designer sets it: its width and where the main menu sits.
            // `menu`: the header's main menu for this viewer (Designer > Settings > Page, header and footer > Menu): a menu
            // object, or '' when the header shows none.
            // `menu_outline`: that menu's outline (BxBaseMenu::getOutlineAPI), for placeholders shaped like it while it loads.
            'header' => $this->_getHeaderAPI(),
            // The footer for this page's layout and this viewer, as Designer sets it: as wide as the page's content, or the window.
            'footer' => BxDolTemplate::getFooterLayout($this->getType()),
            // How wide the page's content is for this viewer, as Designer sets it: pixels, or 'full'.
            'page_width' => BxDolTemplate::getPageWidth($this->getType()),
            // The favicons uploaded in Designer (fav, svg, dark: '' for each one not uploaded), for the apps' browser tabs,
            // and its home screen icon for Apple devices (apple).
            'icons' => array_merge(BxTemplFunctions::getUploadedFaviconUrls(), ['apple' => BxTemplFunctions::getUploadedAppleIconUrl()]),
            // The site's own mark and logo, light and dark (null for each the site has none of: the apps draw UNA's).
            'logo' => BxBaseApiV2System::logos(),
            // The accent Designer picked (step => "r g b", NEO's --accent-*), or null for the default blue.
            'accent' => BxDolDesigns::getAccentScale() ?: null,
            // Web Liquid Glass optics Designer set (Studio > Designer > Settings > Glass buttons), or null for the default iOS 27 vertical frosted preset.
            'glass' => BxDolDesigns::getWebGlassSettings() ?: null,
            // The other sign-in methods turned on in Studio, for the apps' sign-in buttons (empty for a member).
            'auths' => BxDolService::call('system', 'get_auths_api', [], 'TemplServiceLogin'),
            'layout' => $bSplash ? 'splash' : str_replace('.html', '', $this->_aObject['template']),
            'layout_parsed' => !is_numeric(trim(current(array_keys($aElements)), 'cell_')),
            'cover_block' => '',
            'cover' => $this->_aObject['cover'],
            // Where the cover is hidden: phone, tablet, desktop, mobile-app.
            'cover_hidden_on' => self::getHiddenOnNamesAPI($this->getPageCoverHiddenOn()),
            // Who sees the page's title, as `cover` (0 none, 1 all, 2 guests, 3 members), apart from the cover; a page
            // whose title was never set gets its cover's.
            'title_show' => $this->getPageTitleMode(),
            // Where the page's title is hidden: phone, tablet, desktop, mobile-app.
            'title_hidden_on' => self::getHiddenOnNamesAPI($this->getPageTitleHiddenOn()),
            'menu_top' => '',
            'menu' => '',
            'menu_bottom' => '',
            'menu_add' => '',
            'config' => $this->_aObject['config_api'],
            'elements' => $aElements
        ];

        // Match the guest browser tab without changing the heading or link preview.
        if(!$bLogged && $bIsAllowed) {
            $sDocumentTitle = strip_tags((string)$sMetaTitle);
            if($sDocumentTitle === '')
                $sDocumentTitle = strip_tags((string)$sName);
            $a['meta']['document_title'] = bx_process_output(BxDolTemplate::getInstance()->getPageTitleWithSite($sDocumentTitle));
            if($sCanonicalPath = $this->_getGuestCanonicalPath())
                $a['meta']['canonical_path'] = $sCanonicalPath;
            elseif(($sBrowseQuery = $this->getGuestBrowseCanonicalQuery()) !== null)
                $a['meta']['browse_canonical_query'] = $sBrowseQuery;
        }

        // What the operator's edit mode may do on the page, in the apps as on the site.
        if($bIsAllowed && ($aInplace = self::getInplaceEditAPI()))
            $a['inplace'] = $aInplace;

        // The splash UNA draws for the app: its code (markers as placeholders, see BxDolSplash), unless there is none.
        if($bSplash)
            $a['splash'] = BxDolSplash::getInstance()->getSplashAPI($sSplashPlatform);

        $sMenuTop = getParam('sys_api_menu_top');
        if (!empty($sMenuTop) && ($oMenuTop = BxDolMenu::getObjectInstance($sMenuTop)) !== false)
            $a['menu_top'] = $oMenuTop->getCodeAPI();

        if (($oMenuSubmenu = BxDolMenu::getObjectInstance('sys_site_submenu')) !== false) {
            if(($sSubmenu = $this->getSubMenu()) !== '')
                $oMenuSubmenu->setObjectSubmenu($sSubmenu, []);

            $a['menu'] = $oMenuSubmenu->getCodeAPI();
            $bModuleEntries = $sModule && $sModule != 'system' && (bx_srv('system', 'is_module_content', [$sModule]) || bx_srv('system', 'is_module_context', [$sModule]));
            $bModuleProfiles = !$bModuleEntries && $sModule && $sModule != 'system' && bx_srv('system', 'is_module_profile', [$sModule]);
            if(($bModuleEntries || $bModuleProfiles) && ($oModule = BxDolModule::getInstance($sModule))) {
                $CNF = &$oModule->_oConfig->CNF;

                // Section name and icon for NEO's sidebar title; profile modules (Persons) get them too. The title is the
                // section's own (the selected site menu item, "People", as UNA's cover shows it), else the module's.
                $aSectionCover = $oMenuSubmenu->getPageCoverParams();
                $aMenuAdd = [
                    'name' => $oModule->getName(),
                    'title' => !empty($aSectionCover['title']) ? $aSectionCover['title'] : BxDolModule::getTitle($oModule->_oConfig->getUri()),
                    'icon' => !empty($CNF['ICON']) ? $CNF['ICON'] : '',
                ];

                // "Add" button: content and context entries and profiles ("Add person" on People). `add_url` also gives the
                // section its Search in the apps, so it stays for a viewer who may not add: `add_allowed` hides the button then.
                // The site draws the same button from the same data (getAddEntryAction, cover.html).
                if($aAdd = self::getAddEntryParams($oModule)) {
                    $aMenuAdd['add_url'] = $aAdd['url'];
                    $aMenuAdd['add_title'] = $aAdd['title'];
                    $aMenuAdd['add_icon'] = $aAdd['icon'];
                    $aMenuAdd['add_allowed'] = $aAdd['allowed'];
                }

                $a['menu'] = array_merge($a['menu'], $aMenuAdd);
            }
        }

        // The page's Search: the search window with the page's scope (getSearchAction), as the site's Search button,
        // in the modules the apps search (sys_api_search_sections).
        // A page without one says so (null): the apps then add no Search of their own (they guess one for an older UNA).
        BxDolSearchUnified::getInstance()->setApiSections(true);
        $aSearch = $this->getSearchAction();
        $a['search'] = $aSearch ? $aSearch : null;
        if(isset($a['menu']) && is_array($a['menu']))
            $a['menu']['search'] = $a['search'];

        // The words of the apps' own landing pages (the home splash, Sign up), in the viewer's language, so Studio's
        // language strings reach them; a project's own text in the app wins.
        $aTexts = [];
        if($sUri == 'home')
            $aTexts = ['title' => '_sys_txt_splash_title', 'text' => '_sys_txt_splash_slogan'];
        else if($sUri == 'create-account')
            $aTexts = ['title' => '_sys_txt_join_title', 'text' => '_sys_txt_join_text', 'title_invite' => '_sys_txt_join_title_invite', 'text_invite' => '_sys_txt_join_text_invite'];
        if($aTexts)
            $a['texts'] = self::getTranslatedTextsAPI($aTexts);
        // The home page's tagline: the site's description while the splash shows it ({site_description}).
        if($sUri == 'home' && ($sTagline = BxDolSplash::getInstance()->getTagline()) !== '')
            $a['texts']['text'] = $sTagline;

        // The title UNA's cover shows (the selected site menu item for a section, else the page's), for the apps' header.
        // HTML-escaped like `title`.
        if($bIsAllowed) {
            $aCoverParams = $this->getPageCoverParams();
            $a['cover_title'] = isset($aCoverParams['title']) ? (string)$aCoverParams['title'] : '';

            // The band UNA's cover draws above the page's title and tabs, for the apps to draw the same.
            if(($aCoverBand = $this->getPageCoverBandAPI()))
                $a['cover_band'] = $aCoverBand;
        }
    
        /**
         * Profile/Context view page.
         */
        if(!$bIsLocked && isset($this->_aProfileInfo)) {
            $oProfileModule = BxDolModule::getInstance($this->_aProfileInfo['type']);
            if($oProfileModule !== null)
                $aProfileContentInfo = $oProfileModule->_oDb->getContentInfoById($this->_aProfileInfo['content_id']);

            if(!empty($aProfileContentInfo) && is_array($aProfileContentInfo)) {
                $CNF = &$oProfileModule->_oConfig->CNF;

                /**
                 * Process page cover with related menus and lists.
                 * A profile the viewer can't open shows no cover: it carries the profile info and the original cover image.
                 */
                if($bIsAllowed && BxDolCover::getInstance($this)->isCover())
                    $a['cover_block'] = $oProfileModule->getCoverBlockAPI($aProfileContentInfo);
                
                /**
                 * Process page mange menu.
                 */
                if(($oMenuManage = BxDolMenu::getObjectInstance('sys_site_manage')) !== false) {
                    if(!empty($CNF['FIELD_ID']))
                        $oMenuManage->setContentId($aProfileContentInfo[$CNF['FIELD_ID']]);

                    $aObjectManage = [];
                    if(!empty($CNF['OBJECT_MENU_MANAGE_VIEW_ENTRY']))
                        $aObjectManage = [$CNF['OBJECT_MENU_MANAGE_VIEW_ENTRY']];
                    else if(!empty($CNF['OBJECT_MENU_ACTIONS_VIEW_ENTRY_MORE']))
                        $aObjectManage = [$CNF['OBJECT_MENU_ACTIONS_VIEW_ENTRY_MORE'], true];

                    call_user_func_array([$oMenuManage, 'setObjectManage'], $aObjectManage);

                    $aMenuManage = $oMenuManage->getCodeAPI();
                    // Into the profile's cover only: the owner's own list (owner=1) has none, the page's own band instead.
                    if(!empty($aMenuManage) && is_array($aMenuManage) && is_array($a['cover_block'])) {
                        if(isset($a['cover_block'], $a['cover_block']['actions_menu']) && is_array($a['cover_block']['actions_menu']))
                            $a['cover_block']['actions_menu']['items'] = array_merge($a['cover_block']['actions_menu']['items'], $aMenuManage['items']);
                        else
                            $a['cover_block']['actions_menu'] = $aMenuManage;
                    }
                }
            }
        }

        if($bLogged && ($o = BxDolProfile::getInstance()) !== false) {
            $iLogged = $o->id();

            $a['user'] = BxDolProfile::getDataForPage($o);

            if(($sContextSwitcher = getParam('sys_api_context_switcher')) && ($sContextConnection = getParam('sys_api_context_connection'))) {
                $aCpIds = bx_srv($sContextSwitcher, 'get_participating_profiles', [$iLogged, ($sContextConnection != 'participants' ? $sContextConnection : false)]);

                $aContexts = [];
                foreach($aCpIds as $iCpId) {
                    $aProfileData = BxDolProfile::getData($iCpId); 
                    if($aProfileData['display_name'] === false && $aProfileData['url'] === false )
                        continue;

                    $aContexts[] = $aProfileData;
                }

                $aInvitedTo = [];
                if(($aInvitations = bx_srv($sContextSwitcher, 'invitations', [$iLogged, true])) && is_array($aInvitations))
                    foreach($aInvitations as $aInvitation)
                        $aInvitedTo[] = BxDolProfile::getData($aInvitation['group_profile_id']);

                $aCurrent = [];
                if(($iId = bx_get('id')) !== false) {
                    $aInfo = bx_srv($sModule, 'get_info', [(int)$iId, false]);

                    if($aInfo && (($iValue = (int)($aInfo['allow_view_to'] ?? 0)) || ($iValue = (int)($aInfo['object_privacy_view'] ?? 0)))) {
                        $mixedContext = false;
                        if($iValue < 0) {
                            $aContext = BxDolProfileQuery::getInstance()->getInfoById(abs($iValue));
                            if($aContext && $aContext['type'] == $sContextSwitcher)
                                $mixedContext = (int)$aContext['id'];
                        }
                        else if($sModule == $sContextSwitcher)
                            $mixedContext = BxDolProfile::getInstanceByContentAndType((int)$aInfo['id'], $sModule);

                        if($mixedContext !== false)
                            $aCurrent = BxDolProfile::getData($mixedContext);
                    }
                }
                else if(($iContextPid = bx_get('profile_id')) !== false && ($oContext = BxDolProfile::getInstance($iContextPid)) !== false)
                    $aCurrent = BxDolProfile::getData($oContext);

                $_sSample = '_' . $sContextSwitcher . '_txt_sample_single';
                $sSample = _t($_sSample);
                if(strcmp($_sSample, $sSample) == 0)
                    $sSample = _t('_Context');

                $a['context'] = [
                    'list' => $aContexts,
                    'invitations' => $aInvitedTo,
                    'current' => $aCurrent,
                    'links' => []
                ];

                if(bx_srv($sContextSwitcher, 'check_allowed', ['add']) === CHECK_ACTION_RESULT_ALLOWED)
                    $a['context']['links'][] = [
                        'title' => _t('_api_create_context', $sSample),
                        'icon' => 'Plus',
                        'url' => bx_api_get_relative_url(bx_srv($sContextSwitcher, 'get_link_add'))
                    ];
            }
        }

        // A locked page is 403 whatever it holds: a 404 would tell guests which entries exist.
        if($bIsLocked)
            $a['page_status'] = 403;
        else if($bIsAvailable !== true)
            $a['page_status'] = 404;
        else if($bIsVisible !== true) {
            $a['page_status'] = 403;
            if(!$bLogged && (($_SERVER['HTTP_X_NEO_GUEST_LIST'] ?? '') === '1' || ($_SERVER['HTTP_X_NEO_PLATFORM'] ?? '') === 'web')) {
                // Use the Studio page definition. A module can replace the instance title with private content.
                $aDefinition = BxDolPageQuery::getPageObject($this->_sObject);
                $sKey = $aDefinition['title'] ?? '';
                $a['guest_access'] = self::getGuestPageAccessAPI($sKey === ($this->_aObject['title'] ?? '') ? $sKey : '');
            }
        }

        return array_merge($a, [
            'version' => ($sVersion = bx_get_ver()) && $sVersion == BX_DOL_VERSION ? $sVersion : 'invalid',
            // Interface sounds settings ride along with every page, so the apps never wait on them to play a sound.
            'sounds' => BxDolSounds::getInstance()->getConfig(),
            'ts' => time()
        ]);
    }

    /** Same guest prompt as the web page. Never include a title or reason from the closed content. */
    public static function getGuestPageAccessAPI($sTitleKey = '')
    {
        $aState = BxDolAcl::getDenialStateByLevel(MEMBERSHIP_ID_NON_MEMBER, _t('_sys_txt_access_denied_guest_page'));
        foreach($aState['buttons'] as $i => $aButton)
            $aState['buttons'][$i]['link'] = bx_api_get_relative_url($aButton['link'], 'page.php?i=');

        $aPrompt = array_intersect_key($aState, array_flip(['icon', 'title', 'text', 'buttons']));
        if (preg_match('/^_[a-zA-Z0-9_-]+$/D', $sTitleKey)) {
            $sTitle = _t($sTitleKey);
            if ($sTitle !== $sTitleKey && trim($sTitle) !== '' && !str_contains($sTitle, '{') && strip_tags($sTitle) === $sTitle)
                $aPrompt['page_heading'] = $sTitle;
        }
        return $aPrompt;
    }

    /**
     * The strings of the language keys in $aKeys (field => key), in the viewer's language. A string the site's
     * language doesn't have comes back from _t as its key: it is left out, so the app uses its own words.
     */
    public static function getTranslatedTextsAPI($aKeys)
    {
        $aTexts = [];
        foreach($aKeys as $sField => $sKey)
            if(($sText = _t($sKey)) !== $sKey)
                $aTexts[$sField] = $sText;

        return $aTexts;
    }

    public function getPageContentAPI($aBlocks = [])
    {
        $sModule = $this->getModule();

        // A page the viewer can't open (a pending or private entry, a private list) gives out neither its title nor its blocks, as in getPageAPI.
        // A page a site locked from guests covers is 403 for them, whatever it holds.
        $bIsLocked = self::isLockedFromUnauthenticated($this->_aObject['uri']);
        $bIsAllowed = !$bIsLocked && $this->_isAvailablePage($this->_aObject) === true && $this->_isVisiblePage($this->_aObject) === true;

        return [
            'module' => $sModule,
            'title' => $bIsAllowed ? ($this->_getPageMetaTitle() ?: $this->_getPageTitle()) : getParam('site_title'),
            'elements' => $bIsAllowed ? $this->getPageBlocksAPI($aBlocks) : [],
        ] + ($bIsLocked ? ['page_status' => 403] : []);
    }

    /**
     * `module:method` of a service block, empty for any other block.
     */
    protected static function getBlockServiceSource($aBlock)
    {
        if(($aBlock['type'] ?? '') != 'service') {
            return '';
        }

        $aContent = @unserialize($aBlock['content']);
        return is_array($aContent) && isset($aContent['module'], $aContent['method']) ? $aContent['module'] . ':' . $aContent['method'] : '';
    }

    // Only whole-block rules can suppress a service. Title, padding and background
    // visibility do not affect its content. The usual access checks always run first.
    private function skipWebBlock($aBlock, $aBlocks, $sCell, $iPosition)
    {
        $aHidden = empty($aBlock['hidden_on']) ? [] : self::getHiddenOnNamesAPI($aBlock['hidden_on']);
        $aVisible = array_diff(self::WEB_API_SCREENS, $aHidden);
        if (count($aVisible) === count(self::WEB_API_SCREENS)) {
            return $this->_bDeferredOnly;
        }

        $bSkip = !in_array($this->_sWebScreen, $aVisible, true);
        if ($bSkip && !$this->_bDeferredOnly && (!$aBlocks || in_array(self::getApiBlockSource($aBlock), $aBlocks, true))) {
            if ($this->_sWebScreen === 'defer') {
                // Positions count the common blocks actually returned in this cell.
                foreach ($aVisible as $sScreen) {
                    $this->_aDeferredBlocks[$sScreen][$sCell][$aBlock['id']] = $iPosition;
                }
            } else {
                $this->_aReloadOn += $aVisible;
            }
        }
        return $bSkip;
    }

    private static function getApiBlockSource($aBlock)
    {
        return match ($aBlock['type']) {
            'service' => self::getBlockServiceSource($aBlock),
            'custom' => $aBlock['content'],
            default => 'system:block_' . $aBlock['id']
        };
    }

    /**
     * The page's blocks for the apps, by cell.
     * @param array $aBlocks only these blocks (`module:method` of a service block, a custom block's content, `system:block_<id>`)
     * @param array $aSourcesOff these service blocks also while they are off for the apps (`active_api`), marked
     *              `splash_only` (the guest home's sign-in blocks, BxDolSplash::AUTH_BLOCKS)
     */
    public function getPageBlocksAPI($aBlocks = [], $aSourcesOff = [])
    {
        $aHiddenOn = [
            pow(2, BX_DB_HIDDEN_PHONE - 1) => 'phone',
            pow(2, BX_DB_HIDDEN_TABLET - 1) => 'tablet',
            pow(2, BX_DB_HIDDEN_DESKTOP - 1) => 'desktop',
            pow(2, BX_DB_HIDDEN_MOBILE - 1) => 'mobile-app'
        ];
        $aFieldsUnset = ['object', 'cell_id', 'title_system', 'class', 'submenu', 'tabs', 'async', 'visible_for_levels', 'type', 'text', 'text_updated', 'cache_lifetime', 'active', 'active_api', 'copyable', 'deletable', 'order'];

        $bBlocks = !empty($aBlocks) && is_array($aBlocks);

        $bSourcesOff = !empty($aSourcesOff) && is_array($aSourcesOff);

        // Blocks the operator can edit in place say so: `inplace_edit` is their type, raw, html or lang.
        $bInplaceEdit = self::isInplaceEditAllowed();

        $aCells = $this->_oQuery->getPageBlocks(true, $bSourcesOff);
        foreach($aCells as $sKey => &$aCell) {
            $iPosition = 0;
            foreach($aCell as $i => &$aBlock) {
                $bSplashOnly = $bSourcesOff && (int)$aBlock['active_api'] != 1;
                if($bSplashOnly && !in_array(self::getBlockServiceSource($aBlock), $aSourcesOff, true)) {
                    unset($aCells[$sKey][$i]);
                    continue;
                }

                if(!$this->_isVisibleBlock($aBlock)) {
                    unset($aCells[$sKey][$i]);
                    continue;
                }

                if ($this->_sWebScreen && $this->skipWebBlock($aBlock, $bBlocks ? $aBlocks : [], $sKey, $iPosition)) {
                    unset($aCells[$sKey][$i]);
                    continue;
                }

                $this->processPageBlock($aCells[$sKey][$i], true);
                $aBlock = $aCells[$sKey][$i];

                $sSource = self::getApiBlockSource($aBlock);
                if($bBlocks && !in_array($sSource, $aBlocks)) {
                    unset($aCells[$sKey][$i]);
                    continue;
                }

                if(($sK = 'config_api') && !empty($aBlock[$sK])) {
                    $aConfigApi = json_decode($aBlock[$sK], true);
                    if(!empty($aConfigApi) && is_array($aConfigApi))
                        $aBlock[$sK] = $aConfigApi;
                }
                
                if(($sK = 'help') && !empty($aBlock[$sK]))
                    $aBlock[$sK] = _t($aBlock[$sK]);

                $mBlock = $aBlock['content'];
                if(($sFunc = '_getBlock' . bx_gen_method_name($aBlock['type'])) && method_exists($this, $sFunc))
                    $mBlock = $this->$sFunc($aBlock); 

                if(empty($mBlock)) {
                    unset($aCells[$sKey][$i]);
                    continue;
                }

                $sIcon = '';
                if(($sIcon = $this->getBlockIcon($aBlock))) {
                    list($sIcon, $sIconUrl, $sIconA, $sIconHtml) = $this->_oTemplate->getTemplateFunctions()->getIcon($sIcon);
                    
                    if($sIcon)
                        $sIcon = BxDolIconset::getObjectInstance()->getIcon($sIcon);
                    else if($sIconHtml)
                        $sIcon = $sIconHtml;
                }

                $sHeaderIcon = '';
                if(($sHeaderIcon = $this->getBlockHeaderIcon($aBlock))) {
                    list($sHeaderIcon, $sIconUrl, $sIconA, $sIconHtml) = $this->_oTemplate->getTemplateFunctions()->getIcon($sHeaderIcon);

                    if($sHeaderIcon)
                        $sHeaderIcon = BxDolIconset::getObjectInstance()->getIcon($sHeaderIcon);
                    else if($sIconHtml)
                        $sHeaderIcon = $sIconHtml;
                }

                $aCells[$sKey][$i] = array_merge($aCells[$sKey][$i], [
                    'title' => isset($mBlock['title']) ? $mBlock['title'] : $this->getBlockTitle($aBlock),
                    'description' => isset($mBlock['description']) ? $mBlock['description'] : $this->getBlockDescription($aBlock),
                    'icon' => $sIcon,
                    'header_icon' => $sHeaderIcon,
                    'content' => isset($mBlock['content']) ? $mBlock['content'] : $mBlock,
                    'menu' => isset($mBlock['menu']) ? $mBlock['menu'] : '',
                    'source' => $sSource
                ]);

                // Off for the apps, sent for the splash only.
                if($bSplashOnly) {
                    $aCells[$sKey][$i]['splash_only'] = true;
                }

                if(($sK = 'hidden_on') && !empty($aBlock[$sK])) {
                    $aHoResults = [];
                    foreach($aHiddenOn as $iHiddenOn => $sHiddenOn)
                        if((int)$aBlock[$sK] & $iHiddenOn)
                            $aHoResults[] = $sHiddenOn;

                    $aCells[$sKey][$i][$sK] = $aHoResults;
                }
                else 
                    $aCells[$sKey][$i][$sK] = false;

                // Where its title, background or padding is hidden (Studio), for the apps' design box per screen size.
                foreach(BxDolPageDesignbox::PARTS as $sPart)
                    $aCells[$sKey][$i][$sPart . '_hidden_on'] = !empty($aBlock[$sPart . '_hidden_on']) ? self::getHiddenOnNamesAPI($aBlock[$sPart . '_hidden_on']) : false;
                // Its title and padding sizes (Studio): '' (regular), 'compact' or 'large'.
                foreach(BxDolPageDesignbox::SIZED_PARTS as $sPart) {
                    $aCells[$sKey][$i][$sPart . '_size'] = BxDolPageDesignbox::getSize($aBlock, $sPart);
                }

                if($bInplaceEdit && self::isInplaceEditType($aBlock['type']))
                    $aCells[$sKey][$i]['inplace_edit'] = $aBlock['type'];

                ++$iPosition;
                $aCells[$sKey][$i] = array_diff_key($aCells[$sKey][$i], array_flip($aFieldsUnset));
            }
        }

        return array_map('array_values', $aCells);
    }

    /**
     * A block that draws a heading of its own (the Sign up page's picture and words) is the page's heading, wherever
     * it stands on the page: the blocks' code is looked through before any block's title is made the heading
     * (_setBlockTitleAsHeading), so a block titled as the page keeps its `<h2>` also when it comes first, as after an
     * operator moves the blocks in Studio.
     * @param array $aCodes the code of the page's blocks in their design boxes
     */
    protected function _setHeadingBlockByContent($aCodes)
    {
        if($this->_bHeadingBlock || $this->isPageTitle())
            return;

        foreach($aCodes as $sCode) {
            if(!is_string($sCode) || !preg_match('/<h1[\s>]/i', $sCode))
                continue;

            $this->_bHeadingBlock = true;
            BxDolCover::getInstance()->setPageHasHeading();
            return;
        }
    }

    /**
     * Get page code vars
     * @return string
     */
    protected function _getPageCodeVars ()
    {
    	$aHiddenOn = array(
            pow(2, BX_DB_HIDDEN_PHONE - 1) => 'bx-def-media-phone-hide',
            pow(2, BX_DB_HIDDEN_TABLET - 1) => 'bx-def-media-tablet-hide',
            pow(2, BX_DB_HIDDEN_DESKTOP - 1) => 'bx-def-media-desktop-hide',
            pow(2, BX_DB_HIDDEN_MOBILE - 1) => 'bx-def-mobile-app-hide'
        );

        $aVars = array (
            'page_id' => 'bx-page-' . $this->_aObject['uri'],
            'bx_if:show_layout_row_dump' => array(
                'condition' => false,
                'content' => array()
            )
        );
        $aBlocks = $this->_oQuery->getPageBlocks();
        // Every block's code first: which block holds the page's heading is known only once all are drawn.
        $aCodes = [];
        foreach ($aBlocks as $sKey => $aCell) {
            foreach ($aCell as $i => $aBlock) {
                $this->processPageBlock($aBlock, false);

                // Drawing a block may change it (a service that returns a class for its container): kept after.
                $aCodes[$sKey . ':' . $i] = $this->_getBlockCodeWithCache($aBlock, $aBlock['async']);
                $aBlocks[$sKey][$i] = $aBlock;
            }
        }
        $this->_setHeadingBlockByContent($aCodes);

        foreach ($aBlocks as $sKey => $aCell) {
            $sCell = '';
            foreach ($aCell as $i => $aBlock) {
                $sContentWithBox = $aCodes[$sKey . ':' . $i];
                if($sContentWithBox)
                    $sContentWithBox = $this->_setBlockTitleAsHeading($aBlock, $sContentWithBox);

            	$sClassAdd = '';
                if(!empty($aBlock['class']))
                    $sClassAdd .= ' ' . $aBlock['class'];

                if(!empty($aBlock['hidden_on']))
                    foreach($aHiddenOn as $iHiddenOn => $sHiddenOnClass)
                        if((int)$aBlock['hidden_on'] & $iHiddenOn)
                            $sClassAdd .= ' ' . $sHiddenOnClass;

                // Its title, background or padding hidden on some screen sizes (Studio).
                if(($sDesignboxClasses = BxDolPageDesignbox::getHiddenOnClasses($aBlock)))
                    $sClassAdd .= ' ' . $sDesignboxClasses;

                // Its title and padding sizes, compact or large (Studio).
                $sSizeClasses = BxDolPageDesignbox::getSizeClasses($aBlock);
                if($sSizeClasses) {
                    $sClassAdd .= ' ' . $sSizeClasses;
                }

                if ($sContentWithBox)
                    $sCell .= $this->_oTemplate->parseHtmlByName('designbox_container.html', array(
                        'class_add' => $sClassAdd,
                        'bx_if:show_html_id' => array(
                            'condition' => true,
                            'content' => array(
                                'html_id' => 'bx-page-block-' . $aBlock['id']
                            ),
                        ),
                        'content' => $sContentWithBox
                    ));
            }
            $aVars[$sKey] = $sCell;
        }

        // A one-column page with nothing to show this viewer (Explore for guests without Timeline)
        // says so, as the apps do, instead of a blank area under the cover.
        if((int)$this->_aObject['cells_number'] == 1 && isset($aVars['cell_1']) && trim($aVars['cell_1']) === '')
            $aVars['cell_1'] = MsgBox(_t('_Empty'));

        return $aVars;
    }

    /**
     * Process block values, especially if someting need to be overrided 
     */
    protected function processPageBlock(&$aBlock, $bApi = false) 
    {

    }

    /**
     * Get page code only.
     * @return string
     */
    protected function _getPageCode ()
    {
        $aVars = $this->_getPageCodeVars ();
        return $this->_oTemplate->parseHtmlByName($this->_aObject['template'], $aVars);
    }

    /**
     * Get one block code only.
     * @return string
     */
    protected function _getBlockOnlyCode ($iBlockId)
    {
        if (!($aBlock = $this->_oQuery->getPageBlock((int)$iBlockId)))
            return '';
        return $this->_getBlockCodeWithCache($aBlock, 0);
    }


    protected function _getBlockCodeWithCache(&$aBlock, $iAsync = 0)
    {
        if (bx_is_dbg() || !getParam('sys_pb_cache_enable') || !$aBlock['cache_lifetime'] || $iAsync || (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST')) {
            $sBlockCode = $this->_getBlockCode($aBlock, $iAsync);
        }
        else {
            $oCache = $this->_getBlockCacheObject();
            $sKey = $this->_getBlockCacheKey(false, $aBlock);
            $sKeyCssJs = 'cssjs_' . $sKey;

            $mixedRet = $oCache->getData($sKey, $aBlock['cache_lifetime']);
            $aRetCssJs = $oCache->getData($sKeyCssJs, $aBlock['cache_lifetime']);

            if ($mixedRet !== null && $aRetCssJs !== null) {
                BxDolTemplate::getInstance()->collectingStart();
                BxDolTemplate::getInstance()->collectingInject($aRetCssJs['css'], $aRetCssJs['js']);
                $sBlockCode = BxDolTemplate::getInstance()->collectingEndGetCode();
                $sBlockCode .= $mixedRet;
            } else {
                BxDolTemplate::getInstance()->collectingStart();

                $sBlockCode = $this->_getBlockCode($aBlock, $iAsync);

                $aBlockCssJs = BxDolTemplate::getInstance()->collectingEndGetCode(array(), array(), 'array');

                $oCache->setData($sKey, $sBlockCode, $aBlock['cache_lifetime']);
                $oCache->setData($sKeyCssJs, $aBlockCssJs, $aBlock['cache_lifetime']);
            }
        }

        return $sBlockCode;
    }

    /**
     * Get block code.
     * @return string
     */
    protected function _getBlockCode(&$aBlock, $iAsync = 0)
    {
        $sContentWithBox = '';
        $oFunctions = $this->_oTemplate->getTemplateFunctions();

        if (isset($GLOBALS['bx_profiler'])) $GLOBALS['bx_profiler']->beginPageBlock(_t($aBlock['title']), $aBlock['id']);

        $aDbNoTitle = [BX_DB_CONTENT_ONLY, BX_DB_PADDING_CONTENT_ONLY, BX_DB_NO_CAPTION, BX_DB_PADDING_NO_CAPTION];

        $sTitle = $this->getBlockTitle($aBlock);
        $sDescription = $this->getBlockDescription($aBlock);
        $sIcon = $this->getBlockIcon($aBlock);
        $sHeaderIcon = $this->getBlockHeaderIcon($aBlock);
        $sHelp = $this->getBlockHelp($aBlock);

        $sFunc = '_getBlock' . ucfirst($aBlock['type']);
        $bBlockVisible = $this->_isVisibleBlock($aBlock);
        if ($iAsync && $bBlockVisible) {
            $iDesignboxId = $aBlock['designbox_id'];

            $sHelpTitle = $sHelpContent = '';
            if(!in_array($iDesignboxId, $aDbNoTitle))
                $sHelpTitle = $sHelp;
            else
                $sHelpContent = $sHelp;

            $sContent = $this->getBlockAsyncCode($aBlock, $iAsync);
            $aParams = [
                ($sBlTitle = $sTitle . $sHelpTitle) && ($sDescription || $sIcon || $sHeaderIcon) ? [$sBlTitle, $sDescription, $sIcon, $sHeaderIcon] : $sBlTitle,
                $sContent . $sHelpContent,
                $iDesignboxId
            ];
            $sContentWithBox = call_user_func_array(array($oFunctions, 'designBoxContent'), $aParams);
        } 
        elseif ($bBlockVisible && method_exists($this, $sFunc)) {
            $mixedContent = $this->$sFunc($aBlock);

            if(!empty($aBlock['content_empty'])) {
                $sEmpty = _t($aBlock['content_empty']);
                $sRegExp = '/(<[A-Za-z0-9]+\b.[^<]*[\pPi\pPf]bx\-msg\-box\b.*[\pPi\pPf][^>]*>)(' . _t('_Empty') . ')(<\/[A-Za-z0-9]+>)/su';
                if(is_string($mixedContent))
                    $mixedContent = preg_replace($sRegExp, "\${1}" . $sEmpty . "\${3}", $mixedContent);
                else if(is_array($mixedContent) && !empty($mixedContent['content']))
                   $mixedContent['content'] = preg_replace($sRegExp, "\${1}" . $sEmpty . "\${3}", $mixedContent['content']);
            }

            $this->_oQuery->setReadOnlyMode(true);

            if(is_array($mixedContent) && !empty($mixedContent['content'])) {
                $iDesignboxId = isset($mixedContent['designbox_id']) ? $mixedContent['designbox_id'] : $aBlock['designbox_id'];

                // A block can give its own description, as it can in the apps (getPageAPI).
                if(isset($mixedContent['description']))
                    $sDescription = $mixedContent['description'];

                if(!empty($mixedContent['markers']) && is_array($mixedContent['markers'])) {
                    $this->addMarkers($mixedContent['markers']);

                    $sTitle = $this->getBlockTitle($aBlock);
                    $sDescription = $this->getBlockDescription($aBlock);
                }

                $sHelpTitle = $sHelpContent = '';
                if(!in_array($iDesignboxId, $aDbNoTitle))
                    $sHelpTitle = $sHelp;
                else
                    $sHelpContent = $sHelp;

                $aParams = [
                    ($sBlTitle = ($mixedContent['title'] ?? $sTitle) . $sHelpTitle) && ($sDescription || $sIcon || $sHeaderIcon) ? [$sBlTitle, $sDescription, $sIcon, $sHeaderIcon] : $sBlTitle,
                    $mixedContent['content'] . $sHelpContent,
                    $iDesignboxId
                ];

                $mixedMenu = false;
                if(isset($mixedContent['menu']))
                    $mixedMenu = $mixedContent['menu'];
                else if(!empty($aBlock['submenu']))
                    $mixedMenu = $aBlock['submenu'];
                $aParams[] = $mixedMenu;

                if(isset($mixedContent['buttons']))
                    $aParams[] = $mixedContent['buttons'];
                else if($mixedMenu)
                    $aParams[] = (int)$aBlock['tabs'] == 1 ? true : array();

                if(isset($mixedContent['class']))
                    $aBlock['class'] = $mixedContent['class'];
            }
            else if(is_string($mixedContent) && !empty($mixedContent)) {
                $iDesignboxId = $aBlock['designbox_id'];

                $sHelpTitle = $sHelpContent = '';
                if(!in_array($iDesignboxId, $aDbNoTitle))
                    $sHelpTitle = $sHelp;
                else
                    $sHelpContent = $sHelp;

                $aParams = array(
                    ($sBlTitle = $sTitle . $sHelpTitle) && ($sDescription || $sIcon || $sHeaderIcon) ? [$sBlTitle, $sDescription, $sIcon, $sHeaderIcon] : $sBlTitle,
                    $mixedContent . $sHelpContent,
                    $iDesignboxId
                );

                $mixedMenu = !empty($aBlock['submenu']) ? $aBlock['submenu'] : false;
                $aParams[] = $mixedMenu;

                if($mixedMenu)
                    $aParams[] = (int)$aBlock['tabs'] == 1 ? true : array();
            }

            if(!empty($aParams))
                $sContentWithBox = call_user_func_array(array($oFunctions, 'designBoxContent'), $aParams);
        }

        if (isset($GLOBALS['bx_profiler'])) $GLOBALS['bx_profiler']->endPageBlock($aBlock['id'], $sContentWithBox ? false : true, false );

        return $sContentWithBox;
    }

    /**
     * Add necessary js and css files.
     */
    protected function _addJsCss()
    {
        $this->_oTemplate->addJs(array('BxDolPage.js', 'theia-sticky-sidebar/theia-sticky-sidebar.umd.js', 'theia-sticky-sidebar/ResizeSensor.min.js'));
        $this->_oTemplate->addCss('page_layouts.css');
    }

    /**
     * Set system template variables, like page title, meta description, meta keywords and meta robots.
     */
    protected function _addSysTemplateVars ()
    {
        $oTemplate = BxDolTemplate::getInstance();

        $sPageTitle = $this->_getPageTitle();
        if ($sPageTitle)
            $oTemplate->setPageHeader ($sPageTitle);

        $sMetaTitle = $this->_getPageMetaTitle();
        if ($sMetaTitle)
            $oTemplate->setPageMetaTitle ($sMetaTitle);
        
        $sMetaDesc = $this->_getPageMetaDesc();
        if ($sMetaDesc)
            $oTemplate->setPageDescription ($sMetaDesc);

        $sMetaRobots = $this->_getPageMetaRobots();
        if ($sMetaRobots)
            $oTemplate->setPageMetaRobots ($sMetaRobots);

        $sMetaImage = $this->_getPageMetaImage();
        if ($sMetaImage)
            $oTemplate->addPageMetaImage($sMetaImage, $this->getMetaImageInfo($sMetaImage));

        $oTemplate->setPageMetaType($this->_getPageMetaType());

        $sMetaKeywords = $this->_getPageMetaKeywords();
        if ($sMetaKeywords)
            $oTemplate->addPageKeywords ($sMetaKeywords);
    }

    /**
     * Select menu from page properties.
     */
    protected function _selectMenu ()
    {
        BxDolMenu::setSelectedGlobal ($this->_aObject['module'], $this->_aObject['uri']);
    }

    /**
     * Set page submenu if it's specified
     */
    protected function _setSubmenu ($aParams)
    {
        if(empty($this->_aObject['submenu']) || $this->_aObject['submenu'] == 'disabled')
            return;

        $oMenuSubmenu = BxDolMenu::getObjectInstance('sys_site_submenu');
        if(!$oMenuSubmenu)
            return;

        $oMenuSubmenu->setObjectSubmenu($this->_aObject['submenu'], $aParams);
    }

    /**
     * Get content for 'raw' block type.
     * @return string
     */
    protected function _getBlockRaw ($aBlock)
    {
        if (bx_is_api()){
            return [bx_api_get_block('raw', ['title' => _t($aBlock['title']), 'content' => BxDolTemplate::getInstance()->parseHtmlByContent($aBlock['content'], array())])];
        }
        
        $s = '<div class="bx-page-raw-container bx-def-vanilla-html max-w-none">' . BxDolTemplate::getInstance()->parseHtmlByContent($aBlock['content'], array()) . '</div>';
        $s = $this->_replaceMarkers($s, array('block_id' => $aBlock['id']));
        $s = bx_process_macros($s);
        return $s;
    }

    /**
     * Get content for 'custom' block type.
     * @return string
     */
    protected function _getBlockCustom ($aBlock)
    {
        if (bx_is_api()){
            return [bx_api_get_block('custom', ['title' => _t($aBlock['title']), 'content' => BxDolTemplate::getInstance()->parseHtmlByContent($aBlock['content'], array())])];
        }
        
        $s = '<div class="bx-page-custom-container">' . BxDolTemplate::getInstance()->parseHtmlByContent($aBlock['content'], array()) . '</div>';
        $s = $this->_replaceMarkers($s, array('block_id' => $aBlock['id']));
        $s = bx_process_macros($s);
        return $s;
    }

    /**
     * Get content for 'html' block type.
     * @return string
     */
    protected function _getBlockHtml ($aBlock)
    {
        if (bx_is_api()){
            return [bx_api_get_block('html', ['title' => _t($aBlock['title']), 'content' => $aBlock['content']])];
        }
        
        $s = '<div class="bx-page-html-container bx-def-vanilla-html max-w-none">' . $aBlock['content'] . '</div>';
        $s = $this->_replaceMarkers($s, array('block_id' => $aBlock['id']));
        $s = bx_process_macros($s);
        return $s;
    }
    
    /**
     * Get content for 'creative' block type.
     * @return string
     */
    protected function _getBlockCreative ($aBlock)
    {
        if(bx_is_api())
            return [bx_api_get_block('creative', ['title' => _t($aBlock['title']), 'content' => $aBlock['content']])];

        $s = $this->_replaceMarkers($aBlock['content'], ['block_id' => $aBlock['id']]);
        $s = bx_process_macros($s);

        $bCanManage = $this->isAllowedCreativeManage();

        if($bCanManage) {
            $this->_oTemplate->addCss([
                BX_DIRECTORY_PATH_PLUGINS_PUBLIC . 'grapesjs/|grapes.min.css',
            ]);

            $this->_oTemplate->addJs([
                'grapesjs/grapes.min.js',
                'grapesjs/grapesjs-blocks-basic.js',
                'grapesjs/grapesjs-style-bg.js',
                'grapesjs/grapesjs-preset-webpage.min.js',
            ]);
        }
        
        return $this->_oTemplate->parseHtmlByName('block_creative.html', [
            'block_id' => $aBlock['id'],
            'content' => $s,
            'bx_if:show_controls' => [
                'condition' => $bCanManage,
                'content' => [
                    'onclick_edit' => $this->_sJsObjectName . '.creativeEdit(this, ' . $aBlock['id'] . ')',
                    'onclick_save' => $this->_sJsObjectName . '.creativeSave(this, ' . $aBlock['id'] . ')'
                ]
            ]
        ]);
    }

    /**
     * Get content for 'bento_grid' block type.
     * @return string
     */
    protected function _getBlockBentoGrid ($aBlock)
    {
        if(bx_is_api()) {
            $iBlockId = (int)$aBlock['id'];

            $iContentId = 0;
            if(($mContentId = bx_get('id')) !== false) 
                $iContentId = (int)$mContentId;

            $sContentModule = '';
            if(!empty($this->_aObject['module']) && !in_array($this->_aObject['module'], ['system', 'custom']))
                $sContentModule = $this->_aObject['module'];

            return [bx_api_get_block('bento_grid', [
                'title' => _t($aBlock['title']), 
                'content' => self::getPageBlockData($iBlockId, $iContentId, $sContentModule)
            ], ['ext' => [
                'block_id' => $iBlockId,
                'content_id' => $iContentId,
                'content_module' => $sContentModule,
                'is_allowed_edit' => self::isEditAllowedBlockData($iContentId, $sContentModule)
            ]])];
        }

        /**
         * Isn't supported for now.
         */
        return '';
    }

    /**
     * Get content for 'wiki' block type.
     * @return string
     */
    protected function _getBlockWiki ($aBlock)
    {
        $oWiki = BxDolWiki::getObjectInstance($this->_aObject['module']);
        if (!$oWiki) {
            $sContent = ($sMsg = _t('_sys_wiki_error_missing_wiki_object', $this->_aObject['module'])) && $this->_bIsApi ? ['content' => $sMsg] : $sMsg;
        } 
        else {
            $sContent = $oWiki->getBlockContent($aBlock['id'], false, ($iRevision = bx_get($aBlock['id'] . 'rev')) !== false ? (int)$iRevision : false);
        }

        if($this->_bIsApi)
            return [bx_api_get_block('html', array_merge([
                'title' => _t($aBlock['title']), 
                'content' => ''
            ], $sContent))];

        $s = '<div id="bx-page-wiki-container-' . $aBlock['id'] . '" class="bx-page-wiki-container markdown-body bx-def-vanilla-html">' . $sContent . '</div>';
        $s = $this->_replaceMarkers($s, array('block_id' => $aBlock['id']));
        $s = bx_process_macros($s);
        return $s;
    }

    /**
     * Get content for 'lang' block type.
     * @return string
     */
    protected function _getBlockLang ($aBlock)
    {
        if (bx_is_api()){
            // Markers such as {site_title}, as on the web.
            $sContent = $this->_replaceMarkers(_t(trim($aBlock['content'])), ['block_id' => $aBlock['id']]);
            return [bx_api_get_block('lang', ['title' => _t($aBlock['title']), 'content' => bx_process_macros($sContent)])];
        }
    
        // The default Terms and Privacy until the operator saves them once: a note only the operator sees.
        if(isAdmin() && BxDolPage::isLangBlockToReview($aBlock['content']))
            BxDolInformer::getInstance()->add('sys-page-lang-block-review-' . $aBlock['id'], _t('_sys_txt_page_lang_block_review'), BX_INFORMER_ALERT, [
                'action_url' => BX_DOL_URL_STUDIO . 'builder_page.php?type=' . rawurlencode($this->_aObject['module']) . '&page=' . rawurlencode($this->_aObject['object']),
                'action_title' => _t('_sys_txt_page_lang_block_review_action'),
            ]);

        $s = '<div class="bx-page-lang-container bx-def-vanilla-html max-w-none">' . _t(trim($aBlock['content'])) . '</div>';
        $s = $this->_replaceMarkers($s, array('block_id' => $aBlock['id']));
        $s = bx_process_macros($s);
        return $s;
    }

    /**
     * Get content for 'image' block type.
     * @return string
     */
    protected function _getBlockImage ($aBlock)
    {
        if (empty($aBlock['content']))
            return false;

        list($iFileId, $sAlign ) = explode('#', $aBlock['content']);
        $iFileId = (int)$iFileId;
        if (!$iFileId)
            return false;

        $oStorage = BxDolStorage::getObjectInstance(BX_DOL_STORAGE_OBJ_IMAGES);
        if (!$oStorage)
            return false;

        $sUrl = $oStorage->getFileUrlById($iFileId);
        if (!$sUrl)
            return false;

        $sStyleAdd = '';
        $sClassAdd = 'bx-page-image-container';
        $aAlign = ['left' => 'start', 'center' => 'center', 'right' => 'end'];
        if(array_key_exists($sAlign, $aAlign)) {
            $sClassAdd .= ' flex justify-' . $aAlign[$sAlign];

            $sStyleAdd = 'style="text-align:' . $sAlign . '"';
        }

        return '<div class="' . $sClassAdd . '" ' . $sStyleAdd . '><img src="' . $sUrl . '" /></div>';
    }

    /**
     * Get content for 'rss' block type.
     * @return string
     */
    protected function _getBlockRss ($aBlock)
    {
        if (empty($aBlock['content']))
            return false;

        list( $sUrl, $iNum ) = explode('#', $aBlock['content']);
        $iNum = (int)$iNum;

        return BxDolRss::getObjectInstance('sys_page_block')->getHolder($aBlock['id'], $iNum);
    }

    /**
     * Get content for 'menu' block type.
     * @return string
     */
    protected function _getBlockMenu ($aBlock)
    {
        $bIsApi = bx_is_api();

        $oMenu = BxTemplMenu::getObjectInstance($aBlock['content']);
        if(!$oMenu)
            return $bIsApi ? [] : '';

        if($bIsApi) {
            $aMenu = $oMenu->getCodeAPI();

            // A menu without items is no block on the site (BxBaseMenu::getCode gives nothing), so the apps get none either.
            if(empty($aMenu['items']))
                return [];

            return [bx_api_get_block('menu' . ($this->_sObject == 'sys_sub_wiki_pages_list' ? '_wiki' : ''), ['title' => _t($aBlock['title']), 'content' => $aMenu])];
        }

        return $oMenu ? $oMenu->getCode() : '';
    }

    /**
     * Get content for 'service' block type.
     * @return string
     */
    protected function _getBlockService ($aBlock)
    {
        self::setBlockProcessing($aBlock);

        $sContent = $aBlock['content'];
        // get_mockup_block blocks are stored with empty params, so BxDolService's memory cache would
        // hand every such block on the page the same tree; key the call by block id instead.
        // Read and rewritten through the service-call codec: new blocks are stored as JSON, and
        // old serialized ones must never be unserialized with objects allowed.
        $aCall = BxDolService::decodeServiceCall($sContent);
        if (is_array($aCall) && ($aCall['method'] ?? '') === 'get_mockup_block')
            $sContent = BxDolService::getSerializedService($aCall['module'], $aCall['method'], [(int)$aBlock['id']], $aCall['class'] ?? '');

        $aResult = BxDolService::callSerialized($sContent, array_merge($this->_aMarkers, [
            'block_id' => $aBlock['id']
        ]));

        self::unsetBlockProcessing();

        return $aResult;
    }

    /**
     * Get page title.
     * @return string
     */
    protected function _getPageTitle()
    {
        return $this->_replaceMarkers(_t($this->_aObject['title']));
    }

    /** A guest-visible canonical target different from this page, relative to the site root. */
    protected function _getGuestCanonicalPath()
    {
        return '';
    }

    /**
     * Get page meta description.
     * @return string
     */
    protected function _getPageMetaDesc()
    {
        // A page without a description of its own describes itself with its first text (About, Terms), else it gets the
        // site's default one (Studio > Languages), not an empty one.
        $sResult = (string)$this->_replaceMarkers(_t($this->_aObject['meta_description'] ?? ''));
        if(trim(strip_tags($sResult)) === '')
            $sResult = $this->_getPageMetaDescFromBlocks();
        if(trim(strip_tags($sResult)) === '')
            $sResult = $this->_replaceMarkers(_t('_sys_page_meta_description_default'));

        return $sResult;
    }

    /**
     * The text of the page's first text block (`lang` or `html`) the viewer can see, for a page without a description.
     * @return string HTML, empty when the page has no such block
     */
    protected function _getPageMetaDescFromBlocks()
    {
        foreach($this->_oQuery->getPageTextBlocks(bx_is_api()) as $aBlock) {
            if(!$this->_isVisibleBlock($aBlock))
                continue;

            $sText = $this->_replaceMarkers($aBlock['type'] == 'lang' ? _t(trim($aBlock['content'])) : $aBlock['content']);
            if(trim(strip_tags($sText)) !== '')
                return $sText;
        }

        return '';
    }

    /**
     * Get page meta title.
     * @return string
     */
    protected function _getPageMetaTitle()
    {
        return $this->_replaceMarkers(_t($this->_aObject['meta_title']));
    }
    
    /**
     * Get page meta image: the picture link previews show.
     * @return string image url
     */
    protected function _getPageMetaImage()
    {
        return $this->getMetaImageDefault();
    }

    /**
     * Get page meta type (Open Graph type).
     * @return string 'website', 'article' or 'profile'
     */
    protected function _getPageMetaType()
    {
        return 'website';
    }

    /**
     * Get the meta image of a page which has no image of its own: the page cover (or the common site cover),
     * else the site icon as a small square picture.
     * @return string image url or an empty string
     */
    public function getMetaImageDefault()
    {
        if(($aCover = $this->getPageCoverImage()) && ($sUrl = $this->_getMetaImage($aCover)))
            return $sUrl;

        $aImage = static::getSiteMetaImage();
        if(empty($aImage['url']))
            return '';

        $this->_aMetaImages[$aImage['url']] = ['width' => $aImage['width'], 'height' => $aImage['height'], 'card' => $aImage['card']];
        return $aImage['url'];
    }

    /**
     * The site's picture for link previews, for pages without one of their own and scripts that aren't pages (the
     * splash): an uploaded icon through the biggest (512px) icon transcoder, as Facebook and others show none under
     * 200px, else the uploaded logo (not an SVG, which previews don't show), else the template's own 512px icon, so a
     * shared link always has a picture. Shown small and square.
     * @return array 'url', 'width', 'height' (0 when unknown) and 'card'
     */
    public static function getSiteMetaImage()
    {
        $aResult = false;

        if(($oTranscoder = BxDolTranscoder::getObjectInstance(BX_DOL_TRANSCODER_OBJ_ICON_ANDROID_SPLASH)) !== false)
            foreach(['icon_android_splash', 'icon_android', 'icon_apple'] as $sIcon)
                if(($iIcon = (int)getParam('sys_site_' . $sIcon)) != 0 && ($aResult = $oTranscoder->getFileMetaImage($iIcon)) && !empty($aResult['url']))
                    break;

        if(empty($aResult['url']) && ($iLogo = (int)getParam('sys_site_logo')) != 0 && ($oStorage = BxDolStorage::getObjectInstance('sys_images_custom')) !== false) {
            $aFile = $oStorage->getFile($iLogo);
            if($aFile && !$aFile['private'] && strncmp($aFile['mime_type'], 'image/', 6) === 0 && !$oStorage->isMimeTypeSvg($aFile['mime_type'])) {
                $aSize = !empty($aFile['dimensions']) ? explode('x', $aFile['dimensions']) : [];
                $aResult = ['url' => $oStorage->getFileUrlById($iLogo), 'width' => (int)($aSize[0] ?? 0), 'height' => (int)($aSize[1] ?? 0)];
            }
        }

        if(empty($aResult['url'])) {
            // A real address: the template may inline a small image as a data: URL, which previews can't fetch.
            $sUrl = BxDolTemplate::getInstance()->getIconUrl('android-icon-512.png');
            if(!$sUrl || str_starts_with($sUrl, 'data:'))
                $sUrl = BX_DOL_URL_ROOT . 'template/images/icons/android-icon-512.png';

            $aResult = ['url' => $sUrl, 'width' => 512, 'height' => 512];
        }

        return ['url' => $aResult['url'], 'width' => (int)$aResult['width'], 'height' => (int)$aResult['height'], 'card' => 'summary'];
    }

    /**
     * Get the size and the twitter card of a meta image got with _getMetaImage.
     * @param string $sUrl image url
     * @return array 'width', 'height' (0 when unknown) and 'card', or an empty array for an unknown image
     */
    public function getMetaImageInfo($sUrl)
    {
        return $this->_aMetaImages[$sUrl] ?? [];
    }

    /**
     * Get the url of a page meta image and remember its size and twitter card.
     * The image is a public transcoded copy, never the original upload or a url with a short-lived token.
     * @param array $aImage ['id' => file id, 'transcoder' => transcoder object] or ['id' => file id, 'object' => storage object]
     * @param boolean $bWide a picture of the content (cover, photo) is shown big when its size allows it, otherwise (avatar, icon) small and square
     * @return string image url or an empty string
     */
    protected function _getMetaImage($aImage, $bWide = true)
    {
        if(empty($aImage['id']) || !is_array($aImage))
            return '';

        $aResult = false;
        if(!empty($aImage['transcoder'])) {
            if(($oTranscoder = BxDolTranscoder::getObjectInstance($aImage['transcoder'])) !== false)
                $aResult = $oTranscoder->getFileMetaImage($aImage['id']);
        }
        else if(!empty($aImage['object']) && ($oStorage = BxDolStorage::getObjectInstance($aImage['object'])) !== false) {
            $aFile = $oStorage->getFile($aImage['id']);
            if($aFile && !$aFile['private'] && strncmp($aFile['mime_type'], 'image/', 6) === 0 && !$oStorage->isMimeTypeSvg($aFile['mime_type'])) {
                $aSize = !empty($aFile['dimensions']) ? explode('x', $aFile['dimensions']) : [];
                $aResult = ['url' => $oStorage->getFileUrlById($aImage['id']), 'width' => (int)($aSize[0] ?? 0), 'height' => (int)($aSize[1] ?? 0)];
            }
        }

        if(empty($aResult['url']))
            return '';

        $iWidth = $aResult['width'];
        $iHeight = $aResult['height'];

        // A big picture needs a big landscape image: X crops it to 2:1, WhatsApp takes 4:1 at most.
        $bLarge = $bWide && (!$iWidth || !$iHeight || ($iWidth >= 600 && $iHeight >= 315 && $iWidth >= 1.3 * $iHeight && $iWidth <= 4 * $iHeight));

        $this->_aMetaImages[$aResult['url']] = [
            'width' => $iWidth,
            'height' => $iHeight,
            'card' => $bLarge ? 'summary_large_image' : 'summary',
        ];

        return $aResult['url'];
    }
    
    /**
     * Get page meta keywords.
     * @return string
     */
    protected function _getPageMetaKeywords()
    {
        return $this->_replaceMarkers(_t($this->_aObject['meta_keywords']));
    }

    /**
     * Get page meta robots.
     * @return string
     */
    protected function _getPageMetaRobots()
    {
        return _t($this->_aObject['meta_robots']);
    }

    /**
     * Get page not found message.
     * @return string
     */
    protected function _getPageNotFoundMsg ($mixedMsg = false)
    {
        $this->_oTemplate->displayPageNotFound();
        exit;
    }

    /**
     * Get access denied message.
     * @return string
     */
    protected function _getPageAccessDeniedMsg ($mixedMsg = false)
    {
        $sMsg = is_string($mixedMsg) && $mixedMsg !== '' ? $mixedMsg : _t('_Access denied');

        if (!$this->_bSubPage && !bx_is_api()) {
            if (!headers_sent()) {
                header('HTTP/1.0 403 Forbidden');
                header('Status: 403 Forbidden');
            }

            // The page keeps its name in the title bar; a title with markers would name the content, so it is left out.
            $sTitle = _t($this->_aObject['title']);
            if ($sTitle !== '' && !str_contains($sTitle, '{')) {
                BxDolTemplate::getInstance()->setPageHeader($sTitle);
            }
        }

        // A guest gets the same "Sign in to continue" card as a block that needs an account.
        if (!isLogged() && !BxDolAcl::getDenialState($sMsg)) {
            return DesignBoxContent('', MsgBox(BxDolAcl::getDenialStateByLevel(MEMBERSHIP_ID_NON_MEMBER, _t('_sys_txt_access_denied_guest_page'))), BX_DB_PADDING_NO_CAPTION);
        }

        return MsgBox($sMsg);
    }

    /**
     * Get page cache object.
     * @return cache object instance
     */
    protected function _getPageCacheObject ()
    {
        return $this->_getCacheObject ();
    }

    /**
     * Get block cache object.
     * @return cache object instance
     */
    protected function _getBlockCacheObject ()
    {
        return $this->_getCacheObject ('Block', 'pb');
    }

    protected function _getCacheObject ($sSuffixObj = 'Page', $sSuffixParam = 'page')
    {
        $sObj = '_o' . $sSuffixObj . 'CacheObject';
        $sParam = 'sys_' . $sSuffixParam . '_cache_engine';

        if ($this->{$sObj} != null) {
            return $this->{$sObj};
        } else {
            $sEngine = getParam($sParam);
            $this->{$sObj} = bx_instance ('BxDolCache' . $sEngine);
            if (!$this->{$sObj}->isAvailable())
                $this->{$sObj} = bx_instance ('BxDolCacheFile');
            return $this->{$sObj};
        }
    }

    /**
     * Get page cache key.
     * @param $isPrefixOnly return key prefix only.
     * @return string
     */
    protected function _getPageCacheKey ($isPrefixOnly = false)
    {
        $s = 'page_' . $this->_aObject['object'] . '_';
        if ($isPrefixOnly)
            return $s;
        $s .= $this->_getPageCacheParams ();
        $s .= bx_site_hash() . '.php';
        return $s;
    }

    /**
     * Get block cache key.
     * @param $isPrefixOnly return key prefix only.
     * @return string
     */
    protected function _getBlockCacheKey ($isPrefixOnly = false, $aBlock = array())
    {
        $s = $this->_getPageCacheKey(true) . 'block_';
        if ($isPrefixOnly)
            return $s;
        $s .= ($aBlock ? $aBlock['id'] : 0) . '_' . $this->_getPageCacheParams ();
        $s .= bx_site_hash() . '.php';
        return $s;
    }

    /**
     * Additional cache key. In the case of dynamic page.
     * For example - profile page, where each profile has own page.
     * @return string
     */
    protected function _getPageCacheParams ()
    {
        return md5(serialize($_GET) . bx_lang_name());
    }

    /**
     * Clean page cache.
     * @param $isDelAllWithPagePrefix delete cache by prefix, it can be used for dynamic pages, like profile view, where for each profile separate cache is generated.
     * @return string
     */
    protected function cleanCache ($isDelAllWithPagePrefix = false)
    {
        $a = ['Page', 'Block'];
        $bRet = false;
        foreach ($a as $s) {
            $oCache = $this->{'_get' . $s . 'CacheObject'} ();
            $sKey = $this->{'_get'. $s . 'CacheKey'} ($isDelAllWithPagePrefix);

            if ($isDelAllWithPagePrefix)
                $bRet = $bRet && $oCache->removeAllByPrefix($sKey);
            else
                $bRet = $bRet && $oCache->delData($sKey);
        }
        return $bRet;
    }
}

/** @} */
