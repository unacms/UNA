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

/**
 * Create/Edit entry form
 */
class BxPodcastsFormEntry extends BxBaseModTextFormEntry
{
    public function __construct($aInfo, $oTemplate = false)
    {
        $this->MODULE = 'bx_podcasts';
        parent::__construct($aInfo, $oTemplate);

        $CNF = &$this->_oModule->_oConfig->CNF;

        if (isset($CNF['FIELD_PHOTO']) && isset($this->aInputs[$CNF['FIELD_PHOTO']]))
            $this->aInputs[$CNF['FIELD_PHOTO']]['init_reordering'] = true;

        if (isset($this->aInputs[$CNF['FIELD_SOURCE']]))
            $this->aInputs[$CNF['FIELD_SOURCE']]['values'] = [
                BxPodcastsConfig::SOURCE_MANUAL => _t('_bx_podcasts_form_entry_input_source_manual'),
                BxPodcastsConfig::SOURCE_EXTERNAL => _t('_bx_podcasts_form_entry_input_source_external'),
            ];
    }

    public function getCode($bDynamicMode = false)
    {
        $sResult = parent::getCode($bDynamicMode);

        $CNF = &$this->_oModule->_oConfig->CNF;
        if (!isset($this->aInputs[$CNF['FIELD_SOURCE']]))
            return $sResult;

        // the rows that depend on how the episodes are added: the uploaders or the feed's URL
        $sInclude = $this->_oModule->_oTemplate->addJs(['entry_form.js'], $bDynamicMode);
        $sResult .= ($bDynamicMode ? $sInclude : '') . $this->_oModule->_oTemplate->getJsCode('entry_form', [
            'sFormId' => $this->getId(),
            'sSourceName' => $CNF['FIELD_SOURCE'],
            'aRows' => [
                BxPodcastsConfig::SOURCE_MANUAL => $CNF['FIELD_PHOTO'],
                BxPodcastsConfig::SOURCE_EXTERNAL => [$CNF['FIELD_EXTERNAL_URL'], $CNF['FIELD_EPISODES_LIMIT']],
            ],
        ]);

        return $sResult;
    }

    public function initChecker ($aValues = [], $aSpecificValues = [])
    {
        parent::initChecker($aValues, $aSpecificValues);

        if (!$this->isSubmitted() || !$this->isValid() || !$this->_isExternalSource())
            return;

        $CNF = &$this->_oModule->_oConfig->CNF;

        $sUrl = trim((string)$this->getCleanValue($CNF['FIELD_EXTERNAL_URL']));
        if ($sUrl === '') {
            $this->_setInputError($CNF['FIELD_EXTERNAL_URL'], '_bx_podcasts_form_entry_input_external_url_err_empty');
            return;
        }

        // how many of the newest episodes of the feed the podcast takes: a number, 0 when it takes all of
        // them; a form that was given none (a podcast made through the API) is not refused
        $sLimit = trim((string)$this->getCleanValueByPass($CNF['FIELD_EPISODES_LIMIT'], 'Xss'));
        if ($sLimit !== '' && (!ctype_digit($sLimit) || (int)$sLimit > BxPodcastsConfig::EPISODES_LIMIT_MAX)) {
            $this->_setInputError($CNF['FIELD_EPISODES_LIMIT'], '_bx_podcasts_form_entry_input_episodes_limit_err');
            return;
        }

        // the episodes are read from the feed later, but a URL that is not a feed is refused here
        if ($this->_oModule->getImporter()->fetchFeed($sUrl) === false)
            $this->_setInputError($this->_oModule->_oConfig->CNF['FIELD_EXTERNAL_URL'], '_bx_podcasts_form_entry_input_external_url_err');
    }

    public function insert ($aValsToAdd = [], $isIgnore = false)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        // a podcast of a feed is not shown to the viewers until its episodes are imported
        if ($this->_isExternalSource())
            $aValsToAdd[$CNF['FIELD_STATUS']] = BxPodcastsConfig::STATUS_AWAITING;

