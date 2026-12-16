<?php

class BxForumTemplateTest extends BxDolTestCase
{
    public function testDiscussionBreadcrumbKeepsTheConfiguredCategoryRouteOnlyForNamedCategories(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_forum'))
            $this->markTestSkipped('Discussions is not enabled.');

        $oModule = BxDolModule::getInstance('bx_forum');
        $aConfig = $oModule->_oConfig->CNF;
        $aEntry = ['id' => 42, 'title' => 'Sample discussion', 'cat' => -99999];
        $sHtml = $oModule->_oTemplate->entryBreadcrumb($aEntry);
        $this->assertStringContainsString('Sample discussion', $sHtml);
        $this->assertStringNotContainsString('category=-99999', $sHtml);
        $this->assertDoesNotMatchRegularExpression('~<a\b[^>]*>\s*</a>~i', $sHtml);

        $oCategory = BxDolCategory::getObjectInstance($aConfig['OBJECT_CATEGORY']);
        $aEntry['cat'] = 1;
        $sHtml = $oModule->_oTemplate->entryBreadcrumb($aEntry);
        $sRoute = BxDolPermalinks::getInstance()->permalink('page.php?i=' . $aConfig['URI_CATEGORY_ENTRIES']);
        $this->assertStringContainsString(bx_append_url_params($sRoute, ['category' => 1]), $sHtml);
        $this->assertStringContainsString($oCategory->getCategoryTitle(1), $sHtml);
    }
}
