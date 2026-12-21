<?php

/**
 * Episodes are uploaded as video and audio first: the storage of their files lists video and audio before images, the
 * drop area of the episodes uploader says so, and installed sites get both from migrations. Read from the files, so a
 * change on one side fails here.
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

    public function testEpisodesStorageListsVideoAndAudioBeforeImages(): void
    {
        $sSql = self::read('modules/boonex/podcasts/install/sql/install.sql');

        $this->assertStringContainsString("('bx_podcasts_files', @sStorageEngine, '', 360, 2592000, 3, 'bx_podcasts_files', 'allow-deny', '{video},{audio},{image}',", $sSql, 'Video and audio first; images are still allowed.');
        $this->assertStringNotContainsString("'bx_podcasts_files', 'allow-deny', '{image},{video},{audio}'", $sSql);

        $sMigration = self::read('modules/boonex/podcasts/migrations/2026122101_install_episodes_media_first.sql');
        $this->assertStringContainsString('-- UNA-Migration-Scope: install', $sMigration);
        $this->assertStringContainsString("UPDATE `sys_objects_storage` SET `ext_allow` = '{video},{audio},{image}' WHERE `object` = 'bx_podcasts_files' AND `ext_allow` = '{image},{video},{audio}';", $sMigration, 'Installed sites get the order too; a site that already has it is left alone.');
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

    public function testTheHintIsALanguageKeyInstalledSitesGet(): void
    {
        $this->assertMatchesRegularExpression('/<string name="_bx_podcasts_uploader_html5_default_message"><!\[CDATA\[Drop video or audio files here to upload or click here to select files\]\]><\/string>/', self::read('modules/boonex/podcasts/install/langs/en.xml'));

        $sEnMigration = self::read('modules/boonex/podcasts/migrations/2026122102_install_episodes_uploader_hint_en.xml');
        $this->assertStringContainsString('-- UNA-Migration-Scope: install', $sEnMigration);
        $this->assertStringContainsString('<string_add name="_bx_podcasts_uploader_html5_default_message"><![CDATA[Drop video or audio files here to upload or click here to select files]]></string_add>', $sEnMigration);

        $sRuMigration = self::read('modules/boonex/russian/migrations/2026122102_install_episodes_uploader_hint_ru.xml');
        $this->assertStringContainsString('category="Podcasts"', $sRuMigration);
        $this->assertStringContainsString('<string_add name="_bx_podcasts_uploader_html5_default_message">', $sRuMigration);
        $this->assertStringContainsString('_bx_podcasts_uploader_html5_default_message', self::read('modules/boonex/russian/data/langs/bx_podcasts/ru.xml'));
    }
}
