<?php

class BxBaseFormViewFieldFeedbackTest extends BxDolTestCase
{
    private function row(array $aInput, array $aParams = []): string
    {
        $aInput += ['name' => 'subject', 'type' => 'text', 'value' => '', 'caption' => 'Subject'];
        $aInput['checker'] ??= ['func' => 'Length', 'params' => ['min' => 3, 'max' => 160], 'error' => 'Check "subject"'];
        $oForm = new BxTemplFormView(['form_attrs' => ['id' => 'feedback-test', 'method' => 'post'], 'params' => $aParams, 'inputs' => []]);
        return $oForm->genRowStandard($aInput);
    }

    public function testUsesTheConfiguredBoundsAndMessage(): void
    {
        $this->assertSame(1, preg_match('/data-bx-field-check="([^"]+)"/', $this->row([]), $aMatch));
        $aRule = json_decode(html_entity_decode($aMatch[1], ENT_QUOTES), true);
        $this->assertSame(['func' => 'Length', 'bounds' => [3, 160], 'error' => 'Check "subject"'], $aRule);

        foreach (['Email', 'EmailOrEmpty', 'Avail'] as $sFunc)
            $this->assertStringContainsString('data-bx-field-check=', $this->row(['checker' => ['func' => $sFunc, 'error' => 'Invalid']]));
    }

    public function testCheckerNamesFollowSubmitTimeMethodNames(): void
    {
        foreach (['avail' => 'Avail', 'email_or_empty' => 'EmailOrEmpty', 'EMAIL' => 'Email', 'length' => 'Length'] as $sName => $sRule) {
            $aCheck = ['func' => $sName, 'error' => 'Invalid'];
            if ($sRule === 'Length') {
                $aCheck['params'] = [2, 30];
            }
            $this->assertSame(1, preg_match('/data-bx-field-check="([^"]+)"/', $this->row(['checker' => $aCheck]), $aMatch));
            $this->assertSame($sRule, json_decode(html_entity_decode($aMatch[1], ENT_QUOTES), true)['func']);
        }
    }

    public function testEmailFeedbackOnlyChecksScalarAddresses(): void
    {
        $this->assertTrue(BxDolForm::checkEmailFormat('person@example.com'));
        $this->assertFalse(BxDolForm::checkEmailFormat('not-an-address'));
        $this->assertFalse(BxDolForm::checkEmailFormat(['person@example.com']));
        $this->assertFalse(BxDolForm::checkEmailFormat(null));
        $this->assertSame(BxDolFormCheckerHelper::checkEmail('person+tag@example.com'), BxDolForm::checkEmailFormat('person+tag@example.com'));
    }

    public function testCustomAndSensitiveChecksStayOnSubmit(): void
    {
        foreach ([
            ['type' => 'password'], ['secret' => true], ['name' => 'items[]'],
            ['error' => 'Existing submit error'], ['html' => true, 'type' => 'textarea'],
            ['checker' => ['func' => 'EmailExist', 'error' => 'Invalid']],
            ['checker' => ['func' => 'Length', 'params' => [1], 'error' => 'Invalid']],
            ['checker' => ['func' => 'Avail']], ['live_validation' => false]
        ] as $aInput)
            $this->assertStringNotContainsString('data-bx-field-check=', $this->row($aInput));

        foreach ([['checker' => 'ModuleChecker'], ['checker_helper' => 'ModuleHelper'], ['live_validation' => false]] as $aParams)
            $this->assertStringNotContainsString('data-bx-field-check=', $this->row([], $aParams));
    }
}
