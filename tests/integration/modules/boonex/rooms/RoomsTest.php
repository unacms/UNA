<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class RoomsTest extends BxDolIntegrationTestCase
{
    private $oRooms;
    private $oConfig;
    private $aOriginal;
    private $aRequest;
    private $aListings = [];

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_rooms') ||
            !BxDolModuleQuery::getInstance()->isEnabledByName('bx_messenger'))
            $this->markTestSkipped('Rooms and Messenger must be installed.');

        $this->oRooms = BxDolModule::getInstance('bx_rooms');
        $this->oConfig = BxDolModule::getInstance('bx_messenger')->_oConfig;
        $this->aOriginal = $this->oConfig->CNF;
        $this->oConfig->CNF = [
            'ENABLE-JITSI' => true,
            'JITSI-ONLY-FOR-PRIVATE' => false,
            'CALLS-PROVIDER' => 'livekit',
            'LIVEKIT-URL' => 'wss://livekit.example.test',
            'LIVEKIT-API-KEY' => 'rooms-test',
            'LIVEKIT-API-SECRET' => bin2hex(random_bytes(32)),
        ] + $this->aOriginal;
        $this->aRequest = [$_GET, $_POST, $_SERVER['REQUEST_METHOD'] ?? null];
        $_GET = $_POST = [];
        $_SERVER['REQUEST_METHOD'] = 'GET';
    }

    protected function tearDown(): void
    {
        if ($this->aRequest) {
            [$_GET, $_POST, $_SERVER['REQUEST_METHOD']] = $this->aRequest;
            if ($_SERVER['REQUEST_METHOD'] === null)
                unset($_SERVER['REQUEST_METHOD']);
            $this->oConfig->CNF = $this->aOriginal;
            foreach ($this->aListings as $iId => $iHost)
                $this->oRooms->_oDb->unlist($iHost, $iId);
        }
        parent::tearDown();
    }

    private function reserve($iHost)
    {
        $oDb = $this->oRooms->_oDb;
        $this->assertEmpty($oDb->getByHost($iHost));
        $aRoom = $oDb->reserve($iHost);
        $this->aListings[$aRoom['id']] = $iHost;
        return $aRoom;
    }

    public function testOnlyOwnerCanPublishOrRemoveAndExpiredRoomsCannotBeRevived(): void
    {
        $this->bxLoginAsAdmin();
        $iHost = bx_get_logged_profile_id();
        $oDb = $this->oRooms->_oDb;
        $aRoom = $this->reserve($iHost);
        $iId = $aRoom['id'];
        $this->assertSame($iId, $oDb->reserve($iHost)['id']);
        $this->assertEmpty($oDb->getListed($iId));
        $this->assertFalse($oDb->publish($iHost + 1, $iId));
        $this->assertTrue($oDb->publish($iHost, $iId));
        $oDb->unlist($iHost + 1, $iId);
        $this->assertNotEmpty($oDb->getListed($iId));
        $this->assertNotContains($iId, array_column($oDb->getPage($iId, 2), 'id'));
        BxDolDb::getInstance()->query('UPDATE `bx_rooms_listings` SET `expires` = 0 WHERE `id` = :id', ['id' => $iId]);
        $this->assertFalse($oDb->publish($iHost, $iId));
        $this->assertEmpty($oDb->getListed($iId));
        $aNew = $this->reserve($iHost);
        $this->assertNotSame($aRoom['room'], $aNew['room']);
        $this->assertFalse($oDb->publish($iHost, $iId));
    }

    public function testRejoiningExtendsTheSameListingAndDisablingCallsDoesNotPreventLeaving(): void
    {
        $this->bxLoginAsAdmin();
        $iHost = bx_get_logged_profile_id();
        $oDb = $this->oRooms->_oDb;
        $aRoom = $this->reserve($iHost);
        $iId = $aRoom['id'];
        $this->assertTrue($oDb->publish($iHost, $iId));
        BxDolDb::getInstance()->query('UPDATE `bx_rooms_listings` SET `expires` = :soon WHERE `id` = :id',
            ['soon' => time() + 10, 'id' => $iId]);
        $iNow = time();
        $aAgain = $oDb->reserve($iHost, $bCreated);
        $this->assertFalse($bCreated);
        $this->assertSame($aRoom['room'], $aAgain['room']);
        $this->assertGreaterThanOrEqual($iNow + BxRoomsDb::LEASE_SECONDS, (int)$aAgain['expires']);
        $this->assertNotEmpty($oDb->getListed($iId));

        $this->oConfig->CNF['ENABLE-JITSI'] = false;
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = ['room_id' => $iId, 'csrf_token' => (string)BxDolForm::getCsrfToken(), 'unlist' => '1'];
        ob_start();
        try {
            $this->oRooms->actionPresence();
            $aResult = json_decode(ob_get_contents(), true, 512, JSON_THROW_ON_ERROR);
        } finally {
            ob_end_clean();
        }
        $this->assertTrue($aResult['ok']);
        $this->assertEmpty($oDb->getByHost($iHost));
    }

    public function testDirectoryRequiresMembershipPublicCallsAndConfiguredProvider(): void
    {
        $this->bxBecomeGuest();
        $this->assertFalse($this->oRooms->serviceDirectory());
        $this->bxLoginAsAdmin();
        $this->assertStringContainsString('value="create"', $this->oRooms->serviceRecent());
        foreach (['JITSI-ONLY-FOR-PRIVATE' => true, 'CALLS-PROVIDER' => 'jitsi',
            'ENABLE-JITSI' => false, 'LIVEKIT-URL' => ''] as $sKey => $mixedValue) {
            $mixedOld = $this->oConfig->CNF[$sKey];
            $this->oConfig->CNF[$sKey] = $mixedValue;
            $this->assertFalse($this->oRooms->serviceRecent());
            $this->oConfig->CNF[$sKey] = $mixedOld;
        }
    }

    public function testJoinRechecksListingAndNeverGivesTheVisitorHostControls(): void
    {
        $this->bxLoginAsUser();
        $iHost = bx_get_logged_profile_id();
        $aRoom = $this->reserve($iHost);
        $this->bxBecomeGuest();
        $this->bxLoginAsAdmin();
        $this->assertStringNotContainsString('value="join"', $this->oRooms->serviceDirectory());
        $this->assertTrue($this->oRooms->_oDb->publish($iHost, $aRoom['id']));
        $sList = $this->oRooms->serviceDirectory();
        $this->assertStringContainsString('value="join"', $sList);
        $this->assertStringNotContainsString($aRoom['room'], $sList);
        $_POST = ['bx_rooms_action' => 'join', 'room_id' => $aRoom['id']];
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $this->assertStringNotContainsString('room_session', $this->oRooms->serviceDirectory());
        $_POST['csrf_token'] = (string)BxDolForm::getCsrfToken();
        $sCall = $this->oRooms->serviceDirectory();
        $this->assertStringContainsString('"room_session":{', $sCall);
        $this->assertStringNotContainsString('"presence":', $sCall);
        $this->oRooms->_oDb->unlist($iHost, $aRoom['id']);
        $_POST['csrf_token'] = (string)BxDolForm::getCsrfToken();
        $this->assertStringNotContainsString('room_session', $this->oRooms->serviceDirectory());
    }

    public function testCreateRequiresPostAndDoesNotPublishBeforeConnection(): void
    {
        $this->bxLoginAsAdmin();
        $iHost = bx_get_logged_profile_id();
        $this->assertEmpty($this->oRooms->_oDb->getByHost($iHost));
        $_GET['bx_rooms_action'] = 'create';
        $this->assertStringNotContainsString('room_session', $this->oRooms->serviceDirectory());
        $_POST = ['bx_rooms_action' => 'create', 'csrf_token' => (string)BxDolForm::getCsrfToken()];
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $sCall = $this->oRooms->serviceDirectory();
        $aRoom = $this->oRooms->_oDb->getByHost($iHost);
        $this->assertNotEmpty($aRoom);
        $this->aListings[$aRoom['id']] = $iHost;
        $this->assertStringContainsString('"presence":{', $sCall);
        $this->assertEmpty($this->oRooms->_oDb->getListed($aRoom['id']));
    }

    public function testPrivateContactHidesTheHostAndRejectsAnOldJoinForm(): void
    {
        $this->bxLoginAsAdmin();
        $oHost = BxDolProfile::getInstance();
        if ($oHost->getModule() !== 'bx_persons')
            $this->markTestSkipped('This test needs a personal host profile.');

        $aRoom = $this->reserve($oHost->id());
        $this->assertTrue($this->oRooms->_oDb->publish($oHost->id(), $aRoom['id']));
        $this->bxBecomeGuest();
        $this->bxLoginAsUser();
        $oDb = BxDolDb::getInstance();
        $aParams = ['id' => $oHost->getContentId()];
        $iOld = $oDb->getOne('SELECT `allow_contact_to` FROM `bx_persons_data` WHERE `id` = :id', $aParams);
        $sUpdate = 'UPDATE `bx_persons_data` SET `allow_contact_to` = :value WHERE `id` = :id';
        try {
            $oDb->query($sUpdate, ['value' => BX_DOL_PG_MEONLY] + $aParams);
            $oDb->cleanMemoryAll();
            BxDolService::cleanMemoryCache();
            [$aItems] = $this->bxCallProtected($this->oRooms, 'rooms', (int)bx_get_logged_profile_id(), 0, 5);
            $this->assertArrayNotHasKey($aRoom['id'], $aItems);

            $_SERVER['REQUEST_METHOD'] = 'POST';
            $_POST = ['bx_rooms_action' => 'join', 'room_id' => $aRoom['id'], 'csrf_token' => (string)BxDolForm::getCsrfToken()];
            $this->assertStringNotContainsString('room_session', $this->oRooms->serviceDirectory());
        }
        finally {
            $oDb->query($sUpdate, ['value' => $iOld] + $aParams);
            $oDb->cleanMemoryAll();
            BxDolService::cleanMemoryCache();
        }
    }
}
