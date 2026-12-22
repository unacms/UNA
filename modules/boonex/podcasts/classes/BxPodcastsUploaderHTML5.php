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

class BxPodcastsUploaderHTML5 extends BxTemplUploaderHTML5
{
    protected $_oModule;

    public function __construct ($aObject, $sStorageObject, $sUniqId, $oTemplate)
    {
        parent::__construct($aObject, $sStorageObject, $sUniqId, $oTemplate);

        // The episodes are video and audio first: this uploader's own JS, with its drop area message.
        $this->_sJsTemplate = 'uploader_button_html5_js_episodes.html';
        $this->_oModule = BxDolModule::getInstance('bx_podcasts');
    }

    protected function getGhostTemplateVars($aFile, $iProfileId, $iContentId, $oStorage, $oImagesTranscoder)
    {
        $sTitle = $this->_oModule->_oDb->getFileTitle($aFile['id']);
        $a = array(
            'file_title' => $sTitle ? $sTitle : '',
            'file_text' => bx_process_output((string)$this->_oModule->_oDb->getFileText($aFile['id']))
        );
        $a['file_title_attr'] = bx_html_attribute($a['file_title']);
        return $a;
    }

    protected function isAdmin ($iContentId = 0)
    {
        return $this->_oModule->_isModerator (false);
    }
}

/** @} */
