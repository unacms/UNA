<?php

/**
 * Exercise the cart services with the installed descriptor codec and an in-memory cart.
 */
class BxPaymentCartLimitTest extends BxDolTestCase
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

            public function callGetCartItem($module, $params) { return ['quantity_max_single' => 7]; }
            public function getProfileId() { return 42; }
            public function checkData(...$args) { return true; }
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

    public function testRepeatedAdditionsCannotExceedTheProductLimit(): void
    {
        $this->assertSame(0, $this->cart->serviceAddToCart(5, 7, 1, 4)['code']);
        $this->assertSame(0, $this->cart->serviceAddToCart(5, 7, 1, 3)['code']);
        $this->assertNotSame(0, $this->cart->serviceAddToCart(5, 7, 1, 1)['code']);
        $this->assertSame('5_7_1_7', $this->store->items);
        $this->assertSame(0, $this->cart->serviceAddToCart(5, 7, 10, 7)['code']);
        $this->assertSame('5_7_1_7:5_7_10_7', $this->store->items);
    }

    public function testBuyerCanReduceAnOlderCartAboveTheCurrentLimit(): void
    {
        $this->store->items = '5_7_1_10';
        $this->assertSame(0, $this->cart->serviceAddToCart(5, 7, 1, -1)['code']);
        $this->assertSame('5_7_1_9', $this->store->items);
        $this->store->override = '5_7_1_11';
        $this->assertNotSame(0, $this->cart->serviceAddToCart(5, 7, 1, -1)['code']);
        $this->assertSame('5_7_1_9', $this->store->items);
    }

    public function testOverridesCannotSplitTheQuantityToExceedTheLimit(): void
    {
        foreach (['5_7_1_6:5_7_1_2', '5_7_1_0', '5_7_1_2147483648', '5_7_1_1.5'] as $override) {
            $this->store->override = $override;
            $this->assertNotSame(0, $this->cart->serviceAddToCart(5, 7, 1, 1)['code']);
            $this->assertSame('', $this->store->items);
        }
    }
}
