<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class MarketProductQuantityTest extends BxDolIntegrationTestCase
{
    private $market;
    private $payments;
    private $api;
    private $product;
    private $originalApi;

    protected function setUp(): void
    {
        parent::setUp();
        $modules = BxDolModuleQuery::getInstance();
        if (!$modules->isEnabledByName('bx_market') || !$modules->isEnabledByName('bx_payment'))
            $this->markTestSkipped('Market and Payment are required.');

        $this->market = BxDolModule::getInstance('bx_market');
        $this->payments = BxDolPayments::getInstance();
        $this->api = new ReflectionProperty(BxBaseModGeneralModule::class, '_bIsApi');
        $this->originalApi = $this->api->getValue($this->market);
        $this->api->setValue($this->market, true);
        $GLOBALS['bxDolClasses']['BxDolPayments'] = new class extends BxDolPayments {
            public array $added = [];
            public function __construct()
            {
                parent::__construct();
                $this->setActive('bx_payment');
            }
            public function addToCart($seller, $module, $item, $count, $custom = [])
            {
                $this->added[] = [$seller, $module, $item, $count, $custom];
                return ['code' => 0];
            }
            public function getCartUrl($seller = 0)
            {
                return 'cart.php?seller_id=' . $seller;
            }
        };
        $db = $this->market->_oDb;
        $db->query("INSERT INTO bx_market_products SET author=5, name=:name, title='Test', price_single=5, added=UNIX_TIMESTAMP()", [
            'name' => 'quantity-' . bin2hex(random_bytes(10))
        ]);
        $this->product = (int)$db->lastId();
        $this->assertGreaterThan(0, $this->product);
    }

    protected function tearDown(): void
    {
        if ($this->payments) {
            $GLOBALS['bxDolClasses']['BxDolPayments'] = $this->payments;
            $this->api->setValue($this->market, $this->originalApi);
        }
        if ($this->product)
            $this->market->_oDb->query('DELETE FROM bx_market_products WHERE id = :id', ['id' => $this->product]);
        parent::tearDown();
    }

    public function testOneTimePickerIsOptInAndKeepsFixedActions(): void
    {
        $payment = BxDolPayments::getInstance();
        $module = $this->market->_oConfig->getId();
        $this->assertStringContainsString(".chooseQuantity(5, $module, $this->product, 7)",
            $payment->getAddToCartQuantityJs(5, $module, $this->product, 7)[1]);
        $this->assertStringContainsString(".addToCart(5, $module, $this->product, 2, 1,",
            $payment->getAddToCartJs(5, $module, $this->product, 2, true)[1]);
    }

    public function testExistingClientDefaultsToOneAndChooserAddsSeveral(): void
    {
        $payment = BxDolPayments::getInstance();
        $key = $payment->getCartItemDescriptor(5, $this->market->_oConfig->getId(), $this->product, 1);
        $this->assertSame(['url' => 'cart.php?seller_id=5'], $this->market->serviceAddToCartApi($key));
        $this->assertSame(['url' => 'cart.php?seller_id=5'], $this->market->serviceAddToCartApi($key, '3'));
        $this->assertSame([[5, 'bx_market', $this->product, 1, []], [5, 'bx_market', $this->product, 3, []]], $payment->added);
    }

    public function testInvalidCountsAndWrongSellerAreRejected(): void
    {
        $payment = BxDolPayments::getInstance();
        $module = $this->market->_oConfig->getId();
        $key = $payment->getCartItemDescriptor(5, $module, $this->product, 1);
        foreach (['', '0', '-1', '2.1', '1e2', ' 3', $this->market->getSingleQuantityMax() + 1, BX_DOL_INT_MAX + 1, [], true] as $count)
            $this->assertArrayNotHasKey('url', $this->market->serviceAddToCartApi($key, $count));
        foreach (['', [], $payment->getCartItemDescriptor(6, $module, $this->product, 1),
                  $payment->getCartItemDescriptor('5x', $module, $this->product, 1),
                  $payment->getCartItemDescriptor(5, $module + 1, $this->product, 1),
                  $payment->getCartItemDescriptor(5, $module, $this->product, 2)] as $badKey)
            $this->assertArrayNotHasKey('url', $this->market->serviceAddToCartApi($badKey, 3));
        $this->assertSame([], $payment->added);
    }

    public function testUnavailableProductsCannotBePurchased(): void
    {
        $payment = BxDolPayments::getInstance();
        $key = $payment->getCartItemDescriptor(5, $this->market->_oConfig->getId(), $this->product, 1);
        foreach ([[0, 3, 3], [5, 1, 3], [5, 3, 1]] as [$price, $view, $purchase]) {
            $this->market->_oDb->query('UPDATE bx_market_products SET price_single=:price, allow_view_to=:view, allow_purchase_to=:purchase WHERE id=:id',
                ['price' => $price, 'view' => $view, 'purchase' => $purchase, 'id' => $this->product]);
            $this->assertArrayNotHasKey('url', $this->market->serviceAddToCartApi($key, '2'));
        }
        $this->assertSame([], $payment->added);
    }
}
