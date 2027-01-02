<?php

class StripeRecurringQuantityTest extends BxDolTestCase
{
    public function testCheckoutAndPlanChangeIncludeAddonsForEachSubscriptionUnit(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_payment'))
            $this->markTestSkipped('Payment is not installed.');

        $module = BxDolModule::getInstance('bx_payment');
        bx_import('ProviderStripeV3', 'bx_payment');
        $provider = (new ReflectionClass(BxPaymentProviderStripeV3::class))->newInstanceWithoutConstructor();
        $this->bxSetProtected($provider, '_oModule', $module);
        $this->bxSetProtected($provider, '_iAmountPrecision', 2);
        $options = ['vendor_currency_code' => 'USD'];
        $period = ['author_id' => 7, 'module_id' => 15, 'period_recurring' => 1, 'period_unit_recurring' => 'month'];
        $extra = ['id' => 11, 'title' => 'Extra', 'price_recurring' => 2] + $period;

        foreach ([1, 3] as $units) {
            foreach ([0, 1, 2] as $copies) {
                $item = [
                    'id' => 10, 'title' => 'Product', 'price_recurring' => 10, 'quantity' => $units,
                    'addons' => $copies ? [11 => $extra + ['quantity' => $copies]] : [],
                ] + $period;

                $expected = $copies ? [$units, $units * $copies] : [$units];
                $total = $units * (10 + 2 * $copies);
                [$lines] = $this->bxCallProtected($provider, '_getLineItems', BX_PAYMENT_TYPE_RECURRING, $item, $options);
                $this->assertSame($expected, array_column($lines, 'quantity'));
                $this->assertEquals(100 * $total, array_sum(array_map(
                    static fn($line) => $line['price_data']['unit_amount'] * $line['quantity'], $lines
                )));

                $specs = $this->bxCallProtected($provider, '_getPriceSpecs', BX_PAYMENT_TYPE_RECURRING, $item, $options);
                $this->assertSame($expected, array_column($specs, 'quantity'));

                $cart = ['items' => [$item]];
                $stored = $module->_oDb->getOrderPendingItems($cart, BX_PAYMENT_TYPE_RECURRING, 'stripe_v3');
                $rows = $module->_oConfig->descriptorsM2A($stored);
                $this->assertSame($expected, array_map('intval', array_column($rows, 'item_count')));
                $this->assertSame($copies ? [10, 11] : [10], array_map('intval', array_column($rows, 'item_id')));

                $single = $module->_oDb->getOrderPendingItems($cart, BX_PAYMENT_TYPE_SINGLE, 'stripe_v3');
                $this->assertSame($single, $module->_oDb->getOrderPendingItems($cart));
                $this->assertSame($single, $module->_oDb->getOrderPendingItems($cart, BX_PAYMENT_TYPE_RECURRING, 'other'));
                $this->assertSame($copies ? [$units, $copies] : [$units],
                    array_map('intval', array_column($module->_oConfig->descriptorsM2A($single), 'item_count')));
                $this->assertEquals($total, $this->bxCallProtected($provider, '_getAmount', $specs));
            }
        }
    }
}
