<?php
use Firebase\JWT\JWT;
use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class AppleConnectTest extends BxDolIntegrationTestCase
{
    private $module;
    private $provider;
    private int $cleanup = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bxBecomeGuest();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_apple_connect'))
            $this->markTestSkipped('Apple Connect is not installed.');
        $this->module = BxDolModule::getInstance('bx_apple_connect');
        bx_import('Provider', $this->module->_aModule);
        require_once __DIR__ . '/FixtureAppleProvider.php';
        $this->provider = new FixtureAppleProvider('com.example.site', 'fixture');
    }

    protected function tearDown(): void
    {
        if ($this->cleanup)
            $this->module->_oDb->unlinkAccount($this->cleanup);
        $this->bxBecomeGuest();
        parent::tearDown();
    }

    private function begin(): array
    {
        $sUrl = (new ReflectionMethod($this->module, 'begin'))->invoke($this->module, $this->provider, (int)getLoggedId());
        $this->assertStringStartsWith('https://appleid.apple.com/auth/authorize?', $sUrl);
        $this->assertStringNotContainsString('fixture', $sUrl);
        parse_str(parse_url($sUrl, PHP_URL_QUERY), $a);
        $this->assertSame('code', $a['response_type']);
        $this->assertSame('query', $a['response_mode']);
        $this->assertArrayNotHasKey('scope', $a);
        $this->assertSame('com.example.site', $a['client_id']);
        $this->assertStringEndsWith('/callback', $a['redirect_uri']);
        $this->assertNotSame($a['nonce'], $a['state']);
        $this->provider->nonce = $a['nonce'];
        return $a;
    }

    private function finish(array $a, $oProvider = null): string
    {
        return (new ReflectionMethod($this->module, 'complete'))->invoke($this->module,
            $oProvider ?? $this->provider, $a['state'], 'test-code');
    }

    private function user(): int
    {
        $this->bxLoginAsUser();
        $iAccount = (int)getLoggedId();
        $this->assertGreaterThan(0, $iAccount);
        $this->assertFalse($this->module->_oDb->hasLink($iAccount));
        $this->cleanup = $iAccount;
        return $iAccount;
    }

    public function testExplicitLinkAndReturningMemberWithoutEmail(): void
    {
        $iAccount = $this->user();
        $a = $this->begin();
        $this->assertStringEndsWith('/manage', $this->finish($a));
        $this->assertTrue($this->module->_oDb->hasLink($iAccount));
        [[$sToken, $aForm], [$sKeys, $aEmpty]] = $this->provider->calls;
        $this->assertSame('/auth/token', $sToken);
        $this->assertSame($a['redirect_uri'], $aForm['redirect_uri']);
        $this->assertSame('authorization_code', $aForm['grant_type']);
        $this->assertSame('test-code', $aForm['code']);
        $this->assertSame('fixture', $aForm['client_secret']);
        $this->assertSame('/auth/keys', $sKeys);
        $this->assertSame([], $aEmpty);
        $this->assertSame('', $this->finish($a));
        $this->assertCount(2, $this->provider->calls);

        $this->provider->claims = ['sub' => 'another.subject'];
        $this->assertSame('', $this->finish($this->begin()));
        $this->bxBecomeGuest();
        $this->provider->claims = ['email' => $this->bxTestEmail('user'), 'email_verified' => true] + $this->provider->claims;
        $this->assertStringEndsWith('/welcome', $this->finish($this->begin()));
        $this->assertSame(0, (int)getLoggedId());
        $this->provider->claims = [];
        $this->assertSame(BX_DOL_URL_ROOT, $this->finish($this->begin()));
        $this->assertSame($iAccount, (int)BxDolSession::getInstance()->getUserId());

        $this->module->_oDb->unlinkAccount($iAccount);
        $this->bxBecomeGuest();
        $this->assertStringEndsWith('/welcome', $this->finish($this->begin()));
    }

    public function testInvalidOrSwitchedFlowDoesNotReachTokenEndpoint(): void
    {
        $a = $this->begin();
        $this->assertSame('', $this->finish($a, new FixtureAppleProvider('com.other', 'test')));
        $a = $this->begin();
        $a['state'] .= 'x';
        $this->assertSame('', $this->finish($a));
        $a = $this->begin();
        $this->bxLoginAsUser();
        $this->assertSame('', $this->finish($a));
        $this->assertSame([], $this->provider->calls);
    }

    public function testLockedMemberCannotSignInWithAnExistingLink(): void
    {
        $oUser = $this->bxAccount('user');
        $iAccount = (int)$oUser->id();
        $sHash = hash('sha256', "com.example.site\0private.test.subject");
        $this->assertTrue($this->module->_oDb->link($iAccount, $sHash, $oUser->getPasswordChangedDate()));
        $this->cleanup = $iAccount;
        $oDb = BxDolDb::getInstance();
        $sQuery = 'UPDATE sys_accounts SET locked = :locked WHERE id = :account';
        $iLocked = (int)$oUser->isLocked();
        try {
            $oDb->query($sQuery, ['account' => $iAccount, 'locked' => 1]);
            $oDb->cleanMemoryAll();
            $this->assertSame('', $this->finish($this->begin()));
            $this->assertSame(0, (int)BxDolSession::getInstance()->getUserId());
        } finally {
            $oDb->query($sQuery, ['account' => $iAccount, 'locked' => $iLocked]);
            $oDb->cleanMemoryAll();
            BxDolAccount::getInstance($iAccount, true);
        }
    }

    public function testIssueTimeAllowsSmallClockSkewWithoutChangingOtherProviders(): void
    {
        $iPrevious = JWT::$leeway;
        try {
            JWT::$leeway = 1;
            $this->provider->nonce = 'test-nonce';
            $this->provider->claims = ['iat' => time() + 5];
            $this->assertNotSame('', $this->provider->identity('https://example.com/callback', 'code', 'test-nonce'));
            $this->assertSame(1, JWT::$leeway);
            $this->provider->claims = ['iat' => time() + 300];
            $this->assertSame('', $this->provider->identity('https://example.com/callback', 'code', 'test-nonce'));
            $this->assertSame(1, JWT::$leeway);
        } finally {
            JWT::$leeway = $iPrevious;
        }
    }

    public function testRejectsInvalidClaimsAndExchangeFailure(): void
    {
        $iAccount = $this->user();
        foreach ([['iss' => 'https://example.com'], ['aud' => 'other'], ['sub' => ''],
            ['nonce' => 'wrong'], ['exp' => time() - 5], ['exp' => null], ['nbf' => time() + 15], ['iat' => time() + 300]] as $aClaims) {
            $this->provider->claims = $aClaims;
            $this->assertSame('', $this->finish($this->begin()));
        }
        $this->provider->fail = true;
        $this->assertSame('', $this->finish($this->begin()));
        $this->assertFalse($this->module->_oDb->hasLink($iAccount));
    }

    public function testSubjectCannotBeReassignedOrUsedWithOldPasswordRevision(): void
    {
        $iAccount = $this->user();
        $sHash = hash('sha256', "com.example.site\0private.test.subject");
        $oDb = $this->module->_oDb;
        $this->assertTrue($oDb->link($iAccount, $sHash, 1));
        $this->assertFalse($oDb->link($iAccount + 1, $sHash, 1));
        $this->bxBecomeGuest();
        $this->assertSame('', $this->finish($this->begin()));
        $this->assertSame(0, (int)getLoggedId());
        bx_import('Alerts', $this->module->_aModule);
        (new BxAppleConnectAlerts())->response((object)['sUnit' => 'account', 'sAction' => 'delete', 'iObject' => $iAccount]);
        $this->assertFalse($oDb->hasLink($iAccount));
    }
}
