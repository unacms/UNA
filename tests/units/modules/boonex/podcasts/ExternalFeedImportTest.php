<?php

/**
 * A podcast can be created from an external RSS feed: the form asks how its episodes are added and for the
 * feed's URL, the importer reads the feed and adds the episodes the podcast does not have yet, and a cron
 * job keeps adding the new ones.
 */
class ExternalFeedImportTest extends \PHPUnit\Framework\TestCase
{
    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testThePodcastKeepsHowItsEpisodesAreAdded(): void
    {
        $sSql = self::read('modules/boonex/podcasts/install/sql/install.sql');

        $this->assertStringContainsString("`source` varchar(16) NOT NULL default 'manual',", $sSql);
        $this->assertStringContainsString("`external_url` varchar(255) NOT NULL default '',", $sSql);
        $this->assertStringContainsString("`episodes_limit` int(10) unsigned NOT NULL default '10',", $sSql);

        // an episode of a feed is imported once per podcast, an episode uploaded here has no external id
        $this->assertStringContainsString('`external_id` varchar(255) DEFAULT NULL,', $sSql);
        $this->assertStringContainsString('UNIQUE KEY `content_external` (`content_id`,`external_id`(191)),', $sSql);

        // an episode keeps its description
        $this->assertStringContainsString('`text` text NOT NULL,', $sSql);
    }

    public function testTheFormAsksHowTheEpisodesAreAdded(): void
    {
        $sSql = self::read('modules/boonex/podcasts/install/sql/install.sql');

        $this->assertStringContainsString("('bx_podcasts', 'bx_podcasts', 'source', 'manual', '', 0, 'select',", $sSql);
        $this->assertStringContainsString("('bx_podcasts', 'bx_podcasts', 'external_url', '', '', 0, 'text',", $sSql);
        $this->assertStringContainsString("('bx_podcasts', 'bx_podcasts', 'episodes_limit', '10', '', 0, 'text',", $sSql);

        foreach (['bx_podcasts_entry_add', 'bx_podcasts_entry_edit'] as $sDisplay) {
            // the source is asked for right after the description, and the feed's URL takes the place of the uploaders
            $this->assertStringContainsString("('" . $sDisplay . "', 'text', 2147483647, 1, 6),", $sSql);
            $this->assertStringContainsString("('" . $sDisplay . "', 'source', 2147483647, 1, 7),", $sSql);
            $this->assertStringContainsString("('" . $sDisplay . "', 'pictures', 2147483647, 1, 8),", $sSql);
            $this->assertStringContainsString("('" . $sDisplay . "', 'external_url', 2147483647, 1, 9),", $sSql);
            $this->assertStringContainsString("('" . $sDisplay . "', 'episodes_limit', 2147483647, 1, 10),", $sSql);
        }

        $sForm = self::read('modules/boonex/podcasts/classes/BxPodcastsFormEntry.php');
        $this->assertStringContainsString("BxPodcastsConfig::SOURCE_MANUAL => _t('_bx_podcasts_form_entry_input_source_manual')", $sForm);
        $this->assertStringContainsString("BxPodcastsConfig::SOURCE_EXTERNAL => _t('_bx_podcasts_form_entry_input_source_external')", $sForm);
        $this->assertStringContainsString('$this->_oModule->getImporter()->fetchFeed($sUrl) === false', $sForm);
        // the feed of a new podcast and the new feed of a podcast that got another URL are imported by a background job
        $this->assertStringContainsString('$this->_oModule->queueImport($iContentId)', $sForm);
        $this->assertSame(2, substr_count($sForm, '$this->_oModule->queueImport($iContentId)'));
        $this->assertStringContainsString('if ($bUrlChanged && $mixedResult !== false)', $sForm);

        // the feed's URL and the number of episodes to import are shown together, and the number is checked
        $this->assertStringContainsString('BxPodcastsConfig::SOURCE_EXTERNAL => [$CNF[\'FIELD_EXTERNAL_URL\'], $CNF[\'FIELD_EPISODES_LIMIT\']],', $sForm);
        $this->assertStringContainsString('if ($sLimit !== \'\' && (!ctype_digit($sLimit)', $sForm);
        $this->assertStringContainsString('BxPodcastsConfig::EPISODES_LIMIT_MAX', $sForm);

        // a form that was given no number (a podcast made or changed through the API) takes the default, a podcast keeps its own
        $this->assertStringContainsString('$aValsToAdd[$CNF[\'FIELD_EPISODES_LIMIT\']] = $this->_getEpisodesLimit(', $sForm);
        $this->assertSame(2, substr_count($sForm, '$aValsToAdd[$CNF[\'FIELD_EPISODES_LIMIT\']] = $this->_getEpisodesLimit('));
        $this->assertStringContainsString('isset($aContentInfo[$CNF[\'FIELD_EPISODES_LIMIT\']]) ? (int)$aContentInfo[$CNF[\'FIELD_EPISODES_LIMIT\']] : BxPodcastsConfig::EPISODES_LIMIT_DEFAULT', $sForm);

        // the uploaders and the feed's URL are shown by the choice made in the form
        $sJs = self::read('modules/boonex/podcasts/js/entry_form.js');
        $this->assertStringContainsString('function BxPodcastsEntryForm(oOptions)', $sJs);
        $this->assertStringContainsString('BxPodcastsEntryForm.prototype.switchRows', $sJs);
        $this->assertStringContainsString('bx-form-element-', $sJs);
        $this->assertStringContainsString("typeof aNames == 'string'", $sJs);
    }

