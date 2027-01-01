<?php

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

            public function sync($license, $data)
            {
                $this->reconcileLicense($license, ['client_id' => $license['profile_id'], 'provider' => 'stripe_v3', 'data' => $data]);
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
