<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class PhotoLocationTest extends BxDolIntegrationTestCase
{
    private $_oHelper;
    private const GPS = [
        'GPSLatitudeRef' => 'S', 'GPSLatitude' => ['12/1', '34/1', '560/10'],
        'GPSLongitudeRef' => 'E', 'GPSLongitude' => ['123/1', '23/1', '45/1'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_photos'))
            $this->markTestSkipped('Photos is not installed.');

        $this->_oHelper = BxDolModule::getInstance('bx_photos')->getFormsHelper();
    }

    public function testLocationUsesOnlyRoundedCoordinates(): void
    {
        $aExif = self::GPS + ['GPSAltitude' => '234/1', 'Artist' => 'Artist'];
        $this->assertSame(BxDolMetatags::locationsParseComponents([-12.58, 123.4, '', '', '', '', '', '']),
            $this->_oHelper::photoLocation($aExif));
        $aExif['GPSLatitudeRef'] = 'N';
        $aExif['GPSLongitudeRef'] = 'W';
        $aLocation = $this->_oHelper::photoLocation($aExif);
        $this->assertSame(12.58, $aLocation['lat']);
        $this->assertSame(-123.4, $aLocation['lng']);
        $aExif['GPSLatitude'] = ['0/1', '0/1', '0/1'];
        $this->assertEquals(0, $this->_oHelper::photoLocation($aExif)['lat']);
        $aExif['GPSLatitudeRef'] = 'S';
        $aExif['GPSLatitude'][2] = '1/1';
        $this->assertSame('0', (string)$this->_oHelper::photoLocation($aExif)['lat']);
        $aExif['GPSLongitude'] = $aExif['GPSLatitude'];
        $this->assertFalse($this->_oHelper::photoLocation($aExif));
    }

    public function testInvalidCoordinatesNeverBecomeLocations(): void
    {
        foreach (array_keys(self::GPS) as $sField) {
            $aExif = self::GPS;
            unset($aExif[$sField]);
            $this->assertFalse($this->_oHelper::photoLocation($aExif));
        }

        foreach ([
            ['GPSLatitudeRef' => 'E'], ['GPSLongitudeRef' => 'N'],
            ['GPSLatitude' => '12/1'], ['GPSLatitude' => ['12/1', '1/1']],
            ['GPSLatitude' => ['12/1', '60/1', '0/1']], ['GPSLatitude' => ['90/1', '0/1', '1/1']],
            ['GPSLongitude' => ['181/1', '0/1', '0/1']], ['GPSLongitude' => ['1/1', '0/1', '120/2']],
        ] as $aInvalid)
            $this->assertFalse($this->_oHelper::photoLocation($aInvalid + self::GPS));

        foreach (['1/0', '1/000', '-1/1', '1/-1', '1/2/', '1e2/1', 'NaN', [], null, false] as $mixed)
            $this->assertFalse($this->_oHelper::photoLocation(['GPSLatitude' => [$mixed, '0/1', '0/1']] + self::GPS));
    }

    public function testConsentBelongsToOneSubmittedFile(): void
    {
        $this->bxLoginAsAdmin();
        $oForm = clone $this->_oHelper->getObjectFormAdd();
        $sSetting = getParam('bx_photos_share_gps');
        $oStorage = new class {
            public function updateGhostsContentId(...$aArgs) {}
        };
        $oAssociate = new ReflectionMethod($oForm, '_associalFileWithContent');
        try {
            $_POST = ['do_submit' => '1', 'share_gps-51' => '1'];
            $oForm->setValid(true);
            setParam('bx_photos_share_gps', '');
            $oAssociate->invoke($oForm, $oStorage, 51, 1, 71);
            $this->assertFalse($oForm->sharesPhotoLocation(71, 51));

            setParam('bx_photos_share_gps', 'on');
            $oAssociate->invoke($oForm, $oStorage, 51, 1, 72);
            $oAssociate->invoke($oForm, $oStorage, 52, 1, 73);
            $this->assertTrue($oForm->sharesPhotoLocation(72, 51));
            $this->assertFalse($oForm->sharesPhotoLocation(72, 52));
            $this->assertFalse($oForm->sharesPhotoLocation(73, 52));
            $this->assertFalse($oForm->sharesPhotoLocation(73, 51));
            $oForm->setValid(false);
            $oAssociate->invoke($oForm, $oStorage, 51, 1, 74);
            $this->assertFalse($oForm->sharesPhotoLocation(74, 51));
        } finally {
            setParam('bx_photos_share_gps', $sSetting);
        }
    }

    public function testRemovingCoordinatesKeepsAnEnteredAddress(): void
    {
        $this->bxLoginAsAdmin();
        $oEdit = clone $this->_oHelper->getObjectFormEdit();
        $oEdit->initChecker([], ['location_lat' => '-12.58', 'location_lng' => '123.4']);
        $this->assertArrayHasKey('remove_coordinates', $oEdit->aInputs);
        $_POST = ['location_city' => 'Example', 'location_lat' => '-12.58', 'location_lng' => '123.4'];
        $oProcess = new ReflectionMethod($oEdit, '_processMetas');
        $aValues = [];
        $oProcess->invokeArgs($oEdit, [&$aValues]);
        $aResult = unserialize($aValues['location'], ['allowed_classes' => false]);
        $this->assertEquals(-12.58, $aResult['lat']);
        $this->assertEquals(123.4, $aResult['lng']);

        $_POST['remove_coordinates'] = '1';
        $aValues = [];
        $oProcess->invokeArgs($oEdit, [&$aValues]);
        $aResult = unserialize($aValues['location'], ['allowed_classes' => false]);
        $this->assertSame('', $aResult['lat']);
        $this->assertSame('', $aResult['lng']);
        $this->assertSame('Example', $aResult['city']);

        $_POST['location_lat'] = '22.33';
        $_POST['location_lng'] = '99.1';
        $aValues = [];
        $oProcess->invokeArgs($oEdit, [&$aValues]);
        $aResult = unserialize($aValues['location'], ['allowed_classes' => false]);
        $this->assertEquals(22.33, $aResult['lat']);
        $this->assertEquals(99.1, $aResult['lng']);
    }

    public function testPendingPhotoCanBeReviewedBeforeItIsIndexed(): void
    {
        $this->bxLoginAsAdmin();
        $oEdit = clone $this->_oHelper->getObjectFormEdit();
        $aValues = ['status_admin' => 'pending', 'location' => serialize($this->_oHelper::photoLocation(self::GPS))];
        $oEdit->initChecker($aValues, []);
        $this->assertArrayHasKey('remove_coordinates', $oEdit->aInputs);
        $this->assertSame('-12.58', $oEdit->getSpecificValues()['location_lat']);
        $this->assertSame('123.4', $oEdit->getSpecificValues()['location_lng']);

        $aValues['status_admin'] = 'active';
        $oEdit->initChecker($aValues, []);
        $this->assertArrayNotHasKey('remove_coordinates', $oEdit->aInputs);
    }
}
