<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ChannelsTopLevelTest extends BxDolIntegrationTestCase
{
    public function testCanonicalUrlResolvesToTheTopLevelPage(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_channels'))
            $this->markTestSkipped('bx_channels is not enabled.');

        $aPage = BxDolPageQuery::getPageObject('bx_channels_toplevel');
        $this->assertIsArray($aPage);
        parse_str(parse_url($aPage['url'], PHP_URL_QUERY), $aQuery);
        $this->assertSame($aPage['uri'], $aQuery['i'] ?? null);
        $this->assertSame($aPage['object'], BxDolPageQuery::getPageObjectNameByURI($aQuery['i']));
    }
}
