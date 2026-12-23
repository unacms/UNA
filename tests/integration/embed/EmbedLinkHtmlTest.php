<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * The link card shows a page's title, description and domain as plain text and its addresses as
 * attribute values, whatever characters the page uses. The data comes from a stub, as it would from a
 * stored row, and nothing is fetched or stored.
 */
#[Group('integration')]
class EmbedLinkHtmlTest extends BxDolIntegrationTestCase
{
    protected function getEmbed(array $aData): BxTemplEmbedSystem
    {
        $aObject = BxDolEmbedQuery::getObject('sys_system');
        $this->assertIsArray($aObject);

        $oEmbed = new class($aObject, null) extends BxTemplEmbedSystem {
            public $aData = [];
            public function getData($sUrl, $sTheme, $bForcedly = false)
            {
                return $this->aData;
            }
        };
        $oEmbed->aData = $aData;

        return $oEmbed;
    }

    public function testPageTextIsShownAsText(): void
    {
        $sHtml = $this->getEmbed([
            'url' => 'https://example.com/?q="quoted"',
            'domain' => 'example.com',
            'title' => '<b>Bold</b> title',
            'description' => 'Use <br> for a line break',
        ])->getLinkHTML('https://example.com/');

        $this->assertStringContainsString('<b>&lt;b&gt;Bold&lt;/b&gt; title</b>', $sHtml);
        $this->assertStringContainsString('Use &lt;br&gt; for a line break', $sHtml);
        $this->assertStringContainsString('href="https://example.com/?q=&quot;quoted&quot;"', $sHtml);
    }

    public function testEntitiesAreNotEncodedTwice(): void
    {
        $sHtml = $this->getEmbed([
            'url' => 'https://example.com/?a=1&b=2',
            'domain' => 'example.com',
            'title' => 'Tom &amp; Jerry',
            'description' => 'Fish & chips',
        ])->getLinkHTML('https://example.com/');

        $this->assertStringContainsString('<b>Tom &amp; Jerry</b>', $sHtml);
        $this->assertStringContainsString('Fish &amp; chips', $sHtml);
        $this->assertStringContainsString('href="https://example.com/?a=1&amp;b=2"', $sHtml);
    }
}
