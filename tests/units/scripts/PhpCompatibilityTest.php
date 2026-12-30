<?php

class PhpCompatibilityTest extends BxDolTestCase
{
    public function testStudioAjaxParsesWithoutInvokingTheEndpoint(): void
    {
        $sCode = file_get_contents(BX_DIRECTORY_PATH_ROOT . 'studio/ajax.php');
        $this->assertNotEmpty(PhpToken::tokenize($sCode, TOKEN_PARSE));
    }

    public function testPartnerSourceInitializesWithItsParentOptions(): void
    {
        require_once BX_DIRECTORY_PATH_ROOT . 'modules/boonex/ads/classes/BxAdsSourceShopifyPartner.php';

        $oModule = (object)['_oConfig' => new class {
            public function getCacheKeyShopify() { return 'test-shopify'; }
            public function getCacheLifetimeShopify() { return 5; }
            public function getCacheEngineShopify() { return 'File'; }
        }];
        $oSource = new BxAdsSourceShopifyPartner(1, [
            'id' => 1, 'name' => 'shopify_partner', 'caption' => '_Title',
            'option_prefix' => 'test_', 'options' => ['test_shop_domain' => ['value' => 'shop.example.invalid']],
        ], $oModule);
        $this->assertSame('shop.example.invalid', $oSource->getOption('shop_domain'));
        $this->assertSame('https://shop.example.invalid', $this->bxGetProtected($oSource, '_sEndpoint'));
    }

    public function testInstallerAndLanguageScannerUseNoDeprecatedBacktickOperator(): void
    {
        foreach (['install/classes/BxDolInstallSiteConfig.php', 'scripts/check_unused_lang.php'] as $sPath) {
            $aTokens = PhpToken::tokenize(file_get_contents(BX_DIRECTORY_PATH_ROOT . $sPath));
            $this->assertNotContains(chr(96), array_column($aTokens, 'text'), $sPath);
        }
    }
}
