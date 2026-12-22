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
 * API v2 endpoints of Podcasts: the router finds this class only while the module is enabled.
 *
 * A podcast is an entry of the module (on the text base), a Podcast: a title, a text, an
 * author, an audience, the media of its first episodes as `preview` and its count of episodes; its
 * comments and reactions are those of its Item (`content_id`). Its episodes are FileItems
 * (GET /podcasts/{id}/episodes) whose `id` is the episode's own (the module's media id), shown as the
 * module's copies, the original only to its owner; they are seen by whom the podcast is.
 *
 * New podcasts and new episodes come from uploads of purpose `podcast` (POST /uploads into the module's
 * storage) through the module's forms, so its checks, alerts (the Timeline's "add episodes"
 * among them) and the ACL counters are the site's.
 */
class BxPodcastsApiV2 extends BxBaseModTextApiV2
{
    const API_TAG = 'podcasts';
    const API_KIND = 'podcast';
    const API_NOUN = 'podcast';
    const API_NOUN_PLURAL = 'podcasts';

    /** The upload purpose of a podcast's episodes (POST /uploads). */
    const UPLOAD_PURPOSE = 'podcast';
    /** The most uploads one request takes. */
    const MAX_MEDIA = 50;
    /** How many episodes a podcast's `preview` has. */
    const PREVIEW = 4;

    /** A list page's previews and counts of episodes (_primeMedia): podcast id => rows, podcast id => count. */
    protected $_aPreviews = [];
    protected $_aCounts = [];

    public function __construct()
    {
        parent::__construct('bx_podcasts');
    }

