<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    BaseText Base classes for text modules
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Menu representation.
 * @see BxDolMenu
 */
class BxBaseModTextMenuCategories extends BxTemplMenu
{
    protected $_sModule;
    protected $_oModule;

    protected $_bExtendedMode;
    protected $_bMoreLess;

    public function __construct ($aObject, $oTemplate)
    {
        parent::__construct ($aObject, $oTemplate);

        $this->_oModule = BxDolModule::getInstance($this->_sModule);

        $this->_bDisplayAddons = true;

        $this->_bExtendedMode = false;

        $this->_bMoreLess = ($this->_aObject['template'] ?? '') === 'menu_vertical_more_less.html';
    }

    public function getMenuItems ()
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $aCategories = $this->_getCategoriesList();
        if($aCategories === false)
            return [];

        if($this->_bIsApi)
            return $this->_getMenuItemsApi($aCategories);

        if(!isset($aCategories['bx_repeat:cats']))
            return [];

        $iCount = 0;
        $aItems = [];
        foreach ($aCategories['bx_repeat:cats'] as $aCategory) {
            $aCategoryData = $this->_getExtendedInfo($aCategory['value']);
            if(!$this->_isCategoryVisible($aCategoryData))
                continue;

            $iNum = (int)($aCategory['num'] ?? 0);
            if (empty($aCategory['depth']))
                $iCount += $iNum;

            $sIconSrc = $sIcon = $sIconUrl = $sIconA = $sIconHtml = '';
            if($this->_bExtendedMode && !empty($aCategoryData)) {
                $sIconSrc = $aCategoryData['icon'] ?: 'folder';
                list($sIcon, $sIconUrl, $sIconA, $sIconHtml) = BxTemplFunctions::getInstance()->getIcon($sIconSrc);
            }

            $sSelectedCategory = (string)bx_get('category');

            $aItems[] = [
                'class_add' => 'bx-psmi-show-' . $aCategory['value'] . ($sSelectedCategory !== '' && $sSelectedCategory === (string)$aCategory['value'] ? ' bx-menu-item-active' : ''),
                'name' => 'show-' . $aCategory['value'],
                'title' => $aCategory['name'],
                'link' => $aCategory['url'],
                'icon' => $sIconSrc,
                'bx_if:onclick' => [
                    'condition' => false,
                    'content' => [
                        'onclick' => 'javascript:',
                    ]
                ],
                'attrs' => '',
                'bx_if:image' => array (
                    'condition' => (bool)$sIconUrl,
                    'content' => array('icon_url' => $sIconUrl),
                ),
                'bx_if:image_inline' => array (
                    'condition' => false,
                    'content' => array('image' => ''),
                ),
                'bx_if:icon' => array (
                    'condition' => (bool)$sIcon,
                    'content' => array('icon' => $sIcon),
                ),
                'bx_if:icon-a' => array (
                    'condition' => (bool)$sIconA,
                    'content' => array('icon-a' => $sIconA),
                ),
                'bx_if:icon-html' => array (
                    'condition' => (bool)$sIconHtml,
                    'content' => array('icon' => $sIconHtml),
                ),
                'bx_if:addon' => [
                    'condition' => $iNum > 0,
                    'content' => ['addon' => $iNum]
                ]
            ];
        }

        /*
         * Categories without items are not listed, so neither is "All categories" until one of them has some:
         * a menu without items hides the block on the site and in the apps.
         */
        if(empty($aItems))
            return [];

        $aItemAll = [
            'class_add' => 'bx-psmi-show-0' . ($this->_isAllCategoriesActive($CNF['URL_HOME']) ? ' bx-menu-item-active' : ''),
            'name' => 'show-0',
            'title' => _t($CNF['T']['txt_all_categories']),
            'link' => BxDolPermalinks::getInstance()->permalink($CNF['URL_HOME']),
            'icon' => '',
            'bx_if:onclick' => [
                'condition' => false,
                'content' => [
                    'onclick' => 'javascript:',
                ]
            ],
            'attrs' => '',
            'bx_if:image' => array (
                'condition' => false,
                'content' => [],
            ),
            'bx_if:image_inline' => array (
                'condition' => false,
                'content' => [],
            ),
            'bx_if:icon' => array (
                'condition' => $this->_bExtendedMode,
                'content' => ['icon' => 'swatch-book'],
            ),
            'bx_if:icon-a' => array (
                'condition' => false,
                'content' => [],
            ),
            'bx_if:icon-html' => array (
                'condition' => false,
                'content' => [],
            ),
            'bx_if:addon' => [
                'condition' => $iCount > 0,
                'content' => ['addon' => $iCount]
            ]
        ];

