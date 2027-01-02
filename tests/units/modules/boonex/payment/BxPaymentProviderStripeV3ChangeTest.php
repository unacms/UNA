<?php

/**
 * What a change of a subscription is made of in the Stripe v3 provider: the items of a subscription,
 * the phases of a schedule and what is returned. No request is sent to Stripe here.
 */
class BxPaymentProviderStripeV3ChangeTest extends BxDolTestCase
{
    const START = 1705276800; // 2024-01-15 00:00:00 UTC
    const END = 1707955200; // 2024-02-15 00:00:00 UTC

    private $_oProvider;
    private $_oModule;

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_payment'))
            $this->markTestSkipped('bx_payment is not installed.');

        BxDolModule::getInstance('bx_payment');

        bx_import('ProviderStripeV3', 'bx_payment');

        $this->_oModule = new class {
            public $aLogs = [];
            public $_oConfig;

            public function log($mixedContents, $sName = '', $sTitle = '', $iLevel = 0)
            {
                $this->aLogs[] = $mixedContents;
            }
        };

        $this->_oProvider = (new ReflectionClass(BxPaymentProviderStripeV3::class))->newInstanceWithoutConstructor();
        $this->bxSetProtected($this->_oProvider, '_iAmountPrecision', 2);
        $this->bxSetProtected($this->_oProvider, '_aSbsStatuses', [
            'active' => BX_PAYMENT_SBS_STATUS_ACTIVE,
            'trialing' => BX_PAYMENT_SBS_STATUS_TRIAL,
        ]);
        $this->bxSetProtected($this->_oProvider, '_oModule', $this->_oModule);
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function testChangeDoesNotStartASecondCheckout(): void
    {
        $oModule = new class {
            public int $iCode = 1;
            public $_oConfig;

            public function __construct()
            {
                $this->_oConfig = $this;
            }

            public function getProfileInfo()
            {
                return ['id' => 1];
            }

            public function getRequestedSubscriptionQuantity()
            {
                return 1;
            }

            public function isSubscriptionQuantityAllowed()
            {
                return true;
            }

            public function descriptorA2S($aItem)
            {
                return 'item';
            }

            public function getObjectCart()
            {
                return $this;
            }

            public function getInfo()
            {
                return ['items' => [['id' => 5]]];
            }

            public function getObjectSubscriptions()
            {
                return $this;
            }

            public function subscribeOrChange()
            {
                return ['code' => $this->iCode, 'message' => 'change'];
            }
        };
        $this->bxSetProtected($this->_oProvider, '_oModule', $oModule);
        foreach ([['msg' => 'change', 'reload' => 1], ['msg' => 'change']] as $iCode => $aExpected) {
            $oModule->iCode = $iCode;
            ob_start();
            try {
                $this->_oProvider->actionGetSessionRecurring();
                $sResponse = ob_get_contents();
            } finally {
                ob_end_clean();
            }
            $this->assertSame($aExpected, json_decode($sResponse, true, 512, JSON_THROW_ON_ERROR));
        }
    }

    public function testCancellationSchedulesTheEndOfThePaidPeriod(): void
    {
        $this->_oModule->_oConfig = new class {
            public function getName()
            {
                return 'test_payment';
            }
        };
        $oStripe = $this->bxFakeStripe(null);
        $oStripe->subscriptions = new class {
            public array $aUpdated = [];

            public function retrieve($sId)
            {
                return $this;
            }

            public function jsonSerialize(): array
            {
                return ['status' => 'active'];
            }

            public function update($sId, $aParams)
            {
                $this->aUpdated[] = [$sId, $aParams];
                return $this;
            }
        };
        $this->bxSetProtected($this->_oProvider, '_oStripe', $oStripe);
        $this->assertTrue($this->_oProvider->isCancelAtPeriodEndSupported());
        $this->assertTrue($this->_oProvider->cancelRecurring(1, 'customer_1', 'sub_1', true));
        $this->assertSame([['sub_1', ['cancel_at_period_end' => true]]], $oStripe->subscriptions->aUpdated);
    }

    public function testGetPeriod(): void
    {
        $this->assertSame(self::END, $this->bxCallProtected($this->_oProvider, '_getPeriod', ['current_period_end' => self::END], 'current_period_end'));

        // Newer API versions keep the period on the items of a subscription only.
        $this->assertSame(self::END, $this->bxCallProtected($this->_oProvider, '_getPeriod', ['items' => ['data' => [
            ['current_period_end' => self::START + 3 * 86400],
            ['current_period_end' => self::END],
        ]]], 'current_period_end'));

        $this->assertSame(0, $this->bxCallProtected($this->_oProvider, '_getPeriod', [], 'current_period_end'));
    }

