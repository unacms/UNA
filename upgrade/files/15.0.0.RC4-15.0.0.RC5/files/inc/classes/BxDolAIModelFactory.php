<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

class BxDolAIModelFactory extends BxDolFactory
{
    /**
     * Chat (chatllm / chatvlm) and embeddings models as NeuronAI providers.
     * Judge models (capabilities = judge) are not NeuronAI providers, use getJudgeInstance().
     */
    public static function getModelInstance(int $iId, array $aOverrides = []): NeuronAI\Providers\AIProviderInterface | NeuronAI\RAG\Embeddings\EmbeddingsProviderInterface
    {
        $iMaxTokensOverride = (int)($aOverrides['max_tokens'] ?? 0);
        $sCacheKey = __CLASS__ . '_Model_' . $iId . ($iMaxTokensOverride > 0 ? '_' . $iMaxTokensOverride : '');
        if (isset($GLOBALS['bxDolClasses'][$sCacheKey]))
            return $GLOBALS['bxDolClasses'][$sCacheKey];

        list($a, $aParameters) = self::_getModel($iId);

        if ($a['capabilities'] == BxDolAiJudge::CAPABILITY) {
            bx_log('sys_agents', "Model with id {$iId} is a judge model, it can't be used as a chat/embeddings provider", BX_LOG_ERR);
            throw new Exception("Model with id {$iId} is a judge model, it can't be used as a chat/embeddings provider");
        }

        if ($iMaxTokensOverride > 0 && ($a['type'] ?? '') !== 'una-proxy') {
            $aParameters['max_tokens'] = $iMaxTokensOverride;
            if (!isset($aParameters['parameters']) || !is_array($aParameters['parameters']))
                $aParameters['parameters'] = [];

            switch ($a['type']) {
                case 'openai-responses':
                    $aParameters['parameters']['max_output_tokens'] = $iMaxTokensOverride;
                    break;
                case 'azure-openai':
                    $aParameters['parameters']['max_completion_tokens'] = $iMaxTokensOverride;
                    break;
                case 'gemini':
                    if (!isset($aParameters['parameters']['generationConfig']) || !is_array($aParameters['parameters']['generationConfig']))
                        $aParameters['parameters']['generationConfig'] = [];
                    $aParameters['parameters']['generationConfig']['maxOutputTokens'] = $iMaxTokensOverride;
                    break;
                case 'ollama':
                    if (!isset($aParameters['parameters']['options']) || !is_array($aParameters['parameters']['options']))
                        $aParameters['parameters']['options'] = [];
                    $aParameters['parameters']['options']['num_predict'] = $iMaxTokensOverride;
                    break;
                case 'aws-bedrock':
                    if (!isset($aParameters['inferenceConfig']) || !is_array($aParameters['inferenceConfig']))
                        $aParameters['inferenceConfig'] = [];
                    $aParameters['inferenceConfig']['maxTokens'] = $iMaxTokensOverride;
                    break;
                default:
                    $aParameters['parameters']['max_tokens'] = $iMaxTokensOverride;
                    break;
            }
        }

        switch($a['type']) {
            // regular AI providers ------------------------
            case 'anthropic':
                $o = new NeuronAI\Providers\Anthropic\Anthropic(
                    key: $a['key'],
                    model: $a['model'],
                    version: $aParameters['version'] ?? '2023-06-01',
                    max_tokens: $aParameters['max_tokens'] ?? 8192,
                    parameters: self::_getAnthropicParameters($aParameters),
                );
                break;
            case 'openai-responses':
                $o = new NeuronAI\Providers\OpenAI\Responses\OpenAIResponses(
                    key: $a['key'],
                    model: $a['model'],
                    parameters: $aParameters['parameters'] ?? [],
                    strict_response: $aParameters['strict_response'] ?? false,
                );
                break;
            case 'azure-openai':
                $o = new NeuronAI\Providers\OpenAI\AzureOpenAI(
                    key: $a['key'],
                    model: $a['model'],
                    endpoint: $aParameters['endpoint'],
                    parameters: $aParameters['parameters'] ?? [],
                    strict_response: $aParameters['strict_response'] ?? false,
                );
                break;
            case 'openai-like':
                $o = new NeuronAI\Providers\OpenAILike(
                    baseUri: $aParameters['baseUri'],
                    key: $a['key'],
                    model: $a['model'],                    
                    parameters: $aParameters['parameters'] ?? [],
                    strict_response: $aParameters['strict_response'] ?? false,
                );
                break;
            case 'ollama':
                $o = new NeuronAI\Providers\Ollama\Ollama(
                    url: $aParameters['url'] ?? 'http://localhost:11434/api',
                    model: $a['model'],                    
                    parameters: $aParameters['parameters'] ?? [],
                );
                break;
            case 'gemini':
                $o = new NeuronAI\Providers\Gemini\Gemini(
                    key: $a['key'],
                    model: $a['model'],
                    parameters: $aParameters['parameters'] ?? [],
                );
                break;
            case 'mistral':
                $o = new NeuronAI\Providers\Mistral\Mistral(
                    key: $a['key'],
                    model: $a['model'],
                    parameters: $aParameters['parameters'] ?? [],
                    strict_response: $aParameters['strict_response'] ?? false,
                );
                break;
            case 'huggingface':
                $o = new NeuronAI\Providers\HuggingFace\HuggingFace(
                    key: $a['key'],
                    model: $a['model'],
                    inferenceProvider: self::_getHuggingFaceInferenceProvider($aParameters['inferenceProvider'] ?? ''),
                    parameters: $aParameters['parameters'] ?? [],
                    strict_response: $aParameters['strict_response'] ?? false,
                );
                break;
            case 'deepseek':
                $o = new NeuronAI\Providers\Deepseek\Deepseek(
                    key: $a['key'],
                    model: $a['model'],
                    parameters: $aParameters['parameters'] ?? [],
                    strict_response: $aParameters['strict_response'] ?? false,
                );
                break;
            case 'grok':
                $o = new NeuronAI\Providers\XAI\Grok(
                    key: $a['key'],
                    model: $a['model'],
                    parameters: $aParameters['parameters'] ?? [],
                    strict_response: $aParameters['strict_response'] ?? false,
                );
                break;
            case 'aws-bedrock':
                $oClient = new Aws\BedrockRuntime\BedrockRuntimeClient($aParameters['client_params']);

                $o = new NeuronAI\Providers\AWS\BedrockRuntime(
                    bedrockRuntimeClient: $oClient,
                    model: $a['model'],
                    inferenceConfig: $aParameters['inferenceConfig'] ?? [],
                );
                break;
            case 'cohere':
                $o = new NeuronAI\Providers\Cohere\Cohere(
                    key: $a['key'],
                    model: $a['model'],
                    baseUri: $aParameters['baseUri'] ?? 'https://api.cohere.ai/v2',
                    parameters: $aParameters['parameters'] ?? [],
                    strict_response: $aParameters['strict_response'] ?? false,
                );
                break;
            case 'una-proxy':
                $o = new BxDolAIProviderUnaProxy(
                    sKey: (string)getParam('sys_oauth_key'),
                    sSecret: (string)getParam('sys_oauth_secret'),
                    sModel: (string)$a['model'],
                );
                break;

            // embeddings models ------------------------
            case 'ollama-embeddings':
                $o = new NeuronAI\RAG\Embeddings\OllamaEmbeddingsProvider(
                    model: $a['model'],
                    url: $aParameters['url'] ?? 'http://localhost:11434/api',
                    parameters: $aParameters['parameters'] ?? [],
                );
                break;
            case 'voyageai-embeddings':
                $o = new NeuronAI\RAG\Embeddings\VoyageEmbeddingsProvider(
                    key: $a['key'],
                    model: $a['model'],
                    dimensions: !empty($aParameters['dimensions']) ? (int)$aParameters['dimensions'] : null
                );
                break;
            case 'openai-embeddings':
                $o = new NeuronAI\RAG\Embeddings\OpenAIEmbeddingsProvider(
                    key: $a['key'],
                    model: $a['model'],
                    dimensions: !empty($aParameters['dimensions']) ? (int)$aParameters['dimensions'] : 1024
                );
                break;
            case 'openai-like-embeddings':
                $o = new NeuronAI\RAG\Embeddings\OpenAILikeEmbeddings(
                    baseUri: $aParameters['baseUri'],
                    key: $a['key'],
                    model: $a['model'],                    
                    dimensions: !empty($aParameters['dimensions']) ? (int)$aParameters['dimensions'] : 1024
                );
                break;
            case 'aws-bedrock-embeddings':
                $oClient = new Aws\BedrockRuntime\BedrockRuntimeClient($aParameters['client_params']);
                $o = new NeuronAI\RAG\Embeddings\AwsBedrockEmbeddingsProvider(
                    bedrockRuntimeClient: $oClient,
                    model: $a['model']
                );
                break;
            default:
                bx_log('sys_agents', "Model type {$a['type']} is not supported", BX_LOG_ERR);
                throw new Exception("Model type {$a['type']} is not supported");
        }

        if (!empty($aParameters['baseUri']))
            self::_setBaseUri($o, (string)$aParameters['baseUri']);

        $GLOBALS['bxDolClasses'][$sCacheKey] = $o;

        return $o;
    }

