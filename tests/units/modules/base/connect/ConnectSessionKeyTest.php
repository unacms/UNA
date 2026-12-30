<?php

class ConnectSessionKeyTest extends BxDolTestCase
{
    public function testPendingProfileKeyBelongsToOneProvider(): void
    {
        $aModule = [
            'vendor' => 'Test',
            'class_prefix' => 'TestConnect',
            'db_prefix' => 'test_connect_',
            'path' => 'test/connect/',
            'uri' => 'test-connect',
        ];
        $aFirst = ['name' => 'test_first'] + $aModule;
        $oFirst = new BxBaseModConnectConfig($aFirst);
        $oSecond = new BxBaseModConnectConfig(['name' => 'test_second'] + $aModule);

        $this->assertNotEmpty($oFirst->sSessionUid);
        $this->assertNotEmpty($oSecond->sSessionUid);
        $this->assertNotSame($oFirst->sSessionUid, $oSecond->sSessionUid);
        $this->assertSame($oFirst->sSessionUid, (new BxBaseModConnectConfig($aFirst))->sSessionUid);

        $oCustom = new class($aFirst) extends BxBaseModConnectConfig {
            public $sSessionUid = 'custom_session';
        };
        $this->assertSame('custom_session', $oCustom->sSessionUid);
    }
}
