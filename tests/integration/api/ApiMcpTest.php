<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Personal access tokens and the MCP server over real HTTP (PHP's built-in server in front of
 * api_mcp.php and api_v2.php): a token signs in to API v2 and to /api/mcp as its account, a
 * revoked or expired one does not, a member gets the API v2 operations as tools and an operator
 * also the agent tools switched on for operators.
 */
#[Group('integration')]
class ApiMcpTest extends ApiV2TestCase
{
    protected $_aPersonalTokens = [];
    protected $_sMcpEnable = null;

    protected function setUp(): void
    {
        parent::setUp();
        // the MCP server's own switch, off as installed: on for the test, put back after
        $this->_sMcpEnable = (string)getParam(BxDolMcpServer::OPTION_ENABLE);
        if ($this->_sMcpEnable !== 'on')
            setParam(BxDolMcpServer::OPTION_ENABLE, 'on');
    }

    protected function tearDown(): void
    {
        foreach ($this->_aPersonalTokens as list($iId, $iAccountId))
            BxDolApiTokens::revoke($iId, $iAccountId);
        if ($this->_sMcpEnable !== null && (string)getParam(BxDolMcpServer::OPTION_ENABLE) !== $this->_sMcpEnable)
            setParam(BxDolMcpServer::OPTION_ENABLE, $this->_sMcpEnable);
        parent::tearDown();
    }

    public function testTheServerIsOffWithItsSwitch()
    {
        list(, $sToken) = $this->personalToken($this->bxAccount('user'));
        setParam(BxDolMcpServer::OPTION_ENABLE, '');

        $a = $this->mcpRequest('POST', ['Authorization' => 'Bearer ' . $sToken, 'Content-Type' => 'application/json'], '{"jsonrpc":"2.0","id":1,"method":"ping"}');
        $this->assertSame(503, $a['status']);
        $this->assertSame(404, $this->raw('GET', '/api_mcp.php?_wk=protected-resource')['status']);

        // API v2's own switch is not the MCP server's: off, and the server works
        setParam(BxDolMcpServer::OPTION_ENABLE, 'on');
        setParam(BxDolApiV2Router::OPTION_ENABLE, '');
        $a = $this->mcpRequest('POST', ['Authorization' => 'Bearer ' . $sToken, 'Content-Type' => 'application/json'], '{"jsonrpc":"2.0","id":1,"method":"ping"}');
        $this->assertSame(200, $a['status'], $a['body']);
    }

    /**
     * @return array [profile id, token]
     */
    protected function personalToken(BxDolAccount $oAccount, int $iDays = 30): array
    {
        $oProfile = BxDolProfile::getInstanceByAccount($oAccount->id());
        if (!$oProfile)
            $this->markTestSkipped('The account has no profile.');

        $a = BxDolApiTokens::create($oAccount->id(), 'ApiMcpTest', $iDays);
        $this->assertIsArray($a, is_string($a) ? $a : '');
        $this->_aPersonalTokens[] = [$a['id'], $oAccount->id()];
        return [$oProfile->id(), $a['token']];
    }

    protected function mcpRequest(string $sMethod, array $aHeaders = [], string $sBody = ''): array
    {
        if (!self::$_oServer) {
            $aUrl = parse_url(BX_DOL_URL_ROOT);
            self::$_oServer = new BxDolTestPhpServer(BX_DIRECTORY_PATH_ROOT, null, $aUrl['host'] . (empty($aUrl['port']) ? '' : ':' . $aUrl['port']));
        }
        return $this->raw($sMethod, '/api_mcp.php', $aHeaders, $sBody);
    }

