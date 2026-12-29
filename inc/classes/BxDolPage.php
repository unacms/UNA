<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

define('BX_PAGE_OWNER_COVER_ALWAYS', 1); ///< the page shows its owner's cover, @see BxDolPage::getOwnerCoverMode
define('BX_PAGE_OWNER_COVER_OTHERS', 2); ///< the page shows its owner's cover except on the owner's own list (owner=1)


/**
 * Pages.
 *
 * It allows to display pages which are built from studio.
 *
 * The new system has the following page features:
 * - Layouts: page can have any structure, not just columns.
 * - SEO: page can have own SEO options, like meta tags and meta keywords, as well as instructions for search bots.
 * - Cache: page can be cached on the server.
 * - Access control: page access can be controlled using member levels.
 *
 *
 *
 * @section page_create Creating the Page object:
 *
 * 1. add record to 'sys_objects_page' table:
 *
 * - object: name of the page object, in the format: vendor prefix, underscore, module prefix, underscore, internal identifier or nothing; for example: bx_profiles_view - profile view page.
 * - title: name to display as page title.
 * - module: the module this page belongs to.
 * - layout_id: page layout to use, this is id of the record from 'sys_pages_layouts' table.
 * - visible_for_levels: bit field with set of member level ids. To use member level id in bit field - the level id minus 1 as power of 2 is used, for example:
 *      - user level id = 1 -> 2^(1-1) = 1
 *      - user level id = 2 -> 2^(2-1) = 2
 *      - user level id = 3 -> 2^(3-1) = 4
 *      - user level id = 4 -> 2^(4-1) = 8
 * - visible_for_levels_editable: it determines if 'visible_for_levels' field is editable from page builder, visibility options can be overriden by custom class and shouldn't be editable in this case.
 * - url: the page url, if it is static page.
 * - content_info: content info object name related to the content on the page,
 *                 if different from module name
 * - meta_description: meta description of the page.
 * - meta_keywords: meta keywords of the page.
 * - meta_robots: instructions for search bots.
 * - cache_lifetime: number of seconds to store cache for.
 * - cache_editable: it determines if cache can be edited from page builder.
 * - deletable: it determines if page can be deleted from page builder.
 * - override_class_name: user defined class name which is derived from BxTemplPage.
 * - override_class_file: the location of the user defined class, leave it empty if class is located in system folders.
 *
 * Page can select appropriate menu automatically if 'module' and 'object' fields in 'sys_objects_page' table are matched with 'module' and 'name' fields in 'sys_menu_items' table.
 *
 *
 * Page layout are stored in 'sys_pages_layouts' table:
 * - name: inner unique layout name.
 * - icon: layout icon to display in page builder, it should represent basic view of the layout to help studio operator determine the layout structure.
 * - title: layout name to display in page builder.
 * - template: template name to use to display page with certain layout.
 * - cells_number: number of areas in the layout, page blocks can be places into this areas(cells).
 * To define areas in the layout they should be named as '__cell_N__', where N is cell number, starting from 1.
 *
 *
 * 2. Add page blocks to 'sys_pages_blocks' table:
 * - object: page object name this block belongs to.
 * - cell_id: cell number in page layout to place block to.
 * - module: module name this block belongs to.
 * - title: block title.
 * - designbox_id: design box to use to diplay page block, it is id of the record from 'sys_pages_design_boxes' table.
 * - visible_for_levels: bit field with set of member level ids. To use member level id in bit field - the level id minus 1 as power of 2 is used, for example:
 *      - user level id = 1 -> 2^(1-1) = 1
 *      - user level id = 2 -> 2^(2-1) = 2
 *      - user level id = 3 -> 2^(3-1) = 4
 *      - user level id = 4 -> 2^(4-1) = 8
 * - type: block type
 *      - raw: HTML block, displayed in page builder as HTML textarea.
 *      - html: HTML block, displayed in page builder as visual editor, like TinyMCE.
 *      - lang: translatable language string, displayed in page builder as editable language key.
 *      - image: just an image, displayed in page builder as HTML upload form.
 *      - rss: RSS block, displayed in page builder as editable URL to RSS resource, along with number of displayed items.
 *      - menu: menu block, displayed as menu selector.
 *      - service: to display block content, the provided service method is used.
 * - content: depending on 'type' field:
 *      - raw: HTML string.
 *      - html: HTML string.
 *      - lang: language key.
 *      - image: image id in the storage and alignment (left, center, right) for example: 36\#center
 *      - rss: URL to RSS with number of displayed items, for example: http://www.example.com/rss#4
 *      - menu: menu object name.
 *      - service: serialized array of service call parameters: module - module name, method - service method name, params - array of parameters.
 * - deletable: is block deletable from page builder
 * - copyable: is block can be copied to any other page from page builder.
 * - order: block order in particular cell.
 *
 * Block design boxes are stored in 'sys_pages_design_boxes' table:
 * - id: consistent id, there are the following defines can be used in the code for each system block style:
 *      - 0 - BX_DB_CONTENT_ONLY: design box with content only - no borders, no background, no caption.
 *      - 1 - BX_DB_DEF: default design box with content, borders and caption.
 *      - 2 - BX_DB_EMPTY: just empty design box, without anything.
 *      - 3 - BX_DB_NO_CAPTION: design box with content, like BX_DB_DEF but without caption.
 *      - 10 - BX_DB_PADDING_CONTENT_ONLY: design box with content only wrapped with default padding - no borders, no background, no caption; it can be used to just wrap content with default padding.
 *      - 11 - BX_DB_PADDING_DEF: default design box with content wrapped with default padding, borders and caption.
 *      - 13 - BX_DB_PADDING_NO_CAPTION: design box with content wrapped with default padding, like BX_DB_DEF but without caption.
 * - title: block name which is displayed in studio, describes block styles.
 * - template: template name to use to display page block.
 *
 *
 * 3. Display Page.
 * Use the following sample code to display page:
 * @code
 *     $oPage = BxDolPage::getObjectInstance('sample'); // 'sample' is 'object' field from 'sys_objects_page' table, it automatically creates instance of default or custom class by object name
 *     if ($oPage)
 *         echo $oPage->getCode(); // print page
 * @endcode
 *
 */
class BxDolPage extends BxDolFactory implements iBxDolFactoryObject, iBxDolReplaceable
{
    protected static $_aBlockProcessing = [];

    /** The most tiles a bento grid is saved with, in each of its sizes: every link among them is looked up on a view. */
    const BENTO_GRID_TILES_MAX = 50;

    /**
     * Block types an operator can edit in place, on the page itself (sys_page_inplace_edit): text (a language
     * string), HTML and raw HTML.
     */
    const INPLACE_EDIT_TYPES = ['raw', 'html', 'lang'];

    /**
     * What the edit mode opens Studio's own Edit window for => Studio's grid that has the window, or Studio's page
     * builder for a block (INPLACE_STUDIO_BUILDER).
     */
    const INPLACE_STUDIO_KINDS = [
        'menu_item' => 'sys_studio_nav_items',
        'menu' => 'sys_studio_nav_menus',
        'field' => 'sys_studio_forms_fields',
        'form' => 'sys_studio_forms',
        'block' => self::INPLACE_STUDIO_BUILDER,
    ];

    /**
     * Studio's page builder, where a block's Edit window is.
     */
    const INPLACE_STUDIO_BUILDER = 'builder_pages';

    /**
     * The Studio role action that lets an operator change pages (Studio > Roles): the page builder's.
     */
    const INPLACE_EDIT_ROLE_ACTION = 'use structure';

    protected $_bIsApi;

    protected $_sObject;
    protected $_aObject;
    protected $_oQuery;
    protected $_aMarkers = [];

    protected $_sForceRedirect = false;

    /**
     * The settings a page may take from its section (Studio > Pages > page > Cover, Title: "Same as section", NULL in
     * `sys_objects_page`), with the values a section without settings of its own has and a page outside any section
     * gets: cover on for everyone, no picture of its own (the site's), hidden nowhere; the title as the cover (NULL).
     */
    const SECTION_DEFAULTS = [
        'cover' => 1,
        'cover_levels' => 0,
        'cover_image' => 0,
        'cover_hidden_on' => '',
        'title_show' => null,
        'title_hidden_on' => null,
    ];

