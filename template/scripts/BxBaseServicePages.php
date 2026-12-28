<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 * @{
 */

/**
 * System service for pages functionality.
 */
class BxBaseServicePages extends BxDol
{
    /** The longest JSON a bento grid is saved from, in characters. */
    const BLOCK_DATA_MAX_LENGTH = 262144;

    public function __construct()
    {
        parent::__construct();
    }

    /** Other API error codes are application values and need not be HTTP statuses. */
    public static function isMissingGuestPage($sMethod, $sRequestMethod, $bLogged, $aError)
    {
        return $sMethod === 'get_page_by_request' && !$bLogged && in_array($sRequestMethod, ['GET', 'HEAD'], true)
            && ($aError['code'] ?? null) === 404 && ($aError['data']['page_status'] ?? null) === 404;
    }

    /**
     * @page service Service Calls
     * @section bx_system_pages System Services 
     * @subsection bx_system_pages-pages Pages
     * @subsubsection bx_system_pages-get_page_by_request Get page by page URI
     * 
     * @code bx_srv('system', 'get_page_by_request', ['about'], 'TemplServicePages'); @endcode
     * @code {{~system:get_page_by_request:TemplServicePages['about']~}} @endcode
     * 
     * Test method which page data
     * @param $sURI page URI 
     * 
     * @see BxBaseServicePages::serviceGetPage
     */
    /** 
     * @ref bx_system_general-get_page_by_request "get_page_by_request"
     */
    public function serviceGetPageByRequest ($sRequest, $sBlocks = '', $sParams = '')
    {
        $bLogged = isLogged();

        if($sRequest == 'home' && ($sReplacement = getParam('sys_api_root_page_' . ($bLogged ? 'member' : 'guest'))))
            switch($sReplacement) {
                case 'dashboard':
                    $sRequest = 'dashboard';
                    break;

                case 'profile':
                    $sRequest = ltrim(bx_api_get_relative_url(BxDolProfile::getInstance()->getUrl()), '/');
                    break;
            }

        list($aRes, $aExtras) = $this->_getByRequest('page', $sRequest, $sBlocks, $sParams);

        if(isset($aRes['code'], $aRes['data']) && (int)$aRes['code'] == 404 && $bLogged)
            $aRes['data']['user'] = BxDolProfile::getDataForPage();
        
        $aExtras['data'] = &$aRes;

        /**
         * @hooks
         * @hookdef hook-system-get_page_api 'system', 'get_page_api' - hook to override page peremeters, is used in API calls
         * - $unit_name - equals `system`
         * - $action - equals `get_page_api`
         * - $object_id - not used
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `page` - [object] an instance of page class, @see BxDolPage 
         *      - `blocks` - [array] array with page blocks
         *      - `data` - [array] by ref, page peremeters array as key&value pairs, can be overridden in hook processing
         * @hook @ref hook-system-get_page_api
         */
        bx_alert('system', 'get_page_api', 0, 0, $aExtras);

        return $aRes;
    }

    public function serviceGetPageContentByRequest ($sRequest, $sBlocks = '', $sParams = '')
    {
        list($aRes, $aExtras) = $this->_getByRequest('page_content', $sRequest, $sBlocks, $sParams);

        $aExtras['data'] = &$aRes;

        /**
         * @hooks
         * @hookdef hook-system-get_page_api 'system', 'get_page_content_api' - hook to override page content, is used in API calls
         * - $unit_name - equals `system`
         * - $action - equals `get_page_content_api`
         * - $object_id - not used
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `page` - [object] an instance of page class, @see BxDolPage 
         *      - `blocks` - [array] array with page blocks
         *      - `data` - [array] by ref, page peremeters array as key&value pairs, can be overridden in hook processing
         * @hook @ref hook-system-get_page_content_api
         */
        bx_alert('system', 'get_page_content_api', 0, 0, $aExtras);

        return $aRes;
    }

    /**
     * @page service Service Calls
     * @section bx_system_pages System Services 
     * @subsection bx_system_pages-pages Pages
     * @subsubsection bx_system_pages-get_page_by_uri Get page by page URI
     * 
     * @code bx_srv('system', 'get_page_by_uri', ['about'], 'TemplServicePages'); @endcode
     * @code {{~system:get_page_by_uri:TemplServicePages['about']~}} @endcode
     * 
     * Test method which page data
     * @param $sURI page URI 
     * 
     * @see BxBaseServicePages::serviceGetPage
     */
    /** 
     * @ref bx_system_general-get_page_by_uri "get_page_by_uri"
     */
    public function serviceGetPageByUri ($sURI)
    {
        $oPage = BxDolPage::getObjectInstanceByURI($sURI, false, true);
        if (!$oPage) {
            $aRes = ['error' => _t("_sys_request_page_not_found_cpt")];
        } 
        else {
            $aRes = $oPage->getPage();
        }
        return $aRes;
    }

    public function serviceGetPageBlockData($iBlockId, $iContentId = 0, $sContentModule = '')
    {
        if (!$iContentId || $sContentModule === '') {
            $iContentId = 0;
            $sContentModule = '';
        }

        if (!BxDolPage::isViewerAllowedBlock($iBlockId, $iContentId, $sContentModule))
            return [];

        return BxDolPage::getPageBlockData($iBlockId, $iContentId, $sContentModule);
    }

    /**
     * @page service Service Calls
     * @section bx_system_pages System Services
     * @subsection bx_system_pages-pages Pages
     * @subsubsection bx_system_pages-set_page_block_data set_page_block_data
     *
     * @code bx_srv('system', 'set_page_block_data', [12, 34, 'bx_persons'], 'TemplServicePages'); @endcode
     *
     * Save the tiles of a bento grid block, sent as JSON in the request's body. Who may edit the entry the page shows
     * may do it, or an administrator when the page shows none.
     * @param $iBlockId block id
     * @param $iContentId id of the entry the page shows
     * @param $sContentModule module of the entry
     * @return true when it is saved, false when it is refused
     */
    public function serviceSetPageBlockData($iBlockId, $iContentId = 0, $sContentModule = '')
    {
        $sData = (string)@file_get_contents("php://input");
        if(get_mb_len($sData) > self::BLOCK_DATA_MAX_LENGTH)
            return false;

        $aData = json_decode($sData, true);
        if(!is_array($aData))
            return false;

        return BxDolPage::saveBentoGrid($iBlockId, $iContentId, (string)$sContentModule, $aData);
    }

    /**
     * @page service Service Calls
     * @section bx_system_pages System Services
     * @subsection bx_system_pages-pages Pages
     * @subsubsection bx_system_pages-get_page_block_source get_page_block_source
     *
     * @code bx_srv('system', 'get_page_block_source', [12], 'TemplServicePages'); @endcode
     *
     * What the operator edits in place in a text, HTML or raw block of the apps: its HTML as it is stored, or, for
     * a text block, its text in the current language. Only when they may (BxDolPage::isInplaceEditAllowed).
     * @param $iBlockId block id
     * @return array {code: 0, id, type, content, language, language_title, multilingual, form: the edit form}, else {code, msg}
     */
    public function serviceGetPageBlockSource($iBlockId)
    {
        $iBlockId = (int)$iBlockId;
        if(!($oPage = $this->_getInplaceEditPage($iBlockId)) || !($aBlock = $oPage->getInplaceEditBlock($iBlockId, true)))
            return $this->_getInplaceEditError($iBlockId);

        $oLanguages = BxDolLanguages::getInstance();
        $iLangId = $oLanguages->getCurrentLangId();

        return [
            'code' => 0,
            'id' => $iBlockId,
            'type' => $aBlock['type'],
            'content' => $oPage->getInplaceEditSource($aBlock),
            'language' => $oLanguages->getCurrentLanguage(),
            'language_title' => $oLanguages->getLangTitle($iLangId),
            'multilingual' => count($oLanguages->getLanguages(false, true)) > 1,
            'form' => $oPage->getInplaceEditFormAPI($aBlock),
        ];
    }

    /**
     * @page service Service Calls
     * @section bx_system_pages System Services
     * @subsection bx_system_pages-pages Pages
     * @subsubsection bx_system_pages-set_page_block_source set_page_block_source
     *
     * Save a text, HTML or raw block the operator edited in place in the apps. A POST with the JSON {content}.
     * @param $iBlockId block id
     * @return array {code: 0, content: the block's content as the page gives it}, else {code, msg}
     */
    public function serviceSetPageBlockSource($iBlockId)
    {
        $iBlockId = (int)$iBlockId;
        if(!($oPage = $this->_getInplaceEditPage($iBlockId)) || !($aBlock = $oPage->getInplaceEditBlock($iBlockId, true)))
            return $this->_getInplaceEditError($iBlockId);

        if(!isset($_SERVER['REQUEST_METHOD']) || strtoupper($_SERVER['REQUEST_METHOD']) != 'POST')
            return ['code' => 4, 'msg' => _t('_sys_page_inplace_edit_err_save')];

        $aData = json_decode((string)@file_get_contents('php://input'), true);
        if(!is_array($aData) || !isset($aData['content']) || !is_string($aData['content']))
            return ['code' => 4, 'msg' => _t('_sys_page_inplace_edit_err_save')];

        if(!$oPage->saveInplaceEdit($aBlock, $aData['content']))
            return ['code' => 3, 'msg' => _t('_sys_page_inplace_edit_err_save')];

        return [
            'code' => 0,
            'id' => $iBlockId,
            'content' => $oPage->getInplaceEditBlockAPI($iBlockId),
        ];
    }

    /**
     * @page service Service Calls
     * @section bx_system_pages System Services
     * @subsection bx_system_pages-pages Pages
     * @subsubsection bx_system_pages-get_inplace_text get_inplace_text
     *
     * The form the apps' edit mode edits a caption in: the page's heading, a block's title, a menu item's title or
     * description, or a form field's caption, in every language of the site (BxBasePage::getInplaceTextTarget).
     * @param $sPage the page's URI
     * @param $sTarget JSON {t: page, block, menu or form; i: the block's id, the menu item's name or the field's id;
     *      n: the menu object; f: title or info}
     * @return array {code: 0, title, uses, form}, else {code, msg}
     */
    public function serviceGetInplaceText($sPage, $sTarget = '')
    {
        if(!($oPage = $this->_getInplacePage($sPage)))
            return $this->_getInplaceError();

        return $oPage->getInplaceTextFormAPI($this->_getInplaceJson($sTarget));
    }

    /**
     * @page service Service Calls
     * @section bx_system_pages System Services
     * @subsection bx_system_pages-pages Pages
     * @subsubsection bx_system_pages-set_inplace_text set_inplace_text
     *
     * Save a caption the apps' edit mode edited: a POST with the JSON {text_<language id>, everywhere}.
     * @param $sPage the page's URI
     * @param $sTarget as get_inplace_text
     * @return array {code: 0, text}, else {code, msg}
     */
    public function serviceSetInplaceText($sPage, $sTarget = '')
    {
        if(!($oPage = $this->_getInplacePage($sPage)))
            return $this->_getInplaceError();

        if(($aValues = $this->_getInplacePost()) === false)
            return ['code' => 4, 'msg' => _t('_sys_page_inplace_edit_err_save')];

        return $oPage->saveInplaceTextAPI($this->_getInplaceJson($sTarget), $aValues);
    }

    /**
     * @page service Service Calls
     * @section bx_system_pages System Services
     * @subsection bx_system_pages-pages Pages
     * @subsubsection bx_system_pages-set_inplace_order set_inplace_order
     *
     * Save the order the apps' edit mode moved the page's blocks, a menu's items or a form's fields into: a POST with
     * the JSON {t: block, cells: cell number => block ids} or {t: menu, n: menu object, items: item names} or
     * {t: form, d: the form's display, items: field ids}.
     * @param $sPage the page's URI
     * @return array {code: 0}, else {code, msg}
     */
    public function serviceSetInplaceOrder($sPage)
    {
        if(!($oPage = $this->_getInplacePage($sPage)))
            return $this->_getInplaceError();

        if(($aData = $this->_getInplacePost()) === false)
            return ['code' => 4, 'msg' => _t('_sys_page_inplace_edit_err_save')];

        return $oPage->saveInplaceOrderAPI($aData);
    }

    /**
     * @page service Service Calls
     * @section bx_system_pages System Services
     * @subsection bx_system_pages-pages Pages
     * @subsubsection bx_system_pages-get_inplace_settings get_inplace_settings
     *
     * Studio's own Edit window, as a form, for what the apps' edit mode points at (BxBasePage::getInplaceStudioFormAPI).
     * @param $sPage the page's URI
     * @param $sKind menu_item, menu, field, form or block
     * @param $sTarget JSON {n: menu object, i: the item's name, the field's id or the block's id, d: the form's display}
     * @return array {code: 0, title, form}, else {code, msg}
     */
    public function serviceGetInplaceSettings($sPage, $sKind = '', $sTarget = '')
    {
        if(!($oPage = $this->_getInplacePage($sPage)))
            return $this->_getInplaceError();

        return $oPage->getInplaceStudioFormAPI((string)$sKind, $this->_getInplaceJson($sTarget));
    }

    /**
     * @page service Service Calls
     * @section bx_system_pages System Services
     * @subsection bx_system_pages-pages Pages
     * @subsubsection bx_system_pages-set_inplace_settings set_inplace_settings
     *
     * Save Studio's Edit window of get_inplace_settings: a POST with the JSON of the form's values.
     * @return array {code: 0, saved: true}, or {code: 0, title, form} with the form's errors, else {code, msg}
     */
    public function serviceSetInplaceSettings($sPage, $sKind = '', $sTarget = '')
    {
        if(!($oPage = $this->_getInplacePage($sPage)))
            return $this->_getInplaceError();

        if(($aValues = $this->_getInplacePost()) === false)
            return ['code' => 4, 'msg' => _t('_sys_page_inplace_edit_err_save')];

        return $oPage->getInplaceStudioFormAPI((string)$sKind, $this->_getInplaceJson($sTarget), $aValues);
    }

    /**
     * The page the apps' edit mode is on, by its URI, when the viewer may edit it.
     */
    protected function _getInplacePage($sPage)
    {
        if(!BxDolPage::isInplaceEditAllowed() || !is_string($sPage) || $sPage === '')
            return false;

        $oPage = BxDolPage::getObjectInstanceByURI($sPage);
        return $oPage && method_exists($oPage, 'getInplaceStudioFormAPI') ? $oPage : false;
    }

    protected function _getInplaceError()
    {
        return BxDolPage::isInplaceEditAllowed() ? ['code' => 2, 'msg' => _t('_sys_page_inplace_edit_err_not_found')] : ['code' => 1, 'msg' => _t('_sys_page_inplace_edit_err_not_allowed')];
    }

    protected function _getInplaceJson($sJson)
    {
        $aResult = is_string($sJson) && $sJson !== '' ? json_decode($sJson, true) : null;
        return is_array($aResult) ? $aResult : [];
    }

    /**
     * The JSON object a change is posted with, or false when it is not a POST with one.
     */
    protected function _getInplacePost()
    {
        if(!isset($_SERVER['REQUEST_METHOD']) || strtoupper($_SERVER['REQUEST_METHOD']) != 'POST')
            return false;

        $aData = json_decode((string)@file_get_contents('php://input'), true);
        return is_array($aData) ? $aData : false;
    }

    /**
     * The page of a block of the apps, when the viewer may edit blocks in place.
     */
    protected function _getInplaceEditPage($iBlockId)
    {
        if(!$iBlockId || !BxDolPage::isInplaceEditAllowed())
            return false;

        $aBlock = BxDolPageQuery::getPageBlockApi($iBlockId);
        if(empty($aBlock['object']))
            return false;

        $oPage = BxDolPage::getObjectInstance($aBlock['object']);
        return $oPage && method_exists($oPage, 'getInplaceEditBlock') ? $oPage : false;
    }

    protected function _getInplaceEditError($iBlockId)
    {
        return BxDolPage::isInplaceEditAllowed() ? ['code' => 2, 'msg' => _t('_sys_page_inplace_edit_err_not_found')] : ['code' => 1, 'msg' => _t('_sys_page_inplace_edit_err_not_allowed')];
    }

    public function serviceGetPageBlockImageData($iImageId)
    {
        $iImageId = (int)$iImageId;
        if ($iImageId <= 0)
            return false;

        $aRefs = (new BxDolPageQuery([]))->getEditorImageRefs($iImageId);
        if (empty($aRefs) || !is_array($aRefs))
            return false;

        foreach ($aRefs as $aRef) {
            $aData = json_decode($aRef['data'], true);
            if (!$this->_editorDataHasImage($aData, $iImageId))
                continue;

            $iContentId = (int)$aRef['content_id'];
            $sContentModule = (string)$aRef['content_module'];
            if (!$iContentId || $sContentModule === '') {
                $iContentId = 0;
                $sContentModule = '';
            }

            if (BxDolPage::isViewerAllowedBlock($aRef['block_id'], $iContentId, $sContentModule))
                return bx_api_get_image(['sys_images_editor', 'sys_images_editor'], $iImageId);
        }

        return false;
    }

    protected function _editorDataHasImage($aData, $iImageId)
    {
        if (!is_array($aData))
            return false;

        foreach ($aData as $mixed) {
            if (!is_array($mixed))
                continue;

            if (isset($mixed['type'], $mixed['content']) && $mixed['type'] === 'image' && (int)$mixed['content'] === (int)$iImageId)
                return true;

            if ($this->_editorDataHasImage($mixed, $iImageId))
                return true;
        }

        return false;
    }

    public function serviceGetUrlInfo($sUrl)
    {
        $oEmbed = BxDolEmbed::getObjectInstance('sys_system');
        return $oEmbed->getDataApi($sUrl);
    }

    protected function _getByRequest($sType, $sRequest, $sBlocks = '', $sParams = '')
    {
        $mixed = null;

        if(($sK = 'page') && substr_count($sRequest, $sK . '/') > 0) {
            $_GET['i'] = str_replace($sK . '/', '', $sRequest);
            $aParams = json_decode($sParams, true);
            if(!empty($aParams) && is_array($aParams))
                $_GET = array_merge($_GET, $aParams);

            $mixed = BxDolPage::getObjectInstanceByURI();
        }
        else if(($sK = 'wiki') && substr_count($sRequest, $sK . '/') > 0) {
            $sUri = str_replace($sK . '/', '', $sRequest);

            $mixed = bx_srv('system', 'wiki_page', [$sK, $sUri], 'TemplServiceWiki');
        }
        else {
            if(!empty($sParams)) {
                $aParams = json_decode($sParams, true);
                if(!empty($aParams) && is_array($aParams))
                    $_GET = array_merge($_GET, $aParams);
            }
            $mixed = BxDolPage::getPageBySeoLink($sRequest);
        }

        $aExtras = [
            'request' => $sRequest,
        ];

        if(($sUrl = $mixed) && is_string($sUrl)) {
            $aResult = ['redirect' => $sUrl];

            $aExtras = array_merge($aExtras, [
                'url' => $sUrl
            ]);
        }
        else if(($oPage = $mixed) && is_object($oPage)) {
            $aBlocks = [];
            if(!empty($sBlocks))
                $aBlocks = explode(',', $sBlocks);

            $aResult = $oPage->{'get' . bx_gen_method_name($sType) . 'API'}($aBlocks);

            $aExtras = array_merge($aExtras, [
                'page' => $oPage,
                'blocks' => $aBlocks
            ]);
        }
        else
            $aResult = [
                'code' => 404, 
                'error' => _t("_sys_request_page_not_found_cpt"), 
                'data' => [
                    'page_status' => 404
                ]
            ];

        return [$aResult, $aExtras];
    }
}

/** @} */
