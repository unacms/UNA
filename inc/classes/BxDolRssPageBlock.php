<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

class BxDolRssPageBlock extends BxTemplRss
{
    // Only these numeric markers can leave the page. Other page fields can include private data.
    private const MARKERS = ['id', 'content_id', 'profile_id', 'category_id'];

    /**
     * The feed loads in a separate request. Bind only the IDs used by this Studio URL to the
     * block and its current configuration. Plain feeds keep their existing numeric holder ID.
     */
    public static function getHolderId($iBlock, $sUrl, $aMarkers)
    {
        $aIds = [];
        foreach(self::MARKERS as $sKey) {
            if(bx_mb_strpos($sUrl, '{' . $sKey . '}') === false)
                continue;

            $iId = filter_var($aMarkers[$sKey] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if(!$iId)
                return false;

            $aIds[] = $iId;
        }

        if(!$aIds)
            return (string)$iBlock;

        // Markers may select a path or query on the configured site, never the server or port.
        $sAbsolute = bx_replace_markers($sUrl, ['SiteUrl' => BX_DOL_URL_ROOT]);
        if(!preg_match('~^https?://[^/?#{}\\\\\s]+[/?]~i', $sAbsolute) ||
            preg_match('/[{}]/', bx_replace_markers($sAbsolute, array_fill_keys(self::MARKERS, '1'))))
            return false;

        $sContext = (int)$iBlock . '.' . implode('.', $aIds);
        return $sContext . '.' . hash_hmac('sha256', 'page-rss|' . $sContext . '|' . $sUrl, BX_DOL_SECRET);
    }

    public function getUrl($mixedId)
    {
        if(!is_scalar($mixedId) || !preg_match('/^[1-9][0-9]*(?:\.[1-9][0-9]*){0,4}(?:\.[a-f0-9]{64})?$/D', (string)$mixedId))
            return false;

        $aParts = explode('.', (string)$mixedId);
        $iBlock = (int)array_shift($aParts);
        $aBlock = (new BxDolPageQuery([]))->getBlockById($iBlock);
        if(!$aBlock || !$aBlock['active'] || $aBlock['type'] !== 'rss' || !$aBlock['content'])
            return false;

        $aPage = BxDolPageQuery::getPageObject($aBlock['object']);
        $oAcl = BxDolAcl::getInstance();
        if(!$aPage || !$oAcl->isMemberLevelInSet($aBlock['visible_for_levels'])
            || (!isAdmin() && !$oAcl->isMemberLevelInSet($aPage['visible_for_levels']))
            || BxDolPage::isLockedFromUnauthenticated($aPage['uri']))
            return false;

        [$sUrl] = explode('#', $aBlock['content'], 2);
        $aMarkers = [];
        foreach(self::MARKERS as $sKey)
            if(bx_mb_strpos($sUrl, '{' . $sKey . '}') !== false)
                $aMarkers[$sKey] = array_shift($aParts);

        $sExpected = self::getHolderId($iBlock, $sUrl, $aMarkers);
        if(!$sExpected || !hash_equals($sExpected, (string)$mixedId))
            return false;

        return bx_replace_markers($sUrl, $aMarkers);
    }
}

/** @} */
