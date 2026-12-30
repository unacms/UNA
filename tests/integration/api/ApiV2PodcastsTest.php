<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * API v2 for Podcasts (bx_podcasts, BxPodcastsApiV2 on the text base), over real HTTP: a podcast
 * with audio episodes made through POST /uploads (purpose `podcast`) and POST /podcasts, its
 * episodes newest first, an upload that is no episode, a private podcast, and the paths only
 * with the module. Skips without bx_podcasts.
 */
#[Group('integration')]
class ApiV2PodcastsTest extends ApiV2TestCase
{
    /** Podcasts a test made, deleted after it through the module. */
    protected $_aPodcasts = [];

    protected function tearDown(): void
    {
        if ($this->_aPodcasts && BxDolModuleQuery::getInstance()->isEnabledByName('bx_podcasts')) {
            BxDolDb::getInstance()->cleanMemoryAll();
            $oModule = BxDolModule::getInstance('bx_podcasts');
            foreach ($this->_aPodcasts as $iId)
                if ($oModule->_oDb->getContentInfoById($iId))
                    $oModule->serviceDeleteEntity($iId);
        }
        parent::tearDown();
    }

    /** A few frames of silence: MPEG-1 Layer III, 128 kbps, 44.1 kHz, no CRC. */
    protected static function mp3(): string
    {
        return str_repeat("\xFF\xFB\x90\x64" . str_repeat("\x00", 413), 4);
    }

    /** An upload of purpose `podcast`: an audio file. */
    protected function uploadEpisode(array $aAuth, string $sName = 'episode.mp3'): string
    {
        $a = $this->upload($aAuth, $sName, self::mp3(), ['purpose' => 'podcast']);
        $this->assertSame(201, $a['status'], $a['body']);
        return $a['json']['id'];
    }

    /** A podcast of the token's profile with episodes of these file names: its Podcast. */
    protected function makePodcast(array $aAuth, string $sTitle, array $aNames = [], array $aBody = []): array
    {
        $aIds = array_map(fn($s) => $this->uploadEpisode($aAuth, $s), $aNames);
        $a = $this->http('POST', 'podcasts', $aAuth + ['Content-Type' => 'application/json'], json_encode(['title' => $sTitle, 'media_ids' => $aIds] + $aBody));
        $this->assertSame(201, $a['status'], $a['body']);
        $this->_aPodcasts[] = (int)$a['json']['id'];
        return $a['json'];
    }

    protected function requireAdding(array $aAuth): void
    {
        $this->requireModule('bx_podcasts');
        $a = $this->upload($aAuth, 'probe.mp3', self::mp3(), ['purpose' => 'podcast']);
        if ($a['status'] === 403)
            $this->markTestSkipped('The test user may not make podcasts here.');
        $this->assertSame(201, $a['status'], $a['body']);
        $this->http('DELETE', 'uploads/' . $a['json']['id'], $aAuth);
    }

    public function testPodcastPathsOnlyWhilePodcastsIsEnabled(): void
    {
        $aEnabled = [];
        foreach (BxDolModuleQuery::getInstance()->getModulesBy(['type' => 'modules', 'active' => 1]) as $aModule)
            $aEnabled[$aModule['name']] = $aModule;
        $aWithFile = array_keys($aEnabled);
        $aPaths = ['/podcasts', '/podcasts/{id}', '/podcasts/{id}/episodes', '/search/podcasts'];

        $aWithout = $aEnabled;
        unset($aWithout['bx_podcasts']);
        $aClasses = BxDolApiV2Router::classesFor($aWithout, $aWithFile);
        $this->assertNotContains('BxPodcastsApiV2', $aClasses);
        $aSpec = (new BxDolApiV2Spec(new BxDolApiV2Router($aClasses)))->build();
        foreach ($aPaths as $sPath)
            $this->assertArrayNotHasKey($sPath, $aSpec['paths'], $sPath . ' without Podcasts');
        $this->assertArrayNotHasKey('Podcast', $aSpec['components']['schemas']);

        $this->requireModule('bx_podcasts');
        $aClasses = BxDolApiV2Router::classesFor($aEnabled, $aWithFile);
        $this->assertContains('BxPodcastsApiV2', $aClasses);
        $aSpec = (new BxDolApiV2Spec(new BxDolApiV2Router($aClasses)))->build();
        foreach ($aPaths as $sPath)
            $this->assertArrayHasKey($sPath, $aSpec['paths'], $sPath . ' with Podcasts');
        $this->assertEqualsCanonicalizing(['get', 'post'], array_keys($aSpec['paths']['/podcasts/{id}/episodes']));
        $this->assertSame(['listEpisodes', 'addEpisodes'], [$aSpec['paths']['/podcasts/{id}/episodes']['get']['operationId'], $aSpec['paths']['/podcasts/{id}/episodes']['post']['operationId']]);
        $this->assertArrayHasKey('Episode', $aSpec['components']['schemas']);

        $a = $this->http('GET', '');
        $aModules = array_column($a['json']['modules'], null, 'module');
        $this->assertSame(['module' => 'bx_podcasts', 'tag' => 'podcasts', 'kind' => 'podcast'], array_diff_key($aModules['bx_podcasts'] ?? [], ['title' => 1, 'audiences' => 1]));
        $this->assertSame('podcast', (new BxPodcastsApiV2())->apiV2ItemKind('bx_podcasts'));
    }

