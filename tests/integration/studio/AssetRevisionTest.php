<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class AssetRevisionTest extends BxDolIntegrationTestCase
{
    public function testAutomaticAssetCleanupKeepsPublicUrls(): void
    {
        $sRevision = (string)getParam('sys_revision');
        $sCss = getParam('sys_template_cache_css_enable');
        $sJs = getParam('sys_template_cache_js_enable');
        try {
            setParam('sys_template_cache_css_enable', 'on');
            setParam('sys_template_cache_js_enable', 'on');
            $sHash = bx_site_hash('test');
            $oCache = new BxDolCacheUtilities();
            foreach (['css', 'js'] as $sCache) {
                $this->assertSame(0, $oCache->clear($sCache)['code']);
                $this->assertSame($sHash, bx_site_hash('test'));
                $this->assertSame($sRevision, (string)getParam('sys_revision', false));
            }
        } finally {
            setParam('sys_template_cache_css_enable', $sCss);
            setParam('sys_template_cache_js_enable', $sJs);
            setParam('sys_revision', $sRevision);
        }
    }

    public function testAnUnsuccessfulRefreshDoesNotConsumeTheRevision(): void
    {
        $sRevision = (string)getParam('sys_revision');
        $oCache = new class extends BxDolCacheUtilities {
            public $iResult = 1;

            public function clear($sCache)
            {
                return ['code' => $this->iResult];
            }
        };

        try {
            $this->assertSame(1, $oCache->clearAndRefresh('css')['code']);
            $this->assertSame($sRevision, (string)getParam('sys_revision', false));
            $oCache->iResult = 0;
            $this->assertSame(0, $oCache->clearAndRefresh('js')['code']);
            $this->assertSame((int)$sRevision + 1, (int)getParam('sys_revision', false));
        } finally {
            setParam('sys_revision', $sRevision);
        }
    }

    public function testExplicitAssetClearsRefreshUrlsOnceAndOtherClearsKeepThem(): void
    {
        $sRevision = (string)getParam('sys_revision');
        $sCss = getParam('sys_template_cache_css_enable');
        $sJs = getParam('sys_template_cache_js_enable');
        $oCache = new BxDolCacheUtilities();
        try {
            setParam('sys_template_cache_css_enable', 'on');
            setParam('sys_template_cache_js_enable', '');
            $sHash = bx_site_hash('test');
            $this->assertFalse($oCache->clearAndRefresh('js'));
            setParam('sys_template_cache_js_enable', 'on');
            $this->assertSame(0, $oCache->clearAndRefresh('less')['code']);
            $this->assertSame($sHash, bx_site_hash('test'));
            $this->assertSame((int)$sRevision, (int)getParam('sys_revision', false));

            $this->assertSame(0, $oCache->clearAndRefresh('css')['code']);
            $this->assertNotSame($sHash, bx_site_hash('test'));
            $this->assertSame(0, $oCache->clearAndRefresh('js')['code']);
            $this->assertSame((int)$sRevision + 1, (int)getParam('sys_revision', false));
        } finally {
            setParam('sys_template_cache_css_enable', $sCss);
            setParam('sys_template_cache_js_enable', $sJs);
            setParam('sys_revision', $sRevision);
        }
    }
}
