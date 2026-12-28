<?php

/**
 * How a change of a subscription is told from what a member has: the price of a day, and the reason
 * a subscription is stopped for. No request is sent to a payment provider here.
 */
class BxPaymentSubscriptionsChangeTest extends BxDolTestCase
{
    private $_oSubscriptions;

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_payment'))
            $this->markTestSkipped('bx_payment is not installed.');

        BxDolModule::getInstance('bx_payment');

        bx_import('Subscriptions', 'bx_payment');

        $this->_oSubscriptions = (new ReflectionClass(BxPaymentSubscriptions::class))->newInstanceWithoutConstructor();
    }

    public function testGetDailyPrice(): void
    {
        $this->assertSame(1.0, $this->bxCallProtected($this->_oSubscriptions, '_getDailyPrice', 30, 1, BX_PAYMENT_SBS_PU_MONTH));
        $this->assertSame(1.0, $this->bxCallProtected($this->_oSubscriptions, '_getDailyPrice', 365, 1, BX_PAYMENT_SBS_PU_YEAR));
        $this->assertSame(1.0, $this->bxCallProtected($this->_oSubscriptions, '_getDailyPrice', 7, 1, BX_PAYMENT_SBS_PU_WEEK));
        $this->assertSame(1.0, $this->bxCallProtected($this->_oSubscriptions, '_getDailyPrice', 60, 2, BX_PAYMENT_SBS_PU_MONTH));
        $this->assertSame(10.0, $this->bxCallProtected($this->_oSubscriptions, '_getDailyPrice', 10, 1, BX_PAYMENT_SBS_PU_DAY));
        $this->assertSame(3.0, $this->bxCallProtected($this->_oSubscriptions, '_getDailyPrice', 90, 1, BX_PAYMENT_SBS_PU_MONTH));

        // A period which isn't set is one period.
        $this->assertSame(1.0, $this->bxCallProtected($this->_oSubscriptions, '_getDailyPrice', 30, 0, BX_PAYMENT_SBS_PU_MONTH));

        $this->assertEqualsWithDelta(576.0, $this->bxCallProtected($this->_oSubscriptions, '_getDailyPrice', 24, 1, BX_PAYMENT_SBS_PU_HOUR), 0.0001);
        $this->assertEqualsWithDelta(2073600.0, $this->bxCallProtected($this->_oSubscriptions, '_getDailyPrice', 1440, 1, BX_PAYMENT_SBS_PU_MINUTE), 0.0001);
    }

    public function testGetCancelReason(): void
    {
        $this->assertSame('level_change', $this->bxCallProtected($this->_oSubscriptions, '_getCancelReason', ['data' => serialize(['reason' => 'gone'])], 'level_change'));
        $this->assertSame('cancel', $this->bxCallProtected($this->_oSubscriptions, '_getCancelReason', [], 'cancel'));
        $this->assertSame('cancel', $this->bxCallProtected($this->_oSubscriptions, '_getCancelReason', ['data' => ''], 'cancel'));
        $this->assertSame('cancel', $this->bxCallProtected($this->_oSubscriptions, '_getCancelReason', ['data' => serialize('text')], 'cancel'));
        $this->assertSame('cancel', $this->bxCallProtected($this->_oSubscriptions, '_getCancelReason', ['data' => serialize(['other' => 1])], 'cancel'));

        // A subscription which was set to be stopped keeps the reason it was stopped for.
        $this->assertSame('gone', $this->bxCallProtected($this->_oSubscriptions, '_getCancelReason', ['data' => serialize(['reason' => 'gone'])], 'cancel'));
    }
}