    public function testPodcastGalleryUsesTheStoredPhotoMenu(): void
    {
        [$iProfileId, $sToken] = $this->userToken();
        $aAuth = ['Authorization' => 'Bearer ' . $sToken];
        $this->requireAdding($aAuth);
        $aPodcast = $this->makePodcast($aAuth, 'ApiV2Test gallery', ['Episode.mp3']);
        $oModule = BxDolModule::getInstance('bx_podcasts');
        $iId = (int)$aPodcast['id'];

        // The web form can attach a photo. The episodes API still accepts audio and video only.
        $oStorage = BxDolStorage::getObjectInstance($oModule->_oConfig->CNF['OBJECT_STORAGE']);
        $sPath = sys_get_temp_dir() . '/podcast-' . bin2hex(random_bytes(6)) . '.png';
        file_put_contents($sPath, self::png(40, 30));
        try {
            $iFileId = (int)$oStorage->storeFileFromPath($sPath, false, $iProfileId, $iId);
        } finally {
            if (is_file($sPath))
                unlink($sPath);
        }
        $this->assertGreaterThan(0, $iFileId);
        $oStorage->afterUploadCleanup($iFileId, $iProfileId, $iId);
        $oModule->_oDb->associateFileWithContent($iId, $iFileId, $iProfileId, 'Photo', '40x30');
        $aMedia = $oModule->_oDb->getMediaListByContentId($iId);
        $this->assertCount(2, $aMedia);
        $aPhoto = reset($aMedia);
        $this->assertSame($iFileId, (int)$aPhoto['file_id']);
        $this->bxBecomeGuest();
        $sMenu = $oModule->serviceMediaAllActions((int)$aPhoto['id']);
        $this->assertStringContainsString('data-media-actions="' . $aPhoto['id'] . '"', $sMenu);
        $this->assertStringNotContainsString('editMedia(', $sMenu);
    }

    public function testAPodcastWithItsEpisodesNewestFirst(): void
    {
        list($iViewer, $sToken) = $this->userToken();
        $aAuth = ['Authorization' => 'Bearer ' . $sToken];
        $this->requireAdding($aAuth);
        $aJson = $aAuth + ['Content-Type' => 'application/json'];

        // a title is needed, guests make none
        $this->assertSame([422, 'title'], (function ($a) { return [$a['status'], $a['json']['errors'][0]['field'] ?? null]; })($this->http('POST', 'podcasts', $aJson, json_encode(['title' => ' ']))));
        $this->assertSame(401, $this->http('POST', 'podcasts', ['Content-Type' => 'application/json'], json_encode(['title' => 'ApiV2Test']))['status']);

        // an episode is an audio or a video file: a picture is not one
        $a = $this->upload($aAuth, 'cover.png', self::png(4, 4), ['purpose' => 'podcast']);
        if ($a['status'] === 201) {
            $b = $this->http('POST', 'podcasts', $aJson, json_encode(['title' => 'ApiV2Test', 'media_ids' => [$a['json']['id']]]));
            $this->assertSame(415, $b['status'], $b['body']);
            $this->http('DELETE', 'uploads/' . $a['json']['id'], $aAuth);
        }

        $aPodcast = $this->makePodcast($aAuth, 'ApiV2Test show', ['First.mp3', 'Second.mp3'], ['text_html' => 'Two episodes']);
        $this->assertSchema('Podcast', $aPodcast);
        $this->assertSame(['bx_podcasts', 'ApiV2Test show', 'public', 'published', 2], [$aPodcast['module'], $aPodcast['title'], $aPodcast['audience'], $aPodcast['state'], $aPodcast['stats']['episodes']]);
        $this->assertTrue($aPodcast['viewer']['can_edit']);

        // its episodes, newest first
        $a = $this->http('GET', 'podcasts/' . $aPodcast['id'] . '/episodes', $aAuth);
        $this->assertSame(200, $a['status'], $a['body']);
        $this->assertSchema('Page_Episode', $a['json']);
        $this->assertSame(['Second', 'First'], array_column($a['json']['items'], 'title'));
        $aEpisode = $a['json']['items'][0];
        $this->assertSchema('Episode', $aEpisode);
        $this->assertSame(['audio', 'bx_podcasts', $aPodcast['id'], null], [$aEpisode['kind'], $aEpisode['module'], $aEpisode['podcast_id'], $aEpisode['content_id']]);
        $this->assertSame('Second.mp3', $aEpisode['media']['original_name']);
        $this->assertSame([0, 0], [$aEpisode['season'], $aEpisode['episode']]);
        $this->assertArrayNotHasKey('explicit', $aEpisode);

        // adding: only by the podcast's author
        $iOther = $this->ordinaryProfileIdOtherThan([$iViewer]);
        $aOther = ['Authorization' => 'Bearer ' . $this->profileToken($iOther)];
        $sMore = $this->uploadEpisode($aAuth, 'Third.mp3');
        $a = $this->http('POST', 'podcasts/' . $aPodcast['id'] . '/episodes', $aOther + ['Content-Type' => 'application/json'], json_encode(['media_ids' => [$sMore]]));
        $this->assertSame(403, $a['status'], $a['body']);
        $a = $this->http('POST', 'podcasts/' . $aPodcast['id'] . '/episodes', $aJson, json_encode(['media_ids' => [$sMore]]));
        $this->assertSame(201, $a['status'], $a['body']);
        $this->assertSame(['Third'], array_column($a['json'], 'title'));
        $this->assertSame(3, $this->http('GET', 'podcasts/' . $aPodcast['id'], $aAuth)['json']['stats']['episodes']);

        // deleting it takes its episodes
        $this->assertSame(204, $this->http('DELETE', 'podcasts/' . $aPodcast['id'], $aAuth)['status']);
        $this->assertSame(404, $this->http('GET', 'podcasts/' . $aPodcast['id'], $aAuth)['status']);
    }