    /**
     * The page's own values of SECTION_DEFAULTS' fields, as stored (NULL: as its section); `_aObject` has them resolved.
     */
    protected $_aObjectOwn = [];

    const COVER_SELECTED_LEVELS = 4;

    /**
     * The page's section (its submenu object), '' for none.
     */
    protected $_sSection = '';

    /**
     * Constructor
     * @param $aObject array of page options
     */
    protected function __construct($aObject)
    {
        parent::__construct();

        $this->_bIsApi = bx_is_api();

        $this->_sObject = $aObject['object'];

        // The page's section settings once, so the site, the API and the apps all get the same final values.
        foreach(array_keys(self::SECTION_DEFAULTS) as $sField)
            $this->_aObjectOwn[$sField] = array_key_exists($sField, $aObject) ? $aObject[$sField] : null;

        $aSection = false;
        if(!empty($aObject['uri']) && ($this->_sSection = BxDolPageQuery::getPageSection($aObject['uri'], isset($aObject['module']) ? $aObject['module'] : '')) !== '')
            $aSection = BxDolPageQuery::getSection($this->_sSection);

        $this->_aObject = self::resolveSectionSettings($aObject, $aSection);
        // Resolve only the request's copy. Cached rows and Studio keep the configured audience.
        if((int)$this->_aObject['cover'] === self::COVER_SELECTED_LEVELS)
            $this->_aObject['cover'] = BxDolAcl::getInstance()->isMemberLevelInSet($this->_aObject['cover_levels']) ? 1 : 0;

        $this->_oQuery = new BxDolPageQuery($this->_aObject);
    }

    /**
     * A page's section settings resolved: each field the page leaves to its section (NULL) takes the section's value,
     * a field the section leaves (a section without a row, a page outside any section) takes SECTION_DEFAULTS'. The
     * title's fields may stay NULL: the title then follows the page's cover (BxBasePage::getPageTitleMode,
     * getPageTitleHiddenOn).
     * @param array $aPage the page's row (sys_objects_page)
     * @param array|false $aSection the section's row (sys_pages_sections), [] for a section with no settings of its
     *        own, false for a page outside any section
     * @return array the page's row with the fields resolved
     */
    public static function resolveSectionSettings($aPage, $aSection)
    {
        // The selection belongs to the same scope as the cover mode.
        if(!isset($aPage['cover']))
            unset($aPage['cover_levels']);
        else if(!isset($aPage['cover_levels']))
            $aPage['cover_levels'] = 0;

        foreach(self::SECTION_DEFAULTS as $sField => $mixedDefault) {
            // Only NULL is "as the section": a page's '' hidden-on is "hidden nowhere".
            if(isset($aPage[$sField]))
                continue;

            $mixedValue = $mixedDefault;
            if(is_array($aSection) && array_key_exists($sField, $aSection) && $aSection[$sField] !== null)
                $mixedValue = $aSection[$sField];

            $aPage[$sField] = $mixedValue;
        }

        return $aPage;
    }

    /**
     * A section's settings made from its pages' (the migration that made sections), so that no page looks different:
     * for the cover's fields the value most of its pages have (the home page's on a tie), for the title's the value all
     * of them have, NULL (as the cover) where any page's follows its cover. getSectionPagesMatching then gives the pages
     * that take it from the section.
     * @param array $aPages page object => its own settings as stored (cover, cover_image, cover_hidden_on, title_show,
     *        title_hidden_on), in the section's order
     * @param string $sHome the object of the page the section's main menu item opens, '' for none
     * @return array field => value, ints, NULL for a title's field as the cover
     */
    public static function getSectionSeed($aPages, $sHome = '')
    {
        $aSection = [];
        foreach(array_keys(self::SECTION_DEFAULTS) as $sField) {
            $bTitle = in_array($sField, ['title_show', 'title_hidden_on']);

            $aCounts = [];
            $bAnyNull = false;
            foreach($aPages as $aPage) {
                if($sField === 'cover_levels' && (int)($aPage['cover'] ?? 0) !== self::COVER_SELECTED_LEVELS)
                    continue;
                $mixedValue = self::_normSectionValue(isset($aPage[$sField]) ? $aPage[$sField] : null);
                if($mixedValue === null) {
                    $bAnyNull = true;
                    continue;
                }

                $aCounts[$mixedValue] = (isset($aCounts[$mixedValue]) ? $aCounts[$mixedValue] : 0) + 1;
            }

            if(empty($aCounts) || ($bTitle && $bAnyNull)) {
                $aSection[$sField] = self::_normSectionValue(self::SECTION_DEFAULTS[$sField]);
                continue;
            }

            $iMax = max($aCounts);
            $aTop = array_keys(array_filter($aCounts, function($i) use ($iMax) { return $i == $iMax; }));

            $mixedHome = $sHome !== '' && isset($aPages[$sHome][$sField]) ? self::_normSectionValue($aPages[$sHome][$sField]) : null;
            $aSection[$sField] = $mixedHome !== null && in_array($mixedHome, $aTop, true) ? $mixedHome : (int)reset($aTop);
        }

        return $aSection;
    }

    /**
     * The fields of a section's pages that have the section's value, which they may then take from it (NULL).
     * @param array $aPages page object => its own settings as stored
     * @param array $aSection the section's settings (its row, or getSectionSeed's); a NULL there matches nothing
     * @return array page object => fields
     */
    public static function getSectionPagesMatching($aPages, $aSection)
    {
        $aResult = [];
        foreach($aPages as $sObject => $aPage) {
            $aFields = [];
            $bSameAudience = (int)($aPage['cover'] ?? 0) === (int)($aSection['cover'] ?? 0)
                && ((int)($aPage['cover'] ?? 0) !== self::COVER_SELECTED_LEVELS
                    || (int)($aSection['cover_levels'] ?? 0) === (int)($aPage['cover_levels'] ?? 0));
            foreach(array_keys(self::SECTION_DEFAULTS) as $sField) {
                if(!$bSameAudience && in_array($sField, ['cover', 'cover_levels'], true))
                    continue;
                $mixedSection = self::_normSectionValue(array_key_exists($sField, $aSection) ? $aSection[$sField] : null);
                $mixedOwn = self::_normSectionValue(isset($aPage[$sField]) ? $aPage[$sField] : null);
                if($mixedOwn !== null && $mixedSection !== null && $mixedOwn === $mixedSection)
                    $aFields[] = $sField;
            }

            if($aFields)
                $aResult[$sObject] = $aFields;
        }

        return $aResult;
    }

    /**
     * A section setting as compared: an int ('' hidden-on is 0), NULL as NULL.
     */
    protected static function _normSectionValue($mixed)
    {
        return $mixed === null ? null : (int)$mixed;
    }

    /**
     * The page's section: the submenu object of the main menu item whose tabs open it (BxDolPageQuery::getPageSection).
     * @return string '' for a page outside any section
     */
    public function getSection()
    {
        return $this->_sSection;
    }

    /**
     * Whether the page's section has its Search (Studio > Pages > a page > Edit section settings > Search in this
     * section). On by default, also for a page outside any section.
     */
    public function isSectionSearch()
    {
        if($this->_sSection === '')
            return true;

        $aSection = BxDolPageQuery::getSection($this->_sSection);
        return !isset($aSection['search']) || (int)$aSection['search'] != 0;
    }

    /**
     * The page's own value of a field it may take from its section, as stored.
     * @param string $sField a field of SECTION_DEFAULTS
     * @return mixed null where the page takes its section's
     */
    public function getOwnSetting($sField)
    {
        return isset($this->_aObjectOwn[$sField]) ? $this->_aObjectOwn[$sField] : null;
    }

    /**
     * Whether the page shows its owner's cover (the person's, group's or event's whose page it is) rather than its own:
     * a profile's or a context's pages, and the lists of a profile's items. Studio then offers only the cover's
     * show/hide and hidden-on, and says the owner's name is the title.
     * @return int 0 no, BX_PAGE_OWNER_COVER_ALWAYS always, BX_PAGE_OWNER_COVER_OTHERS except the owner's own list
     *         (`owner=1`), which shows the page's own cover and title
     */
    public static function getOwnerCoverMode()
    {
        return 0;
    }

