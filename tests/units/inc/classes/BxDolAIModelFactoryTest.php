<?php

/**
 * "baseUri" in a model's parameters points a Neuron AI provider at another endpoint.
 */
class BxDolAIModelFactoryTest extends \PHPUnit\Framework\TestCase
{
    public function testBaseUriPointsVoyageAtMongoDbAtlas()
    {
        $oClient = new BxDolAIModelFactoryTestHttpClient();
        $o = new NeuronAI\RAG\Embeddings\VoyageEmbeddingsProvider(key: 'al-test', model: 'voyage-4', httpClient: $oClient);

        $this->setBaseUri($o, 'https://ai.mongodb.com/v1');

        $this->assertSame([0.5], $o->embedText('hello'));
        $this->assertSame('https://ai.mongodb.com/v1/embeddings', $oClient->sUri);
    }

    public function testVoyageWithoutBaseUriKeepsItsOwnEndpoint()
    {
        $oClient = new BxDolAIModelFactoryTestHttpClient();
        $o = new NeuronAI\RAG\Embeddings\VoyageEmbeddingsProvider(key: 'pa-test', model: 'voyage-4', httpClient: $oClient);

        $o->embedText('hello');

        $this->assertSame('https://api.voyageai.com/v1/embeddings', $oClient->sUri);
    }

    public function testBaseUriPointsOpenAiEmbeddingsAtAnotherEndpoint()
    {
        $oClient = new BxDolAIModelFactoryTestHttpClient();
        $o = new NeuronAI\RAG\Embeddings\OpenAIEmbeddingsProvider(key: 'sk-test', model: 'text-embedding-3-small', httpClient: $oClient);

        $this->setBaseUri($o, 'https://proxy.example.com/v1/');

        $o->embedText('hello');

        $this->assertSame('https://proxy.example.com/v1/embeddings', $oClient->sUri);
    }

    public function testObjectWithoutBaseUriIsLeftAlone()
    {
        $o = new stdClass();

        $this->setBaseUri($o, 'https://ai.mongodb.com/v1');

        $this->assertFalse(property_exists($o, 'baseUri'));
    }

    public function testAnthropicCachesThePromptByDefault()
    {
        $this->assertSame(['cache_control' => ['type' => 'ephemeral']], $this->anthropicParameters([]));
        $this->assertSame(
            ['temperature' => 0.2, 'cache_control' => ['type' => 'ephemeral']],
            $this->anthropicParameters(['parameters' => ['temperature' => 0.2]])
        );
    }

    public function testAnthropicKeepsTheModelsOwnCacheControl()
    {
        $aOwn = ['cache_control' => ['type' => 'ephemeral', 'ttl' => '1h']];

        $this->assertSame($aOwn, $this->anthropicParameters(['parameters' => $aOwn]));
    }

    public function testAnthropicCacheControlReachesTheRequest()
    {
        $oClient = new BxDolAIModelFactoryTestHttpClient('{"id":"msg_1","type":"message","role":"assistant","content":[{"type":"text","text":"ok"}],"stop_reason":"end_turn","usage":{"input_tokens":1,"output_tokens":1}}');
        $o = new NeuronAI\Providers\Anthropic\Anthropic(
            key: 'sk-ant-test',
            model: 'claude-sonnet-5-5',
            parameters: $this->anthropicParameters([]),
            httpClient: $oClient
        );

        $o->chat(new NeuronAI\Chat\Messages\UserMessage('hello'));

        $this->assertSame(['type' => 'ephemeral'], $oClient->aBody['cache_control'] ?? null);
    }

    protected function anthropicParameters(array $aParameters): array
    {
        return (new ReflectionMethod(BxDolAIModelFactory::class, '_getAnthropicParameters'))->invoke(null, $aParameters);
    }

    protected function setBaseUri(object $o, string $sBaseUri): void
    {
        (new ReflectionMethod(BxDolAIModelFactory::class, '_setBaseUri'))->invoke(null, $o, $sBaseUri);
    }
}

/**
 * Remembers the request URL and body and answers with a canned response (one embedding by default), no network.
 */
class BxDolAIModelFactoryTestHttpClient implements NeuronAI\HttpClient\HttpClientInterface
{
    public string $sUri = '';
    public array $aBody = [];

    public function __construct(protected string $sResponse = '{"data":[{"embedding":[0.5]}]}')
    {
    }

    public function request(NeuronAI\HttpClient\HttpRequest $request): NeuronAI\HttpClient\HttpResponse
    {
        $this->sUri = $request->uri;
        $this->aBody = is_array($request->body) ? $request->body : (array)json_decode((string)$request->body, true);
        return new NeuronAI\HttpClient\HttpResponse(200, $this->sResponse);
    }

    public function stream(NeuronAI\HttpClient\HttpRequest $request): NeuronAI\HttpClient\StreamInterface
    {
        throw new RuntimeException('Not used');
    }
}
