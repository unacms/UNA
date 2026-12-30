<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class AccountLocaleTest extends BxDolAccountTestCase
{
    protected function tearDown(): void
    {
        parent::tearDown();
        // Profile 0 resolves to the current account during form checks. The next
        // simulated guest request must not inherit that request's membership.
        if (!isLogged())
            BxDolAcl::getInstance()->getMemberMembershipInfo(0, 0, true);
    }

    private function submitLocale(array $aAccount, array $aValues): BxTemplFormAccount
    {
        $oForm = $this->bxAccountForm('sys_account_settings_info');
        $_POST = ['name' => $aAccount['name'], 'do_submit' => '1'] + $aValues;
        $oForm->initChecker(BxDolAccountQuery::getInstance()->getInfoById($aAccount['id']));
        if ($oForm->isSubmittedAndValid())
            $oForm->update($aAccount['id']);

        return $oForm;
    }

    public function testDefaultsSaveLegacyClientAndReset(): void
    {
        $aAccount = $this->bxCreateLifecycleAccount();
        $iId = $aAccount['id'];
        $oDb = BxDolAccountQuery::getInstance();
        $oLanguages = BxDolLanguages::getInstance();
        $sLanguage = $oLanguages->getSystemLangName();
        $this->assertSame('', $oDb->getInfoById($iId)['preferred_language']);
        $this->assertSame('', BxDolAccount::getPreferredTimezone());

        $oForm = $this->submitLocale($aAccount, ['preferred_language' => $sLanguage, 'preferred_timezone' => 'Asia/Kathmandu']);
        $this->assertTrue($oForm->isSubmittedAndValid(), $oForm->getFormErrors());
        $this->assertSame('Asia/Kathmandu', BxDolAccount::getPreferredTimezone());
        $this->bxSubmitInfoForm($iId, 'Renamed User');
        $oDb->updateLoggedIn($iId);
        $aSaved = $oDb->getInfoById($iId);
        $this->assertSame('Renamed User', $aSaved['name']);
        $this->assertSame('Asia/Kathmandu', $aSaved['preferred_timezone']);
        $this->assertSame($sLanguage, $aSaved['preferred_language']);
        $this->assertSame($oLanguages->getLangId($sLanguage), (int)$aSaved['lang_id']);

        $oForm = $this->submitLocale($aAccount, ['preferred_language' => '', 'preferred_timezone' => '']);
        $this->assertTrue($oForm->isSubmittedAndValid());
        $this->assertSame('', $oDb->getInfoById($iId)['preferred_language']);
        $this->assertSame('', BxDolAccount::getPreferredTimezone());
    }

    public function testHiddenFieldCannotOverrideExistingTimeZone(): void
    {
        $aAccount = $this->bxCreateLifecycleAccount();
        $this->assertTrue($this->submitLocale($aAccount, ['preferred_timezone' => 'UTC'])->isSubmittedAndValid());
        $oForm = $this->bxAccountForm('sys_account_settings_info');
        unset($oForm->aInputs['preferred_timezone']);
        $_POST = ['name' => 'Account Renamed', 'do_submit' => '1', 'preferred_timezone' => 'Asia/Tokyo'];
        $oForm->initChecker(BxDolAccountQuery::getInstance()->getInfoById($aAccount['id']));
        $this->assertTrue($oForm->isSubmittedAndValid());
        $oForm->update($aAccount['id']);
        $this->assertSame('UTC', BxDolAccount::getPreferredTimezone());
    }

    public function testBrowserChoiceLeavesSavedLanguageIntact(): void
    {
        $aAccount = $this->bxCreateLifecycleAccount();
        $oLanguages = BxDolLanguages::getInstance();
        $sDefault = $oLanguages->getSystemLangName();
        $this->assertTrue($this->submitLocale($aAccount, ['preferred_language' => $sDefault])->isSubmittedAndValid());
        $aLanguages = BxDolLanguagesQuery::getInstance()->getSwitcherLanguages();
        unset($aLanguages[$sDefault]);
        $sTemporary = array_key_first($aLanguages) ?? $sDefault;
        $sKey = 'lang_override_' . $aAccount['id'];
        $aGet = $_GET;
        try {
            $_GET['lang'] = $sTemporary;
            $this->assertSame($sTemporary, $oLanguages->getCurrentLangName());
            unset($_GET['lang']);
            $this->assertSame($sTemporary, BxDolSession::getInstance()->getValue($sKey));
            $this->assertSame($sTemporary, $oLanguages->getCurrentLangName(false));
            $aInfo = BxDolAccountQuery::getInstance()->getInfoById($aAccount['id']);
            $this->assertSame($sDefault, $aInfo['preferred_language']);
            $this->assertSame($oLanguages->getLangId($sDefault), (int)$aInfo['lang_id']);
        }
        finally {
            $_GET = $aGet;
            BxDolSession::getInstance()->unsetValue($sKey);
        }
    }

    public function testRejectsUnknownLanguageAndInvalidTimeZones(): void
    {
        $aAccount = $this->bxCreateLifecycleAccount();
        foreach ([['preferred_language' => 'unknown-lang'], ['preferred_timezone' => '+02:00'], ['preferred_timezone' => ['UTC']]] as $aValues) {
            $oForm = $this->submitLocale($aAccount, $aValues);
            $this->assertTrue($oForm->isSubmitted());
            $this->assertFalse($oForm->isSubmittedAndValid());
            $this->assertNotEmpty($oForm->aInputs[array_key_first($aValues)]['error']);
        }
    }

    public function testNewEventDefaultPreservesExistingAndConfiguredZones(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_events'))
            $this->markTestSkipped('Events is not installed.');

        $aAccount = $this->bxCreateLifecycleAccount();
        $this->assertTrue($this->submitLocale($aAccount, ['preferred_timezone' => 'Europe/Paris'])->isSubmittedAndValid());
        $_POST = [];
        foreach ([
            ['bx_event_add', [], 'UTC', 'Europe/Paris'],
            ['bx_event_add', [], 'Asia/Tokyo', 'Asia/Tokyo'],
            ['bx_event_add', ['timezone' => 'UTC'], 'UTC', 'UTC'],
            ['bx_event_edit', ['timezone' => 'UTC'], 'UTC', 'UTC'],
        ] as [$sDisplay, $aValues, $sDefault, $sExpected]) {
            BxDolForm::unSetObjectInstance('bx_event', $sDisplay);
            $oForm = BxDolForm::getObjectInstance('bx_event', $sDisplay);
            $oForm->aInputs['timezone']['value'] = $sDefault;
            $oForm->initChecker($aValues);
            $this->assertSame($sExpected, $oForm->aInputs['timezone']['value']);
            $this->assertArrayNotHasKey('data-bx-device-zone', $oForm->aInputs['timezone']['attrs'] ?? []);
            BxDolForm::unSetObjectInstance('bx_event', $sDisplay);
        }
    }
}
