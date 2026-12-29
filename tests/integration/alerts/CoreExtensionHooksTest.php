<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * A hook handler for the test: records each alert it gets and lets the test change its extras.
 */
class BxTestCoreExtensionHooksAlertsResponse extends BxDolAlertsResponse
{
    public static $aAlerts = [];

    /** @var callable|null gets the alert, may change its extras by ref */
    public static $fChange = null;

    public function response($oAlert)
    {
        self::$aAlerts[] = [
            'unit' => $oAlert->sUnit,
            'action' => $oAlert->sAction,
            'object' => (int)$oAlert->iObject,
            'sender' => (int)$oAlert->iSender,
            'extras' => $oAlert->aExtras,
        ];

        if (self::$fChange)
            call_user_func(self::$fChange, $oAlert);
    }
}

/**
 * The hooks that let a module change a core decision without a core patch:
 * - `simple_search` / `get_object_instance` and the existing keyword class override;
 * - `system` / `ai_chat_context_check`: who may chat with an AI agent in a context;
 * - `bx_timeline` / `is_allowed_edit` and `is_allowed_delete`: a module may deny editing or deleting an event, its author
 *   included, admins are not asked;
 * - `system` / `connection_do_api`: the reply to a connection action from the apps;
 * and the `sys_account` / `confirmed` socket event, sent however the email gets confirmed.
 *
 * Handlers are added to the alerts cache for the test only. Whatever a test changes is put back.
 */
#[Group('integration')]
class CoreExtensionHooksTest extends BxDolIntegrationTestCase
{
    protected const HANDLER = 'phpunit_core_extension_hooks';
    protected const FOLLOW = 'sys_profiles_subscriptions';

