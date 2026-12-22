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
 * The RSS feed of a podcast: RSS 2.0 with the iTunes tags and the enclosures podcast clients
 * need. The markup is in the module's templates (feed.xml, feed_item.xml); this class only
 * reads what they show.
 */
class BxPodcastsFeed
{
    /** The numbers of the type's Data List items; iTunes reads `episodic` or `serial` only. */
    const TYPE_EPISODIC = 1;
    const TYPE_SERIAL = 2;

    protected $_oModule;
    protected $_oConfig;
    protected $_oDb;
    protected $_oTemplate;

    public function __construct($oModule)
    {
        $this->_oModule = $oModule;
        $this->_oConfig = $oModule->_oConfig;
        $this->_oDb = $oModule->_oDb;
        $this->_oTemplate = $oModule->_oTemplate;
    }

    /**
     * The feed of a podcast, or false when there is none to show: only a public and active
     * podcast is a feed, and only its published episodes whose file anyone may fetch.
     * @return string|false
     */
    public function getFeed($iContentId)
    {
        $CNF = &$this->_oConfig->CNF;

        $aContent = $this->_oDb->getContentInfoById((int)$iContentId);
        if (!$aContent)
            return false;

        if ((int)$aContent[$CNF['FIELD_ALLOW_VIEW_TO']] !== (int)BX_DOL_PG_ALL)
            return false;
        if ($aContent[$CNF['FIELD_STATUS']] !== 'active' || $aContent[$CNF['FIELD_STATUS_ADMIN']] !== 'active')
            return false;

        $iLimit = (int)getParam($CNF['PARAM_NUM_RSS']);
        if ($iLimit <= 0)
            $iLimit = 20;

        $iLast = (int)$aContent[$CNF['FIELD_ADDED']];
        $sItems = '';
        foreach ($this->_oDb->getFeedMedia((int)$iContentId, $iLimit) as $aRow) {
            $aItem = $this->_item($aRow);
            if ($aItem === false)
                continue;

            $sItems .= $this->_oTemplate->parseHtmlByName('feed_item.xml', $aItem);
            $iLast = max($iLast, (int)$aRow['published']);
        }

        $sLink = $this->_oConfig->getPodcastUrl((int)$iContentId);
        $sText = (string)$aContent[$CNF['FIELD_TEXT']];
        $sSubtitle = trim((string)($aContent['subtitle'] ?? ''));
        $sSummary = $sSubtitle !== '' ? $sSubtitle : $this->_plain($sText);

        $sAuthor = $this->_authorName((int)$aContent[$CNF['FIELD_AUTHOR']]);
        $sOwnerName = trim((string)($aContent['owner_name'] ?? ''));
        $sOwnerEmail = trim((string)($aContent['owner_email'] ?? ''));
        $sImage = $this->_coverUrl((int)($aContent[$CNF['FIELD_THUMB']] ?? 0));
        $sCategory = $this->_categoryTitle((string)($aContent['category'] ?? ''));

        // The template is compiled into PHP, where an XML declaration in it would be read as a PHP tag.
        return '<?xml version="1.0" encoding="UTF-8"?>' . $this->_oTemplate->parseHtmlByName('feed.xml', [
            'title' => $this->_cdata((string)$aContent[$CNF['FIELD_TITLE']]),
            'link' => $this->_cdata($sLink),
            'description' => $this->_cdata($this->_plain($sText)),
            'copyright' => $this->_cdata((string)($aContent['copyright'] ?? '')),
            'last_build_date' => gmdate('D, d M Y H:i:s \G\M\T', $iLast),
            'self' => $this->_attr($this->_oConfig->getFeedUrl((int)$iContentId)),
            'author' => $this->_cdata($sAuthor),
            'subtitle' => $this->_cdata($sSubtitle),
            'summary' => $this->_cdata($sSummary),
            'type' => $this->_itunesType($aContent['type'] ?? self::TYPE_EPISODIC),
            'items' => $sItems,
            'bx_if:owner' => [
                'condition' => $sOwnerName !== '' && $sOwnerEmail !== '',
                'content' => [
                    'owner_name' => $this->_cdata($sOwnerName),
                    'owner_email' => $this->_cdata($sOwnerEmail),
                ],
            ],
            'bx_if:image' => [
                'condition' => $sImage !== '',
                'content' => [
                    'image' => $this->_attr($sImage),
                ],
            ],
            'bx_if:category' => [
                'condition' => $sCategory !== '',
                'content' => [
                    'category' => $this->_attr($sCategory),
                ],
            ],
        ]);
    }

