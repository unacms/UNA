<?php

use PHPUnit\Framework\Attributes\Group;

require_once __DIR__ . '/BxDolAccountMailTestCase.php';

/**
 * Emails about the account read as letters to a person: "Reset your password" says how long its link works
 * (sys_account_reset_password_key_lifetime), "Profile activated" greets the member and says the profile was approved,
 * and deleting one's own account sends "Your account was deleted" and leaves a notice for the next page, which a guest sees.
 */
#[Group('integration')]
class AccountEmailsTest extends BxDolAccountMailTestCase
{
    private $_sLifetimeBackup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->_sLifetimeBackup = getParam('sys_account_reset_password_key_lifetime');
    }

    protected function tearDown(): void
    {
        $this->bxSetParamCache('sys_account_reset_password_key_lifetime', $this->_sLifetimeBackup);
        unset($_COOKIE[BxDolInformer::NEXT_PAGE_COOKIE]);
        parent::tearDown();
    }

    public function testResetPasswordEmailSaysHowLongTheLinkWorks(): void
    {
        $this->bxSetParamCache('sys_account_reset_password_key_lifetime', '259200');
        $this->assertSame(259200, bx_get_reset_password_key_lifetime());

        $aTemplate = BxDolEmailTemplates::getInstance()->parseTemplate('t_Forgot', ['name' => 'Ann', 'email' => 'ann@example.com', 'forgot_password_url' => 'https://example.com/reset']);
        $this->assertIsArray($aTemplate);
        $this->assertStringContainsString('72', $aTemplate['Body'], 'Three days are 72 hours.');
        $this->assertStringNotContainsString('{reset_password_link_hours}', $aTemplate['Body']);

        $this->bxSetParamCache('sys_account_reset_password_key_lifetime', '');
        $this->assertSame(86400, bx_get_reset_password_key_lifetime(), 'An empty setting is a day, as bx_get_reset_password_key takes it.');
    }

    public function testResetPasswordEmailTextInLanguageFile(): void
    {
        $s = file_get_contents(BX_DIRECTORY_PATH_ROOT . 'modules/boonex/english/data/langs/system/en.xml');
        $this->assertMatchesRegularExpression('/name="_sys_et_txt_body_forgot"><!\[CDATA\[[^\]]*To choose a new password, open this link:[^\]]*\{reset_password_link_hours\} hours/s', $s);
        $this->assertStringNotContainsString('Click the link below to reset your password, please:', $s);
    }

    public function testProfileActivatedEmailGreetsAndSaysApproved(): void
    {
        $a = $this->bxCreateLifecycleAccount('Approved Member');

        $aTemplate = BxDolEmailTemplates::getInstance()->parseTemplate('t_ChangeStatusActive', [], $a['id'], $a['profile_id']);
        $this->assertIsArray($aTemplate);

        $sName = BxDolProfile::getInstance($a['profile_id'])->getDisplayName();
        $this->assertStringContainsString($sName, $aTemplate['Body'], 'The letter greets the member by name.');
        $this->assertStringContainsString(BxDolProfile::getInstance($a['profile_id'])->getUrl(), $aTemplate['Body']);
        $this->assertStringNotContainsString('{profile_name}', $aTemplate['Body']);

        $s = file_get_contents(BX_DIRECTORY_PATH_ROOT . 'modules/boonex/english/data/langs/system/en.xml');
        $this->assertMatchesRegularExpression('/name="_sys_et_txt_body_profile_change_status_active"><!\[CDATA\[[^\]]*Hello \{profile_name\}[^\]]*has been approved/s', $s);
    }

    public function testDeletingOwnAccountSendsAnEmail(): void
    {
        $this->assertNotEmpty(BxDolEmailTemplates::getInstance()->getTemplate('t_AccountDeleted'), 'sys_email_templates has the letter (install SQL and migration).');

        $a = $this->bxCreateLifecycleAccount('Leaving Member');
        BxTestRecordMailAlertsResponse::$aSent = [];

        $this->assertTrue((bool)$a['account']->sendAccountDeletedEmail());

        $aSent = $this->bxMailsTo($a['email']);
        $this->assertCount(1, $aSent);
        $this->assertSame($this->bxTemplateSubject('t_AccountDeleted'), $aSent[0]['subject']);
        $this->assertStringContainsString($a['email'], $aSent[0]['body'], 'The letter names the address that no longer signs in.');
        $this->assertStringNotContainsString('{name}', $aSent[0]['body']);
    }

    public function testNextPageNoticeIsShownOnceAndOnlyForKnownIds(): void
    {
        $this->assertFalse(BxDolInformer::addNextPage('anything-else'), 'Only listed messages can be left for the next page.');
        $this->assertArrayHasKey('sys-account-deleted', BxDolInformer::getNextPageMessages());

        $this->bxBecomeGuest();
        $oInformer = BxDolInformer::getInstance(BxDolTemplate::getInstance());

        $_COOKIE[BxDolInformer::NEXT_PAGE_COOKIE] = 'sys-account-deleted';
        $sHtml = @$oInformer->display();
        $this->assertStringContainsString(_t('_DELETE_SUCCESS'), $sHtml, 'The guest home page says the account was deleted.');
        $this->assertArrayNotHasKey(BxDolInformer::NEXT_PAGE_COOKIE, $_COOKIE, 'The notice is shown once.');
        $oInformer->remove('sys-account-deleted');

        $_COOKIE[BxDolInformer::NEXT_PAGE_COOKIE] = '<b>text</b>';
        $sHtml = (string)@$oInformer->display();
        $this->assertStringNotContainsString('<b>text</b>', $sHtml, 'The cookie names a message, it never carries text.');
    }
}