    /**
     * Request parameters of an Anthropic model with automatic prompt caching on.
     * An agent resends its tools, system prompt and history on every request and every
     * tool round; with caching that repeated prefix is billed at about a tenth of the
     * input price. A model's own "cache_control" in its parameters wins.
     */
    protected static function _getAnthropicParameters(array $aParameters): array
    {
        $a = is_array($aParameters['parameters'] ?? null) ? $aParameters['parameters'] : [];

        return $a + ['cache_control' => ['type' => 'ephemeral']];
    }

    /**
     * "baseUri" in a model's parameters points any provider at another endpoint,
     * e.g. Voyage AI models through MongoDB Atlas (https://ai.mongodb.com/v1).
     * Neuron AI 4.x providers keep it in a protected property read on every request.
     */
    protected static function _setBaseUri(object $o, string $sBaseUri): void
    {
        if (!property_exists($o, 'baseUri'))
            return;

        (function (string $sBaseUri) {
            $this->baseUri = $sBaseUri;
        })->call($o, $sBaseUri);
    }

    /**
     * Neuron AI 4.x takes an enum. Stored settings hold a plain name, or the 3.x
     * default 'hf-inference/models' (a router path, not a provider name).
     */
    protected static function _getHuggingFaceInferenceProvider($sValue): ?NeuronAI\Providers\HuggingFace\InferenceProvider
    {
        $sValue = strtolower(trim((string)$sValue));
        $sValue = (string)strtok($sValue, '/');
        if ($sValue === '')
            return null;

        return NeuronAI\Providers\HuggingFace\InferenceProvider::tryFrom($sValue);
    }

