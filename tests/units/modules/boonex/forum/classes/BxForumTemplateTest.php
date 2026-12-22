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

    public function testGuestContextOmitsMissingProfile(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_forum')) {
            $this->markTestSkipped('Discussions is not enabled.');
        }

        $oModule = BxDolModule::getInstance('bx_forum');
        $sClass = $oModule->_oTemplate->getClassName();
        $aRequest = $_GET;
        try {
            $_GET['api'] = 1;
            $oTemplate = new $sClass($oModule->_oConfig, $oModule->_oDb);
            $sField = $oModule->_oConfig->CNF['FIELD_ALLOW_VIEW_TO'];
            $this->assertSame('', $oTemplate->entryContext([$sField => -PHP_INT_MAX]));
        }
        finally {
            $_GET = $aRequest;
        }
    }

    public function testGuestPollExposesOnlyQuestionAndChoices(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_forum')) {
            $this->markTestSkipped('Discussions is not enabled.');
        }

        $oModule = BxDolModule::getInstance('bx_forum');
        $sClass = $oModule->_oTemplate->getClassName();
        $oTemplate = (new ReflectionClass($sClass))->newInstanceWithoutConstructor();
        $oMethod = new ReflectionMethod($oTemplate, '_getGuestPoll');
        $aPoll = $oMethod->invoke($oTemplate, ['id' => 12, 'text' => 'Which day?', 'author_id' => 42], [
            ['id' => 33, 'title' => 'Friday', 'votes' => 2],
            ['id' => 34, 'title' => 'Saturday', 'votes' => 1],
        ], $oModule->_oConfig->CNF);

        $this->assertSame([
            'id' => 12,
            'title' => 'Which day?',
            'subentries' => [
                ['id' => 33, 'title' => 'Friday'],
                ['id' => 34, 'title' => 'Saturday'],
            ],
        ], $aPoll);
    }
}
