<?php

/**
 * Unit tests for BxDolDesigns Web Liquid Glass optics presets and sanitization.
 */
class WebGlassSettingsTest extends BxDolTestCase
{
    public function testDefaultUsesStandardCss(): void
    {
        $this->assertSame('standard', BxDolDesigns::getWebGlassDefaults()['preset']);
        $this->assertSame('', BxDolDesigns::encodeWebGlassSettings(['preset' => 'standard']));
    }

    public function testExplicitLiquidGlassUsesStockOptics(): void
    {
        $aDefaults = BxDolDesigns::sanitizeWebGlassSettings(['preset' => 'liquid']);
        $this->assertSame('liquid', $aDefaults['preset']);
        $this->assertSame(0.0, $aDefaults['blur']);
        $this->assertSame(0.6, $aDefaults['tint']);
        $this->assertSame(1.0, $aDefaults['highlight']);
        $this->assertSame(0.0, $aDefaults['border']);
        $this->assertSame(1.0, $aDefaults['refraction']);
        $this->assertSame(1.0, $aDefaults['shadow']);
        $this->assertSame(1.0, $aDefaults['shadow_softness']);
    }

    public function testSanitizeClampsOutOfRangeValuesAndRejectsUnknownPreset(): void
    {
        $aClean = BxDolDesigns::sanitizeWebGlassSettings([
            'preset' => 'bogus',
            'blur' => '99',
            'tint' => '-4',
            'highlight' => '2.5',
            'border' => '-1',
            'refraction' => '10',
            'shadow' => '5',
            'shadow_softness' => '0.01',
        ]);

        $this->assertSame('standard', $aClean['preset']);
        $this->assertSame(8.0, $aClean['blur']);
        $this->assertSame(0.1, $aClean['tint']);
        $this->assertSame(1.0, $aClean['highlight']);
        $this->assertSame(0.0, $aClean['border']);
        $this->assertSame(1.8, $aClean['refraction']);
        $this->assertSame(1.5, $aClean['shadow']);
        $this->assertSame(0.2, $aClean['shadow_softness']);
    }

    public function testSanitizeAcceptsCommaDecimalsAndPresetDefaults(): void
    {
        $aClean = BxDolDesigns::sanitizeWebGlassSettings([
            'preset' => 'crisp',
            'blur' => '1,25',
        ]);

        $this->assertSame('crisp', $aClean['preset']);
        $this->assertSame(1.25, $aClean['blur']);
        $this->assertSame(0.5, $aClean['tint']);
        $this->assertSame(0.75, $aClean['highlight']);
    }

    public function testEncodeReturnsEmptyStringForDefaultsAndJsonForCustom(): void
    {
        $this->assertSame('', BxDolDesigns::encodeWebGlassSettings(BxDolDesigns::getWebGlassDefaults()));

        $sJson = BxDolDesigns::encodeWebGlassSettings([
            'preset' => 'ios27',
            'blur' => 4.2,
        ]);
        $aDecoded = json_decode($sJson, true);
        $this->assertIsArray($aDecoded);
        $this->assertSame('ios27', $aDecoded['preset']);
        $this->assertSame(4.2, $aDecoded['blur']);

        $sLiquid = BxDolDesigns::encodeWebGlassSettings(['preset' => 'liquid']);
        $aLiquid = json_decode($sLiquid, true);
        $this->assertSame('liquid', $aLiquid['preset']);
    }
}
