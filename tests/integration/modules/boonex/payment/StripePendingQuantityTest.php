<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class StripePendingQuantityTest extends BxDolIntegrationTestCase
{
    public function testStoredOrderPreservesTheUnitsSoldForEachProduct(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_payment'))
            $this->markTestSkipped('Payment is not installed.');

        $payment = BxDolModule::getInstance('bx_payment');
        $db = $payment->_oDb;
        $line = ['author_id' => 7, 'module_id' => 15];
        $cart = [
            'vendor_id' => 7,
            'vendor_currency_code' => $payment->_oConfig->getDefaultCurrencyCode(),
            'items_price' => 42,
            'items' => [
                $line + ['id' => 10, 'quantity' => 3, 'addons' => [
                    $line + ['id' => 11, 'quantity' => 2],
                ]],
            ],
        ];
        $id = $db->insertOrderPending(8, BX_PAYMENT_TYPE_RECURRING, 'stripe_v3', $cart);
        $this->assertGreaterThan(0, $id);
        try {
            $order = $db->getOrderPending(['type' => 'id', 'id' => $id]);
            $items = $payment->_oConfig->descriptorsM2A($order['items']);
            $this->assertSame([10, 11], array_map('intval', array_column($items, 'item_id')));
            $this->assertSame([3, 6], array_map('intval', array_column($items, 'item_count')));
            $this->assertSame(42.0, (float)$order['amount']);
        } finally {
            $db->deleteOrderPending($id);
        }
    }
}
