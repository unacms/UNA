<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * The AI assistants of an account (BxDolAgentMark) and account settings > Connectors: they are listed there with a name
 * and a switch only their account changes; a disconnected one leaves the list, keeps its name on its marks and comes
 * back as a new one; a deleted account leaves nothing. Outside a tool call of the MCP server nothing is marked.
 */
#[Group('integration')]
class AgentMarksTest extends BxDolIntegrationTestCase
{
    const OBJECT = 'agent_marks_test';

    private $_iAccountId = 0;
    private $_iProfileId = 0;
    private $_aTokens = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->bxLoginAsUser();
        $this->_iAccountId = (int)getLoggedId();
        $this->_iProfileId = (int)bx_get_logged_profile_id();
    }

    protected function tearDown(): void
    {
        BxDolAgentMark::leave();
        foreach ($this->_aTokens as $iId)
            BxDolApiTokens::revoke($iId, $this->_iAccountId);
        BxDolAgentMark::onAccountDelete($this->_iAccountId);
        BxDolDb::getInstance()->query("DELETE FROM `sys_agents_marks` WHERE `object` = :o", ['o' => self::OBJECT]);
        parent::tearDown();
    }

    public function testNothingIsMarkedOutsideAToolCallOrForSomeoneElse(): void
    {
        $this->assertFalse(BxDolAgentMark::add(self::OBJECT, 1, $this->_iProfileId));

        BxDolAgentMark::enter($this->connect('Claude'));
        $this->assertTrue(BxDolAgentMark::add(self::OBJECT, 1, $this->_iProfileId));
        $this->assertFalse(BxDolAgentMark::add(self::OBJECT, 2, -$this->_iProfileId), 'an anonymous one');
        $iOther = (int)BxDolDb::getInstance()->getOne("SELECT `id` FROM `sys_profiles` WHERE `account_id` <> :a LIMIT 1", ['a' => $this->_iAccountId]);
        $this->assertFalse(BxDolAgentMark::add(self::OBJECT, 3, $iOther), 'someone else\'s, such as the site\'s robot');
        BxDolAgentMark::leave();
        $this->assertFalse(BxDolAgentMark::add(self::OBJECT, 4, $this->_iProfileId));

        $aMark = BxDolAgentMark::get(self::OBJECT, 1);
        $this->assertSame(['Claude', false], [$aMark['name'], $aMark['public']]);
        $this->assertStringContainsString('Claude', $aMark['text']);
        $this->assertNotSame('', $aMark['hint']);
        foreach ([2, 3, 4] as $iId)
            $this->assertNull(BxDolAgentMark::get(self::OBJECT, $iId));

        BxDolAgentMark::remove(self::OBJECT, [1]);
        $this->assertNull(BxDolAgentMark::get(self::OBJECT, 1));
    }

    public function testTheNameIsPlainTextAndShownEscaped(): void
    {
        BxDolAgentMark::enter($this->connect("Claude & <b>co</b>\n\"x\""));
        BxDolAgentMark::add(self::OBJECT, 1, $this->_iProfileId);
        BxDolAgentMark::leave();
        $sCode = BxDolAgentMark::getCode(self::OBJECT, 1);
        $this->assertStringContainsString('Claude &amp; co', $sCode);
        $this->assertStringNotContainsString('<b>', $sCode);
    }

    public function testConnectorsListsTheAccountsOwnAssistants(): void
    {
        $this->assertSame('', BxDolAgentMark::getBlockCode());
        BxDolAgentMark::enter($this->connect('Claude'));
        BxDolAgentMark::add(self::OBJECT, 1, $this->_iProfileId);
        BxDolAgentMark::leave();

        $sBlock = BxDolAgentMark::getBlockCode();
        $this->assertStringContainsString('sys_grid_agents_clients', $sBlock);
        // the grid loads its rows with a request of its own
        $this->assertSame(['Claude'], array_column(BxDolAgentMark::getBlockDataAPI()['items'], 'name'));

        $aClient = $this->client();
        $fSwitch = new ReflectionMethod('BxDolGridAgentsClients', '_enable');
        $this->assertTrue($fSwitch->invoke(BxDolGrid::getObjectInstance('sys_grid_agents_clients'), $aClient['id'], true));
        $this->assertSame(1, (int)$this->client()['public']);
        $this->assertFalse(BxDolAgentMark::get(self::OBJECT, 1)['public'], 'What was added before stays private.');

        // another account neither reads nor changes it
        $this->assertEmpty(BxDolAgentMarkQuery::getInstance()->getClientById($aClient['id'], $this->_iAccountId + 1));
        BxDolAgentMark::updateClient($aClient['id'], $this->_iAccountId + 1, ['name' => 'Stolen', 'public' => 0]);
        $this->assertSame(['Claude', 1], [$this->client()['name'], (int)$this->client()['public']]);

        $this->assertFalse(BxDolAgentMark::updateClient($aClient['id'], $this->_iAccountId, ['name' => ' <i></i> ']));
        $this->assertTrue(BxDolAgentMark::updateClient($aClient['id'], $this->_iAccountId, ['name' => 'Claude at work']));
        $this->assertSame('Claude at work', BxDolAgentMark::get(self::OBJECT, 1)['name']);
    }

    #[DataProvider('openingRequests')]
    public function testAnAssistantIsListedWhenItConnects(string $sMethod): void
    {
        $oServer = new BxDolMcpServer($this->connect('Cursor'));
        $fSend = function (string $sMethod) use ($oServer) {
            return $oServer->handle((object)['jsonrpc' => '2.0', 'id' => 1, 'method' => $sMethod, 'params' => (object)['_meta' => (object)[
                'io.modelcontextprotocol/protocolVersion' => BxDolMcpServer::PROTOCOL_VERSION,
                'io.modelcontextprotocol/clientCapabilities' => new stdClass(),
            ]]]);
        };
        $fSend('ping');
        $this->assertSame('', BxDolAgentMark::getBlockCode());

        $this->assertArrayHasKey('result', $fSend($sMethod));
        $this->assertStringContainsString('sys_grid_agents_clients', BxDolAgentMark::getBlockCode());
        $aClient = $this->client();
        $this->assertSame(['Cursor', 0], [$aClient['name'], (int)$aClient['public']]);
        $this->assertFalse(BxDolAgentMark::add(self::OBJECT, 1, $this->_iProfileId), 'Connecting marks nothing.');

        // the name and the switch chosen before its first tool call stay when it connects again
        BxDolAgentMark::updateClient($aClient['id'], $this->_iAccountId, ['name' => 'Cursor at work', 'public' => 1]);
        $fSend($sMethod);
        $this->assertSame([$aClient['id'], 'Cursor at work', 1], [$this->client()['id'], $this->client()['name'], (int)$this->client()['public']]);
    }

    public function testAClientWhoseRequestIsRefusedIsNotListed(): void
    {
        $oServer = new BxDolMcpServer($this->connect('Cursor'));
        foreach (['server/discover', 'tools/list'] as $sMethod) {
            $oMessage = (object)['jsonrpc' => '2.0', 'id' => 1, 'method' => $sMethod, 'params' => (object)['_meta' => (object)[
                'io.modelcontextprotocol/protocolVersion' => '1999-01-01',
                'io.modelcontextprotocol/clientCapabilities' => new stdClass(),
            ]]];
            $this->assertArrayHasKey('error', $oServer->handle($oMessage), 'A version the server does not speak.');

            $oMessage->params = new stdClass();
            $this->assertArrayHasKey('error', $oServer->handle($oMessage, BxDolMcpServer::PROTOCOL_VERSION), 'No _meta.');
            $this->assertArrayHasKey('error', $oServer->handle($oMessage, '1999-01-01'), 'The same in the header.');
        }
        $this->assertSame('', BxDolAgentMark::getBlockCode());
    }

    public static function openingRequests(): array
    {
        return [['initialize'], ['server/discover'], ['tools/list']];
    }

    public function testTheAppsGetTheNameAsItIsAndErrorsAsBlocks(): void
    {
        BxDolAgentMark::enter($this->connect('Claude & co'));
        BxDolAgentMark::leave();
        $oGrid = BxDolGrid::getObjectInstance('sys_grid_agents_clients');
        $fCell = new ReflectionMethod($oGrid, '_getCellName');
        $aField = ['title' => '', 'translatable' => 0, 'attr_cell' => []];
        $this->assertStringContainsString('Claude &amp; co', $fCell->invoke($oGrid, 'Claude & co', 'name', $aField, []));

        $oApi = new ReflectionProperty($oGrid, '_bIsApi');
        $mBefore = $oApi->getValue($oGrid);
        $oApi->setValue($oGrid, true);
        try {
            $this->assertSame(['type' => 'text', 'value' => 'Claude & co'], $fCell->invoke($oGrid, 'Claude & co', 'name', $aField, []));

            // no such assistant of this account
            $_GET['id'] = 0;
            $this->assertSame([bx_api_get_block('msg', _t('_sys_txt_access_denied'))], $oGrid->performActionEdit());
        }
        finally {
            unset($_GET['id']);
            $oApi->setValue($oGrid, $mBefore);
        }
    }

    public function testADisconnectedAssistantKeepsItsNameAndLosesItsSwitch(): void
    {
        $oAuth = $this->connect('Claude');
        BxDolAgentMark::enter($oAuth);
        BxDolAgentMark::add(self::OBJECT, 1, $this->_iProfileId);
        BxDolAgentMark::leave();
        BxDolAgentMark::updateClient($this->client()['id'], $this->_iAccountId, ['public' => 1]);

        $this->assertTrue(BxDolApiTokens::revoke($oAuth->getTokenRef()['personal_id'], $this->_iAccountId));
        $this->assertSame('', BxDolAgentMark::getBlockCode());
        $this->assertSame('Claude', BxDolAgentMark::get(self::OBJECT, 1)['name']);

        // the same connection again (an app connected anew, or a token id given again) starts private
        BxDolAgentMark::enter($oAuth);
        $this->assertSame(0, (int)$this->client()['public']);
    }

    public function testADeletedAccountLeavesNothing(): void
    {
        BxDolAgentMark::enter($this->connect('Claude'));
        BxDolAgentMark::add(self::OBJECT, 1, $this->_iProfileId);
        BxDolAgentMark::onAccountDelete($this->_iAccountId);
        $oDb = BxDolDb::getInstance();
        $this->assertSame([0, 0], [
            (int)$oDb->getOne("SELECT COUNT(*) FROM `sys_agents_clients` WHERE `account_id` = :a", ['a' => $this->_iAccountId]),
            (int)$oDb->getOne("SELECT COUNT(*) FROM `sys_agents_marks` WHERE `object` = :o", ['o' => self::OBJECT]),
        ]);
    }

    public function testAnAssistantIsDisconnectedFromItsOwnListByItsAccountOnly(): void
    {
        $oAuth = $this->connect('Claude');
        BxDolAgentMark::enter($oAuth);
        BxDolAgentMark::leave();
        $iClient = (int)$this->client()['id'];
        $iToken = (int)$oAuth->getTokenRef()['personal_id'];

        $this->assertFalse(BxDolAgentMark::disconnectClient($iClient, $this->_iAccountId + 1), 'another account\'s');
        $this->assertNotEmpty(BxDolApiQuery::getInstance()->getTokenById($iToken));

        $fDelete = new ReflectionMethod('BxDolGridAgentsClients', '_delete');
        $this->assertTrue($fDelete->invoke(BxDolGrid::getObjectInstance('sys_grid_agents_clients'), $iClient));
        $this->assertEmpty(BxDolApiQuery::getInstance()->getTokenById($iToken));
        $this->assertSame('', BxDolAgentMark::getBlockCode());
        $this->assertFalse(BxDolAgentMark::disconnectClient($iClient, $this->_iAccountId), 'It is gone.');
    }

    public function testAnAssistantThatSignedInIsNotAmongTheSitesAndLosesItsTokens(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_oauth'))
            $this->markTestSkipped('bx_oauth is not installed.');

        $oDb = BxDolDb::getInstance();
        $oModule = BxDolModule::getInstance('bx_oauth');
        $aClients = [];
        foreach (['Assistant' => 600, 'Site' => 600, 'Expired' => -600] as $sTitle => $iLeft) {
            $aClients[$sTitle] = 'agent_marks_test_' . bin2hex(random_bytes(4));
            $oDb->query("INSERT INTO `bx_oauth_clients` SET `title` = :n, `client_id` = :c, `redirect_uri` = 'http://localhost/'", ['n' => 'Test ' . $sTitle, 'c' => $aClients[$sTitle]]);
            $oDb->query("INSERT INTO `bx_oauth_refresh_tokens` (`refresh_token`, `client_id`, `user_id`, `expires`, `scope`) VALUES (:t, :c, :u, :e, 'api')", ['t' => bin2hex(random_bytes(20)), 'c' => $aClients[$sTitle], 'u' => $this->_iProfileId, 'e' => date('Y-m-d H:i:s', time() + $iLeft)]);
        }

        try {
            $oAuth = $this->createStub(BxDolApiV2Auth::class);
            $oAuth->method('getTokenRef')->willReturn(['client_id' => $aClients['Assistant']]);
            $oAuth->method('getProfileId')->willReturn($this->_iProfileId);
            BxDolAgentMark::enter($oAuth);
            BxDolAgentMark::leave();

            $this->assertSame([$aClients['Assistant']], BxDolAgentMark::getClientApps($this->_iAccountId));
            $sApps = $oModule->serviceConnectedApps();
            $this->assertStringContainsString('Test Site', $sApps);
            $this->assertStringNotContainsString('Test Assistant', $sApps);
            $this->assertStringNotContainsString('Test Expired', $sApps);

            $this->assertTrue(BxDolAgentMark::disconnectClient($this->client()['id'], $this->_iAccountId));
            $this->assertSame([], BxDolAgentMark::getClientApps($this->_iAccountId));
            $this->assertFalse($oModule->_oDb->isAppConnected($aClients['Assistant'], $this->_iProfileId));
            $this->assertTrue($oModule->_oDb->isAppConnected($aClients['Site'], $this->_iProfileId));
        }
        finally {
            foreach ($aClients as $sClient) {
                $oDb->query("DELETE FROM `bx_oauth_refresh_tokens` WHERE `client_id` = :c", ['c' => $sClient]);
                $oDb->query("DELETE FROM `bx_oauth_clients` WHERE `client_id` = :c", ['c' => $sClient]);
            }
        }
    }

    public function testConnectedAppsAreShownByName(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_oauth'))
            $this->markTestSkipped('bx_oauth is not installed.');

        $oDb = BxDolDb::getInstance();
        $sClient = 'agent_marks_test_' . bin2hex(random_bytes(4));
        $sToken = bin2hex(random_bytes(20));
        $oDb->query("INSERT INTO `bx_oauth_clients` SET `title` = 'Cursor <1>', `client_id` = :c, `redirect_uri` = 'http://localhost/'", ['c' => $sClient]);
        $oDb->query("INSERT INTO `bx_oauth_access_tokens` (`access_token`, `client_id`, `user_id`, `expires`, `scope`) VALUES (:t, :c, :u, :e, 'api')", ['t' => $sToken, 'c' => $sClient, 'u' => $this->_iProfileId, 'e' => date('Y-m-d H:i:s', time() + 600)]);
        try {
            $this->assertStringContainsString('<span class="min-w-0 truncate">Cursor &lt;1&gt;</span>', bx_srv('bx_oauth', 'connected_apps'));
            $this->assertSame('Cursor <1>', bx_srv('bx_oauth', 'get_app_title', [$sClient]));
            $this->assertSame('', bx_srv('bx_oauth', 'get_app_title', ['no_such_client']));
        }
        finally {
            $oDb->query("DELETE FROM `bx_oauth_access_tokens` WHERE `access_token` = :t", ['t' => $sToken]);
            $oDb->query("DELETE FROM `bx_oauth_clients` WHERE `client_id` = :c", ['c' => $sClient]);
        }
    }

    /** A connection of the account with a personal token of that name. */
    private function connect(string $sName): BxDolApiV2Auth
    {
        $a = BxDolApiTokens::create($this->_iAccountId, $sName, 30);
        $this->assertIsArray($a, is_string($a) ? $a : '');
        $this->_aTokens[] = (int)$a['id'];

        $oAuth = $this->createStub(BxDolApiV2Auth::class);
        $oAuth->method('getTokenRef')->willReturn(['personal_id' => (int)$a['id']]);
        $oAuth->method('getProfileId')->willReturn($this->_iProfileId);
        return $oAuth;
    }

    private function client(): array
    {
        return BxDolDb::getInstance()->getRow("SELECT * FROM `sys_agents_clients` WHERE `account_id` = :a AND `ref` IS NOT NULL", ['a' => $this->_iAccountId]);
    }
}
