<?php

class BxDolStudioStoreTestProxy extends BxTemplStudioStore
{
    private $aRemoteProduct;
    private $aLocalProduct;

    public function __construct($mixedRemoteProduct, array $aLocalProduct)
    {
        $this->aRemoteProduct = $mixedRemoteProduct;
        $this->aLocalProduct = $aLocalProduct;
    }

    public function cards($items, $section)
    {
        $this->oDb = new class {
            public function isQueued($action, $name) { return false; }
        };
        return $section === 'updates' ? $this->displayUpdates($items) : $this->displayProducts($items, ['is_purchases' => $section === 'purchases']);
    }

    public function getProductResult($sModuleName)
    {
        return $this->getProduct($sModuleName);
    }

    protected function loadProduct($sModuleName)
    {
        return $this->aRemoteProduct;
    }

    protected function loadLocalProduct($sModuleName)
    {
        return $this->aLocalProduct;
    }
}

class BxDolStudioStoreTest extends BxDolTestCase
{
    public function testExpiryNoticeRequiresAnExplicitStatusAndKeepsDownloadPermissions(): void
    {
        $store = new BxDolStudioStoreTestProxy([], []);
        $notice = _t('_adm_str_txt_subscription_expired');
        $this->assertNotSame('_adm_str_txt_subscription_expired', $notice);
        $product = [
            'id' => 1, 'title' => 'Product', 'name' => 'sample', 'url' => '', 'description_plain' => '',
            'author_name' => 'Vendor', 'author_id' => 1, 'author_url' => '', 'author_currency_sign' => '$',
            'price_single' => 0, 'price_recurring' => 10, 'duration_recurring' => 'month',
            'is_free' => 0, 'is_purchased' => 1, 'file_version' => '1', 'file_version_to' => '2',
            'file_id' => 12, 'is_file' => 0
        ];
        $expired = ['subscription_status' => 'expired'] + $product;
        foreach (['purchases', 'updates'] as $section) {
            $this->assertStringNotContainsString($notice, $store->cards([$product], $section));
            $html = $store->cards([$expired], $section);
            $this->assertStringContainsString($notice, $html);
            $this->assertStringNotContainsString('bx-std-pc-download', $html);
            foreach (['active', 'unpaid', 'canceled', null, true, ['expired']] as $status)
                $this->assertStringNotContainsString($notice, $store->cards([['subscription_status' => $status] + $product], $section));

            $available = $store->cards([['is_file' => 1] + $expired], $section);
            $this->assertStringContainsString('bx-std-pc-download', $available);
        }
        $this->assertStringNotContainsString($notice, $store->cards([$expired], 'catalog'));
    }

    public function testDownloadedModuleMetadataBacksProductPopupWhenMarketLookupFails()
    {
        $oStore = new BxDolStudioStoreTestProxy(array(), array(
            'name' => 'my_una_module_doctor',
            'title' => 'My UNA Module Doctor',
            'vendor' => 'My UNA World',
            'version' => '0.1.1',
            'note' => 'Studio-only compatibility and repair tooling.',
        ));

        $aResult = $oStore->getProductResult('my_una_module_doctor');

        $this->assertSame(BX_DOL_STUDIO_IU_RC_SUCCESS, $aResult['code']);
        $this->assertSame(0, $aResult['screenshots']);
        $this->assertStringContainsString('My UNA Module Doctor', $aResult['popup']);
        $this->assertStringContainsString('My UNA World', $aResult['popup']);
        $this->assertStringContainsString('0.1.1', $aResult['popup']);
        $this->assertStringContainsString(
            'Studio-only compatibility and repair tooling.',
            $aResult['popup']
        );
    }

    public function testMarketTransportFailureIsNotHiddenByLocalMetadata()
    {
        $oStore = new BxDolStudioStoreTestProxy(false, array(
            'name' => 'my_una_module_doctor',
            'title' => 'My UNA Module Doctor',
            'vendor' => 'My UNA World',
            'version' => '0.1.1',
            'note' => 'Studio-only compatibility and repair tooling.',
        ));

        $aResult = $oStore->getProductResult('my_una_module_doctor');

        $this->assertSame(BX_DOL_STUDIO_IU_RC_FAILED, $aResult['code']);
        $this->assertArrayNotHasKey('popup', $aResult);
    }

    public function testMissingMarketAndLocalMetadataKeepsNoProductError()
    {
        $oStore = new BxDolStudioStoreTestProxy(array(), array());

        $aResult = $oStore->getProductResult('missing_module');

        $this->assertSame(BX_DOL_STUDIO_IU_RC_FAILED, $aResult['code']);
        $this->assertArrayNotHasKey('popup', $aResult);
    }
}
