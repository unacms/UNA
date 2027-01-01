<?php

class StripeRenewalFixtureQuery
{
    public static function remove($iPending)
    {
        BxDolDb::getInstance()->query("DELETE FROM `bx_payment_subscriptions` WHERE `pending_id` = :id", ['id' => $iPending]);
    }
}

/** Real local orders and Stripe SDK objects, with both provider reads simulated. */
class StripeRenewalUpdateTest extends BxDolIntegrationTestCase
{
    private $oDb;
    private $oProvider;
    private $iPending;
    private $sSubscription;
    private $sCustomer;

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_payment'))
            $this->markTestSkipped('bx_payment is not installed.');

        $oModule = BxDolModule::getInstance('bx_payment');
        $this->oDb = $oModule->_oDb;
        bx_import('ProviderStripeV3', 'bx_payment');
        $this->oProvider = new class($oModule) extends BxPaymentProviderStripeV3 {
            public $event;
            public $subscription;
            public $reads = 0;

            public function __construct($oModule)
            {
                $this->_oModule = $oModule;
                $this->_iMode = STRP_MODE_TEST;
                $this->_sName = 'stripe_v3';
                $this->_iVendor = 123;
                $this->_aSbsStatuses = ['active' => BX_PAYMENT_SBS_STATUS_ACTIVE, 'trialing' => BX_PAYMENT_SBS_STATUS_TRIAL];
            }

            public function dispatch($sType = 'customer.subscription.updated')
            {
                return $this->_dispatchEvent(['id' => 'evt_test694', 'type' => $sType]);
            }

            protected function _retrieveEvent($sId) { return $this->event; }
            protected function _retrieveSubscription($sCustomerId, $sSubscriptionId)
            {
                ++$this->reads;
                return $this->subscription;
            }
            protected function log($mixedContents, $sTitle = '', $iLevel = BX_LOG_DEBUG) {}
        };

        $this->sSubscription = 'sub_' . bin2hex(random_bytes(8));
        $this->sCustomer = 'cus_' . bin2hex(random_bytes(8));
        $this->iPending = $this->oDb->insertOrderPending(456, BX_PAYMENT_TYPE_RECURRING, 'stripe_v3', [
            'vendor_id' => 123, 'vendor_currency_code' => 'USD', 'items_price' => 20, 'items' => [],
        ]);
        $this->assertGreaterThan(0, $this->iPending);
        $this->oDb->updateOrderPending($this->iPending, ['order' => $this->sSubscription, 'processed' => 1]);
        $this->assertTrue($this->oDb->insertSubscription([
            'pending_id' => $this->iPending, 'customer_id' => $this->sCustomer, 'subscription_id' => $this->sSubscription,
            'date_next' => time() + 86400, 'status' => BX_PAYMENT_SBS_STATUS_ACTIVE, 'period_unit' => 'month'
        ]));

