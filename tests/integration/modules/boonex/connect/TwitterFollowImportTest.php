<?php

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class TwitterFollowImportTest extends BxDolIntegrationTestCase
{
    private const SOURCE = '1761234567890123456';
    private const TARGET = '1761234567890123457';
    private $oDb;
    private $iProfile;
    private $oImport;
    private $oHttp;
    private $aInserted = [];

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_twitter'))
            $this->markTestSkipped('X Connect is not installed.');

        $oModule = BxDolModule::getInstance('bx_twitter');
        bx_import('FollowImport', $oModule->_aModule);
        $this->oDb = $oModule->_oDb;
        $this->bxLoginAsAdmin();
        $this->iProfile = (int)bx_get_logged_profile_id();
        $this->assertGreaterThan(0, $this->iProfile);
        $this->linkProfile($this->iProfile, self::SOURCE);
        $this->oHttp = new MockHandler();
        $oClient = new Client(['handler' => HandlerStack::create($this->oHttp)]);
        $this->oImport = new BxTwitterFollowImport($this->oDb, $oClient, 'client', 'fixture', 'https://example.org/m/twitter/follows');
    }

    protected function tearDown(): void
    {
        foreach ($this->aInserted as $iProfile)
            $this->oDb->deleteRemoteAccount($iProfile);

        BxDolSession::getInstance()->unsetValue('bx_twitter_follow_request');
        $this->bxBecomeGuest();
        parent::tearDown();
    }

    private function linkProfile($iProfile, $sRemote): void
    {
        $this->assertEmpty($this->oDb->getRemoteProfileId($iProfile));
        $this->oDb->saveRemoteId($iProfile, $sRemote);
        $this->aInserted[] = $iProfile;
        $this->assertSame($sRemote, $this->oDb->getRemoteProfileId($iProfile));
    }

    private function start($bAllow = false, $sCursor = ''): string
    {
        $sUrl = $this->oImport->start($bAllow, $sCursor);
        parse_str(parse_url($sUrl, PHP_URL_QUERY), $aQuery);
        $this->assertSame('S256', $aQuery['code_challenge_method']);
        $this->assertSame(!$bAllow, in_array('follows.read', explode(' ', $aQuery['scope'])));
        return $aQuery['state'];
    }

    private function authorize($sRemote = self::SOURCE): void
    {
        $this->oHttp->append(
            new Response(200, [], json_encode(['access_token' => 'fixture'])),
            new Response(200, [], json_encode(['data' => ['id' => $sRemote]]))
        );
    }

    public function testOAuthSecretIsExcludedFromStudioExports(): void
    {
        $oQuery = BxDolStudioOptionsQuery::getInstance();
        $aOptions = [];
        $oQuery->getOptions([
            'type' => 'by_category_id',
            'value' => $this->oDb->getOne("SELECT `id` FROM `sys_options_categories` WHERE `name`='bx_twitter_general'"),
            'for_export' => 1,
            'exclude' => BxTemplStudioOptions::EXPORT_EXCLUDE
        ], $aOptions, false);
        $this->assertArrayHasKey('bx_twitter_follow_client', $aOptions);
        $this->assertArrayNotHasKey('bx_twitter_follow_secret', $aOptions);
    }

    public function testDiscoveryRequiresMatchingOwnerAndSingleUseState(): void
    {
        $this->assertFalse($this->oDb->canBeFound($this->iProfile));
        $sState = $this->start(true);
        $this->assertFalse($this->oImport->finish('wrong', 'code'));
        $this->authorize(self::TARGET);
        $this->assertFalse($this->oImport->finish($sState, 'code'));
        $this->assertFalse($this->oDb->canBeFound($this->iProfile));
        $this->authorize();
        $sState = $this->start(true);
        $this->assertSame([], $this->oImport->finish($sState, 'code'));
        $this->assertFalse($this->oImport->finish($sState, 'code'));
        $this->assertTrue($this->oDb->canBeFound($this->iProfile));
        $this->assertSame([], $this->oDb->getFollowMatches([self::TARGET]));
        $this->linkProfile(4294967294, self::SOURCE);
        $this->assertSame([], $this->oDb->getFollowMatches([self::SOURCE]));
    }

    public function testChangedLinkAndExpiredRequestDoNotContactProvider(): void
    {
        $sState = $this->start();
        $oSession = BxDolSession::getInstance();
        $aRequest = $oSession->getValue(BxTwitterFollowImport::SESSION_KEY);
        $aRequest['expires'] = time() - 1;
        $oSession->setValue(BxTwitterFollowImport::SESSION_KEY, $aRequest);
        $this->assertFalse($this->oImport->finish($sState, 'code'));
        $sState = $this->start();
        $this->oDb->saveRemoteId($this->iProfile, self::TARGET);
        $this->assertFalse($this->oImport->finish($sState, 'code'));
        $this->assertNull($this->oHttp->getLastRequest());
    }

    public function testFailuresDoNotImportAPartialPage(): void
    {
        foreach ([
            new Response(429),
            new Response(302, ['Location' => 'https://example.org/']),
            new Response(200, [], 'invalid'),
            new Response(200, [], '{"errors":[{}],"meta":{"result_count":0}}'),
            new Response(200, [], '{"data":[{"id":"5x"}],"meta":{"result_count":1}}'),
            new Response(200, [], '{"data":[],"meta":{"result_count":2}}')
        ] as $oResponse) {
            $this->authorize();
            $this->oHttp->append($oResponse);
            $this->assertFalse($this->oImport->finish($this->start(), 'code'));
        }
    }

    public function testOnlyOptedInProfilesAreFollowedOnceInOneDirection(): void
    {
        $iTarget = (int)($this->bxAccount('user')->getProfilesIds()[0] ?? 0);
        $this->assertGreaterThan(0, $iTarget);
        $this->linkProfile($iTarget, self::TARGET);
        $oConnection = BxDolConnection::getObjectInstance('sys_profiles_subscriptions');
        $this->assertFalse((bool)$oConnection->isConnected($this->iProfile, $iTarget));
        $bReverse = $oConnection->isConnected($iTarget, $this->iProfile);
        try {
            foreach ([0, 1, 0] as $iRound => $iExpected) {
                if ($iRound === 1)
                    $this->oDb->setDiscoverable($iTarget, self::TARGET, true);
                $this->authorize();
                $this->oHttp->append(new Response(200, [], json_encode([
                    'data' => [['id' => self::SOURCE], ['id' => self::TARGET], ['id' => self::TARGET]],
                    'meta' => ['result_count' => 3, 'next_token' => 'next']
                ])));
                $aResult = $this->oImport->finish($this->start(false, 'previous'), 'code');
                $this->assertSame(['added' => $iExpected, 'cursor' => 'next'], $aResult);
                $this->assertStringContainsString('pagination_token=previous', $this->oHttp->getLastRequest()->getUri()->getQuery());
                $this->assertSame($iRound > 0, (bool)$oConnection->isConnected($this->iProfile, $iTarget));
                $this->assertSame($bReverse, $oConnection->isConnected($iTarget, $this->iProfile));
            }
        } finally {
            if ($oConnection->isConnected($this->iProfile, $iTarget))
                $oConnection->removeConnection($this->iProfile, $iTarget);
        }
    }
}
