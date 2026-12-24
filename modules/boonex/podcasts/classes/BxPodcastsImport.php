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
 * The episodes of an external RSS feed: the feed is read, the newest items a podcast does not have yet
 * are downloaded into the module's storage and associated with the podcast, their guid remembered as
 * the episode's external id so that the next run does not add it again.
 */
class BxPodcastsImport
{
    const FEED_TIMEOUT = 30; // seconds to wait for the feed itself
    const DOWNLOAD_ATTEMPTS = 2; // how many times a file of a feed is downloaded when its transfer was cut
    const DOWNLOAD_RETRY_MAX_TIME = 30; // seconds: only a transfer that failed this fast is tried again, a hung one is not
    const PROBE_TIMEOUT = 20; // seconds to wait for the first bytes of a file that was not downloaded
    const EXTERNAL_ID_LENGTH = 255;

    protected $_oModule;

    public function __construct($oModule)
    {
        $this->_oModule = $oModule;
    }

    /**
     * Reads a feed and returns what it holds.
     * @param string $sUrl the feed's URL
     * @return array|false ['title', 'description', 'image', 'items' => [['external_id', 'title', 'text', 'url', 'type', 'published', 'season', 'episode'], ...]], or false when the URL is not a feed this site may read
     */
    public function fetchFeed($sUrl)
    {
        $sUrl = trim((string)$sUrl);
        if ($sUrl === '' || !bx_remote_url_is_allowed($sUrl))
            return false;

        $sHttpCode = 0;
        $sXml = bx_file_get_contents($sUrl, [], 'get', [], $sHttpCode, [], self::FEED_TIMEOUT);
        if (!is_string($sXml) || $sXml === '' || (int)$sHttpCode < 200 || (int)$sHttpCode >= 300)
            return false;

        return $this->parseFeed($sXml);
    }

    /**
     * Parses an RSS 2.0 feed.
     * @param string $sXml the feed's XML
     * @return array|false the feed as fetchFeed() returns it, or false when the XML is not an RSS feed
     */
    public function parseFeed($sXml)
    {
        $oXml = @simplexml_load_string($sXml, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
        if (!$oXml || !isset($oXml->channel))
            return false;

        $oChannel = $oXml->channel;
        $sItunes = $this->_getItunesNs($oXml);

        $sImage = '';
        if ($sItunes !== '') {
            $oItunes = $oChannel->children($sItunes);
            if (isset($oItunes->image))
                $sImage = trim((string)$oItunes->image->attributes()->href);
        }

        if ($sImage === '' && isset($oChannel->image->url))
            $sImage = trim((string)$oChannel->image->url);

        $iNow = time();

        $aItems = [];
        foreach ($oChannel->item as $oItem) {
            $aItem = $this->_parseItem($oItem, $sItunes, $iNow);
            if ($aItem)
                $aItems[] = $aItem;
        }

        return [
            'title' => isset($oChannel->title) ? trim((string)$oChannel->title) : '',
            'description' => isset($oChannel->description) ? trim((string)$oChannel->description) : '',
            'image' => $sImage,
            'items' => $aItems,
        ];
    }

    /**
     * Adds the episodes of a podcast's feed it does not have yet: the newest ones of the feed, as many
     * as the podcast takes. An episode that is older than them is never added, so that a feed of
     * hundreds of episodes is not downloaded whole and the runs after the first one add only what
     * the feed got in the meantime.
     * @param int $iContentId the podcast
     * @return int how many episodes were added
     */
    public function import($iContentId)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $iContentId = (int)$iContentId;
        $aContentInfo = $this->_oModule->_oDb->getContentInfoById($iContentId);
        if (empty($aContentInfo) || empty($aContentInfo['external_url']))
            return 0;

        $aFeed = $this->fetchFeed($aContentInfo['external_url']);
        if ($aFeed === false) {
            bx_log('bx_podcasts_import', 'Podcast ' . $iContentId . ': cannot read ' . $aContentInfo['external_url'], BX_LOG_ERR);
            $this->_setStatus($iContentId, $aContentInfo, BxPodcastsConfig::STATUS_FAILED);
            return 0;
        }

        $iProfileId = (int)$aContentInfo[$CNF['FIELD_AUTHOR']];

        $this->_importImage($iContentId, $aContentInfo, $aFeed['image']);
        $this->_importDescription($iContentId, $aContentInfo, $aFeed['description']);

        $oStorage = BxDolStorage::getObjectInstance($CNF['OBJECT_STORAGE']);
        if (!$oStorage)
            return 0;

        $aItems = $this->selectEpisodes($aFeed['items'], $this->_oModule->_oDb->getImportedExternalIds($iContentId), $this->_getEpisodesLimit($aContentInfo));

        $iAdded = $iFailed = 0;
        foreach ($aItems as $aItem) {
            $iFileId = $this->_storeFile($oStorage, $aItem['url'], $aItem['type'], $iProfileId, $iContentId, $aItem['title']);
            if (!$iFileId) {
                $iFailed++;
                continue;
            }

            if (!$this->_oModule->_oDb->associateExternalFileWithContent($iContentId, $iFileId, $iProfileId, $aItem['title'], $aItem['external_id'], $aItem['published'], $aItem['season'], $aItem['episode'], $aItem['text'])) {
                $oStorage->deleteFile($iFileId, $iProfileId);
                bx_log('bx_podcasts_import', 'Podcast ' . $iContentId . ': cannot add the episode ' . $aItem['external_id'], BX_LOG_ERR);
                $iFailed++;
                continue;
            }

            $this->_oModule->queueMediaTranscoders($iFileId);
            $this->_onEpisodeAdded($iContentId, $iFileId, $aContentInfo);

            $iAdded++;
        }

        if ($iFailed)
            bx_log('bx_podcasts_import', 'Podcast ' . $iContentId . ': ' . $iFailed . ' of ' . count($aItems) . ' episode(s) were not added', BX_LOG_WARN);

        // the podcast is shown to the viewers once the episodes it takes are imported; a podcast whose
        // episodes could not be stored is not published as an empty one
        $sStatus = BxPodcastsConfig::STATUS_ACTIVE;
        if (!$iAdded && $iFailed)
            $sStatus = BxPodcastsConfig::STATUS_FAILED;

        $this->_setStatus($iContentId, $aContentInfo, $sStatus);

        return $iAdded;
    }

