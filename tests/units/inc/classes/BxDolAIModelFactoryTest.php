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

    protected function setBaseUri(object $o, string $sBaseUri): void
    {
        (new ReflectionMethod(BxDolAIModelFactory::class, '_setBaseUri'))->invoke(null, $o, $sBaseUri);
    }
}

/**
 * Remembers the request URL and answers with one embedding, no network.
 */
class BxDolAIModelFactoryTestHttpClient implements NeuronAI\HttpClient\HttpClientInterface
{
    public string $sUri = '';

    public function request(NeuronAI\HttpClient\HttpRequest $request): NeuronAI\HttpClient\HttpResponse
    {
        $this->sUri = $request->uri;
        return new NeuronAI\HttpClient\HttpResponse(200, '{"data":[{"embedding":[0.5]}]}');
    }

    public function stream(NeuronAI\HttpClient\HttpRequest $request): NeuronAI\HttpClient\StreamInterface
    {
        throw new RuntimeException('Not used');
    }
}