    public function testIsIntervalChanged(): void
    {
        $aItemsOld = [['price' => ['recurring' => ['interval' => 'month', 'interval_count' => 1]]]];
        $aSame = [['recurring' => ['interval' => 'month', 'interval_count' => '1']]];

        $this->assertFalse($this->bxCallProtected($this->_oProvider, '_isIntervalChanged', $aItemsOld, $aSame));
        $this->assertTrue($this->bxCallProtected($this->_oProvider, '_isIntervalChanged', $aItemsOld, [['recurring' => ['interval' => 'year', 'interval_count' => 1]]]));
        $this->assertTrue($this->bxCallProtected($this->_oProvider, '_isIntervalChanged', $aItemsOld, [['recurring' => ['interval' => 'month', 'interval_count' => 3]]]));
        $this->assertTrue($this->bxCallProtected($this->_oProvider, '_isIntervalChanged', $aItemsOld, [['price' => 1.0]]));
        $this->assertTrue($this->bxCallProtected($this->_oProvider, '_isIntervalChanged', [[]], $aSame));

        // A subscription which has no item at the index is compared with its first item.
        $this->assertFalse($this->bxCallProtected($this->_oProvider, '_isIntervalChanged', $aItemsOld, [0 => $aSame[0], 1 => $aSame[0]]));
    }

    public function testGetItemsForUpdate(): void
    {
        $aItemsOld = [
            [
                'id' => 'si_1',
                'price' => ['id' => 'price_old'],
                'quantity' => 2,
                'tax_rates' => [['id' => 'txr_1'], 'txr_2'],
                'metadata' => ['level' => 'gold'],
                'discounts' => [['id' => 'di_1']],
                'billing_thresholds' => ['usage_gte' => 100],
            ],
            ['id' => 'si_2', 'price' => ['id' => 'price_old_2'], 'quantity' => 1],
        ];
        $aPrices = [
            ['id' => 'price_new', 'price' => 9.99, 'quantity' => 3, 'recurring' => ['interval' => 'month', 'interval_count' => 1]],
        ];

        // What an update doesn't receive is unset, so everything an item has is passed back.
        $this->assertEquals([
            [
                'id' => 'si_1',
                'tax_rates' => ['txr_1', 'txr_2'],
                'metadata' => ['level' => 'gold'],
                'discounts' => [['discount' => 'di_1']],
                'billing_thresholds' => ['usage_gte' => 100],
                'price' => 'price_new',
                'quantity' => 3,
            ],
            ['id' => 'si_2', 'deleted' => true],
        ], $this->bxCallProtected($this->_oProvider, '_getItemsForUpdate', $aItemsOld, $aPrices));
    }

    public function testGetItemsForUpdateAddsAnItem(): void
    {
        $this->assertSame([
            ['price' => 'price_new', 'quantity' => 1],
        ], $this->bxCallProtected($this->_oProvider, '_getItemsForUpdate', [], [
            ['id' => 'price_new', 'price' => 5.0, 'quantity' => 1, 'recurring' => ['interval' => 'month', 'interval_count' => 1]],
        ]));
    }

    public function testGetItemSettings(): void
    {
        $this->assertSame([], $this->bxCallProtected($this->_oProvider, '_getItemSettings', []));
        $this->assertSame([], $this->bxCallProtected($this->_oProvider, '_getItemSettings', [
            'tax_rates' => [],
            'metadata' => [],
            'discounts' => [],
            'billing_thresholds' => [],
        ]));

        $this->assertEquals([
            'tax_rates' => ['txr_1'],
            'metadata' => ['level' => 'gold'],
            'discounts' => [['discount' => 'di_1']],
            'billing_thresholds' => ['usage_gte' => 100],
        ], $this->bxCallProtected($this->_oProvider, '_getItemSettings', [
            'tax_rates' => [['id' => 'txr_1']],
            'metadata' => ['level' => 'gold'],
            'discount' => ['id' => 'di_1'],
            'billing_thresholds' => ['usage_gte' => 100],
        ]));
    }

