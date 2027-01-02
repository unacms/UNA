<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 * @{
 */

/**
 * System services for 'Favorites' engine.
 */
class BxBaseFavoriteServices extends BxDol
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * @page service Service Calls
     * @section bx_system_general System Services 
     * @subsection bx_system_general-favorites Favorites
     * @subsubsection bx_system_general-perform perform
     * 
     * @code bx_srv('system', 'perform', [[...]], 'TemplFavoriteServices'); @endcode
     * @code {{~system:perform:TemplFavoriteServices[[...]]~}} @endcode
     * 
     * Performs Perform action (favorite, unfavorite, etc) with favorites object.
     * @param $aParams an array with necessary parameters 
     * 
     * @see BxBaseFavoriteServices::servicePerform
     */
    /** 
     * @ref bx_system_general-perform "perform"
     * @api @ref bx_system_general-perform "perform"
     */
    public function servicePerform($aParams)
    {
        if(is_string($aParams))
            $aParams = json_decode($aParams, true);

        if(!$aParams['s'] || !$aParams['o'])
            return ['code' => BX_DOL_OBJECT_ERR_NOT_AVAILABLE];

        $oFavorite = BxDolFavorite::getObjectInstance($aParams['s'], $aParams['o']);
        if(!$oFavorite || !$oFavorite->isEnabled())
            return ['code' => BX_DOL_OBJECT_ERR_NOT_AVAILABLE];

        $aResult = $oFavorite->doFavorite($aParams);
        return (int)$aResult['code'] != 0 ? $aResult : $aResult['api'];
    }

    /**
     * @page service Service Calls
     * @section bx_system_general System Services 
     * @subsection bx_system_general-favorites Favorites
     * @subsubsection bx_system_general-get_performed_by get_performed_by
     * 
     * @code bx_srv('system', 'get_performed_by', [[...]], 'TemplFavoriteServices'); @endcode
     * @code {{~system:get_performed_by:TemplFavoriteServices[[...]]~}} @endcode
     * 
     * Gets a list of PerformedBy users.
     * @param $aParams an array with necessary parameters 
     * 
     * @see BxBaseFavoriteServices::serviceGetPerformedBy
     */
    /** 
     * @ref bx_system_general-get_performed_by "get_performed_by"
     * @api @ref bx_system_general-get_performed_by "get_performed_by"
     */
    public function serviceGetPerformedBy($aParams)
    {
        if(is_string($aParams))
            $aParams = json_decode($aParams, true);

        if(!$aParams['s'] || !$aParams['o'])
            return ['code' => BX_DOL_OBJECT_ERR_NOT_AVAILABLE];

        $oFavorite = BxDolFavorite::getObjectInstance($aParams['s'], $aParams['o']);
        if(!$oFavorite || !$oFavorite->isEnabled())
            return ['code' => BX_DOL_OBJECT_ERR_NOT_AVAILABLE];

        return $oFavorite->getPerformedByAPI($aParams);
    }

    /** The member's private Favorites page. Never take an owner or list from the request. */
    public function serviceBrowseMySaved($aParams = [])
    {
        $sType = bx_get('favorite_type');
        $sType = is_string($sType) ? $sType : '';
        $iBefore = $sType !== '' ? (int)bx_get('favorite_before') : 0;
        $iLimit = $sType === '' ? (int)($aParams['per_page'] ?? 3) : (int)getParam('sys_per_page_browse_showcase');
        $iLimit = max(1, min(50, $iLimit));
        $aGroups = [];
        foreach (BxDolFavoriteQuery::getOwnSavedItems($sType, $iBefore, $iLimit + 1) as $sName => $aRows) {
            $oInfo = BxDolContentInfo::getObjectInstance($sName);
            $bMore = count($aRows) > $iLimit;
            if ($bMore) {
                array_pop($aRows);
            }

            $aItems = $this->getSavedLinks($oInfo, $aRows);
            if ($bMore) {
                $aItems[] = $this->getSavedPageLink($sName, $sType === '' ? 0 : array_key_last($aRows));
            }
            if ($aItems) {
                $aGroups[] = ['key' => $sName, 'title' => _t($oInfo->getTitle()), 'items' => $aItems];
            }
        }

        if (!$aGroups) {
            $sEmpty = _t('_sys_txt_empty_list_text_favorite');
            return bx_is_api() ? [bx_api_get_msg($sEmpty)] : MsgBox($sEmpty);
        }

        return bx_is_api() ? $this->getSavedMenu($aGroups) : $this->getSavedList($aGroups);
    }

    private function getSavedLinks($oInfo, $aRows)
    {
        $aLinks = [];
        foreach ($aRows as $iId) {
            // Check the module's current ACL, visibility and status before reading even a title.
            if (!$oInfo->isViewAllowed($iId)) {
                continue;
            }

            $sUrl = (string)$oInfo->getContentLink($iId);
            if (!str_starts_with($sUrl, BX_DOL_URL_ROOT)) {
                continue;
            }

            $sText = trim(strip_tags((string)$oInfo->getContentTitle($iId)));
            $aLinks[] = [
                'name' => $oInfo->getName() . '-' . $iId,
                'url' => $sUrl,
                'title' => $sText === '' ? _t('_sys_txt_no_title') : $sText,
            ];
        }
        return $aLinks;
    }

    private function getSavedPageLink($sName, $iBefore)
    {
        $sQuery = 'page.php?i=favorites&favorite_type=' . rawurlencode($sName);
        if ($iBefore) {
            $sQuery .= '&favorite_before=' . (int)$iBefore;
        }
        return [
            'name' => $sName . '-more',
            'url' => bx_absolute_url(BxDolPermalinks::getInstance()->permalink($sQuery)),
            'title' => _t($iBefore ? '_sys_paginate_next' : '_sys_paginate_view_all'),
        ];
    }

    private function getSavedMenu($aGroups)
    {
        $aItems = [];
        foreach ($aGroups as $aGroup) {
            foreach ($aGroup['items'] as $aItem) {
                $aItem['section'] = ['key' => $aGroup['key'], 'title' => $aGroup['title']];
                $aItem['url'] = bx_api_get_relative_url($aItem['url']);
                $aItems[] = $aItem;
            }
        }
        return [bx_api_get_block('menu', ['content' => ['items' => $aItems]])];
    }

    private function getSavedList($aGroups)
    {
        $aSections = [];
        foreach ($aGroups as $aGroup) {
            $aSections[] = [
                'title' => htmlspecialchars_adv($aGroup['title']),
                'bx_repeat:links' => array_map(static fn($aItem) => [
                    'url' => htmlspecialchars_adv($aItem['url']),
                    'text' => htmlspecialchars_adv($aItem['title']),
                ], $aGroup['items']),
            ];
        }
        return BxDolTemplate::getInstance()->parseHtmlByName('my_favorites.html', ['bx_repeat:sections' => $aSections]);
    }
}

/** @} */
