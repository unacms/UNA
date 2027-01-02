<?php

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

/**
 * In the API a form still runs genForm (getCodeAPI checks that it is not empty), and a custom input such as Labels
 * returns its description as an array there. The input's wrapper took that array as its content and every such
 * request logged "Array to string conversion" in the compiled form_input_wrapper.html.
 */
class BxBaseFormViewApiWrapperTest extends BxDolTestCase
{
    private $_mPriorApi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->_mPriorApi = $_GET['api'] ?? null;
    }

    protected function tearDown(): void
    {
        if ($this->_mPriorApi === null)
            unset($_GET['api']);
        else
            $_GET['api'] = $this->_mPriorApi;

        parent::tearDown();
    }

    private function collectWarnings(callable $fn): array
    {
        $aErrors = [];
        set_error_handler(function ($iErrno, $sError) use (&$aErrors) {
            $aErrors[] = $sError;
            return true;
        }, E_WARNING | E_NOTICE);
        try {
            $fn();
        }
        finally {
            restore_error_handler();
        }

        return $aErrors;
    }

    public function testWrapperTakesNoArrayContent(): void
    {
        $oForm = new BxTemplFormView(['form_attrs' => ['id' => 'phpunit-api-wrapper-form'], 'inputs' => []]);

        $sHtml = '';
        $aErrors = $this->collectWarnings(function () use ($oForm, &$sHtml) {
            $sHtml = $oForm->genWrapperInput(['type' => 'custom', 'name' => 'labels'], ['type' => 'labels', 'values' => []]);
        });

        $this->assertSame([], $aErrors);
        $this->assertStringNotContainsString('Array', $sHtml);
        $this->assertStringContainsString('bx-form-input-wrapper-custom', $sHtml);
    }

    public function testWrapperKeepsStringContent(): void
    {
        $oForm = new BxTemplFormView(['form_attrs' => ['id' => 'phpunit-api-wrapper-form'], 'inputs' => []]);

        $this->assertStringContainsString('<b>input</b>', $oForm->genWrapperInput(['type' => 'text'], '<b>input</b>'));
    }

    // Building the labels list creates module singletons in API mode.
    // Restoring the query string alone leaves later HTML requests returning arrays.
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testApiFormWithLabelsInputLogsNoWarning(): void
    {
        $_GET['api'] = 1;

        $oForm = new BxTemplFormView([
            'form_attrs' => ['id' => 'phpunit-api-labels-form', 'method' => 'post'],
            'params' => [],
            'inputs' => [
                'labels' => ['type' => 'custom', 'name' => 'labels', 'caption' => 'Labels', 'value' => ''],
            ],
        ]);

        $mixedCode = null;
        $aErrors = $this->collectWarnings(function () use ($oForm, &$mixedCode) {
            $mixedCode = $oForm->getCodeAPI();
        });

        $this->assertSame([], array_values(array_filter($aErrors, function ($s) {
            return strpos($s, 'Array to string') !== false;
        })));
        $this->assertIsArray($mixedCode);
    }
}
