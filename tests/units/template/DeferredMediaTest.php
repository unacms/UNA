<?php

class DeferredMediaTest extends BxDolTestCase
{
    public function testCommentPreviewsUseLazySourcesAndKeepFullLinks(): void
    {
        $aRows = [];
        foreach (['image', 'file'] as $sType) {
            $aFile = ['file' => '/full-' . $sType, 'file_id' => 42, 'preview' => '/thumb-' . $sType, 'w' => 640, 'h' => 480];
            $aRows[] = [
                'style_prefix' => 'bx-cmt',
                'bx_if:show_image' => ['condition' => $sType === 'image', 'content' => $aFile],
                'bx_if:show_file' => ['condition' => $sType === 'file', 'content' => $aFile],
            ];
        }

        $sHtml = BxDolTemplate::getInstance()->parseHtmlByName('comment_attachments.html', ['bx_repeat:attached' => $aRows]);
        $oDoc = new DOMDocument();
        $oDoc->loadHTML($sHtml, LIBXML_NONET);
        $aLinks = $oDoc->getElementsByTagName('a');
        $this->assertSame(2, $aLinks->length);
        foreach (['image', 'file'] as $i => $sType) {
            $oLink = $aLinks->item($i);
            $oImg = $oLink->getElementsByTagName('img')->item(0);
            $this->assertSame('/full-' . $sType, $oLink->getAttribute('href'));
            $this->assertNotEmpty($oLink->getAttribute('title'));
            $this->assertSame('/thumb-' . $sType, $oImg->getAttribute('src'));
            $this->assertSame('lazy', $oImg->getAttribute('loading'));
            $this->assertFalse($oImg->hasAttribute('style'));
        }
        $this->assertSame('/full-image', $aLinks->item(0)->getAttribute('data-pswp-src'));
        $this->assertSame('640', $aLinks->item(0)->getAttribute('data-pswp-width'));
        $this->assertSame('480', $aLinks->item(0)->getAttribute('data-pswp-height'));
        $this->assertFalse($aLinks->item(1)->hasAttribute('data-pswp-src'));
    }

    public function testEmbeddedFramesDeferTheirDocumentWithoutRemovingItsSource(): void
    {
        $sRoot = BX_DIRECTORY_PATH_ROOT;
        $aFiles = [$sRoot . 'template/embed.html', $sRoot . 'modules/base/general/template/poll_items_embed.html'];
        foreach (['embed.html', 'embed_media.html', 'unit_embed.html'] as $sName) {
            $aFiles = array_merge($aFiles, glob($sRoot . 'modules/*/*/template/' . $sName));
        }
        foreach ($aFiles as $sFile) {
            $sHtml = file_get_contents($sFile);
            if (!str_contains($sHtml, '<iframe ')) {
                continue;
            }
            $this->assertMatchesRegularExpression('/<iframe [^>]*loading="lazy"[^>]*>/', $sHtml, $sFile);
            $this->assertMatchesRegularExpression('/<iframe [^>]*src="__(embed_)?url__"/', $sHtml, $sFile);
        }
    }
}