        $aData = ['id' => $this->sSubscription, 'object' => 'subscription', 'customer' => $this->sCustomer,
            'cancel_at_period_end' => true, 'status' => 'active'];
        $this->oProvider->event = \Stripe\Event::constructFrom([
            'id' => 'evt_test694', 'type' => 'customer.subscription.updated', 'livemode' => false,
            'data' => ['object' => $aData, 'previous_attributes' => ['cancel_at_period_end' => false]],
        ]);
        $this->oProvider->subscription = \Stripe\Subscription::constructFrom($aData);
    }

    protected function tearDown(): void
    {
        if ($this->iPending) {
            StripeRenewalFixtureQuery::remove($this->iPending);
            $this->oDb->deleteOrderPending($this->iPending);
        }
        parent::tearDown();
    }

    private function current()
    {
        return $this->oDb->getSubscription(['type' => 'pending_id', 'pending_id' => $this->iPending]);
    }

    public function testDuplicateAndDelayedEventsFollowTheCurrentRenewalSetting(): void
    {
        $aInitial = $this->current();
        $this->assertSame(200, $this->oProvider->dispatch());
        $this->assertSame(200, $this->oProvider->dispatch());
        $this->assertSame(array_replace($aInitial, ['status' => BX_PAYMENT_SBS_STATUS_CANCELED]), $this->current());

        // The old event arrives after the customer resumed renewal.
        $this->oProvider->subscription->cancel_at_period_end = false;
        $this->assertSame(200, $this->oProvider->dispatch());
        $this->assertSame($aInitial, $this->current());
    }

    public function testUnpaidUpdateCanAlsoCarryARenewalChange(): void
    {
        $aInitial = $this->current();
        $this->oProvider->subscription->created = time() - 86400;
        $this->oProvider->event->data->object->status = 'unpaid';
        $this->oProvider->subscription->status = 'unpaid';
        $this->assertSame(200, $this->oProvider->dispatch());
        $this->assertSame($aInitial, $this->current());

        // Replayed after recovery. The scheduled stop still applies, without granting time.
        $this->oProvider->subscription->status = 'active';
        $this->assertSame(200, $this->oProvider->dispatch());
        $this->assertSame(200, $this->oProvider->dispatch());
        $this->assertSame(array_replace($aInitial, ['status' => BX_PAYMENT_SBS_STATUS_CANCELED]), $this->current());
    }

    public function testResumptionClearsOnlyThePreviousCancellationReason(): void
    {
        $aMeta = ['invoice' => ['key' => 'keep'], 'reason' => 'level_change'];
        $this->oDb->updateOrderPending($this->iPending, ['data' => serialize($aMeta)]);
        $this->assertSame(200, $this->oProvider->dispatch());
        $aArgs = ['type' => 'id', 'id' => $this->iPending];
        $aStopped = $this->oDb->getOrderPending($aArgs);
        $this->assertSame(serialize($aMeta), $aStopped['data']);

        $this->oProvider->subscription->cancel_at_period_end = false;
        $this->assertSame(200, $this->oProvider->dispatch());
        $this->assertSame(BX_PAYMENT_SBS_STATUS_ACTIVE, $this->current()['status']);
        unset($aMeta['reason']);
        $this->assertSame(serialize($aMeta), $this->oDb->getOrderPending($aArgs)['data']);
    }

    public function testConcurrentOrderChangeStopsBothWrites(): void
    {
        $this->oDb->updateOrderPendingData($this->iPending, ['reason' => 'gone']);
        $this->assertSame(200, $this->oProvider->dispatch());
        $aLocal = $this->oDb->getRenewalSubscription(123, 'stripe_v3', $this->sCustomer, $this->sSubscription);
        $this->oDb->updateOrderPendingData($this->iPending, ['note' => 'newer']);
        $aArgs = ['type' => 'id', 'id' => $this->iPending];
        $aNewer = $this->oDb->getOrderPending($aArgs);
        $this->assertFalse($this->oDb->updateRenewalStatus($aLocal, BX_PAYMENT_SBS_STATUS_ACTIVE));
        $this->assertSame(BX_PAYMENT_SBS_STATUS_CANCELED, $this->current()['status']);
        $this->assertSame($aNewer, $this->oDb->getOrderPending($aArgs));
    }

    public function testUnrelatedEditsAndWrongOrdersDoNotTouchAPlan(): void
    {
        $aInitial = $this->current();
        foreach (['seller_id' => 124, 'provider' => 'other', 'type' => 'single', 'order' => 'sub_other'] as $sField => $mixedValue) {
            $aOrder = $this->oDb->getOrderPending(['type' => 'id', 'id' => $this->iPending]);
            $this->oDb->updateOrderPending($this->iPending, [$sField => $mixedValue]);
            $this->assertSame(200, $this->oProvider->dispatch());
            $this->oDb->updateOrderPending($this->iPending, [$sField => $aOrder[$sField]]);
        }
        $this->oProvider->event->data->previous_attributes = ['metadata' => ['key' => 'before']];
        $this->assertSame(200, $this->oProvider->dispatch());
        $this->assertSame(0, $this->oProvider->reads);
        $this->assertSame($aInitial, $this->current());
    }

    public function testRemoteReadFailureOrWrongEventCannotChangeAccess(): void
    {
        $aInitial = $this->current();
        $this->assertSame(403, $this->oProvider->dispatch('customer.subscription.deleted'));
        $this->oProvider->subscription->customer = 'cus_other';
        $this->assertSame(403, $this->oProvider->dispatch());
        $this->oProvider->subscription = false;
        $this->assertSame(403, $this->oProvider->dispatch());
        $this->oProvider->event->livemode = true;
        $this->assertSame(403, $this->oProvider->dispatch());
        $this->assertSame($aInitial, $this->current());
    }

    public function testAResumedTrialRemainsATrial(): void
    {
        $this->oDb->updateSubscription(['status' => BX_PAYMENT_SBS_STATUS_TRIAL], ['pending_id' => $this->iPending]);
        $this->oProvider->subscription->status = 'trialing';
        $aTrial = $this->current();
        $this->assertSame(200, $this->oProvider->dispatch());
        $this->assertSame(BX_PAYMENT_SBS_STATUS_CANCELED, $this->current()['status']);

        $this->oProvider->subscription->cancel_at_period_end = false;
        $this->oProvider->event->data->previous_attributes->cancel_at_period_end = true;
        $this->assertSame(200, $this->oProvider->dispatch());
        $this->assertSame($aTrial, $this->current());
    }

    public function testAStopWithADifferentDateOrEndedSubscriptionDoesNotResume(): void
    {
        $this->oDb->updateSubscription(['status' => BX_PAYMENT_SBS_STATUS_CANCELED], ['pending_id' => $this->iPending]);
        $aInitial = $this->current();
        $this->oProvider->subscription->cancel_at_period_end = false;
        $this->oProvider->subscription->cancel_at = time() + 3600;
        $this->assertSame(200, $this->oProvider->dispatch());
        $this->assertSame($aInitial, $this->current());

        $this->oProvider->subscription->cancel_at = null;
        foreach (['past_due', 'unpaid', 'canceled', 'paused'] as $sStatus) {
            $this->oProvider->subscription->status = $sStatus;
            $this->assertSame(200, $this->oProvider->dispatch());
            $this->assertSame($aInitial, $this->current());
        }
    }

    public function testAnUnpaidOrderCannotBeReactivated(): void
    {
        $this->oDb->updateSubscription(['status' => BX_PAYMENT_SBS_STATUS_UNPAID], ['pending_id' => $this->iPending]);
        $this->oProvider->subscription->cancel_at_period_end = false;
        $this->assertSame(200, $this->oProvider->dispatch());
        $this->assertSame(BX_PAYMENT_SBS_STATUS_UNPAID, $this->current()['status']);
        $this->assertSame(0, $this->oProvider->reads);
    }
}
