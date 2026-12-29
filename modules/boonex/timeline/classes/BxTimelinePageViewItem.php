<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Timeline Timeline
 * @ingroup     UnaModules
 *
 * @{
 */

class BxTimelinePageViewItem extends BxTemplPage
{
    protected $_sModule;
    protected $_oModule;

    protected $_iItemId;
    protected $_aItemData;

    public function __construct($aObject, $oTemplate = false)
    {
        $this->_sModule = 'bx_timeline';
        $this->_oModule = BxDolModule::getInstance($this->_sModule);

        parent::__construct($aObject, $this->_oModule->_oTemplate);

        $iItemId = bx_process_input(bx_get('id'), BX_DATA_INT);
        if(!$iItemId) 
            return;

        $this->_iItemId = $iItemId;
        $this->_aItemData = $this->_oModule->getItemData($this->_iItemId);
    }

    protected function _isAvailablePage ($a)
    {
        if (!$this->_iItemId || $this->_aItemData['code'] == 1)
            return false;

        return parent::_isAvailablePage($a);
    }

    protected function _isVisiblePage ($a)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        if(!$this->_iItemId || $this->_aItemData['code'] == 2)
            return false;

        $oCf = BxDolContentFilter::getInstance();
        if($oCf->isEnabled() && !$oCf->isAllowed($this->_aItemData['event'][$CNF['FIELD_CF']]))
            return false;

        return parent::_isVisiblePage($a);
    }

    /**
     * The view of the post, for the apps to record once the page shows.
     */
    protected function _getViewsRecordData()
    {
        $aEvent = $this->_getMetaEvent();
        if(!$aEvent || empty($aEvent['views']) || !is_array($aEvent['views']))
            return false;

        $mixedViews = $this->_oModule->getViewsData($aEvent['views']);
        return $mixedViews !== false ? BxDolView::getRecordData($mixedViews[0], $mixedViews[1]) : false;
    }

    /**
     * The item the page head (link previews included) may describe: a viewable active one.
     * @return array event or false
     */
    protected function _getMetaEvent()
    {
        if(empty($this->_aItemData['event']) || (int)$this->_aItemData['code'] !== 0 || $this->_isAvailablePage($this->_aObject) !== true)
            return false;

        return $this->_aItemData['event'];
    }

    /**
     * What a post shows: type, action and object (an entry, or the event of a post) of the event or of the reposted one.
     * @return array [type, action, object id]
     */
    protected function _getMetaSource($aEvent)
    {
        $oConfig = $this->_oModule->_oConfig;

        // A repost's stored content has the reposted type, action and object (the prepared one lacks them in API mode).
        if($aEvent['type'] == $oConfig->getPrefix('common_post') . BX_TIMELINE_PARSE_TYPE_REPOST) {
            $aRaw = $this->_oModule->_oDb->getEvents(['browse' => 'id', 'value' => $aEvent['id']]);
            $aContent = !empty($aRaw['content']) && is_string($aRaw['content']) ? unserialize($aRaw['content'], ['allowed_classes' => false]) : [];
            if(!empty($aContent['type']))
                return [$aContent['type'], $aContent['action'] ?? '', (int)($aContent['object_id'] ?? 0)];
        }

        return [$aEvent['type'], $aEvent['action'], (int)($oConfig->isSystem($aEvent['type'], $aEvent['action']) ? $aEvent['object_id'] : $aEvent['id'])];
    }

    /**
     * The entry of another module a post shows (a discussion added or reposted), when the viewer may view it.
     * @return array [module, entry] or false
     */
    protected function _getMetaContent()
    {
        if(($aEvent = $this->_getMetaEvent()) === false)
            return false;

        list($sType, $sAction, $iObjectId) = $this->_getMetaSource($aEvent);
        if(!$this->_oModule->_oConfig->isSystem($sType, $sAction) || !BxDolModuleQuery::getInstance()->isEnabledByName($sType))
            return false;

        $oModule = BxDolModule::getInstance($sType);
        // For profile images object_id is the file. Only the prepared profile event identifies the entry.
        if($oModule instanceof BxBaseModProfileModule && in_array($sAction, ['profile_picture_changed', 'profile_cover_changed'], true)) {
            if($aEvent['type'] !== $sType || empty($aEvent['content']['id']))
                return false;
            $iObjectId = (int)$aEvent['content']['id'];
        }

        if(!($oModule instanceof BxBaseModGeneralModule) || !($aContentInfo = $oModule->_oDb->getContentInfoById($iObjectId)) || $oModule->checkAllowedView($aContentInfo) !== CHECK_ACTION_RESULT_ALLOWED)
            return false;

        return [$oModule, $aContentInfo];
    }

    /**
     * The title of the post, else its author: "Liam added a discussion" doesn't say what is shared.
     */
    protected function _getPageMetaTitle()
    {
        if(($aEvent = $this->_getMetaEvent()) === false)
            return parent::_getPageMetaTitle();

        $sTitle = bx_process_output($aEvent['content']['title'] ?? '');
        if(trim(strip_tags($sTitle)) === '')
            $sTitle = $this->_oModule->getObjectUser($aEvent['object_owner_id'])->getDisplayName();

        return $sTitle;
    }

    /**
     * An entry's abstract or text, as on its own page (the feed has a cut copy), else the text of the post.
     */
    protected function _getPageMetaDesc()
    {
        if(($aEvent = $this->_getMetaEvent()) === false)
            return parent::_getPageMetaDesc();

        if(($aContent = $this->_getMetaContent()) !== false) {
            list($oModule, $aContentInfo) = $aContent;
            foreach([$oModule->_oTemplate->getAbstract($aContentInfo), $oModule->_oTemplate->getText($aContentInfo, false)] as $sResult)
                if(trim(strip_tags($sResult)) !== '')
                    return $sResult;
        }

        $sText = $aEvent['content']['text'] ?? '';
        if(($aLink = $this->getPreviewLink($aEvent)) && BxTemplFunctions::getInstance()->getMetaText($sText) === '') {
            $sText = $aLink['text'] ?? '';
            if(BxTemplFunctions::getInstance()->getMetaText($sText) === '') {
                $sText = $aLink['title'] ?? '';
            }
        }

        return $sText !== '' ? $sText : parent::_getPageMetaDesc();
    }

    /** Only the visible post's own attachment. Source entries and reposts have their own visibility rules. */
    private function getPreviewLink($aEvent)
    {
        $sPostType = $this->_oModule->_oConfig->getPrefix('common_post') . BX_TIMELINE_PARSE_TYPE_POST;
        if($aEvent['type'] !== $sPostType || empty($aEvent['content']['links'])) {
            return false;
        }

        return reset($aEvent['content']['links']);
    }

    /** Only promote a public source entry. Never use a link supplied in the post body. */
    protected function _getGuestCanonicalPath()
    {
        if(($aContent = $this->_getMetaContent()) === false)
            return '';

        list($oModule, $aEntry) = $aContent;
        $aFields = $oModule->_oConfig->CNF;
        if(!$this->_isPublicSource($oModule, $aEntry, $aFields))
            return '';

        $sUri = $oModule->_oConfig->getEntryUri('view');
        if(!$sUri || self::isLockedFromUnauthenticated($sUri))
            return '';

        $aPage = BxDolPageQuery::getPageObject(BxDolPageQuery::getPageObjectNameByURI($sUri));
        if(!$aPage || !BxDolAcl::getInstance()->isMemberLevelInSet($aPage['visible_for_levels']) || preg_match('/\b(?:none|noindex)\b/i', _t($aPage['meta_robots'])))
            return '';

        $sLink = $oModule->serviceGetLink($aEntry[$aFields['FIELD_ID']]);
        if(!is_string($sLink) || !str_starts_with($sLink, BX_DOL_URL_ROOT))
            return '';

        return bx_api_get_relative_url($sLink);
    }

    /** Timeline stores a snapshot. The entry and its profile may have changed since then. */
    protected function _isPublicSource($oModule, $aEntry, $aFields)
    {
        $sPrivacy = $aFields['FIELD_ALLOW_VIEW_TO'] ?? '';
        if(!$sPrivacy || (string)($aEntry[$sPrivacy] ?? '') !== BX_DOL_PG_ALL)
            return false;

        if(!$oModule->isEntryActive($aEntry))
            return false;

        if($oModule instanceof BxBaseModProfileModule) {
            $oProfile = BxDolProfile::getInstanceByContentAndType($aEntry[$aFields['FIELD_ID']], $oModule->getName());
            if(!$oProfile || !$oProfile->isActive())
                return false;
        }

        if(!empty($aFields['FIELD_CF'])) {
            $oFilter = BxDolContentFilter::getInstance();
            $sField = $aFields['FIELD_CF'];
            if($oFilter->isEnabled() && (!isset($aEntry[$sField]) || !$oFilter->isAllowed($aEntry[$sField])))
                return false;
        }

        return true;
    }

    protected function _getPageMetaType()
    {
        return 'article';
    }

    /**
     * An entry's cover, else its first attached photo; a post's first photo.
     */
    protected function _getPageMetaImage()
    {
        if(($aEvent = $this->_getMetaEvent()) === false)
            return '';

        $CNF = &$this->_oModule->_oConfig->CNF;

        $aImage = false;
        if(($aContent = $this->_getMetaContent()) !== false) {
            list($oModule, $aContentInfo) = $aContent;
            $aImage = $oModule->getEntryImageData($aContentInfo);
            if(!$aImage && $oModule instanceof BxBaseModTextModule)
                $aImage = $oModule->getEntryAttachedImageData($aContentInfo);
        }
        else {
            list($sType, $sAction, $iObjectId) = $this->_getMetaSource($aEvent);
            if(!$this->_oModule->_oConfig->isSystem($sType, $sAction) && ($aPhotos = $this->_oModule->_oDb->getMedia($CNF['FIELD_PHOTO'], $iObjectId)))
                $aImage = ['id' => reset($aPhotos), 'transcoder' => $this->_oModule->_oConfig->getObject('transcoder_photos_big')];
        }

        $sUrl = $aImage ? $this->_getMetaImage($aImage) : '';
        // The card's thumbnail URL may expire. Transcode its locally stored image instead.
        if(!$sUrl && !empty($aEvent['link_preview_image']) && $this->getPreviewLink($aEvent)) {
            $sUrl = $this->_getMetaImage([
                'id' => $aEvent['link_preview_image'],
                'transcoder' => $this->_oModule->_oConfig->getObject('transcoder_photos_big')
            ]);
        }

        return $sUrl ?: parent::_getPageMetaImage();
    }

    public function getCode()
    {
        if(empty($this->_aItemData) || !is_array($this->_aItemData))
            $this->_oTemplate->displayPageNotFound();

        if($this->_aItemData['code'] != 0) {
            switch($this->_aItemData['code']) {
                case 1:
                    $this->_oTemplate->displayPageNotFound();
                    break;

                case 2: 
                    $this->_oTemplate->displayAccessDenied($this->_aItemData['content']);
                    break;

                default:
                    $this->_oTemplate->displayMsg($this->_aItemData['content']);
            }
        }

        $sPageUrl = 'page.php?i=' . $this->_aObject['uri'] . '&id=' . $this->_iItemId;
        if(!empty($this->_aItemData['event']['content']['url']))
            $sPageUrl = $this->_aItemData['event']['content']['url'];

        BxDolTemplate::getInstance()->setPageUrl($sPageUrl);

        return parent::getCode();
    }
}

/** @} */
