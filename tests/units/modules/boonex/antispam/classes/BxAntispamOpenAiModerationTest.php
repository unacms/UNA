<?php

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;

class BxAntispamOpenAiModerationTest extends BxDolTestCase
{
    private array $aHistory = [];

    protected function setUp(): void
    {
        $oModule = $this->bxRequireAntispam();
        bx_import('OpenAiModeration', $oModule->_aModule);
    }

    private function provider(array $aQueue): BxAntispamOpenAiModeration
    {
        $oStack = HandlerStack::create(new MockHandler($aQueue));
        $oStack->push(Middleware::history($this->aHistory));
        return new BxAntispamOpenAiModeration(new Client(['handler' => $oStack]));
    }

    public function testSendsOnlyTextAndModel(): void
    {
        $oProvider = $this->provider([
            new Response(200, [], '{"results":[{"flagged":true}]}'),
            new Response(200, [], '{"results":[{"flagged":false}]}'),
        ]);
        $sText = 'Synthetic café';
        $this->assertTrue($oProvider->isFlagged('fixture', $sText));
        $this->assertFalse($oProvider->isFlagged('fixture', $sText));
        $this->assertCount(2, $this->aHistory);
        $oRequest = $this->aHistory[0]['request'];
        $this->assertSame('POST', $oRequest->getMethod());
        $this->assertSame('https://api.openai.com/v1/moderations', (string)$oRequest->getUri());
        $this->assertSame('Bearer fixture', $oRequest->getHeaderLine('Authorization'));
        $this->assertSame(['model' => 'omni-moderation-latest', 'input' => $sText], json_decode((string)$oRequest->getBody(), true));
        $this->assertGreaterThan(0, $this->aHistory[0]['options']['connect_timeout']);
        $this->assertGreaterThan(0, $this->aHistory[0]['options']['timeout']);
    }

    public static function unavailable(): iterable
    {
        yield 'redirect' => [new Response(307, ['Location' => 'https://example.invalid'])];
        yield 'invalid key' => [new Response(401)];
        yield 'rate limit' => [new Response(429)];
        yield 'provider unavailable' => [new Response(503, [], '{"results":[{"flagged":true}]}')];
        yield 'malformed' => [new Response(200, [], 'not json')];
        yield 'missing verdict' => [new Response(200, [], '{"results":[]}')];
        yield 'wrong type' => [new Response(200, [], '{"results":[{"flagged":"false"}]}')];
        yield 'offline' => [new ConnectException('Offline', new Request('POST', 'https://example.invalid'))];
    }

    #[DataProvider('unavailable')]
    public function testNoVerdictOnError($mixedResult): void
    {
        $oProvider = $this->provider([$mixedResult]);
        $this->assertNull($oProvider->isFlagged('fixture', 'Synthetic text'));
        $this->assertCount(1, $this->aHistory);
    }

    public function testNoRequestsForInvalidInput(): void
    {
        $oProvider = $this->provider([]);
        $this->assertNull($oProvider->isFlagged('', 'Synthetic text'));
        $this->assertNull($oProvider->isFlagged("fixture\r\n", 'Synthetic text'));
        $this->assertNull($oProvider->isFlagged('fixture', '  '));
        $this->assertNull($oProvider->isFlagged('fixture', "\xff"));
        $this->assertSame([], $this->aHistory);
    }
}
