<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class MarketUnpaidLicenseTest extends BxDolIntegrationTestCase
{
    private $db;
    private $buyer;
    private $order;
    private $product;
    private $reserve;
    private $market;
    private $cron;

    protected function setUp(): void
    {
        parent::setUp();
        $modules = BxDolModuleQuery::getInstance();
        if (!$modules->isEnabledByName('bx_market') || !$modules->isEnabledByName('bx_payment'))
            $this->markTestSkipped('Market and Payment are required.');

        $this->bxLoginAsUser();
        $this->buyer = (int)bx_get_logged_profile_id();
        $this->order = bin2hex(random_bytes(12));
        $this->product = random_int(100000000, 999999999);
        $market = BxDolModule::getInstance('bx_market');
        $this->db = $market->_oDb;
        $this->reserve = getParam('bx_market_recurring_reserve');
        setParam('bx_market_recurring_reserve', '7');

        $this->market = $this->getMockBuilder(get_class($market))->disableOriginalConstructor()
            ->onlyMethods(['sendUnpaidNotice'])->getMock();
        $this->market->_aModule = $market->_aModule;
        bx_import('CronPruning', $market->_aModule);
        $this->cron = new class($this->market) extends BxMarketCronPruning {
            public function __construct($market)
            {
                $this->_oModule = $market;
            }

            public function sync($license, $data, $provider = 'stripe_v3', $remote = true)
            {
                $this->reconcileLicense($license, ['client_id' => $license['profile_id'], 'provider' => $provider, 'remote_lookup' => $remote, 'data' => $data]);
            }
        };
        $this->assertTrue($this->db->registerLicense($this->buyer, $this->product, 2, $this->order, 'test', 'recurring', 'month'));
    }

    protected function tearDown(): void
    {
        if ($this->db) {
            foreach (['bx_market_licenses', 'bx_market_licenses_deleted'] as $table)
                $this->db->query("DELETE FROM `$table` WHERE `order` = :order", ['order' => $this->order]);
            setParam('bx_market_recurring_reserve', $this->reserve);
        }
        parent::tearDown();
    }

    private function licenses(): array
    {
        return $this->db->getLicense(['type' => 'order', 'order' => $this->order]);
    }

    private function due($end): void
    {
        $this->db->updateLicense(['paid_until' => $end, 'expired' => $end + 7 * 86400], ['order' => $this->order]);
    }

    public function testSuspendOnceAndRestoreBothUnitsOnRenewal(): void
    {
        $this->market->expects($this->once())->method('sendUnpaidNotice');
        $first = $this->licenses()[0];
        $this->assertSame(7 * 86400, $first['expired'] - $first['paid_until']);
        $end = time() - 86400;
        $this->due($end);
        $this->assertTrue($this->db->hasLicense($this->buyer, $this->product));
        foreach ($this->licenses() as $row)
            $this->cron->sync($row, ['status' => 'unpaid', 'payment_unpaid' => true, 'cperiod_end' => time() + 25 * 86400]);
        $this->assertSame($end + 7 * 86400, $this->db->getUnpaidDeadline($this->buyer));
        $this->assertFalse($this->db->hasLicense($this->buyer, $this->product));
        $informer = new class {
            public array $notices = [];
            public function add($id, $text, $type, $params)
            {
                $this->notices[$id] = $params;
            }
        };
        bx_alert('system', 'informer_permament_messages', 0, false, ['informer' => $informer]);
        $this->assertNotEmpty($informer->notices['bx-market-unpaid']['action_url']);
        $this->assertTrue($this->db->hasLicenseByOrder($this->buyer, $this->product, $this->order));
        foreach ($this->licenses() as $row) {
            $this->assertGreaterThan(0, $row['unpaid']);
            $this->assertEmpty($this->db->getLicense(['type' => 'license', 'license' => $row['license']]));
        }
        $this->assertTrue($this->db->prolongLicense($this->buyer, $this->product, 2, $this->order, 'test', 'recurring', 'month'));
        $this->assertTrue($this->db->hasLicense($this->buyer, $this->product));
        $this->assertSame(0, $this->db->getUnpaidDeadline($this->buyer));
        $this->assertFalse($this->db->suspendLicenses($this->buyer, $this->order, $end));
    }

    public function testRetriesAndUnavailableProvidersDoNotSuspendOrMoveTheDeadline(): void
    {
        $this->market->expects($this->never())->method('sendUnpaidNotice');
        $this->due(time() - 10);
        $rows = $this->licenses();
        foreach ([[], ['status' => 'unknown'], ['status' => 'unpaid', 'payment_unpaid' => false],
                  ['status' => 'active', 'payment_unpaid' => null, 'cperiod_end' => time() + 2000000]] as $data)
            $this->cron->sync($rows[0], $data);
        $this->assertSame($rows, $this->licenses());
        $this->assertTrue($this->db->hasLicense($this->buyer, $this->product));
    }

    public function testLateExpirySnapshotCannotDeleteRecoveredLicense(): void
    {
        $this->market->expects($this->never())->method('sendUnpaidNotice');
        $this->due(time() - 8 * 86400);
        $row = $this->licenses()[0];
        $end = time() + 20 * 86400;
        $this->cron->sync($row, ['status' => 'active', 'cperiod_end' => $end]);
        $this->assertFalse($this->db->processExpiredLicense($row));
        $this->assertCount(2, $this->licenses());
        $new = $this->db->getLicense(['type' => 'id', 'id' => $row['id']]);
        $this->assertSame($end + 7 * 86400, (int)$new['expired']);
    }

    public function testOnlyConfirmedProviderFailuresCountAsUnpaid(): void
    {
        $this->market->expects($this->never())->method('sendUnpaidNotice');
        bx_import('ProviderStripeBasic', 'bx_payment');
        $stripe = new class extends BxPaymentProviderStripeBasic {
            public $status;
            public function __construct()
            {
                $this->_aSbsStatuses = ['unpaid' => 'unpaid', 'past_due' => 'unpaid'];
            }

            protected function _retrieveSubscription($sCustomerId, $sSubscriptionId)
            {
                return $this;
            }

            public function jsonSerialize(): array
            {
                return ['created' => time(), 'status' => $this->status];
            }
        };
        foreach (['past_due', 'unpaid'] as $status) {
            $stripe->status = $status;
            $this->assertSame($status === 'unpaid', $stripe->getSubscription(1, 'c', 's')['payment_unpaid']);
        }

        bx_import('ProviderChargebee', 'bx_payment');
        $chargebee = new class extends BxPaymentProviderChargebee {
            public $status = 'payment_due';
            public function __construct() {}
            public function confirmed()
            {
                return $this->hasUnpaidInvoice('s');
            }

            protected function getUnpaidInvoices($sSubscriptionId)
            {
                if (!$this->status)
                    throw new RuntimeException();
                return [$this];
            }

            public function invoice()
            {
                return (object)['status' => $this->status, 'amountDue' => 5, 'subscriptionId' => 's'];
            }
        };
        $this->assertNull($chargebee->confirmed());
        $chargebee->status = 'not_paid';
        $this->assertTrue($chargebee->confirmed());
        $chargebee->status = '';
        $this->assertNull($chargebee->confirmed());
    }

    public function testSubscriptionServiceDistinguishesLocalCreditsFromAFailedLookup(): void
    {
        $this->market->expects($this->never())->method('sendUnpaidNotice');
        bx_import('ProviderCredits', 'bx_payment');
        bx_import('Subscriptions', 'bx_payment');
        $local = new class extends BxPaymentProviderCredits {
            public function __construct() {}
        };
        $remote = new class extends BxPaymentProviderCredits {
            public function __construct() {}
            public function getSubscription($iPendingId, $sCustomerId, $sSubscriptionId)
            {
                return [];
            }
        };
        $service = new class extends BxPaymentSubscriptions {
            public function __construct() {}
            public function lookup($provider)
            {
                $this->_oModule = new class($provider) {
                    public $_oDb;
                    public function __construct(private $provider) { $this->_oDb = $this; }
                    public function getObjectProvider($name, $seller) { return $this->provider; }
                    public function getSubscription($conditions)
                    {
                        return [['provider' => 'credits', 'seller_id' => 1, 'pending_id' => 1, 'customer_id' => 'c', 'subscription_id' => 's']];
                    }
                };
                return $this->serviceGetSubscriptionsInfo(['subscription_id' => 's'], true)[0]['remote_lookup'];
            }
        };
        $this->assertFalse($service->lookup($local));
        $this->assertTrue($service->lookup($remote));
    }

    public function testVerifiedEventsCheckCurrentPaymentAndIgnoreDuplicateDeliveries(): void
    {
        $this->market->expects($this->never())->method('sendUnpaidNotice');
        $end = time() - 8 * 86400;
        $this->due($end);
        $store = new class($this->buyer, $this->order) {
            public $_oDb;
            public $seller = 9;
            public $provider = 'stripe_v3';
            public $notifications = 0;
            public function __construct(private $buyer, private $order) { $this->_oDb = $this; }
            public function getOrderPending($params)
            {
                return ['id' => 73, 'order' => $this->order, 'type' => BX_PAYMENT_TYPE_RECURRING,
                    'seller_id' => $this->seller, 'client_id' => $this->buyer, 'provider' => $this->provider];
            }
            public function getSubscription($params)
            {
                return ['subscription_id' => $this->order, 'customer_id' => 'c', 'date_next' => time() + 86400];
            }
            public function alert($action, $id, $buyer, $data)
            {
                ++$this->notifications;
                bx_alert('system', $action, $id, $buyer, $data);
            }
        };
        bx_import('ProviderStripeBasic', 'bx_payment');
        $stripe = new class($store) extends BxPaymentProviderStripeBasic {
            public $event;
            public $current = [];
            public function __construct($store)
            {
                $this->_oModule = $store;
                $this->_iVendor = 9;
                $this->_sName = 'stripe_v3';
                $this->_iMode = STRP_MODE_TEST;
            }
            protected function _retrieveEvent($sId) { return $this->event; }
            public function getSubscription($iPendingId, $sCustomerId, $sSubscriptionId) { return $this->current; }
            protected function log($mixedContents, $sTitle = '', $iLevel = BX_LOG_DEBUG) {}
            public function deliver($status)
            {
                return $this->_dispatchEvent(['type' => 'customer.subscription.updated', 'id' => 'evt_test',
                    'data' => ['object' => ['status' => $status]]]) === 200;
            }
        };
        $this->assertFalse($stripe->deliver('unpaid'));
        $stripe->event = (object)['id' => 'evt_test', 'type' => 'customer.subscription.updated', 'livemode' => false,
            'data' => (object)['object' => (object)['object' => 'subscription', 'customer' => 'c', 'status' => 'past_due', 'id' => $this->order]]];
        $this->assertTrue($stripe->deliver('unpaid'));
        $stripe->event->data->object->status = 'unpaid';
        $this->assertFalse($stripe->deliver('unpaid'));
        $stripe->current = ['payment_unpaid' => false];
        $this->assertTrue($stripe->deliver('unpaid'));
        $stripe->current = ['payment_unpaid' => true];
        $stripe->event->data->object->customer = 'other';
        $this->assertTrue($stripe->deliver('unpaid'));
        $stripe->event->data->object->customer = 'c';
        $stripe->event->livemode = true;
        $this->assertFalse($stripe->deliver('unpaid'));
        $stripe->event->livemode = false;
        $store->seller = 8;
        $this->assertTrue($stripe->deliver('unpaid'));
        $this->assertSame(0, $store->notifications);
        $store->seller = 9;
        $this->assertTrue($stripe->deliver('unpaid'));
        $this->assertSame(1, $store->notifications);
        $suspended = $this->licenses();
        foreach ($suspended as $row) {
            $this->assertGreaterThan(0, (int)$row['unpaid']);
            $this->assertSame($end + 7 * 86400, (int)$row['expired']);
        }
        $stripe->deliver('unpaid');
        $this->assertEquals($suspended, $this->licenses());

        bx_import('ProviderChargebee', 'bx_payment');
        $store->provider = 'chargebee_v3';
        $chargebee = new class($store) extends BxPaymentProviderChargebee {
            public $verified;
            public function __construct($store)
            {
                $this->_oModule = $store;
                $this->_iVendor = 9;
                $this->_sName = $store->provider;
            }
            protected function retrieveInvoiceEvent($sId) { return $this->verified; }
            public function getSubscription($iPendingId, $sCustomerId, $sSubscriptionId) { return ['payment_unpaid' => true]; }
            public function deliver()
            {
                return $this->checkInvoiceUpdate(['id' => 'ev_1', 'content' => ['invoice' => ['status' => 'not_paid']]]);
            }
        };
        $this->db->updateLicense(['unpaid' => 0], ['order' => $this->order]);
        $chargebee->verified = ['event_type' => 'invoice_updated', 'content' => ['invoice' => ['status' => 'not_paid']]];
        $this->assertTrue($chargebee->deliver());
        $this->assertSame(0, (int)$this->licenses()[0]['unpaid']);
        $chargebee->verified['content']['invoice']['subscription_id'] = $this->order;
        $this->assertTrue($chargebee->deliver());
        $this->assertGreaterThan(0, (int)$this->licenses()[0]['unpaid']);
        $this->due(time() + 86400);
        $this->db->updateLicense(['unpaid' => 0], ['order' => $this->order]);
        $this->assertTrue($chargebee->deliver());
        $this->assertSame(0, (int)$this->licenses()[0]['unpaid']);
    }

    public function testLocalCreditsAndConfirmedCancellationCanExpire(): void
    {
        $this->market->expects($this->never())->method('sendUnpaidNotice');
        $end = time() - 8 * 86400;
        $this->due($end);
        $rows = $this->licenses();
        $this->db->updateLicense(['unpaid' => $end], ['id' => $rows[0]['id']]);
        $rows = $this->licenses();
        foreach ($rows as $row) {
            if ($row['unpaid'])
                $this->cron->sync($row, [], 'credits', false);
            else
                $this->cron->sync($row, ['status' => 'canceled', 'payment_unpaid' => null], 'chargebee_v3');
        }
        $this->assertCount(0, $this->licenses());
    }

    public function testLoweringReserveDoesNotPostponeChecksAndRecoveryKeepsPaidTime(): void
    {
        $this->market->expects($this->never())->method('sendUnpaidNotice');
        $this->due(time() - 10);
        setParam('bx_market_recurring_reserve', '1');
        $rows = $this->licenses();
        $due = $this->db->getDueLicenses(min(array_column($rows, 'id')) - 1);
        $this->assertContains($rows[0]['id'], array_column($due, 'id'));
        $end = time() + 86400;
        $this->db->updateLicense(['paid_until' => $end, 'unpaid' => time()], ['order' => $this->order]);
        foreach ($this->licenses() as $row)
            $this->cron->sync($row, ['status' => 'active', 'payment_unpaid' => false, 'cperiod_end' => $end - 60]);
        foreach ($this->licenses() as $row) {
            $this->assertSame(0, (int)$row['unpaid']);
            $this->assertSame($end, (int)$row['paid_until']);
        }
    }

    public function testLegacyRenewalCannotUnderflowOrLoseSixDays(): void
    {
        $this->market->expects($this->never())->method('sendUnpaidNotice');
        setParam('bx_market_recurring_reserve', '10');
        $now = time();
        $rows = $this->licenses();
        foreach ([0, $now + 4 * 86400] as $i => $expiry)
            $this->db->updateLicense(['expired' => $expiry, 'paid_until' => 0], ['id' => $rows[$i]['id']]);
        $this->assertTrue($this->db->prolongLicense($this->buyer, $this->product, 2, $this->order, 'test', 'recurring', 'month'));
        foreach ($this->licenses() as $row) {
            $this->assertGreaterThanOrEqual($now + 27 * 86400, (int)$row['paid_until']);
            $this->assertSame(10 * 86400, $row['expired'] - $row['paid_until']);
        }
    }

    public function testCatalogDoesNotAdvertiseSuspendedOrExpiredAccess(): void
    {
        $this->market->expects($this->never())->method('sendUnpaidNotice');
        $this->db->query("INSERT INTO bx_market_products SET author=5, name=:name, title='Test', price_recurring=5, added=UNIX_TIMESTAMP()", ['name' => $this->order]);
        $id = (int)$this->db->lastId();
        try {
            $this->db->updateLicense(['product_id' => $id], ['order' => $this->order]);
            $filters = ['client' => $this->buyer, 'key' => '', 'include_by' => 'id', 'include_values' => [$id]];
            foreach ([[0, time() + 600, true], [time(), time() + 600, false], [0, time() - 600, false]] as [$unpaid, $expiry, $valid]) {
                $this->db->updateLicense(['unpaid' => $unpaid, 'expired' => $expiry], ['order' => $this->order]);
                $latest = $this->db->getContentInfoBy(['type' => 'latest'] + $filters);
                $this->assertCount(1, $latest);
                $this->assertSame($valid, (bool)$latest[0]['purchased_on']);
                $this->assertCount((int)$valid, $this->db->getContentInfoBy(['type' => 'purchased'] + $filters));
            }
        } finally {
            $this->db->query('DELETE FROM bx_market_products WHERE id=:id', ['id' => $id]);
        }
    }

    // MyISAM sites can stop between copying a license to the archive and deleting it.
    private function stageArchive(array $row, string $reason): void
    {
        $this->market->expects($this->never())->method('sendUnpaidNotice');
        $this->assertSame(1, (int)$this->db->query("INSERT INTO `bx_market_licenses_deleted`
            SELECT *, :reason, UNIX_TIMESTAMP() FROM `bx_market_licenses` WHERE `id` = :id",
            ['id' => $row['id'], 'reason' => $reason]));
    }

    public function testInterruptedExpiryCanFinishOnce(): void
    {
        $this->due(time() - 8 * 86400);
        $row = $this->licenses()[0];
        $this->stageArchive($row, 'expire');
        $this->assertTrue($this->db->processExpiredLicense($row));
        $this->assertFalse($this->db->processExpiredLicense($row));
        $this->assertCount(1, $this->licenses());
    }

    public function testRenewalBetweenArchiveAndRemovalCanExpireAtItsNewDeadline(): void
    {
        $this->due(time() - 40 * 86400);
        $row = $this->licenses()[0];
        $this->stageArchive($row, 'expire');
        $this->due(time() + 86400);
        $this->assertFalse($this->db->processExpiredLicense($row));
        $this->assertCount(2, $this->licenses());

        $this->due(time() - 8 * 86400);
        $later = $this->db->getLicense(['type' => 'id', 'id' => $row['id']]);
        $this->assertTrue($this->db->processExpiredLicense($later));
        $this->assertSame((int)$later['expired'], (int)$this->db->getOne(
            "SELECT `expired` FROM `bx_market_licenses_deleted` WHERE `id` = :id", ['id' => $row['id']]));
    }

    public function testExpirySkipsAChangedPaymentStateEvenAtTheSameDeadline(): void
    {
        $this->due(time() - 8 * 86400);
        $row = $this->licenses()[0];
        $this->stageArchive($row, 'expire');
        $this->db->updateLicense(['unpaid' => time()], ['id' => $row['id']]);
        $this->assertFalse($this->db->processExpiredLicense($row));
        $this->assertCount(2, $this->licenses());
    }

    public function testExpiryNeverOverwritesARefund(): void
    {
        $this->due(time() - 8 * 86400);
        $row = $this->licenses()[0];
        $this->stageArchive($row, 'refund');
        $this->assertFalse($this->db->processExpiredLicense($row));
        $this->assertCount(2, $this->licenses());
        $this->assertSame('refund', $this->db->getOne(
            "SELECT `reason` FROM `bx_market_licenses_deleted` WHERE `id` = :id", ['id' => $row['id']]));
    }

    public static function unpaidReserveCases(): array
    {
        return [
            'stock reserve, confirmation on day five' => [10, 5, 2],
            'exact deadline' => [10, 10, 0],
            'late confirmation' => [10, 11, 0],
            'shorter custom reserve' => [7, 5, 2],
            'custom deadline' => [7, 7, 0],
            'longer custom reserve' => [30, 5, 2],
            'no reserve' => [0, 0, 0],
        ];
    }

    #[DataProvider('unpaidReserveCases')]
    public function testConfirmedNonpaymentUsesOnlyTheRemainingReserve(int $days, int $late, int $retained): void
    {
        setParam('bx_market_recurring_reserve', (string)$days);
        $end = time() - $late * 86400;
        $deadline = $end + $days * 86400;
        $this->db->updateLicense(['paid_until' => $end, 'expired' => $deadline], ['order' => $this->order]);
        $rows = $this->licenses();
        $this->assertCount(2, $rows);
        $this->market->expects($this->exactly($retained ? 1 : 0))->method('sendUnpaidNotice')->with($this->buyer, $deadline);

        if ($retained) {
            foreach ($rows as $row)
                $this->cron->sync($row, ['status' => 'past_due', 'payment_unpaid' => false]);
            $this->assertTrue($this->db->hasLicense($this->buyer, $this->product));
        }

        // The provider reports the next billing period. Replaying the same event must not extend access.
        $event = ['status' => 'unpaid', 'payment_unpaid' => true, 'cperiod_end' => time() + 25 * 86400];
        for ($attempt = 0; $attempt < 2; $attempt++) {
            foreach ($rows as $row)
                $this->cron->sync($row, $event);
            $this->assertFalse($this->db->hasLicense($this->buyer, $this->product));
            $licenses = $this->licenses();
            $this->assertCount($retained, $licenses);
            foreach ($licenses as $license) {
                $this->assertGreaterThan(0, $license['unpaid']);
                $this->assertSame($end, (int)$license['paid_until']);
                $this->assertSame($deadline, (int)$license['expired']);
            }
        }
    }

    public function testConfirmedExpiryDoesNotRestartTheReserve(): void
    {
        $this->market->expects($this->never())->method('sendUnpaidNotice');
        $this->due(time() - 8 * 86400);
        $rows = $this->licenses();
        $this->cron->sync($rows[0], []);
        $this->assertCount(2, $this->licenses());
        foreach ($rows as $row)
            $this->cron->sync($row, ['status' => 'unpaid', 'payment_unpaid' => true]);
        $this->assertCount(0, $this->licenses());
        $this->assertSame(2, (int)$this->db->getOne('SELECT COUNT(*) FROM bx_market_licenses_deleted WHERE `order`=:order', ['order' => $this->order]));
    }
}
