<?php

class GuestCoverLinkTest extends BxDolTestCase
{
    public function testProfileCoverPreloadIsConditionalAndPreservesTheImageUrl(): void
    {
        $sRoot = BX_DIRECTORY_PATH_ROOT . 'modules/boonex/artificer/data/template/';
        $sUrl = '/image_transcoder.php?o=cover&h=abc';
        $oTemplate = BxDolTemplate::getInstance();
        foreach (['mod_profile', 'mod_groups'] as $sModule) {
            $sTemplate = file_get_contents($sRoot . $sModule . '/cover.html');
            $this->assertSame(1, preg_match('~<bx_if:preload_cover>.*?</bx_if:preload_cover>~s', $sTemplate, $aMatch));
            foreach ([true, false] as $bPreload) {
                $aVars = ['bx_if:preload_cover' => [
                    'condition' => $bPreload,
                    'content' => ['preload_url' => htmlspecialchars_adv($sUrl)]
                ]];
                $this->assertNotFalse($oTemplate->_compileContent($aMatch[0], '$aVars', 0, $aVars));
                $sHtml = $oTemplate->parseHtmlByContent($aMatch[0], $aVars);
                if (!$bPreload) {
                    $this->assertSame('', $sHtml);
                    continue;
                }
                $this->assertStringContainsString('rel="preload" as="image" fetchpriority="high"', $sHtml);
                $this->assertStringContainsString('href="/image_transcoder.php?o=cover&amp;h=abc"', $sHtml);
            }
            $this->assertStringNotContainsString('rel="preload"', file_get_contents($sRoot . $sModule . '/cover_block.html'));
        }
    }

    public function testClosedProfilePictureCanDeferLoadingWithoutLosingThePopupSource(): void
    {
        $sTemplate = file_get_contents(BX_DIRECTORY_PATH_ROOT . 'modules/base/profile/template/image_popup.html');
        $oTemplate = BxDolTemplate::getInstance();
        foreach ([true, false] as $bLazy) {
            $aVars = [
                'image_url' => '/picture.png',
                'title_attr' => 'Author',
                'bx_if:lazy_picture' => ['condition' => $bLazy, 'content' => [true]],
            ];
            $this->assertNotFalse($oTemplate->_compileContent($sTemplate, '$aVars', 0, $aVars));
            $sHtml = $oTemplate->parseHtmlByContent($sTemplate, $aVars);
            $this->assertStringContainsString(' src="/picture.png" alt="Author"', $sHtml);
            $this->assertSame($bLazy, str_contains($sHtml, ' loading="lazy" '));
            $this->assertStringContainsString('data-image-action hidden', $sHtml);
            $this->assertStringNotContainsString('href=', $sHtml);
        }
    }

    public function testAttachmentPreviewWaitsForTheDisplayedImage(): void
    {
        foreach (['', 'bx-spf-attachment-popup-img'] as $sClass) {
            $sHtml = BxDolTemplate::getInstance()->parseHtmlByName('popup_attachment_image.html', [
                'image_class' => $sClass,
                'title_attr' => bx_html_attribute('Photo "1"'),
            ]);
            $this->assertStringContainsString('class="' . $sClass . '"', $sHtml);
            $this->assertStringContainsString('data-image-action hidden', $sHtml);
            $this->assertStringContainsString('rel="noopener noreferrer"', $sHtml);
            $this->assertStringNotContainsString('href=', $sHtml);
            $this->assertStringNotContainsString('src=', $sHtml);
        }
    }

    public function testCoverLinksOnlyNavigateToAvailableDestinations(): void
    {
        $sRoot = __DIR__ . '/../../../modules/boonex/artificer/data/template/';
        foreach(['mod_profile', 'mod_groups'] as $sModule) {
            foreach(['cover.html', 'cover_block.html'] as $sFile) {
                $sTemplate = file_get_contents($sRoot . $sModule . '/' . $sFile);
                $this->assertSame(1, preg_match('~<bx_if:picture_link><a class="bx-base-pofile-cover-thumb.*?</a></bx_if:picture_link_end>~s', $sTemplate, $aMatch));
                foreach(['', '/edit', '/picture'] as $sHref) {
                    $aVars = [
                        'bx_if:picture_link' => [
                            'condition' => $sHref !== '',
                            'content' => [
                                'href' => $sHref,
                                'bx_if:is_avatar' => [
                                    'condition' => $sHref === '/picture',
                                    'content' => ['picture_popup_id' => 'popup'],
                                ],
                            ],
                        ],
                        'bx_if:picture_link_end' => ['condition' => $sHref !== '', 'content' => [true]],
                        'letter' => 'A',
                    ];
                    $oTemplate = BxDolTemplate::getInstance();
                    $this->assertNotFalse($oTemplate->_compileContent($aMatch[0], '$aVars', 0, $aVars));
                    $sLink = $oTemplate->parseHtmlByContent($aMatch[0], $aVars);
                    $this->assertStringContainsString('>A</p>', $sLink);
                    $this->assertSame($sHref !== '' ? 1 : 0, preg_match_all('/<a\b/', $sLink));
                    $this->assertSame($sHref !== '' ? 1 : 0, preg_match_all('~</a>~', $sLink));
                    $this->assertStringNotContainsString('javascript:', $sLink);
                    $this->assertSame($sHref !== '' ? 1 : 0, preg_match_all('/\\bhref=/', $sLink));
                    if($sHref !== '')
                        $this->assertStringContainsString('href="' . $sHref . '"', $sLink);
                    if($sHref === '/picture' && !($sModule === 'mod_groups' && $sFile === 'cover.html')) {
                        $this->assertStringContainsString('dolPopupImage(this.href', $sLink);
                        $this->assertStringContainsString('event.preventDefault()', $sLink);
                    }
                    else
                        $this->assertStringNotContainsString('onclick=', $sLink);
                }
            }
        }
    }
}
