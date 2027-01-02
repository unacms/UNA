<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 * @{
 */

/**
 * Recommendation representation.
 * @see BxDolRecommendation
 */
class BxBaseRecommendation extends BxDolRecommendation
{
    protected $_oTemplate;

    protected $_sClassWrapper;

    public function __construct ($aOptions, $oTemplate)
    {
        parent::__construct ($aOptions);

        if ($oTemplate)
            $this->_oTemplate = $oTemplate;
        else
            $this->_oTemplate = BxDolTemplate::getInstance();

        $this->_sClassWrapper = '';
    }

    /**
     * Rotate the first two pages of a preview after eligibility filtering. Keep
     * their order together when paging. A third page and full directories keep
     * their original ranking. Read one extra row only for the site's pager.
     */
    protected function getDisplayItems($iProfileId, $aParams, $bPreview, $bPager)
    {
        $iStart = max(0, (int)$aParams['start']);
        $iSize = max(1, (int)$aParams['per_page']);
        $iLimit = $iSize + (int)$bPager;
        if (!$bPreview || $iStart >= 2 * $iSize || !bx_api_get_per_page($iSize, 0)) {
            return $this->getList($iProfileId, array_merge($aParams, ['per_page' => $iLimit]));
        }

        $aItems = $this->getList($iProfileId, array_merge($aParams, [
            'start' => 0, 'per_page' => 2 * $iSize + (int)$bPager
        ]));
        $aPool = array_slice($aItems, 0, 2 * $iSize, true);
        $iCount = count($aPool);
        if ($iCount > 1) {
            $aBlock = BxDolPage::getBlockProcessing();
            $sKey = 'recom_rotation_' . $this->_aObject['id'] . '_' . $iProfileId . '_' . (int)($aBlock['id'] ?? 0);
            $oSession = BxDolSession::getInstance();
            $iOffset = $oSession->getValue($sKey);
            if (!$iStart && bx_get('start') === false) {
                $iOffset = is_numeric($iOffset) ? ((int)$iOffset + 1) % $iCount : random_int(0, $iCount - 1);
                $oSession->setValue($sKey, $iOffset);
            }
            $aItems = array_slice($aPool, (int)$iOffset, null, true)
                + array_slice($aPool, 0, (int)$iOffset, true) + $aItems;
        }
        return array_slice($aItems, $iStart, $iLimit, true);
    }

    // Preserve the two-argument getCodeItem contract for module renderers.
    public function getPreviewItem($iId, $iCount)
    {
        return $this->getCodeItem($iId, $iCount);
    }

    protected function renderItem($iId, $iCount, $bPreview, $bShowcaseView)
    {
        return $bPreview && !$bShowcaseView ? $this->getPreviewItem($iId, $iCount) : $this->getCodeItem($iId, $iCount);
    }

    public function getCode($iProfileId = 0, $aParams = [])
    {
        $sResult = '';

        if(!$iProfileId)
            $iProfileId = $this->_iProfileId;
        
        $bShowcaseView = (bool)($aParams['showcase'] ?? false);

        $iStart = !empty($aParams['start']) ? (int)$aParams['start'] : 0;
        $iPerPage = !empty($aParams['per_page']) ? (int)$aParams['per_page'] : $this->{'_iPerPageDefault' . ($bShowcaseView ? 'Showcase' : '')};

        // A compact block can also use the default page size (Who to follow).
        $aBlock = BxDolPage::getBlockProcessing();
        $aConfig = $aBlock['config_api'] ?? [];
        if (is_string($aConfig)) {
            $aConfig = json_decode($aConfig, true);
        }
        $bPreview = $bShowcaseView || !empty($aParams['rotate_preview']) || ($aConfig['content_type'] ?? '') === 'browse_simple';
        $aItems = $this->getDisplayItems($iProfileId, array_merge($aParams, [
            'start' => $iStart, 'per_page' => $iPerPage
        ]), $bPreview, !$bShowcaseView);
        if(empty($aItems) || !is_array($aItems))
            return $sResult;

        $sClassWrapper = $this->_sClassWrapper;
        $sPaginate = '';

        if(!$bShowcaseView) {
            $iItems = count($aItems);
            $oPaginate = new BxTemplPaginate([
                'on_change_page' => "return !loadDynamicBlockAutoPaginate(this, '{start}', '{per_page}')",
                'num' => $iItems,
                'start' => $iStart,
                'per_page' => $iPerPage,
            ]);
            $sPaginate = $oPaginate->getSimplePaginate();

            if($iItems > $iPerPage)
                array_pop($aItems);
        }
        else {
            $sClassWrapper = 'bx-recommendation-showcase';

            $this->_oTemplate->addCss([BX_DIRECTORY_PATH_PLUGINS_PUBLIC . 'flickity/|flickity.css', 'showcase.css']);
            $this->_oTemplate->addJs(['flickity/flickity.pkgd.min.js', 'modules/base/general/js/|showcase.js']);
        }

        foreach ($aItems as $iId => $iCount) {
            $sResult .= $this->renderItem($iId, $iCount, $bPreview, $bShowcaseView);
        }

        return $this->_oTemplate->parseHtmlByName('recommendation_block.html', [
            'class' => $sClassWrapper,
            'content' => $sResult,
            'bx_if:show_paginate' => [
                'condition' => !$bShowcaseView && !empty($sPaginate),
                'content' => [
                    'paginate' => $sPaginate
                ]
            ],
            'bx_if:show_showcase' => [
                'condition' => $bShowcaseView,
                'content' => [
                    'class' => $sClassWrapper
                ]
            ]
        ]);
    }

    public function getCodeAPI($iProfileId = 0, $aParams = [])
    {
        if(!$iProfileId)
            $iProfileId = $this->_iProfileId;

        $bShowcaseView = (bool)($aParams['showcase'] ?? false);

        // a page has 1 to 50 profiles, otherwise the default number
        $aParams['start'] = bx_api_get_start($aParams['start'] ?? 0);
        $aParams['per_page'] = bx_api_get_per_page($aParams['per_page'] ?? 0, $this->{'_iPerPageDefault' . ($bShowcaseView ? 'Showcase' : '')});

        $bForceGetData = false;
        if(($sK = 'force_get_data') && isset($aParams[$sK])) {
            $bForceGetData = (bool)$aParams[$sK];
            unset($aParams[$sK]);
        }

        $aItems = [];
        if (!defined('BX_API_PAGE') || $bForceGetData) {
            $aItems = $this->getDisplayItems($iProfileId, $aParams, $bForceGetData, false);
        }

        $aData = [];
        foreach ($aItems as $iId => $iCount) {
            $aItem = $this->renderItem($iId, $iCount, $bForceGetData, $bShowcaseView);
            $aItem['id'] = $iId;

            $aData[] = $aItem;
        }

        return [
            'request_url' => '',
            'data' => $aData,
            'params' => [
                'showcase' => (int)$bShowcaseView,
                'start' => $aParams['start'],
                'per_page' => $aParams['per_page'],
            ],
        ];
    }
}

/** @} */
