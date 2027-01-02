<?php

class BxDolGoogleLocationTest extends BxDolTestCase
{
    private $sPreviousKey;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sPreviousKey = getParam('sys_maps_api_key');
    }

    protected function tearDown(): void
    {
        setParam('sys_maps_api_key', $this->sPreviousKey);
        parent::tearDown();
    }

    private function form(): BxTemplFormView
    {
        return new BxTemplFormView(['form_attrs' => ['id' => 'test-location', 'method' => 'post'], 'inputs' => []]);
    }

    private function field(string $sKey): BxDolLocationFieldGoogle
    {
        setParam('sys_maps_api_key', $sKey);
        // The factory caches the key for a request. Use a fresh instance for each configuration.
        return new class(['object' => 'sys_google']) extends BxDolLocationFieldGoogle {
            public function __construct($aObject)
            {
                parent::__construct($aObject);
            }
        };
    }

    public function testManualAddressWithoutAKeyNeedsNoGeocodingService(): void
    {
        $oField = $this->field('   ');
        $oForm = $this->form();
        $aInput = ['type' => 'location', 'name' => 'address', 'manual_input' => true];
        $oField->setLocationVal($aInput, 'lat', '-33.86', $oForm);
        $oField->setLocationVal($aInput, 'lng', '151.2', $oForm);
        $oField->setLocationVal($aInput, 'city', 'Sydney', $oForm);
        $sHtml = $oField->genInputLocation($aInput, $oForm);
        $this->assertStringNotContainsString('<script', $sHtml);
        $this->assertSame(2, substr_count($sHtml, 'type="number"'));
        foreach (BxDolForm::$LOCATION_INDEXES as $sPart)
            $this->assertStringContainsString('name="address_' . $sPart . '"', $sHtml);
        foreach (['-33.86', '151.2', 'Sydney'] as $sValue)
            $this->assertStringContainsString('value="' . $sValue . '"', $sHtml);

        $this->assertFalse($oField->getAutocomplete('Sydney'));
        $this->assertFalse($oField->getPlace('test'));
    }

    public function testAutomaticLocationKeepsTheOptInWithoutGoogle(): void
    {
        $oField = $this->field('');
        $aInput = ['type' => 'location', 'name' => 'address'];
        $sHtml = $oField->genInputLocation($aInput, $this->form());
        $this->assertStringContainsString('role="switch"', $sHtml);
        $this->assertStringContainsString('navigator.geolocation', $sHtml);
        $this->assertStringNotContainsString('maps.google', $sHtml);
        $this->assertStringNotContainsString('https://', $sHtml);
        $this->assertStringContainsString('name="address_lat"', $sHtml);
    }

    public function testPlainProviderStillGeocodesWithHiddenCoordinates(): void
    {
        $oField = BxDolLocationField::getObjectInstance('sys_plain');
        $aInput = ['type' => 'location', 'name' => 'address', 'manual_input' => true, 'minimized' => true];
        $sHtml = $oField->genInputLocation($aInput, $this->form());
        $this->assertStringContainsString('name="address_lat"', $sHtml);
        $this->assertStringContainsString('name="address_lng"', $sHtml);
        $this->assertSame(2, substr_count($sHtml, 'type="hidden"'));
        $this->assertStringContainsString('bx-form-input-location-city', $sHtml);
        $this->assertDoesNotMatchRegularExpression('/<input\b[^>]*\bname="address_street"/', $sHtml);
    }

    public function testConfiguredFieldAndStaticMapStillUseGoogle(): void
    {
        $oForm = $this->form();
        $oField = $this->field('test-location-key');
        $aInput = ['type' => 'location', 'name' => 'address', 'manual_input' => true];
        $sHtml = $oField->genInputLocation($aInput, $oForm);
        $this->assertStringContainsString('maps.google.com/maps/api/js', $sHtml);
        $this->assertStringContainsString('key=test-location-key', $sHtml);
        $oMap = BxDolLocationMap::getObjectInstance('sys_google_static', $oForm->getTemplate());
        $this->assertStringContainsString('key=test-location-key', $oMap->getMapSingle([], 'Sydney'));
        setParam('sys_maps_api_key', ' ');
        $this->assertSame('Sydney', $oMap->getMapSingle([], 'Sydney'));
    }
}
