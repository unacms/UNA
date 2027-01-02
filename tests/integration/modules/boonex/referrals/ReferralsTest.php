<?php

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestWith;

class BxReferralsContactDenied extends BxDolAlertsResponse
{
    public function response($alert)
    {
        $alert->aExtras['override_result'] = 'denied';
    }
}

#[Group('integration')]
class ReferralsTest extends BxDolIntegrationTestCase
{
    private $module;
    private $db;
    private $members;
    private int $viewer;
    private int $other;
    private int $group;
    private int $content = 0;
    private array $params = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->params = $_GET;
        $modules = BxDolModuleQuery::getInstance();
        if (!$modules->isEnabledByName('bx_groups') || !$modules->isEnabledByName('bx_referrals')) {
            $this->markTestSkipped('Groups or Business referrals is not installed.');
        }
        $this->module = BxDolModule::getInstance('bx_referrals');
        $this->db = $this->module->_oDb;
        $this->bxLoginAsUser();
        $this->viewer = (int)bx_get_logged_profile_id();
        $this->other = (int)BxDolProfile::getInstanceByAccount($this->bxAccount('admin')->id())->id();
        $result = bx_srv('bx_groups', 'entity_add_forcedly', [$this->other, [
            'group_name' => 'Networking ' . bin2hex(random_bytes(6)), 'allow_view_to' => BX_DOL_PG_ALL,
        ]]);
        $this->content = (int)($result['content']['id'] ?? 0);
        $this->group = (int)($result['content']['profile_id'] ?? 0);
        $this->assertGreaterThan(0, $this->group);
        $profile = BxDolProfile::getInstance($this->group);
        if (!$profile->isActive()) {
            $profile->activate(BX_PROFILE_ACTION_AUTO, $this->group, false);
            BxDolProfile::getInstance($this->group, true);
        }
        $this->members = BxDolConnection::getObjectInstance('bx_groups_fans');
        $this->assertTrue((bool)$this->members->isConnected($this->other, $this->group, true));
        $_GET = ['group' => $this->group];
    }

    protected function tearDown(): void
    {
        $_GET = $this->params;
        if ($this->content && BxDolModuleQuery::getInstance()->isEnabledByName('bx_groups')) {
            $this->db->removeProfile($this->group);
            BxDolModule::getInstance('bx_groups')->serviceDeleteEntity($this->content);
        }
        parent::tearDown();
    }

    private function joinGroup(): void
    {
        if (!$this->members->isConnected($this->viewer, $this->group, true)) {
            $this->members->addConnection($this->viewer, $this->group);
            $this->members->addConnection($this->group, $this->viewer);
        }
        BxDolDb::getInstance()->cleanMemoryAll();
        BxDolService::cleanMemoryCache();
        $this->assertTrue((bool)$this->members->isConnected($this->viewer, $this->group, true));
    }

    private function form(): array
    {
        return ['recipient' => $this->other, 'title' => 'Design work', 'details' => 'Private <b>text</b>',
            'consent' => '1', 'request_id' => bin2hex(random_bytes(16)), 'referral_action' => 'send'];
    }

    private function change(array $data, bool $allowed = true): string
    {
        return (new ReflectionMethod($this->module, 'change'))->invoke($this->module, $this->viewer, $this->group, $allowed, $data);
    }

    public function testOnlyConfirmedMembersCanBrowseAndTotalsRequireGroupAdmin(): void
    {
        $this->members->addConnection($this->viewer, $this->group);
        $this->assertStringNotContainsString('show=new', $this->module->serviceReferrals());
        $this->joinGroup();
        $this->assertStringContainsString('show=new', $this->module->serviceReferrals());
        $this->assertSame('sentbox', $this->change($this->form()));
        $_GET['show'] = 'totals';
        $html = $this->module->serviceReferrals();
        $this->assertStringNotContainsString('show=totals', $html);
        $this->assertStringNotContainsString('Design work', $html);
        $_GET['show'] = 'sentbox';
        $this->assertStringContainsString('Private &lt;b&gt;text&lt;/b&gt;', $this->module->serviceReferrals());
        $this->bxBecomeGuest();
        $this->assertFalse($this->module->serviceReferrals());
    }

    public function testSubmissionRequiresPermissionConsentAndADistinctRecipient(): void
    {
        $this->joinGroup();
        $form = $this->form();
        $this->assertSame('_bx_referrals_failed', $this->change($form, false));
        foreach ([['consent' => ''], ['title' => []], ['details' => str_repeat('a', 2001)], ['request_id' => '']] as $bad) {
            $this->assertSame('_bx_referrals_invalid', $this->change($bad + $form));
        }
        foreach ([$this->viewer, $this->group] as $other) {
            $this->assertSame('_bx_referrals_failed', $this->change(['recipient' => $other] + $form));
        }
        $submit = new ReflectionMethod($this->module, 'submit');
        $this->assertSame('_bx_referrals_failed', $submit->invoke($this->module, $this->viewer, $this->group, true,
            ['viewer' => $this->other, 'group' => $this->group, 'csrf_token' => BxDolForm::getCsrfToken()] + $form));
        $this->assertSame([], $this->db->totals($this->group));
    }

    public function testRoleChecksReplayProtectionAndTerminalStates(): void
    {
        $this->joinGroup();
        $form = $this->form();
        $this->assertSame('sentbox', $this->change($form));
        $this->assertSame('_bx_referrals_failed', $this->change($form));
        $db = $this->db;
        $inbox = $db->entries($this->group, $this->other, false, 0, 12);
        $this->assertCount(1, $inbox);
        $id = $inbox[0]['id'];
        $this->assertSame([], $db->participants($this->group, $id, $this->group));
        $this->assertFalse($db->transition($this->group, $id, $this->viewer, 'accept'));
        $this->assertFalse($db->transition($this->group, $id, $this->other, 'win'));
        $this->assertFalse($db->transition($this->viewer, $id, $this->other, 'accept'));
        $this->assertTrue($db->transition($this->group, $id, $this->other, 'accept'));
        $this->assertFalse($db->transition($this->group, $id, $this->viewer, 'cancel'));
        $this->assertTrue($db->transition($this->group, $id, $this->other, 'win'));
        $this->assertFalse($db->transition($this->group, $id, $this->other, 'lose'));
        $totals = $db->totals($this->group);
        $this->assertSame(['status', 'total'], array_keys($totals[0]));
        $this->assertSame('won', $totals[0]['status']);
    }

    public function testWithdrawalErasesPrivateDetailsAndPreventsAcceptance(): void
    {
        $this->joinGroup();
        $this->assertSame('sentbox', $this->change($this->form()));
        $row = $this->db->entries($this->group, $this->other, false, 0, 1)[0];
        $this->assertSame('sentbox', $this->change(['referral_action' => 'cancel', 'entry' => $row['id']]));
        $this->assertFalse($this->db->transition($this->group, $row['id'], $this->other, 'accept'));
        $withdrawn = $this->db->entries($this->group, $this->other, false, 0, 1)[0];
        $this->assertSame('withdrawn', $withdrawn['status']);
        $this->assertSame('', $withdrawn['title']);
        $this->assertSame('', $withdrawn['details']);
    }

    public function testRecipientPrivacyDoesNotPreventWithdrawal(): void
    {
        $this->joinGroup();
        $this->assertSame('sentbox', $this->change($this->form()));
        $entry = $this->db->entries($this->group, $this->viewer, true, 0, 1)[0];
        $_GET['show'] = 'sentbox';
        $this->assertStringContainsString('Design work', $this->module->serviceReferrals());
        $property = new ReflectionProperty(BxDolAlerts::class, '_aCacheData');
        $original = $property->getValue();
        $cache = $original;
        $cache['handlers']['deny_contact'] = [
            'active' => 1, 'name' => 'deny_contact', 'class' => BxReferralsContactDenied::class,
            'file' => 'tests/integration/modules/boonex/referrals/ReferralsTest.php',
        ];
        $cache['alerts']['system']['check_allowed_contact'] = ['deny_contact'];
        try {
            $property->setValue(null, $cache);
            BxDolService::cleanMemoryCache();
            $html = $this->module->serviceReferrals();
            $this->assertStringNotContainsString('Design work', $html);
            $this->assertStringNotContainsString('Private', $html);
            $this->assertStringContainsString('value="cancel"', $html);
            $this->assertSame('_bx_referrals_failed', $this->change($this->form()));
            $this->assertSame('sentbox', $this->change(['referral_action' => 'cancel', 'entry' => $entry['id']], false));
            $this->assertSame('', $this->db->entries($this->group, $this->other, false, 0, 1)[0]['details']);
        } finally {
            $property->setValue(null, $original);
            BxDolService::cleanMemoryCache();
        }
    }

    public function testMultilineDetailsUseBrowserLineEndings(): void
    {
        $this->joinGroup();
        $details = str_repeat("A\r\n", 999) . "BC";
        $this->assertSame('sentbox', $this->change(['details' => $details] + $this->form()));
        $row = $this->db->entries($this->group, $this->viewer, true, 0, 1)[0];
        $this->assertSame(2000, get_mb_len($row['details']));
    }

    #[TestWith(['member'])]
    #[TestWith(['group'])]
    #[TestWith(['action'])]
    public function testMemberRemovalClearsBothDirections(string $path): void
    {
        $this->joinGroup();
        $this->assertSame('sentbox', $this->change($this->form()));
        $this->assertTrue($this->db->send($this->group, $this->other, $this->viewer, 'Studio', 'Work', bin2hex(random_bytes(16))));
        match ($path) {
            'member' => $this->members->removeConnection($this->viewer, $this->group),
            'group' => $this->members->removeConnection($this->group, $this->viewer),
            'action' => $this->members->actionRemove($this->group, $this->viewer),
        };
        $this->assertFalse((bool)$this->members->isConnected($this->viewer, $this->group, true));
        $this->assertSame([], $this->db->totals($this->group));
        $this->joinGroup();
        $this->assertSame([], $this->db->entries($this->group, $this->viewer, false, 0, 12));
    }
}