        // a form that was given no number takes the default, not 0 that would import the whole feed
        if (isset($this->aInputs[$CNF['FIELD_EPISODES_LIMIT']]))
            $aValsToAdd[$CNF['FIELD_EPISODES_LIMIT']] = $this->_getEpisodesLimit();

        $iContentId = parent::insert($aValsToAdd, $isIgnore);

        // the feed of a new podcast is imported by a background job, the new episodes are added by the cron job
        if ($iContentId && $this->_isExternalSource())
            $this->_oModule->queueImport($iContentId);

        return $iContentId;
    }

    public function update ($iContentId, $aValsToAdd = [], &$aTrackTextFieldsChanges = null)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $aContentInfo = $this->_oModule->_oDb->getContentInfoById($iContentId);
        $sStatus = $aContentInfo ? (string)$aContentInfo[$CNF['FIELD_STATUS']] : '';

        $bUrlChanged = false;

        if ($this->_isExternalSource()) {
            // a podcast that gets another feed waits for its episodes again
            $sUrlOld = $aContentInfo ? (string)$aContentInfo[$CNF['FIELD_EXTERNAL_URL']] : '';
            if ($sUrlOld !== trim((string)$this->getCleanValue($CNF['FIELD_EXTERNAL_URL']))) {
                $aValsToAdd[$CNF['FIELD_STATUS']] = BxPodcastsConfig::STATUS_AWAITING;
                $bUrlChanged = true;
            }
        }
        else if (in_array($sStatus, [BxPodcastsConfig::STATUS_AWAITING, BxPodcastsConfig::STATUS_FAILED], true))
            // the episodes are added here now, nothing is waited for
            $aValsToAdd[$CNF['FIELD_STATUS']] = BxPodcastsConfig::STATUS_ACTIVE;

        // a form that was given no number (a podcast changed through the API) keeps the one the podcast has
        if (isset($this->aInputs[$CNF['FIELD_EPISODES_LIMIT']]))
            $aValsToAdd[$CNF['FIELD_EPISODES_LIMIT']] = $this->_getEpisodesLimit($aContentInfo);

        $mixedResult = parent::update($iContentId, $aValsToAdd, $aTrackTextFieldsChanges);

        // another feed is imported by a background job, the episodes a feed gets later are added by the cron job
        if ($bUrlChanged && $mixedResult !== false)
            $this->_oModule->queueImport($iContentId);

        return $mixedResult;
    }

    protected function _isExternalSource()
    {
        return $this->getCleanValue($this->_oModule->_oConfig->CNF['FIELD_SOURCE']) === BxPodcastsConfig::SOURCE_EXTERNAL;
    }

    /**
     * How many of the newest episodes of its feed a podcast takes: the number the form was given, 0 when
     * it takes all of them. A form that was given none takes what the podcast has, the default when it
     * is a new one.
     * @param array $aContentInfo the podcast, when the form edits one
     * @return int
     */
    protected function _getEpisodesLimit($aContentInfo = [])
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $sLimit = trim((string)$this->getCleanValueByPass($CNF['FIELD_EPISODES_LIMIT'], 'Xss'));
        if (ctype_digit($sLimit))
            return min((int)$sLimit, BxPodcastsConfig::EPISODES_LIMIT_MAX);

        return isset($aContentInfo[$CNF['FIELD_EPISODES_LIMIT']]) ? (int)$aContentInfo[$CNF['FIELD_EPISODES_LIMIT']] : BxPodcastsConfig::EPISODES_LIMIT_DEFAULT;
    }

    protected function _setInputError($sName, $sKey)
    {
        $this->aInputs[$sName]['error'] = _t($sKey);
        $this->setValid(false);
    }

    public function processFiles ($sFieldFile, $iContentId = 0, $isAssociateWithContent = false)
    {
        return parent::_processFilesInAlbumsAndStories($sFieldFile, $iContentId, $isAssociateWithContent);
    }
    
    protected function _associalFileWithContent($oStorage, $iFileId, $iProfileId, $iContentId, $sPictureField = '')
    {
        parent::_associalFileWithContent($oStorage, $iFileId, $iProfileId, $iContentId, $sPictureField);

        $CNF = &$this->_oModule->_oConfig->CNF;

        $aFile = $oStorage->getFile($iFileId);
        $sMimeType = $aFile ? (string)$aFile['mime_type'] : '';

        // only a picture has EXIF and a size to crop; an episode's audio or video has none
        $aInfo = ['size' => '', 'exif' => ''];
        $aExif = [];
        if (0 === strncmp($sMimeType, 'image/', 6)) {
            $oTranscoder = BxDolTranscoderImage::getObjectInstance($CNF['OBJECT_IMAGES_TRANSCODER_BIG']);
            $aInfo = bx_get_image_exif_and_size($oStorage, $oTranscoder, $iFileId);
            $aExif = unserialize($aInfo['exif']);
        }

        if (false === $this->_oModule->_oDb->associateFileWithContent ($iContentId, $iFileId, $iProfileId, $this->getCleanValue('title-' . $iFileId), $aInfo['size'], $aInfo['exif'], (string)$this->getCleanValue('text-' . $iFileId)))
            return;

        // an episode's copies are made by the cron: queue them now, as the site's pages do when they first show one
        $this->_oModule->queueMediaTranscoders($iFileId, $sMimeType);

        $aMediaInfo = $this->_oModule->_oDb->getMediaInfoSimpleByFileId($iFileId);
        $aContentInfo = $this->_oModule->_oDb->getContentInfoById($iContentId);

        if ($aMediaInfo && !empty($CNF['OBJECT_METATAGS_MEDIA'])) {            
            $oMetatags = BxDolMetatags::getObjectInstance($CNF['OBJECT_METATAGS_MEDIA']);
            if ($oMetatags->keywordsIsEnabled())
                $oMetatags->keywordsAdd($aMediaInfo['id'], $aMediaInfo['title']);
        }
		if ($aMediaInfo && isset($aExif['Make']) && !empty($CNF['OBJECT_METATAGS_MEDIA_CAMERA'])) {
		    $oMetatags = BxDolMetatags::getObjectInstance($CNF['OBJECT_METATAGS_MEDIA_CAMERA']);
            if ($oMetatags->keywordsIsEnabled()){
		        $oMetatags->keywordsAddOne($aMediaInfo['id'], $oMetatags->keywordsCameraModel($aExif));
			}
        }
        /**
         * @hooks
         * @hookdef hook-bx_podcasts-media_added 'bx_podcasts', 'media_added' - hook on new media added in podcast
         * - $unit_name - equals `bx_podcasts`
         * - $action - equals `media_added` 
         * - $object_id - podcast_id
         * - $sender_id - author's profile_id
         * - $extra_params - array of additional params with the following array keys:
         *      - `object_author_id` - [int] confirmation type can be none/phone/email/email_and_phone/email_or_phone
         *      - `subobject_id` - [int] id for added media
         *      - `media_id` - [int] id for added media
         *      - `media_info` - [array] media info
         * @hook @ref hook-bx_podcasts-media_added
         */
        bx_alert($this->_oModule->getName(), 'media_added', $iContentId, $iProfileId, array(
            'object_author_id' => $aContentInfo[$CNF['FIELD_AUTHOR']],

            'subobject_id' => $aMediaInfo['id'],

            'media_id' => $aMediaInfo['id'], 
            'media_info' => $aMediaInfo,
        ));

        bx_alert($this->_oModule->getName() . '_media', 'added', $aMediaInfo['id'], $iProfileId, array(
            'object_id' => $iContentId, 
            'object_author_id' => $aContentInfo[$CNF['FIELD_AUTHOR']], 

            'media_info' => $aMediaInfo
        ));
    }

    function delete ($iContentId, $aContentInfo = array())
    {
        if (!($bRet = parent::delete ($iContentId, $aContentInfo)))
            return $bRet;

        if (!($aMediaList = $this->_oModule->_oDb->getMediaListByContentId($iContentId)))
            return $bRet;

        foreach ($aMediaList as $aMediaInfo)
            $this->_oModule->serviceDeleteFileAssociations($aMediaInfo['file_id']);
        
        return $bRet;
    }
}

/** @} */
