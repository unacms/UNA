<?php

/**
 * The addresses a payment page opened by a mobile app comes back to: Stripe takes full addresses only,
 * and the session is made by an API request, where the module's own links are relative.
 */
class AppReturnUrlTest extends BxDolIntegrationTestCase
{
    const APP_RETURN = 'phpunit-app://pay/payment/complete';

    protected $_oConfig;
    protected $_bIsApi;

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_payment'))
            $this->markTestSkipped('bx_payment is not installed');

        $this->_oConfig = BxDolModule::getInstance('bx_payment')->_oConfig;
        $this->_bIsApi = bx_is_api();
    }

    protected function tearDown(): void
    {
        if ($this->_oConfig)
            $this->bxSetProtected($this->_oConfig, '_bIsApi', $this->_bIsApi);

        parent::tearDown();
    }

    public function testAddressesAreFullInApiMode()
    {
        foreach ([false, true] as $bApi) {
            $this->bxSetProtected($this->_oConfig, '_bIsApi', $bApi);

            $aUrls = BxDolModule::getInstance('bx_payment')->getAppReturnUrls(self::APP_RETURN);
            foreach (['success_url' => 'success', 'cancel_url' => 'cancel'] as $sKey => $sStatus) {
                $this->assertStringStartsWith(BX_DOL_URL_ROOT, $aUrls[$sKey]);
                $this->assertStringEndsWith('app_return/' . $sStatus . '?return=' . rawurlencode(self::APP_RETURN), $aUrls[$sKey]);
            }
        }
    }
}