    /**
     * The episodes of a feed a podcast does not have yet, the newest first whatever order the feed lists
     * them in: the newest $iLimit ones of the feed, the older ones are not taken. An episode the
     * podcast has is not one of them, so a run adds only what the feed got since the last one.
     * @param array $aItems the feed's items, as parseFeed() returns them
     * @param array $aImportedIds the external ids of the episodes the podcast has
     * @param int $iLimit how many of the newest episodes the podcast takes, 0 takes all of them
     * @return array the items to add
     */
    public function selectEpisodes($aItems, $aImportedIds, $iLimit = 0)
    {
        $aImportedIds = (array)$aImportedIds;

        $aSorted = [];
        foreach (array_values((array)$aItems) as $i => $aItem) {
            if (!is_array($aItem) || !isset($aItem['external_id']))
                continue;

            $aItem['_feed_order'] = $i;
            $aSorted[] = $aItem;
        }

        // the newest first; when the dates are the same the feed's own order tells which is newer
        usort($aSorted, function($a, $b) {
            $iA = (int)($a['published'] ?? 0);
            $iB = (int)($b['published'] ?? 0);
            if ($iA !== $iB)
                return $iA > $iB ? -1 : 1;

            return $a['_feed_order'] < $b['_feed_order'] ? -1 : 1;
        });

        if ((int)$iLimit > 0)
            $aSorted = array_slice($aSorted, 0, (int)$iLimit);

        $aTaken = [];
        $aResult = [];
        foreach ($aSorted as $aItem) {
            unset($aItem['_feed_order']);

            // an episode the podcast has, and a second item of the feed with the id of one that is taken
            if (in_array($aItem['external_id'], $aImportedIds, true) || in_array($aItem['external_id'], $aTaken, true))
                continue;

            $aTaken[] = $aItem['external_id'];
            $aResult[] = $aItem;
        }

        return $aResult;
    }

    /**
     * How many of the newest episodes of its feed a podcast takes: the number it was given, 0 when it
     * takes all of them, the default when it has none.
     */
    protected function _getEpisodesLimit($aContentInfo)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        if (!isset($aContentInfo[$CNF['FIELD_EPISODES_LIMIT']]))
            return BxPodcastsConfig::EPISODES_LIMIT_DEFAULT;

        $iLimit = max(0, (int)$aContentInfo[$CNF['FIELD_EPISODES_LIMIT']]);

