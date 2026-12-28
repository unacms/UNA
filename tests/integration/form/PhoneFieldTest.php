<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class PhoneFieldTest extends BxDolIntegrationTestCase
{
    public function testPhoneEntryAdvertisesOneValueInBothClients(): void
    {
        foreach([['sys_login', 'sys_login_step2'], ['sys_confirm_phone', 'sys_confirm_phone_set_phone']] as [$sObject, $sDisplay]) {
            $oForm = clone BxDolForm::getObjectInstance($sObject, $sDisplay);
            $oForm->aInputs['phone']['value'] = '+1 555 010 4242';
            $sHtml = $oForm->getCode();
            $this->assertStringContainsString('data-bx-phone', $sHtml);
            $this->assertStringContainsString('type="tel"', $sHtml);
            $this->assertStringContainsString('autocomplete="tel"', $sHtml);
            $this->assertSame(1, preg_match_all('/<input[^>]*\sname="phone"/', $sHtml));
            $this->assertStringContainsString('value="+1 555 010 4242"', $sHtml);
            $aPhone = $oForm->getCodeAPI()['inputs']['phone'];
            $this->assertSame('phone', $aPhone['type']);
            $this->assertSame('+1 555 010 4242', $aPhone['value']);
        }
    }

    public function testMaskedDisabledAndUnconfiguredFieldsStayAsConfigured(): void
    {
        $oForm = clone BxDolForm::getObjectInstance('sys_login', 'sys_login_step2');
        $oForm->aInputs['phone']['type'] = 'value';
        $oForm->aInputs['phone']['value'] = '***42';
        $this->assertStringNotContainsString('data-bx-phone', $oForm->getCode());
        $this->assertSame('value', $oForm->getCodeAPI()['inputs']['phone']['type']);

        $oForm = clone BxDolForm::getObjectInstance('sys_confirm_phone', 'sys_confirm_phone_set_phone');
        $oForm->aInputs['phone']['attrs']['readonly'] = 'readonly';
        $this->assertStringNotContainsString('data-bx-phone', $oForm->getCode());
        $this->assertSame('text', $oForm->getCodeAPI()['inputs']['phone']['type']);

        $oForm = clone BxDolForm::getObjectInstance('sys_account', 'sys_account_create');
        unset($oForm->aInputs['phone']);
        $this->assertStringNotContainsString('data-bx-phone', $oForm->getCode());
        $this->assertArrayNotHasKey('phone', $oForm->getCodeAPI()['inputs']);
    }
}