    protected $_aAlertsCacheBackup;
    protected $_aGetBackup;
    protected $_oSocketsBackup;
    protected $_bSocketsReplaced = false;
    protected $_aSent = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->_aGetBackup = $_GET;
        BxTestCoreExtensionHooksAlertsResponse::$aAlerts = [];
        BxTestCoreExtensionHooksAlertsResponse::$fChange = null;
    }

    protected function tearDown(): void
    {
        if ($this->_aAlertsCacheBackup !== null)
            (new ReflectionProperty(BxDolAlerts::class, '_aCacheData'))->setValue(null, $this->_aAlertsCacheBackup);

        if ($this->_bSocketsReplaced) {
            if ($this->_oSocketsBackup)
                $GLOBALS['bxDolClasses']['BxDolSockets'] = $this->_oSocketsBackup;
            else
                unset($GLOBALS['bxDolClasses']['BxDolSockets']);
        }

        BxTestCoreExtensionHooksAlertsResponse::$fChange = null;
        $_GET = $this->_aGetBackup ?? [];

        parent::tearDown();
    }

    protected function bxInstallHandler(string $sUnit, array $aActions): void
    {
        new BxDolAlerts('system', 'phpunit_init', 0, 0);

        $oProp = new ReflectionProperty(BxDolAlerts::class, '_aCacheData');
        if ($this->_aAlertsCacheBackup === null)
            $this->_aAlertsCacheBackup = $oProp->getValue();

        $aCache = $oProp->getValue();
        $aCache['handlers'][self::HANDLER] = [
            'name' => self::HANDLER,
            'class' => BxTestCoreExtensionHooksAlertsResponse::class,
            'file' => 'tests/integration/alerts/CoreExtensionHooksTest.php',
            'service_call' => '',
            'active' => 1,
        ];
        foreach ($aActions as $sAction)
            $aCache['alerts'][$sUnit][$sAction][] = self::HANDLER;
        $oProp->setValue(null, $aCache);
    }

    protected function bxRecordSockets(): void
    {
        $oSockets = $this->createStub(BxDolSockets::class);
        $oSockets->method('isEnabled')->willReturn(true);
        $oSockets->method('sendEvent')->willReturnCallback(function ($sSocket, $iContentId, $sEvent, $sMessage) {
            $this->_aSent[] = [$sSocket, (int)$iContentId, $sEvent, $sMessage];
        });

        $this->_oSocketsBackup = $GLOBALS['bxDolClasses']['BxDolSockets'] ?? null;
        $this->_bSocketsReplaced = true;
        $GLOBALS['bxDolClasses']['BxDolSockets'] = $oSockets;
    }

    protected function bxAlerts(string $sAction): array
    {
        return array_values(array_filter(BxTestCoreExtensionHooksAlertsResponse::$aAlerts, function ($a) use ($sAction) {
            return $a['action'] === $sAction;
        }));
    }

    public function testSearchInstancesAreIndependentAndKeepTheRequestedClass(): void
    {
        $this->bxInstallHandler('simple_search', ['get_object_instance']);
        $oFirst = BxDolSearch::getObjectInstance(['unused_section']);
        $oFirst->setUnitsSlice(5, 10);
        $oSecond = BxDolSearch::getObjectInstance(['unused_section']);
        $this->assertNotSame($oFirst, $oSecond);
        $this->assertNull((new ReflectionProperty(BxDolSearch::class, '_aUnitsSlice'))->getValue($oSecond));
        $this->assertFalse($oSecond->getSearchResultObject('unused_section'));
        $aAlerts = $this->bxAlerts('get_object_instance');
        $this->assertCount(2, $aAlerts);
        $this->assertSame(BxDolSearch::class, $aAlerts[0]['extras']['class']);
        $this->assertSame(['unused_section'], $aAlerts[0]['extras']['choice']);

        BxTestCoreExtensionHooksAlertsResponse::$fChange = static function ($oAlert) use ($oFirst) {
            $oAlert->aExtras['instance'] = $oFirst;
        };
        $this->assertInstanceOf(BxTemplSearch::class, BxTemplSearch::getObjectInstance());
    }

    public function testKeywordServiceUsesTheSearchFactory(): void
    {
        $this->bxInstallHandler('simple_search', ['get_object_instance']);
        BxTestCoreExtensionHooksAlertsResponse::$fChange = static function ($oAlert) {
            $oAlert->aExtras['instance'] = new class($oAlert->aExtras['choice']) extends BxTemplSearch {
                public function response()
                {
                    return $this->_aCustomSearchCondition['keyword'];
                }
            };
        };
        $oServices = new BxTemplServicesSearch();
        $this->assertSame('fixture', $oServices->serviceKeywordSearch('unused_section', ['keyword' => 'fixture']));
        $this->assertSame(['unused_section'], $this->bxAlerts('get_object_instance')[0]['extras']['choice']);
    }


    public function testStandaloneKeywordSearchHookStillControlsTheSearchPage(): void
    {
        $this->bxInstallHandler('system', ['search_keyword']);
        $oCustom = new class {
            public function __construct(public $mSection = null) {}
            public array $aSettings = [];

            public function __call($sName, $aArgs)
            {
                $this->aSettings[$sName] = $aArgs[0];
            }
        };
        BxTestCoreExtensionHooksAlertsResponse::$fChange = static function ($oAlert) use ($oCustom) {
            $oAlert->aExtras['class_name_ref'] = $oCustom::class;
        };
        $_GET['section'] = 'custom_section';
        $oMethod = new ReflectionMethod(BxBaseServicesSearch::class, '_getSearchObject');
        $oSearch = $oMethod->invoke(new BxTemplServicesSearch());
        $this->assertInstanceOf($oCustom::class, $oSearch);
        $this->assertSame('custom_section', $oSearch->mSection);
        $this->assertSame(['setLiveSearch', 'setMetaType', 'setCategoryObject'], array_keys($oSearch->aSettings));
    }


    public function testAiChatContextCheckCanDenyAndGetsANormalizedContext(): void
    {
        $this->bxInstallHandler('system', ['ai_chat_context_check']);
        BxTestCoreExtensionHooksAlertsResponse::$fChange = function ($oAlert) {
            $oAlert->aExtras['allowed'] = false;
        };

        // a negative context is a site-wide chat, as BxDolAiChat::resolveChatHistoryContextPid takes it
        $_GET['context'] = '-5';

        $oTrigger = (new ReflectionClass(BxDolAiTriggerChat::class))->newInstanceWithoutConstructor();
        $oMethod = new ReflectionMethod(BxDolAiTriggerChat::class, 'historyParams');
        $aAgent = ['id' => 987654, 'active' => 1];

        $this->assertFalse($oMethod->invoke($oTrigger, $aAgent), 'A handler denies the chat.');

        $aAlerts = $this->bxAlerts('ai_chat_context_check');
        $this->assertCount(1, $aAlerts);
        $this->assertSame(987654, $aAlerts[0]['object']);
        $this->assertSame(0, $aAlerts[0]['extras']['context_pid']);
        $this->assertSame($aAgent, $aAlerts[0]['extras']['agent']);
        $this->assertTrue($aAlerts[0]['extras']['require_post'], 'Posting in the context is required unless a handler says otherwise.');
    }

    public function testTimelineHookDeniesEditAndDeleteToTheAuthorButNotToAdmins(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_timeline'))
            $this->markTestSkipped('Timeline is not installed.');

        $this->bxInstallHandler('bx_timeline', ['is_allowed_edit', 'is_allowed_delete']);
        BxTestCoreExtensionHooksAlertsResponse::$fChange = function ($oAlert) {
            $oAlert->aExtras['result'] = 'locked';
        };

        $this->bxLoginAsUser();
        $iUser = (int)bx_get_logged_profile_id();
        if (!$iUser)
            $this->markTestSkipped('The test user has no profile.');

        $oModule = BxDolModule::getInstance('bx_timeline');
        $aEvent = [
            'id' => 987654,
            'owner_id' => $iUser,
            'object_id' => $iUser,
            'type' => $oModule->_oConfig->getPrefix('common_post') . 'post',
            'action' => '',
        ];

        $this->assertSame('locked', $oModule->isAllowedEdit($aEvent), 'The author may not edit an event a module has locked.');
        $this->assertSame('locked', $oModule->isAllowedDelete($aEvent), 'The author may not delete an event a module has locked.');

        $aEdit = $this->bxAlerts('is_allowed_edit');
        $this->assertCount(1, $aEdit);
        $this->assertSame(987654, $aEdit[0]['object']);
        $this->assertSame($iUser, $aEdit[0]['sender']);
        $this->assertSame($aEvent, $aEdit[0]['extras']['event']);
        $this->assertFalse($aEdit[0]['extras']['perform']);

        // no opinion: the usual checks decide
        BxTestCoreExtensionHooksAlertsResponse::$fChange = null;
        $this->assertNotSame('locked', $oModule->isAllowedDelete($aEvent));

        // admins are not asked
        BxTestCoreExtensionHooksAlertsResponse::$aAlerts = [];
        BxTestCoreExtensionHooksAlertsResponse::$fChange = function ($oAlert) {
            $oAlert->aExtras['result'] = 'locked';
        };
        $this->bxLoginAsAdmin();
        $aEvent['owner_id'] = $aEvent['object_id'] = (int)bx_get_logged_profile_id();
        $this->assertTrue($oModule->isAllowedEdit($aEvent));
        $this->assertTrue($oModule->isAllowedDelete($aEvent));
        $this->assertSame([], BxTestCoreExtensionHooksAlertsResponse::$aAlerts);
    }

    public function testConnectionDoApiChangesTheReply(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons'))
            $this->markTestSkipped('Persons is not installed.');

        $this->bxLoginAsAdmin();
        $iViewer = (int)bx_get_logged_profile_id();
        $iOther = (int)BxDolDb::getInstance()->getOne("SELECT `id` FROM `sys_profiles` WHERE `type` = 'bx_persons' AND `status` = 'active' AND `id` <> :id ORDER BY `id` DESC LIMIT 1", ['id' => $iViewer]);
        if (!$iViewer || !$iOther)
            $this->markTestSkipped('The site has no other person.');

        $_GET['api'] = 1;
        $this->bxInstallHandler('system', ['connection_do_api']);
        BxTestCoreExtensionHooksAlertsResponse::$fChange = function ($oAlert) {
            $oAlert->aExtras['result']['redirect'] = '/phpunit';
        };

        $oConnection = BxDolConnection::getObjectInstance(self::FOLLOW);
        $bFollows = (bool)$oConnection->isConnected($iViewer, $iOther);
        $sFirst = $bFollows ? 'remove' : 'add';
        $sBack = $bFollows ? 'add' : 'remove';

        try {
            $aReply = bx_srv('system', 'perform', [['o' => self::FOLLOW, 'a' => $sFirst, 'iid' => $iViewer, 'cid' => $iOther]], 'TemplServiceConnections');
        }
        finally {
            BxTestCoreExtensionHooksAlertsResponse::$fChange = null;
            bx_srv('system', 'perform', [['o' => self::FOLLOW, 'a' => $sBack, 'iid' => $iViewer, 'cid' => $iOther]], 'TemplServiceConnections');
        }

        $this->assertSame($sBack, $aReply['a'] ?? null, 'The reply names the next action, as before.');
        $this->assertSame('/phpunit', $aReply['redirect'] ?? null, 'A handler adds to the reply.');

        $aAlerts = $this->bxAlerts('connection_do_api');
        $this->assertNotEmpty($aAlerts);
        $this->assertSame(self::FOLLOW, $aAlerts[0]['extras']['params']['o']);
        $this->assertInstanceOf(BxDolConnection::class, $aAlerts[0]['extras']['connection']);
        $this->assertSame($iViewer, $aAlerts[0]['sender']);
        $this->assertSame($bFollows, (bool)$oConnection->isConnected($iViewer, $iOther), 'The connection is as it was.');
    }

    public function testConfirmedSocketEventHoweverTheEmailIsConfirmed(): void
    {
        $oAccount = $this->bxAccount('user');
        $iId = (int)$oAccount->id();
        $oDb = BxDolDb::getInstance();
        $iConfirmed = (int)$oDb->getOne("SELECT `email_confirmed` FROM `sys_accounts` WHERE `id` = :id", ['id' => $iId]);

        $this->bxRecordSockets();

        try {
            // as an administrator does it in Studio
            $oDb->query("UPDATE `sys_accounts` SET `email_confirmed` = 0 WHERE `id` = :id", ['id' => $iId]);
            $oDb->cleanMemoryAll();
            $this->assertTrue($oAccount->updateEmailConfirmed(true, false, $iId));
            $this->assertContains(['sys_account', $iId, 'confirmed', ''], $this->_aSent);

            // unconfirming sends nothing
            $this->_aSent = [];
            $this->assertTrue($oAccount->updateEmailConfirmed(false, false, $iId));
            $this->assertSame([], $this->_aSent);
        }
        finally {
            $oDb->query("UPDATE `sys_accounts` SET `email_confirmed` = :c WHERE `id` = :id", ['c' => $iConfirmed, 'id' => $iId]);
            $oDb->cleanMemoryAll();
            BxDolAccount::getInstance($iId, true);
        }
    }
}
