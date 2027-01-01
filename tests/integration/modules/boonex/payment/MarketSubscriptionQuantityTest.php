<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class MarketSubscriptionQuantityTest extends BxDolIntegrationTestCase
{
    private $market;
    private $payment;
    private $previous;
    private $seller;
    private $buyer;
    private $product;

    protected function setUp(): void
    {
        parent::setUp();
        $modules = BxDolModuleQuery::getInstance();
        if (!$modules->isEnabledByName('bx_market') || !$modules->isEnabledByName('bx_payment'))
            $this->markTestSkipped('Marketplace and Payment are required.');

        $this->bxLoginAsAdmin();
        $this->seller = (int)bx_get_logged_profile_id();
        $this->bxLoginAsUser();
        $this->buyer = (int)bx_get_logged_profile_id();
        $this->market = BxDolModule::getInstance('bx_market');
        $this->payment = BxDolModule::getInstance('bx_payment');
        $this->previous = getParam('bx_market_recurring_quantity_max');
        $db = $this->market->_oDb;
        $table = $this->market->_oConfig->CNF['TABLE_ENTRIES'];
        $this->assertGreaterThan(0, $db->query("INSERT INTO `$table` SET `author` = :seller, `name` = :name,
            `title` = 'Subscription test', `price_recurring` = 10, `duration_recurring` = 'month', `allow_purchase_to` = :access",
            ['seller' => $this->seller, 'name' => uniqid('subscription_'), 'access' => BX_DOL_PG_ALL]));
        $this->product = (int)$db->lastId();
    }

    protected function tearDown(): void
    {
        if ($this->product) {
            $table = $this->market->_oConfig->CNF['TABLE_ENTRIES'];
            $this->market->_oDb->query("DELETE FROM `$table` WHERE `id` = :id", ['id' => $this->product]);
            setParam('bx_market_recurring_quantity_max', $this->previous);
        }
        parent::tearDown();
    }

    private function item($count): array
    {
        return [$this->seller, $this->market->_oConfig->getId(), $this->product, $count];
    }

    private function cart($count): array
    {
        return $this->payment->getObjectCart()->getInfo(BX_PAYMENT_TYPE_RECURRING, $this->buyer, $this->seller,
            [$this->payment->_oConfig->descriptorA2S($this->item($count))]);
    }

    public function testApiPreparesOnlyTheSelectedAuthorizedLine(): void
    {
        $api = new ReflectionProperty(BxBaseModGeneralModule::class, '_bIsApi');
        $old = $api->getValue($this->market);
        $api->setValue($this->market, true);
        try {
            $config = $this->payment->_oConfig;
            $descriptor = $config->descriptorA2S($this->item(1));
            setParam('bx_market_recurring_quantity_max', '3');
            foreach (['1', '3'] as $count)
                $this->assertSame(['items' => [$config->descriptorA2S($this->item($count))]],
                    $this->market->serviceSubscribeApi('stripe_v3', $descriptor, $count));
            foreach (['', '0', '-1', '1.5', '2e0', '4', [], true] as $invalid)
                $this->assertArrayNotHasKey('items', $this->market->serviceSubscribeApi('stripe_v3', $descriptor, $invalid));
            $this->assertArrayNotHasKey('items', $this->market->serviceSubscribeApi('other', $descriptor, '2'));
            $this->assertArrayNotHasKey('items', $this->market->serviceSubscribeApi('stripe_v3', $config->descriptorA2S($this->item(2)), '2'));
            setParam('bx_market_recurring_quantity_max', '1');
            $this->assertArrayNotHasKey('items', $this->market->serviceSubscribeApi('stripe_v3', $descriptor, '2'));
        } finally {
            $api->setValue($this->market, $old);
        }
    }

    public function testApiRejectsRestrictedSubscription(): void
    {
        $api = new ReflectionProperty(BxBaseModGeneralModule::class, '_bIsApi');
        $old = $api->getValue($this->market);
        $api->setValue($this->market, true);
        try {
            $descriptor = $this->payment->_oConfig->descriptorA2S($this->item(1));
            setParam('bx_market_recurring_quantity_max', '3');
            $this->market->_oDb->query('UPDATE bx_market_products SET allow_purchase_to=:hidden WHERE id=:id',
                ['hidden' => BX_DOL_PG_HIDDEN, 'id' => $this->product]);
            $this->assertArrayNotHasKey('items', $this->market->serviceSubscribeApi('stripe_v3', $descriptor, '2'));
        } finally {
            $api->setValue($this->market, $old);
        }
    }

    public function testRequestedQuantityMustBeAPositiveInteger(): void
    {
        $get = $_GET;
        $post = $_POST;
        try {
            unset($_GET['item_count'], $_POST['item_count']);
            $this->assertSame(1, $this->payment->getRequestedSubscriptionQuantity());
            foreach (['-1', '0', '2.5', '2abc', '1e2', ['2']] as $bad) {
                $_POST['item_count'] = $bad;
                $this->assertFalse($this->payment->getRequestedSubscriptionQuantity());
            }
            $_POST['item_count'] = '3';
            $this->assertSame(3, $this->payment->getRequestedSubscriptionQuantity());
        } finally {
            $_GET = $get;
            $_POST = $post;
        }
    }

    public function testPurchasePrivacyStillAppliesToTheQuantityOption(): void
    {
        setParam('bx_market_recurring_quantity_max', '5');
        $table = $this->market->_oConfig->CNF['TABLE_ENTRIES'];
        $this->market->_oDb->query("UPDATE `$table` SET `allow_purchase_to` = :private WHERE `id` = :id",
            ['private' => BX_DOL_PG_HIDDEN, 'id' => $this->product]);
        $this->assertFalse($this->payment->getObjectCart()->isSubscriptionQuantityAllowed($this->cart(3), 'stripe_v3'));
    }

    public function testGuestCheckoutDoesNotOfferExtraLicenses(): void
    {
        setParam('bx_market_recurring_quantity_max', '5');
        $this->bxBecomeGuest();
        [$code] = $this->payment->getProviderButtonJs($this->item(1), ['name' => 'stripe_v3']);
        $this->assertStringNotContainsString('iQuantityMax', $code);
        $cart = $this->cart(2);
        $cart['client_id'] = 0;
        $this->assertFalse($this->payment->getObjectCart()->isSubscriptionQuantityAllowed($cart, 'stripe_v3'));
    }

    public function testPurchasePrivacyUsesTheBuyerEvenInAnOperatorSession(): void
    {
        setParam('bx_market_recurring_quantity_max', '5');
        $table = $this->market->_oConfig->CNF['TABLE_ENTRIES'];
        $this->market->_oDb->query("UPDATE `$table` SET `allow_purchase_to` = :private WHERE `id` = :id",
            ['private' => BX_DOL_PG_MEONLY, 'id' => $this->product]);
        $this->bxLoginAsAdmin();
        $this->assertSame(5, $this->market->serviceGetCartItem($this->product, $this->seller)['quantity_max_recurring']);
        $this->assertFalse($this->payment->getObjectCart()->isSubscriptionQuantityAllowed($this->cart(3), 'stripe_v3'));
    }

    public function testLimitOfOneKeepsTheExistingButton(): void
    {
        setParam('bx_market_recurring_quantity_max', '1');
        [$code] = $this->payment->getProviderButtonJs($this->item(1), ['name' => 'stripe_v3']);
        $this->assertStringNotContainsString('iQuantityMax', $code);
        $this->assertFalse($this->payment->getObjectCart()->isSubscriptionQuantityAllowed($this->cart(2), 'stripe_v3'));
    }

    public function testButtonAndServerUseTheSameLimit(): void
    {
        setParam('bx_market_recurring_quantity_max', '5');
        [$code] = $this->payment->getProviderButtonJs($this->item(1), ['name' => 'stripe_v3']);
        $this->assertStringContainsString('"iQuantityMax":5', $code);
        [$fixed] = $this->payment->getProviderButtonJs($this->item(3), ['name' => 'stripe_v3']);
        $this->assertStringNotContainsString('iQuantityMax', $fixed);

        $cart = $this->payment->getObjectCart();
        foreach ([1, 3, 5] as $count)
            $this->assertTrue($cart->isSubscriptionQuantityAllowed($this->cart($count), 'stripe_v3'));
        foreach ([0, -1, 6] as $count)
            $this->assertFalse($cart->isSubscriptionQuantityAllowed($this->cart($count), 'stripe_v3'));
        foreach (['1.5', '1abc', '1e2'] as $count)
            $this->assertSame([], $this->cart($count));
        $this->assertFalse($cart->isSubscriptionQuantityAllowed($this->cart(3), 'other'));
        $this->assertTrue($cart->isSubscriptionQuantityAllowed($this->cart(1), 'other'));
        $this->assertTrue($cart->isSubscriptionQuantityAllowed(['items' => [['quantity' => 3]]], 'other'));
        $duplicate = $this->cart(3);
        $duplicate['items'][] = $duplicate['items'][0];
        $this->assertFalse($cart->isSubscriptionQuantityAllowed($duplicate, 'stripe_v3'));
    }

    public function testTheCheckoutSessionConfirmsWhichUnitsWereOrdered(): void
    {
        setParam('bx_market_recurring_quantity_max', '5');
        $provider = $this->payment->getObjectProvider('stripe_v3', $this->seller);
        $sessions = new class implements JsonSerializable {
            public array $data = [];
            public function create($data)
            {
                $this->data = $data + ['id' => 'test', 'client_secret' => 'local', 'customer' => 'buyer',
                    'subscription' => 'local-subscription', 'payment_status' => 'paid',
                    'amount_total' => 3000, 'currency' => $data['line_items'][0]['price_data']['currency']];
                return $this;
            }
            public function retrieve($id)
            {
                return $this;
            }
            public function jsonSerialize(): array
            {
                return $this->data;
            }
        };
        $this->bxSetProtected($provider, '_oStripe', (object)['checkout' => (object)['sessions' => $sessions]]);
        $newSession = function ($count) use ($provider) {
            return $provider->createSessionPaymentEmbedded(BX_PAYMENT_TYPE_RECURRING, $this->buyer, $this->seller,
                $this->payment->_oConfig->descriptorA2S($this->item($count)));
        };
        $this->assertFalse($newSession(6));
        $this->assertSame([], $sessions->data);
        $this->assertSame('local', $newSession(3));
        $this->assertSame(3, $sessions->data['line_items'][0]['quantity']);
        $session = $this->bxCallProtected($provider, '_getSession', BX_PAYMENT_TYPE_RECURRING, 'test');
        $reference = $session['subscription_cart'];
        $this->assertNotEmpty($reference);
        $matches = fn($cart, $reference) => $this->bxCallProtected($provider, 'matchesSubscriptionCart', $cart, $reference);
        $this->assertTrue($matches($this->cart(3), $reference));
        $this->assertFalse($matches($this->cart(4), $reference));
        $this->assertFalse($matches($this->cart(3), null));
        $this->assertTrue($matches($this->cart(1), null));
        $other = $this->cart(3);
        $other['client_id']++;
        $this->assertFalse($matches($other, $reference));
        $other = $this->cart(3);
        $other['items'][0]['id']++;
        $this->assertFalse($matches($other, $reference));
    }
}
