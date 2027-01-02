<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class HashtagFragmentTest extends BxDolIntegrationTestCase
{
    private function parse(string $sText): string
    {
        $oMeta = $this->getMockBuilder(BxDolMetatags::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['keywordsGet'])
            ->getMock();
        $oMeta->expects($this->once())->method('keywordsGet')->willReturn(['Dolphin_Migration_Tool', 'Guide']);
        return $oMeta->keywordsParse(1, $sText);
    }

    public function testCommentLinkWithTheSameFragmentAsAHashtag(): void
    {
        $sOriginal = bx_linkify_html('https://example.org/page/Start-Guide-Setup#Dolphin_Migration_Tool');
        $this->assertSame($sOriginal, $this->parse($sOriginal));
        $sUrl = 'https://example.org/page/Start-Guide-Setup/#Dolphin_Migration_Tool';
        $sLink = bx_linkify_html($sUrl);
        $this->assertStringContainsString($sUrl, $sLink);
        $this->assertSame($sLink, $this->parse($sLink));
        $sResult = $this->parse($sLink . ' #Dolphin_Migration_Tool');
        $this->assertStringStartsWith($sLink . ' ', $sResult);
        $this->assertSame(1, substr_count($sResult, 'class="bx-tag-link"'));
    }

    public function testLinksAndAttributesAreNotHashtags(): void
    {
        $sHtml = '<a title="Help > #Guide" href="#Guide"><b>#Guide</b></a><span title="#Guide">Text</span>';
        $this->assertSame($sHtml, $this->parse($sHtml));
        $this->assertSame('https://example.org/#Guide', $this->parse('https://example.org/#Guide'));
    }

    public function testHashtagsAtTextBoundariesAndInEditorMarkup(): void
    {
        $this->assertSame('#Guide_book', $this->parse('#Guide_book'));
        $sHtml = '#Guide <em>#Guide</em> <a class="bx-tag-link" href="#Guide">#Guide</a>';
        $sResult = $this->parse($sHtml);
        $this->assertSame(3, substr_count($sResult, 'class="bx-tag-link"'));
        $this->assertStringContainsString('<em><a class="bx-tag-link"', $sResult);
    }
}
