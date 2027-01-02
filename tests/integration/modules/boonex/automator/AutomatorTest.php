<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class AutomatorTest extends BxDolIntegrationTestCase
{
    private const STAMP = 1000000000;
    private $db;
    private $cron;
    private array $accounts = [];
    private array $saved = [];

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_automator')) {
            $this->markTestSkipped('Automator is not enabled.');
        }
        $module = BxDolModule::getInstance('bx_automator');
        bx_import('Cron', $module->_aModule);
        $this->cron = new BxAutomatorCron();
        $db = $module->_oDb;
        $this->assertEmpty($db->getOne("SELECT `id` FROM `sys_accounts`
            WHERE `added` BETWEEN 999999995 AND 1000000010 OR `logged` BETWEEN 999999995 AND 1000000010 LIMIT 1"));
        $this->saved = $db->getAll("SELECT * FROM `bx_automator_progress`");
        $this->db = $db;
        $db->query("DELETE FROM `bx_automator_progress`");
    }

    protected function tearDown(): void
    {
        try {
            if ($this->db) {
                foreach ($this->accounts as $id => $email) {
                    $this->db->query("DELETE FROM `sys_queue_email` WHERE `email` = :email", ['email' => $email]);
                    $this->db->query("DELETE FROM `sys_sessions` WHERE `user_id` = :id", ['id' => $id]);
                    $this->db->query("DELETE FROM `sys_profiles` WHERE `account_id` = :id", ['id' => $id]);
                    $this->db->query("DELETE FROM `sys_accounts` WHERE `id` = :id", ['id' => $id]);
                }
                $this->db->query("DELETE FROM `bx_automator_progress`");
                foreach ($this->saved as $row) {
                    $this->db->query("INSERT INTO `bx_automator_progress` SET " . $this->db->arrayToSQL($row));
                }
            }
        } finally {
            parent::tearDown();
        }
    }

    private function account(array $changes = [], string $status = 'active'): int
    {
        $values = $changes + [
            'email' => bin2hex(random_bytes(8)) . '@example.test',
            'email_confirmed' => 1, 'receive_news' => 1, 'name' => 'Automator',
            'profile_id' => 0, 'password' => '', 'salt' => '', 'ip' => '', 'referred' => '',
            'added' => self::STAMP, 'logged' => self::STAMP,
        ];
        $this->assertEquals(1, $this->db->query("INSERT INTO `sys_accounts` SET " . $this->db->arrayToSQL($values)));
        $id = (int)$this->db->lastId();
        $this->accounts[$id] = $values['email'];
        $this->db->query("INSERT INTO `sys_profiles` (`account_id`, `content_id`, `type`, `status`)
            VALUES (:id, :content, 'system', :status)", ['id' => $id, 'content' => $id, 'status' => $status]);
        return $id;
    }

    private function tick(string $rule = 'welcome', int $offset = 0, int $limit = 20, int $days = 1): void
    {
        $this->bxCallProtected($this->cron, 'runRule', $this->db, $rule, $days, $limit, self::STAMP + 86400 + $offset);
    }

    private function queued(): array
    {
        return $this->db->getAll("SELECT * FROM `sys_queue_email` WHERE `email` IN (" .
            $this->db->implode_escape(array_values($this->accounts)) . ") ORDER BY `id`");
    }

    public function testRuleFailureStillRunsTheOtherRuleAndFailsTheJob(): void
    {
        $cron = new class extends BxAutomatorCron {
            public array $runs = [];

            protected function runRule($oDb, $sRule, $iDays, $iLimit, $iNow)
            {
                $this->runs[] = $sRule;
                if ($sRule === 'welcome') {
                    throw new RuntimeException('Invalid welcome template');
                }
            }
        };
        try {
            $cron->processing();
            $this->fail('Cron must report the failed rule.');
        } catch (RuntimeException $error) {
            $this->assertSame('Invalid welcome template', $error->getMessage());
        }
        $this->assertSame(['welcome', 'inactive'], $cron->runs);
    }

    public function testTiedEventsRespectBatchAndCannotBeClaimedTwice(): void
    {
        $first = $this->account();
        $second = $this->account();
        $this->tick(offset: -1);
        $this->tick(offset: -1);
        $this->assertSame([], $this->queued());
        $previous = $this->db->getProgress('welcome');
        $this->tick(limit: 1);
        $this->assertSame([$this->accounts[$first]], array_column($this->queued(), 'email'));
        $this->assertFalse($this->db->advance($previous, self::STAMP, $first));
        $this->tick(limit: 1);
        $this->tick();
        $messages = $this->queued();
        $this->assertSame([$this->accounts[$first], $this->accounts[$second]], array_column($messages, 'email'));
        $this->assertStringContainsString('{unsubscribe}', $messages[0]['body']);
        $this->assertStringContainsString(BX_DOL_URL_ROOT, $messages[0]['body']);
        $this->assertStringNotContainsString('{site_name}', $messages[0]['subject']);
        $params = unserialize($messages[0]['params'], ['allowed_classes' => false]);
        $this->assertSame($first, $params['subscriber']);
        $this->assertSame(BX_EMAIL_MASS, $params['args'][2]);
    }

    public function testConsentStatusAndQueueAddressLimits(): void
    {
        $this->account(['receive_news' => 0]);
        $this->account(['email_confirmed' => 0]);
        $this->account(['locked' => 1]);
        $this->account([], 'suspended');
        $this->account([], 'pending');
        $this->account(['email' => str_repeat('a', 52) . '@example.test']);
        $this->account(['email' => '"a,b"@example.test']);
        $eligible = $this->account();
        $this->tick();
        $this->tick();
        $this->assertSame([$this->accounts[$eligible]], array_column($this->queued(), 'email'));
    }

    public function testDisabledTimeAndChangedDelaysDoNotReplay(): void
    {
        $this->account(['added' => self::STAMP - 1]);
        $this->account();
        $this->tick(days: 0);
        $this->tick(days: 0);
        $this->tick();
        $this->assertSame([], $this->queued());
        $this->tick();
        $this->assertCount(1, $this->queued());
        $this->tick(days: 2);
        $this->tick(offset: 86400, days: 2);
        $this->tick(days: 0);
        $this->account(['added' => self::STAMP + 1]);
        $this->tick(offset: 2);
        $this->tick(offset: 3);
        $this->assertCount(1, $this->queued());
    }

    public function testInactivityRequiresNoRecentActivityAndRearmsAfterSignIn(): void
    {
        $id = $this->account();
        $this->account(['active' => self::STAMP + 1]);
        $online = $this->account();
        $this->db->query("INSERT INTO `sys_sessions` (`id`, `user_id`, `date`) VALUES (:sid, :id, :stamp)",
            ['sid' => bin2hex(random_bytes(16)), 'id' => $online, 'stamp' => self::STAMP + 1]);
        $this->tick('inactive');
        $this->tick('inactive');
        $this->tick('inactive');
        $this->assertSame([$this->accounts[$id]], array_column($this->queued(), 'email'));
        $this->db->query("UPDATE `sys_accounts` SET `logged` = :stamp WHERE `id` = :id", ['id' => $id, 'stamp' => self::STAMP + 3]);
        $this->assertEmpty($this->db->getRecipient('inactive', $id, self::STAMP, self::STAMP));
        $this->tick('inactive', 3);
        $this->assertCount(2, $this->queued());
    }
}
