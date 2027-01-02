<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 * @{
 */

/**
 * Category objects representation.
 * @see BxDolCategory
 */
class BxBaseCategory extends BxDolCategory
{
    protected $_oTemplate;

    protected $_oModule;
    protected $_bModule;

    protected $_sBrowseAllUrl;
    protected $_sBrowseAllTitle;
    protected $_sBrowseUrl;
    protected $_sSearchBrowseUrl;
    protected $_bHasModuleCategoryUrl;

    public function __construct ($aObject, $oTemplate = null)
    {
        parent::__construct ($aObject);

        if ($oTemplate)
            $this->_oTemplate = $oTemplate;
        else
            $this->_oTemplate = BxDolTemplate::getInstance();

        $this->_oModule = null;
        if(!empty($this->_aObject['module']))
            $this->_oModule = BxDolModule::getInstance($this->_aObject['module']);
        $this->_bModule = $this->_oModule !== null;

        $this->_sBrowseAllUrl = '';
        $this->_sBrowseAllTitle = '_all';

        $this->_sSearchBrowseUrl = bx_append_url_params('searchKeyword.php', [
            'cat' => '{category}',
            'keyword' => '{keyword}'
        ], true, ['{category}', '{keyword}']) . '{sections}' . '{context}';

        $this->_sBrowseUrl = $this->_sSearchBrowseUrl;
        $this->_bHasModuleCategoryUrl = false;

        if($this->_bModule) {
            $CNF = &$this->_oModule->_oConfig->CNF;

            if(!empty($CNF['URL_HOME']))
                $this->_sBrowseAllUrl = BxDolPermalinks::getInstance()->permalink($CNF['URL_HOME']);

            if(!isset($CNF['T']['txt_all_categories'])) {
                $sBrowseAllTitleKey = '_' . $this->_oModule->getName() . '_txt_all_categories';
                if(strcmp($sBrowseAllTitleKey, _t($sBrowseAllTitleKey)) != 0)
                    $this->_sBrowseAllTitle = $sBrowseAllTitleKey;
            }
            else
                $this->_sBrowseAllTitle = $CNF['T']['txt_all_categories'];

            if(!empty($CNF['URL_CATEGORY'])) {
                $this->_bHasModuleCategoryUrl = true;
                $this->_sBrowseUrl = bx_append_url_params(BxDolPermalinks::getInstance()->permalink($CNF['URL_CATEGORY']), [
                    'category' => '{keyword}'
                ], true, ['{keyword}']);
            }
            elseif(!empty($this->_sBrowseAllUrl)) {
                $this->_sBrowseUrl = bx_append_url_params($this->_sBrowseAllUrl, [
                    'category' => '{keyword}'
                ], true, ['{keyword}']);
            }
        }
    }

    public function getCategoryIcon($sValue)
    {
        $a = BxDolForm::getDataItems($this->_aObject['list_name'], false, BX_DATA_VALUES_ALL);
        if(!$a || !isset($a[$sValue]))
            return '';

        $aData = $this->_getCategoryData($a[$sValue]);
        if(empty($aData) || !is_array($aData))
            return '';

        return $this->_getCategoryIcon($aData);
    }

    public function getCategoryTitle($sValue)
    {
        $aRows = $this->getCategoryRows();
        return isset($aRows[$sValue]) ? _t($aRows[$sValue]['LKey']) : '';
    }

    public function getCategoryUrl($sValue, $aParams = [])
    {
        $sTemplateUrl = (!empty($aParams['context_id']) && !$this->_bHasModuleCategoryUrl)
            ? $this->_sSearchBrowseUrl
            : $this->_sBrowseUrl;

        $sPath = bx_replace_markers($sTemplateUrl, [
            'category' => rawurlencode($this->getObjectName()),
            'keyword' => rawurlencode($sValue),
            'sections' => $this->_aObject['search_object'] ? '&section[]=' . rawurlencode($this->_aObject['search_object']) : '',
            'context' => isset($aParams['context_id']) ? '&context_id=' . $aParams['context_id'] : ''
        ]);
        $s = str_starts_with($sPath, 'http://') || str_starts_with($sPath, 'https://') ? $sPath : BX_DOL_URL_ROOT . $sPath;

        if($this->_bIsApi)
            return bx_api_get_relative_url($s);

        return $s;
    }

    /**
     * Get link to list all items with the same category
     * @param $sName category title
     * @param $sValue category value
     * @return category name wrapped with A tag
     */
    public function getCategoryLink($sName, $sValue)
    {
        $sUrl = $this->getCategoryUrl($sValue);
        return '<a class="bx-category-link" href="' . $sUrl . '">' . $sName . '</a>';
    }

    /**
     * Get all categories list
     * @param $bDisplayEmptyCats display categories with no items, true by default
     * @return categories list html
     */
    public function getCategoriesList($bDisplayEmptyCats = true, $bAsArray = false)
    {
        $aContextInfo = bx_get_page_info();

        $mProfileContextId = false;
        if($aContextInfo !== false)
            $mProfileContextId = $aContextInfo['context_profile_id'];

        $a = $this->getCategoryRows();
        if(!$a)
            return $bAsArray ? [] : '';

        $aCounts = $this->getItemsNums(['context_id' => $mProfileContextId]);

        $sSelectedCategory = (string)bx_get('category');
        $iTotalNum = 0;

        $aVars = [
            'bx_repeat:cats' => [],
            'bx_if:show_all' => [
                'condition' => false,
                'content' => []
            ]
        ];

        foreach ($a as $sValue => $aCategory) {
            if(!is_numeric($sValue) && !$sValue)
                continue;

            $iNum = (int)($aCounts[$sValue] ?? 0);
            if(!$bDisplayEmptyCats && !$iNum)
                continue;

            if (!isset($aCategory['category_parent']))
                $iTotalNum += $iNum;
            $aData = $this->_getCategoryData($aCategory);

            $sIconType = $this->_getCategoryIconType($aData);
            $sIcon = $this->_getCategoryIcon($aData);
            $bIcon = !empty($sIcon);

            $aVars['bx_repeat:cats'][] = array_merge([
                'url' => $this->getCategoryUrl($sValue, ($mProfileContextId ? ['context_id' => $mProfileContextId] : [])),
                'name' => BxDolCategoryTree::label(_t($aCategory['LKey']), $aCategory),
                'value' => $sValue,
                'num' => $iNum
            ], isset($aCategory['category_depth']) ? ['depth' => $aCategory['category_depth']] : [], !$this->_bIsApi ? [
                'bx_if:show_icon' => [
                    'condition' => $bIcon,
                    'content' => [
                        'bx_if:show_icon_font' => [
                            'condition' => $bIcon && $sIconType == 'icon',
                            'content' => [
                                'icon_name' => $sIcon,
                            ]
                        ],
                        'bx_if:show_icon_html' => [
                            'condition' => $bIcon && in_array($sIconType, ['emoji', 'image']),
                            'content' => [
                                'icon_code' => $sIcon,
                            ]
                        ],
                    ]
                ],
                'bx_if:show_num' => [
                    'condition' => $iNum > 0,
                    'content' => [
                        'num' => $iNum,
                    ]
                ],
                'selected_class' => ($sSelectedCategory !== '' && (string)$sValue === $sSelectedCategory) ? 'bx-menu-tab-active' : '',
            ] : [
                'icon_type' => $sIconType,
                'icon' => $sIcon
            ]);
        }

        if($this->_sBrowseAllUrl != '') {
            $aVars['bx_if:show_all'] = [
                'condition' => true,
                'content' => [
                    'url' => str_starts_with($this->_sBrowseAllUrl, 'http://') || str_starts_with($this->_sBrowseAllUrl, 'https://') ? $this->_sBrowseAllUrl : BX_DOL_URL_ROOT . $this->_sBrowseAllUrl,
                    'name' => _t($this->_sBrowseAllTitle),
                    'selected_class' => $this->_isAllCategoriesActive() ? 'bx-menu-tab-active' : '',
                    'bx_if:show_num' => [
                        'condition' => $iTotalNum > 0,
                        'content' => [
                            'num' => $iTotalNum,
                        ]
                    ],
                ]
            ];
        }

        // No categories to list: no block, in the apps as on the site.
        if($this->_bIsApi) {
            if(empty($aVars['bx_repeat:cats']))
                return [];

            $aApiCats = $aVars['bx_repeat:cats'];
            if(!$bAsArray && $this->_sBrowseAllUrl != '') {
                $sAllUrl = str_starts_with($this->_sBrowseAllUrl, 'http://') || str_starts_with($this->_sBrowseAllUrl, 'https://') ? $this->_sBrowseAllUrl : BX_DOL_URL_ROOT . $this->_sBrowseAllUrl;
                array_unshift($aApiCats, [
                    'url' => bx_api_get_relative_url($sAllUrl),
                    'name' => _t($this->_sBrowseAllTitle),
                    'value' => '0',
                    'num' => $iTotalNum,
                    'icon_type' => '',
                    'icon' => ''
                ]);
            }

            return [bx_api_get_block('categories_list', $aApiCats)];
        }

        if($bAsArray)
            return $aVars;

        return !empty($aVars['bx_repeat:cats']) ? $this->_oTemplate->parseHtmlByName('category_list.html', $aVars) : '';
    }

    protected function _isAllCategoriesActive()
    {
        if((string)bx_get('category') !== '')
            return false;

        if(!$this->_bModule || empty($this->_oModule->_oConfig->CNF['URL_HOME']))
            return true;

        $sHomeUrl = $this->_oModule->_oConfig->CNF['URL_HOME'];
        parse_str((string)parse_url($sHomeUrl, PHP_URL_QUERY), $aQuery);
        $sHomeUri = (string)($aQuery['i'] ?? '');

        $sPageUri = (string)bx_get('i');
        if($sPageUri !== '')
            return $sHomeUri === '' || $sPageUri === $sHomeUri;

        $aBlock = BxDolPage::getBlockProcessing();
        if(!empty($aBlock['object']) && $sHomeUri !== '') {
            $aPage = BxDolPageQuery::getPageObject($aBlock['object']);
            if(is_array($aPage) && !empty($aPage['uri']))
                return $aPage['uri'] === $sHomeUri;
        }

        return true;
    }

    protected function _getCategoryIconType($aData)
    {
        return !empty($aData['use']) ? $aData['use'] : '';
    }

    protected function _getCategoryIcon($aData)
    {
        return !empty($aData['use']) && !empty($aData[$aData['use']]) ? $aData[$aData['use']] : '';
    }
    
    protected function _getCategoryData($aCategory)
    {
        if(is_array($aCategory['Data']))
            return $aCategory['Data'];

        return !empty($aCategory['Data']) && bx_is_serialized($aCategory['Data']) ? unserialize($aCategory['Data']) : [];
    }
}

/** @} */
