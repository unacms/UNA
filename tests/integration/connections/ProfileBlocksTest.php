<?php

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestWith;

#[Group('integration')]
class ProfileBlocksTest extends BxDolIntegrationTestCase
{
    private array $_aAccounts = [];

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons'))
            $this->markTestSkipped('Persons is not installed.');
    }

    protected function tearDown(): void
    {
        try {
            foreach ($this->_aAccounts as $id)
                if ($account = BxDolAccount::getInstance($id, true))
                    $account->delete(true);
            BxDolService::cleanMemoryCache();
            BxDolDb::getInstance()->cleanMemoryAll();
        } finally {
            parent::tearDown();
        }
    }

    public function testBlockRemovesBothDirectionsAndDoesNotRestoreThem(): void
    {
        $other = $this->createMember('Profile block test');
        $this->bxLoginAsUser();
        $me = (int)bx_get_logged_profile_id();
        $target = BxDolProfile::getInstance($other);
        // Exercise permission changes with a profile that initially accepts contact.
        BxDolDb::getInstance()->query('UPDATE bx_persons_data SET allow_contact_to = :privacy WHERE id = :id',
            ['privacy' => BX_DOL_PG_ALL, 'id' => $target->getContentId()]);
        BxDolDb::getInstance()->cleanMemoryAll();
        $this->assertFalse(BxDolProfile::setBlock($me, true));
        $friends = BxDolConnection::getObjectInstance('sys_profiles_friends');
        $follows = BxDolConnection::getObjectInstance('sys_profiles_subscriptions');
        $friends->addConnection($me, $other);
        $friends->addConnection($other, $me);
        $follows->addConnection($me, $other);
        $follows->addConnection($other, $me);
        $this->assertTrue((bool)$friends->isConnected($me, $other, true));
        $this->assertTrue((bool)$follows->isConnected($other, $me));
        $this->assertFalse(BxDolProfile::isBlockedBy($other, $me));

        $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $target->checkAllowedProfileContact());

        $this->assertTrue(BxDolProfile::setBlock($other, true));
        $this->assertTrue(BxDolProfile::isBlockedBy($other, $me));
        $this->assertFalse(BxDolProfile::isBlockedBy($me, $other));
        $this->assertTrue(BxDolProfile::isBlockedBy($me, $other, true));
        $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $target->checkAllowedProfileContact());
        $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $target->checkAllowedProfileView());
        foreach ([$friends, $follows] as $connection) {
            foreach ([[$me, $other], [$other, $me]] as [$from, $to]) {
                $this->assertFalse((bool)$connection->isConnected($from, $to));
                $this->assertFalse($connection->addConnection($from, $to));
                $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $connection->checkAllowedAddConnection($from, $to));
            }
        }
        $this->assertTrue(BxDolProfile::setBlock($other, false));
        $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $target->checkAllowedProfileContact());
        foreach ([$friends, $follows] as $connection) {
            $this->assertFalse((bool)$connection->isConnected($me, $other));
            $this->assertFalse((bool)$connection->isConnected($other, $me));
        }

        $friends->addConnection($other, $me);
        $this->assertTrue((bool)$friends->isConnected($other, $me));
        $this->assertTrue(BxDolProfile::setBlock($other, true));
        $this->assertFalse((bool)$friends->isConnected($other, $me));
        $this->assertTrue(BxDolProfile::setBlock($other, false));
        $this->bxBecomeGuest();
        $this->assertFalse(BxDolProfile::setBlock($other, true));
    }

    #[TestWith([true], 'outgoing request')]
    #[TestWith([false], 'incoming request')]
    public function testUnblockingRequiresANewFriendRequestAndAcceptance(bool $outgoing): void
    {
        $other = $this->createMember('Pending friend request');
        $this->bxLoginAsUser();
        $me = (int)bx_get_logged_profile_id();
        [$from, $to] = $outgoing ? [$me, $other] : [$other, $me];
        $friends = BxDolConnection::getObjectInstance('sys_profiles_friends');

        $this->assertTrue((bool)$friends->addConnection($from, $to));
        $this->assertTrue((bool)$friends->isConnectedNotMutual($from, $to));
        $this->assertTrue(BxDolProfile::setBlock($other, true));
        $this->assertFalse((bool)$friends->getConnection($from, $to));
        $this->assertFalse((bool)$friends->addConnection($to, $from));

        $this->assertTrue(BxDolProfile::setBlock($other, false));
        $this->assertFalse((bool)$friends->getConnection($from, $to));
        $this->assertFalse((bool)$friends->getConnection($to, $from));
        $this->assertTrue((bool)$friends->addConnection($from, $to));
        $this->assertTrue((bool)$friends->isConnectedNotMutual($from, $to));
        $this->assertFalse((bool)$friends->isConnected($from, $to, true));
        $this->assertTrue((bool)$friends->addConnection($to, $from));
        $this->assertTrue((bool)$friends->isConnected($from, $to, true));
    }

    public function testOnlyTheBlockedProfileLosesAccess(): void
    {
        $other = $this->createMember('Access test');
        $this->bxLoginAsUser();
        $me = (int)bx_get_logged_profile_id();
        $owner = BxDolProfile::getInstance($me);
        $module = BxDolModule::getInstance('bx_persons');
        $person = $module->_oDb->getContentInfoById($owner->getContentId());
        $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $module->serviceCheckAllowedViewForProfile($person, false, $other));
        $this->assertTrue(BxDolProfile::setBlock($other, true));
        $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $module->serviceCheckAllowedViewForProfile($person, false, $other));
        $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $module->serviceCheckAllowedViewForProfile($person, false, $me));

        $result = bx_srv('bx_persons', 'entity_add_forcedly', [$other, ['fullname' => 'Other profile', 'allow_view_to' => BX_DOL_PG_ALL]]);
        $second = (int)($result['content']['profile_id'] ?? 0);
        $this->assertGreaterThan(0, $second);
        $this->assertSame(BxDolProfile::getInstance($other)->getAccountId(), BxDolProfile::getInstance($second)->getAccountId());
        $this->assertFalse(BxDolProfile::isBlockedBy($second, $me));
        $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $module->serviceCheckAllowedViewForProfile($person, false, $second));

        $this->assertTrue(BxDolProfile::setBlock($other, false));
        $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $module->serviceCheckAllowedViewForProfile($person, false, $other));
    }


    public function testCoverPrivacyDoesNotUndoBlocksAndModerationKeepsReadAccess(): void
    {
        $author = $this->createMember('Cover test');
        $profile = BxDolProfile::getInstance($author);
        $module = BxDolModule::getInstance('bx_persons');
        $person = $module->_oDb->getContentInfoById($profile->getContentId());
        $this->bxLoginAsUser();
        $viewer = (int)bx_get_logged_profile_id();
        $this->assertTrue($module->_oTemplate->isProfilePublic($person));
        $this->assertTrue(BxDolProfileQuery::getInstance()->setProfileBlock($author, $viewer, true));
        $this->assertContains($author, (new BxTemplProfileSearchResult())->aCurrent['restriction']['blockedProfiles']['value']);
        $this->assertFalse($module->_oTemplate->isProfilePublic($person));
        $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $module->checkAllowedViewProfileImage($person));
        $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $module->checkAllowedViewCoverImage($person));

        $this->bxBecomeGuest();
        $this->bxLoginAsAdmin();
        $admin = (int)bx_get_logged_profile_id();
        $this->assertTrue(BxDolProfileQuery::getInstance()->setProfileBlock($author, $admin, true));
        $this->assertNotContains($author, (new BxTemplProfileSearchResult())->aCurrent['restriction']['blockedProfiles']['value'] ?? []);
        $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $module->serviceCheckAllowedViewForProfile($person, false, $admin));
        $this->assertTrue($module->_oTemplate->isProfilePublic($person));
        $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $profile->checkAllowedProfileContact());
    }

    public function testBlockConfirmationIsScopedToTheActiveProfile(): void
    {
        $other = $this->createMember('Confirmation test');
        $this->bxLoginAsUser();
        $me = (int)bx_get_logged_profile_id();
        $service = new BxTemplServiceAccount();
        $original = [$_POST, $_SERVER['REQUEST_METHOD'] ?? null];
        try {
            $_SERVER['REQUEST_METHOD'] = 'POST';
            $_POST = ['profile_block_action' => 'block', 'block_target' => $other,
                'block_viewer' => $other, 'block_token' => BxDolForm::getCsrfToken() ?: ''];
            $service->serviceProfileBlocks();
            $this->assertFalse(BxDolProfile::isBlockedBy($other, $me));

            $_POST['block_viewer'] = $me;
            if (getParam('sys_security_form_token_enable') === 'on') {
                $_POST['block_token'] = 'wrong';
                $service->serviceProfileBlocks();
                $this->assertFalse(BxDolProfile::isBlockedBy($other, $me));
            }

            $_POST['block_token'] = BxDolForm::getCsrfToken() ?: '';
            $html = $service->serviceProfileBlocks();
            $this->assertTrue(BxDolProfile::isBlockedBy($other, $me));
            $this->assertStringContainsString('value="unblock"', $html);
            $this->assertStringContainsString('name="block_viewer" value="' . $me . '"', $html);
            $this->assertStringNotContainsString('__url__', $html);
            $this->assertStringNotContainsString('__token__', $html);

            $_POST['profile_block_action'] = 'unblock';
            $_POST['block_token'] = BxDolForm::getCsrfToken() ?: '';
            $service->serviceProfileBlocks();
            $this->assertFalse(BxDolProfile::isBlockedBy($other, $me));
        } finally {
            [$_POST, $method] = $original;
            if ($method === null)
                unset($_SERVER['REQUEST_METHOD']);
            else
                $_SERVER['REQUEST_METHOD'] = $method;
        }
    }

    public function testBlockAppliesToPublicPostsAndMentions(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts'))
            $this->markTestSkipped('Posts is not installed.');

        $other = $this->createMember('Author test');
        $this->bxLoginAsUser();
        $me = (int)bx_get_logged_profile_id();
        $module = BxDolModule::getInstance('bx_posts');
        $db = BxDolDb::getInstance();
        $db->query("INSERT INTO `bx_posts_posts`
            (`author`, `title`, `text`, `added`, `published`, `changed`, `allow_view_to`)
            VALUES (:me, 'Public example', 'Post body', UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), :public)",
            ['me' => $me, 'public' => BX_DOL_PG_ALL]);
        $id = (int)$db->lastId();
        $tags = BxDolMetatags::getObjectInstance('bx_posts');
        try {
            $post = $module->_oDb->getContentInfoById($id);
            $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $module->checkAllowedViewForProfile($post, $other));
            $mention = 'data-profile-id="' . $other . '"';
            $tags->mentionsAdd($id, $mention);
            $this->assertContains($other, array_map('intval', $tags->mentionsGet($id)));
            $this->assertTrue(BxDolProfile::setBlock($other, true));
            $tags->mentionsAdd($id, $mention);
            $this->assertSame([], $tags->mentionsGet($id));
            $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $module->checkAllowedViewForProfile($post, $other));
            $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $module->checkAllowedViewForProfile($post, $me));
            $this->assertTrue(BxDolProfile::setBlock($other, false));
            $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $module->checkAllowedViewForProfile($post, $other));

            $this->bxBecomeGuest();
            $this->bxLoginAsAdmin();
            $admin = (int)bx_get_logged_profile_id();
            $this->assertTrue(BxDolProfileQuery::getInstance()->setProfileBlock($me, $admin, true));
            try {
                $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $module->checkAllowedViewForProfile($post, $admin));
            } finally {
                BxDolProfileQuery::getInstance()->setProfileBlock($me, $admin, false);
            }
        } finally {
            $tags->mentionsAdd($id, '');
            $db->query('DELETE FROM `bx_posts_posts` WHERE `id` = :id', ['id' => $id]);
        }
    }

    public function testStaleRecommendationsExcludeBlockedPairs(): void
    {
        $other = $this->createMember('Suggestion test');
        $this->bxLoginAsUser();
        $me = (int)bx_get_logged_profile_id();
        $db = BxDolDb::getInstance();
        try {
            foreach (['sys_friends', 'sys_subscriptions'] as $name) {
                $db->query("INSERT INTO `sys_recommendation_data` (`profile_id`, `object_id`, `item_id`, `item_type`, `item_value`, `item_reducer`)
                    SELECT :viewer, `id`, :other, 'bx_persons', 10, 0 FROM `sys_objects_recommendation` WHERE `name` = :name",
                    ['viewer' => $me, 'other' => $other, 'name' => $name]);
                $rec = BxDolRecommendation::getObjectInstance($name);
                $this->assertArrayHasKey($other, $rec->getList($me));
                $counts[$name] = (int)$rec->getCount($me);
            }
            $this->assertTrue(BxDolProfile::setBlock($other, true));
            foreach ($counts as $name => $count) {
                $rec = BxDolRecommendation::getObjectInstance($name);
                $this->assertArrayNotHasKey($other, $rec->getList($me));
                $this->assertSame($count - 1, (int)$rec->getCount($me));
            }
        } finally {
            $db->query('DELETE FROM `sys_recommendation_data` WHERE `profile_id` = :viewer AND `item_id` = :other',
                ['viewer' => $me, 'other' => $other]);
        }
    }

    public function testCommentCountsExcludeBlockedAuthors(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_timeline'))
            $this->markTestSkipped('Timeline is not installed.');

        $other = $this->createMember('Timeline reply test');
        $this->bxLoginAsUser();
        $me = (int)bx_get_logged_profile_id();
        $db = BxDolDb::getInstance();
        $object = 2147483000;
        $comments = BxDolCmts::getObjectInstance('bx_timeline', $object);
        $before = (int)$comments->getCommentsCount();
        $db->query("INSERT INTO `bx_timeline_comments` (`cmt_object_id`, `cmt_author_id`, `cmt_text`, `cmt_time`)
            VALUES (:object, :author, 'Comment from another profile', UNIX_TIMESTAMP())", ['object' => $object, 'author' => $other]);
        $id = (int)$db->lastId();
        try {
            $unique = $comments->getCommentUniqId($id, $other);
            $this->assertGreaterThan(0, $unique);
            $this->assertSame($before + 1, (int)$comments->getCommentsCount());
            $this->assertTrue(BxDolProfileQuery::getInstance()->setProfileBlock($other, $me, true));
            $this->assertSame($before, (int)$comments->getCommentsCount());
            $this->assertSame('', $comments->getComment($id));
            $this->assertFalse($comments->isReplyAllowed($id));
            $this->assertNotContains($id, array_map('intval', array_column(
                $comments->getQueryObject()->getStructure($object), 'cmt_id')));
            $level = 0;
            $tree = [];
            $comments->_getStructureAPI(['cmt_id' => $id, 'cmt_replies' => 0], [], $level, $tree);
            $this->assertSame([], $tree, 'No hidden comment or associated attachments.');

            $this->bxBecomeGuest();
            $this->bxLoginAsAdmin();
            $admin = (int)bx_get_logged_profile_id();
            $this->assertTrue(BxDolProfileQuery::getInstance()->setProfileBlock($other, $admin, true));
            $this->assertTrue($comments->isModerator());
            $this->assertFalse($comments->isCommentAuthorBlockingViewer(['cmt_author_id' => $other]));
            $this->assertContains($id, array_map('intval', array_column(
                $comments->getQueryObject()->getStructure($object), 'cmt_id')));
        } finally {
            $db->query('DELETE FROM `sys_cmts_ids` WHERE `system_id` = :system AND `cmt_id` = :id',
                ['system' => $comments->getSystemId(), 'id' => $id]);
            $db->query('DELETE FROM `bx_timeline_comments` WHERE `cmt_id` = :id', ['id' => $id]);
        }
    }

    public function testReviewReplyChecksTheParentWithoutTreatingItAsAnotherReview(): void
    {
        $author = $this->createMember('Review author');
        $this->bxLoginAsUser();
        $viewer = (int)bx_get_logged_profile_id();
        $reviews = new class extends BxDolCmtsReviews {
            public function __construct()
            {
                $this->_aSystem = ['module' => 'system'];
                $this->_bOaReplyAllowed = true;
            }
            public function getObjectAuthorId($iObjectId = 0) { return bx_get_logged_profile_id(); }
            public function getReviewAuthorId($mixedCmt) { return $mixedCmt['cmt_author_id']; }
            public function checkAction($sAction, $isPerformAction = false) { return true; }
            public function isPostAllowed($isPerformAction = false) { return false; }
        };
        $comment = ['cmt_author_id' => $author];
        $this->assertTrue($reviews->isReplyAllowed($comment));
        $this->assertTrue(BxDolProfileQuery::getInstance()->setProfileBlock($author, $viewer, true));
        $this->assertFalse($reviews->isReplyAllowed($comment));
    }

    public function testDirectCommentRendersRespectBlocks(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts'))
            $this->markTestSkipped('Posts is not installed.');

        $other = $this->createMember('Comment test');
        $this->bxLoginAsUser();
        $me = (int)bx_get_logged_profile_id();
        $this->assertTrue(BxDolProfileQuery::getInstance()->setProfileBlock($other, $me, true));
        $comments = BxDolCmts::getObjectInstance('bx_posts', 1);
        $comment = ['cmt_author_id' => $other, 'cmt_text' => 'Hidden comment', 'cmt_id' => 1];
        $this->assertSame('', $comments->getComment($comment));
        $this->assertSame('', $comments->getCommentLiveSearch($comment));
        $this->assertSame([], $comments->getDataAPI($comment));
    }

    public function testTimelineSkipsBlockedAuthorBeforeRendering(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_timeline'))
            $this->markTestSkipped('Timeline is not installed.');

        $other = $this->createMember('Timeline test');
        $this->bxLoginAsUser();
        $me = (int)bx_get_logged_profile_id();
        $this->assertTrue(BxDolProfileQuery::getInstance()->setProfileBlock($other, $me, true));
        $timeline = BxDolModule::getInstance('bx_timeline');
        $event = [$timeline->_oConfig->CNF['FIELD_ID'] => 1, 'object_owner_id' => $other];
        $this->assertSame('', $timeline->_oTemplate->getPost($event));
        $this->assertSame([], $timeline->_oTemplate->getPostApi($event));
        $event['object_owner_id'] = -$other;
        $this->assertSame('', $timeline->_oTemplate->getPost($event));
        $this->assertSame([], $timeline->_oTemplate->getPostApi($event));
        $event['object_owner_id'] = $me;
        $event['content'] = ['owner_id' => $other];
        $this->assertSame('', $timeline->_oTemplate->getPost($event));
        $this->assertSame([], $timeline->_oTemplate->getPostApi($event));
        $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $timeline->serviceGetTimelineRepostAllowedView($event));
    }

    public function testMessengerRejectsNewAndExistingPrivateMessages(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_messenger'))
            $this->markTestSkipped('Messenger is not installed.');

        $other = $this->createMember('Messaging test');
        $this->bxLoginAsUser();
        $me = (int)bx_get_logged_profile_id();
        $messenger = BxDolModule::getInstance('bx_messenger');
        $lot = (int)$messenger->_oDb->createNewLot($me, ['title' => 'Blocking test', 'type' => BX_IM_TYPE_PRIVATE], [$me, $other]);
        $this->assertGreaterThan(0, $lot);
        try {
            $jot = (int)$messenger->_oDb->addJot($lot, 'Original', $me);
            $this->assertGreaterThan(0, $jot);
            $this->assertTrue(BxDolProfile::setBlock($other, true));
            $request = $_GET;
            try {
                $_GET = ['jot' => $jot, 'message' => 'Updated', 'action' => BX_JOT_REACTION_ADD, 'emoji_id' => 'smile', 'emoji' => ['id' => 'smile', 'native' => '🙂']];
                foreach (['actionEditJot', 'actionJotReaction', 'actionUpdateReaction'] as $method) {
                    ob_start();
                    try {
                        $messenger->$method();
                        $json = ob_get_contents();
                    } finally {
                        ob_end_clean();
                    }
                    $this->assertSame(['code' => 1], json_decode($json, true, 512, JSON_THROW_ON_ERROR));
                }
                $this->assertSame('Original', $messenger->_oDb->getJotById($jot)['message']);
                $this->assertEmpty($messenger->_oDb->getJotReactions($jot));
            } finally {
                $_GET = $request;
            }
            $this->assertFalse($messenger->onCheckContact($me, $other));
            $this->assertFalse($messenger->onCheckContact($other, $me));
            $this->assertSame(1, $messenger->saveParticipantsList([$me, $other])['code']);
            $this->assertSame(1, $messenger->saveParticipantsList([$me, $other], $lot)['code']);
            $this->assertTrue($this->bxCallProtected($messenger, 'hasBlockedParticipant', $lot));
            $this->assertSame(_t('_bx_messenger_contact_privacy_not_allowed'), $messenger->startCall($lot)['message']);
            $this->assertFalse($messenger->getCallAccess($lot));
            foreach ([['participants' => [$other]], ['lot' => $lot]] as $data) {
                $data['message'] = 'Test message';
                $this->assertSame(_t('_bx_messenger_contact_privacy_not_allowed'), $messenger->sendMessage($data, 0, $me));
            }
        } finally {
            $messenger->_oDb->deleteLot($lot);
        }
    }

    public function testOrganizationOnTheSameAccountIsIndependent(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_organizations'))
            $this->markTestSkipped('Organizations is not installed.');

        $person = $this->createMember('Organization owner');
        $this->bxLoginAsUser();
        $me = (int)bx_get_logged_profile_id();
        $result = bx_srv('bx_organizations', 'entity_add_forcedly', [$person, ['org_name' => 'Independent organization', 'allow_view_to' => BX_DOL_PG_ALL]]);
        $org = (int)($result['content']['profile_id'] ?? 0);
        $this->assertGreaterThan(0, $org);
        $this->assertSame(BxDolProfile::getInstance($person)->getAccountId(), BxDolProfile::getInstance($org)->getAccountId());

        $profile = BxDolProfile::getInstance($org);
        if (!$profile->isActive())
            $profile->activate(BX_PROFILE_ACTION_AUTO, $org, false);
        BxDolDb::getInstance()->cleanMemoryAll();
        $this->assertTrue($profile->isActive(), $profile->getStatus());
        $this->assertTrue($profile->canBeBlocked());

        $follows = BxDolConnection::getObjectInstance('sys_profiles_subscriptions');
        $follows->addConnection($me, $org);
        $follows->addConnection($org, $me);
        $this->assertTrue(BxDolProfile::setBlock($person, true));
        $this->assertFalse(BxDolProfile::isBlockedBy($me, $org, true));
        $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, BxDolProfile::getInstance($org)->checkAllowedProfileView());
        $this->assertTrue((bool)$follows->isConnected($me, $org));
        $this->assertTrue((bool)$follows->isConnected($org, $me));
        $this->assertTrue(BxDolProfile::setBlock($person, false));
        $this->assertTrue(BxDolProfile::setBlock($org, true));
        $this->assertFalse(BxDolProfile::isBlockedBy($me, $person, true));
        $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, BxDolProfile::getInstance($person)->checkAllowedProfileView());
        $this->assertFalse((bool)$follows->isConnected($me, $org));
        $this->assertFalse((bool)$follows->isConnected($org, $me));
    }

    public function testExistingConversationCanResumeOnlyAfterUnblock(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_convos'))
            $this->markTestSkipped('Conversations is not installed.');

        $other = $this->createMember('Conversation test');
        $this->bxLoginAsUser();
        $me = (int)bx_get_logged_profile_id();
        $module = BxDolModule::getInstance('bx_convos');
        $db = BxDolDb::getInstance();
        $db->query("INSERT INTO `bx_convos_conversations` SET `author` = :author, `added` = :now, `changed` = :now,
            `text` = 'Conversation between profiles', `last_reply_timestamp` = :now, `last_reply_profile_id` = :author, `last_reply_comment_id` = 0",
            ['author' => $me, 'now' => time()]);
        $id = (int)$db->lastId();
        $this->assertGreaterThan(0, $id);
        try {
            foreach ([$me, $other] as $member)
                $module->_oDb->conversationToFolder($id, BX_CNV_FOLDER_INBOX, $member, 0);

            $comments = BxDolCmts::getObjectInstance('bx_convos', $id);
            $this->assertTrue((bool)$comments->isPostAllowed());
            $this->assertTrue(BxDolProfile::setBlock($other, true));
            $this->assertFalse($comments->isPostAllowed());
            $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $module->checkAllowedContact($other));
            $this->assertTrue(BxDolProfile::setBlock($other, false));
            $this->assertTrue((bool)$comments->isPostAllowed());
        } finally {
            $db->query('DELETE FROM `bx_convos_conv2folder` WHERE `conv_id` = :id', ['id' => $id]);
            $db->query('DELETE FROM `bx_convos_conversations` WHERE `id` = :id', ['id' => $id]);
        }
    }

    private function createMember(string $sLabel): int
    {
        $sEmail = 'block-' . bin2hex(random_bytes(5)) . '@example.test';
        $a = (new BxTemplAccountForms())->createAccount([
            'name' => $sLabel,
            'email' => $sEmail,
            'password' => 'UnaTest1a',
        ], BX_PROFILE_ACTION_EXTERNAL, false);
        $this->assertArrayHasKey('account_id', $a, $a['error'] ?? '');

        $iAccountId = (int)$a['account_id'];
        $this->_aAccounts[] = $iAccountId;

        $iProfileId = 0;
        foreach (BxDolAccount::getInstance($iAccountId, true)->getProfiles(false) as $iId => $aProfile)
            if ($aProfile['type'] === 'bx_persons')
                $iProfileId = (int)$iId;

        if (!$iProfileId) {
            $r = bx_srv('bx_persons', 'entity_add_forcedly', [(int)$a['profile_id'], ['fullname' => $sLabel, 'allow_view_to' => BX_DOL_PG_ALL]]);
            $iProfileId = (int)($r['content']['profile_id'] ?? 0);
        }

        $this->assertGreaterThan(0, $iProfileId, 'Created person profile for ' . $sLabel);

        // Confirm account and activate both its system profile (used as author) and person profile
        // so isActive() and profile search queries treat the fixture as active.
        $oAccount = BxDolAccount::getInstance($iAccountId, true);
        if ($oAccount && !$oAccount->isConfirmed())
            $oAccount->updateEmailConfirmed(true);

        foreach (array_unique([(int)$a['profile_id'], $iProfileId]) as $iId) {
            $oProf = BxDolProfile::getInstance($iId);
            if ($oProf && $oProf->getStatus() !== BX_PROFILE_STATUS_ACTIVE)
                $oProf->activate(BX_PROFILE_ACTION_AUTO, $iId, false);
        }

        BxDolDb::getInstance()->cleanMemoryAll();

        return $iProfileId;
    }
}
