<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ContextContentTest extends BxDolIntegrationTestCase
{
    private int $context = 0;
    private int $group = 0;
    private int $post = 0;
    private int $event = 0;

    protected function setUp(): void
    {
        parent::setUp();
        foreach(['bx_groups', 'bx_posts', 'bx_timeline'] as $name)
            if(!BxDolModuleQuery::getInstance()->isEnabledByName($name))
                $this->markTestSkipped($name . ' is not installed.');

        $this->bxLoginAsAdmin();
        $db = BxDolDb::getInstance();
        $db->query("INSERT INTO `bx_groups_data` SET " . $db->arrayToSQL([
            'author' => bx_get_logged_profile_id(), 'group_name' => 'Review test', 'group_desc' => 'Review test',
            'added' => time(), 'changed' => time(), 'status' => 'active', 'status_admin' => 'active',
            'allow_view_to' => 3, 'allow_post_to' => 3
        ]));
        $this->group = (int)$db->lastId();
        $db->query("INSERT INTO `sys_profiles` SET " . $db->arrayToSQL([
            'account_id' => getLoggedId(), 'type' => 'bx_groups', 'content_id' => $this->group, 'status' => 'active'
        ]));
        $this->context = (int)$db->lastId();
        $this->assertGreaterThan(0, $this->context);
        $this->assertTrue(BxDolContextContent::canReview($this->context));
        $this->bxLoginAsUser();
        $db->query("INSERT INTO `bx_groups_fans` SET " . $db->arrayToSQL([
            'initiator' => bx_get_logged_profile_id(), 'content' => $this->context, 'mutual' => 1, 'added' => time()
        ]));
    }

    protected function tearDown(): void
    {
        try {
            $db = BxDolDb::getInstance();
            if($this->post)
                BxDolForm::getObjectInstance('bx_posts', 'bx_posts_entry_delete')->delete($this->post);
            if($this->event) {
                $module = BxDolModule::getInstance('bx_timeline');
                $module->deleteEvent($module->_oDb->getEvents(['browse' => 'id', 'value' => $this->event]));
            }
            if($this->context) {
                $db->query("DELETE FROM `bx_groups_fans` WHERE `content` = :id", ['id' => $this->context]);
                BxDolProfileQuery::getInstance()->delete($this->context);
            }
            if($this->group)
                $db->query("DELETE FROM `bx_groups_data` WHERE `id` = :id", ['id' => $this->group]);
        } finally {
            parent::tearDown();
        }
    }

    private function createPost(string $status): array
    {
        $query = BxDolContextContentQuery::getInstance();
        $this->assertFalse($query->enabled($this->context));
        $query->configure($this->context, true);
        $form = BxDolForm::getObjectInstance('bx_posts', 'bx_posts_entry_add');
        $this->post = (int)$form->insert([
            'title' => 'Review post', 'text' => 'Test body', 'author' => bx_get_logged_profile_id(),
            'allow_view_to' => -$this->context, 'status' => 'active', 'status_admin' => $status
        ]);
        $this->assertGreaterThan(0, $this->post);
        $this->assertStatus('pending');
        $rows = $query->pending($this->context);
        $this->assertCount(1, $rows);
        $this->assertSame(0, $this->timelineCount());
        return $rows[0];
    }

    private function timelineCount(): int
    {
        return (int)BxDolDb::getInstance()->getOne("SELECT COUNT(*) FROM `bx_timeline_events` WHERE `type` = 'bx_posts' AND `object_id` = :id", ['id' => $this->post]);
    }

    private function assertStatus(string $expected): void
    {
        $entry = BxDolModule::getInstance('bx_posts')->_oDb->getContentInfoById($this->post, true);
        $this->assertSame($expected, $entry['status_admin']);
    }

    public function testGroupFirstPreservesSiteHold(): void
    {
        $row = $this->createPost('pending');
        $this->assertFalse(BxDolContextContent::approve($this->context, $row['id']));
        $module = BxDolModule::getInstance('bx_posts');
        $this->assertFalse(BxDolContextContent::siteApproval($module, $this->post));
        $this->bxLoginAsAdmin();
        $this->assertTrue(BxDolContextContent::approve($this->context, $row['id']));
        $this->assertStatus('pending');
        $this->assertTrue(BxDolContextContent::siteApproval($module, $this->post));
        $this->assertStatus('active');
        $this->assertFalse(BxDolContextContent::approve($this->context, $row['id']));
        $this->assertSame(1, $this->timelineCount());
    }

    public function testSiteFirstPreservesGroupHold(): void
    {
        $row = $this->createPost('pending');
        $this->bxLoginAsAdmin();
        $this->assertTrue(BxDolContextContent::siteApproval(BxDolModule::getInstance('bx_posts'), $this->post));
        $this->assertStatus('pending');
        $this->assertTrue(BxDolContextContent::approve($this->context, $row['id']));
        $this->assertStatus('active');
    }

    public function testEditInvalidatesReviewAndDeleteRemovesIt(): void
    {
        $row = $this->createPost('active');
        $form = BxDolForm::getObjectInstance('bx_posts', 'bx_posts_entry_edit');
        $form->update($this->post, ['title' => 'Revised post', 'allow_view_to' => -$this->context]);
        $this->bxLoginAsAdmin();
        $this->assertFalse(BxDolContextContent::approve($this->context, $row['id']));
        $this->assertStatus('pending');
        $this->assertStringContainsString('Revised post', (new BxBaseContextContent())->getCode($this->context));
        BxDolForm::getObjectInstance('bx_posts', 'bx_posts_entry_delete')->delete($this->post);
        $this->post = 0;
        $this->assertSame([], BxDolContextContentQuery::getInstance()->pending($this->context));
    }

    public function testGuestCannotReadAndServiceCannotReleaseGroupHold(): void
    {
        $row = $this->createPost('active');
        $module = BxDolModule::getInstance('bx_posts');
        $query = BxDolContextContentQuery::getInstance();
        $this->assertStringNotContainsString('Test body', (new BxBaseContextContent())->getCode($this->context));
        $this->bxBecomeGuest();
        $entry = $module->_oDb->getContentInfoById($this->post, true);
        $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $module->checkAllowedView($entry));
        $this->assertFalse(BxDolContextContent::approve($this->context, $row['id']));
        $this->bxLoginAsAdmin();
        $query->configure($this->context, false);
        $this->assertFalse($module->serviceSetStatus($this->post, 'active'));
        $this->assertStatus('pending');
        $this->assertTrue(BxDolContextContent::approve($this->context, $row['id']));
        $this->assertStatus('active');
    }

    public function testOffByDefaultAndExemptsReviewers(): void
    {
        $module = BxDolModule::getInstance('bx_posts');
        $values = ['status_admin' => 'active'];
        $this->assertSame([], BxDolContextContent::prepare($module, $this->context, $values));
        BxDolContextContentQuery::getInstance()->configure($this->context, true);
        $this->assertSame([], BxDolContextContent::prepare($module, 0, $values));
        $this->bxLoginAsAdmin();
        $this->assertSame([], BxDolContextContent::prepare($module, $this->context, $values));
        $this->assertSame('active', $values['status_admin']);
    }

    public function testHiddenContentCannotBeReleased(): void
    {
        $row = $this->createPost('active');
        $this->bxLoginAsAdmin();
        $module = BxDolModule::getInstance('bx_posts');
        $module->serviceSetStatus($this->post, 'hidden');
        $this->assertFalse(BxDolContextContent::approve($this->context, $row['id']));
        $this->assertStatus('hidden');
    }

    public function testTimelineUsesSameReview(): void
    {
        $query = BxDolContextContentQuery::getInstance();
        $query->configure($this->context, true);
        $module = BxDolModule::getInstance('bx_timeline');
        $result = $module->addApiV2Post([
            'type' => 'post', 'text' => 'Review this update', 'owner_id' => $this->context, 'object_privacy_view' => -$this->context
        ]);
        $this->event = (int)($result['id'] ?? 0);
        $this->assertGreaterThan(0, $this->event);
        $row = $query->getEntry('bx_timeline', $this->event);
        $this->assertSame('update', $row['kind']);
        $this->bxBecomeGuest();
        $code = 0;
        $this->assertEmpty($module->getApiV2Event($this->event, $code));
        $this->assertFalse(BxDolContextContent::approve($this->context, $row['id']));
        $this->bxLoginAsAdmin();
        $this->assertStringContainsString('Review this update', (new BxBaseContextContent())->getCode($this->context));
        $this->assertTrue(BxDolContextContent::approve($this->context, $row['id']));
        $this->assertSame([], $query->pending($this->context));
    }
}
