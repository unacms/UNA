<?php

require_once dirname(__DIR__, 3) . '/scripts/template-style-classes.php';

class TemplateStyleClassesTest extends BxDolTestCase
{
    private const ROOT = __DIR__ . '/../../..';

    public function testGeneratedIndexesMatchTemplateSources(): void
    {
        $iIndexed = 0;
        foreach (glob(self::ROOT . '/modules/*/*/data/template/system/scripts/BxTemplConfig.php') as $sConfig) {
            $sDir = dirname($sConfig, 2);
            $sFile = $sDir . '/style-classes.json';
            $aExpected = TemplateStyleClasses::build(self::ROOT, $sDir);
            if ($aExpected || is_file($sFile)) {
                $this->assertFileExists($sFile, 'Run php scripts/template-style-classes.php');
                $this->assertSame($aExpected, json_decode(file_get_contents($sFile), true, 512, JSON_THROW_ON_ERROR),
                    $sFile . ' is stale. Run php scripts/template-style-classes.php');
                ++$iIndexed;
            }
        }
        $this->assertGreaterThan(0, $iIndexed);
    }

    public function testLucidUsesSharedAndLocalRulesAndOmitsNegatedClasses(): void
    {
        $aClasses = TemplateStyleClasses::build(self::ROOT, self::ROOT . '/modules/boonex/lucid/data/template/system');
        $this->assertSame(['.bx-content-padding-block'], $aClasses['bx_lucid_block_content_padding']);
        $this->assertSame(['.bx-def-color-bg-block'], $aClasses['bx_lucid_block_bg_color']);
        $this->assertContains('.bx-db-title', $aClasses['bx_lucid_block_title_font_size']);
        $this->assertContains('.bx-def-image-bg-block', $aClasses['bx_lucid_block_title_bg_color']);
        $this->assertContains('.sys-icon', $aClasses['bx_lucid_header_icon_color']);
        $this->assertNotContains('.sys-colored', $aClasses['bx_lucid_header_icon_color']);
        $this->assertArrayNotHasKey('bx_lucid_styles_custom', $aClasses);
    }
}
