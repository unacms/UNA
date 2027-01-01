<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class MembershipPromotionTest extends BxDolIntegrationTestCase
{
    private $provider;
    private $module;
    private $cart;
    private $pending;

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_payment'))
            $this->markTestSkipped('Payments is not installed.');

        $payment = BxDolModule::getInstance('bx_payment');
        bx_import('ProviderStripeV3', 'bx_payment');
        $this->module = new class {
            public $_oConfig;
            public $cart;
            public $_oDb;
            public $registered = [];
            public $renewed = 0;

            public function getProfileInfo($id = 42) { return ['id' => $id]; }
            public function serviceFinalizeCheckout($name, $vendor, $data) { return $this->provider->finalizeCheckout($data); }
            public $provider;
            public function getObjectCart() { return $this->cart; }
            public function getObjectSubscriptions() { return $this; }
            public function prolong($pending) { ++$this->renewed; }
            public function registerPayment($pending, $paid) { $this->registered[] = $paid; return true; }
        };
        $this->module->_oConfig = $payment->_oConfig;
        $this->module->cart = $payment->getObjectCart();
        $this->module->_oDb = new class {
            public $pending;
            public $early;
            public function getOrderPending($params) { return $this->pending; }
            public function updateOrderPending($id, $fields) { $this->pending = array_merge($this->pending, $fields); }
            public $dataWrites = 0;
            public $failWrite = false;
            public function updateOrderPendingData($id, $fields)
            {
                ++$this->dataWrites;
                if ($this->failWrite || ($this->pending['data'] ?? '') === serialize($fields))
                    return false;
                $this->pending['data'] = serialize($fields);
                return true;
            }
            public function getStrpPaymentPending($order)
            {
                $payment = $this->early;
                $this->early = null;
                return $payment;
            }
            public function insertStrpPaymentPending($order, $amount, $currency)
            {
                $this->early = compact('amount', 'currency');
                return true;
            }
        };
        $this->provider = new class($this->module) extends BxPaymentProviderStripeV3 {
            public $session;
            public $status = 'active';
            public $invoice;
            public $received = 750;
            public $intentReads = 0;
            public function __construct($module)
            {
                $this->_oModule = $module;
                $this->_iAmountPrecision = 2;
                $this->_sName = 'stripe_v3';
                $this->_bCheckAmount = true;
                $this->_aSbsStatuses = ['active' => BX_PAYMENT_SBS_STATUS_ACTIVE, 'trialing' => BX_PAYMENT_SBS_STATUS_TRIAL];
            }

            private function object($data)
            {
                return new class($data) extends ArrayObject implements JsonSerializable {
                    public function jsonSerialize(): array { return $this->getArrayCopy(); }
                };
            }

            protected function _getStripe() { return (object)['checkout' => (object)['sessions' => $this]]; }
            public function create($data)
            {
                return $this->object($data + ['amount_total' => 1000, 'currency' => 'usd']);
            }
            public function start($type, $cart, $params = [])
            {
                $client = ['id' => 42];
                return $this->_createSession($type, $params, $client, $cart);
            }
            protected function _retrieveSession($id) { return $this->object($this->session); }
            protected function _retrieveCustomer($type, $id) { return $this->object(['email' => 'test@example.com']); }
            protected function _retrieveSubscription($customer, $id) { return $this->object(['status' => $this->status]); }
            protected function _retrievePaymentIntent($id)
            {
                ++$this->intentReads;
                return $this->object(['amount_received' => $this->received, 'currency' => 'usd', 'status' => 'succeeded']);
            }
            protected function _retrieveEvent($id)
            {
                return (object)['type' => 'invoice.payment_succeeded', 'data' => (object)['object' => $this->invoice]];
            }
            public function receive($reason)
            {
                $event = ['id' => 'evt_1', 'data' => ['object' => ['billing_reason' => $reason, 'amount_paid' => 1]]];
                return $this->_processEventInvoicePaymentSucceeded($event);
            }
            public function details($pending, $cart)
            {
                return $this->_getPromotionPayment($this->_getSession($pending['type'], 'cs_test'), $pending, $cart);
            }
        };
        $this->module->provider = $this->provider;
        $this->cart = ['client_id' => 42, 'vendor_id' => 15, 'vendor_currency_code' => 'USD', 'items_price' => 10, 'items' => [[
            'id' => 4, 'module_id' => 17, 'title' => 'Membership', 'price_single' => 10, 'price_recurring' => 10,
            'period_recurring' => 1, 'period_unit_recurring' => 'month', 'trial_recurring' => 0,
            'quantity' => 1, 'stripe_promotion_codes' => true,
        ]]];
        $this->pending = ['id' => 1, 'client_id' => 42, 'seller_id' => 15, 'amount' => 10,
            'processed' => 0, 'currency' => 'USD', 'type' => BX_PAYMENT_TYPE_SINGLE];
    }

    private function checkout($type = BX_PAYMENT_TYPE_SINGLE): void
    {
        $this->pending['type'] = $type;
        $this->provider->session = array_merge($this->provider->start($type, $this->cart), [
            'id' => 'cs_test', 'customer' => 'cus_1', 'payment_status' => 'paid', 'status' => 'complete',
            'subscription' => 'sub_1', 'payment_intent' => 'pi_1', 'amount_total' => 750,
            'amount_subtotal' => 1000, 'total_details' => ['amount_discount' => 250],
        ]);
    }

    private function finish(array $override = []): array
    {
        $details = $this->provider->details($this->pending, $this->cart);
        $this->assertIsArray($details);
        $data = $override + ['order_id' => $details['order'], 'customer_id' => 'cus_1', 'pending_id' => 1,
            'mode' => $details['mode'], 'redirect' => '', 'amount' => 1];
        $this->module->_oDb->pending = $this->pending + ['data' => serialize(['stripe_promotion' => $details])];
        return $this->provider->finalizeCheckout($data);
    }

    public function testMembershipSettingControlsTheCartItem(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_acl'))
            $this->markTestSkipped('Memberships is not installed.');

        $module = BxDolModule::getInstance('bx_acl');
        $old = getParam('bx_acl_stripe_promotion_codes');
        try {
            foreach (['on', ''] as $value) {
                setParam('bx_acl_stripe_promotion_codes', $value);
                $item = $module->serviceGetCartItem('standard');
                $this->assertSame($value === 'on', $item['stripe_promotion_codes']);
            }
        } finally {
            setParam('bx_acl_stripe_promotion_codes', $old);
        }
    }

    public function testOnlyEligibleCartsOfferCodes(): void
    {
        $item = $this->cart['items'][0];
        foreach ([[['stripe_promotion_codes' => false] + $item], [$item, $item],
                  [['quantity' => 2] + $item], [['addons' => [$item]] + $item]] as $items) {
            $session = $this->provider->start(BX_PAYMENT_TYPE_SINGLE, ['items' => $items] + $this->cart);
            $this->assertArrayNotHasKey('allow_promotion_codes', $session);
        }
        $this->assertArrayNotHasKey('allow_promotion_codes', $this->provider->start('authorize', $this->cart));
        $this->assertArrayNotHasKey('allow_promotion_codes', $this->provider->start(BX_PAYMENT_TYPE_SINGLE,
            $this->cart, ['discounts' => [['coupon' => 'existing']]]));
        $this->cart['items'][0]['trial_recurring'] = 7;
        $session = $this->provider->start(BX_PAYMENT_TYPE_RECURRING, $this->cart);
        $this->assertTrue($session['allow_promotion_codes']);
        $this->assertSame(7, $session['subscription_data']['trial_period_days']);
        $this->assertSame('1', $session['subscription_data']['metadata']['una_promotion_codes']);
    }

    public function testDiscountedAndFreePaymentsUseRetrievedTotals(): void
    {
        $this->checkout();
        $this->assertTrue($this->provider->session['allow_promotion_codes']);
        $this->assertSame(7.5, $this->finish()['payment_details']['amount']);
        $this->provider->received = 749;
        $this->assertNotSame(BX_PAYMENT_RESULT_SUCCESS, $this->finish()['code']);
        $this->provider->session['amount_total'] = 0;
        $this->provider->session['total_details']['amount_discount'] = 1000;
        $this->provider->session['payment_intent'] = null;
        $this->assertEquals(0, $this->finish()['payment_details']['amount']);
        $this->assertSame(2, $this->provider->intentReads);
    }

    public function testRejectMismatchedSessionAndChangedReturnParameters(): void
    {
        $this->checkout();
        foreach (['amount_subtotal' => 900, 'currency' => 'eur', 'amount_total' => 749,
                  'status' => 'open', 'mode' => 'setup', 'total_details' => []] as $key => $bad) {
            $original = $this->provider->session[$key];
            $this->provider->session[$key] = $bad;
            $this->assertFalse($this->provider->details($this->pending, $this->cart));
            $this->provider->session[$key] = $original;
        }
        foreach (['items', 'vendor', 'client', 'type'] as $key) {
            $this->checkout();
            $this->provider->session['metadata'][$key] = 'other';
            $this->assertFalse($this->provider->details($this->pending, $this->cart));
        }
        $this->checkout();
        foreach (['order_id', 'customer_id', 'mode'] as $key)
            $this->assertNotSame(BX_PAYMENT_RESULT_SUCCESS, $this->finish([$key => 'other'])['code']);
    }

    public function testCheckoutRetainsItsOriginalScope(): void
    {
        $this->checkout();
        $this->cart['items'][0]['stripe_promotion_codes'] = false;
        $this->assertSame(7.5, $this->finish()['payment_details']['amount']);
        $this->cart['items'][0]['quantity'] = 2;
        $this->assertFalse($this->provider->details($this->pending, $this->cart));
        $this->cart['items'][0]['quantity'] = 1;
        $this->cart['items'][] = $this->cart['items'][0];
        $this->assertFalse($this->provider->details($this->pending, $this->cart));
    }

    private function completeCheckout()
    {
        $get = $_GET;
        try {
            $_GET['api'] = 1;
            $_GET['session_id'] = 'cs_test';
            $this->module->_oDb->pending = $this->pending;
            return $this->provider->initializeCheckout(1, $this->cart);
        } finally {
            $_GET = $get;
        }
    }

    public function testReturnCanResumeAfterSavingTheVerifiedPromotion(): void
    {
        $this->checkout();
        $db = $this->module->_oDb;
        $db->failWrite = true;
        $this->assertIsString($this->completeCheckout());
        $this->assertSame(1, $db->dataWrites);
        $this->assertSame(0, $this->provider->intentReads);

        // Simulate the saved session immediately before the browser follows the return redirect.
        $db->failWrite = false;
        $details = $this->provider->details($this->pending, $this->cart);
        $this->pending['data'] = serialize(['stripe_promotion' => $details]);
        $result = $this->completeCheckout();
        $this->assertIsArray($result);
        $this->assertTrue($result['paid']);
        $this->assertSame(7.5, $result['payment_details']['amount']);
        $this->assertSame(1, $db->dataWrites);
        $this->assertSame(1, $this->provider->intentReads);
    }

    public function testFreeCheckoutRequiresVerifiedZeroTotal(): void
    {
        $this->checkout();
        $session = &$this->provider->session;
        $session['payment_status'] = 'no_payment_required';
        $session['payment_intent'] = null;
        $this->assertIsString($this->completeCheckout());
        $session['amount_total'] = 0;
        $session['total_details']['amount_discount'] = 1000;
        $result = $this->completeCheckout();
        $this->assertIsArray($result);
        $this->assertTrue($result['paid']);
        $this->assertEquals(0, $result['payment_details']['amount']);
        $this->assertSame(0, $this->provider->intentReads);
        unset($session['metadata']['una_promotion_codes']);
        $this->assertIsString($this->completeCheckout());
    }

    public function testTrialConsumesEarlyInvoiceWithoutActivatingPaidAccess(): void
    {
        $this->cart['items'][0]['trial_recurring'] = 7;
        $this->checkout(BX_PAYMENT_TYPE_RECURRING);
        $this->provider->status = 'trialing';
        $this->provider->session['payment_status'] = 'no_payment_required';
        $this->provider->session['amount_total'] = $this->provider->session['amount_subtotal'] = 0;
        $this->provider->session['total_details']['amount_discount'] = 0;
        $this->module->_oDb->early = ['amount' => 0, 'currency' => 'USD'];
        $result = $this->completeCheckout();
        $this->assertTrue($result['trial']);
        $this->assertFalse($result['paid']);
        $this->assertArrayNotHasKey('payment_details', $result);
        $this->assertNull($this->module->_oDb->early);
    }

    public function testFreeSubscriptionConsumesAnyEarlyInvoice(): void
    {
        $this->checkout(BX_PAYMENT_TYPE_RECURRING);
        $this->provider->session['amount_total'] = 0;
        $this->provider->session['total_details']['amount_discount'] = 1000;
        foreach (['paid', 'no_payment_required'] as $status) {
            $this->provider->session['payment_status'] = $status;
            foreach ([null, ['amount' => 0, 'currency' => 'USD']] as $invoice) {
                $this->module->_oDb->early = $invoice;
                $this->assertTrue($this->completeCheckout()['paid']);
                $this->assertNull($this->module->_oDb->early);
            }
        }
    }

    public function testEarlyInvoiceCannotReplaceTheCheckoutTotal(): void
    {
        $this->checkout(BX_PAYMENT_TYPE_RECURRING);
        foreach ([[7.49, 'USD'], [10, 'USD'], [7.5, 'EUR']] as [$amount, $currency]) {
            $this->module->_oDb->early = compact('amount', 'currency');
            $this->assertFalse($this->finish()['paid']);
        }
    }

    public function testLateInvoiceAndRenewalAfterPlanChange(): void
    {
        $this->checkout(BX_PAYMENT_TYPE_RECURRING);
        $this->assertFalse($this->finish()['paid']);
        $this->provider->invoice = (object)[
            'billing_reason' => 'subscription_create', 'currency' => 'usd', 'status' => 'paid',
            'parent' => (object)['type' => 'subscription_details', 'subscription_details' => (object)[
                'subscription' => 'sub_1', 'metadata' => (object)['una_promotion_codes' => '1'],
            ]],
            'total' => 750, 'amount_paid' => 750, 'subtotal' => 1000,
            'total_discount_amounts' => [(object)['amount' => 200], (object)['amount' => 50]],
        ];
        $this->assertTrue($this->provider->receive('subscription_create'));
        $this->assertSame(7.5, $this->module->registered[0]['amount']);

        // A plan change replaces pending order data. Stripe retains subscription metadata.
        $this->module->_oDb->pending['data'] = '';
        $this->module->_oDb->pending['amount'] = 12;
        $this->provider->invoice->billing_reason = 'subscription_cycle';
        $this->assertFalse($this->provider->receive('subscription_cycle'));
        $this->provider->invoice->subtotal = 1200;
        $this->provider->invoice->amount_paid = $this->provider->invoice->total = 950;
        $this->assertTrue($this->provider->receive('subscription_cycle'));
        $this->assertSame(9.5, $this->module->registered[1]['amount']);
        unset($this->provider->invoice->parent->subscription_details->metadata);
        $this->assertFalse($this->provider->receive('subscription_cycle'));
    }

    public function testProcessedTransactionKeepsNetAndPendingOrderKeepsListPrice(): void
    {
        $this->checkout(BX_PAYMENT_TYPE_RECURRING);
        $this->module->_oDb->early = ['amount' => 7.50, 'currency' => 'USD'];
        $result = $this->finish();
        $this->assertTrue($result['paid']);

        $payment = new class(BxDolModule::getInstance('bx_payment')->_aModule) extends BxPaymentModule {
            public function callRegisterSubscriptionItem($module, $params) { return ['price_recurring' => 10]; }
            public function onPaymentRegister($pending, $result = []) {}
        };
        $cart = $this->cart;
        $cart['items'][0]['author_id'] = 15;
        $db = $payment->_oDb;
        $id = $db->insertOrderPending(42, BX_PAYMENT_TYPE_RECURRING, 'stripe_v3', $cart);
        $this->assertGreaterThan(0, $id);
        $query = ['type' => 'pending_id', 'pending_id' => $id];
        try {
            $this->assertTrue($payment->registerPayment($id, $result['payment_details']));
            $orders = $db->getOrderProcessed($query);
            $this->assertCount(1, $orders);
            $this->assertSame(7.5, (float)$orders[0]['amount']);
            $pending = $db->getOrderPending(['type' => 'id', 'id' => $id]);
            $this->assertSame(10.0, (float)$pending['amount']);
        } finally {
            foreach ($db->getOrderProcessed($query) as $order)
                $db->deleteOrderProcessed($order['id']);
            $db->deleteOrderPending($id);
        }
    }

    public function testEarlyInvoiceAndLaterRenewals(): void
    {
        $this->checkout(BX_PAYMENT_TYPE_RECURRING);
        $provider = $this->provider;
        $provider->invoice = (object)['billing_reason' => 'subscription_create', 'subscription' => 'sub_1',
            'currency' => 'usd', 'total' => 750, 'amount_paid' => 750, 'subtotal' => 1000,
            'status' => 'paid', 'total_discount_amounts' => [(object)['amount' => 250]]];
        $this->assertTrue($provider->receive('subscription_create'));
        $this->assertSame(7.5, $this->finish()['payment_details']['amount']);
        $this->module->_oDb->pending['processed'] = 1;
        $this->assertTrue($provider->receive('subscription_create'));
        $this->assertSame(0, $this->module->renewed);
        $provider->invoice->billing_reason = 'subscription_cycle';
        $this->assertTrue($provider->receive('subscription_cycle'));
        $this->assertSame(7.5, $this->module->registered[0]['amount']);
        $provider->invoice->total_discount_amounts = [];
        $this->assertFalse($provider->receive('subscription_cycle'));
        $provider->invoice->amount_paid = $provider->invoice->total = 1000;
        $this->assertTrue($provider->receive('subscription_cycle'));
        $this->assertEquals(10, $this->module->registered[1]['amount']);
        $provider->invoice->currency = 'eur';
        $this->assertFalse($provider->receive('subscription_cycle'));
        $provider->invoice->billing_reason = 'subscription_update';
        $this->assertFalse($provider->receive('subscription_cycle'));
        $this->assertSame(2, $this->module->renewed);
    }
}