    /**
     * The category of a podcast as the title of its Data List item: the form stores the item's value.
     * A value that is not in the list is shown as it is.
     * @return string
     */
    protected function _categoryTitle($sValue)
    {
        $sValue = trim($sValue);
        if ($sValue === '')
            return '';

        $CNF = &$this->_oConfig->CNF;
        $aItems = BxDolForm::getDataItems($CNF['PRE_LIST_CATEGORIES']);
        return isset($aItems[$sValue]) ? (string)$aItems[$sValue] : $sValue;
    }

    /**
     * The type of a podcast as iTunes reads it: the form stores the number of the Data List item,
     * and iTunes knows `episodic` and `serial` only.
     * @return string
     */
    protected function _itunesType($iValue)
    {
        return (int)$iValue === self::TYPE_SERIAL ? 'serial' : 'episodic';
    }

    /**
     * What a template shows of an episode, or false when it is not one a client may fetch:
     * an audio or video file that is not private.
     * @return array|false
     */
    protected function _item($aRow)
    {
        $CNF = &$this->_oConfig->CNF;

        $sMime = (string)($aRow['mime_type'] ?? '');
        if (0 !== strncmp($sMime, 'audio/', 6) && 0 !== strncmp($sMime, 'video/', 6))
            return false;
        if ((int)($aRow['private'] ?? 0) > 0)
            return false;

        $oStorage = BxDolStorage::getObjectInstance($CNF['OBJECT_STORAGE']);
        if (!$oStorage)
            return false;

        $sUrl = $oStorage->getFileUrlById((int)$aRow['file_id']);
        if (!$sUrl)
            return false;

        $sLink = $this->_oConfig->getMediaUrl((int)$aRow['id']);
        $iDuration = (int)($aRow['duration'] ?? 0);
        $iSeason = (int)($aRow['season'] ?? 0);
        $iEpisode = (int)($aRow['episode'] ?? 0);

        return [
            'title' => $this->_cdata((string)$aRow['title']),
            'link' => $this->_cdata($sLink),
            'guid' => $this->_cdata($sLink . '#episode-' . (int)$aRow['id']),
            'description' => $this->_cdata((string)$aRow['title']),
            'pub_date' => gmdate('D, d M Y H:i:s \G\M\T', (int)$aRow['published']),
            'enclosure_url' => $this->_attr($sUrl),
            'enclosure_length' => (int)($aRow['size'] ?? 0),
            'enclosure_type' => $this->_attr($sMime),
            'duration' => $this->_duration($iDuration),
            'bx_if:season' => [
                'condition' => $iSeason > 0,
                'content' => ['season' => $iSeason],
            ],
            'bx_if:episode' => [
                'condition' => $iEpisode > 0,
                'content' => ['episode' => $iEpisode],
            ],
        ];
    }

    protected function _authorName($iProfileId)
    {
        $oProfile = $iProfileId > 0 ? BxDolProfile::getInstance($iProfileId) : false;
        return $oProfile ? $oProfile->getDisplayName() : '';
    }

    protected function _coverUrl($iFileId)
    {
        $CNF = &$this->_oConfig->CNF;

        if ($iFileId <= 0 || empty($CNF['OBJECT_IMAGES_TRANSCODER_BIG']))
            return '';

        $oTranscoder = BxDolTranscoderImage::getObjectInstance($CNF['OBJECT_IMAGES_TRANSCODER_BIG']);
        return $oTranscoder ? (string)$oTranscoder->getFileUrl($iFileId) : '';
    }

    /** The text of a podcast as plain text, for the feed's description and summary. */
    protected function _plain($sText)
    {
        $sText = trim(strip_tags((string)$sText));
        return get_mb_substr($sText, 0, 4000);
    }

    /**
     * A value for an XML attribute: bx_html_attribute filters the quotes only, and a category such as
     * "Health & Fitness" or a URL with a query would otherwise start an entity.
     * @return string
     */
    protected function _attr($sValue)
    {
        return htmlspecialchars((string)$sValue, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    /** A value for a CDATA section: its end may not appear in it. */
    protected function _cdata($sValue)
    {
        return str_replace(']]>', ']]]]><![CDATA[>', (string)$sValue);
    }

    /** A length in seconds as HH:MM:SS, which is what iTunes reads. */
    protected function _duration($iSeconds)
    {
        $iSeconds = (int)$iSeconds;
        return sprintf('%02d:%02d:%02d', floor($iSeconds / 3600), floor(($iSeconds % 3600) / 60), $iSeconds % 60);
    }
}

/** @} */
