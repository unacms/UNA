<?php

class GuestCoverLinkTest extends BxDolTestCase
{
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
