<?php

/**
 * A rendered form keeps its csrf_token field, and form objects are cached for the whole process: a later
 * submission of the same object without the CSRF check must not save the field as a column.
 */
class BxDolFormCheckerCsrfFieldTest extends BxDolTestCase
{
    public function testCsrfFieldIsDroppedWhenTheCheckIsOff(): void
    {
        $aInputs = [
            'title' => ['type' => 'text', 'name' => 'title', 'value' => '', 'db' => ['pass' => 'Xss']],
            'csrf_token' => ['type' => 'hidden', 'name' => 'csrf_token', 'value' => 'token', 'db' => ['pass' => 'Xss']],
        ];

        $oChecker = new BxDolFormChecker();
        $oChecker->setFormMethod(BX_DOL_FORM_METHOD_SPECIFIC, ['title' => 'A title']);
        $oChecker->setFormParams([]);
        $oChecker->setFieldsCheckForSpam([], []);
        $oChecker->enableFormCsrfChecking(false);

        $this->assertTrue($oChecker->check($aInputs));
        $this->assertSame(['title'], array_keys($aInputs));
        $this->assertSame('A title', $aInputs['title']['value']);
    }
}