    #[BxDolApiV2Operation(method: 'GET', path: '/podcasts', id: 'listPodcasts', tag: 'podcasts', paged: true,
        summary: 'Podcasts the viewer may see, newest first or in another order',
        description: 'As the site\'s browse pages list them: active podcasts, with the module\'s privacy, so a page can have fewer items than `limit` and still a `next_cursor`. `sort`: `recent` (the default, newest first), `updated`, `popular` (most viewed), `top` (most liked) or `featured` (featured ones only). `author` keeps one profile\'s podcasts, `context` (or `context_id`) those in a group or other context: 422 for one that is no context or that the viewer may not know of, 403 for one whose content the viewer may not see.',
        params: [
            'sort' => ['in' => 'query', 'schema' => ['type' => 'string', 'enum' => ['recent', 'updated', 'popular', 'top', 'featured'], 'default' => 'recent']],
            'author' => ['in' => 'query', 'schema' => ['$ref' => '#/components/schemas/Id'], 'description' => 'A profile id'],
            'context' => ['in' => 'query', 'schema' => ['$ref' => '#/components/schemas/Id'], 'description' => 'Only podcasts in this group (or other context): its profile id'],
            'context_id' => ['in' => 'query', 'schema' => ['$ref' => '#/components/schemas/Id'], 'description' => 'The same as `context` (v2 only)'],
        ],
        responses: [200 => 'Page_Podcast', 403 => null, 422 => null])]
    public function listPodcasts(BxDolApiV2Request $oReq)
    {
        return $this->_list($oReq);
    }

    #[BxDolApiV2Operation(method: 'GET', path: '/podcasts/{id}', id: 'getPodcast', tag: 'podcasts',
        summary: 'A podcast, with what the viewer may do with it',
        description: 'Counts a view, as opening it on the site does (once a day per viewer). 404 when there is none (or it is hidden or waiting for approval, and the viewer is not its author or a moderator; or it is in a secret group or other context the viewer may not know of), 403 when the viewer may not see it. Its episodes are GET /podcasts/{id}/episodes, its comments GET /content/{content_id}/comments.',
        responses: [200 => 'Podcast', 403 => null, 404 => null])]
    public function getPodcast(BxDolApiV2Request $oReq)
    {
        return $this->_get($oReq);
    }

    #[BxDolApiV2Operation(method: 'POST', path: '/podcasts', id: 'createPodcast', tag: 'podcasts', auth: 'required',
        summary: 'Make a podcast, with episodes in it or empty',
        description: 'Through the site\'s podcast form. `title` is needed (the form\'s length limits apply: 422 with its message). `media_ids` are up to 50 of the viewer\'s uploads of purpose `podcast` (POST /uploads) that nothing took yet (422 otherwise, 415 for one that is no audio or video), its episodes in this order, each titled with its file name. `text_html` is user HTML the site filters (or plain text, each line a paragraph). `context_id` puts it in a group (or another context) whose members may add podcasts there (403 otherwise); its audience is then the context\'s, so `audience` may not be sent with it. `comments_enabled` false is 422: the site can\'t turn comments off. The uploads are audio and video files only (the site\'s own pages take images too). `source` is how its episodes are added: `manual` (the default) for `media_ids`, or `external` for a feed, which needs `external_url` (422 when it is not a feed the site may read) and takes no `media_ids`. A podcast of a feed is not shown until a background job has imported its episodes, so its `state` is `processing` until then.',
        body: 'NewPodcast', responses: [201 => 'Podcast', 403 => null, 415 => null, 422 => null])]
    public function createPodcast(BxDolApiV2Request $oReq)
    {
        $iViewerId = (int)$oReq->requireViewer();
        $aBody = $oReq->body();
        $CNF = &$this->_oModule->_oConfig->CNF;

        $this->_refuse($this->_oModule->checkAllowedAdd(), 'The viewer may not make podcasts');
        if (($aBody['comments_enabled'] ?? null) === false)
            throw BxDolApiV2Problem::validation([['field' => 'comments_enabled', 'code' => 'unsupported', 'message' => 'This site does not turn comments off']]);
        $sTitle = trim((string)($aBody['title'] ?? ''));
        if ($sTitle === '')
            throw BxDolApiV2Problem::validation([['field' => 'title', 'code' => 'required', 'message' => 'A podcast needs a title']]);

        $sSource = $this->_source($aBody['source'] ?? null);
        $sUrl = $this->_feedUrl($aBody['external_url'] ?? null);
        // the module's form checks that the URL is a feed this site may read
        $this->_checkSource($sSource, $sUrl, !empty($aBody['media_ids']));

        $iPrivacy = $this->_newPrivacy($aBody);
        list($aFileIds, $aPost) = $this->_uploads((array)($aBody['media_ids'] ?? []), $iViewerId);
        // the form takes its uploads in their ghosts' order
        if ($aFileIds && ($oStorage = BxDolStorage::getObjectInstance($CNF['OBJECT_STORAGE'])))
            $oStorage->reorderGhosts($iViewerId, 0, $aFileIds);

        // the form reads its files and their titles with its values (the add form's object is the
        // one its after-add step takes them from)
        $aContent = $this->_add($iViewerId, [
            $CNF['FIELD_TITLE'] => $sTitle,
            $CNF['FIELD_TEXT'] => $this->_cleanHtml((string)($aBody['text_html'] ?? '')),
            $CNF['FIELD_ALLOW_VIEW_TO'] => $iPrivacy,
            $CNF['FIELD_SOURCE'] => $sSource,
            $CNF['FIELD_EXTERNAL_URL'] => $sUrl,
        ] + $aPost, $aPost, [
            $CNF['FIELD_TITLE'] => 'title',
            $CNF['FIELD_TEXT'] => 'text_html',
            $CNF['FIELD_ALLOW_VIEW_TO'] => 'audience',
            $CNF['FIELD_PHOTO'] => 'media_ids',
            $CNF['FIELD_SOURCE'] => 'source',
            $CNF['FIELD_EXTERNAL_URL'] => 'external_url',
        ]);
        return BxDolApiV2Response::created($this->_one($aContent, $iViewerId), '/podcasts/' . (int)$aContent[$CNF['FIELD_ID']]);
    }

    #[BxDolApiV2Operation(method: 'PATCH', path: '/podcasts/{id}', id: 'updatePodcast', tag: 'podcasts', auth: 'required',
        summary: 'Change a podcast\'s title, text, audience or how its episodes are added',
        description: 'One\'s own, or any for moderators (the module\'s edit check; 403 otherwise). A new audience is its episodes\' too, as they are seen by whom the podcast is. `audience` is not for one in a context (422). `source` `external` with `external_url` makes it a podcast of a feed (422 when the URL is not a feed the site may read): its episodes are imported by a background job and its `state` is `processing` until they are. `source` `manual` takes the feed away, and a podcast that was waiting for its episodes is shown at once.',
        body: 'PodcastChanges', responses: [200 => 'Podcast', 403 => null, 404 => null, 422 => null])]
    public function updatePodcast(BxDolApiV2Request $oReq)
    {
        return $this->_update($oReq);
    }

    /**
     * PodcastChanges: what the base takes, and how the episodes are added: `source` (`manual`,
     * the default, or `external`) with the URL of the feed a podcast of `external` needs. A
     * podcast that gets another feed is checked here, as the module's form checks the URL it is
     * submitted with, and its episodes are imported by a background job (the form queues it).
     */
    protected function _updateValues($aBody, $aContent)
    {
        $aValues = parent::_updateValues($aBody, $aContent);
        $CNF = &$this->_oModule->_oConfig->CNF;

        $sSourceStored = $this->_storedSource($aContent);
        $sUrlStored = trim((string)($aContent[$CNF['FIELD_EXTERNAL_URL']] ?? ''));

        $bSourceSent = array_key_exists('source', $aBody) && $aBody['source'] !== null;
        $bUrlSent = array_key_exists('external_url', $aBody) && $aBody['external_url'] !== null;

        $sSource = $bSourceSent ? $this->_source($aBody['source']) : $sSourceStored;
        $sUrl = $bUrlSent ? $this->_feedUrl($aBody['external_url']) : $sUrlStored;

        if ($sSource === BxPodcastsConfig::SOURCE_EXTERNAL) {
            $this->_checkSource($sSource, $sUrl, false);
            if ($sUrl !== $sUrlStored && $this->_oModule->getImporter()->fetchFeed($sUrl) === false)
                throw BxDolApiV2Problem::validation([['field' => 'external_url', 'code' => 'not_a_feed', 'message' => 'This URL is not a feed this site may read']]);
        }
        else {
            // its episodes are added here from now on: it has no feed any more
            $this->_checkSource($sSource, $bUrlSent ? $sUrl : '', false);
            $sUrl = '';
        }

        if ($sSource !== $sSourceStored)
            $aValues[$CNF['FIELD_SOURCE']] = $sSource;
        if ($sUrl !== $sUrlStored)
            $aValues[$CNF['FIELD_EXTERNAL_URL']] = $sUrl;

        return $aValues;
    }

    /**
     * How the episodes of a podcast are added: `manual` (uploaded here, what a podcast is when
     * nothing is sent) or `external` (imported from a feed).
     * @return string
     */
    protected function _source($mSource)
    {
        if ($mSource === null || $mSource === '')
            return BxPodcastsConfig::SOURCE_MANUAL;

        if (!is_scalar($mSource) || !in_array((string)$mSource, [BxPodcastsConfig::SOURCE_MANUAL, BxPodcastsConfig::SOURCE_EXTERNAL], true))
            throw BxDolApiV2Problem::validation([['field' => 'source', 'code' => 'invalid_value', 'message' => 'Use manual or external']]);

        return (string)$mSource;
    }

    /**
     * How the episodes of a podcast are added, as it is kept: a value the site does not know is
     * `manual`, so that reading a podcast never fails on what was stored.
     * @return string
     */
    protected function _storedSource($aContent)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        $sSource = (string)($aContent[$CNF['FIELD_SOURCE']] ?? '');

        return in_array($sSource, [BxPodcastsConfig::SOURCE_MANUAL, BxPodcastsConfig::SOURCE_EXTERNAL], true) ? $sSource : BxPodcastsConfig::SOURCE_MANUAL;
    }

    /**
     * The URL of the feed a podcast's episodes are imported from, as it is kept.
     * @return string
     */
    protected function _feedUrl($mUrl)
    {
        if ($mUrl === null)
            return '';

        if (!is_scalar($mUrl))
            throw BxDolApiV2Problem::validation([['field' => 'external_url', 'code' => 'invalid_value', 'message' => 'Send the URL of the feed as a string']]);

        $sUrl = trim((string)$mUrl);
        if (get_mb_len($sUrl) > 255)
            throw BxDolApiV2Problem::validation([['field' => 'external_url', 'code' => 'too_long', 'message' => 'Up to 255 characters']]);

        return $sUrl;
    }

    /**
     * A podcast of a feed has its episodes imported from it: it needs the feed's URL and takes
     * no uploads; a podcast whose episodes are added here has no feed.
     */
    protected function _checkSource($sSource, $sUrl, $bHasMedia)
    {
        if ($sSource === BxPodcastsConfig::SOURCE_EXTERNAL) {
            if ($sUrl === '')
                throw BxDolApiV2Problem::validation([['field' => 'external_url', 'code' => 'required', 'message' => 'A podcast whose episodes come from a feed needs the URL of the feed']]);
            if ($bHasMedia)
                throw BxDolApiV2Problem::validation([['field' => 'media_ids', 'code' => 'not_allowed', 'message' => 'The episodes of a podcast of a feed are imported from it']]);
        }
        else if ($sUrl !== '')
            throw BxDolApiV2Problem::validation([['field' => 'external_url', 'code' => 'not_allowed', 'message' => 'A podcast whose episodes are added here has no feed: send source external with it']]);
    }

    #[BxDolApiV2Operation(method: 'DELETE', path: '/podcasts/{id}', id: 'deletePodcast', tag: 'podcasts', auth: 'required',
        summary: 'Delete a podcast and what is in it',
        description: 'One\'s own where the membership level may delete podcasts, or any for administrators (the module\'s delete check; 403 otherwise). Its episodes, their files and comments, and its activity in the feeds go with it, as on the site.',
        responses: [204 => null, 403 => null, 404 => null])]
    public function deletePodcast(BxDolApiV2Request $oReq)
    {
        return $this->_delete($oReq);
    }

    #[BxDolApiV2Operation(method: 'GET', path: '/podcasts/{id}/episodes', id: 'listEpisodes', tag: 'podcasts', paged: true,
        summary: 'The episodes of a podcast, newest first',
        description: 'In the order the podcast\'s page shows them. 404 and 403 as GET /podcasts/{id}. An episode is the podcast\'s own (its `id` is the episode\'s, `podcast_id` the podcast\'s), not an entry of Photos or Videos, so GET /photos/{id} does not answer for it; it has no Item (`content_id` null), so its comments and likes stay on the site, and its viewer\'s `can_edit` and `can_delete` are what the podcast\'s author may do there.',
        responses: [200 => 'Page_Episode', 403 => null, 404 => null])]
    public function listEpisodes(BxDolApiV2Request $oReq)
    {
        $aContent = $this->_existing($oReq->id());
        $this->_checkView($aContent);
        $iOffset = $oReq->cursorOffset();
        $iLimit = $oReq->limit();
        $aRows = $this->_oModule->_oDb->getMediaPage((int)$aContent[$this->_oModule->_oConfig->CNF['FIELD_ID']], $iOffset, $iLimit + 1);
        $aItems = $this->_podcastItems($aContent, array_slice($aRows, 0, $iLimit));
        return $oReq->pageAt($aItems, count($aRows) > $iLimit ? $iOffset + $iLimit : null);
    }

    #[BxDolApiV2Operation(method: 'POST', path: '/podcasts/{id}/episodes', id: 'addEpisodes', tag: 'podcasts', auth: 'required',
        summary: 'Add episodes to a podcast',
        description: 'As the site\'s Add episodes form adds them: `media_ids` are up to 50 of the viewer\'s uploads of purpose `podcast` that nothing took yet (422 otherwise, 415 for one that is no audio or video), added at the end in this order, each titled with its file name. Only the podcast\'s author adds here, where the membership level lets them edit it (403 otherwise: the site\'s form takes its author\'s uploads only). The answer is the new episodes, in this order; when the site does not take them all it is 422 and the uploads are the viewer\'s again, taken by nothing. Uploads of purpose `podcast` are open to who may make podcasts or has one.',
        body: 'AddEpisodes', responses: [201 => 'array:Episode', 403 => null, 404 => null, 415 => null, 422 => null])]
    public function addEpisodes(BxDolApiV2Request $oReq)
    {
        $iViewerId = (int)$oReq->requireViewer();
        $aBody = $oReq->body();
        $CNF = &$this->_oModule->_oConfig->CNF;

        $aContent = $this->_existing($oReq->id());
        $this->_checkView($aContent);
        $this->_refuse($this->_oModule->checkAllowedEdit($aContent), 'The viewer may not add to this podcast');
        $iId = (int)$aContent[$CNF['FIELD_ID']];
        // the site's Add episodes form takes only its author's uploads (a moderator's would be left
        // with nowhere to go): refused before anything changes
        if ((int)$aContent[$CNF['FIELD_AUTHOR']] !== $iViewerId)
            throw BxDolApiV2Problem::forbidden('Only the podcast\'s author can add episodes to it here');

        if (empty($aBody['media_ids']) || !is_array($aBody['media_ids']))
            throw BxDolApiV2Problem::validation([['field' => 'media_ids', 'code' => 'required', 'message' => 'Send the uploads (POST /uploads with purpose podcast) to add']]);
        list($aFileIds, $aPost) = $this->_uploads($aBody['media_ids'], $iViewerId);

        // the uploads become the podcast's ghosts, after its others, as the Add episodes form leaves them
        $oStorage = BxDolStorage::getObjectInstance($CNF['OBJECT_STORAGE']);
        $oStorage->updateGhostsContentId($aFileIds, $iViewerId, $iId);
        $this->_oModule->_oDb->setGhostsOrderLast($iId, $aFileIds);

        $this->_withPost($aPost, function () use ($aContent, $iId, $CNF) {
            // the form's file processing: the episodes, their titles, and the alerts of media added
            $oForm = $this->_oModule->getFormsHelper()->getObjectFormEdit('bx_podcasts_entry_add_images');
            if (!$oForm)
                throw new BxDolApiV2Problem(503, 'form_unavailable', 'The site\'s podcast form is not there');
            $oForm->initChecker($aContent);
            $oForm->processFiles($CNF['FIELD_PHOTO'], $iId, false);
        });

        // in the order given; one the form did not take (another's upload of a moderator) is 422
        $aRows = [];
        foreach ($this->_oModule->_oDb->getMediaByFileIds($iId, $aFileIds) as $aRow)
            $aRows[(int)$aRow['file_id']] = $aRow;
        $aMissing = array_values(array_diff($aFileIds, array_keys($aRows)));
        if ($aMissing) {
            // the uploads it did not take are the viewer's again, taken by nothing, to send again
            $oStorage->updateGhostsContentId($aMissing, $iViewerId, 0);
            throw BxDolApiV2Problem::validation([['field' => 'media_ids', 'code' => 'rejected', 'message' => 'The podcast did not take ' . count($aMissing) . ' of them']], 'Not all of them were added');
        }

        $aItems = $this->_podcastItems($this->_oModule->_oDb->getContentInfoById($iId) ?: $aContent, array_map(function ($iFileId) use ($aRows) { return $aRows[$iFileId]; }, $aFileIds));
        return BxDolApiV2Response::created($aItems, '/podcasts/' . $iId . '/episodes');
    }

    #[BxDolApiV2Operation(method: 'GET', path: '/search/podcasts', id: 'searchPodcasts', tag: 'search', limit: 'search', paged: true,
        summary: 'Podcasts whose title or text contain the words, newest first',
        description: "v2 only. The module's keyword search (the fields its search settings name), newest first, of the podcasts the viewer may see (as GET /podcasts/{id} decides), so a page can have fewer than `limit` and still a `next_cursor`.",
        params: [
            'q' => ['in' => 'query', 'required' => true, 'schema' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 100], 'description' => 'Words to find'],
        ],
        responses: [200 => 'Page_Podcast', 422 => null])]
    public function searchPodcasts(BxDolApiV2Request $oReq)
    {
        return $this->_search($oReq);
    }

    /*
     * Uploads
     */

    /**
     * POST /uploads `podcast`: into the module's storage, as its form's uploader puts them (audio
     * and video episodes here; the site's pages take images too).
     */
    public function apiV2UploadStorages()
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        if (empty($CNF['OBJECT_STORAGE']))
            return [];
        // one purpose: a storage object takes one, and this one takes any file it allows (audio
        // and video episodes); the module queues their copies itself
        $aTc = $this->_videoTranscoders();
        return [[
            'purpose' => self::UPLOAD_PURPOSE,
            'object' => $CNF['OBJECT_STORAGE'],
            'kind' => 'file',
            'uploader' => (string)($CNF['OBJECT_UPLOADERS'][0] ?? ''),
            'transcoders' => ['mp4' => $aTc['mp4'], 'poster' => $aTc['poster']],
            'image_exts' => [],
        ]];
    }

    /**
     * Who may upload for a podcast: who may make one, or add to one of theirs (POST
     * /podcasts/{id}/episodes checks the podcast itself) though their level makes no more.
     * @return true|string
     */
    public function apiV2UploadAllowed($sPurpose)
    {
        $mCheck = $this->_oModule->checkAllowedAdd();
        if ($mCheck === CHECK_ACTION_RESULT_ALLOWED)
            return true;
        $iViewerId = (int)bx_get_logged_profile_id();
        if ($iViewerId > 0 && (int)$this->_oModule->_oDb->getEntriesNumByAuthor($iViewerId) > 0)
            return true;
        return (string)$mCheck;
    }

    /**
     * The uploads a request takes, each one of the viewer's of purpose `podcast` that nothing
     * took, once: their file ids, and what the module's form reads from the request for them
     * (the files, and each one's title: its file name without its extension).
     * @return array [file ids, the form's request values]
     */
    protected function _uploads(array $aMediaIds, $iViewerId)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        $aMediaIds = array_values($aMediaIds);
        if (count($aMediaIds) > self::MAX_MEDIA)
            throw BxDolApiV2Problem::validation([['field' => 'media_ids', 'code' => 'too_many', 'message' => 'Up to ' . self::MAX_MEDIA . ' at a time']]);

        $aFileIds = [];
        $aPost = [];
        $aSeen = [];
        foreach ($aMediaIds as $i => $mId) {
            $sField = 'media_ids[' . $i . ']';
            if (!is_scalar($mId) || isset($aSeen[(string)$mId]))
                throw BxDolApiV2Problem::validation([['field' => $sField, 'code' => 'duplicate', 'message' => 'Is given twice']]);
            $aSeen[(string)$mId] = true;
            list($iFileId, $aFile) = $this->_takeUpload((string)$mId, $iViewerId, $CNF['OBJECT_STORAGE'], $sField, '');
            $sMime = (string)$aFile['mime_type'];
            if (!str_starts_with($sMime, 'audio/') && !str_starts_with($sMime, 'video/'))
                throw new BxDolApiV2Problem(415, 'unsupported_media_type', 'An episode is an audio or a video file');
            $aFileIds[] = (int)$iFileId;
            $aPost['title-' . (int)$iFileId] = $this->_titleFromFileName($aFile['file_name']);
        }
        if ($aFileIds)
            $aPost[$CNF['FIELD_PHOTO']] = $aFileIds;
        return [$aFileIds, $aPost];
    }

    /*
     * Mapping
     */

    /** The module's copies of an item that is a photo: its square preview, the browse one and the big one. */
    protected function _photoTranscoders()
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        // the image transcoders behind the module's proxies (its own objects, from its install)
        return [
            'thumb' => 'bx_podcasts_preview',
            'medium' => 'bx_podcasts_browse',
            'large' => (string)($CNF['OBJECT_IMAGES_TRANSCODER_BIG'] ?? ''),
        ];
    }

    /** The module's copies of an item that is a video, as BxDolApiV2Map::videoMedia names them. */
    protected function _videoTranscoders()
    {
        $aTc = (array)($this->_oModule->_oConfig->CNF['OBJECT_VIDEOS_TRANSCODERS'] ?? []);
        return [
            'mp4' => (string)($aTc['mp4'] ?? ''),
            'mp4_hd' => (string)($aTc['mp4_hd'] ?? ''),
            'poster' => (string)($aTc['poster'] ?? ''),
            'thumb' => (string)($aTc['poster_preview'] ?? ''),
        ];
    }

    /**
     * An episode's Media: an audio file itself, a video's copies or a photo's, the original only for its owner.
     */
    protected function _itemMedia($aRow)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        $iFileId = (int)$aRow['file_id'];
        $aFile = BxDolApiV2Map::fileRow($CNF['OBJECT_STORAGE'], $iFileId);
        if (!$aFile)
            return null;
        if (str_starts_with((string)$aFile['mime_type'], 'video/'))
            return BxDolApiV2Map::videoMedia($CNF['OBJECT_STORAGE'], $iFileId, $this->_videoTranscoders());
        if (str_starts_with((string)$aFile['mime_type'], 'audio/'))
            return BxDolApiV2Map::fileMedia($CNF['OBJECT_STORAGE'], $iFileId, [], []);
        return BxDolApiV2Map::photoMedia($CNF['OBJECT_STORAGE'], $iFileId, $this->_photoTranscoders());
    }

    /**
     * The files of these episodes and their copies, a query per storage and transcoder table.
     */
    protected function _primeFiles($aRows)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        $aFiles = array_values(array_unique(array_filter(array_map('intval', array_column($aRows, 'file_id')))));
        if (!$aFiles || !($oStorage = BxDolStorage::getObjectInstance($CNF['OBJECT_STORAGE'])))
            return;
        $oStorage->primeFileRows($aFiles);
        BxDolApiV2Map::primeOwnOriginals($CNF['OBJECT_STORAGE'], $aFiles);

        // the photos' copies and the videos', each only for a page that has some
        $aByKind = ['image' => [], 'video' => []];
        foreach ($aFiles as $iFileId)
            if (($aFile = BxDolApiV2Map::fileRow($CNF['OBJECT_STORAGE'], $iFileId))) {
                $sMime = (string)$aFile['mime_type'];
                if (str_starts_with($sMime, 'video/'))
                    $aByKind['video'][] = $iFileId;
                elseif (str_starts_with($sMime, 'image/'))
                    $aByKind['image'][] = $iFileId;
            }
        if ($aByKind['image'])
            BxDolTranscoder::primeFiles(array_values(array_filter($this->_photoTranscoders())), $aByKind['image']);
        if ($aByKind['video'])
            BxDolTranscoder::primeFiles(array_values(array_filter($this->_videoTranscoders())), $aByKind['video']);
    }

    /**
     * A page's previews and counts of episodes in two queries, and their files (_items opens the
     * scopes they are kept in).
     */
    protected function _primeMedia($aContents)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        $aIds = array_map('intval', array_column($aContents, $CNF['FIELD_ID']));
        $this->_aPreviews = $this->_oModule->_oDb->getMediaPreviews($aIds, self::PREVIEW);
        $this->_aCounts = $this->_oModule->_oDb->getMediaCounts($aIds);
        $this->_primeFiles(array_merge([], ...array_values($this->_aPreviews ?: [[]])));
    }

    /**
     * A Podcast, with its module, content_id (the Item whose comments and reactions
     * are the podcast's) and url.
     */
    protected function _item($aContent, $iViewerId)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        $iId = (int)$aContent[$CNF['FIELD_ID']];
        $iAuthorId = (int)$aContent[$CNF['FIELD_AUTHOR']];
        $iPrivacy = (int)$aContent[$CNF['FIELD_ALLOW_VIEW_TO']];
        $sHtml = (string)$aContent[$CNF['FIELD_TEXT']];
        $sUrl = trim((string)($aContent[$CNF['FIELD_EXTERNAL_URL']] ?? ''));

        // a single answer reads its own (a list's are primed)
        if (!array_key_exists($iId, $this->_aPreviews))
            $this->_aPreviews += $this->_oModule->_oDb->getMediaPreviews([$iId], self::PREVIEW);
        if (!array_key_exists($iId, $this->_aCounts))
            $this->_aCounts += $this->_oModule->_oDb->getMediaCounts([$iId]);
        $aPreview = [];
        foreach ($this->_aPreviews[$iId] ?? [] as $aRow)
            if (($aMedia = $this->_itemMedia($aRow)))
                $aPreview[] = $aMedia;

        $iChars = !empty($CNF['PARAM_CHARS_SUMMARY_PLAIN']) ? (int)getParam($CNF['PARAM_CHARS_SUMMARY_PLAIN']) : 0;
        $iAdded = (int)$aContent[$CNF['FIELD_ADDED']];
        $iChanged = (int)($aContent[$CNF['FIELD_CHANGED']] ?? 0);

        return [
            'id' => BxDolApiV2Map::id($iId),
            'module' => $this->_oModule->getName(),
            'title' => trim((string)$aContent[$CNF['FIELD_TITLE']]),
            'source' => $this->_storedSource($aContent),
            'external_url' => $sUrl !== '' ? $sUrl : null,
            'excerpt' => BxDolApiV2Map::text($sHtml, $iChars > 0 ? $iChars : self::SUMMARY_LENGTH),
            'text_html' => $this->_bFull ? $sHtml : null,
            'preview' => $aPreview,
            'author' => $iAuthorId > 0 ? BxDolApiV2Map::profileSummary($iAuthorId) : null,
            'audience' => $this->_audience($iPrivacy),
            'context_id' => BxDolApiV2Map::idOrNull($iPrivacy < 0 ? -$iPrivacy : 0),
            'state' => $this->_state($aContent),
            'moderation' => $this->_moderation($aContent),
            'links' => [],
            'comments_enabled' => !empty($CNF['OBJECT_COMMENTS']),
            'featured' => (int)($aContent['featured'] ?? 0) > 0,
            'stats' => [
                'episodes' => (int)($this->_aCounts[$iId] ?? 0),
                'comments' => (int)($aContent[$CNF['FIELD_COMMENTS']] ?? 0),
                'reactions' => $this->_reactionCount($aContent),
                'views' => (int)($aContent[$CNF['FIELD_VIEWS']] ?? 0),
            ],
            'content_id' => BxDolApiV2Map::idOrNull($this->_itemId($iId)),
            'url' => $this->_entryUrl($iId),
            'viewer' => $iViewerId ? $this->_itemViewer($aContent) : null,
            'published_at' => BxDolApiV2Map::date($iAdded),
            'created_at' => BxDolApiV2Map::date($iAdded),
            'updated_at' => BxDolApiV2Map::date(max($iAdded, $iChanged)),
        ];
    }

    /**
     * A podcast's episodes as FileItems (BxBaseModFilesApiV2::fileSchemas), their files and their
     * authors read at once: what the podcast says of them (audience, state, the viewer's rights)
     * read once for all.
     */
    protected function _podcastItems($aContent, $aRows)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        $iPodcastId = (int)$aContent[$CNF['FIELD_ID']];
        $iPrivacy = (int)$aContent[$CNF['FIELD_ALLOW_VIEW_TO']];
        $iViewerId = (int)bx_get_logged_profile_id();
        $aPodcast = [
            'audience' => $this->_audience($iPrivacy),
            'context_id' => BxDolApiV2Map::idOrNull($iPrivacy < 0 ? -$iPrivacy : 0),
            'state' => $this->_state($aContent),
            'moderation' => $this->_moderation($aContent),
        ];
        $aViewer = $iViewerId ? [
            'reaction' => null,
            'favorited' => false,
            'can_react' => false,
            'can_comment' => false,
            'can_edit' => $this->_oModule->checkAllowedEdit($aContent) === CHECK_ACTION_RESULT_ALLOWED,
            'can_delete' => $this->_oModule->checkAllowedDelete($aContent) === CHECK_ACTION_RESULT_ALLOWED,
        ] : null;
        $sUri = (string)($CNF['URI_VIEW_MEDIA'] ?? '');

        $iRows = BxDolStorageQuery::openFileRowsScope();
        $iHandlers = BxDolTranscoderQuery::openHandlersScope();
        $iSeo = BxDolPageQuery::openSeoLinksScope();
        try {
            $this->_primeFiles($aRows);
            BxDolApiV2Map::primeProfiles(array_column($aRows, 'author'));
            if ($sUri !== '' && getParam('permalinks_seo_links'))
                BxDolPageQuery::primeSeoLinks($this->_oModule->getName(), $sUri, array_column($aRows, 'id'));

            $aItems = [];
            foreach ($aRows as $aRow) {
                $aMedia = $this->_itemMedia($aRow);
                $iAdded = (int)($aRow['added'] ?? 0);
                $iAuthorId = (int)$aRow['author'];
                $aItems[] = [
                    'id' => BxDolApiV2Map::id((int)$aRow['id']),
                    'kind' => ($aMedia['kind'] ?? 'image') === 'video' ? 'video' : (($aMedia['kind'] ?? 'image') === 'audio' ? 'audio' : 'photo'),
                    'module' => $this->_oModule->getName(),
                    'title' => trim((string)$aRow['title']),
                    'excerpt' => '',
                    'text_html' => null,
                    'media' => $aMedia,
                    'embed_url' => null,
                    'embed_player_url' => null,
                    'podcast_id' => BxDolApiV2Map::id($iPodcastId),
                    'author' => $iAuthorId > 0 ? BxDolApiV2Map::profileSummary($iAuthorId) : null,
                    'audience' => $aPodcast['audience'],
                    'context_id' => $aPodcast['context_id'],
                    // a video still being converted is processing whatever its podcast is
                    'state' => $aPodcast['state'] === 'published' && ($aMedia['state'] ?? 'ready') === 'processing' ? 'processing' : $aPodcast['state'],
                    'moderation' => $aPodcast['moderation'],
                    'links' => [],
                    'comments_enabled' => !empty($CNF['OBJECT_COMMENTS_MEDIA']),
                    'featured' => (int)($aRow['featured'] ?? 0) > 0,
                    'stats' => [
                        'comments' => (int)($aRow['comments'] ?? 0),
                        // the site's likes of an episode
                        'reactions' => (int)($aRow['votes'] ?? 0),
                        'views' => (int)($aRow['views'] ?? 0),
                    ],
                    'content_id' => null,
                    'url' => $sUri !== '' ? BxDolApiV2Map::absoluteUrl(BxDolPermalinks::getInstance()->permalink('page.php?i=' . $sUri . '&id=' . (int)$aRow['id'])) : null,
                    'viewer' => $aViewer,
                    'published_at' => BxDolApiV2Map::date((int)($aRow['published'] ?? $iAdded)),
                    'created_at' => BxDolApiV2Map::date($iAdded),
                    'updated_at' => BxDolApiV2Map::date($iAdded),
                    'season' => (int)($aRow['season'] ?? 0),
                    'episode' => (int)($aRow['episode'] ?? 0),
                ];
            }
            return $aItems;
        }
        finally {
            BxDolPageQuery::closeSeoLinksScope($iSeo);
            BxDolTranscoderQuery::closeHandlersScope($iHandlers);
            BxDolStorageQuery::closeFileRowsScope($iRows);
        }
    }

    public static function schemas()
    {
        $aId = ['$ref' => '#/components/schemas/Id'];
        $aIdOrNull = ['oneOf' => [$aId, ['type' => 'null']]];
        $aCount = ['type' => 'integer', 'minimum' => 0];
        $aMedia = ['type' => 'array', 'maxItems' => self::MAX_MEDIA, 'items' => $aId];
        // the values as they are stored, not the config's constants: this is called without the module's classes
        $aSource = ['type' => 'string', 'enum' => ['manual', 'external']];

        return BxBaseModFilesApiV2::fileSchemas() + [
            'PodcastStats' => [
                'type' => 'object',
                'required' => ['episodes', 'comments', 'reactions', 'views'],
                'properties' => [
                    'episodes' => $aCount + ['description' => 'Episodes in it'],
                    'comments' => $aCount,
                    'reactions' => $aCount,
                    'views' => $aCount,
                ],
            ],
            'Podcast' => [
                'type' => 'object',
                'description' => 'A podcast, with its `module`, `content_id` and `url`. Its comments and reactions are those of the Item `content_id`; its episodes are GET /podcasts/{id}/episodes.',
                'required' => ['id', 'module', 'title', 'source', 'external_url', 'excerpt', 'text_html', 'preview', 'author', 'audience', 'context_id', 'state', 'moderation', 'links', 'comments_enabled', 'featured', 'stats', 'content_id', 'url', 'viewer', 'published_at', 'created_at', 'updated_at'],
                'properties' => [
                    'id' => $aId,
                    'module' => ['type' => 'string', 'description' => 'The UNA module (v2 only)', 'example' => 'bx_podcasts'],
                    'title' => ['type' => 'string'],
                    'source' => $aSource + ['description' => 'How its episodes are added: `manual` for uploads made here, `external` for a feed'],
                    'external_url' => ['type' => ['string', 'null'], 'format' => 'uri', 'description' => 'The feed its episodes are imported from when `source` is `external`; null otherwise'],
                    'excerpt' => ['type' => 'string', 'description' => 'The start of its text, as plain text'],
                    'text_html' => ['type' => ['string', 'null'], 'description' => 'Its text as the site keeps it (user HTML the site filtered: sanitize it again before showing it). Only on single answers; null in lists'],
                    'preview' => ['type' => 'array', 'maxItems' => self::PREVIEW, 'items' => ['$ref' => '#/components/schemas/Media'], 'description' => 'The media of its first episodes, in its order; the first is its cover. Copies only, the originals for their owner'],
                    'author' => BxDolApiV2Map::profileOrNullSchema(),
                    'audience' => ['$ref' => '#/components/schemas/Audience', 'description' => 'Its episodes\' too'],
                    'context_id' => $aIdOrNull + ['description' => 'The group or other context it is in'],
                    'state' => ['$ref' => '#/components/schemas/ContentState'],
                    'moderation' => ['$ref' => '#/components/schemas/Moderation'],
                    'links' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/LinkPreview'], 'description' => 'Always empty here: the site keeps no previews of links in a podcast\'s text'],
                    'comments_enabled' => ['type' => 'boolean', 'description' => 'The module takes comments (the site can\'t turn them off for one podcast)'],
                    'featured' => ['type' => 'boolean'],
                    'stats' => ['$ref' => '#/components/schemas/PodcastStats'],
                    'content_id' => $aIdOrNull + ['description' => 'v2 only: the Item that shows it in the feeds, whose comments and reactions are its; null when the Timeline shows none'],
                    'url' => ['type' => ['string', 'null'], 'format' => 'uri', 'description' => 'v2 only: its page on the site'],
                    'viewer' => ['oneOf' => [['$ref' => '#/components/schemas/ItemViewer'], ['type' => 'null']], 'description' => 'What the viewer did and may do; null for guests. `can_edit` also means they may add to it. `reaction`, `favorited`, `can_react` and `can_comment` are read on single answers only (null and false in lists)'],
                    'published_at' => ['type' => ['string', 'null'], 'format' => 'date-time', 'description' => 'When it was made: this site publishes podcasts at once'],
                    'created_at' => ['type' => 'string', 'format' => 'date-time'],
                    'updated_at' => ['type' => 'string', 'format' => 'date-time'],
                ],
            ],
            'Page_Podcast' => BxDolApiV2Map::pageSchema('Podcast'),
            'Episode' => [
                'type' => 'object',
                'description' => 'An episode of a podcast: an audio or a video file of the podcast\'s own (its `id` is the episode\'s, `podcast_id` the podcast\'s). It has no Item (`content_id` null), so its comments and likes stay on the site, and its viewer\'s `can_edit` and `can_delete` are what the podcast\'s author may do there.',
                'required' => ['id', 'kind', 'module', 'title', 'excerpt', 'text_html', 'media', 'embed_url', 'embed_player_url', 'podcast_id', 'author', 'audience', 'context_id', 'state', 'moderation', 'links', 'comments_enabled', 'featured', 'stats', 'content_id', 'url', 'viewer', 'published_at', 'created_at', 'updated_at', 'season', 'episode'],
                'properties' => [
                    'id' => $aId,
                    'kind' => ['type' => 'string', 'enum' => ['audio', 'video', 'photo'], 'description' => '`audio` or `video` for an episode'],
                    'module' => ['type' => 'string', 'example' => 'bx_podcasts'],
                    'title' => ['type' => 'string'],
                    'excerpt' => ['type' => 'string'],
                    'text_html' => ['type' => ['string', 'null']],
                    'media' => ['oneOf' => [['$ref' => '#/components/schemas/Media'], ['type' => 'null']], 'description' => 'The file: a video\'s copies, an audio file itself'],
                    'embed_url' => ['type' => ['string', 'null']],
                    'embed_player_url' => ['type' => ['string', 'null'], 'format' => 'uri'],
                    'podcast_id' => $aId + ['description' => 'The podcast it is in'],
                    'author' => BxDolApiV2Map::profileOrNullSchema(),
                    'audience' => ['$ref' => '#/components/schemas/Audience', 'description' => 'The podcast\'s'],
                    'context_id' => $aIdOrNull,
                    'state' => ['$ref' => '#/components/schemas/ContentState'],
                    'moderation' => ['$ref' => '#/components/schemas/Moderation'],
                    'links' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/LinkPreview']],
                    'comments_enabled' => ['type' => 'boolean'],
                    'featured' => ['type' => 'boolean'],
                    'stats' => ['$ref' => '#/components/schemas/FileStats'],
                    'content_id' => $aIdOrNull + ['description' => 'Always null: an episode has no Item'],
                    'url' => ['type' => ['string', 'null'], 'format' => 'uri', 'description' => 'Its page on the site'],
                    'viewer' => ['oneOf' => [['$ref' => '#/components/schemas/ItemViewer'], ['type' => 'null']]],
                    'published_at' => ['type' => ['string', 'null'], 'format' => 'date-time', 'description' => 'When the episode was published'],
                    'created_at' => ['type' => 'string', 'format' => 'date-time'],
                    'updated_at' => ['type' => 'string', 'format' => 'date-time'],
                    'season' => ['type' => 'integer', 'minimum' => 0, 'description' => 'Its season number, 0 when it has none'],
                    'episode' => ['type' => 'integer', 'minimum' => 0, 'description' => 'Its episode number, 0 when it has none'],
                ],
            ],
            'Page_Episode' => BxDolApiV2Map::pageSchema('Episode'),
            'NewPodcast' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['title'],
                'description' => 'A new podcast.',
                'properties' => [
                    'title' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 255],
                    'text_html' => ['type' => ['string', 'null'], 'maxLength' => 50000, 'description' => 'User HTML the site filters, or plain text (each line a paragraph)'],
                    'media_ids' => $aMedia + ['description' => 'Uploads of purpose `podcast` (POST /uploads): audio or video files, its episodes, each titled with its file name'],
                    'source' => $aSource + ['default' => 'manual', 'description' => 'How its episodes are added: `manual` for `media_ids`, `external` for a feed, which needs `external_url` and takes no `media_ids`'],
                    'external_url' => ['type' => ['string', 'null'], 'maxLength' => 255, 'format' => 'uri', 'description' => 'The RSS feed a podcast of `source` `external` gets its episodes from: 422 when it is not a feed the site may read, and when `source` is not `external`'],
                    'audience' => ['type' => 'string', 'enum' => ['public', 'members', 'friends', 'private'], 'default' => 'public', 'description' => 'Its episodes\' too'],
                    'context_id' => ['oneOf' => [$aId, ['type' => 'null']], 'description' => 'A group (or other context) to put it in; not with `audience`'],
                    'comments_enabled' => ['type' => 'boolean', 'default' => true, 'description' => 'false is 422: the site can\'t turn comments off'],
                ],
            ],
            'PodcastChanges' => [
                'type' => 'object',
                'additionalProperties' => false,
                'description' => 'Fields to change; omitted ones (and nulls) stay. A new audience is its episodes\' too.',
                'properties' => [
                    'title' => ['type' => ['string', 'null'], 'minLength' => 1, 'maxLength' => 255],
                    'text_html' => ['type' => ['string', 'null'], 'maxLength' => 50000, 'description' => 'Replaces the whole text: user HTML the site filters, or plain text (each line a paragraph)'],
                    'audience' => ['oneOf' => [['type' => 'string', 'enum' => ['public', 'members', 'friends', 'private']], ['type' => 'null']], 'description' => 'Not for one in a context (422)'],
                    'comments_enabled' => ['type' => ['boolean', 'null'], 'description' => 'false is 422: the site can\'t turn comments off'],
                    'source' => ['oneOf' => [$aSource, ['type' => 'null']], 'description' => 'How its episodes are added from now on: `manual` takes the feed away, `external` needs `external_url`'],
                    'external_url' => ['type' => ['string', 'null'], 'maxLength' => 255, 'format' => 'uri', 'description' => 'The RSS feed of a podcast of `source` `external`, whose episodes are imported by a background job when it is a new one: 422 when it is not a feed the site may read, and when `source` is not `external`'],
                ],
            ],
            'AddEpisodes' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['media_ids'],
                'description' => 'Uploads to add to a podcast as episodes.',
                'properties' => [
                    'media_ids' => $aMedia + ['minItems' => 1, 'description' => 'Uploads of purpose `podcast` (POST /uploads): audio or video files, each titled with its file name'],
                ],
            ],
        ];
    }
}

/** @} */
