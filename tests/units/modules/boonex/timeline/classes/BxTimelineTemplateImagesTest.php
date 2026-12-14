<?php

/**
 * Feed images: every image has an alt, which also names the link around it, and a valid `sizes`.
 */
class BxTimelineTemplateImagesTest extends BxDolTestCase
{
    protected $_oTemplate;

    protected function setUp(): void
    {
        bx_import('BxDolModule');
        $oModule = BxDolModule::getInstance('bx_timeline');
        if (!$oModule)
            $this->markTestSkipped('bx_timeline module is not installed.');

        $oTemplate = $oModule->_oTemplate;
        if ($oTemplate instanceof BxDolModuleProxy)
            $oTemplate = $this->bxGetProtected($oTemplate, '_oProxifiedObject', BxDolModuleProxy::class);

        $this->_oTemplate = $oTemplate;
    }

    private function images(array $aImages, string $sTitle = '', array $aBrowseParams = [], $mixedLayout = true): array
    {
        $aEvent = ['id' => 42, 'content' => ['title' => $sTitle]];
        $aBrowseParams = array_merge(['view' => 'timeline', 'type' => 'feed'], $aBrowseParams);

        $a = $this->bxCallProtectedArgs($this->_oTemplate, '_getTmplVarsImages', [$aImages, $mixedLayout, &$aEvent, &$aBrowseParams]);

        return array_map(fn($aItem) => $aItem['item'], $a['items']);
    }

    /**
     * The translated text. Fails when the key has no translation: `_t()` returns a missing key
     * unchanged, so comparing the output with another `_t()` call alone would accept it.
     */
    private function translated(string $sKey, ...$aArgs): string
    {
        $s = _t($sKey, ...$aArgs);
        $this->assertStringNotContainsString($sKey, $s, $sKey . ' has no translation in the site\'s language.');

        return $s;
    }

    private function image(int $i): array
    {
        return [
            'id' => $i,
            'src' => 'https://example.test/' . $i . '-300.jpg',
            'src_small' => 'https://example.test/' . $i . '-300.jpg',
            'src_medium' => 'https://example.test/' . $i . '-500.jpg',
            'src_orig' => 'https://example.test/' . $i . '-1200.jpg',
        ];
    }

    public function testSingleImageIsNamedAfterThePost(): void
    {
        [$s] = $this->images([$this->image(1)], 'Trip to the "lake"');

        $this->assertStringContainsString('alt="Trip to the &quot;lake&quot;"', $s);
        $this->assertMatchesRegularExpression('/^<a [^>]*><img [^>]*alt="[^"]+"/', $s, 'The image is the link\'s only content, so its alt names the link.');
    }

    public function testImageWithoutPostTitleStillHasAnAlt(): void
    {
        [$s] = $this->images([$this->image(1)]);

        $this->assertStringContainsString('alt="' . $this->translated('_bx_timeline_txt_image_alt') . '"', $s);
    }

    public function testSeveralImagesAreNumbered(): void
    {
        $a = $this->images([$this->image(1), $this->image(2), $this->image(3)], 'Trip');

        $this->assertStringContainsString('alt="' . $this->translated('_bx_timeline_txt_image_alt_title_n', 'Trip', 2, 3) . '"', $a[1]);

        $a = $this->images([$this->image(1), $this->image(2)]);
        $this->assertStringContainsString('alt="' . $this->translated('_bx_timeline_txt_image_alt_n', 2, 2) . '"', $a[1]);
    }

    public function testGalleryUsesTheWideImageCandidateOnDesktop(): void
    {
        foreach ([2, 3] as $iCount) {
            $aImages = array_map(fn($i) => $this->image($i), range(1, $iCount));
            foreach ($this->images($aImages) as $iIndex => $sImage) {
                $this->assertStringContainsString('sizes="100vw"', $sImage);
                $this->assertStringContainsString(($iIndex + 1) . '-1200.jpg 1200w', $sImage);
            }
        }
    }

    public function testOnlyPhotoInMixedGalleryStillUsesTheWholeSlide(): void
    {
        [$s] = $this->images([$this->image(1)], '', [], ['layout' => BX_TIMELINE_ML_GALLERY]);
        $this->assertStringContainsString('sizes="100vw"', $s);
        $this->assertStringContainsString(' 1200w', $s);
    }

    public function testSizesIsAValidSourceSizeList(): void
    {
        [$s] = $this->images([$this->image(1)]);

        $this->assertStringNotContainsString('sizes="100%"', $s, 'A percentage is not a valid source size; browsers fall back to 100vw.');
        $this->assertStringContainsString('sizes="(min-width: 768px) 500px, 100vw"', $s);
        $this->assertStringContainsString(' 1200w', $s);
    }
}
