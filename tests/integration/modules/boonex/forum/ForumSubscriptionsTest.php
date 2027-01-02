<?php

use PHPUnit\Framework\Attributes\Group;

require_once dirname(__DIR__, 3) . '/account/BxDolAccountMailTestCase.php';
require_once dirname(__DIR__, 3) . '/api/ApiV2Seeds.php';

#[Group('integration')]
class ForumSubscriptionsTest extends BxDolAccountMailTestCase
{
    use ApiV2Seeds;

    private $db;
    private $forum;
    private $notifications;
    private $author;
    private $reader;
    private $discussion;
    private $events = [];

    protected function requireModule(string $sName): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName($sName))
            $this->markTestSkipped($sName . ' is not installed.');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->requireModule('bx_forum');
        $this->requireModule('bx_notifications');
        $this->bxLoginAsAdmin();
        $this->author = (int)bx_get_logged_profile_id();
        $this->bxLoginAsUser();
        $this->reader = (int)bx_get_logged_profile_id();
        $this->db = BxDolDb::getInstance();
        $this->forum = BxDolModule::getInstance('bx_forum');
        $this->notifications = BxDolModule::getInstance('bx_notifications');
        $this->db->query("INSERT INTO bx_forum_discussions SET author = :author, added = :now, changed = :now,
            lr_timestamp = :now, thumb = 0, thumb_data = '', title = 'Subscription test', cat = 1, multicat = '',
            text = 'Fixture', text_comments = '', lr_profile_id = :author, lr_comment_id = 0, labels = ''",
            ['author' => $this->author, 'now' => time()]);
        $this->discussion = (int)$this->db->lastId();
    }

    protected function tearDown(): void
    {
        try {
            if ($this->discussion) {
                foreach ($this->events as $id) {
                    $this->db->query("DELETE FROM bx_notifications_aggregator WHERE event_id = :id", ['id' => $id]);
                    $this->db->query("DELETE FROM bx_notifications_events WHERE id = :id", ['id' => $id]);
                }
                $this->forum->_oDb->deleteReplyAlerts($this->discussion);
                $this->db->query("DELETE FROM bx_forum_subscribers WHERE content = :id", ['id' => $this->discussion]);
                $this->db->query("DELETE FROM bx_forum_cmts WHERE cmt_object_id = :id", ['id' => $this->discussion]);
                $this->db->query("DELETE FROM bx_forum_discussions WHERE id = :id", ['id' => $this->discussion]);
            }
            self::seedRemovePeople();
        } finally {
            parent::tearDown();
        }
    }

    private function reply(int $actor, int $parent = 0): array
    {
        $this->db->query("INSERT INTO bx_forum_cmts SET cmt_object_id = :id, cmt_parent_id = :parent,
            cmt_author_id = :actor, cmt_time = :now, cmt_text = 'New reply'",
            ['id' => $this->discussion, 'parent' => $parent, 'actor' => $actor, 'now' => time()]);
        $comment = (int)$this->db->lastId();
        $this->db->query("UPDATE bx_forum_discussions SET lr_comment_id = :comment WHERE id = :id",
            ['comment' => $comment, 'id' => $this->discussion]);
        bx_import('Response', BxDolModuleQuery::getInstance()->getModuleByName('bx_notifications'));
        $response = new BxNtfsResponse();
        $extras = [
            'object_system' => 'bx_forum', 'object_id' => $this->discussion, 'object_author_id' => $this->author,
            'comment_id' => $comment, 'comment_author_id' => $actor, 'comment_text' => 'New reply',
            'comment_parent_id' => $parent, 'privacy_view' => BX_DOL_PG_ALL, 'source' => 'forum-test-' . $comment,
            'source_mac' => 'forum-test-' . $comment,
        ];
        $response->response(new BxDolAlerts('bx_forum', 'commentPost', $this->discussion, $actor, $extras));
        if ($parent) {
            $extras['parent_author_id'] = $this->reader;
            $extras['parent_id'] = $parent;
            $response->response(new BxDolAlerts('bx_forum', 'replyPost', $parent, $actor, $extras));
        }
        $events = $this->db->getAll("SELECT * FROM bx_notifications_events WHERE type = 'bx_forum'
            AND action IN ('commentPost', 'replyPost') AND subobject_id = :comment ORDER BY id", ['comment' => $comment]);
        $this->assertNotEmpty($events);
        $this->events = array_merge($this->events, array_column($events, 'id'));
        return $events;
    }

    private function personal(int $profile): array
    {
        $rows = $this->notifications->_oDb->getEvents([
            'browse' => 'list', 'type' => BX_BASE_MOD_NTFS_TYPE_OBJECT_OWNER, 'owner_id' => $profile,
            'viewer_id' => $profile, 'start' => 0, 'per_page' => 20, 'active' => 1,
        ]);
        return array_values(array_intersect(array_column($rows, 'id'), $this->events));
    }

    private function process(array $events): void
    {
        bx_import('CronNotify', BxDolModuleQuery::getInstance()->getModuleByName('bx_notifications'));
        $cron = new class extends BxNtfsCronNotify {
            public function collect(array $event): void
            {
                // Collect real deliveries in the aggregator. Never contact a push provider.
                $this->_bEventsGroupedDb = true;
                $this->_processNotifications($event);
            }
        };
        foreach ($events as $event)
            $cron->collect($event);
    }

    private function deliveries(int $profile, string $channel): array
    {
        return $this->db->getColumn("SELECT event_id FROM bx_notifications_aggregator WHERE profile_id = :profile
            AND delivery = :channel AND event_id IN (" . $this->db->implode_escape($this->events) . ") ORDER BY event_id",
            ['profile' => $profile, 'channel' => $channel]);
    }

    public function testSubscribeAndRemoveUseTheSignedInReader(): void
    {
        $connection = BxDolConnection::getObjectInstance('bx_forum_subscribers');
        $entry = $this->forum->_oDb->getContentInfoById($this->discussion);
        $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $this->forum->checkAllowedSubscribe($entry));
        $this->assertTrue($connection->actionAdd($this->discussion, $this->author)['err']);
        $this->assertTrue($connection->actionAdd(2147483647, $this->reader)['err']);
        $this->assertFalse($connection->actionAdd($this->discussion, $this->reader)['err']);
        $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $this->forum->checkAllowedSubscribe($entry));
        $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $this->forum->checkAllowedUnsubscribe($entry));
        $this->assertFalse($connection->actionRemove($this->discussion, $this->reader)['err']);
        $this->assertFalse((bool)$connection->isConnected($this->reader, $this->discussion));
    }

    public function testIndependentUnreadPeriodsAndPushDelivery(): void
    {
        $actor = $this->seedPerson('reply');
        $this->bxLoginAsUser();
        $connection = BxDolConnection::getObjectInstance('bx_forum_subscribers');
        $this->assertFalse($connection->actionAdd($this->discussion, $this->reader)['err']);
        $first = $this->reply($actor);
        $second = $this->reply($actor);
        $this->assertSame([$first[0]['id']], $this->personal($this->author));
        $this->assertSame([$first[0]['id']], $this->personal($this->reader));
        $this->assertSame([], $this->personal($actor));
        $this->process(array_merge($first, $second));
        $this->assertSame([$first[0]['id']], $this->deliveries($this->reader, 'push'));
        $this->assertSame([$first[0]['id']], $this->deliveries($this->author, 'push'));
        $this->assertSame([], $this->deliveries($this->reader, 'email'));

        $this->forum->_oDb->readReplies($this->discussion, $this->reader, $second[0]['subobject_id']);
        $third = $this->reply($actor);
        $this->assertSame([$first[0]['id']], $this->personal($this->author));
        $this->assertSame([$third[0]['id'], $first[0]['id']], $this->personal($this->reader));
        $this->assertFalse($connection->actionRemove($this->discussion, $this->reader)['err']);
        $this->process($third);
        $this->assertSame([$first[0]['id']], $this->deliveries($this->reader, 'push'));
        $this->assertSame([], $this->personal($this->reader));
    }

    public function testDirectRepliesAndFollowingDoNotDuplicateAnUnreadAlert(): void
    {
        $connection = BxDolConnection::getObjectInstance('bx_forum_subscribers');
        $this->assertFalse($connection->actionAdd($this->discussion, $this->reader)['err']);
        $created = $this->db->query("INSERT IGNORE INTO sys_profiles_conn_subscriptions SET initiator = :reader, content = :author, added = :now",
            ['reader' => $this->reader, 'author' => $this->author, 'now' => time() - 1]);
        $id = $created ? (int)$this->db->lastId() : 0;
        try {
            $own = $this->reply($this->reader);
            $this->assertSame([], $this->personal($this->reader));
            $first = $this->reply($this->author, $own[0]['subobject_id']);
            $second = $this->reply($this->author, $own[0]['subobject_id']);
            $this->assertSame([$first[0]['id']], $this->personal($this->reader));
            $rows = $this->notifications->_oDb->getEvents([
                'browse' => 'list', 'type' => BX_NTFS_TYPE_OBJECT_OWNER_AND_CONNECTIONS, 'owner_id' => $this->reader,
                'viewer_id' => $this->reader, 'start' => 0, 'per_page' => 20, 'active' => 1,
            ]);
            $this->assertSame([$first[0]['id']], array_values(array_intersect(array_column($rows, 'id'), $this->events)));
            $this->process(array_merge($first, $second));
            $this->assertSame([$first[0]['id']], $this->deliveries($this->reader, 'push'));
        } finally {
            if ($id)
                $this->db->query("DELETE FROM sys_profiles_conn_subscriptions WHERE id = :id", ['id' => $id]);
        }
    }

    public function testDisabledDeliverySettingsRemainDisabled(): void
    {
        $connection = BxDolConnection::getObjectInstance('bx_forum_subscribers');
        $this->assertFalse($connection->actionAdd($this->discussion, $this->reader)['err']);
        $settings = $this->db->getColumn("SELECT s.id FROM bx_notifications_settings s JOIN bx_notifications_handlers h
            ON h.id = s.handler_id WHERE h.alert_unit = 'bx_forum' AND h.alert_action = 'commentPost'
            AND s.type = 'personal' AND s.delivery IN ('site','push')");
        $this->assertCount(2, $settings);
        $where = "user_id = " . (int)$this->reader . " AND setting_id IN (" . $this->db->implode_escape($settings) . ")";
        $original = $this->db->getAll("SELECT * FROM bx_notifications_settings2users WHERE " . $where);
        try {
            $this->db->query("DELETE FROM bx_notifications_settings2users WHERE " . $where);
            foreach ($settings as $setting)
                $this->db->query("INSERT INTO bx_notifications_settings2users SET user_id = :reader, setting_id = :setting, active = 0",
                    ['reader' => $this->reader, 'setting' => $setting]);
            $events = $this->reply($this->author);
            $this->assertSame([], $this->personal($this->reader));
            $this->process($events);
            $this->assertSame([], $this->deliveries($this->reader, 'push'));
        } finally {
            $this->db->query("DELETE FROM bx_notifications_settings2users WHERE " . $where);
            foreach ($original as $row)
                $this->db->query("INSERT INTO bx_notifications_settings2users SET " . $this->db->arrayToSQL($row));
        }
    }

    public function testOpeningBeforePushAndRemovingAComment(): void
    {
        $first = $this->reply($this->reader);
        $this->forum->_oDb->readReplies($this->discussion, $this->author, $first[0]['subobject_id']);
        $this->process($first);
        $this->assertSame([], $this->deliveries($this->author, 'push'));
        $second = $this->reply($this->reader);
        $this->forum->_oDb->readReplies($this->discussion, $this->author, $first[0]['subobject_id']);
        $this->assertEquals([$this->author => 1], $this->forum->_oDb->getReplyPushRecipients($second[0]['id']));
        $this->forum->_oDb->deleteCommentAlerts($second[0]['subobject_id']);
        $third = $this->reply($this->reader);
        $this->assertEquals([$this->author => 1], $this->forum->_oDb->getReplyPushRecipients($third[0]['id']));
    }

    #[PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function testReplyOnlyAndOpeningThePageThroughTheApi(): void
    {
        $connection = BxDolConnection::getObjectInstance('bx_forum_subscribers');
        $this->assertFalse($connection->actionAdd($this->discussion, $this->reader)['err']);
        $parent = $this->reply($this->reader);
        $setting = 'bx_notifications_enable_reply_as_comment';
        $original = getParam($setting);
        $get = $_GET;
        try {
            $this->bxSetParamCache($setting, '');
            $first = $this->reply($this->author, $parent[0]['subobject_id']);
            $this->assertCount(1, $first);
            $this->assertSame('replyPost', $first[0]['action']);
            $this->assertSame([$first[0]['id']], $this->personal($this->reader));
            $this->process($first);
            $this->assertSame([$first[0]['id']], $this->deliveries($this->reader, 'push'));
            $_GET = ['id' => $this->discussion, 'i' => 'view-discussion'];
            $_SERVER['QUERY_STRING'] = http_build_query($_GET);
            unset($GLOBALS['bxDolClasses']['BxDolPage!bx_forum_view_entry']);
            $page = BxDolPage::getObjectInstance('bx_forum_view_entry');
            $this->assertEquals($this->discussion, $page->getContentInfo()['id']);
            $page->getPageAPI([123456789]);
            $this->assertEquals(1, $this->forum->_oDb->getReplyPushRecipients($first[0]['id'])[$this->reader]);
            $page->getPageAPI();
            $next = $this->reply($this->author, $parent[0]['subobject_id']);
            $this->assertSame([$next[0]['id'], $first[0]['id']], $this->personal($this->reader));
        } finally {
            $_GET = $get;
            unset($GLOBALS['bxDolClasses']['BxDolPage!bx_forum_view_entry']);
            $this->bxSetParamCache($setting, $original);
        }
    }

    public function testRestrictedCategoryBlocksSubscriptionAndDelivery(): void
    {
        $connection = BxDolConnection::getObjectInstance('bx_forum_subscribers');
        $this->assertFalse($connection->actionAdd($this->discussion, $this->reader)['err']);
        $categories = new ReflectionProperty($this->forum, '_aCategories');
        $original = $this->forum->getCategories();
        $restricted = $original;
        $restricted[1]['visible_for_levels'] = 0x7fffffff & ~BxDolAcl::getInstance()->getMemberLevelBit($this->reader);
        try {
            $categories->setValue($this->forum, $restricted);
            $events = $this->reply($this->author);
            $this->process($events);
            $this->assertSame([], $this->deliveries($this->reader, 'push'));
            $this->assertFalse($connection->actionRemove($this->discussion, $this->reader)['err']);
            $this->assertTrue($connection->actionAdd($this->discussion, $this->reader)['err']);
        } finally {
            $categories->setValue($this->forum, $original);
        }
    }
}