    public function testHowTheEpisodesOfAPodcastAreAdded(): void
    {
        list($iViewer, $sToken) = $this->userToken();
        $aAuth = ['Authorization' => 'Bearer ' . $sToken];
        $this->requireAdding($aAuth);
        $aJson = $aAuth + ['Content-Type' => 'application/json'];
        $aError = fn($a) => [$a['status'], $a['json']['errors'][0]['field'] ?? null];

        // a podcast whose episodes are added here has no feed
        $aPodcast = $this->makePodcast($aAuth, 'ApiV2Test source', ['First.mp3']);
        $this->assertSchema('Podcast', $aPodcast);
        $this->assertSame(['manual', null], [$aPodcast['source'], $aPodcast['external_url']]);

        // a podcast of a feed needs the feed's URL and takes no uploads
        $this->assertSame([422, 'external_url'], $aError($this->http('POST', 'podcasts', $aJson, json_encode(['title' => 'ApiV2Test feed', 'source' => 'external']))));
        $this->assertSame([422, 'external_url'], $aError($this->http('POST', 'podcasts', $aJson, json_encode(['title' => 'ApiV2Test feed', 'external_url' => 'https://example.com/feed.xml']))));
        $this->assertSame([422, 'source'], $aError($this->http('POST', 'podcasts', $aJson, json_encode(['title' => 'ApiV2Test feed', 'source' => 'rss']))));
        $sEpisode = $this->uploadEpisode($aAuth, 'Feed.mp3');
        $this->assertSame([422, 'media_ids'], $aError($this->http('POST', 'podcasts', $aJson, json_encode(['title' => 'ApiV2Test feed', 'source' => 'external', 'external_url' => 'https://example.com/feed.xml', 'media_ids' => [$sEpisode]]))));
        $this->http('DELETE', 'uploads/' . $sEpisode, $aAuth);
        // the module's form refuses a URL that is not a feed this site may read
        $this->assertSame([422, 'external_url'], $aError($this->http('POST', 'podcasts', $aJson, json_encode(['title' => 'ApiV2Test feed', 'source' => 'external', 'external_url' => 'https://example.invalid/feed.xml']))));

        // an edit takes them too: a feed needs its URL, and a podcast whose episodes are added here has none
        $sPath = 'podcasts/' . $aPodcast['id'];
        $this->assertSame([422, 'external_url'], $aError($this->http('PATCH', $sPath, $aJson, json_encode(['source' => 'external']))));
        $this->assertSame([422, 'external_url'], $aError($this->http('PATCH', $sPath, $aJson, json_encode(['external_url' => 'https://example.com/feed.xml']))));
        $this->assertSame([422, 'external_url'], $aError($this->http('PATCH', $sPath, $aJson, json_encode(['source' => 'external', 'external_url' => 'https://example.invalid/feed.xml']))));
        $a = $this->http('PATCH', $sPath, $aJson, json_encode(['source' => 'manual']));
        $this->assertSame(200, $a['status'], $a['body']);
        $this->assertSchema('Podcast', $a['json']);
        $this->assertSame(['manual', null], [$a['json']['source'], $a['json']['external_url']]);
    }

    public function testAPrivatePodcastKeepsItsEpisodes(): void
    {
        list($iViewer, $sToken) = $this->userToken();
        $aAuth = ['Authorization' => 'Bearer ' . $sToken];
        $this->requireAdding($aAuth);
        $iOther = $this->ordinaryProfileIdOtherThan([$iViewer]);
        $aOther = ['Authorization' => 'Bearer ' . $this->profileToken($iOther)];

        $aPodcast = $this->makePodcast($aAuth, 'ApiV2Test private', ['Secret.mp3'], ['audience' => 'private']);
        $this->assertSame('private', $aPodcast['audience']);
        $this->assertSame(403, $this->http('GET', 'podcasts/' . $aPodcast['id'] . '/episodes', $aOther)['status']);
        $this->assertSame(200, $this->http('GET', 'podcasts/' . $aPodcast['id'] . '/episodes', $aAuth)['status']);
    }
}
