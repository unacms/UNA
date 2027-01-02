<?php defined('BX_DOL') or die('hack attempt');

/**
 * One operator-defined OAuth 2.0 authorization code client. Credentials stay out
 * of Studio exports. The server selects the trusted origin for each client.
 */
class BxCustomOAuthProvider
{
    private function __construct(
        public readonly string $name,
        public readonly string $title,
        private readonly array $settings,
        private readonly string $secret
    ) {
    }

    public static function configured(string $sJson): array
    {
        $aSettings = json_decode($sJson, true, 5);
        $aProviders = [];
        if (!is_array($aSettings) || count($aSettings) > 32) {
            return [];
        }

        foreach ($aSettings as $sName => $aSetting) {
            if (!is_string($sName) || !preg_match('/^[a-z][a-z0-9_]{0,31}$/D', $sName) || !is_array($aSetting)) {
                continue;
            }

            $aClient = json_decode((string)getenv('UNA_CUSTOM_OAUTH_' . mb_strtoupper($sName)), true, 3);
            if (!is_array($aClient) || !self::valid($aSetting, $aClient)) {
                continue;
            }

            $aProviders[$sName] = new static($sName, $aSetting['title'], [
                'origin' => $aClient['origin'], 'client_id' => $aClient['client_id'],
                'authorize' => $aSetting['authorize'], 'token' => $aSetting['token'],
                'profile' => $aSetting['profile'], 'subject' => $aSetting['subject'],
                'scope' => $aSetting['scope'] ?? '',
            ], $aClient['client_secret']);
        }

        return $aProviders;
    }

    private static function valid(array $aSetting, array $aClient): bool
    {
        if (!self::validClient($aClient) || array_diff(array_keys($aSetting), ['title', 'authorize', 'token', 'profile', 'subject', 'scope'])) {
            return false;
        }

        foreach (['authorize', 'token', 'profile'] as $sKey) {
            $sPath = $aSetting[$sKey] ?? '';
            if (!is_string($sPath) || !preg_match('~^/[a-zA-Z0-9_./-]+$~D', $sPath)
                || str_contains($sPath, '..') || str_contains($sPath, '//')) {
                return false;
            }
        }

        return is_string($aSetting['title'] ?? null) && trim($aSetting['title']) !== ''
            && is_string($aSetting['subject'] ?? null) && preg_match('/^[a-zA-Z0-9_-]+(?:[.][a-zA-Z0-9_-]+)*$/D', $aSetting['subject'])
            && is_string($aSetting['scope'] ?? '');
    }

    private static function validClient(array $aClient): bool
    {
        foreach (['origin', 'client_id', 'client_secret'] as $sKey) {
            if (!is_string($aClient[$sKey] ?? null) || trim($aClient[$sKey]) === '') {
                return false;
            }
        }

        return preg_match('~^https://[a-z0-9.-]+(?::\d{1,5})?$~Di', $aClient['origin'])
            && filter_var($aClient['origin'], FILTER_VALIDATE_URL);
    }

    public function fingerprint(): string
    {
        return hash('sha256', json_encode([$this->name, $this->settings]));
    }

    public function authorize(string $sCallback, string $sState, string $sVerifier): string
    {
        $a = $this->settings;
        $aParams = [
            'response_type' => 'code', 'client_id' => $a['client_id'],
            'redirect_uri' => $sCallback, 'state' => $sState,
            'code_challenge_method' => 'S256',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $sVerifier, true)), '+/', '-_'), '='),
        ];
        if ($a['scope'] !== '') {
            $aParams['scope'] = $a['scope'];
        }

        return $a['origin'] . $a['authorize'] . '?' . http_build_query($aParams, '', '&', PHP_QUERY_RFC3986);
    }

    public function identity(string $sCallback, string $sCode, string $sVerifier): string
    {
        $a = $this->settings;
        $aToken = $this->request($a['origin'] . $a['token'], [
            'grant_type' => 'authorization_code', 'code' => $sCode, 'redirect_uri' => $sCallback,
            'client_id' => $a['client_id'], 'client_secret' => $this->secret, 'code_verifier' => $sVerifier,
        ]);
        $sToken = $aToken['access_token'] ?? null;
        if (!is_string($sToken) || !preg_match('#^[a-zA-Z0-9._~+/-]+=*$#D', $sToken)
            || (isset($aToken['token_type']) && (!is_string($aToken['token_type']) || strcasecmp($aToken['token_type'], 'Bearer')))) {
            return '';
        }

        return $this->profileIdentity($this->request($a['origin'] . $a['profile'], [], $sToken));
    }

    private function profileIdentity(array $mixed): string
    {
        foreach (explode('.', $this->settings['subject']) as $sField) {
            if (!is_array($mixed) || !isset($mixed[$sField])) {
                return '';
            }
            $mixed = $mixed[$sField];
        }

        if ((!is_string($mixed) && !is_int($mixed)) || trim((string)$mixed) === '') {
            return '';
        }

        return hash('sha256', json_encode([$this->fingerprint(), (string)$mixed]));
    }

    protected function request(string $sUrl, array $aParams, string $sBearer = ''): array
    {
        $aHeaders = ['Accept: application/json'];
        if ($sBearer !== '') {
            $aHeaders[] = 'Authorization: Bearer ' . $sBearer;
        }

        $iStatus = 0;
        $sBody = bx_file_get_contents($sUrl, $aParams, $sBearer === '' ? 'post' : 'get', $aHeaders, $iStatus, [], 10, [
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_MAXFILESIZE => 1048576, CURLOPT_COOKIE => '',
        ]);
        if ($iStatus !== 200 || !is_string($sBody)) {
            return [];
        }

        $aData = json_decode($sBody, true, 16, JSON_BIGINT_AS_STRING);
        return is_array($aData) && !isset($aData['error']) ? $aData : [];
    }
}
