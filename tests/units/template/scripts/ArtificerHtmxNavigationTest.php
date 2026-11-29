<?php

/**
 * Artificer HTMX top-menu and submenu navigation:
 * - menus sync concurrent navigations on `body:replace` without background preloading
 * - partial page templates carry `<template data-bx-navigation-meta>` and `BxDolPage` sends `Vary: HX-Request, HX-Target`
 * - `modules/boonex/artificer/js/utils.js` guards against stale/aborted navigation swaps and reloads on Back/Forward
 */
class ArtificerHtmxNavigationTest extends BxDolTestCase
{
    private static function read(string $sRelPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../../' . $sRelPath);
        if ($s === false) {
            self::fail($sRelPath . ' is not readable.');
        }

        return str_replace("\r\n", "\n", $s);
    }

    public function testMenusConfigureSyncAndNoPreload(): void
    {
        $sSite = self::read('modules/boonex/artificer/data/template/system/scripts/BxTemplMenuSite.php');
        $this->assertStringContainsString("'sync' => 'body:replace'", $sSite);
        $this->assertStringContainsString("'swap' => 'outerHTML settle:0'", $sSite);
        $this->assertStringContainsString("'push-url' => 'true'", $sSite);
        $this->assertStringNotContainsString('_mHxPreload', $sSite);

        $sSub = self::read('modules/boonex/artificer/data/template/system/scripts/BxTemplMenu.php');
        $this->assertStringContainsString("'sync' => 'body:replace'", $sSub);
        $this->assertStringContainsString("'swap' => 'outerHTML settle:0'", $sSub);
        $this->assertStringContainsString("'push-url' => 'true'", $sSub);
        $this->assertStringNotContainsString('_mHxPreload', $sSub);
    }

    public function testHtmxPartialTemplatesCarryNavigationMetaAndVaryHeader(): void
    {
        foreach (['template/page_54.html', 'template/page_56.html', 'template/page_58.html'] as $sTpl) {
            $s = self::read($sTpl);
            $this->assertStringContainsString(
                '<template data-bx-navigation-meta><title>__page_header__</title>__meta_info__ __page_robots__</template>',
                $s,
                $sTpl . ' carries navigation metadata for HTMX settle.',
            );
        }

        $sPage = self::read('inc/classes/BxDolPage.php');
        $this->assertStringContainsString("header('Vary: HX-Request, HX-Target', false);", $sPage);
    }

    public function testArtificerHtmxRuntimeNavigationAndHistoryBehavior(): void
    {
        $sNode = trim((string)shell_exec('command -v node 2>/dev/null'));
        if ($sNode !== '') {
            $sTestFile = __DIR__ . '/artificer_htmx_navigation.test.mjs';
            $aOutput = [];
            $iCode = 0;
            exec(escapeshellarg($sNode) . ' --test ' . escapeshellarg($sTestFile) . ' 2>&1', $aOutput, $iCode);
            $this->assertSame(0, $iCode, implode("\n", $aOutput));
            return;
        }

        // Minimal PHP-only containers without Node still assert the runtime handler contracts.
        $sJs = self::read('modules/boonex/artificer/js/utils.js');
        $this->assertStringContainsString("htmx.on('htmx:before:history:restore'", $sJs);
        $this->assertStringContainsString("htmx.config.history = 'reload';", $sJs);
        $this->assertStringContainsString("htmx.on('htmx:before:request'", $sJs);
        $this->assertStringContainsString("htmx.on('htmx:after:request'", $sJs);
        $this->assertStringContainsString('if(oContext !== oNavigation || oContext.request.signal.aborted)', $sJs);
        $this->assertStringContainsString('evt.preventDefault();', $sJs);
        $this->assertStringContainsString("oNode.querySelector('template[data-bx-navigation-meta]')", $sJs);
    }
}
