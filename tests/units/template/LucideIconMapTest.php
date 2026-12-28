<?php

class LucideIconMapTest extends BxDolTestCase
{
    private function iconset(string $sSite, string $sTemplate = ''): BxBaseIconsetLucide
    {
        return new class ($sSite, $sTemplate) extends BxBaseIconsetLucide {
            public function __construct(string $sSite, string $sTemplate)
            {
                parent::__construct(['object' => 'sys_lucide'], false);
                $this->_applyReplacements($sSite);
                $this->_applyReplacements($sTemplate);
            }
        };
    }

    public function testTemplateOverridesSiteAndInvalidRowsDoNotHideEarlierMappings(): void
    {
        $oIcons = $this->iconset("address-book = search\r\nother-icon=compass", "fa-address-book=binoculars\nother-icon=missing-4437");
        $this->assertSame('binoculars', $oIcons->getLucideName('sys-icon fas fa-address-book'));
        $this->assertSame('Binoculars', $oIcons->getIcon('address-book'));
        $this->assertSame('compass', $oIcons->getLucideName('OtherIcon'));
        $this->assertSame('id-card', $oIcons->getLucideName('address-card'));
        $this->assertSame($oIcons->getIconHtml('binoculars'), $oIcons->getIconHtml('address-book'));
    }

    public function testPageAndDynamicIconsUseTheSameSingleHopMapping(): void
    {
        $oIcons = $this->iconset("example-icon=compass\ncompass=search");
        $this->assertSame('compass', $oIcons->getLucideName('example-icon'));
        $this->assertSame('search', $oIcons->getLucideName('compass'));
        $aDrawings = $oIcons->getPageIcons('<i class="sys-icon example-icon"></i>');
        $this->assertSame(['compass' => $oIcons->getSvg('compass')], $aDrawings);
        $this->assertStringContainsString('"example-icon":"compass"', $oIcons->getCode());
    }

    public function testRejectsPathsMarkupAndUnknownTargets(): void
    {
        $oIcons = $this->iconset("fake=../search\nbad=search.svg\ncustom=alias-only\nalias-only=search\n</script>=compass\nmalformed=search=compass");
        foreach (['fake', 'bad', 'custom', 'malformed'] as $sName)
            $this->assertFalse($oIcons->getLucideName($sName));
        $this->assertStringNotContainsString('script>":"compass', $oIcons->getCode());
    }
}
