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
}