    /**
     * Judge models (capabilities = judge): typed questions -> structured answers, see BxDolAiJudge.
     */
    public static function getJudgeInstance(int $iId): BxDolAiJudge
    {
        $sCacheKey = __CLASS__ . '_Judge_' . $iId;
        if (isset($GLOBALS['bxDolClasses'][$sCacheKey]))
            return $GLOBALS['bxDolClasses'][$sCacheKey];

        list($a, $aParameters) = self::_getModel($iId);

        if ($a['capabilities'] != BxDolAiJudge::CAPABILITY) {
            bx_log('sys_agents', "Model with id {$iId} is not a judge model", BX_LOG_ERR);
            throw new Exception("Model with id {$iId} is not a judge model");
        }

        switch($a['type']) {
            case 'typesafe':
                $o = new BxDolAiJudgeTypeSafe($a, $aParameters);
                break;
            default:
                bx_log('sys_agents', "Judge model type {$a['type']} is not supported", BX_LOG_ERR);
                throw new Exception("Judge model type {$a['type']} is not supported");
        }

        $GLOBALS['bxDolClasses'][$sCacheKey] = $o;

        return $o;
    }

    /**
     * Load model row and its merged params; throws when the model is missing, inactive or has no key.
     * @return array [model row, params]
     */
    protected static function _getModel(int $iId): array
    {
        // una-proxy signs with the site UNA key. An empty provider key is expected.
        $aProvidersWithKey = ['anthropic', 'openai-embeddings', 'voyageai-embeddings', 'openai-like-embeddings', 'openai-responses', 'openai-like', 'typesafe'];
        $a = BxDolAiQuery::getModelObject($iId);
        if (!$a) {
            bx_log('sys_agents', "Agent AI Model with id {$iId} not found", BX_LOG_ERR);
            throw new Exception("Agent AI Model with id {$iId} not found");
        }
        $a['key'] = (string)$a['key'];
        if (in_array($a['type'], $aProvidersWithKey, true) && $a['key'] === '') {
            bx_log('sys_agents', "Model with id {$iId} has empty key, can't be used", BX_LOG_ERR);
            throw new Exception("Model with id {$iId} has empty key, can't be used");
        }

        if (!$a['active']) {
            bx_log('sys_agents', "Model with id {$iId} is not active, can't be used", BX_LOG_ERR);
            throw new Exception("Model with id {$iId} is not active, can't be used");
        }

        $aParametersSystem = !empty($a['params']) ? json_decode($a['params'], true) : [];
        $aParametersUser = !empty($a['params_user']) ? json_decode($a['params_user'], true) : [];
        $aParameters = array_merge(is_array($aParametersSystem) ? $aParametersSystem : [], is_array($aParametersUser) ? $aParametersUser : []);

        // replace markers {key} {model} in $aParameters recoursively
        $aParameters = bx_replace_markers($aParameters, [
            'key' => $a['key'],
            'model' => $a['model']
        ]);

        return [$a, $aParameters];
    }
}