        return $iLimit > 0 ? min($iLimit, BxPodcastsConfig::EPISODES_LIMIT_MAX) : 0;
    }

    protected function _parseItem($oItem, $sItunes, $iNow = 0)
    {
        if (!isset($oItem->enclosure))
            return false;

        $sUrl = trim((string)$oItem->enclosure->attributes()->url);
        if ($sUrl === '')
            return false;

        $sType = trim((string)$oItem->enclosure->attributes()->type);

        // a feed identifies an item by its guid; an enclosure without one is identified by its URL
        $sGuid = isset($oItem->guid) ? trim((string)$oItem->guid) : '';
        $sExternalId = $sGuid !== '' ? $sGuid : $sUrl;

        $iSeason = $iEpisode = 0;
        if ($sItunes !== '') {
            $oItunes = $oItem->children($sItunes);
            $iSeason = isset($oItunes->season) ? (int)$oItunes->season : 0;
            $iEpisode = isset($oItunes->episode) ? (int)$oItunes->episode : 0;
        }

        $iPublished = 0;
        if (isset($oItem->pubDate))
            $iPublished = (int)strtotime((string)$oItem->pubDate);

        return [
            'external_id' => get_mb_substr($sExternalId, 0, self::EXTERNAL_ID_LENGTH),
            'title' => isset($oItem->title) ? trim((string)$oItem->title) : '',
            'text' => $this->_getItemText($oItem, $sItunes),
            'url' => $sUrl,
            'type' => $sType,
            'published' => $iPublished > 0 ? $iPublished : ($iNow > 0 ? $iNow : time()),
            'season' => $iSeason,
            'episode' => $iEpisode,
        ];
    }

    /**
     * Downloads a file of a feed into the module's storage, as a file uploaded with the form is stored.
     * @return int|false the file's id, or false when the file is not one this site may store
     */
    protected function _storeFile($oStorage, $sUrl, $sType, $iProfileId, $iContentId, $sTitle = '')
    {
        if (!bx_remote_url_is_allowed($sUrl)) {
            bx_log('bx_podcasts_import', 'Cannot store ' . $sUrl . ': this site may not read the URL', BX_LOG_ERR);
            return false;
        }

        $sExt = $this->_getExt($sUrl, $sType);
        if ($sExt === '') {
            bx_log('bx_podcasts_import', 'Cannot store ' . $sUrl . ': the type of the file is not one this site stores (' . $sType . ')', BX_LOG_ERR);
            return false;
        }

        $sTmpFile = $this->_getTmpFileName($sUrl, $sTitle, $sExt);
        if ($sTmpFile === false) {
            bx_log('bx_podcasts_import', 'Cannot store ' . $sUrl . ': the temporary directory ' . BX_DIRECTORY_PATH_TMP . ' takes no new folder', BX_LOG_ERR);
            return false;
        }

        $sHttpCode = 0;
        $bSaved = false;
        $iSize = 0;
        $iSeconds = 0;

        // a transfer that was cut is tried again: the server may have dropped the connection
        for ($iAttempt = 1; $iAttempt <= self::DOWNLOAD_ATTEMPTS; $iAttempt++) {
            $iStarted = microtime(true);
            $sHttpCode = 0;
            $bSaved = true === bx_file_get_contents($sUrl, [], 'get', [], $sHttpCode, [], BX_DOL_FILE_TRANSFER_TIMEOUT, [], false, $sTmpFile);
            $iSize = $bSaved && file_exists($sTmpFile) ? (int)filesize($sTmpFile) : 0;
            $iSeconds = (int)round(microtime(true) - $iStarted);

            if ($bSaved && $iSize > 0 && (int)$sHttpCode >= 200 && (int)$sHttpCode < 300)
                break;

            // a transfer that hung is not tried again: it would keep the cron busy twice as long
            if ($iSeconds > self::DOWNLOAD_RETRY_MAX_TIME)
                break;
        }

        $bDownloaded = $bSaved && $iSize > 0 && (int)$sHttpCode >= 200 && (int)$sHttpCode < 300;

        $iFileId = false;
        if ($bDownloaded)
            $iFileId = $oStorage->storeFileFromPath($sTmpFile, false, $iProfileId, $iContentId);

        if (!$iFileId) {
            // the storage tells why it did not take the file: a wrong extension, a quota, a table that is not there
            $sReason = 'the storage did not take the file, error ' . (int)$oStorage->getErrorCode() . ' (' . $oStorage->getErrorString() . ')';
            $sDetails = '';

            if (!$bSaved)
                $sReason = 'the file was not downloaded';
            elseif ((int)$sHttpCode < 200 || (int)$sHttpCode >= 300)
                $sReason = 'the server did not send the file';
            elseif ($iSize <= 0)
                $sReason = 'the file is empty';

            if (!$bDownloaded) {
                // what the server sends when only the first bytes are asked for, and what the temporary directory allows
                $sProbeCode = 0;
                $sProbe = defined('CURLOPT_RANGE') ? bx_file_get_contents($sUrl, [], 'get', [], $sProbeCode, [], self::PROBE_TIMEOUT, [CURLOPT_RANGE => '0-1023']) : false;
                $iFree = @disk_free_space(dirname($sTmpFile));
                $sDetails = ' (the first 1024 bytes: http ' . (int)$sProbeCode . ', ' . (is_string($sProbe) ? strlen($sProbe) : 0) . ' bytes; tmp: '
                    . ($iFree === false ? 'unknown' : round($iFree / 1048576) . ' MB free') . ', ' . (is_writable($sTmpFile) ? 'writable' : 'not writable')
                    . '; php ' . PHP_VERSION . ', curl ' . (function_exists('curl_version') ? curl_version()['version'] : 'none') . ')';
            }

            bx_log('bx_podcasts_import', 'Cannot store ' . $sUrl . ' (http ' . (int)$sHttpCode . ', ' . $iSize . ' bytes, ' . $sExt . '): ' . $sReason . ', ' . $iSeconds . ' s' . $sDetails, BX_LOG_ERR);
        }

        if (!@unlink($sTmpFile)) {
            $aError = error_get_last();
            bx_log('bx_podcasts_import', 'Cannot remove the temporary file ' . $sTmpFile . (isset($aError['message']) ? ': ' . $aError['message'] : ''), BX_LOG_WARN);
        }
        @rmdir(dirname($sTmpFile));

        return $iFileId;
    }

    /**
     * The name a file of a feed is stored with: the name in its URL when it is a name, the episode's
     * title otherwise, with the extension the file is stored with.
     */
    protected function _getFileName($sUrl, $sTitle, $sExt)
    {
        $sBase = (string)pathinfo((string)parse_url($sUrl, PHP_URL_PATH), PATHINFO_BASENAME);

        if ($sBase === '' || get_mb_len($sBase) > 100 || !preg_match('/^[\p{L}\p{N}._-]+$/u', $sBase))
            $sBase = (string)$sTitle;

        $sBase = trim(preg_replace('/[^\p{L}\p{N}._-]+/u', '-', $sBase), '-._');
        if ($sBase === '')
            $sBase = 'episode';

        $sBase = get_mb_substr($sBase, 0, 100);

        $sCurrentExt = (string)pathinfo($sBase, PATHINFO_EXTENSION);
        if ($sCurrentExt !== '')
            $sBase = get_mb_substr($sBase, 0, get_mb_len($sBase) - get_mb_len($sCurrentExt) - 1);

        return $sBase . '.' . $sExt;
    }

    protected function _getTmpFileName($sUrl, $sTitle, $sExt)
    {
        $sDir = BX_DIRECTORY_PATH_TMP . 'bx_podcasts_import_' . uniqid();
        if (!@mkdir($sDir))
            return false;

        return $sDir . '/' . $this->_getFileName($sUrl, $sTitle, $sExt);
    }

    protected function _getExt($sUrl, $sType)
    {
        $sExt = strtolower((string)pathinfo((string)parse_url($sUrl, PHP_URL_PATH), PATHINFO_EXTENSION));
        if (preg_match('/^[a-z0-9]{2,5}$/', $sExt))
            return $sExt;

        $aMime2Ext = [
            'audio/mpeg' => 'mp3',
            'audio/mp3' => 'mp3',
            'audio/mp4' => 'm4a',
            'audio/x-m4a' => 'm4a',
            'audio/aac' => 'aac',
            'audio/ogg' => 'ogg',
            'audio/wav' => 'wav',
            'audio/x-wav' => 'wav',
            'audio/flac' => 'flac',
            'video/mp4' => 'mp4',
            'video/quicktime' => 'mov',
            'video/webm' => 'webm',
            'video/x-matroska' => 'mkv',
        ];

        $sType = strtolower(trim(explode(';', (string)$sType)[0]));

        return isset($aMime2Ext[$sType]) ? $aMime2Ext[$sType] : '';
    }

    /**
     * A podcast's cover: the feed's image, when the podcast has no picture of its own yet.
     */
    protected function _importImage($iContentId, $aContentInfo, $sUrl)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        if (empty($sUrl) || !empty($aContentInfo[$CNF['FIELD_THUMB']]))
            return;

        $oStorage = BxDolStorage::getObjectInstance($CNF['OBJECT_STORAGE']);
        if (!$oStorage)
            return;

        $iFileId = $this->_storeFile($oStorage, $sUrl, '', (int)$aContentInfo[$CNF['FIELD_AUTHOR']], $iContentId, 'cover');
        if (!$iFileId)
            return;

        $this->_oModule->_oDb->updateContentThumb($iContentId, $iFileId);
    }

    /**
     * What adding an episode with the form does after the file is associated: its keywords and the alerts.
     */
    protected function _onEpisodeAdded($iContentId, $iFileId, $aContentInfo)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $aMediaInfo = $this->_oModule->_oDb->getMediaInfoSimpleByFileId($iFileId);
        if (!$aMediaInfo)
            return;

        if (!empty($CNF['OBJECT_METATAGS_MEDIA'])) {
            $oMetatags = BxDolMetatags::getObjectInstance($CNF['OBJECT_METATAGS_MEDIA']);
            if ($oMetatags && $oMetatags->keywordsIsEnabled())
                $oMetatags->keywordsAdd($aMediaInfo['id'], $aMediaInfo['title']);
        }

        $iProfileId = (int)$aContentInfo[$CNF['FIELD_AUTHOR']];

        bx_alert($this->_oModule->getName(), 'media_added', $iContentId, $iProfileId, [
            'object_author_id' => $aContentInfo[$CNF['FIELD_AUTHOR']],
            'subobject_id' => $aMediaInfo['id'],
            'media_id' => $aMediaInfo['id'],
            'media_info' => $aMediaInfo,
        ]);

        bx_alert($this->_oModule->getName() . '_media', 'added', $aMediaInfo['id'], $iProfileId, [
            'object_id' => $iContentId,
            'object_author_id' => $aContentInfo[$CNF['FIELD_AUTHOR']],
            'media_info' => $aMediaInfo,
        ]);
    }

    /**
     * An episode's description: the item's own one, its iTunes summary when it has none.
     */
    protected function _getItemText($oItem, $sItunes)
    {
        $sText = isset($oItem->description) ? (string)$oItem->description : '';

        if (trim($sText) === '' && $sItunes !== '') {
            $oItunes = $oItem->children($sItunes);
            if (isset($oItunes->summary))
                $sText = (string)$oItunes->summary;
        }

        return $this->_getPlainText($sText);
    }

    /**
     * The text a feed's description holds, without its markup.
     */
    protected function _getPlainText($sText)
    {
        $sText = (string)$sText;
        if ($sText === '')
            return '';

        $sText = preg_replace('/<br\s*\/?>/i', "\n", $sText);
        $sText = preg_replace('/<\/(p|div|li|ul|ol|h[1-6]|blockquote|tr)>/i', "\n", $sText);
        $sText = strip_tags($sText);
        $sText = html_entity_decode($sText, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $sText = str_replace(["\r\n", "\r"], "\n", $sText);
        $sText = preg_replace('/[ \t]+/', ' ', $sText);
        $sText = preg_replace('/ *\n */', "\n", $sText);
        $sText = preg_replace('/\n{3,}/', "\n\n", $sText);

        return trim($sText);
    }

    /**
     * A podcast's description: the feed's own one, when the podcast has none.
     */
    protected function _importDescription($iContentId, $aContentInfo, $sDescription)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        if (trim((string)$sDescription) === '' || trim(strip_tags((string)$aContentInfo[$CNF['FIELD_TEXT']])) !== '')
            return;

        $this->_oModule->_oDb->updateContentText($iContentId, bx_process_input($sDescription, BX_DATA_HTML));
    }

    /**
     * The status of a podcast that is waiting for its episodes: a podcast that is published or hidden keeps its own.
     */
    protected function _setStatus($iContentId, $aContentInfo, $sStatus)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        $sCurrent = isset($aContentInfo[$CNF['FIELD_STATUS']]) ? $aContentInfo[$CNF['FIELD_STATUS']] : '';
        if (!in_array($sCurrent, [BxPodcastsConfig::STATUS_AWAITING, BxPodcastsConfig::STATUS_FAILED], true) || $sCurrent === $sStatus)
            return;

        $this->_oModule->_oDb->updateContentStatus($iContentId, $sStatus);
    }

    protected function _getItunesNs($oXml)
    {
        foreach ($oXml->getDocNamespaces() as $sNs)
            if (false !== strpos($sNs, 'itunes'))
                return $sNs;

        return '';
    }
}

/** @} */
