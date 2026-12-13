<?php

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use PHPUnit\Framework\Attributes\Group;

/**
 * Video calls through LiveKit: the settings that turn them on, the access token the site signs for a room, and
 * one call in a chat through the API that NEO uses (start, the call message, leave).
 */
#[Group('integration')]
class MessengerLiveKitCallsTest extends BxDolIntegrationTestCase
{
    private const URL = 'wss://example.livekit.cloud';
    private const KEY = 'APItestkey';
    private const SECRET = 'test-secret-that-is-long-enough-for-hs256-signing';

    private array $aPriorParams = [];
    private array $aPriorCnf = [];
    private int $iPriorProfile = 0;
    private bool $bProfileSet = false;
    private int $iLotId = 0;
    private mixed $oPriorSockets = null;
    private bool $bSocketsSet = false;

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_messenger'))
            $this->markTestSkipped('Messenger is not installed.');

        foreach (['bx_messenger_jitsi_enable', 'bx_messenger_jitsi_server', 'bx_messenger_calls_provider', 'bx_messenger_livekit_url', 'bx_messenger_livekit_api_key', 'bx_messenger_livekit_api_secret'] as $sName)
            $this->aPriorParams[$sName] = getParam($sName);

        $CNF = $this->bxModule()->_oConfig->CNF;
        foreach (['ENABLE-JITSI', 'CALLS-PROVIDER', 'LIVEKIT-URL', 'LIVEKIT-API-KEY', 'LIVEKIT-API-SECRET', 'JITSI-ONLY-FOR-PRIVATE'] as $sKey)
            $this->aPriorCnf[$sKey] = $CNF[$sKey] ?? null;
    }

    protected function tearDown(): void
    {
        try {
            if ($this->aPriorParams) {
                foreach ($this->aPriorParams as $sName => $sValue)
                    setParam($sName, $sValue);

                $oModule = $this->bxModule();
                foreach ($this->aPriorCnf as $sKey => $mixedValue)
                    $oModule->_oConfig->CNF[$sKey] = $mixedValue;

                if ($this->iLotId) {
                    $CNF = $oModule->_oConfig->CNF;
                    $oDb = $oModule->_oDb;
                    $iJvc = (int)$oDb->getOne("SELECT `id` FROM `{$CNF['TABLE_JVC']}` WHERE `lot_id` = :lot", ['lot' => $this->iLotId]);
                    if ($iJvc)
                        $oDb->query("DELETE FROM `{$CNF['TABLE_JVCT']}` WHERE `jvc_id` = :id", ['id' => $iJvc]);
                    $oDb->query("DELETE FROM `{$CNF['TABLE_JVC']}` WHERE `lot_id` = :lot", ['lot' => $this->iLotId]);
                    $oDb->deleteLot($this->iLotId);
                }

                if ($this->bProfileSet)
                    $oModule->setProfileId($this->iPriorProfile);
            }

            if ($this->bSocketsSet)
                $GLOBALS['bxDolClasses']['BxDolSockets'] = $this->oPriorSockets;
        }
        finally {
            parent::tearDown();
        }
    }

    /** Whether a config read from these options lets video calls start. */
    private function callsAllowed(string $sUrl, string $sKey, string $sSecret): bool
    {
        setParam('bx_messenger_jitsi_enable', 'on');
        setParam('bx_messenger_jitsi_server', '');
        setParam('bx_messenger_calls_provider', 'livekit');
        setParam('bx_messenger_livekit_url', $sUrl);
        setParam('bx_messenger_livekit_api_key', $sKey);
        setParam('bx_messenger_livekit_api_secret', $sSecret);

        $oConfig = new BxMessengerConfig(BxDolModuleQuery::getInstance()->getModuleByName('bx_messenger'));
        $this->assertTrue($oConfig->isLiveKit());
        return (bool)$oConfig->CNF['ENABLE-JITSI'];
    }

    public function testLiveKitNeedsUrlKeyAndSecret(): void
    {
        $this->assertFalse($this->callsAllowed('', self::KEY, self::SECRET), 'No URL.');
        $this->assertFalse($this->callsAllowed(self::URL, '', self::SECRET), 'No key.');
        $this->assertFalse($this->callsAllowed(self::URL, self::KEY, 'secret-of-31-bytes-is-too-short'), 'A secret too short to sign tokens: no call starts that could not be joined.');
        $this->assertFalse($this->callsAllowed(self::URL, self::KEY, ' '), 'A blank secret is no secret.');
        $this->assertTrue($this->callsAllowed(self::URL, self::KEY, self::SECRET));
    }

    public function testTokenLetsTheProfileIntoTheRoom(): void
    {
        bx_import('LiveKit', $this->bxModule()->_aModule);

        $this->assertFalse((new BxMessengerLiveKit(self::URL, self::KEY, ''))->getToken('room', 1), 'No token without a secret.');
        $this->assertFalse((new BxMessengerLiveKit(self::URL, self::KEY, 'secret-of-31-bytes-is-too-short'))->getToken('room', 1), 'A short secret gives no token, and nothing is thrown.');

        $oLiveKit = new BxMessengerLiveKit(self::URL, self::KEY, self::SECRET);
        $this->assertFalse($oLiveKit->getToken('', 1), 'No token without a room.');

        $sToken = $oLiveKit->getToken('UNAroom', 42, 'Ann', ['avatar' => 'https://example.com/a.png']);
        $oClaims = JWT::decode($sToken, new Key(self::SECRET, 'HS256'));

        $this->assertSame(self::KEY, $oClaims->iss);
        $this->assertMatchesRegularExpression('/^42-[0-9a-f]{8}$/', $oClaims->sub, 'The profile id and one of its connections.');
        $this->assertNotSame($oClaims->sub, JWT::decode($oLiveKit->getToken('UNAroom', 42), new Key(self::SECRET, 'HS256'))->sub, 'A second device is not the same participant: LiveKit would drop the first.');
        $this->assertSame(42, json_decode($oClaims->metadata, true)['profile']);
        $this->assertSame('Ann', $oClaims->name);
        $this->assertSame('UNAroom', $oClaims->video->room);
        $this->assertTrue($oClaims->video->roomJoin);
        $this->assertTrue($oClaims->video->canPublish);
        $this->assertGreaterThan(time(), $oClaims->exp);
        $this->assertLessThanOrEqual(time() + 600, $oClaims->exp, 'A token is for joining now: the room is the chat\'s for every later call too.');
        $this->assertSame('https://example.com/a.png', json_decode($oClaims->metadata, true)['avatar']);

        $this->assertSame('wss://example.livekit.cloud', (new BxMessengerLiveKit('https://example.livekit.cloud', 'k', 's'))->getUrl());
        $this->assertSame('ws://localhost:7880', (new BxMessengerLiveKit('http://localhost:7880', 'k', 's'))->getUrl());
        $this->assertSame('wss://example.livekit.cloud', (new BxMessengerLiveKit('example.livekit.cloud', 'k', 's'))->getUrl());
    }

    public function testNoCallWhenCallsAreUnavailable(): void
    {
        $iProfileId = $this->bxLoginInChat();
        $oModule = $this->bxModule();

        $this->bxUseLiveKit();
        $oModule->_oConfig->CNF['ENABLE-JITSI'] = false;
        $aResult = $this->bxServices()->serviceStartCall(json_encode(['lot' => $this->iLotId]));
        $this->assertSame(3, $aResult['code'], 'Calls are off.');
        $this->assertFalse($this->bxServices()->serviceGetConvo(json_encode(['lot' => $this->iLotId]))['lot']['call']['enabled']);

        $this->bxUseLiveKit();
        $oModule->_oConfig->CNF['CALLS-PROVIDER'] = 'jitsi';
        $this->assertSame(3, $this->bxServices()->serviceStartCall(json_encode(['lot' => $this->iLotId]))['code'], 'The API serves LiveKit calls only.');

        $this->assertNotEmpty($iProfileId);
    }

    public function testCallInAChat(): void
    {
        $iProfileId = $this->bxLoginInChat();
        $oModule = $this->bxModule();
        $CNF = $oModule->_oConfig->CNF;

        $this->bxUseLiveKit();
        if ($oModule->_oConfig->isAllowedAction(BX_MSG_ACTION_CREATE_VC, $iProfileId) !== true)
            $this->markTestSkipped('The test member cannot start video calls.');

        $aConvo = $this->bxServices()->serviceGetConvo(json_encode(['lot' => $this->iLotId]));
        $this->assertTrue($aConvo['lot']['call']['enabled'], 'The member can start a call here.');
        $this->assertFalse($aConvo['lot']['call']['active']);

        $aStart = $this->bxServices()->serviceStartCall(json_encode(['lot' => $this->iLotId]));
        $this->assertSame(0, $aStart['code'], $aStart['message'] ?? '');
        $this->assertSame(1, $aStart['new'], 'The first member starts the call.');
        $this->assertSame(self::URL, $aStart['url']);
        $this->assertGreaterThan(0, $aStart['jot_id'], 'The call is a message in the chat.');

        $aJVC = $oModule->_oDb->getJVC($this->iLotId);
        $this->assertSame($aJVC[$CNF['FJVC_ROOM']] . '-' . $aJVC[$CNF['FJVC_ACTIVE']], $aStart['room'], 'The room of this call: the chat\'s room and the call\'s id.');
        $oClaims = JWT::decode($aStart['token'], new Key(self::SECRET, 'HS256'));
        $this->assertSame($aStart['room'], $oClaims->video->room, 'The token opens the room of this chat only.');
        $this->assertStringStartsWith($iProfileId . '-', $oClaims->sub);

        $this->assertTrue($this->bxServices()->serviceGetConvo(json_encode(['lot' => $this->iLotId]))['lot']['call']['active']);
        $aCall = $this->bxCallOfMessage($aStart['jot_id']);
        $this->assertSame(1, $aCall['active']);
        $this->assertSame($iProfileId, $aCall['author']);
        $this->assertSame($this->iLotId, $aCall['lot'], 'The chat\'s id, which Join starts the call with.');
        $this->assertSame(1, $aCall['joinable'], 'The apps can join a LiveKit call.');

        $this->assertSame(1, $this->bxServices()->serviceDeclineCall(json_encode(['lot' => $this->iLotId]))['code'], 'Nobody declines their own call.');

        $aLeave = $this->bxServices()->serviceLeaveCall(json_encode(['lot' => $this->iLotId]));
        $this->assertSame(0, $aLeave['code']);
        $this->assertSame(1, $aLeave['ended'], 'The call ends when its last member leaves.');

        $this->assertFalse($this->bxServices()->serviceGetConvo(json_encode(['lot' => $this->iLotId]))['lot']['call']['active']);
        $aEnded = $this->bxCallOfMessage($aStart['jot_id']);
        $this->assertSame(0, $aEnded['active'], 'The call message shows the call ended.');
        $this->assertSame(0, $aEnded['joinable']);
    }

    public function testEachCallHasItsOwnRoom(): void
    {
        $iProfileId = $this->bxLoginInChat();
        $oModule = $this->bxModule();
        $this->bxUseLiveKit();
        if ($oModule->_oConfig->isAllowedAction(BX_MSG_ACTION_CREATE_VC, $iProfileId) !== true)
            $this->markTestSkipped('The test member cannot start video calls.');

        $this->assertFalse($oModule->getCallAccess($this->iLotId), 'No token without a call in progress.');

        $aFirst = $this->bxServices()->serviceStartCall(json_encode(['lot' => $this->iLotId]));
        $this->assertSame(0, $aFirst['code'], $aFirst['message'] ?? '');
        $this->bxServices()->serviceLeaveCall(json_encode(['lot' => $this->iLotId]));
        $this->assertFalse($oModule->getCallAccess($this->iLotId), 'No token once the call has ended.');

        $oLookup = new ReflectionMethod($oModule, 'isInCallElsewhere');
        $this->assertFalse($oLookup->invoke($oModule, $this->iLotId, $aFirst['identity']));

        $aSecond = $this->bxServices()->serviceStartCall(json_encode(['lot' => $this->iLotId]));
        $this->assertSame(0, $aSecond['code'], $aSecond['message'] ?? '');
        $this->assertNotSame($aFirst['room'], $aSecond['room'], 'A token of the first call does not open the second.');
        $this->assertSame($aSecond['room'], JWT::decode($aSecond['token'], new Key(self::SECRET, 'HS256'))->video->room);

        $this->bxServices()->serviceLeaveCall(json_encode(['lot' => $this->iLotId]));
    }

    public function testNoTokenForSomeoneOutsideTheChat(): void
    {
        $iProfileId = $this->bxLoginInChat();
        $oModule = $this->bxModule();
        $this->bxUseLiveKit();
        if ($oModule->_oConfig->isAllowedAction(BX_MSG_ACTION_CREATE_VC, $iProfileId) !== true)
            $this->markTestSkipped('The test member cannot start video calls.');

        $aStart = $this->bxServices()->serviceStartCall(json_encode(['lot' => $this->iLotId]));
        $this->assertSame(0, $aStart['code'], $aStart['message'] ?? '');

        // The member is taken out of the chat while its call goes on.
        $CNF = $oModule->_oConfig->CNF;
        $oModule->_oDb->query("UPDATE `{$CNF['TABLE_ENTRIES']}` SET `{$CNF['FIELD_PARTICIPANTS']}` = '0', `{$CNF['FIELD_AUTHOR']}` = 0 WHERE `{$CNF['FIELD_ID']}` = :id", ['id' => $this->iLotId]);
        $this->assertFalse($oModule->getCallAccess($this->iLotId));
    }

    public function testOthersCannotGetIntoAPrivateChatCall(): void
    {
        $iProfileId = $this->bxLoginInChat();
        $oModule = $this->bxModule();
        $this->bxUseLiveKit();

        // The chat belongs to someone else, and the member is not in it.
        $CNF = $oModule->_oConfig->CNF;
        $oModule->_oDb->query("UPDATE `{$CNF['TABLE_ENTRIES']}` SET `{$CNF['FIELD_PARTICIPANTS']}` = '0', `{$CNF['FIELD_AUTHOR']}` = 0 WHERE `{$CNF['FIELD_ID']}` = :id", ['id' => $this->iLotId]);

        $aResult = $this->bxServices()->serviceStartCall(json_encode(['lot' => $this->iLotId]));
        $this->assertNotSame(0, $aResult['code']);
        $this->assertArrayNotHasKey('token', $aResult);
        $this->assertFalse($oModule->_oDb->isParticipant($this->iLotId, $iProfileId), 'Nobody is added to a private chat by a call.');
    }

    public function testNoDeclineFromSomeoneInTheCall(): void
    {
        $iProfileId = $this->bxLoginInChat([990001]);
        $oModule = $this->bxModule();
        $this->bxUseLiveKit();
        $CNF = $oModule->_oConfig->CNF;

        // 990001 starts the call, then the test member joins it.
        $oModule->_oDb->createJVC($this->iLotId, 990001);
        $this->assertTrue($oModule->_oDb->joinToActiveJVC($this->iLotId, $iProfileId));
        $oSockets = $this->bxRecordSockets();

        $this->assertSame(1, $oModule->declineCall($this->iLotId)['code'], 'A ringing left on another device does not hang up on the caller.');
        $this->assertSame([], $oSockets->aSent);
        $this->assertSame(990001, (int)$oModule->_oDb->getActiveJVCItem($this->iLotId, $CNF['FJVCT_AUTHOR_ID']));
    }

    public function testAnOldCallStaysWhenLiveKitDoesNotAnswer(): void
    {
        $iProfileId = $this->bxLoginInChat([990001]);
        $oModule = $this->bxModule();
        $this->bxUseLiveKit();
        $this->bxRecordSockets();
        // Nothing answers there: the page cannot tell whether the room is empty.
        $oModule->_oConfig->CNF['LIVEKIT-URL'] = 'http://127.0.0.1:1';
        $CNF = $oModule->_oConfig->CNF;

        $oModule->_oDb->createJVC($this->iLotId, 990001);
        $iItem = (int)$oModule->_oDb->getActiveJVCItem($this->iLotId, $CNF['FJVCT_ID']);
        $oModule->_oDb->updateJVCItem($iItem, $CNF['FJVCT_START'], time() - 3600);

        $aStart = $this->bxServices()->serviceStartCall(json_encode(['lot' => $this->iLotId]));
        $this->assertSame(0, $aStart['code'], $aStart['message'] ?? '');
        $this->assertSame(0, $aStart['new'], 'The member joins the call in progress.');
        $this->assertSame($iItem, (int)$oModule->_oDb->getActiveJVCItem($this->iLotId, $CNF['FJVCT_ID']));
        $this->assertNull($oModule->getLiveKit()->getParticipantsCount('room'));

        $this->bxServices()->serviceLeaveCall(json_encode(['lot' => $this->iLotId]));
    }

    public function testWhoIsInTheRoomFromLiveKitsAnswer(): void
    {
        $this->bxModule()->getLiveKit(); // loads the class
        $this->assertSame(['1-0a0b0c0d', '2-0a0b0c0d'], BxMessengerLiveKit::getParticipantsFromResponse(200, '{"participants":[{"identity":"1-0a0b0c0d"},{"identity":"2-0a0b0c0d"}]}'));
        $this->assertSame([], BxMessengerLiveKit::getParticipantsFromResponse(200, '{}'), 'An empty room: LiveKit leaves the empty list out.');
        $this->assertSame([], BxMessengerLiveKit::getParticipantsFromResponse(404, '{"code":"not_found","msg":"requested room does not exist"}'), 'A room LiveKit has closed.');
        $this->assertNull(BxMessengerLiveKit::getParticipantsFromResponse(401, '{"code":"unauthenticated","msg":"invalid token"}'));
        $this->assertNull(BxMessengerLiveKit::getParticipantsFromResponse(0, false), 'No answer.');
        $this->assertNull(BxMessengerLiveKit::getParticipantsFromResponse(200, '<html>'));
    }

    public function testOpeningAChatUsesNoneOfTheCallLimit(): void
    {
        $iProfileId = $this->bxLoginInChat([990001]);
        $oModule = $this->bxModule();
        $this->bxUseLiveKit();
        $this->bxRecordSockets();

        $oConfig = $oModule->_oConfig;
        $oSpy = $this->bxSpyConfig();

        try {
            $this->assertTrue($oModule->getCallState($this->iLotId)['enabled']);
            $this->bxServices()->serviceGetConvo(json_encode(['lot' => $this->iLotId]));
            $this->assertSame([], $oSpy->aPerformed, 'Opening a chat only checks: nothing counts.');

            $aStart = $this->bxServices()->serviceStartCall(json_encode(['lot' => $this->iLotId]));
            $this->assertSame(0, $aStart['code'], $aStart['message'] ?? '');
            $this->assertSame([BX_MSG_ACTION_CREATE_VC], array_values(array_filter($oSpy->aPerformed, fn($s) => $s === BX_MSG_ACTION_CREATE_VC || $s === BX_MSG_ACTION_JOIN_TALK_VC)), 'Starting a call counts once, as starting one.');

            $this->bxServices()->serviceLeaveCall(json_encode(['lot' => $this->iLotId]));
        }
        finally {
            $this->bxSetModuleConfig($oConfig);
        }
    }

    public function testJoiningSomeonesCallCountsAsJoiningOnly(): void
    {
        $iProfileId = $this->bxLoginInChat([990001]);
        $oModule = $this->bxModule();
        $this->bxUseLiveKit();
        $this->bxRecordSockets();
        $oModule->_oDb->createJVC($this->iLotId, 990001);

        $oConfig = $oModule->_oConfig;
        $oSpy = $this->bxSpyConfig();
        try {
            $aStart = $oModule->startCall($this->iLotId);
            $this->assertSame(0, $aStart['code'], $aStart['message'] ?? '');
            $this->assertSame([BX_MSG_ACTION_JOIN_TALK_VC], $oSpy->aPerformed);

            $oSpy->aPerformed = [];
            $oSpy->aDenied = [BX_MSG_ACTION_JOIN_TALK_VC];
            $oModule->_oDb->stopJVC($this->iLotId, $iProfileId);
            $this->assertSame(1, $oModule->startCall($this->iLotId)['code'], 'Not allowed to join: no call.');
        }
        finally {
            $this->bxSetModuleConfig($oConfig);
        }
    }

    public function testARefusedCallAddsNobodyToAPublicChat(): void
    {
        $iProfileId = $this->bxLoginInChat();
        $oModule = $this->bxModule();
        $this->bxUseLiveKit();
        $this->bxRecordSockets();
        $CNF = $oModule->_oConfig->CNF;

        // A public chat the member is not in.
        $oModule->_oDb->query("UPDATE `{$CNF['TABLE_ENTRIES']}` SET `{$CNF['FIELD_TYPE']}` = :type, `{$CNF['FIELD_PARTICIPANTS']}` = '0', `{$CNF['FIELD_AUTHOR']}` = 0 WHERE `{$CNF['FIELD_ID']}` = :id", ['type' => BX_IM_TYPE_PUBLIC, 'id' => $this->iLotId]);
        $this->assertFalse($oModule->_oDb->isParticipant($this->iLotId, $iProfileId));

        $oConfig = $oModule->_oConfig;
        $oSpy = $this->bxSpyConfig([BX_MSG_ACTION_CREATE_VC]);
        try {
            $this->assertSame(1, $oModule->startCall($this->iLotId)['code']);
            $this->assertFalse($oModule->_oDb->isParticipant($this->iLotId, $iProfileId), 'Not allowed to start a call: not added to the chat either.');
        }
        finally {
            $this->bxSetModuleConfig($oConfig);
        }
    }

    public function testOthersHearOfTheCallOnceTheChatIsUnlocked(): void
    {
        $this->bxLoginInChat([990001]);
        $oModule = $this->bxModule();
        $this->bxUseLiveKit();
        $oSockets = $this->bxRecordSockets();
        $oSockets->iLockLot = $this->iLotId;

        $this->assertSame(0, $oModule->startCall($this->iLotId)['code']);
        $this->assertNotEmpty($oSockets->aLockHeld, 'The call was announced.');
        $this->assertNotContains(true, $oSockets->aLockHeld, 'No event went while the chat was locked.');
    }

    public function testATrailingSlashOfTheServerIsDropped(): void
    {
        $this->bxModule()->getLiveKit(); // loads the class
        $this->assertSame('wss://example.livekit.cloud', (new BxMessengerLiveKit('https://example.livekit.cloud/', 'k', self::SECRET))->getUrl());
        $this->assertSame('wss://example.livekit.cloud', (new BxMessengerLiveKit(' wss://example.livekit.cloud// ', 'k', self::SECRET))->getUrl());
    }

    /**
     * A config in the module's place that allows every action but the denied ones and keeps those counted against
     * the member's limits.
     */
    private function bxSpyConfig(array $aDenied = []): object
    {
        $oModule = $this->bxModule();
        $oSpy = new class($oModule->_aModule) extends BxMessengerConfig {
            public array $aPerformed = [];
            public array $aDenied = [];
            public function isAllowedAction($sAction = BX_MSG_ACTION_SEND_MESSAGE, $iProfileId = 0, $bPerform = true)
            {
                if (in_array($sAction, $this->aDenied, true))
                    return 'Not allowed.';
                if ($bPerform)
                    $this->aPerformed[] = $sAction;
                return true;
            }
        };
        $oSpy->CNF = $oModule->_oConfig->CNF;
        $oSpy->aDenied = $aDenied;
        $this->bxSetModuleConfig($oSpy);
        return $oSpy;
    }

    /** The module keeps its config in a private store that has no setter. */
    private function bxSetModuleConfig(BxMessengerConfig $oConfig): void
    {
        $oStore = new ReflectionProperty(BxDolModule::class, '_aInstancesStorage');
        $aStore = $oStore->getValue($this->bxModule());
        $aStore['_oConfig'] = $oConfig;
        $oStore->setValue($this->bxModule(), $aStore);
    }

    public function testEachConnectionIsAParticipantOfItsOwn(): void
    {
        $iProfileId = $this->bxLoginInChat();
        $oModule = $this->bxModule();
        $this->bxUseLiveKit();
        if ($oModule->_oConfig->isAllowedAction(BX_MSG_ACTION_CREATE_VC, $iProfileId) !== true)
            $this->markTestSkipped('The test member cannot start video calls.');

        $aStart = $this->bxServices()->serviceStartCall(json_encode(['lot' => $this->iLotId]));
        $this->assertSame(0, $aStart['code'], $aStart['message'] ?? '');
        $this->assertSame($aStart['identity'], JWT::decode($aStart['token'], new Key(self::SECRET, 'HS256'))->sub, 'The window learns its participant, to send it back when it leaves.');
        $this->assertTrue(BxMessengerLiveKit::isIdentityOf($aStart['identity'], $iProfileId));
        $this->assertFalse(BxMessengerLiveKit::isIdentityOf($aStart['identity'], $iProfileId + 1));
        $this->assertFalse(BxMessengerLiveKit::isIdentityOf($iProfileId . '-x', $iProfileId));
        $this->assertFalse(BxMessengerLiveKit::isIdentityOf((string)$iProfileId, $iProfileId));

        $aAgain = $oModule->getCallAccess($this->iLotId, (string)$aStart['call']);
        $this->assertNotSame($aStart['identity'], $aAgain['identity'], 'A second device is another participant.');

        // A successful lookup confirms no other device remains.
        $oServer = new BxDolTestPhpServer(__DIR__, __DIR__ . '/empty-room.php');
        try {
            $oModule->_oConfig->CNF['LIVEKIT-URL'] = $oServer->url();
            $aLeave = $this->bxServices()->serviceLeaveCall(json_encode(['lot' => $this->iLotId, 'identity' => $aStart['identity']]));
        }
        finally {
            $oServer->stop();
        }
        $this->assertSame(0, $aLeave['code']);
        $this->assertSame(1, $aLeave['ended']);
    }

    public function testANewMessageMovesTheChatUpInOneRequest(): void
    {
        $iProfileId = $this->bxLoginInChat([990001, 990002]);
        $oModule = $this->bxModule();
        $oSockets = $this->bxRecordSockets();

        $iJotId = (int)$oModule->_oDb->addJot($this->iLotId, 'Hello', $iProfileId);
        $this->assertTrue($oModule->broadcastNewJot($this->iLotId, $iJotId));

        $aProfiles = array_values(array_filter($oSockets->aSent, fn($a) => str_starts_with((string)array_key_first($a), 'profile_')));
        $this->assertCount(1, $aProfiles, 'One request for every member\'s list.');
        $this->assertCount(3, $aProfiles[0]);
        $this->assertSame($this->iLotId, $aProfiles[0]['profile_990001']['convo']);
    }

    public function testCallEventsGoToTheOthersInOneRequest(): void
    {
        $iProfileId = $this->bxLoginInChat([990001, 990002]);
        $this->bxUseLiveKit();
        $oSockets = $this->bxRecordSockets();

        $this->bxModule()->sendCallEvent($this->iLotId, 'start');

        $this->assertCount(1, $oSockets->aSent, 'One request for all the members.');
        $aEvents = $oSockets->aSent[0];
        $this->assertSame(['call_990001', 'call_990002'], array_keys($aEvents), 'Everybody but the caller.');
        $this->assertSame($this->iLotId, $aEvents['call_990001']['convo']);
        $this->assertSame('start', $aEvents['call_990001']['call']);
        $this->assertSame($iProfileId, $aEvents['call_990001']['user_id']);
    }

    public function testNoCallEventsWithJitsi(): void
    {
        $this->bxLoginInChat([990001]);
        $this->bxUseLiveKit();
        $this->bxModule()->_oConfig->CNF['CALLS-PROVIDER'] = 'jitsi';
        $oSockets = $this->bxRecordSockets();

        $this->bxModule()->sendCallEvent($this->iLotId, 'start');

        $this->assertSame([], $oSockets->aSent, 'NEO would ring for a call it cannot join.');
    }

    public function testAJitsiCallLeftOpenEndsWithoutADuration(): void
    {
        $iProfileId = $this->bxLoginInChat([990001]);
        $oModule = $this->bxModule();
        $this->bxUseLiveKit();
        $this->bxRecordSockets();
        if ($oModule->_oConfig->isAllowedAction(BX_MSG_ACTION_CREATE_VC, $iProfileId) !== true)
            $this->markTestSkipped('The test member cannot start video calls.');
        // LiveKit does not answer: a Jitsi call has no room there anyway.
        $oModule->_oConfig->CNF['LIVEKIT-URL'] = 'http://127.0.0.1:1';
        $CNF = $oModule->_oConfig->CNF;

        // A Jitsi call of 21 hours ago that nobody ended.
        $oModule->_oConfig->CNF['CALLS-PROVIDER'] = 'jitsi';
        $aOld = $oModule->_oDb->createJVC($this->iLotId, 990001);
        $oModule->_oConfig->CNF['CALLS-PROVIDER'] = 'livekit';
        $iStart = time() - 21 * 3600 - 22 * 60;
        $oModule->_oDb->updateJVCItem($aOld['call'], $CNF['FJVCT_START'], $iStart);
        $this->assertSame('jitsi', $oModule->_oDb->getJVCItem($aOld['call'])[$CNF['FJVCT_PROVIDER']], 'A call keeps the service it went through.');

        $aStart = $this->bxServices()->serviceStartCall(json_encode(['lot' => $this->iLotId]));
        $this->assertSame(0, $aStart['code'], $aStart['message'] ?? '');
        $this->assertSame(1, $aStart['new'], 'A Jitsi call is not joined through LiveKit: a new call starts.');
        $this->assertNotSame($aOld['call'], $aStart['call']);
        $this->assertSame((int)$oModule->_oDb->getActiveJVCItem($this->iLotId, $CNF['FJVCT_ID']), $aStart['call'], 'The answer names the call the member is in.');

        $aOldItem = $oModule->_oDb->getJVCItem($aOld['call']);
        $this->assertSame($iStart, (int)$aOldItem[$CNF['FJVCT_END']], 'When it really ended is not known: no 21-hour duration.');
        $aOldCall = $this->bxCallOfMessage((int)$aOld['jot_id']);
        $this->assertSame(0, $aOldCall['active']);
        $this->assertSame($aOldCall['start'], $aOldCall['end']);

        // Leaving the new call ends that call, and the old one stays as it is.
        $aLeave = $this->bxServices()->serviceLeaveCall(json_encode(['lot' => $this->iLotId, 'call' => $aStart['call']]));
        $this->assertSame(1, $aLeave['ended']);
        $this->assertSame($aOldItem, $oModule->_oDb->getJVCItem($aOld['call']));
        $this->assertGreaterThan(0, (int)$oModule->_oDb->getJVCItem($aStart['call'])[$CNF['FJVCT_END']]);
    }

    public function testACallOfBeforeTheServiceWasKeptEndsWhenLiveKitShowsNobody(): void
    {
        $iProfileId = $this->bxLoginInChat([990001]);
        $oModule = $this->bxModule();
        $this->bxUseLiveKit();
        $this->bxRecordSockets();
        if ($oModule->_oConfig->isAllowedAction(BX_MSG_ACTION_CREATE_VC, $iProfileId) !== true)
            $this->markTestSkipped('The test member cannot start video calls.');
        $oModule->_oConfig->CNF['LIVEKIT-URL'] = 'http://127.0.0.1:1';
        $CNF = $oModule->_oConfig->CNF;

        $aOld = $oModule->_oDb->createJVC($this->iLotId, 990001);
        $oModule->_oDb->updateJVCItem($aOld['call'], $CNF['FJVCT_PROVIDER'], '');
        $oModule->_oDb->updateJVCItem($aOld['call'], $CNF['FJVCT_START'], time() - 3600);

        // No answer is distinct from a room with zero participants.
        $oCheck = new ReflectionMethod($oModule, 'getAbandonedCallId');
        $this->assertSame(0, $oCheck->invoke($oModule, $this->iLotId));
        $oServer = new BxDolTestPhpServer(__DIR__, __DIR__ . '/empty-room.php');
        try {
            $oModule->_oConfig->CNF['LIVEKIT-URL'] = $oServer->url();
            $aStart = $this->bxServices()->serviceStartCall(json_encode(['lot' => $this->iLotId]));
        }
        finally {
            $oServer->stop();
        }
        $this->assertSame(0, $aStart['code'], $aStart['message'] ?? '');
        $this->assertSame(1, $aStart['new'], 'An old call (a Jitsi one, most likely) is joined only while LiveKit shows someone in its room.');
        $aOldItem = $oModule->_oDb->getJVCItem($aOld['call']);
        $this->assertSame((int)$aOldItem[$CNF['FJVCT_START']], (int)$aOldItem[$CNF['FJVCT_END']]);

        $this->bxServices()->serviceLeaveCall(json_encode(['lot' => $this->iLotId, 'call' => $aStart['call']]));
    }

    public function testACallLeftOpenEndsWithoutADurationWhenTheNextOneStarts(): void
    {
        $iProfileId = $this->bxLoginInChat([990001]);
        $oModule = $this->bxModule();
        $this->bxUseLiveKit();
        $this->bxRecordSockets();
        if ($oModule->_oConfig->isAllowedAction(BX_MSG_ACTION_CREATE_VC, $iProfileId) !== true)
            $this->markTestSkipped('The test member cannot start video calls.');
        $CNF = $oModule->_oConfig->CNF;

        // A call nobody ended, no longer the chat's call.
        $aOld = $oModule->_oDb->createJVC($this->iLotId, 990001);
        $oModule->_oDb->updateJVCItem($aOld['call'], $CNF['FJVCT_START'], time() - 7200);
        $oModule->_oDb->updateJVC($this->iLotId, $CNF['FJVC_ACTIVE'], 0);

        $aOldCall = $this->bxCallOfMessage((int)$aOld['jot_id']);
        $this->assertSame(0, $aOldCall['active'], 'Its message shows no call in progress, so no Join.');
        $this->assertSame(0, $aOldCall['joinable']);

        $aStart = $this->bxServices()->serviceStartCall(json_encode(['lot' => $this->iLotId]));
        $this->assertSame(0, $aStart['code'], $aStart['message'] ?? '');
        $aOldItem = $oModule->_oDb->getJVCItem($aOld['call']);
        $this->assertSame((int)$aOldItem[$CNF['FJVCT_START']], (int)$aOldItem[$CNF['FJVCT_END']], 'Closed with no duration, not the two hours since it started.');

        $this->bxServices()->serviceLeaveCall(json_encode(['lot' => $this->iLotId, 'call' => $aStart['call']]));
    }

    public function testUnknownParticipantsDoNotEndAnotherDevicesCall(): void
    {
        $iProfile = $this->bxLoginInChat([990001]);
        $oModule = $this->bxModule();
        $this->bxUseLiveKit();
        $this->bxRecordSockets();
        $oModule->_oConfig->CNF['LIVEKIT-URL'] = 'http://127.0.0.1:1';
        $aCall = $oModule->_oDb->createJVC($this->iLotId, $iProfile);
        $this->assertFalse($oModule->getCallAccess($this->iLotId, $aCall['call'] + 1));
        $aAccess = $oModule->getCallAccess($this->iLotId, $aCall['call']);
        $this->assertIsArray($aAccess);
        $aResult = $oModule->leaveCall($this->iLotId, $aAccess['identity'], $aCall['call']);
        $this->assertSame(['code' => 1, 'ended' => 0], $aResult);
        $this->assertTrue($oModule->isCallInProgress($this->iLotId, $aCall['call']));
    }

    public function testLeavingTouchesOnlyTheCallTheWindowWasIn(): void
    {
        $iProfileId = $this->bxLoginInChat([990001]);
        $oModule = $this->bxModule();
        $this->bxUseLiveKit();
        $this->bxRecordSockets();
        $CNF = $oModule->_oConfig->CNF;

        // The member's call has ended, and 990001 has started another one since.
        $aMine = $oModule->_oDb->createJVC($this->iLotId, $iProfileId);
        $oModule->_oDb->closeJVC($this->iLotId);
        $aTheirs = $oModule->_oDb->createJVC($this->iLotId, 990001);
        $aBefore = $oModule->_oDb->getJVCItem($aTheirs['call']);

        $aLeave = $oModule->leaveCall($this->iLotId, '', $aMine['call']);
        $this->assertSame(['code' => 0, 'ended' => 1], $aLeave, 'The window\'s call is over: nothing to leave.');
        $this->assertSame($aBefore, $oModule->_oDb->getJVCItem($aTheirs['call']), 'The call in progress is not touched.');
        $this->assertSame($aTheirs['call'], (int)$oModule->_oDb->getActiveJVCItem($this->iLotId, $CNF['FJVCT_ID']));

        $this->assertFalse($oModule->_oDb->closeJVC(0), 'No chat, no call.');
        $iMineEnd = (int)$oModule->_oDb->getJVCItem($aMine['call'])[$CNF['FJVCT_END']];
        $oModule->_oDb->updateJVC($this->iLotId, $CNF['FJVC_ACTIVE'], $aMine['call']);
        $oModule->_oDb->closeJVC($this->iLotId, true);
        $this->assertSame($iMineEnd, (int)$oModule->_oDb->getJVCItem($aMine['call'])[$CNF['FJVCT_END']], 'A call that has ended keeps its end.');
    }

    /** Sockets that keep what is sent instead of sending it. */
    private function bxRecordSockets(): object
    {
        $oSockets = new class extends BxDolSockets {
            public array $aSent = [];
            /** The chat whose lock is checked as each event goes: whether it was held then. */
            public int $iLockLot = 0;
            public array $aLockHeld = [];
            public function __construct() {}
            public function isEnabled() { return true; }
            public function sendEvent($sSocket, $iContentId, $sEvent, $sMessage) { $this->bxLock(); $this->aSent[] = [$sEvent => $sMessage]; }
            public function sendEvents($sSocket, $iContentId, $aEvents) { $this->bxLock(); $this->aSent[] = $aEvents; }
            private function bxLock()
            {
                if ($this->iLockLot)
                    $this->aLockHeld[] = BxDolDb::getInstance()->getOne("SELECT IS_USED_LOCK(CONCAT(DATABASE(), '.bx_messenger_call_', :lot))", ['lot' => $this->iLockLot]) !== null;
            }
        };

        $this->oPriorSockets = $GLOBALS['bxDolClasses']['BxDolSockets'] ?? null;
        $this->bSocketsSet = true;
        $GLOBALS['bxDolClasses']['BxDolSockets'] = $oSockets;
        return $oSockets;
    }

    /** Signs the test member in and makes a private chat with them and the others; returns their profile id. */
    private function bxLoginInChat(array $aOthers = []): int
    {
        $this->bxLoginAsUser();
        $iProfileId = (int)bx_get_logged_profile_id();
        if (!$iProfileId)
            $this->markTestSkipped('The test member has no profile.');

        $oModule = $this->bxModule();
        $this->iPriorProfile = $oModule->setProfileId($iProfileId);
        $this->bProfileSet = true;

        $this->iLotId = (int)$oModule->_oDb->createNewLot($iProfileId, ['title' => 'Call test', 'type' => BX_IM_TYPE_PRIVATE], array_merge([$iProfileId], $aOthers));
        $this->assertGreaterThan(0, $this->iLotId);

        return $iProfileId;
    }

    private function bxUseLiveKit(): void
    {
        $oConfig = $this->bxModule()->_oConfig;
        $oConfig->CNF['ENABLE-JITSI'] = true;
        $oConfig->CNF['CALLS-PROVIDER'] = 'livekit';
        $oConfig->CNF['LIVEKIT-URL'] = self::URL;
        $oConfig->CNF['LIVEKIT-API-KEY'] = self::KEY;
        $oConfig->CNF['LIVEKIT-API-SECRET'] = self::SECRET;
        $oConfig->CNF['JITSI-ONLY-FOR-PRIVATE'] = false;
    }

    /** The 'call' of a message as the apps get it. */
    private function bxCallOfMessage(int $iJotId): array
    {
        $oModule = $this->bxModule();
        $aLot = $oModule->_oDb->getLotInfoById($this->iLotId);
        $aResult = $this->bxServices()->serviceGetConvoMessages(json_encode([
            'lot' => $aLot[$oModule->_oConfig->CNF['FIELD_HASH']],
            'jot' => $iJotId,
            'load' => 'ids',
        ]));

        $this->assertSame(0, $aResult['code'] ?? null);
        $this->assertCount(1, $aResult['jots']);
        $this->assertIsArray($aResult['jots'][0]['call']);
        return $aResult['jots'][0]['call'];
    }

    /** A new services object: the one BxDolService keeps reads the viewer once, maybe another test's. */
    private function bxServices(): BxMessengerServices
    {
        bx_import('Services', $this->bxModule()->_aModule);
        return new BxMessengerServices();
    }

    private function bxModule(): BxMessengerModule
    {
        return BxDolModule::getInstance('bx_messenger');
    }
}
