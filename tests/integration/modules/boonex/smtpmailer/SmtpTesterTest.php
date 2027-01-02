<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

class SmtpTesterTest extends BxDolIntegrationTestCase
{
    private array $aOriginal = [];
    private array $aPost;
    private $oModule;

    protected function setUp(): void
    {
        parent::setUp();
        $this->aPost = $_POST;
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_smtp'))
            $this->markTestSkipped('SMTP Mailer is not installed.');

        $this->bxLoginAsAdmin();
        $this->oModule = $this->getMockBuilder(get_class(BxDolModule::getInstance('bx_smtp')))
            ->disableOriginalConstructor()->onlyMethods(['createMailer', 'log'])->getMock();
        foreach (['bx_smtp_on', 'bx_smtp_test_mode', 'bx_smtp_oauth_on', 'bx_smtp_test_email', 'sys_security_form_token_enable'] as $sName)
            $this->aOriginal[$sName] = getParam($sName);
        setParam('bx_smtp_on', '');
        setParam('bx_smtp_test_mode', '');
        setParam('bx_smtp_oauth_on', '');
        setParam('sys_security_form_token_enable', 'on');
        $_POST = [
            'tester_submit' => '1', 'csrf_token' => BxDolForm::getCsrfToken(),
            'recipient' => 'recipient@example.com', 'subject' => 'Test subject',
            'body' => 'Test body', 'html' => 'on',
        ];
    }

    protected function tearDown(): void
    {
        $_POST = $this->aPost;
        foreach ($this->aOriginal as $sName => $sValue)
            setParam($sName, $sValue);
        parent::tearDown();
    }

    private function mockDelivery(): PHPMailer
    {
        $oMailer = $this->getMockBuilder(PHPMailer::class)->setConstructorArgs([true])->onlyMethods(['send'])->getMock();
        $this->oModule->expects($this->once())->method('createMailer')->willReturn($oMailer);
        return $oMailer;
    }

    public function testTesterUsesSmtpAndHonorsTestAddressWithSiteSmtpOff(): void
    {
        setParam('bx_smtp_test_email', 'sink@example.com');
        setParam('bx_smtp_test_mode', 'on');
        $oMailer = $this->mockDelivery();
        $oMailer->expects($this->once())->method('send')->willReturn(true);
        $this->assertStringContainsString(_t('_bx_smtp_send_ok'), $this->oModule->formTester());
        $this->assertSame('smtp', $oMailer->Mailer);
        $this->assertSame('sink@example.com', $oMailer->getToAddresses()[0][0]);
        $this->assertSame('text/html', $oMailer->ContentType);
        $this->assertStringContainsString('Test body', $oMailer->AltBody);
        $this->assertNotSame('on', getParam('bx_smtp_on'));
    }

    public function testFailedSmtpReportsFailure(): void
    {
        unset($_POST['html']);
        $oMailer = $this->mockDelivery();
        $oMailer->expects($this->once())->method('send')->willThrowException(new MailException('Test error'));
        $this->assertStringContainsString(_t('_bx_smtp_send_fail'), $this->oModule->formTester());
        $this->assertSame('smtp', $oMailer->Mailer);
        $this->assertSame('text/plain', $oMailer->ContentType);
    }

    public function testInvalidTokenDoesNotSend(): void
    {
        $_POST['csrf_token'] = 'invalid';
        $this->oModule->expects($this->never())->method('createMailer');
        $this->assertStringNotContainsString(_t('_bx_smtp_send_ok'), $this->oModule->formTester());
    }

    public function testOrdinaryServiceStillUsesConfiguredTransport(): void
    {
        $oMailer = $this->mockDelivery();
        $oMailer->expects($this->once())->method('send')->willReturn(true);
        $this->assertTrue($this->oModule->serviceSend('normal@example.com', 'Subject', 'Body', '', '', false));
        $this->assertSame('mail', $oMailer->Mailer);
    }

    public function testEnabledServiceStillUsesSmtpAndCustomHeaders(): void
    {
        setParam('bx_smtp_on', 'on');
        $oMailer = $this->mockDelivery();
        $oMailer->expects($this->once())->method('send')->willReturn(true);
        $this->assertTrue($this->oModule->serviceSend('normal@example.com', 'Subject', 'Body', '', '', false, [], [
            'From' => 'Tester <sender@example.com>', 'X-Trace' => 'trace',
        ]));
        $this->assertSame('smtp', $oMailer->Mailer);
        $this->assertSame('sender@example.com', $oMailer->From);
        $this->assertSame('Tester', $oMailer->FromName);
        $this->assertContains(['X-Trace', 'trace'], $oMailer->getCustomHeaders());
    }

    public function testNoValidRecipientDoesNotSend(): void
    {
        $_POST['recipient'] = 'invalid';
        $this->oModule->expects($this->never())->method('createMailer');
        $this->assertStringContainsString(_t('_bx_smtp_send_fail'), $this->oModule->formTester());
    }
}
