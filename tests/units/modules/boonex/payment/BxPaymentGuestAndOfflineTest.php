<?php

/**
 * Warnings the payment module logged:
 * - the Invoices block for a guest read an undefined $_sLangsPrefix and showed the key "err_required_login";
 * - the offline checkout page without items ran foreach over a missing "items".
 */
class BxPaymentGuestAndOfflineTest extends BxDolTestCase
{
    private $_oModule;

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_payment'))
            $this->markTestSkipped('bx_payment is not installed.');

        $this->_oModule = BxDolModule::getInstance('bx_payment');
    }

    private function collectWarnings(callable $fn): array
    {
        $aErrors = [];
        set_error_handler(function ($iErrno, $sError) use (&$aErrors) {
            $aErrors[] = $sError;
            return true;
        }, E_WARNING | E_NOTICE);
        try {
            $fn();
        }
        finally {
            restore_error_handler();
        }

        return $aErrors;
    }

    public function testCartWithoutAVendorHasAnApiEmptyMessage(): void
    {
        bx_import('Cart', $this->_oModule->_aModule);
        $oCart = new BxPaymentCart();
        $this->bxSetProtected($oCart, '_bSingleSeller', false, BxBaseModPaymentCart::class);
        $this->bxSetProtected($oCart, '_bIsApi', true, BxBaseModPaymentCart::class);

        $aResult = $oCart->serviceGetBlockCart();
        $this->assertSame(_t('_bx_payment_page_block_title_carts'), $aResult['title']);
        $aBlocks = $aResult['content'];
        $this->assertSame('msg', $aBlocks[0]['type']);
        $this->assertSame(_t('_Empty'), $aBlocks[0]['data']);
    }

    public function testInvoicesBlockForGuestShowsTheMessage(): void
    {
        if (isLogged())
            $this->markTestSkipped('A member is logged in.');

        bx_import('Commissions', 'bx_payment');
        $oCommissions = new BxPaymentCommissions();

        $sHtml = '';
        $aErrors = $this->collectWarnings(function () use ($oCommissions, &$sHtml) {
            $sHtml = $oCommissions->serviceGetBlockInvoices();
        });

        $this->assertSame([], $aErrors);
        $this->assertStringContainsString(_t('_bx_payment_err_required_login'), $sHtml);
        $this->assertStringNotContainsString('>err_required_login<', $sHtml);
    }

    public function testOfflineCheckoutWithoutItems(): void
    {
        $oSeller = new class {
            public function getDisplayName() { return 'Seller'; }
        };

        $sHtml = '';
        $aErrors = $this->collectWarnings(function () use ($oSeller, &$sHtml) {
            $sHtml = $this->_oModule->_oTemplate->displayBlockCheckoutOffline(null, $oSeller, [
                'currency' => ['sign' => '$'],
                'amount' => 5,
                'return_url' => 'https://example.com/',
            ]);
        });

        $this->assertSame([], $aErrors);
        $this->assertStringContainsString('$5.00', $sHtml);
    }
}
