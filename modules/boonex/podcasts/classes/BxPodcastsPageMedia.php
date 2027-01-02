<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Podcasts Podcasts
 * @ingroup     UnaModules
 *
 * @{
 */

bx_import('BxDolAcl');

/**
 * Entry create/edit pages
 */
class BxPodcastsPageMedia extends BxTemplPage
{
    protected $MODULE;
    protected $_oModule;
    protected $_aPodcastInfo = false;
    protected $_aMediaInfo = false;
    protected $_mixedContext = false;
    protected $_bPodcastActive = null;

    public function __construct($aObject, $oTemplate = false)
    {        
        parent::__construct($aObject, $oTemplate);
        $this->MODULE = 'bx_podcasts';
        $this->_oModule = BxDolModule::getInstance($this->MODULE);
        $CNF = &$this->_oModule->_oConfig->CNF;

        $iMediaId = bx_process_input(bx_get('id'), BX_DATA_INT);
        if ($iMediaId)
            $this->_aMediaInfo = $this->_oModule->_oDb->getMediaInfoById($iMediaId);

        if ($this->_aMediaInfo)
            $this->_aPodcastInfo = $this->_oModule->_oDb->getContentInfoById($this->_aMediaInfo['content_id']);

        if ($this->_aPodcastInfo) {
            $this->addMarkers(array_merge($this->_aPodcastInfo, $this->_aMediaInfo)); // every field can be used as marker
            $this->addMarkers(array(
                'title' => !empty($this->_aMediaInfo['title']) ? $this->_aMediaInfo['title'] : _t('_bx_podcasts_txt_media_title_alt', $this->_aPodcastInfo[$CNF['FIELD_TITLE']]),
            ));

            $sTitle = isset($this->_aPodcastInfo[$CNF['FIELD_TITLE']]) ? $this->_aPodcastInfo[$CNF['FIELD_TITLE']] : strmaxtextlen($this->_aPodcastInfo[$CNF['FIELD_TEXT']], 20, '...');
            $sUrl = bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=' . $CNF['URI_VIEW_ENTRY'] . '&id=' . $this->_aPodcastInfo[$CNF['FIELD_ID']]));

            // select view entry submenu
            $oMenuSubmenu = BxDolMenu::getObjectInstance('sys_site_submenu');
            if($oMenuSubmenu)
                $oMenuSubmenu->setObjectSubmenu($CNF['OBJECT_MENU_SUBMENU_VIEW_ENTRY'], array (
                    'title' => '',
                    'link' => '',
                    'icon' => '',
                ));
        }
    }

    public function isPodcastActive()
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        if($this->_bPodcastActive !== null)
            return $this->_bPodcastActive;

        $oPageEntry = BxDolPage::getObjectInstance($this->MODULE . '_view_entry');
        $oPageEntry->setContentId($this->_aPodcastInfo[$CNF['FIELD_ID']]);
        return ($this->_bPodcastActive = $oPageEntry->isPage());
    }

    protected function _getViewsRecordData()
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        if(empty($CNF['OBJECT_VIEWS_MEDIA']) || empty($this->_aMediaInfo['id']))
            return false;

        return BxDolView::getRecordData($CNF['OBJECT_VIEWS_MEDIA'], $this->_aMediaInfo['id']);
    }

    public function getCode ()
    {
        // check if content exists
        if (!$this->_aPodcastInfo || !$this->isPodcastActive() || !$this->_aMediaInfo) { // if entry is not found - display standard "404 page not found" page
            $this->_oTemplate->displayPageNotFound();
            exit;
        }

        // permissions check 
        if (CHECK_ACTION_RESULT_ALLOWED !== ($sMsg = $this->_oModule->checkAllowedView($this->_aPodcastInfo))) {
            $this->_oTemplate->displayAccessDenied($sMsg);
            exit;
        }
        $this->_oModule->checkAllowedView($this->_aPodcastInfo, true);

        // The view is recorded by the page once it shows (BxDolViewRecorder.js), not while it renders.
        $CNF = &$this->_oModule->_oConfig->CNF;
        $sViewRecord = !empty($CNF['OBJECT_VIEWS_MEDIA']) ? BxTemplView::getRecordCode($CNF['OBJECT_VIEWS_MEDIA'], $this->_aMediaInfo['id']) : '';

        // add content metatags
        if(!empty($CNF['OBJECT_METATAGS_MEDIA'])) {
            $oMetatags = BxDolMetatags::getObjectInstance($CNF['OBJECT_METATAGS_MEDIA']);
            if($oMetatags)
                $oMetatags->addPageMetaInfo($this->_aMediaInfo['id']);
        }

        return parent::getCode () . $sViewRecord;
    }

    /**
     * The checks of getCode, for the API page as well, which doesn't run getCode.
     */
    protected function _isAvailablePage ($a)
    {
        if(!$this->_aPodcastInfo || !$this->_aMediaInfo || !$this->isPodcastActive())
            return false;

        return parent::_isAvailablePage($a);
    }

    protected function _isVisiblePage ($a)
    {
        if(($mixedResult = $this->_oModule->checkAllowedView($this->_aPodcastInfo)) !== CHECK_ACTION_RESULT_ALLOWED)
            return $mixedResult;

        return parent::_isVisiblePage($a);
    }

    protected function _getPageMetaImage()
    {
        return $this->_getMetaImage($this->_getThumbForMetaObject()) ?: parent::_getPageMetaImage();
    }

    protected function _getThumbForMetaObject ()
    {
        $CNF = &$this->_oModule->_oConfig->CNF;        
        
        if(empty($this->_aMediaInfo['file_id']) || empty($CNF['OBJECT_TRANSCODER_COVER']))
            return false;

        return array('id' => $this->_aMediaInfo['file_id'], 'transcoder' => $CNF['OBJECT_TRANSCODER_COVER']);
    }
    
    protected function _addJsCss()
    {
        parent::_addJsCss();

        $this->_oModule->_oTemplate->addCss([
            BX_DIRECTORY_PATH_PLUGINS_PUBLIC . 'photo-swipe/|photoswipe.css',
            'media_gallery_actions.css',
        ]);

        $this->_oModule->_oTemplate->addJs([
            'history.js',
            'history.adapter.jquery.js',
            'photo-swipe/photoswipe.umd.min.js',
            'photo-swipe/photoswipe-lightbox.umd.min.js',
            'modules/base/text/js/|media_gallery_actions.js',
            'media_view.js',
        ]);
    }
}

/** @} */
