<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class AppleCancellationTest extends BxDolIntegrationTestCase
{
    private $module;
    private $provider;
    private $id;
    private $original;
    private $row;

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_payment'))
            $this->markTestSkipped('Payments is not installed.');

        $payment = BxDolModule::getInstance('bx_payment');
        bx_import('ProviderAppleInApp', 'bx_payment');
        bx_import('Subscriptions', 'bx_payment');
        $this->module = new class($payment->_aModule) extends BxPaymentModule {
            public $revoked = [];
            public $cancelled = [];
            public $failCancel = false;
            public $subscriptions;

            public function callGetSubscriptionItem($module, $params)
            {
                return ['name' => 'membership', 'period_recurring' => 1, 'period_unit_recurring' => BX_PAYMENT_SBS_PU_MONTH];
            }
            public function getObjectSubscriptions() { return $this->subscriptions; }
            public function callRegisterSubscriptionItem($module, $params) { return ['price_recurring' => 10]; }
            public function callUnregisterSubscriptionItem($module, $params)
            {
                $this->revoked[] = $params;
                return true;
            }
            public function callCancelSubscriptionItem($module, $params) { return true; }
            public function onPaymentRegister($pending, $result = []) {}
            public function onSubscriptionProlong($pending, $subscription, $result = []) {}
            public function onSubscriptionCancel($pending, $subscription, $result = []) { $this->cancelled[] = $result['reason']; }
        };
        $this->module->subscriptions = new class($this->module) extends BxPaymentSubscriptions {
            public function __construct($module) { $this->_oModule = $module; }
            public function cancelLocal($pending, $reason = 'cancel')
            {
                return !$this->_oModule->failCancel && parent::cancelLocal($pending, $reason);
            }
        };
        $this->provider = new class($this->module) extends BxPaymentProviderAppleInApp {
            public $receipt = [];
            public function __construct($module)
            {
                $this->_oModule = $module;
                $this->_iVendor = 15;
                $this->_sName = 'apple_in_app';
                $this->_sSecret = 'fixture';
            }

            protected function _verifyReceipt($receipt) { return $this->receipt; }
            public function cancel($rows)
            {
                $message = ['unified_receipt' => ['latest_receipt' => 'fixture', 'latest_receipt_info' => $rows]];
                return $this->_processNotificationCancel($message);
            }
            public function renew($row)
            {
                $message = ['unified_receipt' => ['latest_receipt' => 'fixture', 'pending_renewal_info' => [$row]]];
                return $this->_processNotificationDidRenew($message);
            }
        };
        $this->original = '999' . random_int(100000000, 999999999);
        $this->row = ['original_transaction_id' => $this->original, 'transaction_id' => $this->original,
            'product_id' => 'membership', 'purchase_date_ms' => '1700000000000', 'cancellation_date_ms' => '1700010000000'];
        $this->provider->receipt = ['status' => 0, 'latest_receipt_info' => [$this->row]];
        $db = $this->module->_oDb;
        $this->id = $db->insertOrderPending(42, BX_PAYMENT_TYPE_RECURRING, 'apple_in_app', [
            'vendor_id' => 15, 'vendor_currency_code' => 'USD', 'items_price' => 10,
            'items' => [['author_id' => 15, 'module_id' => 17, 'id' => 4, 'quantity' => 1]],
        ]);
        $this->assertGreaterThan(0, $this->id);
        $db->updateOrderPending($this->id, ['order' => $this->original]);
        $this->assertTrue($db->insertSubscription(['pending_id' => $this->id, 'subscription_id' => $this->original,
            'date_next' => time() + 86400, 'period_unit' => BX_PAYMENT_SBS_PU_MONTH, 'status' => BX_PAYMENT_SBS_STATUS_ACTIVE]));
        $this->assertTrue($this->module->registerPayment($this->id));
    }

    protected function tearDown(): void
    {
        if ($this->id) {
            $db = $this->module->_oDb;
            foreach ($this->orders() as $row)
                $db->deleteOrderProcessed($row['id']);
            $db->deleteOrderPending($this->id);
            AppleCancellationFixtureDb::removeSubscriptions($this->id);
        }
        parent::tearDown();
    }

    private function orders()
    {
        return $this->module->_oDb->getOrderProcessed(['type' => 'pending_id', 'pending_id' => $this->id]);
    }

    public function testRefundOfOnlyPaymentAndRetry(): void
    {
        $orders = $this->orders();
        $this->assertTrue($this->provider->cancel([$this->row]));
        $this->assertTrue($this->provider->cancel([$this->row]));
        $this->assertSame(['refund'], $this->module->cancelled);
        $this->assertSame([[42, 15, '4', '1', $this->original, $orders[0]['license']]],
            array_map(function ($params) {
                $params[0] = (int)$params[0];
                $params[1] = (int)$params[1];
                return $params;
            }, $this->module->revoked));
        $this->assertSame($orders, $this->orders());
        $this->assertFalse($this->module->_oDb->isSubscriptionByPending($this->id));
    }

    public function testRetryAfterInterruptedCancellation(): void
    {
        $this->module->failCancel = true;
        $this->assertFalse($this->provider->cancel([$this->row]));
        $this->module->failCancel = false;
        $this->assertTrue($this->provider->cancel([$this->row]));
        $this->assertCount(1, $this->module->revoked);
        $this->assertSame(['refund'], $this->module->cancelled);
    }

    public function testRejectUnconfirmedAndUnrelatedRefunds(): void
    {
        $valid = $this->provider->receipt;
        $this->provider->receipt['status'] = 21004;
        $this->assertFalse($this->provider->cancel([$this->row]));
        foreach (['product_id' => 'other', 'transaction_id' => '456', 'original_transaction_id' => '876',
                  'is_upgraded' => 'true', 'cancellation_date_ms' => '', 'purchase_date_ms' => ''] as $key => $bad) {
            $this->provider->receipt = $valid;
            $this->provider->receipt['latest_receipt_info'][0][$key] = $bad;
            $this->assertFalse($this->provider->cancel([$this->row]), $key);
        }
        $this->provider->receipt = $valid;
        $this->assertFalse($this->provider->cancel('invalid'));
        $this->assertFalse($this->provider->cancel([['transaction_id' => []] + $this->row]));
        $this->assertFalse($this->provider->renew($this->row));
        $this->module->_oDb->updateOrderPending($this->id, ['seller_id' => 16]);
        $this->assertFalse($this->provider->cancel([$this->row]));
        $this->module->_oDb->updateOrderPending($this->id, ['seller_id' => 15, 'provider' => 'other']);
        $this->assertFalse($this->provider->cancel([$this->row]));
        $this->assertSame([], $this->module->revoked);
        $this->assertTrue($this->module->_oDb->isSubscriptionByPending($this->id));
    }

    public function testRefundOfOlderPeriodKeepsRenewalThenOnlyLatestLicenseIsRevoked(): void
    {
        $old = $this->orders()[0]['license'];
        $new = ['transaction_id' => '2222', 'purchase_date_ms' => '1701000000000'] + $this->row;
        unset($new['cancellation_date_ms']);
        $this->provider->receipt['latest_receipt_info'] = [$new, $this->row];
        $this->assertTrue($this->provider->renew($new));
        $this->assertTrue($this->provider->renew($new));
        $this->assertCount(2, $this->orders());
        $this->assertTrue($this->provider->cancel([$this->row]));
        $this->assertSame([], $this->module->revoked);
        $this->assertTrue($this->module->_oDb->isSubscriptionByPending($this->id));
        $new['cancellation_date_ms'] = '1702000000000';
        $this->provider->receipt['latest_receipt_info'] = [$this->row, $new];
        $this->assertTrue($this->provider->cancel([$new, $this->row]));
        $this->assertSame(['refund'], $this->module->cancelled);
        $this->assertCount(1, $this->module->revoked);
        $this->assertNotSame($old, $this->module->revoked[0][5]);
        $this->assertContains($this->module->revoked[0][5], array_column($this->orders(), 'license'));
        $this->assertCount(2, $this->orders());
    }

    public function testOrderLookupPreservesTheWholeTransactionId(): void
    {
        $db = $this->module->_oDb;
        $this->assertEmpty($db->getSubscriptionOrderIds(15, 'apple_in_app', ['0' . $this->original]));
        $ids = $db->getSubscriptionOrderIds(15, 'apple_in_app', [$this->original, '1234']);
        $this->assertSame((int)$this->id, (int)$ids[$this->original]['id']);
    }

    public function testRefundArrivesBeforeItsRenewal(): void
    {
        $paid = ['transaction_id' => '3333', 'purchase_date_ms' => '1701000000000'] + $this->row;
        unset($paid['cancellation_date_ms']);
        $this->provider->receipt['latest_receipt_info'] = [$paid];
        $this->assertTrue($this->provider->renew($paid));
        $orders = $this->orders();

        $refund = ['transaction_id' => '4444', 'purchase_date_ms' => '1702000000000',
            'cancellation_date_ms' => '1702010000000'] + $this->row;
        $this->provider->receipt['latest_receipt_info'] = [$refund, $paid];
        $this->assertTrue($this->provider->cancel([$refund]));
        $this->assertTrue($this->provider->cancel([$refund]));
        $this->assertFalse($this->provider->renew($refund));
        $this->assertSame([], $this->module->revoked);
        $this->assertSame(['refund'], $this->module->cancelled);
        $this->assertFalse($this->module->_oDb->isSubscriptionByPending($this->id));
        $this->assertSame($orders, $this->orders());
    }

    public function testSupersededRefundMustBelongToThisSellerAndProvider(): void
    {
        $renewal = ['transaction_id' => '2222', 'purchase_date_ms' => '1701000000000'] + $this->row;
        unset($renewal['cancellation_date_ms']);
        $other = ['original_transaction_id' => '1234', 'transaction_id' => '1234', 'product_id' => 'other'] + $this->row;
        $this->provider->receipt['latest_receipt_info'] = [$other, $renewal, $this->row];

        $db = $this->module->_oDb;
        $db->updateOrderPending($this->id, ['seller_id' => 16]);
        $this->assertFalse($this->provider->cancel([$this->row]));
        $this->assertFalse($this->provider->cancel([$other, $this->row]));
        $db->updateOrderPending($this->id, ['seller_id' => 15, 'provider' => 'other']);
        $this->assertFalse($this->provider->cancel([$this->row, $other]));

        $db->updateOrderPending($this->id, ['provider' => 'apple_in_app']);
        $this->assertTrue($this->provider->cancel([$this->row]));
        $this->assertSame([], $this->module->revoked);
        $this->assertSame([], $this->module->cancelled);
        $this->assertTrue($db->isSubscriptionByPending($this->id));
    }

    public function testUnrelatedRefundDoesNotMaskLocalOrderOrFailure(): void
    {
        $other = ['original_transaction_id' => '1234', 'transaction_id' => '1234', 'product_id' => 'other'] + $this->row;
        $rows = [$other, $this->row];
        $this->provider->receipt['latest_receipt_info'] = $rows;
        $this->assertFalse($this->provider->cancel([$other]));
        $this->module->failCancel = true;
        $this->assertFalse($this->provider->cancel($rows));
        $this->assertCount(1, $this->module->revoked);
        $this->module->failCancel = false;
        $this->assertTrue($this->provider->cancel($rows));
        $this->assertTrue($this->provider->cancel(array_reverse($rows)));
        $this->assertSame(['refund'], $this->module->cancelled);
        $this->assertCount(1, $this->module->revoked);
    }

    public function testLegacyOrderWithTwoPaymentsDoesNotGuessTheLicense(): void
    {
        $this->module->registerPayment($this->id);
        $this->assertTrue($this->provider->cancel([$this->row]));
        $this->assertSame([], $this->module->revoked);
        $this->assertSame(['refund'], $this->module->cancelled);
        $this->assertCount(2, $this->orders());
    }
}

class AppleCancellationFixtureDb
{
    public static function removeSubscriptions($id): void
    {
        $db = BxDolDb::getInstance();
        $db->query('DELETE FROM `bx_payment_subscriptions` WHERE `pending_id` = :id', ['id' => $id]);
        $db->query('DELETE FROM `bx_payment_subscriptions_deleted` WHERE `pending_id` = :id', ['id' => $id]);
    }
}
