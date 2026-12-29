<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

final class BxAntispamOpenAiModeration
{
    private ClientInterface $oClient;

    public function __construct(?ClientInterface $oClient = null)
    {
        $this->oClient = $oClient ?? new Client();
    }

    /**
     * A null result means no verdict. It must never be treated as a positive match.
     */
    public function isFlagged(#[\SensitiveParameter] string $sKey, #[\SensitiveParameter] string $sText): ?bool
    {
        if (trim($sText) === '' || !preg_match('/^[!-~]+$/D', $sKey))
            return null;

        try {
            $oResponse = $this->oClient->request('POST', 'https://api.openai.com/v1/moderations', [
                'allow_redirects' => false,
                'http_errors' => false,
                'connect_timeout' => 2,
                'timeout' => 5,
                'headers' => ['Authorization' => 'Bearer ' . $sKey],
                'json' => ['model' => 'omni-moderation-latest', 'input' => $sText],
            ]);
            if ($oResponse->getStatusCode() !== 200)
                return null;

            $aReply = json_decode((string)$oResponse->getBody(), true, 32, JSON_THROW_ON_ERROR);
            $mixedFlagged = $aReply['results'][0]['flagged'] ?? null;
            return is_bool($mixedFlagged) ? $mixedFlagged : null;
        } catch (GuzzleException | InvalidArgumentException | JsonException $oError) {
            // Provider exceptions can contain credentials or the submitted text.
            return null;
        }
    }
}
