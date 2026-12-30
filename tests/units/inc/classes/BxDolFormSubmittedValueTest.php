<?php

class BxDolFormSubmittedValueTest extends BxDolTestCase
{
    public function testFirstSpecificValueInitializesTheCallersArray(): void
    {
        $aValues = false;
        $this->assertFalse(BxDolForm::getSubmittedValue('name', BX_DOL_FORM_METHOD_SPECIFIC, $aValues));
        $this->assertFalse($aValues);

        set_error_handler(static function ($iLevel, $sMessage, $sFile, $iLine) {
            throw new ErrorException($sMessage, 0, $iLevel, $sFile, $iLine);
        }, E_DEPRECATED | E_WARNING);
        try {
            $this->assertSame('Ada', BxDolForm::setSubmittedValue('name', 'Ada', BX_DOL_FORM_METHOD_SPECIFIC, $aValues));
            $this->assertSame(0, BxDolForm::setSubmittedValue('count', 0, BX_DOL_FORM_METHOD_SPECIFIC, $aValues));
            $this->assertSame(['name' => 'Ada', 'count' => 0], $aValues);
            $this->assertSame('Ada', BxDolForm::getSubmittedValue('name', BX_DOL_FORM_METHOD_SPECIFIC, $aValues));
            $this->assertSame('Bob', BxDolForm::setSubmittedValue('name', 'Bob', BX_DOL_FORM_METHOD_SPECIFIC));
        } finally {
            restore_error_handler();
        }
    }
}
