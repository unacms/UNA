<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class LocationMapZoomTest extends BxDolIntegrationTestCase
{
    private array $aBefore = [];
    private array $aGet = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->aGet = $_GET;
        foreach (['auto' => '', 'default' => '8', 'country' => '4', 'state' => '6', 'city' => '9', 'zip' => '12', 'street' => '15'] as $sField => $sValue) {
            $sName = 'sys_location_map_zoom_' . $sField;
            $this->aBefore[$sName] = getParam($sName);
            setParam($sName, $sValue);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->aBefore as $sName => $sValue) {
            setParam($sName, $sValue);
        }
        $_GET = $this->aGet;
        parent::tearDown();
    }

    public function testMostSpecificFieldWinsAndInvalidLevelsDoNotReachTheMap(): void
    {
        $aLocation = ['country' => 'AU'];
        $this->assertNull(BxDolLocationMap::getLocationZoom($aLocation));
        setParam('sys_location_map_zoom_auto', 'on');
        $this->assertSame(8, BxDolLocationMap::getLocationZoom(['lat' => 1, 'lng' => 2]));
        $this->assertSame(4, BxDolLocationMap::getLocationZoom($aLocation));
        $aLocation['state'] = 'NSW';
        $this->assertSame(6, BxDolLocationMap::getLocationZoom($aLocation));
        $aLocation['city'] = 'Sydney';
        $aLocation['street'] = ' ';
        $this->assertSame(9, BxDolLocationMap::getLocationZoom($aLocation));
        $aLocation['zip'] = '2000';
        $this->assertSame(12, BxDolLocationMap::getLocationZoom($aLocation));
        $aLocation['street'] = 'George Street';
        $this->assertSame(15, BxDolLocationMap::getLocationZoom($aLocation));
        $aLocation['zoom'] = '17';
        $this->assertSame(17, BxDolLocationMap::getLocationZoom($aLocation));
        $this->assertSame(19, BxDolLocationMap::getLocationZoom($aLocation, '19'));
        setParam('sys_location_map_zoom_street', '27');
        unset($aLocation['zoom']);
        $this->assertSame(8, BxDolLocationMap::getLocationZoom($aLocation, '9.5'));
    }

    public function testStudioDefaultAndProviderOverrides(): void
    {
        $aLocation = ['lat' => 1, 'lng' => 2, 'city' => 'Sydney'];
        $oLeaflet = BxDolLocationMap::getObjectInstance('sys_leaflet');
        $oGoogle = BxDolLocationMap::getObjectInstance('sys_google_static');
        $this->assertStringContainsString('setView([1, 2], 8)', $oLeaflet->getMapSingle($aLocation));
        $this->assertTrue(str_contains($oGoogle->getMapSingle($aLocation, 'Sydney'), 'zoom=8&'));
        setParam('sys_location_map_zoom_auto', 'on');
        $this->assertStringContainsString('setView([1, 2], 9)', $oLeaflet->getMapSingle($aLocation));
        $this->assertTrue(str_contains($oGoogle->getMapSingle($aLocation, 'Sydney'), 'zoom=9&'));
        $this->assertStringContainsString('setView([1, 2], 13)', $oLeaflet->getMapSingle($aLocation, '', ['location_leaflet_zoom' => 13]));
        $this->assertTrue(str_contains($oGoogle->getMapSingle($aLocation, 'Sydney', ['location_map_google_static_zoom' => 13]), 'zoom=13&'));
    }

    public function testApiKeepsLegacyShapeUntilEnabled(): void
    {
        $_GET['api'] = 1;
        $o = new class extends BxBaseMetatags {
            public function __construct()
            {
                // Supply the location directly without a metatags object or external geocoder.
            }

            public function locationGet($iId, $sPrefix = '')
            {
                return ['city' => 'Sydney'];
            }

            public function locationsString($iId, $bHTML = true, $aParams = [])
            {
                return 'Sydney';
            }
        };
        $aData = $o->getLocationsMap(1)[0]['data'];
        $this->assertArrayNotHasKey('zoom', $aData);
        setParam('sys_location_map_zoom_auto', 'on');
        $this->assertSame($aData + ['zoom' => 9], $o->getLocationsMap(1)[0]['data']);
    }
}