    public function testGetDiscounts(): void
    {
        $this->assertSame([], $this->bxCallProtected($this->_oProvider, '_getDiscounts', []));
        $this->assertSame([['discount' => 'di_1'], ['discount' => 'di_2']], $this->bxCallProtected($this->_oProvider, '_getDiscounts', ['discounts' => ['di_1', ['id' => 'di_2']]]));
        $this->assertSame([['discount' => 'di_3']], $this->bxCallProtected($this->_oProvider, '_getDiscounts', ['discount' => ['id' => 'di_3']]));
        $this->assertSame([['discount' => 'di_4']], $this->bxCallProtected($this->_oProvider, '_getDiscounts', ['discounts' => [], 'discount' => ['id' => 'di_4']]));
    }

    public function testGetIds(): void
    {
        $this->assertSame([], $this->bxCallProtected($this->_oProvider, '_getIds', null));
        $this->assertSame([], $this->bxCallProtected($this->_oProvider, '_getIds', ''));
        $this->assertSame(['txr_1'], $this->bxCallProtected($this->_oProvider, '_getIds', 'txr_1'));
        $this->assertSame(['a', 'b'], $this->bxCallProtected($this->_oProvider, '_getIds', [['id' => 'a'], 'b', ['name' => 'c'], ['id' => '']]));
    }

    public function testGetAmount(): void
    {
        $this->assertSame(0.0, $this->bxCallProtected($this->_oProvider, '_getAmount', []));
        $this->assertSame(27.5, $this->bxCallProtected($this->_oProvider, '_getAmount', [['price' => 10.0, 'quantity' => 2], ['price' => 2.5, 'quantity' => 3]]));
        $this->assertSame(0.3, $this->bxCallProtected($this->_oProvider, '_getAmount', [['price' => 0.1, 'quantity' => 3]]));
    }

    public function testGetPhaseEndDate(): void
    {
        $this->assertSame(self::START + 3 * 86400, $this->bxCallProtected($this->_oProvider, '_getPhaseEndDate', self::START, ['interval' => 'day', 'interval_count' => 3]));
        $this->assertSame(self::START + 7 * 86400, $this->bxCallProtected($this->_oProvider, '_getPhaseEndDate', self::START, ['interval' => 'week', 'interval_count' => 1]));
        $this->assertSame(self::END, $this->bxCallProtected($this->_oProvider, '_getPhaseEndDate', self::START, ['interval' => 'month', 'interval_count' => 1]));
        $this->assertSame(self::END + 29 * 86400, $this->bxCallProtected($this->_oProvider, '_getPhaseEndDate', self::START, ['interval' => 'month', 'interval_count' => 2]));
        $this->assertSame(self::START + 366 * 86400, $this->bxCallProtected($this->_oProvider, '_getPhaseEndDate', self::START, ['interval' => 'year', 'interval_count' => 1]));
        $this->assertSame(self::END, $this->bxCallProtected($this->_oProvider, '_getPhaseEndDate', self::START, ['interval' => 'month', 'interval_count' => 0]));
        $this->assertSame(0, $this->bxCallProtected($this->_oProvider, '_getPhaseEndDate', self::START, ['interval' => 'decade', 'interval_count' => 1]));
    }

    public function testGetSchedulePhase(): void
    {
        $this->assertFalse($this->bxCallProtected($this->_oProvider, '_getSchedulePhase', []));
        $this->assertFalse($this->bxCallProtected($this->_oProvider, '_getSchedulePhase', ['items' => [['price' => 'price_old']], 'start_date' => self::START]));
        $this->assertFalse($this->bxCallProtected($this->_oProvider, '_getSchedulePhase', ['items' => [['quantity' => 1]], 'start_date' => self::START, 'end_date' => self::END]));

        $aPhase = [
            'start_date' => self::START,
            'end_date' => self::END,
            'items' => [['price' => ['id' => 'price_old'], 'quantity' => '2', 'tax_rates' => [['id' => 'txr_1']]]],
            'metadata' => ['level' => 'gold'],
            'collection_method' => 'charge_automatically',
            'application_fee_percent' => null,
            'automatic_tax' => [],
            'default_tax_rates' => [['id' => 'txr_2']],
            'discounts' => ['di_1'],
            'invoice_settings' => ['days_until_due' => 5, 'account_tax_ids' => null],
        ];

        $this->assertEquals([
            'metadata' => ['level' => 'gold'],
            'collection_method' => 'charge_automatically',
            'default_tax_rates' => ['txr_2'],
            'discounts' => [['discount' => 'di_1']],
            'invoice_settings' => ['days_until_due' => 5],
            'items' => [['tax_rates' => ['txr_1'], 'price' => 'price_old', 'quantity' => 2]],
            'start_date' => self::START,
            'end_date' => self::END,
            'proration_behavior' => 'none',
        ], $this->bxCallProtected($this->_oProvider, '_getSchedulePhase', $aPhase));
    }

