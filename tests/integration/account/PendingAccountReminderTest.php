<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class PendingAccountReminderTest extends BxDolIntegrationTestCase
{
    private array $original = [];
    private array $params = [];
    private int $id;

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_accounts'))
            $this->markTestSkipped('Accounts is not installed.');

        $this->id = (int)$this->bxAccount('user')->id();
        $this->params = (new ReflectionProperty(BxDolDb::class, '_aParams'))->getValue();
        $db = BxDolDb::getInstance();
        $this->original = $db->getRow("SELECT a.name, a.added, a.email_confirmed, a.phone_confirmed, p.status
            FROM sys_accounts a JOIN sys_profiles p ON p.account_id = a.id AND p.type = 'system'
            WHERE a.id = :id", ['id' => $this->id]);
        $this->assertNotEmpty($this->original);

        $this->setAccount(['name' => 'Sam <example>', 'added' => time() - 172800, 'email_confirmed' => 1, 'phone_confirmed' => 0, 'status' => 'pending']);
    }

    private function setAccount(array $fields): void
    {
        BxDolDb::getInstance()->query("UPDATE sys_accounts a JOIN sys_profiles p ON p.account_id = a.id AND p.type = 'system'
            SET a.name = :name, a.added = :added, a.email_confirmed = :email_confirmed, a.phone_confirmed = :phone_confirmed, p.status = :status
            WHERE a.id = :id", $fields + ['id' => $this->id]);
        BxDolDb::getInstance()->cleanMemoryAll();
        BxDolAccount::getInstance($this->id, true);
    }

    protected function tearDown(): void
    {
        if ($this->original) {
            (new ReflectionProperty(BxDolDb::class, '_aParams'))->setValue(null, $this->params);
            $this->setAccount($this->original);
        }
        parent::tearDown();
    }

    private function reminder(string $frequency, int $weekday, string $confirmation = BX_ACCOUNT_CONFIRMATION_EMAIL): string
    {
        (new ReflectionProperty(BxDolDb::class, '_aParams'))->setValue(null, [
            'enable_notification_account' => '',
            'sys_account_pending_reminder' => $frequency,
            'sys_account_confirmation_type' => $confirmation,
        ] + $this->params);

        $cron = new class extends BxDolCronAccount {
            public string $body = '';

            protected function notifyStaff($template, $pending = false)
            {
                if ($pending)
                    $this->body = $template['Body'];
            }
        };
        (new ReflectionMethod($cron, 'processAccountNotifications'))->invoke($cron, $weekday);
        return $cron->body;
    }

    public function testReminderIsIndependentOfYesterdaysSignups(): void
    {
        $this->assertSame('', $this->reminder('off', 1));
        $this->assertSame('', $this->reminder('weekly', 2));
        $this->assertSame('', $this->reminder('unexpected', 1));
        foreach ([$this->reminder('weekly', 1), $this->reminder('daily', 2)] as $body) {
            $this->assertStringContainsString('Sam &lt;example&gt;', $body);
            $this->assertStringContainsString('filter1=pending', $body);
            $this->assertStringNotContainsString($this->bxTestEmail('user'), $body);
        }
    }

    public function testConfirmationPolicyAndSystemStatusAreRespected(): void
    {
        $this->assertStringNotContainsString('Sam &lt;example&gt;', $this->reminder('daily', 1, BX_ACCOUNT_CONFIRMATION_PHONE));
        $this->assertStringNotContainsString('Sam &lt;example&gt;', $this->reminder('daily', 1, BX_ACCOUNT_CONFIRMATION_EMAIL_PHONE));
        $this->assertStringContainsString('Sam &lt;example&gt;', $this->reminder('daily', 1, BX_ACCOUNT_CONFIRMATION_EMAIL_OR_PHONE));
        foreach (['active', 'suspended'] as $status) {
            $this->setAccount(['name' => 'Sam <example>', 'status' => $status, 'email_confirmed' => 1] + $this->original);
            $this->assertStringNotContainsString('Sam &lt;example&gt;', $this->reminder('daily', 1));
        }
    }
}
