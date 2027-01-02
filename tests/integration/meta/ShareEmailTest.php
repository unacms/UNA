<?php

use PHPUnit\Framework\Attributes\Group;

class ShareEmailCapture extends BxDolAlertsResponse
{
    public static array $message = [];

    public function response($oAlert)
    {
        $a = $oAlert->aExtras;
        self::$message = [$a['subject'], $a['body'], $a['html']];
        $oAlert->aExtras['override_result'] = true;
    }
}

#[Group('integration')]
class ShareEmailTest extends BxDolIntegrationTestCase
{
    private array $request;

    protected function setUp(): void
    {
        parent::setUp();
        $this->request = [$_GET, $_REQUEST, $_SERVER['REQUEST_METHOD'] ?? null];
        $_GET = $_POST = $_REQUEST = [];
        $_SERVER['REQUEST_METHOD'] = 'GET';
    }

    protected function tearDown(): void
    {
        [$_GET, $_REQUEST, $sMethod] = $this->request;
        if ($sMethod === null)
            unset($_SERVER['REQUEST_METHOD']);
        else
            $_SERVER['REQUEST_METHOD'] = $sMethod;
        parent::tearDown();
    }

    private function popup(string $sUrl): string
    {
        $_GET['url'] = $sUrl;
        ob_start();
        try {
            BxDolPage::getObjectInstance('sys_home')->performActionShareEmail();
            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    public function testMemberOnlyMenuAndLocalPage(): void
    {
        // A preceding API request may have cached the app version of this menu.
        unset($GLOBALS['bxDolClasses']['BxDolMenu!sys_social_sharing']);
        $this->bxBecomeGuest();
        $oMenu = BxDolMenu::getObjectInstance('sys_social_sharing');
        $sUrl = BX_DOL_URL_ROOT . 'page.php?i=about';
        $this->assertNotContains('social-sharing-email', $oMenu->getMenuItemsNames());
        $this->assertStringNotContainsString('share_recipient', $this->popup($sUrl));

        $this->bxLoginAsUser();
        $this->assertContains('social-sharing-email', $oMenu->getMenuItemsNames());
        $this->assertStringContainsString('share_recipient', $this->popup($sUrl . '#team'));
        $sHtml = $this->popup($sUrl . '&token=drop-me');
        $this->assertStringContainsString('share_recipient', $sHtml);
        $this->assertStringContainsString(_t('_sys_share_email_intro'), $sHtml);
        $this->assertStringNotContainsString('drop-me', $sHtml);
        foreach (['https://example.test/page.php?i=about', BX_DOL_URL_ROOT . 'page.php?i=no-such-page-uri',
            $sUrl . '&id[]=1', $sUrl . '&id=1', BX_DOL_URL_ROOT . 'login.php?i=about'] as $sInvalid)
            $this->assertStringNotContainsString('share_recipient', $this->popup($sInvalid));
    }

    public function testMailTransportReceivesLiteralText(): void
    {
        new BxDolAlerts('system', 'phpunit_init', 0, 0);
        $oCache = new ReflectionProperty(BxDolAlerts::class, '_aCacheData');
        $aCache = $aBackup = $oCache->getValue();
        $sId = 'phpunit_share_mail';
        $aCache['handlers'][$sId] = [
            'name' => $sId, 'class' => ShareEmailCapture::class, 'active' => 1,
            'file' => 'tests/integration/meta/ShareEmailTest.php', 'service_call' => '',
        ];
        $aCache['alerts']['system']['check_send_mail'] = [];
        $aCache['alerts']['system']['before_send_mail'] = [$sId];
        $oCache->setValue(null, $aCache);
        try {
            $sSubject = 'Testing {share_body} <bx_url_root /> &amp; "quotes"';
            $sBody = "I'm testing \"A & B\" <tag> {site_title} {dol_options}\npage.php?i=view-post&id=5";
            $oForm = new BxBaseFormShareEmail('sys_home', BX_DOL_URL_ROOT . 'about');
            $oSend = new ReflectionMethod($oForm, 'deliverShare');
            $oSend->invoke($oForm, 'share-test@example.test', $sSubject, $sBody);
            $this->assertSame([$sSubject, $sBody, false], ShareEmailCapture::$message);
        } finally {
            ShareEmailCapture::$message = [];
            $oCache->setValue(null, $aBackup);
        }
    }

    public function testOnlyValidSubmissionsConsumeTheHourlyAllowance(): void
    {
        $this->bxLoginAsUser();
        $iProfile = bx_get_logged_profile_id();
        $iAction = BxDolAcl::getInstance()->getMembershipActionId('share by email', 'system');
        $this->assertGreaterThan(0, $iAction);
        $oDb = BxDolAclQuery::getInstance();
        $aTrack = $oDb->getActionTrack($iAction, $iProfile);
        $sDelete = 'DELETE FROM `sys_acl_actions_track` WHERE `IDAction` = :action AND `IDMember` = :profile';
        $aParams = ['action' => $iAction, 'profile' => $iProfile];
        $sUrl = BX_DOL_URL_ROOT . 'about';
        $oDb->query($sDelete, $aParams);
        try {
            $oCapture = new ArrayObject();
            $submit = function (array $aChanges = []) use ($oCapture, $sUrl) {
                $_POST = $aChanges + [
                    'share_send' => '1', 'share_recipient' => 'one@example.test', 'share_url' => $sUrl,
                    'share_subject' => 'Custom subject', 'share_message' => 'A short note.',
                    'csrf_token' => (string)BxDolForm::getCsrfToken(),
                ];
                $oForm = new class($oCapture, $sUrl) extends BxBaseFormShareEmail {
                    public function __construct(private ArrayObject $capture, string $sUrl)
                    {
                        parent::__construct('sys_home', $sUrl);
                    }
                    protected function deliverShare(string $sEmail, string $sSubject, string $sBody): void
                    {
                        $this->capture[] = [$sEmail, $sSubject, $sBody];
                    }
                };
                return $oForm->renderShare();
            };

            $submit();
            $_SERVER['REQUEST_METHOD'] = 'POST';
            if (getParam('sys_security_form_token_enable') == 'on')
                $submit(['csrf_token' => 'invalid']);
            $submit(['share_recipient' => 'one@example.test,two@example.test']);
            $submit(['share_subject' => "Title\r\nBcc: other@example.test"]);
            $submit(['share_message' => ['not text']]);
            $submit(['share_message' => str_repeat('a', 1001)]);
            $this->assertCount(0, $oCapture);
            $this->assertEmpty($oDb->getActionTrack($iAction, $iProfile));

            for ($i = 0; $i < 5; $i++)
                $this->assertStringContainsString(_t('_sys_share_email_submitted'), $submit());

            $this->assertSame('one@example.test', $oCapture[0][0]);
            $this->assertSame('Custom subject', $oCapture[0][1]);
            $this->assertStringEndsWith("A short note.\n\n" . $sUrl, $oCapture[0][2]);
            $this->assertStringNotContainsString(_t('_sys_share_email_submitted'), $submit());
            $this->assertCount(5, $oCapture);
            $oDb->updateActionTrack($iAction, $iProfile, 0, time() - 3601);
            $submit();
            $this->assertCount(6, $oCapture);
        } finally {
            $oDb->query($sDelete, $aParams);
            if ($aTrack)
                $oDb->insertActionTarck($iAction, $iProfile, $aTrack['actions_left'], $aTrack['valid_since']);
        }
    }
}