    public function testTheCronJobAddsTheNewEpisodes(): void
    {
        $sEnable = self::read('modules/boonex/podcasts/install/sql/enable.sql');
        $this->assertStringContainsString("('bx_podcasts_import', '*/5 * * * *', 'BxPodcastsCronImport', 'modules/boonex/podcasts/classes/BxPodcastsCronImport.php', '')", $sEnable);

        $sDisable = self::read('modules/boonex/podcasts/install/sql/disable.sql');
        $this->assertStringContainsString('DELETE FROM `sys_cron_jobs` WHERE `name` = \'bx_podcasts_import\';', $sDisable);

        $sCron = self::read('modules/boonex/podcasts/classes/BxPodcastsCronImport.php');
        $this->assertStringContainsString('class BxPodcastsCronImport extends BxDolCron', $sCron);
        $this->assertStringContainsString('$oModule->importExternalPodcasts()', $sCron);

        // the background job of a new podcast and the cron job add what the newest episodes of the feed are
        $sModule = self::read('modules/boonex/podcasts/classes/BxPodcastsModule.php');
        $this->assertStringContainsString('$this->getImporter()->import((int)$iContentId);', $sModule);
        $this->assertStringContainsString('$this->getImporter()->import((int)$aContentInfo[$this->_oConfig->CNF[\'FIELD_ID\']]);', $sModule);

        $sImport = self::read('modules/boonex/podcasts/classes/BxPodcastsImport.php');
        $this->assertStringContainsString('$this->selectEpisodes($aFeed[\'items\']', $sImport);
        $this->assertStringContainsString('$this->_getEpisodesLimit($aContentInfo)', $sImport);
    }

    public function testAnEpisodeKeepsItsDescription(): void
    {
        $sSql = self::read('modules/boonex/podcasts/install/sql/install.sql');
        $this->assertStringContainsString("('bx_podcasts_media', 'bx_podcasts', 'text', '', '', 0, 'textarea',", $sSql);
        $this->assertStringContainsString("('bx_podcasts_media_edit', 'text', 2147483647, 1, 2),", $sSql);

        // the description is a plain field: it has no visual editor
        $this->assertStringContainsString("'_bx_podcasts_form_media_input_text', '', 0, 0, 0, '', '', '', '', '', '', 'Xss', '', 1, 0),", $sSql);

        // it is asked for next to the title of a file that was just added
        $sGhost = self::read('modules/boonex/podcasts/template/form_ghost_template.html');
        $this->assertStringContainsString('name="text-{file_id}"', $sGhost);

        foreach (['title' => 'input', 'text' => 'textarea'] as $sField => $sTag) {
            $sId = 'bx-podcasts-{storage_object}-{file_id}-' . $sField;
            $this->assertStringContainsString('<' . $sTag . ' id="' . $sId . '"', $sGhost);
            $this->assertStringContainsString('for="' . $sId . '"><bx_text:_bx_podcasts_form_entry_file_' . $sField . ' /></label>', $sGhost);
        }

        // and it is shown under the episode's title
        $sView = self::read('modules/boonex/podcasts/template/media-view.html');
        $this->assertStringContainsString('<div class="bx-podcasts-media-text">__text__</div>', $sView);
    }

