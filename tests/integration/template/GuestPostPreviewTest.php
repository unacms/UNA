<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class GuestPostPreviewTest extends BxDolIntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->bxBecomeGuest();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts'))
            $this->markTestSkipped('Posts is not installed.');
    }

    private function preview(string $sText, string $sAbstract = ''): string
    {
        $oModule = BxDolModule::getInstance('bx_posts');
        return $oModule->_oTemplate->getUnitSummary(['abstract' => $sAbstract], 'Test', $sText, '/');
    }

    public function testGeneratedPreviewKeepsBlockBoundariesAndInlineWords(): void
    {
        $sHtml = '<p>dinner.</p><h3>Morning in Alfama</h3><p>Catch <strong>Tr</strong>am 28<br>Café</p>';
        $this->assertSame('dinner. Morning in Alfama Catch Tram 28 Café', $this->preview($sHtml));
    }

    public function testAuthorAbstractStillTakesPrecedence(): void
    {
        $this->assertSame('Handwritten preview', $this->preview('<p>Body</p>', 'Handwritten preview'));
    }

    public function testSpaceCountsTowardConfiguredLimitBeforeReadMore(): void
    {
        $sLimit = getParam('bx_posts_summary_chars');
        try {
            setParam('bx_posts_summary_chars', '7');
            $sPreview = $this->preview('<p>Café</p><p>two</p>');
            $this->assertSame('Café tw', trim(strip_tags($sPreview)));
            $this->assertStringContainsString('href="/"', $sPreview);
            $this->assertStringNotContainsString('<p>', $sPreview);
        } finally {
            setParam('bx_posts_summary_chars', $sLimit);
        }
    }
}