    public function testGetSchedulePhaseNext(): void
    {
        $aPhase = [
            'end_date' => self::END,
            'items' => [['price' => 'price_old', 'tax_rates' => ['txr_1']]],
            'metadata' => ['level' => 'gold'],
        ];

        $this->assertEquals([
            'metadata' => ['level' => 'gold'],
            'items' => [['tax_rates' => ['txr_1'], 'price' => 'price_new', 'quantity' => 2]],
            'proration_behavior' => 'none',
            'duration' => ['interval' => 'year', 'interval_count' => 2],
        ], $this->bxCallProtected($this->_oProvider, '_getSchedulePhaseNext', $aPhase, [
            ['id' => 'price_new', 'price' => 50.0, 'quantity' => 2, 'recurring' => ['interval' => 'year', 'interval_count' => '2']],
        ]));

        // A price for a number of days ends at a date, the other ones last for a number of periods.
        $aDay = $this->bxCallProtected($this->_oProvider, '_getSchedulePhaseNext', $aPhase, [
            ['id' => 'price_new', 'price' => 1.0, 'quantity' => 1, 'recurring' => ['interval' => 'day', 'interval_count' => 3]],
        ]);
        $this->assertSame(self::END + 3 * 86400, $aDay['end_date']);
        $this->assertArrayNotHasKey('duration', $aDay);

        $this->assertFalse($this->bxCallProtected($this->_oProvider, '_getSchedulePhaseNext', $aPhase, [
            ['id' => 'price_new', 'price' => 1.0, 'quantity' => 1, 'recurring' => ['interval' => 'decade', 'interval_count' => 1]],
        ]));
    }

    public function testGetScheduleDefaultSettings(): void
    {
        $this->assertSame([], $this->bxCallProtected($this->_oProvider, '_getScheduleDefaultSettings', []));

        $this->assertEquals([
            'billing_cycle_anchor' => 'phase_start',
            'collection_method' => 'charge_automatically',
            'invoice_settings' => ['days_until_due' => 0, 'issuer' => 'self'],
        ], $this->bxCallProtected($this->_oProvider, '_getScheduleDefaultSettings', [
            'billing_cycle_anchor' => 'phase_start',
            'collection_method' => 'charge_automatically',
            'description' => null,
            'transfer_data' => [],
            'invoice_settings' => ['days_until_due' => 0, 'account_tax_ids' => null, 'issuer' => 'self'],
            'metadata' => ['level' => 'gold'],
        ]));
    }

    public function testGetInvoiceSettings(): void
    {
        $this->assertSame([], $this->bxCallProtected($this->_oProvider, '_getInvoiceSettings', []));
        $this->assertSame(['account_tax_ids' => ['atx_1'], 'issuer' => 'self'], $this->bxCallProtected($this->_oProvider, '_getInvoiceSettings', [
            'account_tax_ids' => ['atx_1'],
            'days_until_due' => null,
            'issuer' => 'self',
            'footer' => 'x',
        ]));
    }

    public function testGetResult(): void
    {
        $this->assertSame([
            'date_next' => self::END,
            'status' => BX_PAYMENT_SBS_STATUS_ACTIVE,
        ], $this->bxCallProtected($this->_oProvider, '_getResult', ['status' => 'active', 'current_period_end' => self::END]));

        $this->assertSame([
            'date_next' => 0,
            'status' => BX_PAYMENT_SBS_STATUS_UNKNOWN,
        ], $this->bxCallProtected($this->_oProvider, '_getResult', []));
    }

    public function testIsResourceMissing(): void
    {
        $oMissing = new class {
            public function getHttpStatus() { return 404; }
            public function getJsonBody() { return ['error' => ['code' => 'resource_missing']]; }
        };
        $oOtherCode = new class {
            public function getHttpStatus() { return 404; }
            public function getJsonBody() { return ['error' => ['code' => 'parameter_invalid']]; }
        };
        $oOtherStatus = new class {
            public function getHttpStatus() { return 500; }
            public function getJsonBody() { return ['error' => ['code' => 'resource_missing']]; }
        };

        $this->assertTrue($this->bxCallProtected($this->_oProvider, '_isResourceMissing', $oMissing));
        $this->assertFalse($this->bxCallProtected($this->_oProvider, '_isResourceMissing', $oOtherCode));
        $this->assertFalse($this->bxCallProtected($this->_oProvider, '_isResourceMissing', $oOtherStatus));
        $this->assertFalse($this->bxCallProtected($this->_oProvider, '_isResourceMissing', new stdClass()));
    }

