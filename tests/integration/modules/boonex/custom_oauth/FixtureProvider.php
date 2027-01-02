<?php

// Only replace transport. Use the same configuration, token and profile parsing as the module.
class FixtureCustomOAuthProvider extends BxCustomOAuthProvider
{
    public array $calls = [];
    public array $token = ['access_token' => 'test-token', 'token_type' => 'Bearer'];
    public array $profile = ['member' => ['id' => '123']];

    protected function request(string $sUrl, array $aParams, string $sBearer = ''): array
    {
        $this->calls[] = [$sUrl, $aParams, $sBearer];
        return $aParams ? $this->token : $this->profile;
    }
}
