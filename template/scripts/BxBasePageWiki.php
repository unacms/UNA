<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 * @{
 */

/**
 * Wiki page
 */
class BxBasePageWiki extends BxTemplPage
{
    // Bound the candidate list sent to storage even on image-heavy documents.
    private const MAX_PREVIEW_CANDIDATES = 64;

    public function __construct($aObject, $oTemplate)
    {
        parent::__construct($aObject, $oTemplate);
    }

    public function getPageAPI ($aBlocks = [])
    {
        $aPage = parent::getPageAPI ($aBlocks);

        $aPagesList = BxDolPage::getObjectInstance('sys_sub_wiki_pages_list')->getPageContentAPI();
        if($aPagesList && ($aCell = $aPagesList['elements']['cell_center'] ?? false))
            $aPage['elements']['cell_left'] = $aCell;

        $sCell = 'center';
        if(($oWiki = BxDolWiki::getObjectInstance($this->_aObject['module'])) && $oWiki->isAllowed('add')) {
            $aLayoutColumns = $this->_oQuery->getPageLayoutColumns($this->_aObject['layout_id'], 'name');

            $aPage['elements']['cell_' . $sCell][] = bx_srv('system', 'wiki_add_block', [$oWiki, $this->_sObject, 'cell_' . $aLayoutColumns[$sCell]['index']], 'TemplServiceWiki');
        }

        return $aPage;
    }

    protected function _getPageMetaImage()
    {
        $iGuest = 1 << (MEMBERSHIP_ID_NON_MEMBER - 1);
        if (!empty($this->_aObject['cover_image']) || !($this->_aObject['visible_for_levels'] & $iGuest)
            || !$this->isVisiblePage() || self::isLockedFromUnauthenticated($this->_aObject['uri'])) {
            return parent::_getPageMetaImage();
        }

        $aBlocks = BxDolWikiQuery::getPreviewBlocks($this->_sObject, $this->_aObject['cells_number'], bx_lang_name(), bx_is_api(), $iGuest);
        $aRemoteIds = [];
        foreach ($aBlocks as $aBlock) {
            if (!$this->_isVisibleBlock($aBlock)) {
                continue;
            }

            // Plain Parsedown leaves Wiki upload IDs intact and ignores code examples.
            // Never fetch a URL, expand a service marker or mint a private file token here.
            $sHtml = (new Parsedown())->setSafeMode(true)->text($aBlock['content']);
            if (preg_match_all('~<img src="sys_wiki_files/([a-zA-Z0-9]{1,128})"~', $sHtml, $aMatches)) {
                foreach ($aMatches[1] as $sRemoteId) {
                    $aRemoteIds[$sRemoteId] = $sRemoteId;
                    if (count($aRemoteIds) >= self::MAX_PREVIEW_CANDIDATES) {
                        break 2;
                    }
                }
            }
        }

        $iFile = BxDolWikiQuery::getPreviewFileId(array_values($aRemoteIds));
        if ($iFile && ($sUrl = $this->_getMetaImage(['object' => 'sys_wiki_files', 'id' => $iFile]))) {
            return $sUrl;
        }

        return parent::_getPageMetaImage();
    }

    protected function _getPageCodeVars ()
    {
        $aVars = parent::_getPageCodeVars ();
        
        $oWiki = BxDolWiki::getObjectInstance($this->_aObject['module']);
        if ($oWiki && $oWiki->isAllowed('add')) {
            foreach ($aVars as $sKey => $sCell) {
                if (0 !== strncmp('cell_', $sKey, 5))
                    continue;
                $aVars[$sKey] = $sCell . bx_srv('system', 'wiki_add_block', array($oWiki, $this->_sObject, $sKey), 'TemplServiceWiki');
            }
        }
        return $aVars;
    }
}

/** @} */
