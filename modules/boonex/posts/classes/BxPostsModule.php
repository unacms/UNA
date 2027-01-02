<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Posts Posts
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Posts module
 */
class BxPostsModule extends BxBaseModTextModule
{
    function __construct(&$aModule)
    {
        parent::__construct($aModule);

        $CNF = &$this->_oConfig->CNF;
        $this->_aSearchableNamesExcept = array_merge($this->_aSearchableNamesExcept, array(
            $CNF['FIELD_PUBLISHED'],
            $CNF['FIELD_ANONYMOUS'],
            $CNF['FIELD_ALLOW_COMMENTS']
        ));
    }

    // Resolve a local event without scraping the site or persisting a private preview.
    protected function _addLink(&$oForm)
    {
        $sUrl = trim($oForm->getCleanValue('url'));
        if (BxDolApiV2Targets::relativeUrl($sUrl) === null)
            $sUrl = $this->_extractAttachLinkUrl($sUrl, true);
        $aLinks = $this->visibleAttachmentLinks([['url' => $sUrl]]);
        if (!$aLinks)
            return ['message' => _t('_sys_txt_error_occured')];
        if (empty($aLinks[0]['event_id']))
            return parent::_addLink($oForm);

        $iViewer = $this->getUserId();
        if (!$iViewer || !BxDolModuleQuery::getInstance()->isEnabledByName('bx_events'))
            return ['message' => _t('_sys_txt_error_occured')];

        $oEvents = BxDolModule::getInstance('bx_events');
        $sCanonical = $oEvents->_oConfig->getViewEntryUrl($aLinks[0]['event_id']);
        if (!$sCanonical || get_mb_len($sCanonical) > 255)
            return ['message' => _t('_sys_txt_error_occured')];

        $iId = (int)$oForm->insert([
            'profile_id' => $iViewer, 'media_id' => 0, 'url' => $sCanonical,
            'title' => _t($oEvents->_oConfig->CNF['T']['txt_sample_single']), 'text' => '', 'added' => time()
        ]);
        if (!$iId)
            return ['message' => _t('_sys_txt_error_occured')];

        $sField = $this->_oConfig->CNF['FIELD_ATTACH_LINK_CONTENT_ID'];
        return [
            'id' => $iId, $sField => (int)$oForm->getCleanValue($sField), 'url' => $sCanonical,
            'item' => $this->_oTemplate->getAttachLinkItem($iViewer, $iId),
        ];
    }

    // Saved previews outlive access changes. Only resolve links on this installation.
    public function visibleAttachmentLinks($aLinks)
    {
        if (!$aLinks || !BxDolModuleQuery::getInstance()->isEnabledByName('bx_events'))
            return $aLinks;

        $oEvents = null;
        $aSeen = [];
        foreach ($aLinks as $i => $aLink) {
            $sRelative = BxDolApiV2Targets::relativeUrl($aLink['url'] ?? '');
            if ($sRelative === null)
                continue;

            if (!$oEvents) {
                $oEvents = BxDolModule::getInstance('bx_events');
                $oPermalinks = BxDolPermalinks::getInstance();
                $sUri = $oEvents->_oConfig->CNF['URI_VIEW_ENTRY'];
                $sPath = $oPermalinks->permalink('page.php?i=' . $sUri) . '/';
            }

            $aParts = parse_url($oPermalinks->unpermalink($sRelative));
            $aQuery = [];
            if (($aParts['path'] ?? '') === 'page.php')
                parse_str($aParts['query'] ?? '', $aQuery);
            if (($aQuery['i'] ?? '') !== $sUri) {
                // A deleted event's slug no longer resolves to an entry ID.
                if (str_starts_with($sRelative, $sPath))
                    unset($aLinks[$i]);
                continue;
            }

            $sId = $aQuery['id'] ?? '';
            if (!is_string($sId) || !preg_match('/^[1-9][0-9]{0,9}$/D', $sId) || isset($aSeen[$sId])) {
                unset($aLinks[$i]);
                continue;
            }
            $aSeen[$sId] = true;
            $aEvent = $oEvents->_oDb->getContentInfoById((int)$sId);
            if (!$aEvent || empty($aEvent['profile_id']) || $aEvent['status'] !== 'active'
                || $aEvent['status_admin'] !== 'active' || $aEvent['profile_status'] !== 'active'
                || $oEvents->serviceCheckAllowedViewForProfile($aEvent) !== CHECK_ACTION_RESULT_ALLOWED) {
                unset($aLinks[$i]);
                continue;
            }

            $aLinks[$i]['event_id'] = (int)$sId;
            $aLinks[$i]['title'] = $aEvent[$oEvents->_oConfig->CNF['FIELD_TITLE']];
            $aLinks[$i]['text'] = '';
            $aLinks[$i]['thumbnail'] = '';
        }
        return $aLinks;
    }

    /**
     * Entry post for Timeline module
     */
    public function serviceGetTimelinePost($aEvent, $aBrowseParams = array())
    {
        $CNF = &$this->_oConfig->CNF;

        $aResult = parent::serviceGetTimelinePost($aEvent, $aBrowseParams);
        if(empty($aResult) || !is_array($aResult) || empty($aResult['date']))
            return $aResult;

        $aContentInfo = $this->_oDb->getContentInfoById($aEvent['object_id']);
        if($aContentInfo[$CNF['FIELD_PUBLISHED']] > $aResult['date'])
            $aResult['date'] = $aContentInfo[$CNF['FIELD_PUBLISHED']];

        return $aResult;
    }

    public function serviceCheckAllowedCommentsPost($iContentId, $sObjectComments) 
    {
        $CNF = &$this->_oConfig->CNF;
        $aContentInfo = $this->_oDb->getContentInfoById($iContentId);
        if ($aContentInfo && $aContentInfo[$CNF['FIELD_ALLOW_COMMENTS']] == 0)
            return false;
        
        return parent::serviceCheckAllowedCommentsPost($iContentId, $sObjectComments);
    }
	
	public function serviceCheckAllowedCommentsView($iContentId, $sObjectComments) 
    {
        $CNF = &$this->_oConfig->CNF;
        $aContentInfo = $this->_oDb->getContentInfoById($iContentId);
        if ($aContentInfo && $aContentInfo[$CNF['FIELD_ALLOW_COMMENTS']] == 0)
            return false;

        return parent::serviceCheckAllowedCommentsView($iContentId, $sObjectComments);
    }
}

/** @} */