        array_unshift($aItems, $aItemAll);

        if(!$this->_bMoreLess)
            return $aItems;

        return $this->_addMenuItemsMoreLess($aItems, (int)getParam($CNF['PARAM_VISIBLE_CATEGORIES']));
    }

    protected function _getMenuItemsApi($aCategories)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $aFirstBlock = is_array($aCategories) ? reset($aCategories) : false;
        $aRows = is_array($aFirstBlock) && !empty($aFirstBlock['data']) && is_array($aFirstBlock['data'])
            ? $aFirstBlock['data']
            : [];

        $iCount = 0;
        $aItems = [];
        foreach($aRows as $aCategory) {
            $aCategoryData = $this->_getExtendedInfo($aCategory['value']);
            if(!$this->_isCategoryVisible($aCategoryData))
                continue;

            $iNum = (int)($aCategory['num'] ?? 0);
            if (empty($aCategory['depth']))
                $iCount += $iNum;
            $sLink = $this->_getRelativeApiUrl((string)($aCategory['url'] ?? ''));

            $aItems[] = [
                'id' => 'show-' . $aCategory['value'],
                'name' => 'show-' . $aCategory['value'],
                'title' => $aCategory['name'],
                'link' => $sLink,
                'url' => $sLink,
                'value' => $aCategory['value'],
                'icon' => $this->_getCategoryIconApi($aCategory, $aCategoryData),
                'num' => $iNum,
                'addon' => $iNum > 0 ? (string)$iNum : '',
            ];
        }

        if(empty($aItems))
            return [];

        $sHomeLink = $this->_getRelativeApiUrl(BxDolPermalinks::getInstance()->permalink($CNF['URL_HOME']));
        array_unshift($aItems, [
            'id' => 'show-0',
            'name' => 'show-0',
            'title' => _t($CNF['T']['txt_all_categories']),
            'link' => $sHomeLink,
            'url' => $sHomeLink,
            'value' => '0',
            'icon' => $this->_bExtendedMode ? 'swatch-book' : '',
            'num' => $iCount,
            'addon' => $iCount > 0 ? (string)$iCount : '',
        ]);

        return $aItems;
    }

    protected function _isCategoryVisible($aCategoryData)
    {
        return empty($aCategoryData) || (!empty($aCategoryData['visible_for_levels']) && BxDolAcl::getInstance()->isMemberLevelInSet($aCategoryData['visible_for_levels']));
    }

    protected function _isAllCategoriesActive($sHomeUrl)
    {
        if((string)bx_get('category') !== '')
            return false;

        $sPageUri = (string)bx_get('i');
        if($sPageUri === '')
            return true;

        parse_str((string)parse_url($sHomeUrl, PHP_URL_QUERY), $aQuery);
        $sHomeUri = (string)($aQuery['i'] ?? '');
        return $sHomeUri === '' || $sPageUri === $sHomeUri;
    }

    protected function _getCategoryIconApi($aCategory, $aCategoryData)
    {
        if(!$this->_bExtendedMode)
            return !empty($aCategory['icon']) ? $aCategory['icon'] : '';

        $sIcon = !empty($aCategoryData['icon']) ? $aCategoryData['icon'] : (!empty($aCategory['icon']) ? $aCategory['icon'] : 'folder');
        if(is_numeric($sIcon))
            $sIcon = (string)BxDolStorage::getObjectInstance(BX_DOL_STORAGE_OBJ_IMAGES)->getFileUrlById((int)$sIcon);

        return $sIcon;
    }

    protected function _getRelativeApiUrl($sUrl)
    {
        if($sUrl === '')
            return '';

        return str_starts_with($sUrl, '/') ? $sUrl : bx_api_get_relative_url($sUrl);
    }
    
    protected function _getMenuItem($a)
    {
        $mixedResult = parent::_getMenuItem($a);

        if($mixedResult !== false && !empty($mixedResult['link']) && strpos($mixedResult['link'], 'javascript:') === false)
            $mixedResult['link'] = bx_append_url_params($mixedResult['link'], [
                'owner' => 1
            ]);

        return $mixedResult;
    }

    /**
     * The categories that have items, as BxBaseCategory::getCategoriesList gives them as an array, false without a category object.
     */
    protected function _getCategoriesList()
    {
        $oCategory = BxDolCategory::getObjectInstance($this->_oModule->_oConfig->CNF['OBJECT_CATEGORY']);
        if(!$oCategory)
            return false;

        return $oCategory->getCategoriesList(false, true);
    }

    protected function _getExtendedInfo($iId)
    {
        return $this->_oModule->_oDb->getCategories(['type' => 'by_category', 'category' => $iId]);
    }
}

/** @} */
