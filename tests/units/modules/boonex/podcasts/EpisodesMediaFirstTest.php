<?php

/**
 * Episodes are uploaded as video and audio first: the storage of their files lists video and audio before images and the
 * drop area of the episodes uploader says so. Read from the files, so a change on one side fails here.
 */
class EpisodesMediaFirstTest extends \PHPUnit\Framework\TestCase
{
    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testPlayAndDurationOverlaysArePositionedInsideTheEpisodeLink(): void
    {
        $sTemplate = self::read('modules/boonex/podcasts/template/unit.html');
        $sCss = self::read('modules/boonex/podcasts/template/css/main.css');
        $this->assertMatchesRegularExpression('~<a class="bx-podcasts-unit-image"[^>]*>.*?bx-podcasts-media-play.*?bx-podcasts-media-duration.*?</a>~s', $sTemplate);
        $this->assertMatchesRegularExpression('~\.bx-podcasts-unit-image\s*\{[^}]*position:\s*relative~', $sCss);
    }

    public function testEpisodesStorageListsVideoAndAudioBeforeImages(): void
    {
        $sSql = self::read('modules/boonex/podcasts/install/sql/install.sql');

        $this->assertStringContainsString("('bx_podcasts_files', @sStorageEngine, '', 360, 2592000, 3, 'bx_podcasts_files', 'allow-deny', '{video},{audio},{image}',", $sSql, 'Video and audio first; images are still allowed.');
        $this->assertStringNotContainsString("'bx_podcasts_files', 'allow-deny', '{image},{video},{audio}'", $sSql);
    }

    public function testEpisodesUploaderDropAreaSaysVideoAndAudio(): void
    {
        $sClass = self::read('modules/boonex/podcasts/classes/BxPodcastsUploaderHTML5.php');
        $this->assertStringContainsString("\$this->_sJsTemplate = 'uploader_button_html5_js_episodes.html';", $sClass);

        $sTemplate = self::read('modules/boonex/podcasts/template/uploader_button_html5_js_episodes.html');
        $this->assertStringContainsString('__uploader_instance_name__._uploader.setOptions({', $sTemplate);
        $this->assertStringContainsString("labelIdle: '<bx_text_js:_bx_podcasts_uploader_html5_default_message />'", $sTemplate, 'The drop area message of this uploader alone, set after the locale has set its own.');

        // The module's copy of the core template passes every value the core passes.
        preg_match_all('/__[a-z_]+__/', self::read('template/uploader_button_html5_js.html'), $aMatches);
        foreach (array_unique($aMatches[0]) as $sMarker)
            $this->assertStringContainsString($sMarker, $sTemplate, $sMarker . ' is passed to the uploader.');
    }

    public function testTheHintIsALanguageKey(): void
    {
        $this->assertMatchesRegularExpression('/<string name="_bx_podcasts_uploader_html5_default_message"><!\[CDATA\[Drop video or audio files here to upload or click here to select files\]\]><\/string>/', self::read('modules/boonex/podcasts/install/langs/en.xml'));
        $this->assertStringContainsString('_bx_podcasts_uploader_html5_default_message', self::read('modules/boonex/russian/data/langs/bx_podcasts/ru.xml'));
    }
}