    public function testAnExternalPodcastIsNotShownUntilItsEpisodesAreImported(): void
    {
        $sForm = self::read('modules/boonex/podcasts/classes/BxPodcastsFormEntry.php');
        $this->assertStringContainsString('BxPodcastsConfig::STATUS_AWAITING;', $sForm);

        $sImport = self::read('modules/boonex/podcasts/classes/BxPodcastsImport.php');
        $this->assertStringContainsString('BxPodcastsConfig::STATUS_FAILED', $sImport);
        $this->assertStringContainsString('$sStatus = BxPodcastsConfig::STATUS_ACTIVE;', $sImport);
        $this->assertStringContainsString('if (!$iAdded && $iFailed)', $sImport);

        // the author is told why the podcast is not published yet
        $sConfig = self::read('modules/boonex/podcasts/classes/BxPodcastsConfig.php');
        $this->assertStringContainsString("'_bx_podcasts_txt_import_awaiting'", $sConfig);
        $this->assertStringContainsString("'_bx_podcasts_txt_import_failed'", $sConfig);
    }

    public function testAnExternalPodcastHasNoItemToAddEpisodes(): void
    {
        // the episodes of a podcast of a feed are imported, so the item that adds them by hand is not shown
        $sModule = self::read('modules/boonex/podcasts/classes/BxPodcastsModule.php');
        $this->assertStringContainsString('public function isMenuItemVisible($sObject, &$aItem, &$aContentInfo)', $sModule);
        $this->assertStringContainsString("'add-episodes-to-podcast'", $sModule);
        $this->assertStringContainsString('OBJECT_MENU_ACTIONS_VIEW_ENTRY_ALL', $sModule);
        $this->assertStringContainsString('BxPodcastsConfig::SOURCE_EXTERNAL', $sModule);
    }

    public function testTheApiTakesHowTheEpisodesAreAdded(): void
    {
        // a new podcast and an edit take the source and the feed's URL
        $sApi = self::read('modules/boonex/podcasts/classes/BxPodcastsApiV2.php');
        $this->assertStringContainsString("\$sSource = \$this->_source(\$aBody['source'] ?? null);", $sApi);
        $this->assertStringContainsString("\$sUrl = \$this->_feedUrl(\$aBody['external_url'] ?? null);", $sApi);
        $this->assertStringContainsString("\$CNF['FIELD_SOURCE'] => \$sSource,", $sApi);
        $this->assertStringContainsString("\$CNF['FIELD_EXTERNAL_URL'] => \$sUrl,", $sApi);
        $this->assertStringContainsString('protected function _updateValues($aBody, $aContent)', $sApi);
        // a podcast of a feed needs its URL and takes no uploads; an edit checks a new feed here
        $this->assertStringContainsString('protected function _checkSource($sSource, $sUrl, $bHasMedia)', $sApi);
        $this->assertStringContainsString("\$this->_oModule->getImporter()->fetchFeed(\$sUrl) === false", $sApi);
        // and a podcast says how its episodes are added
        $this->assertStringContainsString("'source' => \$this->_storedSource(\$aContent),", $sApi);
        $this->assertStringContainsString("'external_url' => \$sUrl !== '' ? \$sUrl : null,", $sApi);

        // the base takes what an edit changes through a method a module's class extends
        $sBase = self::read('modules/base/text/classes/BxBaseModTextApiV2.php');
        $this->assertStringContainsString('protected function _updateValues($aBody, $aContent)', $sBase);
        $this->assertStringContainsString('$aValues = $this->_updateValues($aBody, $aContent);', $sBase);
    }

    public function testTheLanguageKeysExist(): void
    {
        $sEn = self::read('modules/boonex/podcasts/install/langs/en.xml');
        $sRu = self::read('modules/boonex/russian/data/langs/bx_podcasts/ru.xml');

        $aKeys = [
            '_bx_podcasts_form_entry_input_sys_source',
            '_bx_podcasts_form_entry_input_source',
            '_bx_podcasts_form_entry_input_source_info',
            '_bx_podcasts_form_entry_input_source_manual',
            '_bx_podcasts_form_entry_input_source_external',
            '_bx_podcasts_form_entry_input_sys_external_url',
            '_bx_podcasts_form_entry_input_external_url',
            '_bx_podcasts_form_entry_input_external_url_info',
            '_bx_podcasts_form_entry_input_external_url_err',
            '_bx_podcasts_form_entry_input_external_url_err_empty',
            '_bx_podcasts_form_entry_input_sys_episodes_limit',
            '_bx_podcasts_form_entry_input_episodes_limit',
            '_bx_podcasts_form_entry_input_episodes_limit_info',
            '_bx_podcasts_form_entry_input_episodes_limit_err',
            '_bx_podcasts_form_entry_file_text',
            '_bx_podcasts_form_media_input_sys_text',
            '_bx_podcasts_form_media_input_text',
            '_bx_podcasts_txt_import_awaiting',
            '_bx_podcasts_txt_import_failed',
        ];

        foreach ($aKeys as $sKey) {
            $this->assertStringContainsString('<string name="' . $sKey . '">', $sEn, $sKey . ' in English.');
            $this->assertStringContainsString('<string name="' . $sKey . '">', $sRu, $sKey . ' in Russian.');
        }
    }