    /**
     * getOwnerCoverMode of a page's class, without making the page (Studio edits pages with no request to show).
     * @param array $aPage the page's row (override_class_name, override_class_file)
     * @return int
     */
    public static function getOwnerCoverModeOf($aPage)
    {
        $sClass = !empty($aPage['override_class_name']) ? $aPage['override_class_name'] : '';
        if($sClass === '')
            return 0;

        // A module's class from its file, as getObjectInstance makes the page; a system one (BxTempl*) is autoloaded.
        if(!empty($aPage['override_class_file'])) {
            if(!file_exists(BX_DIRECTORY_PATH_ROOT . $aPage['override_class_file']))
                return 0;

            require_once(BX_DIRECTORY_PATH_ROOT . $aPage['override_class_file']);
        }

        if(!is_subclass_of($sClass, 'BxDolPage'))
            return 0;

        return (int)$sClass::getOwnerCoverMode();
    }

    /**
     * Get page object instance by Module name and page URI
     * @param $sModule module name
     * @param $sURI unique page URI
     * @return object instance or false on error
     */
    static public function getObjectInstanceByModuleAndURI($sModule, $sURI = '', $oTemplate = false)
    {
    	if(empty($sURI) && bx_get('i') !== false)
    		$sURI = bx_process_input(bx_get('i'));

    	if(empty($sURI))
			return false;

        $sObject = BxDolPageQuery::getPageObjectNameByURI($sURI, $sModule);
        return $sObject ? self::getObjectInstance($sObject, $oTemplate) : false;
    }

