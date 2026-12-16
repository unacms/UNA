<?php

class AlbumsMediaHistoryTest extends BxDolTestCase
{
    public function testPublicViewerDoesNotRequestLegacyHistory(): void
    {
        $sPage = file_get_contents(BX_DIRECTORY_PATH_MODULES . 'boonex/albums/classes/BxAlbumsPageMedia.php');
        $this->assertSame(1, substr_count($sPage, "'history.js'"));
        $this->assertSame(1, substr_count($sPage, "'history.adapter.jquery.js'"));
        $this->assertMatchesRegularExpression(
            "/if \\(isLogged\\(\\)\\)\\s+[^;]+addJs\\(\\['history[.]js', 'history[.]adapter[.]jquery[.]js'\\]\\);\\s+[^;]+addJs\\(\\[[^;]+?'media_view[.]js'/",
            $sPage
        );
    }

    public function testAlbumNavigationAndHistory(): void
    {
        $sNode = trim((string)shell_exec('command -v node 2>/dev/null'));
        if ($sNode !== '') {
            $sTest = __DIR__ . '/albums_media_history.test.mjs';
            exec(escapeshellarg($sNode) . ' --test ' . escapeshellarg($sTest) . ' 2>&1', $aOutput, $iCode);
            $this->assertSame(0, $iCode, implode("\n", $aOutput));
            return;
        }

        $sJs = file_get_contents(BX_DIRECTORY_PATH_MODULES . 'boonex/albums/js/media_view.js');
        $this->assertStringContainsString("on('popstate.bxAlbums'", $sJs);
        $this->assertStringContainsString("!$('.bx-albums-media-view').length", $sJs);
        $this->assertStringContainsString('oState.htmx', $sJs);
        $this->assertStringContainsString('bx_albums_reload_page(location.href, document.title, false)', $sJs);
    }
}
