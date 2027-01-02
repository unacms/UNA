<?php

use PHPUnit\Framework\Attributes\Group;

require_once __DIR__ . '/BxDolAccountMailTestCase.php';

#[Group('integration')]
class SubscriberQueueTest extends BxDolAccountMailTestCase
{
    public function testQueuedSubscriberMailFollowsTheOriginalAccountAndConsent(): void
    {
        $account = $this->bxCreateLifecycleAccount();
        $id = $account['id'];
        $email = $account['email'];
        $db = BxDolDb::getInstance();
        $queue = BxDolQueueEmail::getInstance();
        $subject = 'Subscriber queue test';
        $bindings = ['email' => $email, 'subject' => $subject];
        try {
            $db->query("UPDATE `sys_accounts` SET `email_confirmed` = 1, `receive_news` = 1 WHERE `id` = :id", ['id' => $id]);
            BxDolAccount::getInstance($id, true);
            $this->assertTrue($queue->addForSubscriber($id, $email, $subject, 'News {unsubscribe}'));
            $params = $db->getOne("SELECT `params` FROM `sys_queue_email` WHERE `email` = :email AND `subject` = :subject", $bindings);
            $this->assertNotEmpty($params);
            $before = count($this->bxMailsTo($email));
            $this->assertTrue($this->bxCallProtected($queue, '_send', $email, $subject, 'News {unsubscribe}', $params));
            $messages = $this->bxMailsTo($email);
            $this->assertCount($before + 1, $messages);
            $this->assertStringNotContainsString('{unsubscribe}', $messages[$before]['body']);
            $this->assertStringContainsString('href=', $messages[$before]['body']);

            // The queue removes these cancelled items instead of retrying them forever.
            $db->query("UPDATE `sys_profiles` SET `status` = 'suspended' WHERE `account_id` = :id AND `type` = 'system'", ['id' => $id]);
            $this->assertTrue($this->bxCallProtected($queue, '_send', $email, $subject, 'News', $params));
            $this->assertCount($before + 1, $this->bxMailsTo($email), 'Suspension must also stop already queued mail.');
            $db->query("UPDATE `sys_profiles` SET `status` = 'active' WHERE `account_id` = :id AND `type` = 'system'", ['id' => $id]);
            $other = 'other-' . $email;
            $this->assertTrue($this->bxCallProtected($queue, '_send', $other, $subject, 'News', $params));
            $this->assertEmpty($this->bxMailsTo($other));
            $db->query("UPDATE `sys_accounts` SET `receive_news` = 0 WHERE `id` = :id", ['id' => $id]);
            $this->assertTrue($this->bxCallProtected($queue, '_send', $email, $subject, 'News', $params));
            $this->assertCount($before + 1, $this->bxMailsTo($email));
        } finally {
            $db->query("DELETE FROM `sys_queue_email` WHERE `email` = :email AND `subject` = :subject", $bindings);
        }
    }

    public function testOrdinaryQueueEntriesRetainTheirPositionalArguments(): void
    {
        $email = bin2hex(random_bytes(8)) . '@example.test';
        $queue = BxDolQueueEmail::getInstance();
        $db = BxDolDb::getInstance();
        $args = [0, [], BX_EMAIL_SYSTEM, 'html', false, []];
        try {
            $this->assertTrue($queue->add($email, 'Test', 'Ordinary', ...$args));
            $params = $db->getOne("SELECT `params` FROM `sys_queue_email` WHERE `email` = :email", ['email' => $email]);
            $this->assertSame(serialize($args), $params);
            $this->assertTrue($this->bxCallProtected($queue, '_send', $email, 'Test', 'Ordinary', $params));
            $this->assertCount(1, $this->bxMailsTo($email));
        } finally {
            $db->query("DELETE FROM `sys_queue_email` WHERE `email` = :email", ['email' => $email]);
        }
    }
}
