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

    public function testTextCoverPassesItsConfiguredStorageOnlyWhenAvailable(): void
    {
        $oModule = new class extends BxBaseModTextModule {
            public $_oConfig;

            public function __construct()
            {
                $this->_bIsApi = false;
                $this->_oConfig = new class {
                    public $CNF = ['FIELD_THUMB' => 'thumb', 'OBJECT_STORAGE' => 'entry_covers'];

                    public function getImageUrl($iId, $aTranscoders)
                    {
                        return '/image/' . $iId;
                    }
                };
            }

            public function images($iThumb)
            {
                return $this->_getImagesForTimelinePost([], ['thumb' => $iThumb], '/post');
            }
        };

        $this->assertSame('entry_covers', $oModule->images(1)[0]['cover_storage']);
        $this->assertArrayNotHasKey('cover_transcoder', $oModule->images(1)[0]);
        $oModule->_oConfig->CNF['OBJECT_IMAGES_TRANSCODER_COVER'] = 'entry_big';
        $this->assertSame('entry_big', $oModule->images(1)[0]['cover_transcoder']);
        $this->assertSame([], $oModule->images(0));
        unset($oModule->_oConfig->CNF['OBJECT_STORAGE']);
        $this->assertArrayNotHasKey('cover_storage', $oModule->images(1)[0]);
    }

    public function testStandaloneGuestCoverReservesOnlyPublicStoredDimensions(): void
    {
        $oQuery = $this->createMock(BxDolStorageQuery::class);
        $oQuery->expects($this->exactly(4))->method('getFileById')->with(1)->willReturnOnConsecutiveCalls(
            ['dimensions' => '1200x436', 'private' => 0],
            ['dimensions' => '1200x436', 'private' => 1],
            ['dimensions' => '0x436', 'private' => 0],
            false
        );
        $sKey = 'BxDolStorage!timeline_test_cover';
        $GLOBALS['bxDolClasses'][$sKey] = new class($oQuery) extends BxDolStorage {
            public function __construct($oQuery)
            {
                $this->_oDb = $oQuery;
            }
        };
        try {
            $oTranscoder = $this->createMock(BxDolTranscoderImage::class);
            $oTranscoder->expects($this->once())->method('getReadyMobileImageUrl')
                ->with(1, $this->image(1)['src_orig'])->willReturn('https://example.test/ready.jpg');
            $GLOBALS['bxDolClasses']['BxDolTranscoder!timeline_test_big'] = $oTranscoder;
            $aImage = $this->image(1) + ['cover_storage' => 'timeline_test_cover', 'cover_transcoder' => 'timeline_test_big'];
            $aItem = ['view' => BX_TIMELINE_VIEW_ITEM];
            [$s] = $this->images([$aImage], 'Cover', $aItem);
            $this->assertStringContainsString('width="1200"', $s);
            $this->assertStringContainsString('height="436"', $s);
            $this->assertStringContainsString('sizes="100vw"', $s);

            $this->assertStringContainsString('fetchpriority="high"', $s);
            $this->assertStringContainsString('ready.jpg 1200w', $s);
            $this->assertStringNotContainsString('1-1200.jpg 1200w', $s);
            foreach (['private', 'invalid', 'missing'] as $sReason) {
                [$s] = $this->images([$aImage], 'Cover', $aItem);
                $this->assertStringNotContainsString('fetchpriority=', $s, $sReason);
                $this->assertStringContainsString('1-1200.jpg 1200w', $s, $sReason);
                $this->assertStringNotContainsString(' width=', $s, $sReason);
                $this->assertStringNotContainsString(' height=', $s, $sReason);
            }

            // Neither the feed nor a gallery should add per-image lookups.
            $this->images([$aImage]);
            $this->images([$aImage, $this->image(2)], '', $aItem);
            $this->images([$aImage], '', $aItem, ['layout' => BX_TIMELINE_ML_GALLERY]);
        } finally {
            unset($GLOBALS['bxDolClasses'][$sKey], $GLOBALS['bxDolClasses']['BxDolTranscoder!timeline_test_big']);
        }
    }

    public function testGuestBylineKeepsTheFullInstantForLocalFormatting(): void
    {
        $oModule = BxDolModule::getInstance('bx_timeline');
        $oMenu = clone BxDolMenu::getObjectInstance($oModule->_oConfig->getObject('menu_item_meta'));
        $iAdded = strtotime('2026-10-31 08:14:33 UTC');
        $oMenu->setEvent(['id' => 42, $oModule->_oConfig->CNF['FIELD_ADDED'] => $iAdded]);
        $sDate = $this->bxCallProtectedArgs($oMenu, '_getMenuItemDate', [[]]);
        $this->assertStringContainsString('datetime="' . bx_time_utc($iAdded) . '"', $sDate);
        $this->assertStringContainsString('data-bx-format="' . bx_html_attribute(getParam(BX_FORMAT_DATE)) . '"', $sDate);
        $this->assertStringContainsString('data-bx-autoformat="' . (int)getParam('sys_format_timeago') . '"', $sDate);
        $this->assertStringContainsString('>2026-10-31</time>', $sDate);
    }

    public function testFeedDefersPhotosButKeepsTheOpeningItemPhotoEager(): void
    {
        $aImages = [$this->image(1), $this->image(2)];
        foreach ($this->images($aImages) as $sImage)
            $this->assertStringContainsString('loading="lazy"', $sImage);

        [$sFirst, $sNext] = $this->images($aImages, '', ['view' => BX_TIMELINE_VIEW_ITEM]);
        $this->assertStringNotContainsString('loading=', $sFirst);
        $this->assertStringContainsString('loading="lazy"', $sNext);
    }

    public function testInlineImagesKeepExistingPreferencesAndEscapedText(): void
    {
        $sText = '<p><img src="/one" alt="A &amp; B"><img src="/two" loading="eager">&lt;img src="/three"&gt;</p>';
        $sHtml = $this->bxCallProtectedArgs($this->_oTemplate, '_prepareTextForOutput', [$sText, 0]);
        $this->assertSame(1, substr_count($sHtml, 'loading="lazy"'));
        $this->assertStringContainsString('loading="eager"', $sHtml);
        $this->assertStringContainsString('alt="A &amp; B"', $sHtml);
        $this->assertStringContainsString('&lt;img', $sHtml);
        $this->assertStringNotContainsString('loading="lazy"', bx_process_output($sText, BX_DATA_HTML));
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

    public function testOnlyOpeningGuestSlideUsesTheReadyMobileCopy(): void
    {
        $sName = BxDolModule::getInstance('bx_timeline')->_oConfig->getObject('transcoder_photos_big');
        $sKey = 'BxDolTranscoder!' . $sName;
        $oOriginal = $GLOBALS['bxDolClasses'][$sKey] ?? null;
        $oImage = $this->createMock(BxDolTranscoderImage::class);
        $oImage->expects($this->once())->method('getReadyMobileImage')
            ->with(1, $this->image(1)['src_orig'])->willReturn(['url' => 'https://example.test/ready.jpg', 'width' => 0]);
        $GLOBALS['bxDolClasses'][$sKey] = $oImage;
        try {
            $aImages = [$this->image(1), $this->image(2)];
            [$sFirst, $sSecond] = $this->images($aImages, '', ['view' => BX_TIMELINE_VIEW_ITEM]);
            $this->assertStringContainsString('ready.jpg 1200w', $sFirst);
            $this->assertStringContainsString('1-500.jpg 500w', $sFirst);
            $this->assertStringContainsString('2-1200.jpg 1200w', $sSecond);
            $this->assertStringContainsString('1-1200.jpg 1200w', $this->images($aImages)[0]);
        } finally {
            if($oOriginal)
                $GLOBALS['bxDolClasses'][$sKey] = $oOriginal;
            else
                unset($GLOBALS['bxDolClasses'][$sKey]);
        }
    }

    public function testOpeningSlideUsesOnlyDistinctMeasuredPublicCopies(): void
    {
        $oConfig = BxDolModule::getInstance('bx_timeline')->_oConfig;
        $sBig = 'BxDolTranscoder!' . $oConfig->getObject('transcoder_photos_big');
        $sMedium = 'BxDolTranscoder!' . $oConfig->getObject('transcoder_photos_medium');
        $aSaved = array_intersect_key($GLOBALS['bxDolClasses'], [$sBig => true, $sMedium => true]);
        $oBig = $this->createMock(BxDolTranscoderImage::class);
        $oMedium = $this->createMock(BxDolTranscoderImage::class);
        $oBig->expects($this->exactly(5))->method('getReadyMobileImage')->with(1, $this->image(1)['src_orig'])
            ->willReturn(['url' => '/full.jpg', 'width' => 912]);
        $oMedium->expects($this->exactly(5))->method('getReadyMobileImage')->with(1, $this->image(1)['src_medium'])
            ->willReturnOnConsecutiveCalls(['url' => '/mid.jpg', 'width' => 573], false, ['url' => '/mid.jpg', 'width' => 0],
                ['url' => '/mid.jpg', 'width' => 912], ['url' => '/mid.jpg', 'width' => 1040]);
        $GLOBALS['bxDolClasses'][$sBig] = $oBig;
        $GLOBALS['bxDolClasses'][$sMedium] = $oMedium;
        try {
            $aImages = [$this->image(1), $this->image(2)];
            $aItem = ['view' => BX_TIMELINE_VIEW_ITEM];
            [$sFirst, $sSecond] = $this->images($aImages, '', $aItem);
            $this->assertStringContainsString('src="/mid.jpg"', $sFirst);
            $this->assertStringContainsString('srcset="/mid.jpg 573w, /full.jpg 912w"', $sFirst);
            $this->assertStringContainsString('sizes="calc(100vw - 2rem - 1.5rem)"', $sFirst);
            $this->assertStringContainsString('fetchpriority="high"', $sFirst);
            $this->assertStringContainsString('sizes="100vw"', $sSecond);
            $this->assertStringNotContainsString('/mid.jpg', $sSecond);
            foreach(['unavailable', 'unknown', 'equal', 'larger'] as $sCase) {
                [$s] = $this->images($aImages, '', $aItem);
                $this->assertStringContainsString('src="https://example.test/1-500.jpg"', $s, $sCase);
                $this->assertStringContainsString('sizes="100vw"', $s, $sCase);
                $this->assertStringContainsString('1-500.jpg 500w', $s, $sCase);
                $this->assertStringContainsString('/full.jpg 1200w', $s, $sCase);
            }
        } finally {
            unset($GLOBALS['bxDolClasses'][$sBig], $GLOBALS['bxDolClasses'][$sMedium]);
            $GLOBALS['bxDolClasses'] += $aSaved;
        }
    }

    public function testOnlyGuestItemGalleryPrioritizesFirstSlide(): void
    {
        $aImages = [$this->image(1), $this->image(2)];
        $aItem = ['view' => BX_TIMELINE_VIEW_ITEM];
        [$sFirst, $sSecond] = $this->images($aImages, '', $aItem);
        $this->assertStringContainsString('fetchpriority="high"', $sFirst);
        $this->assertStringContainsString('fetchpriority="low"', $sSecond);
        $this->assertStringContainsString('2-1200.jpg 1200w', $sSecond);

        foreach ([$this->images($aImages), $this->images([$this->image(1)], '', $aItem),
            $this->images($aImages, '', $aItem, ['layout' => BX_TIMELINE_ML_SHOWCASE])] as $aOther)
            foreach ($aOther as $sOther)
                $this->assertStringNotContainsString('fetchpriority=', $sOther);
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
