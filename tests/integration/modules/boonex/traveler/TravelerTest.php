<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class TravelerTest extends BxDolIntegrationTestCase
{
    private $module;
    private $db;
    private int $owner;
    private int $friend;
    private int $id = 0;
    private array $params = [];
    private array $post = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->params = $_GET;
        $this->post = $_POST;
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_traveler')) {
            $this->markTestSkipped('Traveler is not installed.');
        }
        $this->module = BxDolModule::getInstance('bx_traveler');
        $this->db = $this->module->_oDb;
        $this->bxLoginAsUser();
        $this->owner = (int)bx_get_logged_profile_id();
        $this->friend = (int)BxDolProfile::getInstanceByAccount($this->bxAccount('admin')->id())->id();
        $this->assertNotSame($this->owner, $this->friend);
        $this->id = $this->change($this->owner, 'create', [
            'title' => 'Coast & hills', 'route' => "  Coast\r\n\nCafé\nHill <top>  ", 'story' => 'Walk at dawn',
        ]);
        $this->assertGreaterThan(0, $this->id);
        $_GET = ['trip' => $this->id];
    }

    protected function tearDown(): void
    {
        $_GET = $this->params;
        $_POST = $this->post;
        if ($this->id) {
            $trip = $this->db->trip($this->id, $this->owner);
            if ($trip) {
                $this->db->deleteTrip($this->id, $this->owner, $trip['revision']);
            }
        }
        parent::tearDown();
    }

    private function change(int $actor, string $action, array $data = [], bool $allowed = true)
    {
        return (new ReflectionMethod($this->module, 'change'))->invoke($this->module, $actor, $allowed, $data + [
            'traveler_action' => $action, 'trip' => $this->id, 'revision' => 1,
        ]);
    }

    public function testOrderedRouteIsPrivateUntilPublishedAndGuestGetsNoGroupData(): void
    {
        $this->assertSame("Coast\nCafé\nHill <top>", $this->db->trip($this->id, $this->owner)['route']);
        $this->assertSame([], $this->db->trip($this->id, 0));
        $this->assertSame([], $this->db->trip($this->id, $this->friend));
        $this->assertTrue($this->db->invite($this->id, $this->owner, $this->friend));
        $this->assertTrue($this->db->joinTrip($this->id, $this->friend, 1));
        $this->assertTrue($this->db->saveNote($this->id, $this->friend, 'Secret meeting point'));
        $values = ['title' => 'Coast & hills', 'route' => "Café\nHill <top>", 'story' => '<b>Walk</b>', 'published' => '1'];
        $this->assertSame($this->id, $this->change($this->owner, 'edit', $values));
        $this->bxBecomeGuest();
        $html = $this->module->serviceTrips();
        $this->assertStringContainsString('Hill &lt;top&gt;', $html);
        $this->assertStringContainsString('&lt;b&gt;Walk&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('Secret meeting point', $html);
        $this->assertStringNotContainsString('<form', $html);
        $this->assertContains($this->id, array_map('intval', array_column($this->db->listing('public', 0, 0, 12), 'id')));
    }

    public function testStaleEditsAndCrossProfileWritesFail(): void
    {
        $values = ['title' => 'New plan', 'route' => 'First stop'];
        $this->assertSame('_bx_traveler_failed', $this->change($this->friend, 'edit', $values));
        $this->assertSame('_bx_traveler_failed', $this->change($this->owner, 'edit', $values, false));
        $this->assertSame('_bx_traveler_failed', $this->change($this->owner, 'delete'));
        $this->assertSame($this->id, $this->change($this->owner, 'edit', $values));
        $this->assertSame('_bx_traveler_failed', $this->change($this->owner, 'edit', $values));
        $this->assertSame('_bx_traveler_failed', $this->change($this->owner, 'delete', ['confirm' => '1']));
        $this->assertSame(2, (int)$this->db->trip($this->id, $this->owner)['revision']);
    }

    public function testInvalidCsrfAndWrongViewerCannotChangeTrip(): void
    {
        $submit = new ReflectionMethod($this->module, 'submit');
        $_POST = ['viewer' => $this->friend, 'csrf_token' => BxDolForm::getCsrfToken(), 'trip' => $this->id,
            'revision' => 1, 'traveler_action' => 'delete', 'confirm' => '1'];
        $this->assertSame('_bx_traveler_failed', $submit->invoke($this->module, $this->owner, true));
        if (getParam('sys_security_form_token_enable') === 'on') {
            $_POST['viewer'] = $this->owner;
            $_POST['csrf_token'] = 'invalid';
            $this->assertSame('_bx_traveler_failed', $submit->invoke($this->module, $this->owner, true));
        }
        $this->assertNotEmpty($this->db->trip($this->id, $this->owner));
    }

    public function testInvitationAndNoteLifecycle(): void
    {
        $this->assertFalse($this->db->invite($this->id, $this->friend, $this->owner));
        $this->assertFalse($this->db->joinTrip($this->id, $this->friend, 1));
        $this->assertTrue($this->db->invite($this->id, $this->owner, $this->friend));
        $this->assertFalse($this->db->invite($this->id, $this->owner, $this->friend));
        $this->assertFalse($this->db->saveNote($this->id, $this->friend, 'Too early'));
        $this->assertFalse($this->db->joinTrip($this->id, $this->friend, 2));
        $this->assertSame([], $this->db->companions($this->id, false, 0, 12));
        $this->assertTrue($this->db->joinTrip($this->id, $this->friend, 1));
        $this->assertTrue($this->db->saveNote($this->id, $this->friend, 'For the group'));
        $this->assertSame('For the group', $this->db->companions($this->id, false, 0, 12)[0]['note']);
        $this->assertFalse($this->db->removeCompanion($this->id, 0, $this->friend));
        $this->assertTrue($this->db->removeCompanion($this->id, $this->friend, $this->friend));
        $this->assertSame([], $this->db->trip($this->id, $this->friend));
        $this->assertTrue($this->db->invite($this->id, $this->owner, $this->friend));
        $this->assertSame('', $this->db->trip($this->id, $this->friend)['note']);
        $this->assertTrue($this->db->deleteTrip($this->id, $this->owner, 1));
        $this->assertSame([], $this->db->companions($this->id, true, 0, 12));
    }

    public function testMultilineStoryUsesTheBrowserLength(): void
    {
        $story = str_repeat("A\r\n", 1999) . "BC";
        $this->assertSame($this->id, $this->change($this->owner, 'edit', [
            'title' => 'Long walk', 'route' => 'A', 'story' => $story,
        ]));
        $this->assertSame(4000, get_mb_len($this->db->trip($this->id, $this->owner)['story']));
    }

    public function testStaleParticipationAllowsRemovalWithoutSharingTheTrip(): void
    {
        // A disabled module may miss the original friendship removal alert.
        $id = $this->db->saveTrip(['title' => 'Hidden title', 'route' => 'Hidden place', 'story' => '', 'published' => 0],
            $this->friend, 0, 0);
        try {
            $this->assertTrue($this->db->invite($id, $this->friend, $this->owner));
            $this->assertTrue($this->db->joinTrip($id, $this->owner, 1));
            $this->assertTrue($this->db->saveNote($id, $this->owner, 'Old note'));
            $members = new ReflectionMethod($this->module, 'participants');
            $rows = $this->db->companions($id, true, 0, 12);
            $this->assertSame([], $members->invoke($this->module, $rows, 0, $this->friend));
            $masked = $members->invoke($this->module, $rows, $this->friend, $this->friend);
            $this->assertSame($this->owner, (int)$masked[0]['profile_id']);
            $this->assertArrayNotHasKey('note', $masked[0]);
            $_GET = ['show' => 'personal'];
            $this->assertStringNotContainsString('Hidden title', $this->module->serviceTrips());
            $_GET = ['trip' => $id];
            $html = $this->module->serviceTrips();
            $this->assertStringContainsString('value="leave"', $html);
            $this->assertStringNotContainsString('Hidden place', $html);
            $this->assertStringNotContainsString('Old note', $html);
            $this->assertSame(0, $this->change($this->owner, 'leave', ['trip' => $id], false));
            $this->assertSame([], $this->db->companions($id, true, 0, 12));
        } finally {
            $this->db->deleteTrip($id, $this->friend, 1);
        }
    }

    public function testTravelLimitsCountCharactersAndRejectMalformedValues(): void
    {
        foreach ([' ', str_repeat('東京', 101), array_fill(0, 2, 'Stop'), str_repeat("Paris\n", 51)] as $route) {
            $this->assertSame('_bx_traveler_limits', $this->change($this->owner, 'edit', ['route' => $route, 'title' => 'Tour']));
        }
        $this->assertSame($this->id, $this->change($this->owner, 'edit', ['route' => str_repeat('東京', 100), 'title' => 'Tour']));
    }
}
