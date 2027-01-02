<?php

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;

require_once dirname(__DIR__, 3) . '/account/BxDolAccountMailTestCase.php';

#[Group('integration')]
class ContactSenderIpTest extends BxDolAccountMailTestCase
{
    public static function notifications(): array
    {
        return [
            'off' => ['', '192.0.2.41', ''],
            'direct' => ['on', '192.0.2.41', '192.0.2.41'],
            'ipv6' => ['on', '2001:db8::55', '2001:db8::55'],
            'trusted proxy' => ['on', '127.0.0.1', '198.51.100.24'],
            'missing' => ['on', '', ''],
        ];
    }

    #[DataProvider('notifications')]
    public function testOnlyTheNotificationReceivesTheResolvedAddress(string $option, string $remote, string $expected): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_contact'))
            $this->markTestSkipped('Contact is not installed');

        $this->bxLoginAsAdmin();
        $module = BxDolModule::getInstance('bx_contact');
        $db = BxDolDb::getInstance();
        $subject = 'Contact test ' . bin2hex(random_bytes(8));
        $server = $_SERVER;
        $settings = new ReflectionProperty(BxDolDb::class, '_aParams');
        $previous = $settings->getValue();
        $object = 'bx_contact_contact';
        $display = 'bx_contact_contact_send';
        $body = 'Contact notification test message.';
        try {
            $this->bxSetParamCache('bx_contact_include_sender_ip', $option);
            $this->bxSetParamCache('sys_trusted_proxies', '');
            $_SERVER['REMOTE_ADDR'] = $remote;
            $_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.24';
            $_POST = [
                'name' => 'Test sender',
                'email' => 'sender@example.org',
                'subject' => $subject,
                'body' => $body,
                'cfc_do_submit' => '1',
            ];
            BxDolForm::unSetObjectInstance($object, $display);
            $form = BxDolForm::getObjectInstance($object, $display, $module->_oTemplate);
            $form->aParams['csrf']['disable'] = true;
            unset($form->aInputs['captcha']);
            BxTestRecordMailAlertsResponse::$aSent = [];
            $result = $module->serviceGetBlockForm();
            $this->assertCount(1, BxTestRecordMailAlertsResponse::$aSent, $form->getFormErrors() ?: 'Expected a notification');
            $mail = BxTestRecordMailAlertsResponse::$aSent[0];
            $this->assertStringContainsString($body, $mail['body']);
            $this->assertSame($body, $db->getOne("SELECT body FROM bx_contact_entries WHERE subject = :subject", ['subject' => $subject]));
            $label = _t('_bx_contact_txt_sender_ip');
            if ($expected !== '') {
                $this->assertStringContainsString($label, $mail['body']);
                $this->assertStringContainsString($expected, $mail['body']);
                $this->assertStringNotContainsString($expected, $mail['subject']);
                $this->assertStringNotContainsString($expected, $result['content']);
            } else {
                $this->assertStringNotContainsString($label, $mail['body']);
                $this->assertStringNotContainsString('0.0.0.0', $mail['body']);
                $this->assertStringNotContainsString('192.0.2.41', $mail['body']);
            }
            if ($expected !== '198.51.100.24')
                $this->assertStringNotContainsString('198.51.100.24', $mail['body']);
        } finally {
            $settings->setValue(null, $previous);
            $_SERVER = $server;
            BxDolForm::unSetObjectInstance($object, $display);
            $db->query("DELETE FROM bx_contact_entries WHERE subject = :subject", ['subject' => $subject]);
        }
    }
}
