<?php

use Cidaas\OAuth2\Client\Provider\Cidaas;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Exercise the installed SDK with a local transport. No tenant, account creation
 * or real token is needed. The browser redirect itself runs outside PHPUnit.
 */
#[Group('integration')]
class CidaasConBrowserTest extends BxDolIntegrationTestCase
{
    private const BASE = 'https://cidaas.example.test';
    private array $aHistory = [];
    private array $aGet = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->aGet = $_GET;
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_cidaascon'))
            $this->markTestSkipped('Cidaas Connect is not installed.');

        $this->bxBecomeGuest();
        $this->assertInstanceOf(BxCidaasConModule::class, BxDolModule::getInstance('bx_cidaascon'));
    }

    protected function tearDown(): void
    {
        // The fake create step stops before bx_login. bx_logout ignores guest sessions.
        BxDolSession::getInstance()->getUnsetValue('cidaascon_access_token');
        BxDolSession::getInstance()->getUnsetValue('cidaascon_id_token');
        $_GET = $this->aGet;
        parent::tearDown();
    }

    private function bxBrowser(array $aResponses): BxCidaasConModule
    {
        $aModule = BxDolModuleQuery::getInstance()->getModuleByName('bx_cidaascon');
        $o = new class($aModule) extends BxCidaasConModule {
            public Cidaas $oProvider;
            public array $aProfile = [];
            public string $sError = '';

            protected function _getProvider()
            {
                return $this->oProvider;
            }

            public function _createProfile($aProfileInfo, $sAlternativeName = '')
            {
                $this->aProfile = $aProfileInfo;
            }

            protected function _showProviderError($sKey = '_error occured')
            {
                $this->sError = $sKey;
            }
        };
        $o->_oConfig->sBaseUrl = self::BASE;
        $o->_oConfig->sClientID = 'test-client';
        $o->_oConfig->sSecret = 'test-client-fixture';
        $o->_oConfig->bPkce = false;

        array_unshift($aResponses, new Response(200, [], json_encode([
            'userinfo_endpoint' => self::BASE . '/profile',
            'end_session_endpoint' => self::BASE . '/end',
        ])));
        $oHandler = HandlerStack::create(new MockHandler($aResponses));
        $oHandler->push(Middleware::history($this->aHistory));
        $o->oProvider = new class(self::BASE, $o->_oConfig->sClientID, $o->_oConfig->sSecret, BX_DOL_URL_ROOT, $oHandler) extends Cidaas {
            // Simulate a callback already accepted by the SDK, or its state error.
            public function loginCallback(bool $requireState = true): array
            {
                if (!$requireState || $_GET['state'] !== 'accepted')
                    throw new UnexpectedValueException();

                return $_GET;
            }
        };

        return $o;
    }

    public function testCallbackUsesSdkStateAndWorksWithoutIdToken(): void
    {
        $o = $this->bxBrowser([
            new Response(200, [], '{"access_token":"test-access"}'),
            new Response(200, [], '{"data":{"sub":"test-browser-subject"}}'),
        ]);
        $_GET = ['state' => 'accepted', 'code' => 'test-code'];
        $o->actionHandle();

        $this->assertSame('', $o->sError);
        $this->assertSame('test-browser-subject', $o->aProfile['id']);
        $this->assertCount(3, $this->aHistory);
        $this->assertSame('Bearer test-access', $this->aHistory[2]['request']->getHeaderLine('Authorization'));
        $this->assertSame('test-access', BxDolSession::getInstance()->getValue('cidaascon_access_token'));
    }

    public function testInvalidStateStopsBeforeTokenExchange(): void
    {
        $o = $this->bxBrowser([]);
        // Use the real SDK without a previous redirect. A code alone is insufficient.
        $o->oProvider = new Cidaas(self::BASE, 'test-client', '', BX_DOL_URL_ROOT, HandlerStack::create(new MockHandler()));
        $_GET = ['state' => 'invalid', 'code' => 'test-code'];
        $o->actionHandle();

        $this->assertSame('_sys_connect_state_invalid', $o->sError);
        $this->assertSame([], $this->aHistory);
        $this->assertSame([], $o->aProfile);
    }

    public function testFailedProfileDoesNotLeaveASignOutToken(): void
    {
        $o = $this->bxBrowser([
            new Response(200, [], '{"access_token":"test-access"}'),
            new Response(503, [], 'private diagnostic'),
        ]);
        $_GET = ['state' => 'accepted', 'code' => 'test-code'];
        $o->actionHandle();

        $this->assertSame('_error occured', $o->sError);
        $this->assertFalse(BxDolSession::getInstance()->getValue('cidaascon_access_token'));
        $this->assertSame([], $o->aProfile);
    }

    #[DataProvider('logoutResponses')]
    public function testLogoutEndsOnlyTheLinkedSessionOnce(int $iStatus): void
    {
        $this->bxLoginAsAdmin();
        $o = $this->bxBrowser([new Response($iStatus)]);
        $o->serviceLogout();
        $this->assertSame([], $this->aHistory);

        $oSession = BxDolSession::getInstance();
        $oSession->setValue('cidaascon_access_token', 'test-access');
        $oSession->setValue('cidaascon_id_token', 'previous-version');
        $o->serviceLogout();
        $o->serviceLogout();
        $this->assertFalse($oSession->getValue('cidaascon_access_token'));
        $this->assertFalse($oSession->getValue('cidaascon_id_token'));
        $this->assertCount(2, $this->aHistory);
        $oRequest = $this->aHistory[1]['request'];
        $this->assertSame('POST', $oRequest->getMethod());
        $this->assertSame(self::BASE . '/end', (string)$oRequest->getUri());
        $this->assertSame(['access_token_hint' => 'test-access'], json_decode((string)$oRequest->getBody(), true));
        $this->assertFalse($this->aHistory[1]['options']['allow_redirects']);
    }

    public static function logoutResponses(): array
    {
        return ['success' => [200], 'unavailable' => [503]];
    }
}
