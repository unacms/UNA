<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class MarketSubscriptionRefundTest extends BxDolIntegrationTestCase
{
    private $market;
    private $payment;
    private $product;
    private $order;
    private $pending = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $query = BxDolModuleQuery::getInstance();
        if (!$query->isEnabledByName('bx_market') || !$query->isEnabledByName('bx_payment'))
            $this->markTestSkipped('Market and Payment must be installed.');

        $this->market = BxDolModule::getInstance('bx_market');
        $this->payment = BxDolModule::getInstance('bx_payment');
        $this->product = random_int(1000000000, 2000000000);
        $this->order = bin2hex(random_bytes(10));
    }

    protected function tearDown(): void
    {
        if ($this->pending) {
            $this->payment->_oDb->query('DELETE FROM bx_payment_transactions WHERE pending_id = :id', ['id' => $this->pending]);
            $this->payment->_oDb->deleteOrderPending($this->pending);
        }
        if ($this->product) {
            foreach (['bx_market_licenses', 'bx_market_licenses_deleted'] as $table)
                $this->market->_oDb->query("DELETE FROM $table WHERE product_id IN (:product, :changed) AND `order` IN (:original, :other)", [
                    'product' => $this->product, 'changed' => $this->product + 1, 'original' => $this->order, 'other' => $this->order . 'b'
                ]);
        }
        parent::tearDown();
    }

    private function issueLicenses(): void
    {
        $db = $this->market->_oDb;
        $this->assertTrue($db->registerLicense(10, $this->product, 3, $this->order, 'original', 'recurring', 'month'));
        $this->assertTrue($db->prolongLicense(10, $this->product, 3, $this->order, 'renewal', 'recurring', 'month'));
        $this->assertSame(3, (int)$db->getOne('SELECT COUNT(DISTINCT license) FROM bx_market_licenses WHERE `order` = :ref', ['ref' => $this->order]));
    }

    private function remaining(): int
    {
        return (int)$this->market->_oDb->getOne('SELECT COUNT(*) FROM bx_market_licenses WHERE product_id IN (:product, :changed) AND `order` IN (:original, :other)', [
            'product' => $this->product, 'changed' => $this->product + 1, 'original' => $this->order, 'other' => $this->order . 'b'
        ]);
    }

    public function testFullRefundArchivesAllUnitsAndPreservesOtherPurchases(): void
    {
        $this->issueLicenses();
        $db = $this->market->_oDb;
        $this->assertTrue($db->registerLicense(11, $this->product, 1, $this->order, 'other-buyer', 'recurring', 'month'));
        $this->assertTrue($db->registerLicense(10, $this->product, 1, $this->order . 'b', 'other-order', 'recurring', 'month'));
        $this->assertTrue($db->registerLicense(10, $this->product, 1, $this->order, 'one-time', 'single'));

        $this->refundOrder($this->product);
        $this->assertSame(3, $this->remaining());
        $this->assertSame(3, (int)$db->getOne("SELECT COUNT(*) FROM bx_market_licenses_deleted WHERE `order` = :ref AND profile_id = 10 AND type = 'recurring' AND reason = 'refund'", ['ref' => $this->order]));
    }

    public function testOneTimeRefundArchivesAllUnitsOnlyForThePurchasedProduct(): void
    {
        $db = $this->market->_oDb;
        $this->assertTrue($db->registerLicense(10, $this->product, 3, $this->order, 'original', 'single'));
        $this->assertTrue($db->registerLicense(10, $this->product + 1, 3, $this->order, 'second', 'single'));
        $this->assertTrue($db->registerLicense(10, $this->product, 1, $this->order, 'plan', 'recurring', 'month'));
        $this->assertTrue($db->registerLicense(11, $this->product, 1, $this->order, 'buyer', 'single'));

        $this->refundOrder();
        $this->assertSame(5, $this->remaining());
        $this->assertSame(3, (int)$db->getOne("SELECT COUNT(*) FROM bx_market_licenses_deleted WHERE `order` = :ref
            AND product_id = :item AND profile_id = 10 AND type = 'single' AND reason = 'refund'",
            ['ref' => $this->order, 'item' => $this->product]));
    }

    public function testOneTimeRefundCannotFollowAnotherProductKeyOrAcceptTheWrongCount(): void
    {
        $db = $this->market->_oDb;
        $this->assertTrue($db->registerLicense(10, $this->product, 3, $this->order, 'original', 'single'));
        $this->assertTrue($db->registerLicense(10, $this->product + 1, 3, $this->order, 'second', 'single'));
        $this->assertFalse($this->market->serviceUnregisterCartItem(10, 12, $this->product, 3, $this->order, 'second'));
        $this->assertFalse($this->market->serviceUnregisterCartItem(10, 12, $this->product, 2, $this->order, 'original'));
        $this->assertSame(6, $this->remaining());
    }

    public function testOneTimeRetryRequiresACompleteMatchingArchive(): void
    {
        $db = $this->market->_oDb;
        $args = [10, 12, $this->product, 3, $this->order, 'original'];
        $this->assertFalse($this->market->serviceUnregisterCartItem(...$args));
        $this->assertTrue($db->registerLicense(10, $this->product, 3, $this->order, 'original', 'single'));
        $this->assertTrue($this->market->serviceUnregisterCartItem(...$args));
        $this->assertTrue($this->market->serviceUnregisterCartItem(...$args));
        $this->assertSame(0, $this->remaining());
        $args[5] = 'unrelated';
        $this->assertFalse($this->market->serviceUnregisterCartItem(...$args));
    }

    private function refundOrder(?int $renewalProduct = null): void
    {
        $paymentDb = $this->payment->_oDb;
        $paymentDb->query("INSERT INTO bx_payment_transactions_pending SET client_id = 10, seller_id = 12, type = :type, `order` = :ref, processed = 1", ['ref' => $this->order, 'type' => $renewalProduct ? 'recurring' : 'single']);
        $this->pending = (int)$paymentDb->lastId();
        $this->assertGreaterThan(0, $this->pending);
        foreach (($renewalProduct ? ['original', 'renewal'] : ['original']) as $key)
            $this->assertSame(1, $paymentDb->insertOrderProcessed([
                'client_id' => 10, 'seller_id' => 12, 'module_id' => $this->market->_oConfig->getId(),
                'item_id' => $key === 'original' ? $this->product : $renewalProduct,
                'item_count' => 3, 'pending_id' => $this->pending, 'license' => $key
            ]));

        $this->assertTrue($this->payment->refundPayment($this->pending));
    }

    public function testRefundAfterManualRemovalOfTheOriginalKey(): void
    {
        $this->issueLicenses();
        $db = $this->market->_oDb;
        $where = ['ref' => $this->order];
        $id = $db->getOne("SELECT id FROM bx_market_licenses WHERE `order` = :ref AND license = 'original'", $where);
        $this->assertTrue($db->unregisterLicenseById($id, 'manual'));
        $this->assertSame(2, $this->remaining());
        $this->refundOrder($this->product);
        $this->assertSame(0, $this->remaining());
        $this->assertSame('manual', $db->getOne('SELECT reason FROM bx_market_licenses_deleted WHERE id = :id', ['id' => $id]));
    }

    public function testRefundAfterMovingLicensesToAnotherPlan(): void
    {
        $this->issueLicenses();
        $db = $this->market->_oDb;
        $newProduct = $this->product + 1;
        $db->updateLicense(['product_id' => $newProduct], ['profile_id' => 10, 'product_id' => $this->product, 'order' => $this->order]);
        $this->assertSame(3, $this->remaining());
        $this->refundOrder($newProduct);
        $this->assertSame(0, $this->remaining());
    }

    public function testMismatchedQuantityOrKeyCannotRevokeExistingLicenses(): void
    {
        $this->issueLicenses();
        $this->assertFalse($this->market->serviceUnregisterSubscriptionItem(10, 12, $this->product, 2, $this->order, 'original'));
        $this->assertFalse($this->market->serviceUnregisterSubscriptionItem(10, 12, $this->product, 3, $this->order, 'unrelated'));
        $this->assertSame(3, $this->remaining());
    }

    public function testInterruptedArchiveOnlyRemovesRowsAfterAllKeysMatch(): void
    {
        $this->issueLicenses();
        $db = $this->market->_oDb;
        $params = ['ref' => $this->order];
        $this->assertSame(1, $db->query("INSERT INTO bx_market_licenses_deleted
            SELECT *, 'refund', UNIX_TIMESTAMP() FROM bx_market_licenses WHERE `order` = :ref AND license = 'original'", $params));
        $db->query("UPDATE bx_market_licenses_deleted SET license = 'conflict' WHERE `order` = :ref", $params);
        $this->assertFalse($this->market->serviceUnregisterSubscriptionItem(10, 12, $this->product, 3, $this->order, 'original'));
        $this->assertSame(3, $this->remaining());
        $db->query("UPDATE bx_market_licenses_deleted SET license = 'original' WHERE `order` = :ref AND license = 'conflict'", $params);
        $this->assertTrue($this->market->serviceUnregisterSubscriptionItem(10, 12, $this->product, 3, $this->order, 'original'));
        $this->assertSame(0, $this->remaining());
    }

    public function testExplicitLicenseRemovalStillTargetsOneKey(): void
    {
        $this->issueLicenses();
        $this->assertTrue($this->market->serviceUnregisterLicense(10, $this->product, $this->order, 'original', 'recurring'));
        $this->assertSame(2, $this->remaining());
    }
}