    public function testIsInvoicePaid(): void
    {
        $oInvoices = $this->bxFakeInvoices('paid');
        $this->bxSetProtected($this->_oProvider, '_oStripe', $this->bxFakeStripe($oInvoices));

        $this->assertTrue($this->bxCallProtected($this->_oProvider, '_isInvoicePaid', 'in_1'));
        $this->assertSame(['in_1'], $oInvoices->aRetrieved);

        $oInvoices->sStatus = 'open';
        $this->assertFalse($this->bxCallProtected($this->_oProvider, '_isInvoicePaid', 'in_1'));

        // An invoice which cannot be read isn't known to be unpaid: the change isn't undone.
        $oInvoices->bFail = true;
        $this->assertNull($this->bxCallProtected($this->_oProvider, '_isInvoicePaid', 'in_1'));
        $this->assertNotEmpty($this->_oModule->aLogs);
    }

    public function testVoidInvoice(): void
    {
        $oInvoices = $this->bxFakeInvoices('open');
        $this->bxSetProtected($this->_oProvider, '_oStripe', $this->bxFakeStripe($oInvoices));

        $this->assertTrue($this->bxCallProtected($this->_oProvider, '_voidInvoice', 'in_1'));
        $this->assertSame(['in_1'], $oInvoices->aVoided);

        $oInvoices->sStatus = 'paid';
        $this->assertFalse($this->bxCallProtected($this->_oProvider, '_voidInvoice', 'in_2'));
        $this->assertSame(['in_1'], $oInvoices->aVoided);

        $this->assertFalse($this->bxCallProtected($this->_oProvider, '_voidInvoice', ''));
        $this->assertSame(['in_1'], $oInvoices->aVoided);

        $oInvoices->bFail = true;
        $this->assertFalse($this->bxCallProtected($this->_oProvider, '_voidInvoice', 'in_3'));
        $this->assertSame(['in_1'], $oInvoices->aVoided);
    }

    public function testRevertChangeVoidsAnOpenInvoice(): void
    {
        $oInvoices = $this->bxFakeInvoices('open');
        $oStripe = $this->bxFakeStripe($oInvoices);
        $oStripe->subscriptions = new class {
            public $aUpdated = [];

            public function update($sId, $aParams)
            {
                $this->aUpdated[] = [$sId, $aParams];

                return true;
            }
        };
        $this->bxSetProtected($this->_oProvider, '_oStripe', $oStripe);

        $this->bxCallProtected($this->_oProvider, '_revertChange', 'sub_1', [
            'cancel_at_period_end' => true,
            'items' => ['data' => [['id' => 'si_1', 'price' => ['id' => 'price_old'], 'quantity' => 1]]],
        ], 'in_1');

        $this->assertCount(1, $oStripe->subscriptions->aUpdated);
        $this->assertSame('sub_1', $oStripe->subscriptions->aUpdated[0][0]);
        $this->assertSame([['id' => 'si_1', 'price' => 'price_old', 'quantity' => 1]], $oStripe->subscriptions->aUpdated[0][1]['items']);
        $this->assertSame('none', $oStripe->subscriptions->aUpdated[0][1]['proration_behavior']);
        $this->assertTrue($oStripe->subscriptions->aUpdated[0][1]['cancel_at_period_end']);
        $this->assertSame(['in_1'], $oInvoices->aVoided);
    }

    private function bxFakeInvoices(string $sStatus)
    {
        return new class($sStatus) {
            public $sStatus;
            public $bFail = false;
            public $aRetrieved = [];
            public $aVoided = [];

            public function __construct($sStatus)
            {
                $this->sStatus = $sStatus;
            }

            public function retrieve($sId)
            {
                $this->aRetrieved[] = $sId;

                if ($this->bFail)
                    throw new Exception('Stripe is not available.');

                return new class($this->sStatus) {
                    public $status;

                    public function __construct($sStatus)
                    {
                        $this->status = $sStatus;
                    }
                };
            }

            public function voidInvoice($sId)
            {
                $this->aVoided[] = $sId;

                return true;
            }
        };
    }

    private function bxFakeStripe($oInvoices)
    {
        return new class($oInvoices) {
            public $invoices;
            public $subscriptions = null;

            public function __construct($oInvoices)
            {
                $this->invoices = $oInvoices;
            }
        };
    }
}