    /**
     * Get page object instance by page URI
     * @param $sURI unique page URI
     * @return object instance or false on error
     */
    static public function getObjectInstanceByURI($sURI = '', $oTemplate = false, $bRedirectCheck = false)
    {
        if(empty($sURI) && bx_get('i') !== false)
            $sURI = bx_process_input(bx_get('i'));

        if(empty($sURI))
            return false;

        $sObject = BxDolPageQuery::getPageObjectNameByURI($sURI);
        if($bRedirectCheck && !$sObject && '/' == substr($sURI, -1)) {
            unset($_GET['i']);

            header("HTTP/1.1 301 Moved Permanently");
            header('Location:' . bx_append_url_params(bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=' . trim($sURI, '/'))), $_GET));
            exit;
        }

        if(!$sObject)
            return false;

        $oObject = self::getObjectInstance($sObject, $oTemplate);
        if(($sRedirectUrl = $oObject->getForceRedirect()) !== false) {
            if(!bx_is_api()) {
                header("Location: " . $sRedirectUrl);
                exit;
            }
            else 
                $oObject = bx_api_get_relative_url($sRedirectUrl);
        }

        return $oObject;
    }

    /**
     * Get page object instance by object name
     * @param $sObject object name
     * @return object instance or false on error
     */
    static public function getObjectInstance($sObject, $oTemplate = false)
    {
        if (isset($GLOBALS['bxDolClasses']['BxDolPage!'.$sObject]))
            return $GLOBALS['bxDolClasses']['BxDolPage!'.$sObject];

        $aObject = BxDolPageQuery::getPageObject($sObject);
        if (!$aObject || !is_array($aObject))
            return false;

        $sClass = 'BxTemplPage';
        if (!empty($aObject['override_class_name'])) {
            $sClass = $aObject['override_class_name'];
            if (!empty($aObject['override_class_file']))
                require_once(BX_DIRECTORY_PATH_ROOT . $aObject['override_class_file']);
        }

        $o = new $sClass($aObject, $oTemplate);

        return ($GLOBALS['bxDolClasses']['BxDolPage!'.$sObject] = $o);
    }

	/**
     * Process page triggers.
     * Page triggers allow to automatically add page blocks to modules with no different if dependant module was install before or after the module page block belongs to.
     * For example module "Notes" adds page blocks to all profiles modules (Persons, Organizations, etc)
     * with no difference if persons module was installed before or after "Notes" module was installed.
     * @param $sPageTriggerName trigger name to process, usually specified in module installer class - @see BxBaseModGeneralInstaller
     * @return always true, always success
     */
    static public function processPageTrigger ($sPageTriggerName)
    {
        // get list of active modules
        $aModules = BxDolModuleQuery::getInstance()->getModulesBy(array(
            'type' => 'modules',
            'active' => 1,
        ));

        // get list of page block triggers
        $aPageBlocks = BxDolPageQuery::getPageTriggers($sPageTriggerName);

        // check each page block trigger for all modules
        foreach ($aPageBlocks as $aPageBlock) {
            foreach ($aModules as $aModule) {
                if (!BxDolRequest::serviceExists($aModule['name'], 'get_page_object_for_page_trigger'))
                    continue;

				$mixedPageObject = BxDolService::call($aModule['name'], 'get_page_object_for_page_trigger', array($sPageTriggerName));
                if (!$mixedPageObject)
                    continue;

                $aPageBlockRow = $aPageBlock;

                if (is_array($mixedPageObject))
                    $aPageBlockRow = array_merge($aPageBlockRow, $mixedPageObject);
                else
                    $aPageBlockRow['object'] = $mixedPageObject;
                
                BxDolPageQuery::addPageBlockToPage($aPageBlockRow);
            }
        }

        return true;
    }

    static public function multisiteLinkCheck ($sLink, $sPageUri = '', $sPageModule = '', $aQueryParams = [])
    {
        $sMultisiteDomain = self::getMultisite($sLink, $sPageUri, $sPageModule, $aQueryParams);
        if ($sMultisiteDomain) {
            if (parse_url($sMultisiteDomain, PHP_URL_HOST) !== $_SERVER['HTTP_HOST'])
                return $sMultisiteDomain . $sLink;
        }

        if (!$sMultisiteDomain && parse_url(BX_MULTISITE_URL_MAIN, PHP_URL_HOST) !== $_SERVER['HTTP_HOST']) {
            return BX_MULTISITE_URL_MAIN . $sLink;
        }

        return false;

    }

	/**
     * Get multisite link
     * @param $sLink link to check
     * @return return multisite link if provided link is multisite, or false is other case
     */
    static public function getMultisite ($sLink, $sPageUri = '', $sPageModule = '', $aQueryParams = [])
    {
        $sMultisiteDomain = '';
        if (!$sPageModule || !$aQueryParams) {

            $sQuery = parse_url($sLink, PHP_URL_QUERY);
            if ($sQuery) {

                $aQueryParams = bx_parse_str($sQuery);
                $sPageUri = !empty($aQueryParams['i']) ? $aQueryParams['i'] : false;
                if ($sPageUri) {
                    $sPageName = BxDolPageQuery::getPageObjectNameByURI($sPageUri);
                    $aPage = $sPageName ? BxDolPageQuery::getPageObject($sPageName) : false;
                    $sPageModule = $aPage ? $aPage['module'] : '';
                }
            }
        }

        $sMultisiteDomain = '';
        if (!empty($aQueryParams['profile_id'])) {
            $oProfile = BxDolProfile::getInstance($aQueryParams['profile_id']);
            if (BX_MULTISITE_MODULE == $oProfile->getModule())
                $sMultisiteDomain = $oProfile->getDisplayName();
        }
        elseif (!empty($aQueryParams['id']) && $sPageModule) {
            $sContentInfo = !empty($aPage['content_info']) ? $aPage['content_info'] : $sPageModule;
            $oContentInfo = BxDolContentInfo::getObjectInstance($sContentInfo);
            if ($oContentInfo && BX_MULTISITE_MODULE == $sPageModule) {
                $sMultisiteDomain = $oContentInfo->getContentTitle($aQueryParams['id']);
            }
            elseif ($oContentInfo && BX_MULTISITE_MODULE != $sPageModule) {
                $iPrivacy = $oContentInfo->getContentPrivacy($aQueryParams['id']);
                if (0 > $iPrivacy) {
                    $oProfile = BxDolProfile::getInstance(abs($iPrivacy));
                    if ($oProfile && BX_MULTISITE_MODULE == $oProfile->getModule())
                        $sMultisiteDomain = $oProfile->getDisplayName();
                }
            }
        }

        if ($sMultisiteDomain)
            return str_replace('{domain}', mb_strtolower($sMultisiteDomain), BX_MULTISITE_URL_PATTERN);

        return false;
    }

	/**
     * Delete SEO link
     * @param $sModule module name
     * @param $sContentInfoObject content info object
     * @param $sId content id
     * @return number of affected rows
     */
    static public function deleteSeoLink ($sModule, $sContentInfoObject, $sId)
    {
        return BxDolPageQuery::deleteSeoLink($sModule, $sContentInfoObject, $sId);
    }

	/**
     * Delete SEO links by param
     * @param $sParamName GET param name
     * @param $sId content id
     * @return number of affected rows
     */
    static public function deleteSeoLinkByParam ($sParamName, $sId)
    {
        return BxDolPageQuery::deleteSeoLinkByParam($sParamName, $sId);
    }

	/**
     * Delete SEO links by module
     * @param $sModule module name
     * @return number of affected rows
     */
    static public function deleteSeoLinkByModule ($sModule)
    {
        return BxDolPageQuery::deleteSeoLinkByModule($sModule);
    }

	/**
     * Get page object by SEO link. It takes request part from SEO link and returns page object
     * @param $sRequest request URI with SEO link
     * @return false - if page wasn't found,  
     *         page object - on success,  
     *         string URL - if permanent redirect is needed
     */
    static public function getPageBySeoLink ($sRequest)
    {
        if (!$sRequest || '/' === $sRequest || !getParam('permalinks_seo_links'))
            return false;

        // redirect to the correct URL
        if ('/' === $sRequest[-1] || $sRequest != mb_strtolower($sRequest)) {
            unset($_GET['_q']);
            $sUrl = BX_DOL_URL_ROOT . bx_append_url_params(mb_strtolower(trim($sRequest, '/')), $_GET);
            return $sUrl;    
        }

        // parse URL
        $a = explode('/', $sRequest);
        if (!$a || empty($a[0]))
            return false;

        // check page URI rewrite redirect
        $aSeoUriRewrites = BxDolPageQuery::getSeoUriRewrites();
        if (isset($aSeoUriRewrites[$a[0]])) {
            unset($_GET['_q']);
            $a[0] = $aSeoUriRewrites[$a[0]];
            $sUrl = BX_DOL_URL_ROOT . bx_append_url_params(mb_strtolower(implode('/', $a)), $_GET);
            return $sUrl;
        }

        // check page URI rewrite
        $sPageSegment = $a[0];
        $aSeoUriRewritesInv = array_flip($aSeoUriRewrites);
        if (isset($aSeoUriRewritesInv[$a[0]]))
            $a[0] = $aSeoUriRewritesInv[$a[0]];

        // get page
        $sPageName = BxDolPageQuery::getPageObjectNameByURI($a[0]);
        $aPage = $sPageName ? BxDolPageQuery::getPageObject($sPageName) : false;
        if (!$aPage)
            return false;

        // page with params
        if (!empty($a[1])) {
            $r = BxDolPageQuery::getSeoLink($aPage['module'], $a[0], ['uri' => $a[1]]);
            if (!$r && ($r = self::getSeoLinkFallback($aPage['module'], $a[0], $a[1]))) {
                // a former link of the content leads to its current one
                $rCurrent = BxDolPageQuery::getSeoLink($aPage['module'], $a[0], ['param_value' => $r['param_value']]);
                if ($rCurrent && $rCurrent['param_name'] == $r['param_name'] && $rCurrent['uri'] !== $a[1]) {
                    unset($_GET['_q']);
                    $a[0] = $sPageSegment;
                    $a[1] = $rCurrent['uri'];
                    return BX_DOL_URL_ROOT . bx_append_url_params(implode('/', $a), $_GET);
                }
            }
            if ($r)
                $_GET[$r['param_name']] = $_REQUEST[$r['param_name']] = $r['param_value'];
        }

        // multisite redirect
        if (defined('BX_MULTISITE_MODULE')) {
            list($sPageLink, $aPageParams) = bx_get_base_url_inline();
            unset($aPageParams['_q']);
            $sLink = bx_append_url_params($sPageLink, $aPageParams);
            if (0 === strpos($sLink, BX_DOL_URL_ROOT))
                $sLink = substr($sLink, strlen(BX_DOL_URL_ROOT));

            $s = BxDolPage::multisiteLinkCheck ('', $a[0], $aPage['module'], $_GET);
            if (false !== $s)
                return $s . $sLink;
        }

        // display page
        $_REQUEST['i'] = $_GET['i'] = $a[0];
        $oPage = BxDolPage::getObjectInstanceByURI($a[0], false, true);
        return $oPage;
    }
    
    /**
     * The content an SEO link which isn't in sys_seo_links names: a module whose links change (a
     * task's number takes its community's new prefix) knows its former ones.
     * @param $sModule module of the page
     * @param $sPageUri page URI
     * @param $sUri the last part of the link
     * @return array ['param_name' => ..., 'param_value' => ...] or false when no module knows it
     */
    static public function getSeoLinkFallback ($sModule, $sPageUri, $sUri)
    {
        $aLink = false;

        /**
         * @hooks
         * @hookdef hook-system-seo_link_not_found 'system', 'seo_link_not_found' - hook to find the content of an SEO link which isn't in sys_seo_links
         * - $unit_name - equals `system`
         * - $action - equals `seo_link_not_found`
         * - $object_id - not used
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `module` - [string] module of the page
         *      - `page_uri` - [string] page URI
         *      - `uri` - [string] the last part of the link
         *      - `link` - [array] by ref, set it to ['param_name' => 'id', 'param_value' => '12'] for the content the link names
         * @hook @ref hook-system-seo_link_not_found
         */
        bx_alert('system', 'seo_link_not_found', 0, false, [
            'module' => $sModule,
            'page_uri' => $sPageUri,
            'uri' => $sUri,
            'link' => &$aLink,
        ]);

        if (!is_array($aLink) || !isset($aLink['param_name'], $aLink['param_value']) || !in_array($aLink['param_name'], ['id', 'profile_id'], true))
            return false;

        return ['param_name' => $aLink['param_name'], 'param_value' => (string)$aLink['param_value']];
    }

	/**
     * Process SEO links. It takes request part from SEO link and process it
     * to make it work as regular page link
     * @param $sRequest request URI with SEO link
     * @return true - if page was found and processed correctly, false - if page wasn't found
     */
    static public function processSeoLink ($sRequest)
    {
        $mixed = self::getPageBySeoLink($sRequest);
        if (($sUrl = $mixed) && is_string($sUrl)) {
            header('Location:' . $sUrl, true, 301);
            exit;
        }
        elseif (($oPage = $mixed) && is_object($oPage)) {
            $oPage->displayPage();
            return true;
        }
        else {
            return false;
        }
    }

	/**
     * Transform regular link to SEO link. It takes regular list as param and return SEO link.
     * @param $sLink regular link
     * @param $sPrefix prefix to add to the final URL, usually BX_DOL_URL_ROOT
     * @param $aParams additional GET params
     * @return SEO link string on success, false if transform failed or not necessary
     */
    static public function transformSeoLink ($sLink, $sPrefix, $aParams = array())
    {
        static $aMemoryUrls = [];
        $sMemoryUrlCacheKey = $sLink . serialize($aParams);
        if (isset($aMemoryUrls[$sMemoryUrlCacheKey]))
            return $aMemoryUrls[$sMemoryUrlCacheKey];

        if (!getParam('permalinks_seo_links'))
            return false;

        if (0 !== strncmp('page.php', $sLink, 8)) // only page.php links are supported
            return false;

        $sQuery = parse_url($sLink, PHP_URL_QUERY);
        if (false === $sQuery)
            return false;

        if (function_exists('bx_parse_str'))
            $aQueryParams = bx_parse_str($sQuery);
        else
            parse_str($sQuery, $aQueryParams);

        $sPageUri = !empty($aQueryParams['i']) ? $aQueryParams['i'] : false;
        unset($aQueryParams['i']);

        if (!$sPageUri) // page URI wasn't found
            return false;

        $sPageModule = '';

        $aSeoParams = array('id', 'profile_id'); // supported SEO params which are transformed to SEO strings
        $sSeoParamName = '';
        $sSeoParamValue = '';
        $sSeoTitle = '';
        if ('cmts-view' != $sPageUri) {
            foreach ($aSeoParams as $k) {
                if (empty($aQueryParams[$k]) && empty($aParams[$k]))
                    continue;
                $sSeoParamName = $k;
                $sSeoParamValue = !empty($aParams[$k]) ? $aParams[$k] : $aQueryParams[$k];
                unset($aQueryParams[$k]);
                unset($aParams[$k]);
                break; // only 1 SEO param will be transformed
            }
        }
        if (!empty($sSeoParamValue) && 0 === strpos($sSeoParamValue, '{'))
            return false;
        
        $aSeoUriRewrites = BxDolPageQuery::getSeoUriRewrites();
        if (isset($aSeoUriRewrites[$sPageUri])) {
            $sSeoPageUri = $aSeoUriRewrites[$sPageUri];
        } else {
            $sSeoPageUri = $sPageUri;
        }

        if ($sSeoParamName && $sSeoParamValue) { // process page with SEO param
            $sPageName = BxDolPageQuery::getPageObjectNameByURI($sPageUri);
            $aPage = $sPageName ? BxDolPageQuery::getPageObject($sPageName) : false;
            if ($aPage) {
                $sPageModule = $aPage['module'];
                $sContentInfo = !empty($aPage['content_info']) ? $aPage['content_info'] : $aPage['module'];
                $bSeoUrlFound = true;

                if ('id' == $sSeoParamName) {
                    $oContentInfo = BxDolContentInfo::getObjectInstance($sContentInfo);
                    if (!$oContentInfo) {
                        $bSeoUrlFound = false;
                    }
                }
                elseif ('profile_id' == $sSeoParamName) {
                    $oProfile = BxDolProfile::getInstance($sSeoParamValue);
                    if (!$oProfile) {
                        $bSeoUrlFound = false;
                    }
                }

                $r = false;
                if (!$bSeoUrlFound) {
                    $sSeoPageUri = false;
                } else {
                    $r = BxDolPageQuery::getSeoLink($sPageModule, $sPageUri, ['param_value' => $sSeoParamValue]);
                }
                if ($bSeoUrlFound && !$r) {
                    // the title is needed only for the URI of a new SEO link, so it isn't read when the link exists
                    if ('id' == $sSeoParamName) {
                        $sSeoTitle = $oContentInfo->getContentTitle($sSeoParamValue);
                        if (empty($sSeoTitle)) {
                            $sSeoTitle = base_convert((string)sprintf('%u', crc32($sSeoParamValue . BX_DOL_SECRET)), 10, 36);
                        }
                    }
                    elseif ('profile_id' == $sSeoParamName) {
                        $sSeoTitle = $oProfile->getDisplayName();
                    }

                    $sSeoTitleLimited = BxTemplFunctions::getInstance()->getStringWithLimitedLength($sSeoTitle, 45);
                    $sUri = uriGenerate ($sSeoTitleLimited, 'sys_seo_links', 'uri', ['cond' => ['module' => $sPageModule, 'page_uri' => $sPageUri]]);

                    /**
                     * @hooks
                     * @hookdef hook-system-uri_generate 'system', 'uri_generate' - hook to override SEO URI generated for a page
                     * - $unit_name - equals `system`
                     * - $action - equals `uri_generate`
                     * - $object_id - not used
                     * - $sender_id - not used
                     * - $extra_params - array of additional params with the following array keys:
                     *      - `module` - [string] module name
                     *      - `page_uri` - [string] page default URI
                     *      - `param_name` - [string] param name
                     *      - `param_value` - [string] param value
                     *      - `title` - [string] SEO page title
                     *      - `uri` - [string] by ref, generated SEO URI, can be overridden in hook processing
                     * @hook @ref hook-system-uri_generate
                     */
                    bx_alert('system', 'uri_generate', 0, false, [
                        'module' => $sPageModule,
                        'page_uri' =>$sPageUri,
                        'param_name' => $sSeoParamName,
                        'param_value' => $sSeoParamValue,
                        'title' => $sSeoTitle,
                        'uri' => &$sUri,
                        'uri_ref' => &$sUri,
                    ]);

                    BxDolPageQuery::insertSeoLink($sPageModule, $sPageUri, $sSeoParamName, $sSeoParamValue, $sUri);
                }
                elseif ($r && $r['param_name'] == $sSeoParamName) {
                    $sUri = $r['uri'];
                } 
                else {
                    $sUri = false;
                }

                if ($sUri)
                    $sSeoPageUri .= '/' . $sUri;
                else
                    $sSeoPageUri = false;
            }
        }

        $sRet = false;        
        if ($sSeoPageUri) {
            $sLinkTransformed = $sPrefix . bx_append_url_params($sSeoPageUri, array_merge($aQueryParams, $aParams), false);
            if (defined('BX_MULTISITE_MODULE')) {
                $s = BxDolPage::multisiteLinkCheck ($sLinkTransformed, $sPageUri, $sPageModule, [$sSeoParamName => $sSeoParamValue]);
                if (false !== $s) 
                    $sRet = $s;
            }
            else {
                $sRet = $sLinkTransformed;
            }
        }
        
        $aMemoryUrls[$sMemoryUrlCacheKey] = $sRet;

        return $sRet;
    }

	/**
     * Transform SEO regular link into regular link with permalinks off.
     * @param $sSeoLink SEO link
     * @param $sPrefix prefix to add to the final URL, usually BX_DOL_URL_ROOT
     * @return unSEO link string on success, false if no transform is needed
     */
    static public function untransformSeoLink ($sSeoLink, $sPrefix)
    {
        // check for standard links first
        if (preg_match('/^(page\/|s\/|m\/|modules\/|page\.php|storage\.php)/', $sSeoLink))
            return false;

        // parse link
        $aParts = parse_url($sSeoLink);
        if (!$aParts || empty($aParts['path']))
            return false;

        $aUris = explode('/', trim($aParts['path'], '/'));

        // check if link starts with page URI and page with this URI exists 
        if (!$aUris || empty($aUris[0]) || !($sPageName = BxDolPageQuery::getPageObjectNameByURI($aUris[0], false, true)))
            return false;

        $aPage = BxDolPageQuery::getPageObject ($sPageName);

        // make final URL
        $s = 'page.php?i=' . $aPage['uri'];

        // add params
        if (!empty($aUris[1])) {
            if ($aPage) {
                $r = BxDolPageQuery::getSeoLink($aPage['module'], $aPage['uri'], ['uri' => urldecode($aUris[1])]);     
                if (!$r)
                    return false;
                $s .= '&' . $r['param_name'] . '=' .  $r['param_value'];
            }
        }

        return $s . (!empty($aParts['query']) ? '&' . $aParts['query'] : '');
    }

	/**
     * Perform SEO redorect from regular pages if needed
     * @param $sSeoLink SEO link
     * @param $sPrefix prefix to add to the final URL, usually BX_DOL_URL_ROOT
     * @return unSEO link string on success, false if no transform is needed
     */
    static public function seoRedirect ()
    {
        if (!getParam('permalinks_seo_links'))
            return;

        list($sPageLink, $aPageParams) = bx_get_base_url_inline();
        $sLink = bx_append_url_params($sPageLink, $aPageParams);
        if (0 === strpos($sLink, BX_DOL_URL_ROOT))
            $sLink = substr($sLink, strlen(BX_DOL_URL_ROOT));

        if (defined('BX_MULTISITE_MODULE')) {
            $s = BxDolPage::multisiteLinkCheck ($sLink);
            if (false !== $s) {
                header('Location:' . $s, true, 301);
                exit;
            }
        }

        if ($sSeoLink = self::transformSeoLink ($sLink, BX_DOL_URL_ROOT)) {
            header("Location:{$sSeoLink}", true, 301);
            exit;
        }
    }

    static public function getSeoHash($s)
    {
        return base_convert(substr(md5($s), -8), 16, 36);
    }

    /**
     * Static method to Get embed code
     * @return string.
     */
    static public function getEmbedData ($sUrl)
    {
        $sUrl = urldecode($sUrl);
        $aParams = [];
        
        $aUrl = bx_get_base_url($sUrl);
        if (!isset($aUrl[1]['i'])){
            return [];
        }
            
        $sUri = $aUrl[1]['i'];
        unset($aUrl[1]['i']);
        $aParams = $aUrl[1];

        $oContentInfo = false;
        if (isset($aParams['id'])) {
            // The content's own page is checked: another page of the module ignores the id.
            $oContentInfo = BxDolContentInfo::getObjectInstance(BxDolPageQuery::getContentInfoObjectNameByURI($sUri));
            if (!$oContentInfo)
                return [];

            list(, $aLink) = bx_get_base_url($oContentInfo->getContentLink((int)$aParams['id']));
            if (!isset($aLink['i']) || $aLink['i'] !== $sUri)
                return [];

            $aParams = ['id' => (int)$aParams['id']];
        }

        // Nothing is given out of a page the viewer can't open (private, pending or deleted content).
        if (!($oPage = self::_getEmbedPage($sUri, $aParams)))
            return [];

        $sTitle = $sAuthorName = $sAuthorUrl = $sThumb = $sHtml = '';
        if ($oContentInfo) {
            $sTitle = $oContentInfo->getContentTitle($aParams['id']);
            $iAuthor = $oContentInfo->getContentAuthor($aParams['id']);
            if(($oAuthor = BxDolProfile::getInstance($iAuthor)) !== false) {
                $sAuthorName = $oAuthor->getDisplayName();
                $sAuthorUrl = $oAuthor->getUrl();
            }
            $sThumb = $oContentInfo->getContentThumb($aParams['id']);
            $sHtml = $oContentInfo->getContentEmbed($aParams['id']);
        }
        else {
            $sTitle = $oPage->_getPageTitle();
            $sHtml = BxDolTemplate::getInstance()->parseHtmlByName('embed.html', [
                'title' => $sTitle,
                'url' => BX_DOL_URL_ROOT . 'page.php?a=embed&o=' . $oPage->getName()
            ]);
        }
        return ['url' => $sUrl, 'title' => $sTitle, 'author_name' => $sAuthorName, 'author_url' => $sAuthorUrl, 'thumbnail_url' => $sThumb, 'html' => $sHtml];
    }

    /**
     * Get the page of an embed url when the viewer can open it.
     * A page reads its params from the request, so a new page object is made for the url's params only,
     * then the request and the page object cached for it (the share popup's own page) are put back.
     * @return page object or false
     */
    static protected function _getEmbedPage($sUri, $aParams)
    {
        if (!($sObject = BxDolPageQuery::getPageObjectNameByURI($sUri)))
            return false;

        $sKey = 'BxDolPage!' . $sObject;
        $oCached = $GLOBALS['bxDolClasses'][$sKey] ?? null;
        $aRequest = [$_GET, $_POST, $_REQUEST];

        $_GET = $_REQUEST = array_merge(['i' => $sUri], $aParams);
        $_POST = [];
        unset($GLOBALS['bxDolClasses'][$sKey]);

        $oPage = BxDolPage::getObjectInstance($sObject);
        $bOpen = $oPage && $oPage->isAvailablePage() === true && $oPage->isVisiblePage() === true;

        list($_GET, $_POST, $_REQUEST) = $aRequest;
        if ($oCached)
            $GLOBALS['bxDolClasses'][$sKey] = $oCached;
        else
            unset($GLOBALS['bxDolClasses'][$sKey]);

        return $bOpen ? $oPage : false;
    }

    /**
     * The viewer may read this block: the page is available and visible, the block's membership mask matches,
     * and a content-scoped row is an entry the viewer may open.
     */
    static public function isViewerAllowedBlock($iBlockId, $iContentId = 0, $sContentModule = '')
    {
        $oDb = new BxDolPageQuery([]);
        $aBlock = $oDb->getBlockById((int)$iBlockId);
        if (empty($aBlock) || empty($aBlock['object']))
            return false;

        $aPage = BxDolPageQuery::getPageObject($aBlock['object']);
        if (empty($aPage))
            return false;

        if (!empty($aPage['uri']) && self::isLockedFromUnauthenticated($aPage['uri']))
            return false;

        if (!isAdmin() && !BxDolAcl::getInstance()->isMemberLevelInSet($aPage['visible_for_levels']))
            return false;

        if (!isAdmin() && !BxDolAcl::getInstance()->isMemberLevelInSet($aBlock['visible_for_levels']))
            return false;

        $oPage = self::getObjectInstance($aBlock['object']);
        if (!$oPage)
            return false;

        // A content page has no entry until the request names one. The module view check below is that entry.
        $bPageOpen = $oPage->isAvailablePage() === true && $oPage->isVisiblePage() === true;
        if ($iContentId && $sContentModule !== '') {
            if (!BxDolModuleQuery::getInstance()->isEnabledByName($sContentModule))
                return false;
            if (!bx_is_srv($sContentModule, 'check_allowed_with_content'))
                return false;
            if (bx_srv($sContentModule, 'check_allowed_with_content', ['view', (int)$iContentId]) !== CHECK_ACTION_RESULT_ALLOWED)
                return false;

            return true;
        }

        return $bPageOpen;
    }

    static public function getPageBlockData($iBlockId, $iContentId = 0, $sContentModule = '')
    {
        $oDb = new BxDolPageQuery([]);

        $sData = $oDb->getPageBlockData($iBlockId, $iContentId, $sContentModule);
        $aData = !empty($sData) ? json_decode($sData, true) : [];
        if(!is_array($aData))
            return [];

        foreach($aData as &$j) {
            if(!is_array($j))
                continue;

            foreach($j as &$k) {
                if(!is_array($k))
                    continue;

                $mixedContent = $k['content'] ?? null;
                switch($k['type'] ?? '') {
                    case 'image':
                        if(!is_numeric($mixedContent) || (int)$mixedContent <= 0)
                            break;

                        $aImage = bx_api_get_image(['sys_images_editor', 'sys_images_editor'], (int)$mixedContent);
                        if($aImage && is_array($aImage))
                            $k['content'] = $aImage;
                        break;

                    case 'link':
                        if(is_string($mixedContent) && $mixedContent !== '' && ($oEmbed = BxDolEmbed::getObjectInstance('sys_system')) !== false)
                            $k['content_data'] = $oEmbed->getDataApi($mixedContent);
                        break;
                }
            }
        }

        return $aData;
    }

    /**
     * The viewer may change the data of a block: who may edit the entry on an entry's page, an administrator elsewhere.
     */
    static public function isEditAllowedBlockData($iContentId = 0, $sContentModule = '')
    {
        if ((int)$iContentId > 0 && !empty($sContentModule) && bx_is_srv($sContentModule, 'check_allowed_with_content'))
            return bx_srv($sContentModule, 'check_allowed_with_content', ['edit', (int)$iContentId]) === CHECK_ACTION_RESULT_ALLOWED;

        return isAdmin();
    }

    /**
     * Save a bento grid as its editor sends it.
     * A picture new to the grid is taken only from the one who has uploaded it: the grid gives its viewers the
     * address of every picture it holds. The pictures are then marked as used, or the storage deletes them as
     * abandoned uploads.
     * A tile without proper content is left out, and a grid with more than BENTO_GRID_TILES_MAX tiles in a size is refused.
     * @param $aData {lg: [tiles], sm: [tiles]}
     * @return true when the grid is saved
     */
    static public function saveBentoGrid($iBlockId, $iContentId, $sContentModule, $aData)
    {
        $oDb = new BxDolPageQuery([]);
        $iBlockId = (int)$iBlockId;
        $iContentId = (int)$iContentId;

        $aBlock = $oDb->getBlockById($iBlockId);
        if (empty($aBlock) || $aBlock['type'] != 'bento_grid')
            return false;

        $aPage = BxDolPageQuery::getPageObject($aBlock['object']);
        if (empty($aPage))
            return false;

        $sPageModule = in_array($aPage['module'], ['system', 'custom']) ? '' : $aPage['module'];
        if ($sPageModule !== $sContentModule || !self::isEditAllowedBlockData($iContentId, $sContentModule))
            return false;

        $aTiles = [];
        foreach (['lg', 'sm'] as $sSize) {
            $aTiles[$sSize] = self::_getBentoGridTiles($aData[$sSize] ?? []);
            if (count($aTiles[$sSize]) > self::BENTO_GRID_TILES_MAX)
                return false;
        }

        $iProfileId = (int)bx_get_logged_profile_id();
        $oStorage = BxDolStorage::getObjectInstance('sys_images_editor');

        $aSaved = json_decode((string)$oDb->getPageBlockData($iBlockId, $iContentId, $sContentModule), true);
        $aSavedImages = self::getBentoGridImages($aSaved);

        $aImages = self::getBentoGridImages($aTiles);
        foreach ($aImages as $iImageId) {
            if (isset($aSavedImages[$iImageId]) || isAdmin())
                continue;

            $aFile = $oStorage ? $oStorage->getFile($iImageId) : false;
            if (!$iProfileId || !$aFile || (int)$aFile['profile_id'] != $iProfileId)
                return false;
        }

        if ($oDb->setPageBlockData($iBlockId, $iContentId, $sContentModule, $aTiles) === false)
            return false;

        if ($aImages && $oStorage)
            $oStorage->afterUploadCleanup(array_values($aImages), $iProfileId);

        return true;
    }

    /**
     * The tiles of one size of a bento grid whose content is what their type needs: a picture's file id, an address
     * or a text. Other types (a map) are kept as they are, nothing is read by their content.
     */
    static protected function _getBentoGridTiles($mixedTiles)
    {
        $aTiles = [];
        foreach (is_array($mixedTiles) ? $mixedTiles : [] as $aTile) {
            if (!is_array($aTile) || empty($aTile['type']) || !is_string($aTile['type']))
                continue;

            $mixedContent = $aTile['content'] ?? null;
            switch ($aTile['type']) {
                case 'image':
                    // 0: a picture saved before its id was kept, known by its address only.
                    if (!is_numeric($mixedContent))
                        continue 2;
                    $aTile['content'] = max(0, (int)$mixedContent);
                    break;

                case 'link':
                    if (!is_string($mixedContent) || trim($mixedContent) === '')
                        continue 2;
                    break;

                case 'text':
                    if (!is_string($mixedContent))
                        continue 2;
                    break;
            }

            $aTiles[] = $aTile;
        }

        return $aTiles;
    }

    /**
     * Ids of the pictures of a bento grid, by id: of its image tiles only. Who may see a picture and who may save it
     * are both told by this list.
     */
    static public function getBentoGridImages($aData)
    {
        $aImages = [];
        foreach (is_array($aData) ? $aData : [] as $aTiles)
            foreach (is_array($aTiles) ? $aTiles : [] as $aTile)
                if (is_array($aTile) && ($aTile['type'] ?? '') == 'image' && is_numeric($aTile['content'] ?? null) && ($iImageId = (int)$aTile['content']) > 0)
                    $aImages[$iImageId] = $iImageId;

        return $aImages;
    }

    static public function setPageBlockData($iBlockId, $iContentId = 0, $sContentModule = '', $mixedData = '')
    {
        $oDb = new BxDolPageQuery([]);

        $sData = is_array($mixedData) ? json_encode($mixedData) : $mixedData;

        return $oDb->setPageBlockData($iBlockId, $iContentId, $sContentModule, $sData);
    }
    
    static public function getBlockProcessing()
    {
        return self::$_aBlockProcessing;
    }

    static public function setBlockProcessing($aBlock)
    {
        self::$_aBlockProcessing = $aBlock && is_array($aBlock) ? $aBlock : [];
    }

    static public function unsetBlockProcessing()
    {
        self::$_aBlockProcessing = [];
    }

    /**
     * Display complete page
     */
    public function displayPage ($oTemplate = null)
    {
        $sSessionKey = 'sys_entrance_url';
        $oSession = BxDolSession::getInstance();
        if(!$oSession->getValue($sSessionKey)) {
            list($sPageLink, $aPageParams) = bx_get_base_url_inline();

            $oSession->setValue($sSessionKey, bx_append_url_params($sPageLink, array_intersect_key($aPageParams, array_flip(['i', 'id', 'profile_id']))));
        }

        if(isLogged())
            BxDolAccount::getInstance()->isNeedChangePassword();

        if ($this->isLockedFromUnauthenticated ($this->_aObject['uri'])) {
            $this->redirectToLoginForm();
            exit;
        }

        if (self::isLockedFromNoProfile($this->_aObject['uri'])) {
            header('Location: ' . self::getProfileRequiredUrl());
            exit;
        }

        if(!$oTemplate)
            $oTemplate = BxDolTemplate::getInstance();

        $oTemplate->setPageNameIndex(BX_PAGE_DEFAULT);
        header('Vary: HX-Request, HX-Target', false);
        if(($sHxTarget = bx_get_htmx_target()) !== false) 
            $oTemplate->setPageNameIndexByTarget($sHxTarget);

        $oTemplate->setPageUrl($this->_aObject['url']);
        $oTemplate->setPageType($this->getType());
        $oTemplate->setPageInjections($this->getInjections());
        if($oTemplate->getPageNameIndex() == BX_PAGE_CONTENT_PRELOAD)
            $oTemplate->setPageContent('page_main_code', $this->getIncludes());
        else
            $oTemplate->setPageContent('page_main_code', $this->getCode());
        $oTemplate->getPageCode();
    }

    public function getId ()
    {
    	return (int)$this->_aObject['id'];
    }

    public function getType ()
    {
        if (defined('BX_MULTISITE_FORCE_PAGETYPE') && defined('BX_MULTISITE_MODULE')) {

            list($sPageLink, $aPageParams) = bx_get_base_url_inline();
            $sLink = bx_append_url_params($sPageLink, $aPageParams);
            if (0 === strpos($sLink, BX_DOL_URL_ROOT))
                $sLink = substr($sLink, strlen(BX_DOL_URL_ROOT));

            if (BxDolPage::getMultisite ($sLink))
                return BX_MULTISITE_FORCE_PAGETYPE;
        }

        return (int)$this->_aObject['type_id'];
    }

    public function getModule ()
    {
    	return $this->_aObject['module'];
    }
    
    public function getSubMenu ()
    {
        return $this->_aObject['submenu'];
    }

    /**
     * Whether a text block (`lang` type, by its language key) still has the default text UNA ships, which the operator
     * hasn't saved yet: Terms and Privacy. The keys are in `sys_page_lang_blocks_review`; saving the block in Studio
     * removes its key (setLangBlockReviewed). The page shows the operator a note to review the text.
     * @param string $sKey language key of the block's text
     * @return boolean
     */
    public static function isLangBlockToReview($sKey)
    {
        $sKey = trim((string)$sKey);
        return $sKey !== '' && in_array($sKey, self::_getLangBlocksToReview(), true);
    }

    /**
     * The operator saved a text block: stop asking to review its text.
     * @param string $sKey language key of the block's text
     */
    public static function setLangBlockReviewed($sKey)
    {
        $aKeys = self::_getLangBlocksToReview();
        if(($iIndex = array_search(trim((string)$sKey), $aKeys, true)) === false)
            return;

        unset($aKeys[$iIndex]);
        setParam('sys_page_lang_blocks_review', implode(',', $aKeys));
    }

    protected static function _getLangBlocksToReview()
    {
        return array_values(array_filter(array_map('trim', explode(',', (string)getParam('sys_page_lang_blocks_review')))));
    }

    /**
     * Whether the viewer may edit text, HTML and raw blocks in place, on the page: the setting is on
     * (sys_page_inplace_edit), the viewer is an operator and their Studio role lets them change pages.
     * @return boolean
     */
    public static function isInplaceEditAllowed()
    {
        if(getParam('sys_page_inplace_edit') != 'on' || !isAdmin())
            return false;

        // Every menu, menu item and form row asks: the Studio role is read once a request per account.
        static $aAllowed = [];
        $iAccountId = (int)getLoggedId();
        if(!isset($aAllowed[$iAccountId]))
            $aAllowed[$iAccountId] = (bool)BxDolStudioRolesUtils::getInstance()->isActionAllowed(self::INPLACE_EDIT_ROLE_ACTION);

        return $aAllowed[$iAccountId];
    }

    /**
     * Whether the operator may open Studio's own Edit window from the edit mode for this kind of thing (one of
     * INPLACE_STUDIO_KINDS): Studio's grids and its page builder are for administrators whose Studio role gives them
     * that part of Studio (BxDolStudioGrid::_isVisibleGrid, BxDolStudioPage::isAccessAllowed).
     * @param string $sKind menu_item, menu, field, form or block
     * @return boolean
     */
    public static function isInplaceStudioAllowed($sKind)
    {
        if(!isset(self::INPLACE_STUDIO_KINDS[$sKind]) || !isAdmin())
            return false;

        $sObject = self::INPLACE_STUDIO_KINDS[$sKind];
        if($sObject == self::INPLACE_STUDIO_BUILDER)
            return BxDolStudioRolesUtils::getInstance()->isPageAllowed($sObject);

        return BxDolStudioGrid::isAllowedForRole($sObject);
    }

    /**
     * What the apps' edit mode may do for this operator, for the page's API data: edit the captions in place, move
     * blocks, menu items and form fields, and open Studio's Edit window for which kinds (INPLACE_STUDIO_KINDS).
     * Null when the edit mode is not theirs.
     * @return array|null {text: true, order: true, settings: kinds}
     */
    public static function getInplaceEditAPI()
    {
        if(!self::isInplaceEditAllowed())
            return null;

        $aKinds = [];
        foreach(array_keys(self::INPLACE_STUDIO_KINDS) as $sKind)
            if(self::isInplaceStudioAllowed($sKind))
                $aKinds[] = $sKind;

        return ['text' => true, 'order' => true, 'settings' => $aKinds];
    }

    /**
     * Whether a block of this type can be edited in place.
     * @param string $sType block type
     * @return boolean
     */
    public static function isInplaceEditType($sType)
    {
        return in_array($sType, self::INPLACE_EDIT_TYPES, true);
    }

    /** A browse page may keep its category or offset in the guest canonical. */
    public function getGuestBrowseCanonicalQuery()
    {
        return null;
    }

    /**
     * The meta description of a page by its object name, without making the page: the page's own description, else
     * the site's default one (`_sys_page_meta_description_default`), with the site's title in place of its marker.
     * For a script that stands in for a page (splash.php for the home page). Empty when both are.
     */
    public static function getMetaDescriptionByObject($sObject)
    {
        $aObject = BxDolPageQuery::getPageObject($sObject);
        $sKey = is_array($aObject) ? (string)$aObject['meta_description'] : '';

        $sResult = $sKey !== '' ? _t($sKey) : '';
        if(trim(strip_tags($sResult)) === '') {
            $sResult = _t('_sys_page_meta_description_default');
        }

        $sResult = bx_replace_markers($sResult, ['site_title' => getParam('site_title')]);
        return trim(strip_tags($sResult)) !== '' ? $sResult : '';
    }

    public function getMetaDescription ()
    {
        return $this->_aObject['meta_description'];
    }

    public function getName ()
    {
    	return $this->_sObject;
    }
    
    public function getObject ()
    {
    	return $this->_aObject;
    }
    
    public function getInjections ()
    {
        $aResult = array();

        foreach($this->_aObject as $sKey => $sValue)
            if(strpos($sKey, 'inj_') === 0)
                $aResult[substr($sKey, 4)] = $sValue;

        return $aResult;
    }

    public function getForceRedirect ()
    {
        return $this->_sForceRedirect ?: false;
    }

    public function setForceRedirect ($sUrl)
    {
        $this->_sForceRedirect = $sUrl;
    }

    public function setTitle ($sTitle)
    {
        return $this->_aObject['title'] = $sTitle;
    }

    /**
     * Add replace markers. Markers are replaced in raw, html, lang blocks and page title, description, keywords and block titles.
     * @param $a array of markers as key => value
     * @return true on success or false on error
     */
    public function addMarkers ($a)
    {
        if (empty($a) || !is_array($a))
            return false;
        $this->_aMarkers = array_merge ($this->_aMarkers, $a);
        return true;
    }

    public function isAvailablePage ()
    {
        return $this->_isAvailablePage($this->_aObject);
    }

    public function isVisiblePage ()
    {
        return $this->_isVisiblePage($this->_aObject);
    }

    /**
     * Check if page can be seen by viewer.
     * @param array $a - page object.
     * @return type boolean (true or false).
     */
    public function isPage()
    {
        return $this->_isAvailablePage($this->_aObject) === true && $this->_isVisiblePage($this->_aObject) === true;
    }

    public function isVisiblePageSubmenu ()
    {
        return $this->_aObject['submenu'] != 'disabled';
    }

    public function isEditAllowed ()
    {
        return false;
    }

    public function isDeleteAllowed ()
    {
        return false;
    }

    /**
     * Replace provided markers in a string
     * @param $mixed string or array to replace markers in
     * @return string where all occured markers are replaced
     */
    protected function _replaceMarkers ($mixed, $aAdditionalMarkers = array())
    {
        return bx_replace_markers($mixed, array_merge($this->_aMarkers, $aAdditionalMarkers));
    }

    /**
     * Check if page block is visible.
     */
    protected function _isVisibleBlock ($a)
    {
        return BxDolAcl::getInstance()->isMemberLevelInSet($a['visible_for_levels']);
    }

    /**
     * Check if page is available.
     * @param type $a - page object.
     * @return boolean true if available, false or a string with error message otherwise.
     */
    protected function _isAvailablePage ($a)
    {
        return true;
    }

    /**
     * Check if page is visible.
     * @param array $a - page object.
     * @return boolean true if visible, false or a string with error message otherwise.
     */
    protected function _isVisiblePage ($a)
    {
        return isAdmin() || BxDolAcl::getInstance()->isMemberLevelInSet($a['visible_for_levels']);
    }

    public static function isLockedFromUnauthenticated ($sUri)
    {
        if (!isLogged() && getParam('sys_lock_from_unauthenticated') && !defined('BX_DOL_CRON_EXECUTE')) {
            $aURIs = explode(',', getParam('sys_lock_from_unauthenticated_exceptions'));
            array_walk($aURIs, function (&$sVal) {
                $sVal = trim($sVal);
            });
            $aI = array_combine($aURIs, array_fill(0, count($aURIs), 1));

            // The login pages are always open: locked pages send guests to the login form, member.php and the OAuth2 authorization
            // show it too, and two-factor login goes on to its SMS and code steps (they show nothing without a password checked first).
            // Only the page decides, never the request: its url, query string and path info are the guest's to write.
            if (!in_array($sUri, ['login', 'login-step2', 'login-step3']) && !isset($aI[$sUri])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether a page is closed to an account that has to create a profile first (BxDolAccount::isProfileRequired). Its
     * account pages and the profile creation pages stay open; every other page sends it to profile creation.
     */
    public static function isLockedFromNoProfile ($sUri)
    {
        if (!BxDolAccount::isProfileRequired() || strncmp((string)$sUri, 'account-', 8) === 0)
            return false;

        return !in_array($sUri, self::getProfileCreationPages(), true);
    }

    /**
     * Where an account that has to create a profile first goes: straight to the profile form when there is one kind of
     * profile, else to the profile switcher, which lists them (the apps do the same).
     */
    public static function getProfileRequiredUrl ()
    {
        $aUris = self::getProfileCreationPages();

        return bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=' . (count($aUris) == 1 ? $aUris[0] : 'account-profile-switcher')));
    }

    /**
     * The profile creation pages: the page of each active item of the add profile menu (sys_add_profile).
     */
    public static function getProfileCreationPages ()
    {
        $aMenu = BxDolMenuQuery::getMenuObject('sys_add_profile');
        if (empty($aMenu))
            return [];

        $aUris = [];
        foreach ((new BxDolMenuQuery($aMenu))->getMenuItemsFromSet($aMenu['set_name']) as $aItem) {
            if (empty($aItem['active']))
                continue;

            $aQuery = [];
            parse_str((string)parse_url((string)$aItem['link'], PHP_URL_QUERY), $aQuery);
            if (!empty($aQuery['i']))
                $aUris[] = $aQuery['i'];
        }

        return $aUris;
    }

    public static function redirectToLoginForm ()
    {
        header("Location: " . bx_append_url_params(bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=login')), ['relocate' => bx_get_self_url()]));
        exit;
    }
}

/** @} */
