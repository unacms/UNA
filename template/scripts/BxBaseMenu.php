<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 * @{
 */

require_once(BX_DIRECTORY_PATH_INC . "design.inc.php");

if(!defined('BX_DEF_MENU_ITEM_MORE_AUTO'))
    define('BX_DEF_MENU_ITEM_MORE_AUTO', 'more-auto');

/**
 * Menu representation.
 * @see BxDolMenu
 */
class BxBaseMenu extends BxDolMenu
{
    /** How many of a menu's items its outline for the apps describes (getOutlineAPI): more than a header's bar holds. */
    const OUTLINE_MAX = 16;

    protected $_oTemplate;
    protected $_iPageType; 
    protected $_aOptionalParams = array('target' => '', 'onclick' => '', 'popup' => '');
    protected $_bDisplayAddons = false;

    protected $_aSelected; // Selected menu item.

    protected static $_sTmplContentItemMore;
    protected static $_sTmplContentItemMorePopup;

    protected $_sTmplNameItemMore = 'menu_item_more.html';
    protected $_sTmplNameItemMorePopup = 'menu_item_more_popup.html';

    protected $_bMoreAuto = null;
    protected $_iMoreAutoItemsStatic = 0;
    protected $_bMoreAutoItemsStaticOnly = false;

    protected $_sJsClassMoreAuto = 'BxDolMenuMoreAuto';
    protected $_sJsObjectMoreAuto = '';
    protected $_sJsCallMoreAuto = "var {js_object} = new {js_class}({js_params}); {js_object}.init();";

    protected $_aHtmlIds = [];

    protected $_bInApiCall = false;

    /**
     * Whether the items made for the apps say what the operator's edit mode can change in them (getCodeAPI).
     */
    protected $_bInplaceApi = false;

    /**
     * Menus drawn as tabs, by template or by a menu's own flag: picking one of their items plays Cuelume's select
     * (interface sounds, see bx_sound).
     */
    protected $_aTemplatesCueSelect = ['menu_main_submenu.html', 'menu_main_submenu_more_auto.html', 'menu_block_submenu_hor.html', 'menu_block_submenu_ver.html', 'menu_feeds.html'];
    protected $_bCueSelect = false;

    /**
     * Items that only run a script are drawn as links with role="button" (see _getMenuAttrs). A menu whose
     * templates draw them as real buttons turns this off.
     */
    protected $_bScriptItemsRoleButton = true;

    /**
     * Studio's "Icon only" (`icon_only` in `sys_menu_items`) drops an item's label from the menu, which then names it
     * by its title (aria-label and tooltip). A menu whose items also show up in a list (the header's main menu,
     * whose items that don't fit go to its More list) keeps the label in the markup and hides it with CSS in the bar
     * (the item gets `bx-menu-item-icon-only`), so the list still shows it.
     */
    protected $_bIconOnlyKeepsTitle = false;

    public function __construct ($aObject, $oTemplate)
    {
        parent::__construct ($aObject);

        if ($oTemplate)
            $this->_oTemplate = $oTemplate;
        else
            $this->_oTemplate = BxDolTemplate::getInstance();

        $this->_iPageType = false;
        $this->_aSelected = [];

        $this->_iMoreAutoItemsStatic = isset($aObject['persistent']) ? (int)$aObject['persistent'] : 0;

        /*
         * Not guarded by 'if(!{js_object})': content loaded dynamically (htmx) brings a new menu element under the same
         * object name, and init() itself skips an element that is already set up.
         */
        $this->_sJsObjectMoreAuto = 'oMenuMoreAuto' . bx_gen_method_name($this->_sObject);

        $sPrefix = str_replace('_', '-', $this->_sObject);
        $this->_aHtmlIds = [
            'main' => $sPrefix,
            'more_auto_popup' => $sPrefix . '-ma-popup',
        ];
    }

    public function getDisplayAddons()
    {
        return $this->_bDisplayAddons;
    }   

    public function setDisplayAddons($b)
    {
        $bRet = $this->_bDisplayAddons;
        $this->_bDisplayAddons = $b;
        return $bRet;
    }

    /**
     * Get menu code.
     * @return string
     */
    public function getCode ()
    {
        $sMenuTitle = isset($this->_aObject['object']) ? $this->_aObject['object'] : 'Menu-' . rand(0, PHP_INT_MAX);
        if (isset($GLOBALS['bx_profiler']) && $GLOBALS['bx_profiler']->isMenu($sMenuTitle))
            $sMenuTitle .= rand(0, PHP_INT_MAX);
        if (isset($GLOBALS['bx_profiler'])) $GLOBALS['bx_profiler']->beginMenu($sMenuTitle);
        
        $sRet = '';
        $bCacheUsed = false;
        $sCacheKey = '';
        $mixedCache = null;
        // Use cache only if:
        //  - cache mode is set, AND
        //  - it's not disabled (`off`), AND
        //  - it's not "guest cache" while a user is logged in
        if (isset($this->_aObject['cache']) && !($this->_aObject['cache'] == 'off' || ($this->_aObject['cache'] == 'guest' && isLogged()))) {
            switch ($this->_aObject['cache']) {
                case 'global': // one cache for everyone
                case 'guest': // one cache for guests only
                    $sCacheKey = "menu_{$this->_sObject}";
                    break;                
                case 'per_user': // separate cache for each user
                    $sCacheKey = "menu_{$this->_sObject}_p" . bx_get_logged_profile_id();
                    break;                
                case 'per_acl': // separate cache for each ACL
                    $aAcl = BxDolAcl::getInstance()->getMemberMembershipInfo(bx_get_logged_profile_id());
                    $sCacheKey = "menu_{$this->_sObject}" . "_acl" . $aAcl['id'] . '_a' . (isAdmin() ? 1 : 0);
                    break;
                default:
                    trigger_error("Unknown cache mode for menu ({$this->_sObject}): {$this->_aObject['cache']}", E_USER_ERROR);
                    break;
            }
            // The output marks the selected item (bx-menu-tab-active), so each selected item gets its own entry.
            if($this->_bHx) {
                $sCacheKey .= '_hx';
            }
            // The operator's edit mode marks the items it can edit.
            if($this->_isInplaceEdit()) {
                $sCacheKey .= '_ie';
            }
            $sCacheKey .= $this->_getCacheKeySelected($sCacheKey);

            $mixedCache = bx_content_cache_get($sCacheKey);
        }
        if ($mixedCache !== null) {
            if ($mixedCache)
                $this->_addJsCss();
            $bCacheUsed = true;
            $sRet = $mixedCache;
        }
        else {

            /**
             * @hooks
             * @hookdef hook-menu-get_code_before 'menu', 'get_code_before' - hook before menu output
             * - $unit_name - equals `menu`
             * - $action - equals `get_code_before` 
             * - $object_id - not used 
             * - $sender_id - not used 
             * - $extra_params - array of additional params with the following array keys:
             *      - `object_name` - menu object name
             *      - `object_array` - menu object array
             *      - `object` - menu object
             *      - `override_result` - menu code
             * @hook @ref hook-menu-get_code_before
             */
            $mixedRes = null;
            bx_alert('menu', 'get_code_before', 0, 0, [
                'object_name' => $this->_sObject, 
                'object_array' => $this->_aObject, 
                'object' => $this, 
                'override_result' => &$mixedRes,
            ]);
            if ($mixedRes !== null) {            
                $sRet = $mixedRes;
            }
            else {
                if(!$this->_iPageType)
                    $this->_iPageType = BxDolTemplate::getInstance()->getPageType();

                $s = '';
                $aVars = $this->_getTemplateVars ();
                if (!empty($aVars['bx_repeat:menu_items'])) {
                    $this->_addJsCss();
                    $s = $this->_getCode($this->_aObject['template'], $aVars);
                }

                /**
                 * @hooks
                 * @hookdef hook-menu-get_code_after 'menu', 'get_code_after' - hook after menu output
                 * - $unit_name - equals `menu`
                 * - $action - equals `get_code_after` 
                 * - $object_id - not used 
                 * - $sender_id - not used 
                 * - $extra_params - array of additional params with the following array keys:
                 *      - `object_name` - menu object name
                 *      - `object_array` - menu object array
                 *      - `object` - menu object
                 *      - `override_result` - menu code
                 * @hook @ref hook-menu-get_code_after
                 */
                $mixedRes = null;
                bx_alert('menu', 'get_code_after', 0, 0, [
                    'object_name' => $this->_sObject, 
                    'object_array' => $this->_aObject, 
                    'object' => $this, 
                    'vars' => $aVars,
                    'override_result' => &$s,
                ]);
                $sRet = $s;
            }

            if ($sCacheKey)
                bx_content_cache_set($sCacheKey, $sRet);
        }

        if ($this->_isMoreAuto()) {
            $this->_oTemplate->addJs(['BxDolMenuMoreAuto.js']);

            if (!empty($sRet))
                $sRet = $this->_oTemplate->parseHtmlByName('menu_more_auto.html', [
                    'menu' => $sRet
                ]);
        }

        if (isset($GLOBALS['bx_profiler'])) $GLOBALS['bx_profiler']->endMenu($sMenuTitle, $this->_aObject['cache'] ?? 'undefined', $bCacheUsed);
        
        return $sRet;
    }

    public function isMoreAuto()
    {
        return $this->_isMoreAuto();
    }

    /**
     * Horizontal page submenus (menu_main_submenu.html / menu_main_submenu_more_auto.html) always collapse
     * overflowing tabs into a More dropdown on the site, even when no explicit more-auto row exists in the DB.
     */
    protected function _isSubmenuMoreAuto()
    {
        if ($this->_bIsApi || $this->_bInApiCall)
            return false;

        if ($this instanceof BxBaseMenuCustom)
            return false;

        $sTemplate = $this->_aObject['template'] ?? '';
        return in_array($sTemplate, ['menu_main_submenu.html', 'menu_main_submenu_more_auto.html'], true);
    }

    protected function _isMoreAuto()
    {
        if ($this->_bIsApi || $this->_bInApiCall)
            return false;

        return $this->_isSubmenuMoreAuto();
    }

    protected function _getMoreAutoItem()
    {
        return [
            'id' => BX_DEF_MENU_ITEM_MORE_AUTO,
            'module' => 'system',
            'name' => BX_DEF_MENU_ITEM_MORE_AUTO,
            'title_system' => '_sys_menu_item_title_system_va_more_auto',
            'title' => '_sys_menu_item_title_va_more_auto',
            'link' => 'javascript:void(0)',
            'onclick' => '',
            'target' => '',
            'icon' => '',
            'addon' => '',
            'markers' => '',
            'visible_for_levels' => BX_DOL_INT_MAX,
            'visibility_custom' => '',
            'active' => 1,
            'active_api' => 0,
        ];
    }

    /**
     * Get menu code API.
     * @return array
     */
    public function getCodeAPI ()
    {
        $aItems = [];

        // The operator's edit mode in the apps: the items say which of their texts it can change.
        $bPrevInplaceApi = $this->_bInplaceApi;
        $this->_bInplaceApi = BxDolPage::isInplaceEditAllowed();

        $bPrevInApiCall = $this->_bInApiCall;
        $this->_bInApiCall = true;
        try {
            $aVars = $this->_getTemplateVars();
        }
        finally {
            $this->_bInApiCall = $bPrevInApiCall;
        }
        if(!empty($aVars['bx_repeat:menu_items']))
            $aItems = $aVars['bx_repeat:menu_items'];

        $bInplace = $this->_bInplaceApi;
        $this->_bInplaceApi = $bPrevInplaceApi;

        return [
            // A menu the operator's edit mode can change: its items move and open Studio by their names.
            'inplace' => $bInplace,
            'object' => $this->_sObject,
            'title' => _t($this->_aObject['title_public']),
            'config' => $this->_aObject['config_api'],
            'persistent' => $this->_aObject['persistent'],
            // How the menu's buttons look and how big they are: BxDolMenu::BUTTON_STYLE_* and BUTTON_SIZE_*, empty for automatic.
            'button_style' => $this->getButtonStyle(),
            'button_size' => $this->getButtonSize(),
            // Their corners: BxDolMenu::BUTTON_SHAPE_*, empty for automatic (the size's own corners).
            'button_shape' => $this->getButtonShape(),
            'counters' => $this->getCounters(),
            // How the apps show the menu as a section's navigation on large screens: BxDolMenu::SECTION_NAV_*, empty for tabs.
            'section_nav' => $this->getSectionNav(),
            // And on phones and tablets: BxDolMenu::SECTION_NAV_SMALL_*, empty for tabs.
            'section_nav_small' => $this->getSectionNavSmall(),
            'params' => $this->getContentParams(),
            'items' => $aItems
        ];
    }

    /**
     * The items the apps get, for API v2's GET /navigation (BxBaseApiV2Navigation), which has no
     * API mode of its own (api_v2.php is not api.php): the items as getCodeAPI() builds them in
     * the API mode of api.php, so the same checks decide, the menu's own included (Studio's
     * "Active in apps" (`active_api`), "Visible for", the custom visibility and what a class adds
     * to _isVisible() or _getMenuItem()), and with the markers replaced. Each item also has its
     * `module`, its icon code and link as Studio has them (`icon_code`, the API mode's `icon` is the
     * icon set's name; `link_code`, before the markers and permalinks) and its counter's service call (`addon_call`) instead of the counter, which
     * BxBaseApiV2Navigation reads for the viewer each time.
     * @param bool $bAddons also read the counters (`addon`), as getCodeAPI() does
     * @return array
     */
    public function getMenuItemsForApps($bAddons = false)
    {
        $bIsApi = $this->_bIsApi;
        $bDisplayAddons = $this->_bDisplayAddons;
        $this->_bIsApi = true;
        $this->_bDisplayAddons = $bDisplayAddons && $bAddons;
        try {
            $aItems = $this->getMenuItems();
        }
        finally {
            $this->_bIsApi = $bIsApi;
            $this->_bDisplayAddons = $bDisplayAddons;
        }

        $aRaw = [];
        $this->_getMenuItemsRawById(isset($this->_aObject['menu_items']) ? $this->_aObject['menu_items'] : [], $aRaw);

        return $this->_getMenuItemsForAppsRaw(is_array($aItems) ? $aItems : [], $aRaw, $bDisplayAddons);
    }

    /**
     * What the apps need to draw placeholders shaped like this menu while it loads (NEO's header): the buttons' size and
     * shape, and for each of the first OUTLINE_MAX items in the bar whether it has an icon and how many characters its
     * label has (0 for an "Icon only" item). Items hidden on wide screens are left out, Home leads, and an item without a link that holds others goes under More,
     * as the apps draw them;
     * `more` says that More shows. Built from the items the apps get (getMenuItemsForApps), so the same checks decide.
     * @return array ['size' => string, 'shape' => string, 'items' => [['icon' => 0|1, 'label' => int], ...], 'more' => 0|1]
     */
    public function getOutlineAPI()
    {
        $aOutline = [];
        $bMore = false;
        foreach($this->getMenuItemsForApps() as $a) {
            if(!is_array($a) || in_array($a['name'] ?? '', ['more', 'more-auto'], true))
                continue;

            // hidden in the wide header's bar, where the placeholders show (Studio's "Hidden on")
            if(is_array($a['hidden_on'] ?? null) && in_array('desktop', $a['hidden_on'], true))
                continue;

            // a tab is a link, as the apps draw it, Home too (its link is the site root); one without a link that holds
            // others goes under More
            $bHome = ($a['name'] ?? '') === 'home';
            if(empty($a['link']) && !$bHome) {
                if(!empty($a['subitems']))
                    $bMore = true;
                continue;
            }

            if(count($aOutline) >= self::OUTLINE_MAX) {
                $bMore = true;
                break;
            }

            $bIcon = !empty($a['icon']) || !empty($a['image']);
            $aItem = [
                'icon' => $bIcon ? 1 : 0,
                'label' => $bIcon && !empty($a['icon_only']) ? 0 : get_mb_len(strip_tags((string)($a['title'] ?? ''))),
            ];
            // Home leads the bar wherever the menu puts it
            if($bHome)
                array_unshift($aOutline, $aItem);
            else
                $aOutline[] = $aItem;
        }

        return [
            'size' => $this->getButtonSize(),
            'shape' => $this->getButtonShape(),
            'items' => $aOutline,
            'more' => $bMore ? 1 : 0,
        ];
    }

    protected function _getMenuItemsRawById($aItems, &$aResult)
    {
        foreach ((array)$aItems as $a) {
            if (!is_array($a) || !isset($a['id']))
                continue;
            $aResult[(string)$a['id']] = $a;
            if (!empty($a['subitems']))
                $this->_getMenuItemsRawById($a['subitems'], $aResult);
        }
    }

    protected function _getMenuItemsForAppsRaw($aItems, $aRaw, $bDisplayAddons)
    {
        foreach ($aItems as $i => $a) {
            $aRow = isset($a['id']) && isset($aRaw[(string)$a['id']]) ? $aRaw[(string)$a['id']] : [];
            $aItems[$i]['module'] = isset($aRow['module']) ? $aRow['module'] : '';
            $aItems[$i]['icon_code'] = isset($aRow['icon']) ? (string)$aRow['icon'] : '';
            $aItems[$i]['link_code'] = isset($aRow['link']) ? (string)$aRow['link'] : '';
            $aItems[$i]['addon_call'] = $bDisplayAddons && !empty($aRow['addon']) ? $aRow['addon'] : '';
            if (!empty($a['subitems']) && is_array($a['subitems']))
                $aItems[$i]['subitems'] = $this->_getMenuItemsForAppsRaw($a['subitems'], $aRaw, $bDisplayAddons);
        }
        return $aItems;
    }

    /**
     * Get menu short code API.
     * @return array
     */
    public function getShortCodeAPI ()
    {
        return [
            'object' => $this->_sObject, 
            'title' => _t($this->_aObject['title_public']),
            'params' => $this->getContentParams()
        ];
    }

    protected function _getCode($sTmplName, $aTmplVars)
    {
        return $this->_oTemplate->parseHtmlByName($this->getTemplateName($sTmplName), $aTmplVars);
    }

    public function getCodeItem ($sName)
    {
        if(empty($sName))
            return '';

        $sCode = $this->_oTemplate->getHtml(str_replace('.html', '_item.html', $this->_aObject['template']));
        if(empty($sCode))
            return '';

        $mixedTmplVars = $this->getMenuItem($sName);
        if($mixedTmplVars === false)
            return '';

        return $this->_oTemplate->parseHtmlByContent($sCode, $mixedTmplVars);
    }

    /**
     * Get template variables array
     * @return array
     */
    protected function _getTemplateVars ()
    {
        $aMenuItems = $this->getMenuItems();
        $sMenuItemSelected = _t($aMenuItems && $this->_aSelected && !empty($this->_aSelected['title']) ? $this->_aSelected['title'] : '_Contents');

        $bMoreAuto = $this->_isMoreAuto();

        return [
            'object' => $this->_sObject,
            'menu_item_selected' => $sMenuItemSelected,
            'bx_repeat:menu_items' => $aMenuItems,
            'html_id' => $this->_getHtmlIdMain(),
            'bx_if:show_more_auto_class' => [
                'condition' => $bMoreAuto,
                'content' => []
            ],
            'js_code' => $bMoreAuto ? $this->_getJsCodeMoreAuto() : '',
        ];
    }

    protected function _getJsCodeMoreAuto()
    {
        return $this->_oTemplate->_wrapInTagJsCode(bx_replace_markers($this->_sJsCallMoreAuto, [
            'js_class' => $this->_getJsClassMoreAuto(),
            'js_object' => $this->_getJsObjectMoreAuto(),
            'js_params' => json_encode([
                'sObject' => $this->_sObject,
                'iItemsStatic' => $this->_iMoreAutoItemsStatic,
                'bItemsStaticOnly' => $this->_bMoreAutoItemsStaticOnly ? 1 : 0,
                'aHtmlIds' => $this->_getHtmlIds()
            ])
        ]));
    }

    protected function _getHtmlIds()
    {
        return $this->_aHtmlIds;
    }

    protected function _getHtmlIdMain()
    {
        return $this->_aHtmlIds['main'];
    }

    protected function _getJsClassMoreAuto()
    {
        return $this->_sJsClassMoreAuto;
    }

    protected function _getJsObjectMoreAuto()
    {
        return $this->_sJsObjectMoreAuto;
    }

    protected function _getTmplContentItemMore()
    {
        if(empty(self::$_sTmplContentItemMore))
            self::$_sTmplContentItemMore = $this->_oTemplate->getHtml($this->_sTmplNameItemMore);

        return self::$_sTmplContentItemMore;
    }

    protected function _getTmplContentItemMorePopup()
    {
        if(empty(self::$_sTmplContentItemMorePopup))
            self::$_sTmplContentItemMorePopup = $this->_oTemplate->getHtml($this->_sTmplNameItemMorePopup);

        return self::$_sTmplContentItemMorePopup;
    }

    /**
     * Get menu items array, which is ready to pass to menu template. 
     * @return array or false
     */
    public function getMenuItems ()
    {
        if (!isset($this->_aObject['menu_items']))
            $this->_aObject['menu_items'] = $this->getMenuItemsRaw ();

        $aShown = $this->_getMenuItemsShown($this->_aObject['menu_items']);
        $aImages = [];
        if (is_array($aShown))
            $this->collectMenuImageIds($aShown, $aImages);

        // Keep the storage engine's normal per-item URL generation, especially for
        // private images. Only the file rows are shared, for this menu render.
        $iScope = null;
        $aItems = [];
        $bHasMoreAuto = false;
        try {
            if (count($aImages) > 1 && ($oStorage = BxDolStorage::getObjectInstance(BX_DOL_STORAGE_OBJ_IMAGES))) {
                $iScope = BxDolStorageQuery::openFileRowsScope();
                $oStorage->primeFileRows($aImages);
            }

            foreach ($aShown as $aItem) {
                $aItem = $this->_getMenuItem($aItem);
                if ($aItem !== false) {
                    if (($aItem['name'] ?? '') == BX_DEF_MENU_ITEM_MORE_AUTO)
                        $bHasMoreAuto = true;
                    $aItems[] = $aItem;
                }
            }
        } finally {
            if ($iScope !== null)
                BxDolStorageQuery::closeFileRowsScope($iScope);
        }

        if (!$bHasMoreAuto && !empty($aItems) && $this->_isSubmenuMoreAuto()) {
            $aMoreItem = $this->_getMenuItem($this->_getMoreAutoItem());
            if ($aMoreItem !== false)
                $aItems[] = $aMoreItem;
        }

        return $aItems;
    }

    /** Numeric icons are uploads. Leave markers, SVG markup and visibility hooks to the renderer. */
    private function collectMenuImageIds($aItems, &$aImages)
    {
        foreach ($aItems as $aItem) {
            $bUpload = isset($aItem['icon']) && is_numeric($aItem['icon']) && (int)$aItem['icon'] > 0;
            $bChildren = !empty($aItem['subitems']) && is_array($aItem['subitems']);
            if (!$bUpload && !$bChildren)
                continue;

            // Only check core flags here. Leave visibility services and subclass hooks to the renderer.
            if (!empty($aItem['visibility_custom']) || !parent::_isActive($aItem) || !parent::_isVisible($aItem))
                continue;

            if ($bUpload)
                $aImages[] = (int)$aItem['icon'];
            if ($bChildren)
                $this->collectMenuImageIds($aItem['subitems'], $aImages);
        }
    }

    /**
     * The items as the menu's template can show them. A template with no subitems template of its own (a tab row,
     * such as the settings submenu's `menu_main_submenu.html`) would drop a multilevel set's subitems, so on the site
     * they are lifted to the parent's level: a parent without a link only groups them (the apps draw it as a section
     * heading) and gives way to them, a parent with a link stays before them. A hidden or inactive parent hides them.
     * The apps (API mode) always get the hierarchy.
     * @param $aItems menu items, with `subitems` in a multilevel set
     * @return array
     */
    protected function _getMenuItemsShown ($aItems)
    {
        if ($this->_bIsApi || !$this->isMultilevel() || !is_array($aItems) || $this->_hasSubitemsTemplate()) {
            return $aItems;
        }

        $aResult = [];
        foreach ($aItems as $sKey => $a) {
            if (empty($a['subitems']) || !is_array($a['subitems'])) {
                $aResult[$sKey] = $a;
                continue;
            }

            if (!$this->_isActive($a) || !$this->_isVisible($a)) {
                continue;
            }

            $aSubitems = $a['subitems'];
            unset($a['subitems']);

            $sLink = isset($a['link']) ? trim((string)$a['link']) : '';
            if ($sLink !== '' && mb_stripos($sLink, 'javascript:') !== 0) {
                $aResult[$sKey] = $a;
            }

            $aResult = array_merge($aResult, $this->_getMenuItemsShown($aSubitems));
        }

        return $aResult;
    }

    /**
     * Whether the menu's template has a subitems template beside it (`menu_*_subitems.html`), which shows a
     * multilevel set's subitems under their parent.
     */
    protected function _hasSubitemsTemplate ()
    {
        $sTemplate = $this->getTemplateName();
        return $sTemplate !== '' && $this->_oTemplate->isHtml($this->_getSubitemsTemplateName($sTemplate));
    }

    /**
     * The subitems template beside a menu template: `menu_x.html` has `menu_x_subitems.html`.
     */
    protected function _getSubitemsTemplateName ($sTemplate)
    {
        return str_replace('.html', '_subitems.html', $sTemplate);
    }
    
    /**
     * Get menu item array, which is ready to pass to whole menu or 
     * single menu item template. May return false if single menu item 
     * is requested but cannot be shown by circumstances.
     * @return array or false
     */
    public function getMenuItem ($sName)
    {
        if (!isset($this->_aObject['menu_items']))
            $this->_aObject['menu_items'] = $this->getMenuItemsRaw ();

        if(!empty($sName))
            return $this->_getMenuItem($this->_aObject['menu_items'][$sName]);
    }

    /**
     * Get the names of the items the viewer gets, without building them (no links, titles or counters).
     * @return array
     */
    public function getMenuItemsNames ()
    {
        if (!isset($this->_aObject['menu_items']))
            $this->_aObject['menu_items'] = $this->getMenuItemsRaw ();

        $aNames = [];
        foreach ($this->_aObject['menu_items'] as $a)
            if ($this->_isActive($a) && $this->_isVisible($a))
                $aNames[] = $a['name'];

        return $aNames;
    }

    /**
     * Get menu items array, this is just a wrapper for DB function for make it easier to override.
     * It is used in @see BxBaseMenu::getMenuItems
     * @return array
     */
    protected function getMenuItemsRaw ()
    {
        if($this->isMultilevel())
            return $this->_oQuery->getMenuItemsHierarchy();
        else 
            return $this->_oQuery->getMenuItems();
    }

    /**
     * Cache key part for the item this menu shows as selected: empty when none of its items is,
     * so pages that select nothing in this menu share one entry.
     * The items' module and name pairs are kept in the content cache next to the menu, under the
     * same key, so a cache hit needs no query and they go stale exactly when the cached menu does.
     * @param $sCacheKey the menu's own cache key
     */
    protected function _getCacheKeySelected ($sCacheKey)
    {
        $sItemsKey = $sCacheKey . '_items';
        $aItems = bx_content_cache_get($sItemsKey);
        if (!is_array($aItems)) {
            if (!isset($this->_aObject['menu_items'])) {
                $this->_aObject['menu_items'] = $this->getMenuItemsRaw();
            }

            $aItems = $this->_getSelectableItems($this->_aObject['menu_items']);
            bx_content_cache_set($sItemsKey, $aItems);
        }

        $sResult = '';
        foreach ($aItems as $a) {
            if ($this->_isSelected($a)) {
                // A short fixed-length suffix whatever the name's length, so the cache file name stays valid.
                $sResult = '_sel' . substr(hash('sha256', $a['module'] . ':' . $a['name']), 0, 16);
                break;
            }
        }

        return $sResult;
    }

    /**
     * Fields used by _isSelected(), including the submenu that keeps its parent tab selected.
     */
    protected function _getSelectableItems ($aItems)
    {
        $aResult = [];
        if (!is_array($aItems)) {
            return $aResult;
        }

        foreach ($aItems as $a) {
            if (!is_array($a) || !isset($a['name'])) {
                continue;
            }

            $aResult[] = ['module' => $a['module'] ?? '', 'name' => $a['name'], 'submenu_object' => $a['submenu_object'] ?? ''];
            if (!empty($a['subitems'])) {
                $aResult = array_merge($aResult, $this->_getSelectableItems($a['subitems']));
            }
        }

        return $aResult;
    }

    protected function getMenuItemsRawProfileRelated ()
    {
        $oProfile = BxDolProfile::getInstance();
        if(!$oProfile)
            return [];

        $aItems = $this->_oQuery->getMenuItemsBy([
            'type' => 'set_name', 
            'set_name' => $this->_aObject['set_name']
        ]);

        $aDuplicates = $this->_oQuery->getMenuItemsBy([
            'type' => 'set_name_duplicates',
            'set_name' => $this->_aObject['set_name']
        ]);

        $sModule = $oProfile->getModule();

        $aResult = [];
        foreach($aItems as $aItem) {
            if(in_array($aItem['name'], $aDuplicates) && $aItem['module'] != $sModule)
                continue;
            
            $aResult[$aItem['name']] = $aItem;
        }

        return $aResult;
    }

    /**
     * Whether the operator's edit mode is on this page (BxDolPage::isInplaceEditAllowed): it marks the items whose
     * title or description it can edit.
     */
    protected function _isInplaceEdit()
    {
        return !$this->_bIsApi && BxDolPage::isInplaceEditAllowed();
    }

    /**
     * The item's classes for the edit mode: `bx-menu-item-inplace` when it shows its title as its language string
     * has it, `bx-menu-item-inplace-info` the same for its description. Not a title made of markers (a name, a
     * language) nor one without a key.
     * @param array $a the item, its title and description translated and their markers replaced
     * @param array $aKeys its title and description as they are stored
     * @return string
     */
    protected function _getInplaceEditClasses($a, $aKeys)
    {
        $aClasses = ['title' => ' bx-menu-item-inplace', 'info' => ' bx-menu-item-inplace-info'];

        $sResult = '';
        foreach($this->_getInplaceEditFields($a, $aKeys) as $sField)
            $sResult .= $aClasses[$sField];

        return $sResult;
    }

    /**
     * The item's texts the edit mode can change: title and info, each when the item shows it as its language string
     * has it.
     * @param array $a the item, its title and description translated and their markers replaced
     * @param array $aKeys its title and description as they are stored
     * @return array
     */
    protected function _getInplaceEditFields($a, $aKeys)
    {
        $aResult = [];
        foreach(['title', 'info'] as $sField) {
            $sKey = isset($aKeys[$sField]) ? $aKeys[$sField] : '';
            if($sKey === '' || get_mb_substr($sKey, 0, 1) != '_' || preg_match('/\s/u', $sKey))
                continue;

            $sText = _t($sKey);
            if($sText !== $sKey && $sText !== '' && isset($a[$sField]) && $sText === $a[$sField])
                $aResult[] = $sField;
        }

        return $aResult;
    }

    protected function _getMenuItem ($a)
    {
        if (!$this->_isActive($a) || !$this->_isVisible($a))
            return false;

        if ($this->_bIsApi)
            return $this->_getMenuItemAPI ($a);

        $a['popup'] = '';
        if ($this->_isMoreAuto() && isset($a['name']) && $a['name'] == BX_DEF_MENU_ITEM_MORE_AUTO) {
            $a['onclick'] = $this->_getJsObjectMoreAuto() . '.more(this);';
            $a['popup'] = BxTemplFunctions::getInstance()->transBox($this->_aHtmlIds['more_auto_popup'], $this->_oTemplate->parseHtmlByContent($this->_getTmplContentItemMorePopup(), [
                'content' => ''
            ]), true);
        }

        $bIsSelected = $this->_isSelected($a);
        if($bIsSelected)
            $this->_aSelected = $a;

        $a['object'] = $this->_sObject;

        $aKeys = [
            'title' => trim((string)$a['title']),
            'info' => isset($a['info']) ? trim((string)$a['info']) : '',
        ];

        $a['title'] = _t($a['title']);
        $a['title_attr'] = $this->_getMenuTitle($a);
        $a['info'] = isset($a['info']) ? _t($a['info']) : '';

        $this->removeMarker('addon');

        $a = $this->_replaceMarkers($a);

        if ($this->_bDisplayAddons) {
            $mixedAddon = $this->_getMenuAddon($a);
            if (!is_array($mixedAddon)) {
                $this->addMarkers(array('addon' => $mixedAddon));
                $a = $this->_replaceMarkers($a);
            }
        }

        $aMarkers = $this->_getMenuMarkers($a);
        if ($aMarkers && is_array($aMarkers)) {
            $this->addMarkers($aMarkers);
            $a = $this->_replaceMarkers($a);
        }

        list ($sIcon, $sIconUrl, $sIconA, $sIconHtml) = $this->_getMenuIcon($a);

        // "Icon only" needs an icon: an item without one shows its label anyway.
        $a['icon_only'] = $this->_isMenuItemIconOnly($a, $sIcon || $sIconUrl || $sIconA || $sIconHtml) ? 1 : 0;

        if(!isset($a['class_add']))
            $a['class_add'] = '';
        if($a['icon_only'])
            $a['class_add'] .= ' bx-menu-item-icon-only';
        if($bIsSelected)
            $a['class_add'] .= ' bx-menu-tab-active';
        if(!$this->_bIsApi)
            $a['bx_if:current_page'] = ['condition' => $bIsSelected, 'content' => []];
        if(!$a['icon_only'] && $this->_isInplaceEdit())
            $a['class_add'] .= $this->_getInplaceEditClasses($a, $aKeys);
        $a['class_add'] .= $this->_getVisibilityClass($a);
        if(!$this->_bIsApi)
            $a['class_add'] .= $this->getButtonClasses();
        $a['class_link'] = '';

        $a['link'] = isset($a['link']) ? $this->_oPermalinks->permalink($a['link']) : 'javascript:void(0);';

        $aTmplVarsAddon = $this->_bDisplayAddons ? $this->_getTmplVarsAddon($mixedAddon, $a) : ['addon' => '', 'addonf' => ''];
        $a['bx_if:addon'] = [
            'condition' => $this->_bDisplayAddons && !empty($aTmplVarsAddon['addon']),
            'content' => $aTmplVarsAddon
        ];
        $a['bx_if:info'] = [
            'condition' => (bool)$a['info'],
            'content' => [
                'info' => $a['info'],
            ],
        ];

        // The More item of a tab row ('more-auto', BxBaseMenuMoreAuto) opens a popup, which plays its own cue.
        if(($this->_bCueSelect || (isset($this->_aObject['template']) && in_array($this->_aObject['template'], $this->_aTemplatesCueSelect))) && $a['name'] != 'more-auto')
            $a['attrs_add'] = trim((!empty($a['attrs_add']) ? $a['attrs_add'] : '') . ' data-cuelume-select');

        $a['attrs'] = $this->_getMenuAttrs($a);
        $a['attrs_wrp'] = '';

        if($this->_bHx && !empty($a['link']) && strpos($a['link'], 'javascript:') === false) {
            $this->_aHx['get'] = $a['link'];
            $a['attrs'] .= bx_get_htmx_attrs($this->_aHx, $this->_mHxPreload);
        }

        $a['bx_if:image'] = [
            'condition' => (bool)$sIconUrl,
            'content' => [
                'icon_url' => $sIconUrl,
                'attrs' => $this->_getMenuIconAttrs('image', $a)
            ],
        ];
        $a['bx_if:image_inline'] = array (
            'condition' => false,
            'content' => array('image' => ''),
        );
        $a['bx_if:icon'] = array (
            'condition' => (bool)$sIcon,
            'content' => array('icon' => $sIcon),
        );
        $a['bx_if:icon-html'] = array (
            'condition' => (bool)$sIconHtml,
            'content' => array('icon' => $sIconHtml),
        );
        $a['bx_if:icon-a'] = array (
            'condition' => (bool)$sIconA,
            'content' => array('icon-a' => $sIconA),
        );
        $a['bx_if:title'] = [
            'condition' => (bool)$a['title'] && (!$a['icon_only'] || $this->_bIconOnlyKeepsTitle),
            'content' => [
                'title' => $a['title'],
                'title_attr' => $a['title_attr'],
                'bx_if:info' => $a['bx_if:info'],
                'bx_if:addon' => $a['bx_if:addon']
            ],
        ];

        $bOnClick = !empty($a['onclick']);
        $aOnClick = $bOnClick ? [
            'onclick' => $a['onclick'],
        ] : [];

        $a['bx_if:onclick'] = [
            'condition' => $bOnClick,
            'content' => $aOnClick
        ];

        $aTmplVarsSubitems = array('subitems' => '');
        $bTmplVarsSubitems = $this->isMultilevel() && !empty($a['subitems']);
        if($bTmplVarsSubitems) {
            $sClassCollpsed = 'bx-mi-collapsed';
            if(($iCollapsed = $this->getUserChoiceCollapsedSubmenu($a)) !== false)
                $a['class_add'] .= $iCollapsed ? ' ' . $sClassCollpsed : '';
            else if(isset($a['collapsed']) && $a['collapsed'])
                $a['class_add'] .= ' ' . $sClassCollpsed;

            $aSubitems = array();
            foreach($a['subitems'] as $aSubitem) {
                $aSubitem = $this->_getMenuItem($aSubitem);
                if($aSubitem !== false)
                    $aSubitems[] = $aSubitem;
            }

            if(!$bOnClick)
                $a['bx_if:onclick'] = [
                    'condition' => true,
                    'content' => [
                        'onclick' => "javascript:return bx_menu_toggle(this, '" . $this->_sObject . "', '" . $a['name'] . "')"
                    ]
                ];

            $aTmplVarsSubitems['subitems'] = $this->_oTemplate->parseHtmlByName($this->_getSubitemsTemplateName($this->getTemplateName()), array(
                'bx_repeat:menu_items' => $aSubitems,
            ));
        }

        $a['bx_if:show_toggler'] = [
            'condition' => $bTmplVarsSubitems,
            'content' => []
        ];
        $a['bx_if:show_subitems'] = array (
            'condition' => $bTmplVarsSubitems,
            'content' => $aTmplVarsSubitems
        );

        unset($a['subitems']);

        foreach ($this->_aOptionalParams as $sName => $sDefaultValue)
            if (!isset($a[$sName]))
                $a[$sName] = $sDefaultValue;

        return $a;
    }

    protected function _getMenuItemAPI ($a)
    {
        list ($sIcon, $sIconUrl, $sIconA, $sIconHtml) = $this->_getMenuIcon($a);

        $aResult = [
            'id' => $a['id'],
            'name' => $a['name'],
            'title' => _t($a['title']),
            'info' => isset($a['info']) ? _t($a['info']) : '',
            'link' => isset($a['link']) ? $a['link'] : '',
            'icon' => $sIcon ? BxDolIconset::getObjectInstance()->getIcon($sIcon) : ($sIconHtml ? $sIconHtml : ''),
            'image' => $sIconUrl ? $sIconUrl : '',
            'submenu' => !empty($a['submenu_object']) ? $a['submenu_object'] : '',
            'addon' => $this->_bDisplayAddons ? $this->_getMenuAddon($a) : '',
            'hidden_on' => isset($a['hidden_on']) ? $a['hidden_on'] : false,
            'hidden_on_col' => isset($a['hidden_on_col']) ? $a['hidden_on_col'] : false,
            'config' => isset($a['config_api']) ? $a['config_api'] : '',
            'primary' => isset($a['primary']) ? $a['primary'] : 0,
            'persistent' => isset($a['persistent']) ? $a['persistent'] : 0,
            'selected' => $this->_isSelected($a),
            // Studio's "Icon only": the apps show the item's title next to its icon unless it is on, as the site does;
            // off for an item without an icon, which shows its title anyway.
            'icon_only' => $this->_isMenuItemIconOnly($a, $sIcon || $sIconUrl || $sIconHtml) ? 1 : 0,
        ];

        if(!empty($a['onclick']))
            $aResult = array_merge($aResult, [
                'display_type' => 'callback',
                'data' => $this->_getMenuCallbackDataAPI($a)
            ]);

        $this->_updateVisibilityParamsAPI($aResult);

        if(($aMarkers = $this->_getMenuMarkers($a)) && is_array($aMarkers))
            $this->addMarkers($aMarkers);
        $aResult = $this->_replaceMarkers($aResult);

        // The texts the operator's edit mode can change in place (title, info), as on the site.
        if($this->_bInplaceApi)
            $aResult['inplace'] = $this->_getInplaceEditFields($aResult, [
                'title' => trim((string)$a['title']),
                'info' => isset($a['info']) ? trim((string)$a['info']) : '',
            ]);

        if(!empty($aResult['link'])) {
            if(($sSubstr = 'javascript') && substr($aResult['link'], 0, strlen($sSubstr)) == $sSubstr)
                $aResult['link'] = '';
            else
                $aResult['link'] = $this->_oPermalinks->permalink($aResult['link']);
        }

        if($this->isMultilevel() && !empty($a['subitems'])) {
            $aSubitems = [];
            foreach($a['subitems'] as $aSubitem) {
                $aSubitem = $this->_getMenuItem($aSubitem);
                if($aSubitem !== false)
                    $aSubitems[] = $aSubitem;
            }

            $aResult['subitems'] = $aSubitems;
        }

        return $aResult;
    }

    /**
     * Whether the item is drawn by its icon alone: Studio's "Icon only" is on and the item has an icon to draw.
     */
    protected function _isMenuItemIconOnly($a, $bHasIcon)
    {
        return $bHasIcon && !empty($a['icon_only']) && (int)$a['icon_only'] == 1;
    }

    protected function _getMenuIcon ($a)
    {
        return BxTemplFunctions::getInstanceWithTemplate($this->_oTemplate)->getIcon(!empty($a['icon']) ? $a['icon'] : '');
    }

    protected function _getMenuIconAttrs ($sType, $a)
    {
        $sAttrs = '';

        if($sType == 'image')
            $sAttrs .= ' alt="' . $this->_getMenuTitle($a) . '"';

        return $sAttrs;
    }

    protected function _getMenuTitle($a)
    {
        $sTitle = ($sTitleAttr = $a['title_attr'] ?? '') && ($sTitleAttr = _t($sTitleAttr)) ? $sTitleAttr : ($a['title'] ?? '');

        /**
         * An icon only menu item (the toolbar hamburger, [+ Add], [Notifications], the 'more' triggers, ...) has an
         * empty `title` in `sys_menu_items`, so it used to get no accessible name at all. Every menu item does have
         * `title_system` - the label the Studio menu builder shows - so it is used as the fallback name. No new
         * language keys are needed and every icon only menu item benefits, not just the toolbar.
         */
        if(trim(strip_tags($sTitle)) === '' && ($sTitleSystem = $a['title_system'] ?? ''))
            $sTitle = _t($sTitleSystem);

        return bx_html_attribute(strip_tags($sTitle));
    }

    protected function _getMenuAreaLabel($a)
    {
        $sAction = ($sAreaLabel = $a['area_label'] ?? '') && ($sAreaLabel = strip_tags(_t($sAreaLabel))) ? bx_html_attribute($sAreaLabel) : '';
        if (!isset($a['area_label_count'])) {
            return $sAction;
        }

        // Count-only buttons need the translated action and the visible number.
        $iCount = (int)$a['area_label_count'];
        return ($sAction ?: $this->_getMenuTitle($a)) . ($iCount > 0 ? ' ' . $iCount : '');
    }

    /**
     * Whether the menu item renders a visible text label. Labeled items omit the native HTML `title` attribute so
     * hovering them (especially inside popup menus) does not trigger a redundant OS tooltip that repeats the visible
     * label. Icon-only items keep `title` and `aria-label`.
     */
    protected function _isMenuTitleVisible($aMenuItem)
    {
        return !empty($aMenuItem['title']) && trim(strip_tags((string)$aMenuItem['title'])) !== '' && empty($aMenuItem['icon_only']);
    }

    /**
     * True when the visible content of the menu item link already carries its accessible name AND that content is
     * richer than the title alone (an addon counter is rendered next to it). In that case an aria-label repeating
     * only the title would hide the counter from the accessible name and break WCAG 2.5.3 Label in Name, so it is
     * omitted and the link is named by its own text. Icon only items - and items whose template never prints the
     * title - keep their aria-label.
     */
    protected function _isMenuLabelInContent($a)
    {
        $bTitle = !empty($a['title']) && (!isset($a['icon_only']) || (int)$a['icon_only'] == 0);

        return $bTitle && !empty($a['bx_if:addon']['condition']);
    }

    protected function _getMenuCallbackDataAPI($a)
    {
        return [];
    }

    public function getMenuIconHtml($sIcon)
    {
        list ($sIcon, $sIconUrl, $sIconA, $sIconHtml) = BxTemplFunctions::getInstanceWithTemplate($this->_oTemplate)->getIcon($sIcon);

        $a['bx_if:image'] = [
            'condition' => (bool)$sIconUrl,
            'content' => [
                'icon_url' => $sIconUrl,
                'attrs' => 'alt=""'
            ],
        ];
        $a['bx_if:icon'] = array (
            'condition' => (bool)$sIcon,
            'content' => array('icon' => $sIcon),
        );
        $a['bx_if:icon-a'] = array (
            'condition' => (bool)$sIconA,
            'content' => array('icon-a' => $sIconA),
        );
        $a['bx_if:icon-html'] = array (
            'condition' => (bool)$sIconHtml,
            'content' => array('icon' => $sIconHtml),
        );

        return $this->_oTemplate->parseHtmlByName('menu_icon.html', $a);
    }

    protected function _getMenuAddon ($aMenuItem)
    {
        if (empty($aMenuItem['addon']))
            return '';

        if (isset($aMenuItem['addon_cache']) && $aMenuItem['addon_cache']) {
            $oCache = BxDolDb::getInstance()->getDbCacheObject();
            $sKey = 'menu_' . $this->_sObject . '_' . $aMenuItem['name'] . '_' . bx_get_logged_profile_id() . '_' . bx_site_hash() . '.php';
            $s = $oCache->getData($sKey);
            if ($s !== null) {
                return $s;
            }
            else {
                $s = BxDolService::callSerialized($aMenuItem['addon'], $this->_aMarkers);
                $oCache->setData($sKey, $s);
            }

            return $s;
        }
        else {
            return BxDolService::callSerialized($aMenuItem['addon'], $this->_aMarkers);
        }
    }

    protected function _getMenuMarkers ($aMenuItem)
    {
        if (empty($aMenuItem['markers']))
            return '';

        return BxDolService::callSerialized($aMenuItem['markers'], $this->_aMarkers);
    }

    protected function _getMenuAttrs ($aMenuItem)
    {
        $sAttrs = '';

        $sTitleAttr = $this->_getMenuTitle($aMenuItem);
        if($sTitleAttr && !$this->_isMenuTitleVisible($aMenuItem))
            $sAttrs .= ' title="' . $sTitleAttr . '"';

        if(!empty($aMenuItem['target']))
            $sAttrs .= ' target="' . $aMenuItem['target'] . '"';

        if($this->_bAddNoFollow && !empty($aMenuItem['link']) && preg_match('@^https?://@', $aMenuItem['link']) && strncmp($aMenuItem['link'], BX_DOL_URL_ROOT, strlen(BX_DOL_URL_ROOT)) !== 0)
            $sAttrs .= ' rel="noreferrer"';

        /**
         * `attrs_add` lets a menu item declare extra attributes of its own - the same convention as `class_add` -
         * so that a PHP built item (a disclosure trigger, for example) can add aria-haspopup/aria-expanded without
         * a mechanism of its own.
         */
        if(!empty($aMenuItem['attrs_add']))
            $sAttrs .= ' ' . $aMenuItem['attrs_add'];

        /**
         * An item that only runs a script (a javascript: link: a popup, a toggle, an action) is a button, not a link
         * to another page. The role says so to assistive technology, and crawlers stop counting it as a link nobody
         * can follow (Lighthouse "Links are not crawlable"). inc/js/functions.js gives it the Space key of a button.
         */
        if($this->_bScriptItemsRoleButton && $this->_isMenuItemScript($aMenuItem) && !preg_match('/(^|\s)role\s*=/', $sAttrs))
            $sAttrs .= ' role="button"';

        /**
         * An explicit `area_label` always wins. Otherwise the item title is used as the accessible name, but only
         * when the visible content of the link does not already provide one - an aria-label that repeats the title
         * while the link also renders an addon (a counter) hides that counter from the accessible name and breaks
         * WCAG 2.5.3 Label in Name.
         */
        if(!($sAreaLabel = $this->_getMenuAreaLabel($aMenuItem)) && !$this->_isMenuLabelInContent($aMenuItem))
            $sAreaLabel = $sTitleAttr;

        if($sAreaLabel)
            $sAttrs .= ' aria-label="' . $sAreaLabel . '"';

        /**
         * The 'more' trigger opens a popup that is rendered next to it (the __popup__ marker), so it is a disclosure
         * for a dialog, not a plain link.
         */
        if($this->_isMoreAuto() && !empty($aMenuItem['name']) && $aMenuItem['name'] == BX_DEF_MENU_ITEM_MORE_AUTO)
            $sAttrs .= ' aria-haspopup="dialog" aria-expanded="false" aria-controls="' . bx_html_attribute($this->_aHtmlIds['more_auto_popup']) . '"';

        return $sAttrs;
    }

    protected function _isMenuItemScript ($aMenuItem)
    {
        return !empty($aMenuItem['link']) && strncmp($aMenuItem['link'], 'javascript:', 11) === 0;
    }

    protected function _addMenuItemsMoreLess($aItems, $iMenuItemsMin)
    {
        $iMenuItems = count($aItems);
        if($iMenuItems <= $iMenuItemsMin)
            return $aItems;

        $mixedCollpsed = $this->getUserChoiceCollapsed();
        $bCollpsed = $mixedCollpsed === false || $mixedCollpsed == 1;

        for($i = $iMenuItemsMin; $i < $iMenuItems; $i++)
            $aItems[$i]['class_add'] .= ' bx-mi-aux' . ($bCollpsed ? ' bx-mi-hidden' : '');

        $aShowMoreLinks = [
            'more' => ['title' => '_sys_show_more', 'icon' => 'chevron-down', 'class' => $bCollpsed ? '' : 'bx-mi-hidden'],
            'less' => ['title' => '_sys_show_less', 'icon' => 'chevron-up', 'class' => !$bCollpsed ? '' : 'bx-mi-hidden']
        ];

        foreach($aShowMoreLinks as $sLink => $aLink)
            $aItems[] = [
                'class_add' => 'bx-psmi-show-' . $sLink . ' ' . $aLink['class'],
                'name' => 'show-' . $sLink,
                'title' => _t($aLink['title']),
                'link' => 'javascript:void(0)',
                'bx_if:onclick' => [
                    'condition' => true,
                    'content' => [
                        'onclick' => 'bx_menu_show_more_less(this, \'' . $this->_sObject . '\', \'.bx-menu-object-' . $this->_sObject . '\')',
                    ]
                ],
                // A toggle, not a link (see _getMenuAttrs): this item is built here and skips it.
                'attrs' => ' role="button"',
                'bx_if:image' => [
                    'condition' => false,
                    'content' => ['icon_url' => ''],
                ],
                'bx_if:image_inline' => [
                    'condition' => false,
                    'content' => ['image' => ''],
                ],
                'bx_if:icon' => [
                    'condition' => true,
                    'content' => ['icon' => $aLink['icon']],
                ],
                'bx_if:icon-html' => [
                    'condition' => false,
                    'content' => ['icon-a' => ''],
                ],
                'bx_if:icon-a' => [
                    'condition' => false,
                    'content' => ['icon-a' => ''],
                ],
                'bx_if:addon' => [
                    'condition' => false,
                    'content' => []
                ]
            ];

        return $aItems;
    }

    /**
     * Add css/js files which are needed for menu display and functionality.
     */
    protected function _addJsCss()
    {
        $this->_oTemplate->addCss('menu.css');
    }

    protected function _getTmplVarsAddon($mixedAddon, $aMenuItem) 
    {
        $sAddon = '';
        if(!is_array($mixedAddon))
            $sAddon = $mixedAddon;
        else if(!empty($mixedAddon['addon']))
            $sAddon = $mixedAddon['addon'];

        return array(
            'addon' => $sAddon,
            'addonf' => ''
        );
    }
}

/** @} */
