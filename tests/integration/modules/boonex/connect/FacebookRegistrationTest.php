<?php

if (!function_exists('MsgBox'))
    require_once BX_DIRECTORY_PATH_INC . 'design.inc.php';

class FacebookRegistrationTest extends BxDolIntegrationTestCase
{
    private $oModule;
    private $oRegistration;
    private $aOriginal;
    private $sUid;

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_facebook'))
            $this->markTestSkipped('Facebook Connect is not installed.');

        $this->bxBecomeGuest();
        $this->oModule = BxDolModule::getInstance('bx_facebook');
        $oConfig = $this->oModule->_oConfig;
        $this->aOriginal = [$oConfig->mApiID, $oConfig->mApiSecret];
        $oConfig->mApiID = 'test-app';
        $oConfig->mApiSecret = 'unused';
        bx_import('Registration', $this->oModule->_aModule);
        $this->oRegistration = new class($this->oModule) extends BxFaceBookConnectRegistration {
            public $bPhone = false;
            public $aDelivery = [];
            protected function phoneEnabled(): bool { return $this->bPhone; }
            protected function deliver(string $sField, string $sValue, string $sCode): bool
            {
                $this->aDelivery = [$sField, $sValue, $sCode];
                return true;
            }
            public function send(string $sValue): bool { return $this->sendCode($sValue); }
            public function check(string $sCode): bool { return $this->verify($sCode); }
            public function active(): bool { return $this->pending(); }
        };

        $this->sUid = (string)random_int(1000000000, 2000000000);
        $this->assertTrue($this->oRegistration->begin($this->sUid));
    }

    protected function tearDown(): void
    {
        if ($this->oModule) {
            $this->oRegistration?->clear();
            BxDolForm::unSetObjectInstance('sys_account', 'sys_account_create');
            [$this->oModule->_oConfig->mApiID, $this->oModule->_oConfig->mApiSecret] = $this->aOriginal;
        }
        parent::tearDown();
    }

    public function testVerifiedContactRemainsBoundToTheProviderAndTheNewForm(): void
    {
        $o = $this->oRegistration;
        $this->assertFalse($o->send($this->bxAccount()->getEmail()));
        $this->assertFalse($o->send('bad address'));
        $sAddress = 'join-' . $this->sUid . '@example.org';
        $this->assertTrue($o->send(mb_strtoupper($sAddress)));
        $this->assertSame(['email', $sAddress], array_slice($o->aDelivery, 0, 2));
        $this->assertFalse($o->send('another@example.org'));
        $this->assertFalse($o->check('wrong'));
        $this->assertTrue($o->check($o->aDelivery[2]));
        $this->assertFalse($o->check($o->aDelivery[2]));
        $this->assertEmpty($this->oModule->_oDb->getProfileId($this->sUid));
        $this->assertEmpty(BxDolSession::getInstance()->getValue($this->oModule->_oConfig->sSessionUid));
        $aEmail = $o->getObjectFormAdd()->aInputs['email'];
        $this->assertSame($sAddress, $aEmail['value']);
        $this->assertSame('readonly', $aEmail['attrs']['readonly']);
        $this->oModule->_oConfig->mApiID = 'other-app';
        $this->assertFalse($o->active());
    }

    public function testPhoneNeedsAnEnabledChannelAndValidInternationalNumber(): void
    {
        $o = $this->oRegistration;
        $sPhone = '+1 ' . $this->sUid;
        $this->assertFalse($o->send($sPhone));
        $this->assertEmpty($o->aDelivery);
        $o->bPhone = true;
        $this->assertFalse($o->send('+00000'));
        $this->assertTrue($o->send($sPhone));
        $this->assertSame(['phone', '+1' . $this->sUid], array_slice($o->aDelivery, 0, 2));
        $this->assertTrue($o->check($o->aDelivery[2]));
        $o->bPhone = false;
        $o->getRegistrationForm(BX_DOL_URL_ROOT);
        $this->assertFalse($o->active());
        $this->assertEmpty($this->oModule->_oDb->getProfileId($this->sUid));
    }

    public function testExistingLinkCannotBeReassignedDuringRegistration(): void
    {
        $oDb = $this->oModule->_oDb;
        $iProfile = (int)BxDolProfile::getInstanceByContentAndType($this->bxAccount()->id(), 'system')->id();
        if ($oDb->getRemoteProfileId($iProfile))
            $this->markTestSkipped('A test account without a Facebook link is not installed.');

        $this->assertTrue($oDb->linkNewAccount($iProfile, $this->sUid));
        try {
            $this->assertFalse($this->oRegistration->active());
            $this->assertFalse($oDb->linkNewAccount($iProfile, $this->sUid . '1'));
            $this->assertFalse($oDb->linkNewAccount($iProfile + 1, $this->sUid));
            $this->assertSame($iProfile, (int)$oDb->getProfileId($this->sUid));
        } finally {
            $oDb->deleteRemoteAccount($iProfile);
        }
    }

    public function testFiveInvalidCodesEndRegistration(): void
    {
        $o = $this->oRegistration;
        $this->assertTrue($o->send('attempt-' . $this->sUid . '@example.org'));
        for ($i = 0; $i < 5; ++$i)
            $this->assertFalse($o->check('00000000'));
        $this->assertFalse($o->active());
        $this->assertFalse($o->check($o->aDelivery[2]));
        $this->assertFalse($o->begin('not-a-facebook-id'));
    }
}
