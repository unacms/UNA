<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class BareDomainLinksTest extends BxDolIntegrationTestCase
{
    public function testMessengerRestoresSimpleLinksWithoutEmbeds(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_messenger'))
            $this->markTestSkipped('Messenger is not installed.');

        $oConfig = BxDolModule::getInstance('bx_messenger')->_oConfig;
        $this->_checkLinks(static fn($sText) => $oConfig->bx_linkify($sText));
    }

    public function testTimelineRendersLinksWithoutFetchingAnAttachment(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_timeline'))
            $this->markTestSkipped('Timeline is not installed.');

        $oTemplate = BxDolModule::getInstance('bx_timeline')->_oTemplate;
        if ($oTemplate instanceof BxDolModuleProxy)
            $oTemplate = (new ReflectionProperty($oTemplate, '_oProxifiedObject'))->getValue($oTemplate);

        $oMethod = new ReflectionMethod($oTemplate, '_prepareTextForOutput');
        $this->_checkLinks(static fn($sText) => $oMethod->invoke($oTemplate, $sText));
    }

    public function testOtherHtmlKeepsExistingBehaviour(): void
    {
        $this->assertSame('boonex.com', bx_process_output('boonex.com', BX_DATA_HTML));
    }

    private function _checkLinks(callable $fRender): void
    {
        $sText = '<p>Café (boonex.com), sub.una.io/path?a=2&amp;b=3. Example.ORG.</p>';
        $sOutput = $fRender($sText);
        $this->assertSame(3, mb_substr_count($sOutput, 'href="https://'));
        $this->assertStringContainsString('href="https://boonex.com"', $sOutput);
        $this->assertStringContainsString('>boonex.com</a>),', $sOutput);
        $this->assertStringContainsString('href="https://sub.una.io/path?a=2&amp;b=3"', $sOutput);
        $this->assertStringContainsString('>Example.ORG</a>.', $sOutput);
        $this->assertSame(strip_tags($sText), strip_tags($sOutput));
        $this->assertSame($sOutput, $fRender($sOutput));
        $this->assertStringNotContainsString('href=', bx_linkify_embeded_strip_plain($sOutput));

        $sOther = '<b title="example.org">hello</b> <a href="/profile"><b>example.org</b></a> <code>test.org</code> <pre>una.io</pre> user@example.com next.js example.com.invalid /relative.org @user.net';
        $sOutput = $fRender($sOther);
        $this->assertStringNotContainsString('https://', $sOutput);
        $this->assertStringContainsString('href="mailto:user@example.com"', $sOutput);
        $this->assertStringContainsString('href="/profile"', $sOutput);
    }
}
