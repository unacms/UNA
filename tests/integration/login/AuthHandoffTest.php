<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * The sign-in hand-off from a connect app's sign-in on the site to an app (BxDolAuthHandoff): the return address
 * must be an allowed origin's /auth/complete, the code is made only for a signed-in browser, works once, expires,
 * and only with the return address and the PKCE verifier it was made for.
 */
#[Group('integration')]
class AuthHandoffTest extends BxDolIntegrationTestCase
{
    const WEB = 'https://phpunit-neo.example';
    const APP = 'phpunit-app://handoff';

    protected $_aOriginIds = [];
    protected $_sServer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->_sServer = $_SERVER['REQUEST_METHOD'] ?? null;
        $oDb = BxDolDb::getInstance();
        foreach ([self::WEB . '/', self::APP] as $sOrigin) {
            $oDb->query("INSERT INTO `sys_api_origins` (`url`, `order`) VALUES (:url, 0)", ['url' => $sOrigin]);
            $this->_aOriginIds[] = (int)$oDb->lastId();
        }

        $this->bxBecomeGuest();
    }

    protected function tearDown(): void
    {
        $oDb = BxDolDb::getInstance();
        foreach ($this->_aOriginIds as $iId)
            $oDb->query("DELETE FROM `sys_api_origins` WHERE `id` = :id", ['id' => $iId]);
        $oDb->query("DELETE FROM `sys_keys` WHERE `scope` = :scope", ['scope' => BxDolAuthHandoff::KEY_SCOPE]);

        BxDolSession::getInstance()->unsetValue(BxDolAuthHandoff::SESSION_KEY);
        if ($this->_sServer === null)
            unset($_SERVER['REQUEST_METHOD']);
        else
            $_SERVER['REQUEST_METHOD'] = $this->_sServer;

        parent::tearDown();
    }

    /**
     * The test member, or the admin on a site without one.
     */
    protected function bxKind(): string
    {
        return BxDolAccount::getInstance($this->bxTestEmail('user')) ? 'user' : 'admin';
    }

    protected function bxVerifier(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
    }

    /**
     * A started and finished hand-off for the test user: [code, verifier, return].
     */
    protected function bxHandoff(string $sReturn = self::WEB . '/auth/complete', string $sKind = ''): array
    {
        $sVerifier = $this->bxVerifier();
        $this->assertTrue(BxDolAuthHandoff::start($sReturn, BxDolAuthHandoff::getChallenge($sVerifier), 'bx_facebook'));
        $this->bxLoginAs($sKind ?: $this->bxKind());

        $sUrl = BxDolAuthHandoff::finish();
        $this->assertIsString($sUrl);
        $this->assertMatchesRegularExpression('/^' . preg_quote($sReturn, '/') . '\?code=[0-9a-f]{64}$/', $sUrl);

        $this->bxBecomeGuest();
        return [substr($sUrl, strlen($sReturn) + strlen('?code=')), $sVerifier, $sReturn];
    }

    static public function providerForReturnUrls()
    {
        return [
            'web app' => [self::WEB . '/auth/complete', true],
            'native app' => [self::APP . '/auth/complete', true],
            'another path' => [self::WEB . '/auth/complete/', false],
            'root' => [self::WEB . '/', false],
            'a query' => [self::WEB . '/auth/complete?next=https://evil.example', false],
            'a fragment' => [self::WEB . '/auth/complete#x', false],
            'a user' => ['https://user@phpunit-neo.example/auth/complete', false],
            'another port' => ['https://phpunit-neo.example:8443/auth/complete', false],
            'another scheme' => ['http://phpunit-neo.example/auth/complete', false],
            'a longer host' => ['https://phpunit-neo.example.evil.example/auth/complete', false],
            'an origin not listed' => ['https://evil.example/auth/complete', false],
            'scheme-relative' => ['//phpunit-neo.example/auth/complete', false],
            'a backslash' => ['https://phpunit-neo.example\\@evil.example/auth/complete', false],
            'dot segments' => [self::WEB . '/x/../auth/complete', false],
            'javascript' => ['javascript://phpunit-neo.example/auth/complete', false],
            'empty' => ['', false],
        ];
    }

    #[DataProvider('providerForReturnUrls')]
    public function testOnlyAnAllowedOriginsCompletePageGetsCodes(string $sUrl, bool $bAllowed): void
    {
        $this->assertSame($bAllowed ? $sUrl : false, BxDolAuthHandoff::getReturnUrl($sUrl));
        $this->assertSame($bAllowed, BxDolAuthHandoff::start($sUrl, BxDolAuthHandoff::getChallenge($this->bxVerifier()), 'bx_facebook'));
    }

    public function testAnAppUrlHasItsOwnPathOnly(): void
    {
        $this->assertSame(self::APP . '/payment/complete', BxDolAuthHandoff::getAppUrl(self::APP . '/payment/complete', '/payment/complete'));
        $this->assertFalse(BxDolAuthHandoff::getAppUrl(self::APP . '/auth/complete', '/payment/complete'));
        $this->assertFalse(BxDolAuthHandoff::getAppUrl('evil-app://handoff/payment/complete', '/payment/complete'), 'an origin not listed');
        $this->assertFalse(BxDolAuthHandoff::getReturnUrl(self::APP . '/payment/complete'), 'no sign-in codes there');
    }

    public function testStartNeedsAPkceChallenge(): void
    {
        foreach (['', 'plain-verifier', str_repeat('a', 42), str_repeat('a', 44), str_repeat('+', 43)] as $sChallenge)
            $this->assertFalse(BxDolAuthHandoff::start(self::WEB . '/auth/complete', $sChallenge, 'bx_facebook'), $sChallenge);

        $this->assertFalse(BxDolAuthHandoff::isPending());
    }

    public function testTheChallengeIsRfc7636S256(): void
    {
        // RFC 7636, appendix B
        $this->assertSame('E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM', BxDolAuthHandoff::getChallenge('dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk'));
        $this->assertFalse(BxDolAuthHandoff::getChallenge('too-short'));
        $this->assertFalse(BxDolAuthHandoff::getChallenge(str_repeat('a', 129)));
    }

    public function testTheCodeSignsInItsAccountAndEndsTheBrowserSession(): void
    {
        $oAccount = $this->bxAccount($this->bxKind());
        $sVerifier = $this->bxVerifier();
        $sReturn = self::APP . '/auth/complete';

        BxDolAuthHandoff::start($sReturn, BxDolAuthHandoff::getChallenge($sVerifier), 'bx_facebook');
        $this->bxLoginAs($this->bxKind()); // signing in keeps the session's data with a new id
        $this->assertTrue(BxDolAuthHandoff::isPending());

        $sUrl = BxDolAuthHandoff::finish();
        $this->assertIsString($sUrl);
        $this->assertSame(0, (int)BxDolSession::getInstance()->getUserId(), 'the session the hand-off started is ended');
        $this->assertFalse(BxDolAuthHandoff::isPending());

        $sCode = substr($sUrl, strlen($sReturn . '?code='));
        $this->assertNotFalse(BxDolDb::getInstance()->getOne("SELECT `key` FROM `sys_keys` WHERE `scope` = :scope", ['scope' => BxDolAuthHandoff::KEY_SCOPE]));
        $this->assertFalse(BxDolDb::getInstance()->getOne("SELECT `key` FROM `sys_keys` WHERE `key` = :key", ['key' => substr($sCode, 0, 32)]), 'only a hash of the code is kept');

        // the row's key is the code's hash, which the member can work out: the other readers of sys_keys find
        // none of their fields in it (password reset and the API's email check: email, email confirmation: account_id)
        $aOther = BxDolKey::getInstance()->getKeyData(substr(hash('sha256', $sCode), 0, 32));
        $this->assertIsArray($aOther);
        $this->assertArrayNotHasKey('email', $aOther);
        $this->assertArrayNotHasKey('account_id', $aOther);
        $this->assertArrayNotHasKey('action', $aOther);

        $this->assertSame((int)$oAccount->id(), BxDolAuthHandoff::exchange($sCode, $sVerifier, $sReturn));
    }

    public function testABrowserSignedInBeforeTheStartStaysSignedIn(): void
    {
        $oAccount = $this->bxAccount($this->bxKind());
        $this->bxLoginAs($this->bxKind());
        $sVerifier = $this->bxVerifier();

        $this->assertTrue(BxDolAuthHandoff::start(self::WEB . '/auth/complete', BxDolAuthHandoff::getChallenge($sVerifier), 'bx_facebook'));
        $sUrl = BxDolAuthHandoff::finish();

        $this->assertIsString($sUrl);
        $this->assertSame((int)$oAccount->id(), (int)BxDolSession::getInstance()->getUserId());
    }

    public function testNoCodeWithoutASignInOrAStart(): void
    {
        BxDolAuthHandoff::start(self::WEB . '/auth/complete', BxDolAuthHandoff::getChallenge($this->bxVerifier()), 'bx_facebook');
        $this->assertFalse(BxDolAuthHandoff::finish(), 'a guest');

        BxDolSession::getInstance()->unsetValue(BxDolAuthHandoff::SESSION_KEY);
        $this->bxLoginAs($this->bxKind());
        $this->assertFalse(BxDolAuthHandoff::finish(), 'nothing started');
    }

    public function testAStartedSignInWaitsOnlySoLong(): void
    {
        BxDolAuthHandoff::start(self::WEB . '/auth/complete', BxDolAuthHandoff::getChallenge($this->bxVerifier()), 'bx_facebook');
        $oSession = BxDolSession::getInstance();
        $a = $oSession->getValue(BxDolAuthHandoff::SESSION_KEY);
        $a['time'] = time() - BxDolAuthHandoff::PENDING_TTL - 1;
        $oSession->setValue(BxDolAuthHandoff::SESSION_KEY, $a);

        $this->assertFalse(BxDolAuthHandoff::isPending());
        $this->bxLoginAs($this->bxKind());
        $this->assertFalse(BxDolAuthHandoff::finish());
    }

    public function testACodeWorksOnce(): void
    {
        [$sCode, $sVerifier, $sReturn] = $this->bxHandoff();

        $this->assertGreaterThan(0, BxDolAuthHandoff::exchange($sCode, $sVerifier, $sReturn));
        $this->assertSame(0, BxDolAuthHandoff::exchange($sCode, $sVerifier, $sReturn));
    }

    public function testAWrongVerifierUsesTheCodeUp(): void
    {
        [$sCode, $sVerifier, $sReturn] = $this->bxHandoff();

        $this->assertSame(0, BxDolAuthHandoff::exchange($sCode, $this->bxVerifier(), $sReturn));
        $this->assertSame(0, BxDolAuthHandoff::exchange($sCode, $sVerifier, $sReturn), 'the code is gone after a wrong try');
    }

    public function testTheCodeWorksOnlyForItsReturnAddress(): void
    {
        [$sCode, $sVerifier] = $this->bxHandoff(self::WEB . '/auth/complete');

        $this->assertSame(0, BxDolAuthHandoff::exchange($sCode, $sVerifier, self::APP . '/auth/complete'));
    }

    public function testAnExpiredCodeDoesNotWork(): void
    {
        [$sCode, $sVerifier, $sReturn] = $this->bxHandoff();
        BxDolDb::getInstance()->query("UPDATE `sys_keys` SET `expire` = :expire WHERE `scope` = :scope", [
            'expire' => time() - 1,
            'scope' => BxDolAuthHandoff::KEY_SCOPE,
        ]);

        $this->assertSame(0, BxDolAuthHandoff::exchange($sCode, $sVerifier, $sReturn));
    }

    public function testMalformedCodesAreRefused(): void
    {
        $sVerifier = $this->bxVerifier();
        foreach (['', 'abc', str_repeat('g', 64), str_repeat('a', 65)] as $sCode)
            $this->assertSame(0, BxDolAuthHandoff::exchange($sCode, $sVerifier, self::WEB . '/auth/complete'));
    }

    public function testTheServiceSignsInOnAPostOnly(): void
    {
        $oAccount = $this->bxAccount($this->bxKind());
        [$sCode, $sVerifier, $sReturn] = $this->bxHandoff();
        $oService = new BxTemplServiceLogin();
        $aParams = ['code' => $sCode, 'verifier' => $sVerifier, 'return' => $sReturn];

        $_SERVER['REQUEST_METHOD'] = 'GET';
        $aResult = $oService->serviceAuthCodeExchange(json_encode($aParams));
        $this->assertSame('msg', $aResult[0]['type']);
        $this->assertFalse(isLogged());

        $_SERVER['REQUEST_METHOD'] = 'POST';
        $aResult = $oService->serviceAuthCodeExchange(json_encode($aParams));
        $this->assertSame('redirect', $aResult[0]['type'], 'the GET did not use the code up');
        $this->assertSame((int)$oAccount->id(), (int)BxDolSession::getInstance()->getUserId());

        $this->bxBecomeGuest();
        $aResult = $oService->serviceAuthCodeExchange($aParams);
        $this->assertSame('msg', $aResult[0]['type']);
        $this->assertSame(_t('_sys_txt_auth_handoff_invalid'), $aResult[0]['data']);
    }

    public function testALockedAccountIsNotSignedIn(): void
    {
        $oAccount = $this->bxAccount($this->bxKind());
        [$sCode, $sVerifier, $sReturn] = $this->bxHandoff();
        BxDolAccountQuery::getInstance()->lockAccount((int)$oAccount->id());
        BxDolAccount::getInstance((int)$oAccount->id(), true); // the account's cached info

        $_SERVER['REQUEST_METHOD'] = 'POST';
        $aResult = (new BxTemplServiceLogin())->serviceAuthCodeExchange(['code' => $sCode, 'verifier' => $sVerifier, 'return' => $sReturn]);

        $this->assertSame('msg', $aResult[0]['type']);
        $this->assertSame(0, (int)BxDolSession::getInstance()->getUserId());
    }

    public function testTheServiceIsSafeForTheApps(): void
    {
        $this->assertTrue((bool)BxDolService::call('system', 'is_safe_service', ['auth_code_exchange'], 'TemplServices'));
    }

    public function testFacebookConnectOffersTheHandoff(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_facebook'))
            $this->markTestSkipped('bx_facebook is not installed.');

        $oModule = BxDolModule::getInstance('bx_facebook');
        $aConfig = $oModule->getAuthAppConfig();
        if ('join' == $oModule->_oConfig->sRedirectPage) {
            $this->assertNull($aConfig);
            return;
        }

        $this->assertSame('redirect', $aConfig['type']);
        $this->assertStringEndsWith('app_start', $aConfig['start_url']);
    }

    protected function bxFacebook(): BxBaseModConnectModule
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_facebook'))
            $this->markTestSkipped('bx_facebook is not installed.');

        $aModule = BxDolModuleQuery::getInstance()->getModuleByName('bx_facebook');
        return new BxFaceBookConnectModule($aModule);
    }

    protected function bxCall(object $o, string $sMethod, array $aArgs = [])
    {
        return (new ReflectionMethod($o, $sMethod))->invokeArgs($o, $aArgs);
    }

    public function testWhileAnAppSignsInTheModulesLastRedirectIsAppFinish(): void
    {
        $oModule = $this->bxFacebook();
        $sFinish = BX_DOL_URL_ROOT . BxDolPermalinks::getInstance()->permalink('modules/?r=facebook_connect/') . 'app_finish';

        $this->assertNotSame($sFinish, $this->bxCall($oModule, '_getRelocateUrl'));
        $this->assertNotSame($sFinish, $this->bxCall($oModule, '_getRedirectUrl', [0]));

        BxDolAuthHandoff::start(self::WEB . '/auth/complete', BxDolAuthHandoff::getChallenge($this->bxVerifier()), 'bx_facebook');
        $this->assertSame($sFinish, $this->bxCall($oModule, '_getRelocateUrl'), 'setLogged, two-factor sign-in included');
        $this->assertSame($sFinish, $this->bxCall($oModule, '_getRedirectUrl', [0]), '_createProfile');
    }

    public function testTheSitesOwnStartForgetsAnUnfinishedAppSignIn(): void
    {
        $this->bxFacebook();
        $aGet = $_GET;
        $sChallenge = BxDolAuthHandoff::getChallenge($this->bxVerifier());

        try {
            BxDolAuthHandoff::start(self::WEB . '/auth/complete', $sChallenge, 'bx_facebook');
            $_GET = ['r' => 'facebook_connect/login_form', BxBaseModConnectModule::HANDOFF_START_PARAM => '1'];
            $this->bxFacebook();
            $this->assertTrue(BxDolAuthHandoff::isPending(), 'the start app_start sends the browser to');

            $_GET = ['r' => 'facebook_connect/login_callback'];
            $this->bxFacebook();
            $this->assertTrue(BxDolAuthHandoff::isPending(), 'the provider\'s callback');

            $_GET = ['r' => 'facebook_connect/login_form'];
            $this->bxFacebook();
            $this->assertFalse(BxDolAuthHandoff::isPending(), 'the site\'s own button');
        }
        finally {
            $_GET = $aGet;
        }
    }
}
