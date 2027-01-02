<?php

use PHPUnit\Framework\Attributes\Group;

require_once dirname(__DIR__, 3) . '/account/BxDolAccountMailTestCase.php';

#[Group('integration')]
class MarketSellerNotificationTest extends BxDolAccountMailTestCase
{
    private $db;
    private $payment;
    private $market;
    private int $seller;
    private int $buyer;
    private array $products = [];
    private array $orders = [];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['bx_market', 'bx_payment', 'bx_notifications'] as $name) {
            if (!BxDolModuleQuery::getInstance()->isEnabledByName($name))
                $this->markTestSkipped($name . ' is not installed');
        }

        $this->db = BxDolDb::getInstance();
        $profiles = $this->db->getColumn("SELECT p.id FROM sys_profiles p LEFT JOIN bx_payment_cart c ON p.id = c.client_id
            WHERE p.type <> 'system' AND p.status = 'active' AND c.client_id IS NULL ORDER BY p.id LIMIT 2");
        if (count($profiles) !== 2)
            $this->markTestSkipped('Two active profiles with empty carts are required');

        [$this->seller, $this->buyer] = array_map('intval', $profiles);
        $this->payment = BxDolModule::getInstance('bx_payment');
        $this->market = BxDolModule::getInstance('bx_market');
    }

    protected function tearDown(): void
    {
        foreach ($this->orders as $id) {
            $this->db->query("DELETE FROM bx_payment_subscriptions WHERE pending_id = :id", ['id' => $id]);
            $this->db->query("DELETE FROM bx_payment_transactions WHERE pending_id = :id", ['id' => $id]);
            $this->db->query("DELETE FROM bx_payment_transactions_pending WHERE id = :id", ['id' => $id]);
        }
        foreach ($this->products as $id) {
            $this->db->query("DELETE e, q, u FROM bx_notifications_events e
                LEFT JOIN bx_notifications_queue q ON q.event_id = e.id
                LEFT JOIN bx_notifications_events2users u ON u.event_id = e.id
                WHERE e.type = 'bx_market' AND e.action = 'product_sold' AND e.object_id = :id", ['id' => $id]);
            $this->db->query("DELETE FROM bx_market_licenses WHERE product_id = :id", ['id' => $id]);
            $this->db->query("DELETE FROM bx_market_products WHERE id = :id", ['id' => $id]);
        }
        parent::tearDown();
    }

    private function product(int $price = 10): int
    {
        $this->db->query("INSERT INTO bx_market_products SET author = :author, added = UNIX_TIMESTAMP(), changed = UNIX_TIMESTAMP(),
            cover_raw = '', name = :name, title = 'Test sale', text = 'Private product text', notes = '', notes_purchased = '',
            cat = 0, labels = '', location = '', price_single = :price, price_recurring = 10, trial_recurring = 7,
            allow_view_to = 3, allow_purchase_to = 3", [
            'author' => $this->seller, 'name' => 'test-sale-' . bin2hex(random_bytes(8)), 'price' => $price
        ]);
        return $this->products[] = (int)$this->db->lastId();
    }

    private function order(string $type, array $ids): int
    {
        $config = $this->payment->_oConfig;
        $items = [];
        foreach ($ids as $id)
            $items[] = $config->descriptorA2S([$this->seller, $this->market->_oConfig->getId(), $id, 1]);

        $this->db->query("INSERT INTO bx_payment_transactions_pending SET type = :type, client_id = :buyer, seller_id = :seller,
            amount = 10, currency = 'USD', items = :items, data = '', `order` = :ref", [
            'type' => $type, 'buyer' => $this->buyer, 'seller' => $this->seller,
            'items' => $config->descriptorsA2S($items), 'ref' => bin2hex(random_bytes(10))
        ]);
        return $this->orders[] = (int)$this->db->lastId();
    }

    private function events(int $product): array
    {
        return $this->db->getAll("SELECT * FROM bx_notifications_events WHERE type = 'bx_market' AND action = 'product_sold'
            AND object_id = :id", ['id' => $product]);
    }

    public function testMixedCartAndRepeatedCallback(): void
    {
        $paid = $this->product();
        $free = $this->product(0);
        $order = $this->order(BX_PAYMENT_TYPE_SINGLE, [$paid, $free]);
        $this->assertTrue($this->payment->registerPayment($order));
        $this->assertTrue($this->payment->registerPayment($order));
        $this->assertSame([], $this->events($free));
        $events = $this->events($paid);
        $this->assertCount(1, $events);
        $event = $events[0];
        $this->assertSame($this->buyer, (int)$event['author_id']);
        $this->assertSame($this->seller, (int)$event['object_owner_id']);
        $this->assertStringNotContainsString('license', $event['content']);
        $data = $this->market->serviceGetNotificationsProductSold($event);
        $this->assertSame('_bx_market_txt_ntfs_object_product_sold', $data['lang_key']);
        $this->assertSame('', $data['entry_summary']);
        $template = BxDolModule::getInstance('bx_notifications')->_oTemplate;
        $html = $template->getPost($event, ['perform_privacy_check_for' => $this->seller]);
        $this->assertStringContainsString('Test sale', $html);
        $this->assertStringNotContainsString('Private product text', $html);
        $this->assertStringNotContainsString('{entry_caption}', $html);
        $event['object_owner_id'] = $this->buyer;
        $this->assertSame([], $this->market->serviceGetNotificationsProductSold($event));
    }

    public function testTrialThenFirstChargeAndRenewal(): void
    {
        $product = $this->product();
        $order = $this->order(BX_PAYMENT_TYPE_RECURRING, [$product]);
        $this->assertTrue($this->payment->registerPayment($order, ['amount' => 0]));
        $this->assertSame([], $this->events($product));
        $this->assertTrue($this->payment->registerPayment($order, ['amount' => 10]));
        $this->assertCount(1, $this->events($product));
        $this->assertTrue($this->payment->registerPayment($order, ['amount' => 10]));
        $this->assertCount(1, $this->events($product));
    }

    public function testUnpaidTrialThroughProviderCheckout(): void
    {
        $product = $this->product();
        $order = $this->order(BX_PAYMENT_TYPE_RECURRING, [$product]);
        $checkout = new class(BxDolModuleQuery::getInstance()->getModuleByName('bx_payment')) extends BxPaymentModule {
            public function getObjectProvider($sProvider, $mixedVendorId = BX_PAYMENT_EMPTY_ID)
            {
                return new class {
                    public function isActive() { return true; }
                    public function isFinalizeVerified() { return true; }
                    public function needRedirect() { return false; }
                    public function finalizeCheckout($data)
                    {
                        return [
                            'code' => BX_PAYMENT_RESULT_SUCCESS, 'message' => 'trial', 'pending_id' => $data['id'],
                            'paid' => false, 'trial' => true, 'customer_id' => 'test', 'subscription_id' => 'test-' . $data['id']
                        ];
                    }
                };
            }
        };
        $this->assertSame(['message' => 'trial'], $checkout->serviceFinalizeCheckout('test', $this->seller, ['id' => $order]));
        $amounts = $this->db->getColumn("SELECT amount FROM bx_payment_transactions WHERE pending_id = :id", ['id' => $order]);
        $this->assertSame([0.0], array_map('floatval', $amounts));
        $this->assertSame([], $this->events($product));
        $this->assertTrue($this->payment->registerPayment($order, ['amount' => 10]));
        $this->assertCount(1, $this->events($product));
    }

    private function visibleIds(int $viewer): array
    {
        $notifications = BxDolModule::getInstance('bx_notifications');
        $rows = $notifications->_oDb->getEvents([
            'browse' => 'list', 'type' => BX_NTFS_TYPE_OBJECT_OWNER_AND_CONNECTIONS,
            'owner_id' => $viewer, 'viewer_id' => $viewer, 'modules' => ['bx_market'],
            'start' => 0, 'per_page' => 10,
        ]);
        return array_column($rows, 'id');
    }

    public function testSellerCanDisableSalesInNotifications(): void
    {
        $id = $this->product();
        $order = $this->order(BX_PAYMENT_TYPE_SINGLE, [$id]);
        $this->assertTrue($this->payment->registerPayment($order));
        $event = $this->events($id)[0]['id'];
        $setting = $this->db->getOne("SELECT s.id FROM bx_notifications_settings s
            JOIN bx_notifications_handlers h ON h.id = s.handler_id
            WHERE h.alert_unit = 'bx_market' AND h.alert_action = 'product_sold' AND s.delivery = 'site'");
        $params = ['seller' => $this->seller, 'setting' => $setting];
        $where = " WHERE user_id = :seller AND setting_id = :setting";
        $previous = $this->db->getRow("SELECT active FROM bx_notifications_settings2users" . $where, $params);
        try {
            $this->db->query("INSERT INTO bx_notifications_settings2users
                SET user_id = :seller, setting_id = :setting, active = 1 ON DUPLICATE KEY UPDATE active = 1", $params);
            $this->assertContains($event, $this->visibleIds($this->seller));
            $this->assertNotContains($event, $this->visibleIds($this->buyer));
            $this->db->query("UPDATE bx_notifications_settings2users SET active = 0" . $where, $params);
            $this->assertNotContains($event, $this->visibleIds($this->seller));
        } finally {
            if ($previous)
                $this->db->query("UPDATE bx_notifications_settings2users SET active = :active" . $where, $params + $previous);
            else
                $this->db->query("DELETE FROM bx_notifications_settings2users" . $where, $params);
        }
    }

    public function testSelfPurchaseAndOtherModuleDoNotTriggerSale(): void
    {
        $product = $this->product();
        $line = ['module_id' => $this->market->_oConfig->getId(), 'author_id' => $this->seller, 'item_id' => $product];
        bx_alert('system', 'register_payment', 0, $this->seller, ['purchases' => [$line]]);
        $line['module_id'] = $this->payment->_oConfig->getId();
        bx_alert('system', 'register_payment', 0, $this->buyer, ['purchases' => [$line]]);
        $this->assertSame([], $this->events($product));
    }

    public function testPersonalDeliveryOnly(): void
    {
        $config = BxDolModule::getInstance('bx_notifications')->_oConfig;
        $key = $config->getHandlersActionTitle('bx_market', 'product_sold', 'personal');
        $this->assertSame('_bx_market_alert_action_product_sold_personal', $key);
        $this->assertNotSame($key, _t($key));
        $this->assertSame(['email:personal', 'push:personal', 'site:personal'], $this->db->getColumn(
            "SELECT CONCAT(s.delivery, ':', s.type) FROM bx_notifications_settings s
            JOIN bx_notifications_handlers h ON h.id = s.handler_id
            WHERE h.alert_unit = 'bx_market' AND h.alert_action = 'product_sold' ORDER BY CAST(s.delivery AS CHAR)"));
    }
}
