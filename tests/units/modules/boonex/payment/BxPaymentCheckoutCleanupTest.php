<?php

class BxPaymentCheckoutCleanupTest extends BxDolTestCase
{
    private $module;
    private $db;

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_payment'))
            $this->markTestSkipped('Payment is not installed.');

        $payment = BxDolModule::getInstance('bx_payment');
        bx_import('Cart', $payment->_aModule);
        $config = $payment->_oConfig;
        $this->db = new class($config) extends BxPaymentDb {
            public $items = '15_7_1_2:5_7_1_2:5_7_1_20:5_7_10_2';
            public $customs = ['15_7_1' => ['other'], '5_7_1' => ['paid'], '5_7_10' => ['keep']];
            public $writes = 0;
            public $reads = 0;
            public function getCartItems($id) { return $this->items; }
            public function getCartContent($id)
            {
                ++$this->reads;
                return ['items' => $this->items, 'customs' => $this->customs];
            }
            public function setCartItems($id, $items, $customs = [])
            {
                ++$this->writes;
                $this->items = $items;
                $this->customs = $customs;
            }
            public function insertOrderProcessed($values) {}
            public function updateOrderPending($id, $values) {}
        };

        $this->module = new class($payment->_oConfig, $this->db) extends BxPaymentModule {
            public $_oConfig;
            public $_oDb;
            public $accept = true;
            public function __construct($config, $db)
            {
                $this->_oConfig = $config;
                $this->_oDb = $db;
                $this->_iUserId = 42;
            }
            public function callAuthorizeCartItem($module, $params) { return ['ok' => true]; }
            public function callRegisterCartItem($module, $params)
            {
                return $this->accept ? [$this->_oConfig->getKey('KEY_ARRAY_PRICE_SINGLE') => 0] : false;
            }
            public function onPaymentAuthorize($pending, $result = []) {}
            public function onPaymentRegister($pending, $result = []) {}
            public function alert($action, $id, $sender = false, $extras = []) {}
            public function getObjectProvider($provider, $vendor = 0) { return $this; }
            public function isActive() { return true; }
            public function getObjectCart() { return $this; }
            public function getInfo(...$args)
            {
                return ['vendor_id' => 5, 'client_id' => 42, 'items_count' => 1, 'items' => [[
                    'author_id' => 5, 'module_id' => 7, 'id' => 1, 'quantity' => 2,
                    $this->_oConfig->getKey('KEY_ARRAY_PRICE_SINGLE') => 0,
                ]]];
            }
            public function callGetCartItem($module, $params) { return false; }
            public function getVendorInfo($id)
            {
                return ['id' => $id] + array_fill_keys(['name', 'link', 'icon', 'thumb', 'avatar', 'currency_code', 'currency_sign'], '');
            }
        };
    }

    private function pending(): array
    {
        return ['id' => 1, 'client_id' => 42, 'seller_id' => 5, 'order' => 'receipt',
            'type' => BX_PAYMENT_TYPE_SINGLE, 'items' => '5_7_1_2', 'currency' => 'USD', 'processed' => 0, 'authorized' => 0];
    }

    public function testRegistrationPreservesOtherSellersQuantitiesAndCustoms(): void
    {
        $customs = $this->db->customs;
        $this->assertTrue($this->module->registerPayment($this->pending()));
        $this->assertSame('15_7_1_2:5_7_1_20:5_7_10_2', $this->db->items);
        $this->assertSame($customs, $this->db->customs);
    }

    public function testChangedQuantityIsNotTheOrderBeingRegistered(): void
    {
        $this->db->items = '5_7_1_20';
        $this->assertTrue($this->module->registerPayment($this->pending()));
        $this->assertSame(0, $this->db->writes);
        $this->assertSame(['paid'], $this->db->customs['5_7_1']);
    }

    public function testFreeCheckoutRemovesTheEntireLineIncludingAddons(): void
    {
        $this->db->items = '15_7_1_2:5_7_1_2_WyIyIl0=:5_7_10_2';
        $this->module->serviceInitializeCheckout(BX_PAYMENT_TYPE_SINGLE, 5, 'offline');
        $this->assertSame('15_7_1_2:5_7_10_2', $this->db->items);
        $this->assertSame(['15_7_1' => ['other'], '5_7_10' => ['keep']], $this->db->customs);
    }

    public function testRejectedRegistrationKeepsTheCart(): void
    {
        $this->module->accept = false;
        $this->assertFalse($this->module->registerPayment($this->pending()));
        $this->module->serviceInitializeCheckout(BX_PAYMENT_TYPE_SINGLE, 5, 'offline');
        $this->assertSame(0, $this->db->writes);
    }

    public function testStaleItemsAreRemovedTogetherWithoutClearingUnrelatedCustoms(): void
    {
        $this->db->items = '15_7_1_2:5_7_1_2:5_7_10_2';
        $cart = new BxPaymentCart();
        $this->bxSetProtected($cart, '_oModule', $this->module, BxBaseModPaymentCart::class);
        $cart->getInfo(BX_PAYMENT_TYPE_SINGLE, 42, 5, '5_7_1_2:5_7_10_2');
        $this->assertSame('15_7_1_2', $this->db->items);
        $this->assertSame(['15_7_1' => ['other']], $this->db->customs);
        $this->assertSame(1, $this->db->writes);
    }

    public function testPaidOrderDropsOnlyRegisteredProductsAndTheirAddons(): void
    {
        $this->db->items = '5_7_1_2_WyIyIl0=:15_7_1_2:5_7_10_2';
        $this->assertTrue($this->module->registerPayment($this->pending()));
        $this->assertSame('15_7_1_2:5_7_10_2', $this->db->items);
        $this->assertSame(['15_7_1' => ['other'], '5_7_10' => ['keep']], $this->db->customs);
        $this->assertSame(1, $this->db->reads);
        $this->assertSame(1, $this->db->writes);
    }

    public function testAuthorizationLeavesCleanupToRegistration(): void
    {
        $this->assertTrue($this->module->authorizePayment($this->pending()));
        $this->assertSame(0, $this->db->reads);
        $this->assertSame(0, $this->db->writes);
    }
}
