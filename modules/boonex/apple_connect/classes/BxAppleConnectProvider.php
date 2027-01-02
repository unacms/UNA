<?php defined('BX_DOL') or die('hack attempt');

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use GuzzleHttp\Client;

class BxAppleConnectProvider
{
    private const ISSUE_TIME_SKEW = 30;
    private const ISSUER = 'https://appleid.apple.com';

    public function __construct(public readonly string $clientId, private readonly string $secret)
    {
    }

    public static function configured(): ?self
    {
        $sId = trim((string)getParam('bx_apple_connect_client_id'));
        $sSecret = trim((string)getenv('UNA_APPLE_CLIENT_SECRET'));
        if (!preg_match('/^[a-zA-Z0-9.-]{1,255}$/D', $sId) || !$sSecret)
            return null;

        // This is a configuration check only. Apple authenticates the client at exchange.
        $aParts = explode('.', $sSecret);
        if (count($aParts) !== 3 || !$aParts[2])
            return null;
        $aClaims = json_decode(JWT::urlsafeB64Decode($aParts[1]), true, 8);
        if (($aClaims['sub'] ?? null) !== $sId || ($aClaims['aud'] ?? null) !== self::ISSUER
            || !is_int($aClaims['exp'] ?? null) || $aClaims['exp'] <= time())
            return null;
        return new self($sId, $sSecret);
    }

    public function authorize(string $sCallback, string $sState, string $sNonce): string
    {
        // No name or email scopes. A top-level GET carries the site's SameSite=Lax cookie.
        return self::ISSUER . '/auth/authorize?' . http_build_query([
            'client_id' => $this->clientId, 'redirect_uri' => $sCallback, 'response_type' => 'code',
            'response_mode' => 'query', 'state' => $sState, 'nonce' => $sNonce,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function identity(string $sCallback, string $sCode, string $sNonce): string
    {
        try {
            $aTokens = $this->request('/auth/token', [
                'client_id' => $this->clientId, 'client_secret' => $this->secret,
                'grant_type' => 'authorization_code', 'redirect_uri' => $sCallback, 'code' => $sCode,
            ]);
            if (isset($aTokens['error']) || !is_string($aTokens['id_token'] ?? null) || !$aTokens['id_token'])
                return '';

            $aKeys = $this->request('/auth/keys');
            $aSigning = array_filter($aKeys['keys'] ?? [], static fn($a) =>
                ($a['kty'] ?? null) === 'RSA' && ($a['alg'] ?? null) === 'RS256' && ($a['use'] ?? null) === 'sig');
            $aPublicKeys = JWK::parseKeySet(['keys' => $aSigning]);
            $iPrevious = JWT::$leeway;
            try {
                JWT::$leeway = self::ISSUE_TIME_SKEW;
                $oClaims = JWT::decode($aTokens['id_token'], $aPublicKeys);
            } finally {
                JWT::$leeway = $iPrevious;
            }

            // Only issue time may drift. Keep expiry and any not-before restriction strict.
            $iNow = time();
            if (($oClaims->iss ?? null) !== self::ISSUER || ($oClaims->aud ?? null) !== $this->clientId
                || !is_int($oClaims->exp ?? null) || $oClaims->exp <= $iNow
                || (isset($oClaims->nbf) && (!is_int($oClaims->nbf) || $oClaims->nbf > $iNow))
                || !is_int($oClaims->iat ?? null) || $oClaims->iat > $iNow + self::ISSUE_TIME_SKEW
                || !is_string($oClaims->nonce ?? null) || !hash_equals($sNonce, $oClaims->nonce)
                || !is_string($oClaims->sub ?? null) || trim($oClaims->sub) === '')
                return '';

            return hash('sha256', $this->clientId . "\0" . $oClaims->sub);
        } catch (Throwable $oError) {
            // Transport and token errors can contain credentials. Never echo or log them.
            return '';
        }
    }

    protected function request(string $sPath, array $aForm = []): array
    {
        $oClient = new Client(['timeout' => 10, 'connect_timeout' => 4, 'allow_redirects' => false]);
        $oResponse = $oClient->request($aForm ? 'POST' : 'GET', self::ISSUER . $sPath,
            $aForm ? ['form_params' => $aForm] : []);
        if ($oResponse->getStatusCode() !== 200)
            return [];

        return json_decode((string)$oResponse->getBody(), true, 12, JSON_THROW_ON_ERROR);
    }
}
