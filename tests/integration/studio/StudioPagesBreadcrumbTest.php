<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Studio > Pages: the app's breadcrumb leads to the app (builder_page.php). The builder keeps the URL of one of its
 * pages in its own property: BxDolStudioPage::$sPageUrl is the app's URL that getPageUrl() gives the breadcrumb.
 */
#[Group('integration')]
class StudioPagesBreadcrumbTest extends BxDolIntegrationTestCase
{
    public function testPagesBreadcrumbLeadsToTheApp(): void
    {
        $oBuilder = new BxTemplStudioBuilderPage('system', 'sys_about');

        $sUrl = $oBuilder->getPageUrl();
        $this->assertStringNotContainsString('%s', $sUrl);
        $this->assertStringEndsWith('builder_page.php', $sUrl);

        $aItem = (new ReflectionMethod($oBuilder, '_getPageBreadcrumbPageItem'))->invoke($oBuilder);
        $this->assertSame($sUrl, $aItem['link']);
    }

    public function testBuilderDoesNotRedeclareTheAppUrl(): void
    {
        foreach (['BxTemplStudioBuilderPage', 'BxBaseStudioBuilderPage'] as $sClass)
            $this->assertSame('BxDolStudioPage', (new ReflectionProperty($sClass, 'sPageUrl'))->getDeclaringClass()->getName(), $sClass);
    }
}
