<?php

class BxDolLanguagesCurrencyTest extends \PHPUnit\Framework\TestCase
{
    private $aBefore;

    protected function setUp(): void
    {
        $this->aBefore = $GLOBALS['LANG'];
        $GLOBALS['LANG']['_sys_currency'] = '{0}{1}';
    }

    protected function tearDown(): void
    {
        $GLOBALS['LANG'] = $this->aBefore;
    }

    public function testLocalizedGroupingPrecisionAndSignPosition(): void
    {
        $GLOBALS['LANG']['_sys_currency_decimal_separator'] = ',';
        $GLOBALS['LANG']['_sys_currency_thousands_separator'] = '.';
        $GLOBALS['LANG']['_sys_currency'] = '{1} {0}';
        $aParams = ['sign' => 'EUR'];
        $this->assertSame('1.234.567,89 EUR', _t_format_currency_ext(1234567.89, $aParams));
        $this->assertSame('1234567,89 EUR', _t_format_currency_ext(1234567.89, $aParams + ['format_thousands' => false]));
        $this->assertSame('-1.235 EUR', _t_format_currency_ext(-1234.67, $aParams + ['precision' => 0]));
        $this->assertSame('0,004 EUR', _t_format_currency_ext(0.004, $aParams + ['precision' => 3]));
        $GLOBALS['LANG']['_sys_currency_thousands_separator'] = "\u{00a0}";
        $this->assertSame("1\u{00a0}234,50 EUR", _t_format_currency_ext(1234.5, $aParams));
    }

    public function testMissingAndMalformedTranslations(): void
    {
        $aParams = ['sign' => '$'];
        unset($GLOBALS['LANG']['_sys_currency_decimal_separator'], $GLOBALS['LANG']['_sys_currency_thousands_separator']);
        $this->assertSame('$1,234.50', _t_format_currency_ext(1234.5, $aParams));
        $GLOBALS['LANG']['_sys_currency_decimal_separator'] = '<b>';
        $GLOBALS['LANG']['_sys_currency_thousands_separator'] = '7';
        $this->assertSame('$1,234.50', _t_format_currency_ext(1234.5, $aParams));
        $GLOBALS['LANG']['_sys_currency_decimal_separator'] = ',';
        $GLOBALS['LANG']['_sys_currency_thousands_separator'] = ',';
        $this->assertSame('$1234,50', _t_format_currency_ext(1234.5, $aParams));
    }
}
