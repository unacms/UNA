<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class MarketPriceFieldsTest extends BxDolIntegrationTestCase
{
    private const DISPLAYS = ['bx_market_entry_add', 'bx_market_entry_edit'];

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_market')) {
            $this->markTestSkipped('Market is not installed');
        }

        $this->bxLoginAsAdmin();
    }

    protected function tearDown(): void
    {
        foreach (self::DISPLAYS as $sDisplay) {
            BxDolForm::unSetObjectInstance('bx_market', $sDisplay);
        }
        parent::tearDown();
    }

    public function testOffersDecimalKeyboardAndRespectsAnExplicitChoice(): void
    {
        $oForm = BxDolForm::getObjectInstance('bx_market', self::DISPLAYS[0]);
        $aPrice = $oForm->aInputs['price_single'];
        $this->assertStringContainsString('inputmode="decimal"', $oForm->genInputPrice($aPrice));
        $aPrice['attrs']['inputmode'] = 'text';
        $this->assertStringContainsString('inputmode="text"', $oForm->genInputPrice($aPrice));
    }

    public static function prices(): array
    {
        return [
            'text' => ['free', false],
            'suffix' => ['12 USD', false],
            'blank means free' => ['', true],
            'zero' => ['0', true],
            'decimal' => ['12.50', true],
            'repeated separators' => ['12.5.0', false],
            'API precision' => ['1.234', false, true],
        ];
    }

    #[DataProvider('prices')]
    public function testProductPrices(string $sValue, bool $bValid, ?bool $bApiValid = null): void
    {
        foreach ([false, true] as $bApi) {
            $bExpected = $bApi ? ($bApiValid ?? $bValid) : $bValid;
            foreach (self::DISPLAYS as $sDisplay) {
                BxDolForm::unSetObjectInstance('bx_market', $sDisplay);
                $_POST = ['price_single' => $sValue, 'price_recurring' => $sValue];
                if ($bApi) {
                    $_POST['api'] = 1;
                }

                $oForm = BxDolForm::getObjectInstance('bx_market', $sDisplay);
                $oForm->aFormAttrs['method'] = BX_DOL_FORM_METHOD_POST;
                $oForm->aParams['csrf']['disable'] = true;
                foreach ((array)$oForm->aParams['db']['submit_name'] as $sSubmit) {
                    $_POST[$sSubmit] = '1';
                }
                $oForm->initChecker();
                $this->assertTrue($oForm->isSubmitted());

                foreach (['price_single', 'price_recurring'] as $sField) {
                    $aField = $oForm->aInputs[$sField];
                    if ($aField['type'] === 'hidden') {
                        $this->assertSame('price_recurring', $sField);
                        continue;
                    }

                    $this->assertSame('price', $aField['type']);
                    $this->assertSame($bExpected, empty($aField['error']), $sDisplay . '/' . $sField . ($bApi ? ' API' : ' web'));
                }
            }
        }
    }
}
