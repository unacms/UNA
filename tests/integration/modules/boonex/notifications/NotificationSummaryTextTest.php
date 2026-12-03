<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * A notification's summary is the content's text: a heading or a paragraph ends with a line
 * break, so "Summary" doesn't run into the text under it ("SummarySecurity issue").
 */
#[Group('integration')]
class NotificationSummaryTextTest extends BxDolIntegrationTestCase
{
    protected function text(string $sHtml): string
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_notifications'))
            $this->markTestSkipped('Notifications is not installed.');

        $oTemplate = BxDolModule::getInstance('bx_notifications')->_oTemplate;
        if ($oTemplate instanceof BxDolModuleProxy)
            $oTemplate = (new ReflectionProperty(BxDolModuleProxy::class, '_oProxifiedObject'))->getValue($oTemplate);
        return (new ReflectionMethod($oTemplate, '_getSummaryText'))->invoke($oTemplate, $sHtml);
    }

    public function testBlocksEndWithALineBreak(): void
    {
        $this->assertSame("Summary\nSecurity issue: signing in.\nWhen a member…", $this->text('<h2>Summary</h2><p>Security issue: signing in.</p><p>When a member…</p>'));
    }

    public function testListsAndBreaks(): void
    {
        $this->assertSame("Steps\none\ntwo\nlast\nline", $this->text("<p>Steps</p>\n<ul>\n  <li>one</li>\n  <li>two</li>\n</ul>last<br>line"));
    }

    public function testInlineTagsKeepTheirText(): void
    {
        $this->assertSame('A bold word and a link.', $this->text('<p>A <b>bold</b> word and <a href="#">a link</a>.</p>'));
    }
}
