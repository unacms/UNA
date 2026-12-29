<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class AssetRevisionTest extends BxDolIntegrationTestCase
{
    public function testAssetClearsRefreshUrlsOnceAndOtherClearsKeepThem(): void
    {
        $sRevision = (string)getParam('sys_revision');
        $sCss = getParam('sys_template_cache_css_enable');
        $sJs = getParam('sys_template_cache_js_enable');
        $oCache = new BxDolCacheUtilities();
        try {
            setParam('sys_template_cache_css_enable', 'on');
            setParam('sys_template_cache_js_enable', '');
            $sHash = bx_site_hash('test');
            $this->assertFalse($oCache->clear('js'));
            setParam('sys_template_cache_js_enable', 'on');
            $this->assertSame(0, $oCache->clear('less')['code']);
            $this->assertSame($sHash, bx_site_hash('test'));
            $this->assertSame((int)$sRevision, (int)getParam('sys_revision', false));

            $this->assertSame(0, $oCache->clear('css')['code']);
            $this->assertNotSame($sHash, bx_site_hash('test'));
            $this->assertSame(0, $oCache->clear('js')['code']);
            $this->assertSame((int)$sRevision + 1, (int)getParam('sys_revision', false));
        } finally {
            setParam('sys_template_cache_css_enable', $sCss);
            setParam('sys_template_cache_js_enable', $sJs);
            setParam('sys_revision', $sRevision);
        }
    }
}
