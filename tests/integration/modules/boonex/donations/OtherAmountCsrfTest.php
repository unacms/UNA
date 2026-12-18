<?php

/**
 * The 'Other' donation amount is typed in a popup, not in a form, so the form token
 * travels with the request: `actionMakeOther` checks it before it creates a plan.
 * Plans the test creates are deleted afterwards.
 */
class OtherAmountCsrfTest extends BxDolIntegrationTestCase
{
    const AMOUNT = 42;

    protected $_oModule;
    protected $_oDb;
    protected $_sTypesTable;
    protected $_sEnableOtherBackup;
    protected $_aGetBackup;
    protected $_aPlanIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_donations'))
            $this->markTestSkipped('bx_donations is not installed');

        if (getParam('sys_security_form_token_enable') != 'on')
            $this->markTestSkipped('Form CSRF tokens are turned off on this site.');

        $this->_oDb = BxDolDb::getInstance();
        $this->_aGetBackup = $_GET;

        $this->_sEnableOtherBackup = (string)getParam('bx_donations_enable_other');
        $this->_oDb->setParam('bx_donations_enable_other', 'on');

        // the module reads the option when it is created, so it needs a fresh instance
        unset($GLOBALS['bxDolClasses']['BxDonationsModule']);
        $this->_oModule = BxDolModule::getInstance('bx_donations');
        $this->_sTypesTable = $this->_oModule->_oConfig->CNF['TABLE_TYPES'];

        $this->_aPlanIds = $this->_planIds();
    }

    protected function tearDown(): void
    {
        if ($this->_oDb) {
            $this->_deletePlans(array_diff($this->_planIds(), $this->_aPlanIds));

            $this->_oDb->setParam('bx_donations_enable_other', $this->_sEnableOtherBackup);
            unset($GLOBALS['bxDolClasses']['BxDonationsModule']);

            $_GET = $this->_aGetBackup;
        }

        parent::tearDown();
    }

    public function testRequestWithoutTokenCreatesNoPlan()
    {
        $aResult = $this->_call(['btype' => 'single', 'amount' => (string)self::AMOUNT]);

        $this->assertSame(_t('_sys_txt_form_submission_error_csrf_expired'), $aResult['msg'] ?? '');
        $this->assertSame([], $this->_newPlans());
    }

    public function testRequestWithWrongTokenCreatesNoPlan()
    {
        $aResult = $this->_call(['btype' => 'single', 'amount' => (string)self::AMOUNT, 'csrf_token' => 'test-wrong-token']);

        $this->assertSame(_t('_sys_txt_form_submission_error_csrf_expired'), $aResult['msg'] ?? '');
        $this->assertSame([], $this->_newPlans());
    }

    public function testRequestWithTokenCreatesPlan()
    {
        $this->bxLoginAsUser();

        $aResult = $this->_call(['btype' => 'single', 'amount' => (string)self::AMOUNT, 'csrf_token' => BxDolForm::getCsrfToken()]);

        $this->assertNotSame(_t('_sys_txt_form_submission_error_csrf_expired'), $aResult['msg'] ?? '');
        $this->assertCount(1, $this->_newPlans());
    }

    public function testGuestWithTokenCreatesNoPlan()
    {
        $aResult = $this->_call(['btype' => 'single', 'amount' => (string)self::AMOUNT, 'csrf_token' => BxDolForm::getCsrfToken()]);

        // a donation is paid by an account, so a guest is sent to the sign in page
        $this->assertArrayHasKey('redirect', $aResult);
        $this->assertNotSame('', $aResult['redirect']);
        $this->assertStringContainsString('login', $aResult['redirect']);
        $this->assertSame([], $this->_newPlans());
    }

    public function testBlockCarriesTheToken()
    {
        $sHtml = $this->_oModule->serviceGetBlockMake();
        $this->assertIsString($sHtml);

        // the block hands the token to the popup request, the action has to accept it
        $this->assertSame(1, preg_match('/"csrf_token":"([a-f0-9]+)"/', $sHtml, $aMatches));
        $this->assertTrue(BxDolForm::isCsrfTokenValid($aMatches[1], false));
    }

    protected function _call(array $aParams)
    {
        $_GET = $aParams;

        ob_start();
        try {
            $this->_oModule->actionMakeOther();
        }
        finally {
            $sJson = ob_get_clean();
        }

        $aResult = json_decode($sJson, true);
        $this->assertIsArray($aResult, 'The action must answer with JSON: ' . $sJson);

        return $aResult;
    }

    protected function _planIds()
    {
        $aRows = $this->_oDb->getAll("SELECT `id` FROM `" . $this->_sTypesTable . "`");

        return array_map('intval', array_column($aRows, 'id'));
    }

    protected function _newPlans()
    {
        return array_values(array_diff($this->_planIds(), $this->_aPlanIds));
    }

    protected function _deletePlans(array $aIds)
    {
        if (empty($aIds))
            return;

        $aPlaceholders = [];
        foreach ($aIds as $iId)
            $aPlaceholders[] = ':id' . $iId;

        $aBindings = [];
        foreach ($aIds as $iId)
            $aBindings['id' . $iId] = $iId;

        $this->_oDb->query("DELETE FROM `" . $this->_sTypesTable . "` WHERE `id` IN (" . implode(',', $aPlaceholders) . ")", $aBindings);
    }
}