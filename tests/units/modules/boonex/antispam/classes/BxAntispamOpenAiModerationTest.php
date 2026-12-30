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

    private function entry(): array
    {
        return [
            'title' => 'Title', 'text' => '<p>Body</p>', 'abstract' => 'Not submitted',
            'author' => 1, 'published' => time(), 'cf' => 1, 'allow_view_to' => '3',
            'status' => 'active', 'status_admin' => 'active', 'cat' => 0,
        ];
    }

    public static function exclusions(): iterable
    {
        yield 'private' => [['allow_view_to' => '2']];
        yield 'context' => [['allow_view_to' => '-23']];
        yield 'unknown' => [['allow_view_to' => null]];
        yield 'pending' => [['status_admin' => 'pending']];
        yield 'hidden' => [['status' => 'hidden']];
        yield 'scheduled' => [['published' => PHP_INT_MAX]];
        yield 'unpublished' => [['published' => 0]];
        yield 'context author' => [['author' => -1]];
        yield 'empty' => [['title' => '', 'text' => '<img src="https://example.invalid/">']];
    }

    #[DataProvider('exclusions')]
    public function testSkipsRestrictedOrEmptyPosts(array $aChanges): void
    {
        $oPosts = $this->bxRequirePosts();
        $oProvider = $this->provider([]);
        $this->assertSame('', $oProvider->publicText($oPosts, $aChanges + $this->entry()));
    }

    public function testDiscussionCategoryCannotInheritTheAuthorsAccess(): void
    {
        $sModule = 'bx_forum';
        if (!BxDolModuleQuery::getInstance()->isEnabledByName($sModule)) {
            $this->markTestSkipped('Discussions is not installed.');
        }

        $oForum = BxDolModule::getInstance($sModule);
        $oFixture = new class($oForum->_aModule) extends BxForumModule {
            public function getCategories()
            {
                return [1 => ['visible_for_levels' => 0], 2 => ['visible_for_levels' => 4]];
            }
        };
        $oProvider = $this->provider([]);
        $this->assertSame("Title\nBody", $oProvider->publicText($oFixture, ['cat' => 1] + $this->entry()));
        $this->assertSame('', $oProvider->publicText($oFixture, ['cat' => 2] + $this->entry()));
        $this->assertSame('', $oProvider->publicText($oFixture, ['cat' => 3] + $this->entry()));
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