    public function testTheFeedIsParsed(): void
    {
        require_once BX_DIRECTORY_PATH_MODULES . 'boonex/podcasts/classes/BxPodcastsImport.php';

        $oImporter = new BxPodcastsImport(null);

        $sXml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<rss version="2.0" xmlns:itunes="http://www.itunes.com/dtds/podcast-1.0.dtd">'
            . '<channel>'
            . '<title>Test show</title>'
            . '<description>A show</description>'
            . '<itunes:image href="https://example.com/cover.png" />'
            . '<item>'
            . '<title>Second</title>'
            . '<description><![CDATA[<p>Second episode&#039;s notes</p>]]></description>'
            . '<guid isPermaLink="false">guid-2</guid>'
            . '<pubDate>Sun, 02 Aug 2026 10:00:00 GMT</pubDate>'
            . '<enclosure url="https://example.com/episodes/second.mp3" type="audio/mpeg" length="100" />'
            . '<itunes:season>2</itunes:season>'
            . '<itunes:episode>7</itunes:episode>'
            . '</item>'
            . '<item>'
            . '<title>No file</title>'
            . '<guid>guid-3</guid>'
            . '</item>'
            . '<item>'
            . '<title>First</title>'
            . '<description><![CDATA[<p>First line</p><p>Second &amp; last</p>]]></description>'
            . '<enclosure url="https://example.com/episodes/first" type="video/mp4" />'
            . '</item>'
            . '</channel>'
            . '</rss>';

        $aFeed = $oImporter->parseFeed($sXml);

        $this->assertIsArray($aFeed);
        $this->assertSame('Test show', $aFeed['title']);
        $this->assertSame('https://example.com/cover.png', $aFeed['image']);
        $this->assertCount(2, $aFeed['items'], 'An item without a file is not an episode.');

        $this->assertSame('guid-2', $aFeed['items'][0]['external_id']);
        $this->assertSame('Second', $aFeed['items'][0]['title']);
        $this->assertSame("Second episode's notes", $aFeed['items'][0]['text']);
        $this->assertSame('https://example.com/episodes/second.mp3', $aFeed['items'][0]['url']);
        $this->assertSame('audio/mpeg', $aFeed['items'][0]['type']);
        $this->assertSame(strtotime('Sun, 02 Aug 2026 10:00:00 GMT'), $aFeed['items'][0]['published']);
        $this->assertSame(2, $aFeed['items'][0]['season']);
        $this->assertSame(7, $aFeed['items'][0]['episode']);

        // an item without a guid is identified by its file
        $this->assertSame('https://example.com/episodes/first', $aFeed['items'][1]['external_id']);

        // an episode's description is the text its markup holds
        $this->assertSame("First line\nSecond & last", $aFeed['items'][1]['text']);

        $this->assertFalse($oImporter->parseFeed('<html><body>not a feed</body></html>'));
    }