    protected function mcp(string $sToken, string $sMethod, array $aParams = []): array
    {
        $aParams['_meta'] = [
            'io.modelcontextprotocol/protocolVersion' => BxDolMcpServer::PROTOCOL_VERSION,
            'io.modelcontextprotocol/clientCapabilities' => new stdClass(),
        ];
        $a = $this->mcpRequest('POST', ['Authorization' => 'Bearer ' . $sToken, 'Content-Type' => 'application/json'], json_encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => $sMethod, 'params' => $aParams]));
        $this->assertSame(200, $a['status'], $a['body']);
        return $a['json'];
    }

    protected function toolNames(string $sToken): array
    {
        $a = $this->mcp($sToken, 'tools/list');
        $this->assertArrayHasKey('result', $a, json_encode($a));
        return array_column($a['result']['tools'], 'name');
    }

    public function testWithoutTokenIs401()
    {
        $a = $this->mcpRequest('POST', ['Content-Type' => 'application/json'], '{"jsonrpc":"2.0","id":1,"method":"ping"}');
        $this->assertSame(401, $a['status']);
        // where a client finds how to sign in (RFC 9728)
        $this->assertStringContainsString('resource_metadata="' . BX_DOL_URL_ROOT . 'api_mcp.php?_wk=protected-resource"', (string)BxDolTestPhpServer::header($a, 'www-authenticate'));
    }

    public function testDiscoveryDocuments()
    {
        // the rewrite of /.well-known/... ends here (.htaccess)
        $this->mcpRequest('GET');
        $a = $this->raw('GET', '/api_mcp.php?_wk=protected-resource');
        $this->assertSame(200, $a['status'], $a['body']);
        $this->assertSame(BX_DOL_URL_ROOT . 'api_mcp.php', $a['json']['resource']);

        $a = $this->raw('GET', '/api_mcp.php?_wk=authorization-server');
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_oauth')) {
            $this->assertSame(404, $a['status']);
            return;
        }
        $this->assertSame(200, $a['status'], $a['body']);
        $this->assertSame(rtrim(BX_DOL_URL_ROOT, '/'), $a['json']['issuer']);
        $this->assertStringEndsWith('/register', $a['json']['registration_endpoint']);
        $this->assertSame(['S256'], $a['json']['code_challenge_methods_supported']);
    }

    public function testItWorksOnAWebServerWithoutItsRewrites()
    {
        // all such a server does is send what is no file to r.php
        $this->mcpRequest('GET');
        $sJson = '{"jsonrpc":"2.0","id":1,"method":"ping"}';
        $a = $this->raw('POST', '/r.php?_q=api/mcp', ['Content-Type' => 'application/json'], $sJson);
        $this->assertSame(401, $a['status'], $a['body']);
        $this->assertStringContainsString('.well-known/oauth-protected-resource"', (string)BxDolTestPhpServer::header($a, 'www-authenticate'));

        list(, $sToken) = $this->personalToken($this->bxAccount('user'));
        $a = $this->raw('POST', '/r.php?_q=api/mcp', ['Authorization' => 'Bearer ' . $sToken, 'Content-Type' => 'application/json'], $sJson);
        $this->assertSame(200, $a['status'], $a['body']);

        $a = $this->raw('GET', '/r.php?_q=.well-known/oauth-protected-resource/api/mcp');
        $this->assertSame([200, BxDolMcpServer::getResourceUrl()], [$a['status'], $a['json']['resource'] ?? null], $a['body']);
        $a = $this->raw('GET', '/r.php?_q=.well-known/oauth-authorization-server');
        $this->assertSame(BxDolModuleQuery::getInstance()->isEnabledByName('bx_oauth') ? 200 : 404, $a['status'], $a['body']);
        $this->assertIsArray($a['json']);

        // a client that was given the file's address: the metadata names that address
        $a = $this->raw('POST', '/api_mcp.php', ['Content-Type' => 'application/json'], $sJson);
        $this->assertStringContainsString('api_mcp.php?_wk=protected-resource"', (string)BxDolTestPhpServer::header($a, 'www-authenticate'));
        $this->assertSame(BX_DOL_URL_ROOT . 'api_mcp.php', $this->raw('GET', '/api_mcp.php?_wk=protected-resource')['json']['resource']);
    }

    public function testTheGuideTellsAnAssistantHowToConnect()
    {
        $this->mcpRequest('GET');
        $a = $this->raw('GET', '/api_mcp.php?_guide=1');
        $this->assertSame(200, $a['status']);
        $this->assertStringStartsWith('text/markdown', (string)BxDolTestPhpServer::header($a, 'content-type'));
        $this->assertStringContainsString(BxDolMcpServer::getResourceUrl(), $a['body']);
        $this->assertStringContainsString('Authorization: Bearer <token>', $a['body']);
        $this->assertStringNotContainsString('bx_if', $a['body']);
        $this->assertDoesNotMatchRegularExpression('/__[a-z_]+__/', $a['body']);

        setParam(BxDolMcpServer::OPTION_ENABLE, '');
        $this->assertSame(404, $this->raw('GET', '/api_mcp.php?_guide=1')['status']);
        setParam(BxDolMcpServer::OPTION_ENABLE, 'on');
    }

    public function testAClientOfAnEarlierVersionOpensWithInitialize()
    {
        list(, $sToken) = $this->personalToken($this->bxAccount('user'));

        $a = $this->mcpRequest('POST', ['Authorization' => 'Bearer ' . $sToken, 'Content-Type' => 'application/json', 'Accept' => 'application/json, text/event-stream'], json_encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => ['protocolVersion' => '2025-06-18', 'capabilities' => new stdClass(), 'clientInfo' => ['name' => 'test', 'version' => '1']]]));
        $this->assertSame(200, $a['status'], $a['body']);
        $this->assertSame('2025-06-18', $a['json']['result']['protocolVersion']);

        $a = $this->mcpRequest('POST', ['Authorization' => 'Bearer ' . $sToken, 'Content-Type' => 'application/json', 'MCP-Protocol-Version' => '2025-06-18'], json_encode(['jsonrpc' => '2.0', 'method' => 'notifications/initialized']));
        $this->assertSame(202, $a['status']);

        $a = $this->mcpRequest('POST', ['Authorization' => 'Bearer ' . $sToken, 'Content-Type' => 'application/json', 'MCP-Protocol-Version' => '2025-06-18'], json_encode(['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list']));
        $this->assertSame(200, $a['status'], $a['body']);
        $this->assertContains('getMe', array_column($a['json']['result']['tools'], 'name'));
        $this->assertArrayNotHasKey('ttlMs', $a['json']['result']);

        // a call with a progress token in `_meta`, as Cursor makes it
        $a = $this->mcpRequest('POST', ['Authorization' => 'Bearer ' . $sToken, 'Content-Type' => 'application/json', 'MCP-Protocol-Version' => '2025-06-18'], '{"jsonrpc":"2.0","id":3,"method":"tools/call","params":{"name":"getMe","arguments":{},"_meta":{"progressToken":3}}}');
        $this->assertSame(200, $a['status'], $a['body']);
        $this->assertArrayHasKey('result', $a['json'], $a['body']);
        $this->assertEmpty($a['json']['result']['isError'] ?? false, $a['body']);
    }

    public function testGetOfAStreamIs405()
    {
        $a = $this->mcpRequest('GET', ['Accept' => 'text/event-stream']);
        $this->assertSame(405, $a['status']);
        $this->assertSame('POST', BxDolTestPhpServer::header($a, 'allow'));
    }

    public function testTheAddressOpenedAsAPageIsTheGuide()
    {
        $a = $this->mcpRequest('GET');
        $this->assertSame(200, $a['status']);
        $this->assertStringStartsWith('text/markdown', (string)BxDolTestPhpServer::header($a, 'content-type'));
        $this->assertStringContainsString(BxDolApiTokens::getMcpUrl(), $a['body']);
    }

    public function testPersonalTokenSignsInToApiV2()
    {
        list($iProfileId, $sToken) = $this->personalToken($this->bxAccount('user'));

        $a = $this->http('GET', 'me', ['Authorization' => 'Bearer ' . $sToken]);
        $this->assertSame(200, $a['status'], $a['body']);
        $this->assertSame((string)$iProfileId, (string)($a['json']['active_profile_id'] ?? ''));
    }

    public function testRevokedTokenIs401()
    {
        $oAccount = $this->bxAccount('user');
        list(, $sToken) = $this->personalToken($oAccount);
        list($iId) = end($this->_aPersonalTokens);
        $this->assertTrue(BxDolApiTokens::revoke($iId, $oAccount->id()));

        $this->assertSame(401, $this->http('GET', 'me', ['Authorization' => 'Bearer ' . $sToken])['status']);
        $this->assertSame(401, $this->mcpRequest('POST', ['Authorization' => 'Bearer ' . $sToken, 'Content-Type' => 'application/json'], '{}')['status']);
    }

    public function testExpiredTokenIs401()
    {
        list(, $sToken) = $this->personalToken($this->bxAccount('user'));
        list($iId) = end($this->_aPersonalTokens);
        BxDolDb::getInstance()->query("UPDATE `sys_api_tokens` SET `expires` = :t WHERE `id` = :id", ['t' => time() - 1, 'id' => $iId]);

        $this->assertSame(401, $this->http('GET', 'me', ['Authorization' => 'Bearer ' . $sToken])['status']);
    }

    public function testAnotherAccountCannotRevoke()
    {
        $oAccount = $this->bxAccount('user');
        $this->personalToken($oAccount);
        list($iId) = end($this->_aPersonalTokens);

        $this->assertFalse(BxDolApiTokens::revoke($iId, $oAccount->id() + 1000000));
        $this->assertNotEmpty(BxDolApiQuery::getInstance()->getTokenById($iId));
    }

    public function testDiscover()
    {
        list(, $sToken) = $this->personalToken($this->bxAccount('user'));

        $a = $this->mcp($sToken, 'server/discover');
        $this->assertSame([BxDolMcpServer::PROTOCOL_VERSION], $a['result']['supportedVersions']);
        $this->assertArrayHasKey('tools', $a['result']['capabilities']);
    }

    public function testMemberGetsApiToolsOnly()
    {
        list($iProfileId, $sToken) = $this->personalToken($this->bxAccount('user'));
        if (isAdmin((int)BxDolProfile::getInstance($iProfileId)->getAccountId()))
            $this->markTestSkipped('The test user is an administrator.');

        $aNames = $this->toolNames($sToken);
        $this->assertContains('getMe', $aNames);
        $this->assertNotContains('mysql_select_query', $aNames);
        $this->assertNotContains('content_update', $aNames);

        $a = $this->mcp($sToken, 'tools/call', ['name' => 'mysql_select_query', 'arguments' => ['query' => 'SELECT 1']]);
        $this->assertSame(BxDolMcpServer::JSONRPC_INVALID_PARAMS, $a['error']['code']);
    }

    public function testMemberCallsApiTool()
    {
        list($iProfileId, $sToken) = $this->personalToken($this->bxAccount('user'));

        $a = $this->mcp($sToken, 'tools/call', ['name' => 'getMe', 'arguments' => new stdClass()]);
        $this->assertFalse($a['result']['isError'], json_encode($a));
        $this->assertSame((string)$iProfileId, (string)($a['result']['structuredContent']['active_profile_id'] ?? ''));
    }

    public function testApiToolErrorIsAToolError()
    {
        list(, $sToken) = $this->personalToken($this->bxAccount('user'));

        // a profile id that is no one's
        $a = $this->mcp($sToken, 'tools/call', ['name' => 'getProfile', 'arguments' => ['id' => '999999999']]);
        if (isset($a['error']))
            $this->markTestSkipped('This site has no getProfile operation.');
        $this->assertTrue($a['result']['isError'], json_encode($a));
    }

    public function testAFileGoesThroughAOneTimeLink()
    {
        list(, $sToken) = $this->personalToken($this->bxAccount('user'));
        $this->assertContains('createUploadLink', $this->toolNames($sToken));

        $a = $this->mcp($sToken, 'tools/call', ['name' => 'createUploadLink', 'arguments' => ['purpose' => 'nothing']]);
        $this->assertTrue($a['result']['isError'], json_encode($a));

        $a = $this->mcp($sToken, 'tools/call', ['name' => 'createUploadLink', 'arguments' => ['purpose' => 'post']]);
        $this->assertFalse($a['result']['isError'], json_encode($a));
        $aLink = $a['result']['structuredContent'];
        $this->assertStringContainsString($aLink['url'], $aLink['command']);
        $sUri = '/api_mcp.php?' . parse_url($aLink['url'], PHP_URL_QUERY);

        // the link alone: no token, and API v2 may be off; a GET leaves it unused
        setParam(BxDolApiV2Router::OPTION_ENABLE, '');
        $this->assertSame(405, $this->raw('GET', $sUri)['status']);
        $sBody = "--b\r\nContent-Disposition: form-data; name=\"file\"; filename=\"a.png\"\r\nContent-Type: image/png\r\n\r\n" . self::png(2, 2) . "\r\n--b--\r\n";
        $aHeaders = ['Content-Type' => 'multipart/form-data; boundary=b'];
        // an upload that is refused leaves it unused too
        $this->assertSame(422, $this->raw('POST', $sUri, $aHeaders, "--b\r\nContent-Disposition: form-data; name=\"other\"\r\n\r\nx\r\n--b--\r\n")['status']);
        $a = $this->raw('POST', $sUri, $aHeaders, $sBody);
        $this->assertSame(201, $a['status'], $a['body']);
        $this->assertNotEmpty($a['json']['id']);

        $a = $this->raw('POST', $sUri, $aHeaders, $sBody);
        $this->assertSame([404, 'link_not_found'], [$a['status'], $a['json']['code'] ?? null], 'it works once');
        $this->assertSame(404, $this->raw('POST', '/api_mcp.php?_up=' . str_repeat('0', 32), $aHeaders, $sBody)['status']);

        // it ends with the token it was made with
        setParam(BxDolApiV2Router::OPTION_ENABLE, 'on');
        $a = $this->mcp($sToken, 'tools/call', ['name' => 'createUploadLink', 'arguments' => ['purpose' => 'post']]);
        $this->assertFalse($a['result']['isError'], json_encode($a));
        $this->assertTrue(BxDolApiTokens::revoke(...end($this->_aPersonalTokens)));
        $a = $this->raw('POST', '/api_mcp.php?' . parse_url($a['result']['structuredContent']['url'], PHP_URL_QUERY), $aHeaders, $sBody);
        $this->assertSame([401, 'invalid_token'], [$a['status'], $a['json']['code'] ?? null], $a['body']);
    }

    public function testALinkOfAnAppEndsWhenTheAppIsDisconnected()
    {
        $iProfileId = BxDolProfile::getInstanceByAccount($this->bxAccount('user')->id())->id();
        $sToken = $this->profileToken($iProfileId);
        $sBody = "--b\r\nContent-Disposition: form-data; name=\"file\"; filename=\"a.png\"\r\nContent-Type: image/png\r\n\r\n" . self::png(2, 2) . "\r\n--b--\r\n";
        $fSend = function (string $sUrl) use ($sBody) {
            return $this->raw('POST', '/api_mcp.php?' . parse_url($sUrl, PHP_URL_QUERY), ['Content-Type' => 'multipart/form-data; boundary=b'], $sBody);
        };
        $aLinks = [];
        for ($i = 0; $i < 2; $i++) {
            $a = $this->mcp($sToken, 'tools/call', ['name' => 'createUploadLink', 'arguments' => ['purpose' => 'post']]);
            $this->assertFalse($a['result']['isError'] ?? true, json_encode($a));
            $aLinks[] = $a['result']['structuredContent']['url'];
        }

        $a = $fSend($aLinks[0]);
        $this->assertSame(201, $a['status'], $a['body']);

        BxDolDb::getInstance()->query("DELETE FROM `bx_oauth_access_tokens` WHERE `access_token` = :t", ['t' => $sToken]);
        if (BxDolService::call('bx_oauth', 'is_app_connected', ['una-desktop', $iProfileId]))
            $this->markTestSkipped('The test user has the app connected here.');
        $a = $fSend($aLinks[1]);
        $this->assertSame([401, 'invalid_token'], [$a['status'], $a['json']['code'] ?? null], $a['body']);
    }

    public function testOperatorGetsOperatorTools()
    {
        $aSelect = BxDolDb::getInstance()->getRow("SELECT `mcp` FROM `sys_agents_tools` WHERE `type` = 'mysql_select' ORDER BY `id` LIMIT 1");
        if (empty($aSelect['mcp']))
            $this->markTestSkipped('mysql_select is not given to operators on this site.');

        $oAccount = BxDolProfile::getInstance($this->adminProfileIdOtherThan([]))->getAccountObject();
        if (!BxDolStudioRolesUtils::getInstance()->isActionAllowed(BxDolMcpServer::ROLE_ACTION, $oAccount->id()))
            $this->markTestSkipped('The Studio role of the administrator does not use MCP.');
        list(, $sToken) = $this->personalToken($oAccount);

        $aNames = $this->toolNames($sToken);
        $this->assertContains('getMe', $aNames);
        $this->assertContains('mysql_select_query', $aNames);
        $this->assertNotContains('chat_buttons', $aNames);
        $this->assertNotContains('chat_title', $aNames);

        $a = $this->mcp($sToken, 'tools/call', ['name' => 'mysql_select_query', 'arguments' => ['query' => 'SELECT 1 AS `one`']]);
        $this->assertFalse($a['result']['isError'], json_encode($a));
    }
}
