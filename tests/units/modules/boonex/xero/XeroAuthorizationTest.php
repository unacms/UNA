<?php

class XeroAuthorizationTest extends BxDolTestCase
{
    public function testAuthorizationRequestsOnlyTheScopesUsedByTheModule(): void
    {
        bx_import('Api', ['class_prefix' => 'BxXero', 'path' => 'boonex/xero/']);
        $oConfig = new class {
            public $sState;

            public function getClientId() { return 'test-client'; }
            public function getClientSecret() { return 'test-only'; }
            public function getRedirectUrl() { return 'https://example.invalid/xero/callback'; }
            public function setState($sState) { $this->sState = $sState; }
        };
        $oModule = (object)['_oConfig' => $oConfig];
        $oApi = new BxXeroApi($oModule);
        $sUrl = $oApi->authorize();
        parse_str(parse_url($sUrl, PHP_URL_QUERY), $aQuery);

        $this->assertSame('login.xero.com', parse_url($sUrl, PHP_URL_HOST));
        $this->assertSame('code', $aQuery['response_type']);
        $this->assertSame($oConfig->getRedirectUrl(), $aQuery['redirect_uri']);
        $this->assertNotEmpty($oConfig->sState);
        $this->assertSame($oConfig->sState, $aQuery['state']);
        $this->assertArrayNotHasKey('client_secret', $aQuery);
        $this->assertEqualsCanonicalizing([
            'openid', 'offline_access', 'accounting.settings.read', 'accounting.contacts', 'accounting.invoices',
        ], explode(' ', $aQuery['scope']));
    }
}
