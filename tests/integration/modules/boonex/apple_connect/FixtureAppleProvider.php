<?php
use Firebase\JWT\JWT;

/** Simulated token service. Production verification runs against a temporary signing key. */
class FixtureAppleProvider extends BxAppleConnectProvider
{
    public string $nonce = '';
    public array $claims = [];
    public array $calls = [];
    public bool $fail = false;
    private static $key;

    protected function request(string $sPath, array $aForm = []): array
    {
        $this->calls[] = [$sPath, $aForm];
        if ($this->fail)
            return ['error' => 'invalid_grant'];

        self::$key ??= openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        if ($sPath === '/auth/keys') {
            $aRsa = openssl_pkey_get_details(self::$key)['rsa'];
            return ['keys' => [[
                'kid' => 'test', 'kty' => 'RSA', 'use' => 'sig', 'alg' => 'RS256',
                'n' => JWT::urlsafeB64Encode($aRsa['n']), 'e' => JWT::urlsafeB64Encode($aRsa['e']),
            ]]];
        }

        $aClaims = $this->claims + [
            'iss' => 'https://appleid.apple.com', 'sub' => 'private.test.subject',
            'aud' => $this->clientId, 'nonce' => $this->nonce, 'iat' => time(), 'exp' => time() + 120,
        ];
        return ['id_token' => JWT::encode($aClaims, self::$key, 'RS256', 'test')];
    }
}
