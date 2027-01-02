<?php
use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class CustomOAuthTest extends BxDolIntegrationTestCase
{
    private $module;
    private $provider;
    private $other;
    private array $env = [];
    private array $settings = [
        'title' => 'Test partner', 'authorize' => '/authorize', 'token' => '/token',
        'profile' => '/api/self', 'subject' => 'member.id', 'scope' => 'profile read',
    ];
    private array $cleanup = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->bxBecomeGuest();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_custom_oauth'))
            $this->markTestSkipped('Custom OAuth Connect is not installed.');

        $this->module = BxDolModule::getInstance('bx_custom_oauth');
        bx_import('Provider', $this->module->_aModule);
        require_once __DIR__ . '/FixtureProvider.php';

        foreach (['testone', 'testtwo'] as $sName) {
            $sKey = 'UNA_CUSTOM_OAUTH_' . mb_strtoupper($sName);
            $this->env[$sKey] = getenv($sKey);
            putenv($sKey . '=' . json_encode(['origin' => 'https://' . $sName . '.invalid', 'client_id' => 'test', 'client_secret' => 'fixture']));
        }
        $aProviders = FixtureCustomOAuthProvider::configured(json_encode(['testone' => $this->settings, 'testtwo' => $this->settings]));
        $this->provider = $aProviders['testone'];
        $this->other = $aProviders['testtwo'];
    }

    protected function tearDown(): void
    {
        foreach ($this->cleanup as [$iAccount, $sName])
            $this->module->_oDb->unlinkProvider($iAccount, $sName);
        foreach ($this->env as $sKey => $sValue)
            putenv($sValue === false ? $sKey : $sKey . '=' . $sValue);
        $this->bxBecomeGuest();
        parent::tearDown();
    }

    private function begin($oProvider): array
    {
        $iAccount = (int)getLoggedId();
        $sUrl = (new ReflectionMethod($this->module, 'begin'))->invoke($this->module, $oProvider, $iAccount,
            $iAccount ? BxDolAccount::getInstance($iAccount)->getPasswordChangedDate() : 0);
        $this->assertStringStartsWith('https://' . $oProvider->name . '.invalid/authorize?', $sUrl);
        $this->assertStringNotContainsString('fixture', $sUrl);
        parse_str(parse_url($sUrl, PHP_URL_QUERY), $aParams);
        $this->assertStringEndsWith('/callback/' . $oProvider->name, $aParams['redirect_uri']);
        $this->assertSame('S256', $aParams['code_challenge_method']);
        $this->assertArrayNotHasKey('code_verifier', $aParams);
        return $aParams;
    }

    private function finish($oProvider, array $aParams): string
    {
        return (new ReflectionMethod($this->module, 'complete'))->invoke($this->module, $oProvider, $aParams['state'], 'fixture-code');
    }

    public function testLinkThenSignInOnlyAtTheOriginalProvider(): void
    {
        $this->bxLoginAsUser();
        $iAccount = (int)getLoggedId();
        $oDb = $this->module->_oDb;
        $this->assertNotContains('testone', $oDb->providers($iAccount));
        $this->cleanup[] = [$iAccount, 'testone'];
        $a = $this->begin($this->provider);
        $this->assertStringEndsWith('/manage', $this->finish($this->provider, $a));
        $this->assertContains('testone', $oDb->providers($iAccount));
        [$aToken, $aProfile] = $this->provider->calls;
        $this->assertSame('https://testone.invalid/token', $aToken[0]);
        $this->assertSame($a['redirect_uri'], $aToken[1]['redirect_uri']);
        $this->assertSame($a['code_challenge'], rtrim(strtr(base64_encode(hash('sha256', $aToken[1]['code_verifier'], true)), '+/', '-_'), '='));
        $this->assertSame(['https://testone.invalid/api/self', [], 'test-token'], $aProfile);
        $this->assertSame('', $this->finish($this->provider, $a));
        $this->assertCount(2, $this->provider->calls);
        $this->provider->profile['member']['id'] = 456;
        $this->assertSame('', $this->finish($this->provider, $this->begin($this->provider)));
        $this->provider->profile['member']['id'] = '123';

        $this->bxBecomeGuest();
        $this->assertSame('', $this->finish($this->other, $this->begin($this->other)));
        $this->assertSame(BX_DOL_URL_ROOT, $this->finish($this->provider, $this->begin($this->provider)));
        $this->assertSame($iAccount, (int)BxDolSession::getInstance()->getUserId());
        $this->assertTrue($oDb->unlinkProvider($iAccount, 'testone'));
        $this->bxBecomeGuest();
        $this->assertSame('', $this->finish($this->provider, $this->begin($this->provider)));
    }

    public function testStateProviderAndAccountMustMatchBeforeExchangingCode(): void
    {
        $a = $this->begin($this->provider);
        $this->assertSame('', $this->finish($this->other, $a));
        $this->assertSame('', $this->finish($this->provider, $a));
        $a = $this->begin($this->provider);
        $a['state'] .= 'x';
        $this->assertSame('', $this->finish($this->provider, $a));
        $a = $this->begin($this->provider);
        $this->bxLoginAsUser();
        $this->assertSame('', $this->finish($this->provider, $a));
        $this->assertSame([], $this->provider->calls);
        $this->assertSame([], $this->other->calls);
    }

    public function testStudioChecksTheWholeProviderList(): void
    {
        $sClass = $this->module->serviceGetSettingsCheckerHelper();
        $oChecker = new $sClass();
        $this->assertTrue($oChecker->checkProviders('{}'));
        $this->assertTrue($oChecker->checkProviders(json_encode(['testone' => $this->settings])));
        $this->assertFalse($oChecker->checkProviders('[]'));
        $this->assertFalse($oChecker->checkProviders('{'));
        $this->assertFalse($oChecker->checkProviders(json_encode(['testone' => $this->settings, 'bad name' => $this->settings])));
        $this->assertFalse($oChecker->checkProviders(json_encode(['testone' => ['client_secret' => 'fixture'] + $this->settings])));
    }

    public function testLockedAccountAndPasswordChangePreventSignIn(): void
    {
        $oDb = $this->module->_oDb;
        $oUser = $this->bxAccount('user');
        $iAccount = (int)$oUser->id();
        $iChanged = $oUser->getPasswordChangedDate();
        $sHash = $this->provider->identity('callback', 'code', 'verifier');
        $this->assertTrue($oDb->link($iAccount, 'testone', $sHash, $iChanged - 1));
        $this->cleanup[] = [$iAccount, 'testone'];
        $this->assertSame('', $this->finish($this->provider, $this->begin($this->provider)));
        $this->assertTrue($oDb->unlinkProvider($iAccount, 'testone'));
        $this->assertTrue($oDb->link($iAccount, 'testone', $sHash, $iChanged));
        $this->assertFalse($oDb->link((int)$this->bxAccount('admin')->id(), 'testone', $sHash, $iChanged));
        $oDatabase = BxDolDb::getInstance();
        $sQuery = "UPDATE `sys_accounts` SET `locked` = :locked WHERE `id` = :account";
        $iLocked = (int)$oUser->isLocked();
        try {
            $oDatabase->query($sQuery, ['account' => $iAccount, 'locked' => 1]);
            $oDatabase->cleanMemoryAll();
            $this->assertSame('', $this->finish($this->provider, $this->begin($this->provider)));
            $this->assertSame(0, (int)BxDolSession::getInstance()->getUserId());
        } finally {
            $oDatabase->query($sQuery, ['account' => $iAccount, 'locked' => $iLocked]);
            $oDatabase->cleanMemoryAll();
            BxDolAccount::getInstance($iAccount, true);
        }
    }

    public function testRejectInvalidSettingsAndUnusableResponses(): void
    {
        foreach (['//other.invalid', '/bad?url', '/../token', 'https://other.invalid', []] as $mixed)
            $this->assertSame([], BxCustomOAuthProvider::configured(json_encode(['testone' => ['token' => $mixed] + $this->settings])));

        $this->provider->token = ['access_token' => "invalid\nvalue"];
        $this->assertSame('', $this->provider->identity('callback', 'code', 'verifier'));
        $this->assertCount(1, $this->provider->calls);
        $this->provider->token = ['access_token' => 'test-token'];
        foreach ([['email' => 'user@example.invalid'], ['member' => ['id' => []]], ['member' => ['id' => '']]] as $aProfile) {
            $this->provider->profile = $aProfile;
            $this->assertSame('', $this->provider->identity('callback', 'code', 'verifier'));
        }
    }
}