    public function testAnEpisodeThatCannotBeStoredIsReported(): void
    {
        $sImport = self::read('modules/boonex/podcasts/classes/BxPodcastsImport.php');

        // the log tells why a file was not stored: the storage's own error, the size and the extension
        $this->assertStringContainsString('$oStorage->getErrorString()', $sImport);
        $this->assertStringContainsString("' bytes, ' . \$sExt . '): '", $sImport);
        $this->assertStringContainsString('the file was not downloaded', $sImport);
        $this->assertStringContainsString('the file is empty', $sImport);

        // an episode that was not added is counted, and a podcast whose episodes were not stored is not published as an empty one
        $this->assertStringContainsString('$iAdded = $iFailed = 0;', $sImport);
        $this->assertStringContainsString('if (!$iAdded && $iFailed)', $sImport);
        $this->assertStringContainsString('$sStatus = BxPodcastsConfig::STATUS_FAILED;', $sImport);
        $this->assertStringContainsString("' episode(s) were not added', BX_LOG_WARN)", $sImport);

        // a transfer that was cut is tried again, and the log says what the server sends and what the tmp dir allows
        $this->assertStringContainsString('const DOWNLOAD_ATTEMPTS = 2;', $sImport);
        $this->assertStringContainsString('const DOWNLOAD_RETRY_MAX_TIME = 30;', $sImport);
        $this->assertStringContainsString("'0-1023'", $sImport);
        $this->assertStringContainsString('Cannot remove the temporary file', $sImport);
        $this->assertStringContainsString('this site may not read the URL', $sImport);
    }

    public function testOnlyTheNewestEpisodesOfTheFeedAreImported(): void
    {
        require_once BX_DIRECTORY_PATH_MODULES . 'boonex/podcasts/classes/BxPodcastsImport.php';

        $oImporter = new BxPodcastsImport(null);

        // a feed that lists its episodes oldest first
        $aItems = [
            ['external_id' => 'e1', 'published' => 100],
            ['external_id' => 'e2', 'published' => 200],
            ['external_id' => 'e3', 'published' => 300],
            ['external_id' => 'e4', 'published' => 400],
            ['external_id' => 'e5', 'published' => 500],
        ];
        $aIds = function($a) { return array_column($a, 'external_id'); };

        // 0 takes all of them, the newest first whatever order the feed lists them in
        $this->assertSame(['e5', 'e4', 'e3', 'e2', 'e1'], $aIds($oImporter->selectEpisodes($aItems, [], 0)));

        // a number takes the newest ones of the feed, the older ones are never added
        $this->assertSame(['e5', 'e4'], $aIds($oImporter->selectEpisodes($aItems, [], 2)));

        // the runs after the first one add only what the feed got in the meantime
        $this->assertSame([], $aIds($oImporter->selectEpisodes($aItems, ['e5', 'e4'], 2)));
        $this->assertSame(['e4'], $aIds($oImporter->selectEpisodes($aItems, ['e5'], 2)));

        $aItems[] = ['external_id' => 'e6', 'published' => 600];
        $this->assertSame(['e6'], $aIds($oImporter->selectEpisodes($aItems, ['e5', 'e4'], 2)));

        // an episode the feed lists twice is added once
        $aItems[] = ['external_id' => 'e6', 'published' => 600];
        $this->assertSame(['e6'], $aIds($oImporter->selectEpisodes($aItems, [], 2)));

        // when the dates are the same the feed's own order tells which is newer
        $aSame = [
            ['external_id' => 'a', 'published' => 100],
            ['external_id' => 'b', 'published' => 100],
            ['external_id' => 'c', 'published' => 100],
        ];
        $this->assertSame(['a', 'b'], $aIds($oImporter->selectEpisodes($aSame, [], 2)));

        // what an item of the feed holds is kept
        $aSelected = $oImporter->selectEpisodes([['external_id' => 'e1', 'published' => 100, 'title' => 'One']], [], 0);
        $this->assertCount(1, $aSelected);
        $this->assertSame('One', $aSelected[0]['title']);
        $this->assertArrayNotHasKey('_feed_order', $aSelected[0]);

        // a podcast is told how many of the newest episodes it takes
        $sSql = self::read('modules/boonex/podcasts/install/sql/install.sql');
        $this->assertStringContainsString("('bx_podcasts', 'bx_podcasts', 'episodes_limit', '10', '', 0, 'text',", $sSql);
        foreach (['bx_podcasts_entry_add', 'bx_podcasts_entry_edit'] as $sDisplay)
            $this->assertStringContainsString("('" . $sDisplay . "', 'episodes_limit', 2147483647, 1, 10),", $sSql);

        $sConfig = self::read('modules/boonex/podcasts/classes/BxPodcastsConfig.php');
        $this->assertStringContainsString("'FIELD_EPISODES_LIMIT' => 'episodes_limit',", $sConfig);
        $this->assertStringContainsString('const EPISODES_LIMIT_DEFAULT = 10;', $sConfig);
        $this->assertStringContainsString('const EPISODES_LIMIT_MAX = 1000;', $sConfig);
    }
}
