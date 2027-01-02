<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class StickyColumnAssetsTest extends BxDolIntegrationTestCase
{
    public function testOnlyStickyLayoutsLoadTheSidebarLibrary(): void
    {
        $oTemplate = BxDolTemplate::getInstance();
        $aOriginal = $this->bxGetProtected($oTemplate, 'aPage');
        $aObject = BxDolPageQuery::getPageObject('sys_about');
        $oAddAssets = new ReflectionMethod(BxBasePage::class, '_addJsCss');
        try {
            foreach ([0, 1, 0] as $iSticky) {
                $aFresh = $aOriginal;
                $aFresh['js_compiled'] = [];
                $this->bxSetProtected($oTemplate, 'aPage', $aFresh);
                $aObject['sticky_columns'] = $iSticky;
                $oPage = new BxBasePage($aObject, $oTemplate);
                $oAddAssets->invoke($oPage);
                $aFiles = array_map('basename', $oTemplate->getIncludedUrls('js_compiled'));
                $this->assertContains('BxDolPage.js', $aFiles);
                $this->assertSame((bool)$iSticky, in_array('theia-sticky-sidebar.umd.js', $aFiles, true));
            }
        } finally {
            $this->bxSetProtected($oTemplate, 'aPage', $aOriginal);
        }
    }

    public function testOnlyPageSwapsRefreshTheCurrentStickySetting(): void
    {
        $aServer = $_SERVER;
        $aObject = BxDolPageQuery::getPageObject('sys_about');
        try {
            $_SERVER['HTTP_HX_REQUEST'] = 'true';
            foreach ([0, 1] as $iSticky) {
                $aObject['sticky_columns'] = $iSticky;
                $oPage = new BxBasePage($aObject, BxDolTemplate::getInstance());
                foreach (['bx-content-wrapper', 'div#bx-content-with-cover-wrapper', 'bx-content-with-submenu-wrapper'] as $sTarget) {
                    $_SERVER['HTTP_HX_TARGET'] = $sTarget;
                    $this->assertStringContainsString('.setStickyColumns(' . json_encode((bool)$iSticky) . ')', $oPage->getJsScript());
                }
                $_SERVER['HTTP_HX_TARGET'] = 'bx-content-preload';
                $this->assertStringNotContainsString('.setStickyColumns(', $oPage->getJsScript());
            }
        } finally {
            $_SERVER = $aServer;
        }
    }
}
