<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Account settings > Connectors for the apps (NEO): one block with plain texts and the account's own lists, a new token
 * given once in a block of its own, and an app disconnected only by a POST with the account's token.
 */
#[Group('integration')]
class ConnectorsApiTest extends BxDolIntegrationTestCase
{
    const TITLE = 'Connectors & <API> test';

    private $_iAccountId = 0;
    private $_sMcp = '';
    private $_sClient = '';
    private $_aServer = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->_aServer = $_SERVER;
        $this->_sMcp = (string)getParam('sys_mcp_enable');
        $this->bxLoginAsUser();
        $this->_iAccountId = (int)getLoggedId();
        $_GET['api'] = 1;
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->_aServer;
        unset($_GET['api'], $_GET['client_id'], $_GET['csrf_token'], $_POST['client_id'], $_POST['csrf_token']);
        setParam('sys_mcp_enable', $this->_sMcp);

        foreach (BxDolApiQuery::getInstance()->getTokensByAccount($this->_iAccountId) as $aToken)
            if ($aToken['title'] === self::TITLE)
                BxDolApiTokens::revoke($aToken['id'], $this->_iAccountId);
        BxDolAgentMark::onAccountDelete($this->_iAccountId);

        if ($this->_sClient !== '') {
            $oDb = BxDolDb::getInstance();
            $oDb->query("DELETE FROM `bx_oauth_refresh_tokens` WHERE `client_id` = :c", ['c' => $this->_sClient]);
            $oDb->query("DELETE FROM `bx_oauth_clients` WHERE `client_id` = :c", ['c' => $this->_sClient]);
        }
        parent::tearDown();
    }

    public function testTheAppsGetOneBlockWithPlainTexts(): void
    {
        setParam('sys_mcp_enable', 'on');
        $aCreated = BxDolApiTokens::create($this->_iAccountId, self::TITLE, 30);
        $this->assertIsArray($aCreated);
        BxDolAgentMarkQuery::getInstance()->addClient($this->_iAccountId, 'token:' . $aCreated['id'], 'Claude & co', time());

        $aBlocks = bx_srv('system', 'account_settings_connectors', [], 'TemplServiceAccount');
        $this->assertSame(['connectors'], array_column($aBlocks, 'type'));
        $aData = $aBlocks[0]['data'];

        $this->assertSame([BxDolApiTokens::getMcpUrl(), BxDolApiTokens::getMcpPrompt()], array_column($aData['clients'], 'value'));
        $this->assertFalse($aData['open']);

        $this->assertSame('sys_grid_agents_clients', $aData['agents']['object']);
        $this->assertSame([['Claude & co', false]], array_map(fn($a) => [$a['name'], $a['public']], $aData['agents']['items']));

        $aToken = array_values(array_filter($aData['tokens']['items'], fn($a) => $a['id'] === (int)$aCreated['id']))[0];
        $this->assertSame([self::TITLE, 0, false, ''], [$aToken['title'], $aToken['last_used'], $aToken['expired'], $aToken['profile']]);
        $this->assertStringNotContainsString($aCreated['token'], json_encode($aData), 'The token itself is never listed.');
    }

    public function testWhileTheServerIsOffOnlyTheTokensAreThere(): void
    {
        setParam('sys_mcp_enable', '');
        $aData = BxDolApiTokens::getBlockDataAPI();
        $this->assertSame([[], true, []], [$aData['clients'], $aData['open'], $aData['agents']]);
    }

    public function testAGuestGetsNothing(): void
    {
        bx_logout(false);
        $this->assertSame('', bx_srv('system', 'account_settings_connectors', [], 'TemplServiceAccount'));
        $this->assertSame([], BxDolAgentMark::getBlockDataAPI());
    }

    public function testAnAppIsDisconnectedOnlyByAPostWithTheAccountsToken(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_oauth'))
            $this->markTestSkipped('bx_oauth is not installed.');

        $this->_sClient = 'connectors_api_test_' . bin2hex(random_bytes(4));
        $iProfileId = (int)bx_get_logged_profile_id();
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `bx_oauth_clients` SET `title` = 'Site & co', `client_id` = :c, `redirect_uri` = 'http://localhost/'", ['c' => $this->_sClient]);
        $oDb->query("INSERT INTO `bx_oauth_refresh_tokens` (`refresh_token`, `client_id`, `user_id`, `expires`, `scope`) VALUES (:t, :c, :u, :e, 'api')", ['t' => bin2hex(random_bytes(20)), 'c' => $this->_sClient, 'u' => $iProfileId, 'e' => date('Y-m-d H:i:s', time() + 600)]);

        // not through bx_srv: it remembers the site's answer from another test
        $oModule = BxDolModule::getInstance('bx_oauth');
        $aApps = $oModule->serviceConnectedApps();
        $aApp = array_values(array_filter($aApps['items'], fn($a) => $a['client_id'] === $this->_sClient))[0];
        $this->assertSame(['Site & co', _t('_bx_oauth_connected_apps_confirm', 'Site & co')], [$aApp['title'], $aApp['confirm']]);

        $this->assertTrue(BxDolService::isSafeService('bx_oauth', 'disconnect_app'));
        $fConnected = fn() => $oModule->_oDb->isAppConnected($this->_sClient, $iProfileId);

        $_POST['client_id'] = $_GET['client_id'] = $this->_sClient;
        foreach ([['GET', $aApps['csrf_token']], ['POST', ''], ['POST', 'wrong']] as list($sMethod, $sToken)) {
            $_SERVER['REQUEST_METHOD'] = $sMethod;
            $_POST['csrf_token'] = $_GET['csrf_token'] = $sToken;
            $this->assertSame(['disconnected' => false], $oModule->serviceDisconnectApp());
            $this->assertTrue($fConnected());
        }

        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['csrf_token'] = $_GET['csrf_token'] = $aApps['csrf_token'];
        $this->assertSame(['disconnected' => true], $oModule->serviceDisconnectApp());
        $this->assertFalse($fConnected());
    }
}
