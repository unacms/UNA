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

/**
 * 'Item' menu.
 */
class BxTimelineMenuItemShare extends BxTemplMenu
{
    protected $_sModule;
    protected $_oModule;

    protected $_iEvent;
    protected $_aEvent;
    protected $_bCanRepost;

    public function __construct($aObject, $oTemplate = false)
    {
        $this->_sModule = 'bx_timeline';
        $this->_oModule = BxDolModule::getInstance($this->_sModule);

        parent::__construct($aObject, $this->_oModule->_oTemplate);

        $iContentId = 0;
        if(bx_get('content_id') !== false)
            $iContentId = bx_process_input(bx_get('content_id'), BX_DATA_INT);

        if(!empty($iContentId)) {
            $aBrowseParams = array('name' => '', 'view' => '', 'type' => '');
            foreach($aBrowseParams as $sKey => $sValue)
                if(bx_get($sKey) !== false)
                    $aBrowseParams[$sKey] = $this->_oModule->_oConfig->prepareParam($sKey);

            $this->setEventById($iContentId, $aBrowseParams);
        }
    }

    public function setEventById($iEventId, $aBrowseParams = array())
    {
        $this->_iEvent = $iEventId;
        $this->_bCanRepost = null;
        $this->_aEvent = $this->_oModule->_oDb->getEvents(['browse' => 'id', 'value' => $this->_iEvent]);
        if(!$this->_oModule->canViewEvent($this->_aEvent)) {
            $this->_aEvent = [];
            foreach(['content_id', 'content_url', 'content_url_encoded', 'repost_onclick', 'repost_with_onclick', 'repost_to_onclick', 'et_send'] as $sMarker)
                $this->removeMarker($sMarker);
            return;
        }

        $this->_setBrowseParams($aBrowseParams);

        $sRepostOnclick = $sRepostWithOnclick = $sRepostToOnclick = '';
        $sType = $this->_aEvent['type'];
        $sAction = $this->_aEvent['action'];
        $bSystem = $this->_oModule->_oConfig->isSystem($sType, $sAction);

        /**
         * In API mode a system event's url is taken from the feed, which already
         * got the event's data from the content module.
         */
        $sUrl = $bSystem && $this->_bIsApi ? $this->_oModule->_oTemplate->getItemUrlCached($this->_iEvent) : false;
        if($sUrl !== false)
            $this->_aEvent['url'] = $sUrl;
        else {
            $this->_aEvent['url'] = $this->_oModule->_oConfig->getItemViewUrl($this->_aEvent);
            if($bSystem) {
                $aResult = $this->_oModule->_oConfig->getSystemData($this->_aEvent);
                if(!empty($aResult['url']))
                    $this->_aEvent['url'] = $aResult['url'];
            }
        }

        //--- Repost and 'Repost To' items, API menus have no onclick handlers
        if(!$this->_bIsApi) {
            $iOwnerId = $this->_oModule->getUserId(); //--- in whose timeline the content will be reposted
            $iObjectId = $bSystem ? $this->_aEvent['object_id'] : $this->_aEvent['id'];
            $sRepostOnclick = $this->_oModule->serviceGetRepostJsClick($iOwnerId, $sType, $sAction, $iObjectId);
            $sRepostWithOnclick = $this->_oModule->serviceGetRepostWithJsClick($iOwnerId, $sType, $sAction, $iObjectId);
            $sRepostToOnclick = $this->_oModule->serviceGetRepostToJsClick($iOwnerId, $sType, $sAction, $iObjectId);
        }

        //--- Send item
        $sAetSend = urlencode(base64_encode(json_encode([
            'name' => 'bx_timeline_send',
            'params' => [
                'ViewLink' => $this->_aEvent['url']
            ]
        ])));

        if($this->_bIsApi && ($sRootUrl = bx_api_get_base_url()) !== false) {
            if(str_ends_with(BX_DOL_URL_ROOT, '/') && !str_ends_with($sRootUrl, '/'))
                $sRootUrl .= '/';

            $this->_aEvent['url'] = str_replace(BX_DOL_URL_ROOT, $sRootUrl, $this->_aEvent['url']);
        }

        $this->addMarkers([
            'content_id' => $this->_iEvent,
            'content_url' => $this->_aEvent['url'],
            'content_url_encoded' => rawurlencode($this->_aEvent['url']),

            'view_js_object' => $this->_oModule->_oConfig->getJsObjectView($aBrowseParams),

            'repost_onclick' => $sRepostOnclick,
            'repost_with_onclick' => $sRepostWithOnclick,
            'repost_to_onclick' => $sRepostToOnclick,

            'et_send' => $sAetSend
        ]);
    }

    public function getMenuItems ()
    {
        if(empty($this->_aEvent['url']))
            return [];

        $aItems = parent::getMenuItems();
        if(!$this->_bIsApi)
            return $aItems;

        $aItemsApi = [];
        foreach($aItems as $aItem) {
            switch($aItem['name']) {
                case 'item-repost':
                    $aItem['data'] = $this->_getRepostData();
                    break;

                case 'item-copy':
                case 'item-share-via':
                    if($aItem['name'] == 'item-share-via')
                        $aItem['name'] = 'item-share';
                    $aItem['link'] = $this->_aEvent['url'];
                    break;

                default:
                    continue 2;
            }

            $aItemsApi[] = $aItem;
        }

        return $aItemsApi;
    }

    protected function _getRepostData()
    {
        $iOwnerId = $this->_oModule->getUserId();
        $sType = $this->_aEvent['type'];
        $sAction = $this->_aEvent['action'];

        $sCommonPrefix = $this->_oModule->_oConfig->getPrefix('common_post');
        if(str_replace($sCommonPrefix, '', $sType) == BX_TIMELINE_PARSE_TYPE_REPOST) {
            $aRepostedData = unserialize($this->_aEvent['content'], ['allowed_classes' => false]);

            $sType = $aRepostedData['type'];
            $sAction = $aRepostedData['action'];
            $iObjectId = $aRepostedData['object_id'];
        }
        else
            $iObjectId = $this->_oModule->_oConfig->isSystem($sType, $sAction) ? $this->_aEvent['object_id'] : $this->_aEvent['id'];

        return [
            'author_id' => $iOwnerId,
            'owner_id' => $iOwnerId,
            'type' => $sType,
            'action' => $sAction,
            'object_id' => $iObjectId
        ];
    }

    protected function _setBrowseParams($aBrowseParams = array())
    {
        $aMarkers = array();
        foreach($aBrowseParams as $sKey => $mixedValue)
            if(!is_array($aMarkers))
                $aMarkers[$sKey] = $mixedValue;

        $this->addMarkers($aMarkers);
        $this->addMarkers(array(
            'js_object_view' => $this->_oModule->_oConfig->getJsObjectView($aBrowseParams)
        ));
    }

    protected function _isVisible ($a)
    {
        if(empty($this->_aEvent) || !parent::_isVisible($a))
            return false;

        switch($a['name']) {
            case 'item-repost':
            case 'item-repost-with':
            case 'item-repost-to':
                return $this->_bCanRepost ??= ($this->_oModule->isAllowedRepost($this->_aEvent) === true);

            case 'item-send':
                return $this->_oModule->isAllowedSend($this->_aEvent) === true;

            case 'item-share-via':
                if(!$this->_bIsApi && getParam('sys_a2a_enable') == 'on')
                    return !empty(getParam('sys_a2a_code'));

                $oSocial = BxDolMenu::getObjectInstance('sys_social_sharing');
                return $oSocial && $oSocial->isVisible();
        }

        return true;
    }
}

/** @} */
