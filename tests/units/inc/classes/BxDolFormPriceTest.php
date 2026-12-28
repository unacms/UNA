<?php

use PHPUnit\Framework\Attributes\DataProvider;

class BxDolFormPriceTest extends BxDolTestCase
{
    private array $aLanguage;
    private array $aPost;

    protected function setUp(): void
    {
        parent::setUp();
        $this->aLanguage = $GLOBALS['LANG'];
        $this->aPost = $_POST;
        $GLOBALS['LANG']['_sys_currency_decimal_separator'] = ',';
        $GLOBALS['LANG']['_sys_currency_thousands_separator'] = '.';
    }

    protected function tearDown(): void
    {
        $GLOBALS['LANG'] = $this->aLanguage;
        $_POST = $this->aPost;
        parent::tearDown();
    }

    private function checker($sMethod = BX_DOL_FORM_METHOD_POST): BxDolFormChecker
    {
        $oChecker = new BxDolFormChecker();
        $oChecker->setFormMethod($sMethod, $_POST);
        $oChecker->setFormParams([]);
        $oChecker->setFieldsCheckForSpam([], []);
        $oChecker->enableFormCsrfChecking(false);
        return $oChecker;
    }

    public static function prices(): array
    {
        return [
            ['1.000,00', '1000.00'], ['1.234.567,89', '1234567.89'],
            ['1.234.567', '1234567'], ['-12,50', '-12.50'], [' 12,50 ', '12.50'],
            ['12.50', '12.50'], ['0', '0'], [',50', '0.50'], ['0,125', '0.125'], ['1234,567', '1234.567'],
            ['1.234', null], ['1,234', null], ['10.00,00', null], ['1,2,3', null],
            ['1,234.56', null], ['1e4', null], ['1,', null], ['12 EUR', null],
        ];
    }

    #[DataProvider('prices')]
    public function testWebPriceEntry(string $sPrice, ?string $sExpected): void
    {
        $_POST = ['price' => $sPrice];
        $oChecker = $this->checker();
        $aInputs = ['price' => ['name' => 'price', 'type' => 'price', 'db' => ['pass' => 'Float']]];
        $this->assertSame($sExpected !== null, $oChecker->check($aInputs));
        if ($sExpected === null) {
            $this->assertSame(_t('_sys_form_err_price_format'), $aInputs['price']['error']);
            $this->assertSame($sPrice, $aInputs['price']['value']);
            $this->assertSame($sPrice, $_POST['price']);
            return;
        }

        $this->assertSame($sExpected, $oChecker->get('price', 'Xss'));
        $this->assertSame((float)$sExpected, $oChecker->get('price', 'Float'));
        $aExtra = [];
        $oChecker->serializeDbValues($aInputs, $aExtra);
        $this->assertSame((float)$sExpected, $aInputs['price']['db']['value']);
    }

    public function testGroupingFollowsTheLanguage(): void
    {
        $oLanguage = BxDolLanguages::getInstance();
        $GLOBALS['LANG']['_sys_currency_thousands_separator'] = "\u{00a0}";
        $this->assertSame('1234.50', $oLanguage->normalizePriceInput('1 234,50'));
        $this->assertSame('1234.50', $oLanguage->normalizePriceInput("1\u{202f}234,50"));
        $GLOBALS['LANG']['_sys_currency_thousands_separator'] = ',';
        $GLOBALS['LANG']['_sys_currency_decimal_separator'] = '.';
        $this->assertSame('1234.50', $oLanguage->normalizePriceInput('1,234.50'));
        $this->assertNull($oLanguage->normalizePriceInput('1,234'));
        $this->assertNull($oLanguage->normalizePriceInput('1.234'));
    }

    public function testApiKeepsCanonicalDecimal(): void
    {
        $_POST = ['api' => 1, 'amount' => '1.234'];
        $aInputs = ['amount' => ['name' => 'amount', 'type' => 'price']];
        $oChecker = $this->checker();
        $this->assertTrue($oChecker->check($aInputs));
        $this->assertSame(1.234, $oChecker->get('amount', 'Float'));
    }

    public function testOptionalRequiredAndNonWebValues(): void
    {
        $_POST = ['amount' => '', 'other' => '12,34'];
        $aInputs = [
            'amount' => ['name' => 'amount', 'type' => 'price'],
            'other' => ['name' => 'other', 'type' => 'text'],
        ];
        $this->assertTrue($this->checker()->check($aInputs));
        $this->assertSame('12,34', $_POST['other']);
        $aInputs['amount']['checker'] = ['func' => 'Avail', 'error' => 'Required'];
        $this->assertFalse($this->checker()->check($aInputs));
        $this->assertSame('Required', $aInputs['amount']['error']);
        $_POST['amount'] = '1.234';
        $oChecker = $this->checker(BX_DOL_FORM_METHOD_SPECIFIC);
        $this->assertTrue($oChecker->check($aInputs));
        $this->assertSame(1.234, $oChecker->get('amount', 'Float'));
    }
}
