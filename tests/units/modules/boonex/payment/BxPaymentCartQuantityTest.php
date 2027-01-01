<?php

/**
 * Exercise the cart services with the installed descriptor codec and an in-memory cart.
 */
class BxPaymentCartQuantityTest extends BxDolTestCase
{
    private $cart;
    private $store;

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_payment'))
            $this->markTestSkipped('Payment is not installed.');

        $module = BxDolModule::getInstance('bx_payment');
        bx_import('Cart', $module->_aModule);
        $this->store = new class($module->_oConfig) {
            public $_oConfig;
            public $_oDb;
            public $items = '';
            public $customs = [];
            public $override = false;

            public function __construct($config)
            {
                $this->_oConfig = $config;
                $this->_oDb = $this;
            }

            public function getProfileId() { return 42; }
            public function checkData(...$args) { return true; }
            public function callGetCartItem($module, $params) { return []; }
            public function getVendorInfoProvidersSingle($seller) { return ['offline']; }
            public function getCartContent($id) { return ['items' => $this->items, 'customs' => $this->customs]; }
            public function setCartItems($id, $items, $customs)
            {
                $this->items = $items;
                $this->customs = $customs;
            }

            public function alert($action, $id, $client, $params)
            {
                if ($action === 'before_add_to_cart' && $this->override !== false)
                    $params['override_result'] = $this->override;
            }
        };
        $this->cart = new class($this->store) extends BxPaymentCart {
            public function __construct($module) { $this->_oModule = $module; }
            public function getInfo($sType, $iUserId, $iSellerId = BX_PAYMENT_EMPTY_ID, $aItems = [])
            {
                $lines = $this->_oModule->_oConfig->descriptorsM2A($this->_oModule->items);
                return [['items_count' => array_sum(array_column($lines, 'item_count'))]];
            }
        };
    }

    public function testProductPrefixDoesNotLoseNewLine(): void
    {
        $this->store->items = '5_7_10_2';
        $result = $this->cart->serviceAddToCart(5, 7, 1, 3);
        $this->assertSame('5_7_10_2:5_7_1_3', $this->store->items);
        $this->assertSame(5, $result['total_quantity']);
    }

    public function testQuantityChangesOnlyForExactSellerAndKeepsAddons(): void
    {
        $this->store->items = '15_7_1_3:5_7_1_1_24:5_8_1_1';
        $this->store->customs = ['5_7_1' => ['size' => 'medium']];
        $this->cart->serviceAddToCart('5', '7', '1', '2', ['colour' => 'red']);
        $this->assertSame('15_7_1_3:5_7_1_3_24:5_8_1_1', $this->store->items);
        $this->assertSame(['size' => 'medium', 'colour' => 'red'], $this->store->customs['5_7_1']);
        $this->cart->serviceAddToCart(5, 7, 1, -1);
        $this->assertSame('15_7_1_3:5_7_1_2_24:5_8_1_1', $this->store->items);
    }

    public function testDecrementUsesStoredQuantity(): void
    {
        $this->store->items = '5_7_1_1';
        foreach ([1, 2] as $product) {
            $result = $this->cart->serviceAddToCart(5, 7, $product, -1);
            $this->assertNotSame(0, $result['code']);
            $this->assertSame('5_7_1_1', $this->store->items);
        }
    }

    public function testRemovingOneLineThenSellerPreservesOtherCarts(): void
    {
        $this->store->items = '15_7_1_3:5_7_1_2_24:5_7_10_1:5_8_1_1';
        $this->store->customs = ['15_7_1' => ['other'], '5_7_1' => ['removed'], '5_8_1' => ['keep']];
        $this->cart->serviceDeleteFromCart(5, 7, 1);
        $this->assertSame('15_7_1_3:5_7_10_1:5_8_1_1', $this->store->items);
        $this->assertArrayNotHasKey('5_7_1', $this->store->customs);
        $this->cart->serviceDeleteFromCart(5);
        $this->assertSame('15_7_1_3', $this->store->items);
        $this->assertSame(['15_7_1' => ['other']], $this->store->customs);
    }

    public function testRejectsInvalidQuantitiesWithoutWritingCustomData(): void
    {
        $this->store->items = '5_7_1_1';
        foreach ([0, '1.5', 'two', '1:2', BX_DOL_INT_MAX] as $delta) {
            $result = $this->cart->serviceAddToCart(5, 7, 1, $delta, ['size' => 'small']);
            $this->assertNotSame(0, $result['code']);
            $this->assertSame('5_7_1_1', $this->store->items);
            $this->assertSame([], $this->store->customs);
        }
    }

    public function testRemoveOnlyOneModuleOfOneSeller(): void
    {
        $this->store->items = '5_7_1_1:5_7_10_1:5_8_1_2:15_7_1_3';
        $this->store->customs = ['5_7_10' => ['removed'], '5_8_1' => ['keep']];
        $this->cart->serviceDeleteFromCart('5', '7');
        $this->assertSame('5_8_1_2:15_7_1_3', $this->store->items);
        $this->assertSame(['5_8_1' => ['keep']], $this->store->customs);
    }

    public function testOverrideStillControlsTheCart(): void
    {
        $this->store->override = '5_7_1_8';
        $this->cart->serviceAddToCart(5, 7, 1, 2);
        $this->assertSame('5_7_1_8', $this->store->items);
    }
}
