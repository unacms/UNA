<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ClassAnswerLimitTest extends BxDolIntegrationTestCase
{
    private array $aClasses = [];
    private int $iGroup = 0;
    private int $iContext = 0;

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_classes'))
            $this->markTestSkipped('Classes is not installed.');

        $this->bxLoginAsAdmin();
    }

    protected function tearDown(): void
    {
        $oDb = BxDolDb::getInstance();
        foreach ($this->aClasses as $iClass) {
            $oCmts = BxDolCmts::getObjectInstance('bx_classes', $iClass);
            (function () { $this->_unsetFormObject(); })->call($oCmts);
            $oCmts->onObjectDelete($iClass);
            if (BxDolModuleQuery::getInstance()->isEnabledByName('bx_notifications'))
                $oDb->query("DELETE FROM `bx_notifications_events` WHERE `type` = 'bx_classes' AND `object_id` = :id
                    AND `action` = 'answer_reviewed'", ['id' => (string)$iClass]);
            $oDb->query("DELETE FROM `bx_classes_statuses` WHERE `class_id` = :id", ['id' => $iClass]);
            $oDb->query("DELETE FROM `bx_classes_classes` WHERE `id` = :id", ['id' => $iClass]);
        }
        if ($this->iContext) {
            $oDb->query("DELETE FROM `bx_groups_fans` WHERE `content` = :id", ['id' => $this->iContext]);
            $oDb->query("DELETE FROM `sys_profiles` WHERE `id` = :id", ['id' => $this->iContext]);
            $oDb->query("DELETE FROM `bx_groups_data` WHERE `id` = :id", ['id' => $this->iGroup]);
        }
        parent::tearDown();
    }

    private function lesson(int $iMode, int $iAuthor = 0, int $iCompletion = 2)
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `bx_classes_classes` SET `title` = 'Answer limit', `text` = 'Question',
            `author` = :author, `avail` = 1, `cmts` = :mode, `allow_view_to` = :privacy, `completed_when` = :completion",
            ['author' => $iAuthor, 'mode' => $iMode, 'privacy' => $this->iContext ? -$this->iContext : BX_DOL_PG_ALL, 'completion' => $iCompletion]);
        $iClass = (int)$oDb->lastId();
        $this->aClasses[] = $iClass;
        return BxDolCmts::getObjectInstance('bx_classes', $iClass);
    }

    private function post($oCmts, int $iParent = 0, int $iAuthor = 0): array
    {
        (function () { $this->_unsetFormObject(); })->call($oCmts);
        return BxDolApiV2Search::isolated(function () use ($oCmts, $iParent, $iAuthor) {
            return $oCmts->add(['cmt_author_id' => $iAuthor ?: bx_get_logged_profile_id(),
                'cmt_parent_id' => $iParent, 'cmt_text' => 'Answer ' . bin2hex(random_bytes(6))]);
        });
    }

    public function testOnlyRootAnswersCountAndTheLimitIsPerClass(): void
    {
        $oFirst = $this->lesson(4);
        $oSecond = $this->lesson(4);
        $aFirst = $this->post($oFirst);
        $this->assertNotEmpty($aFirst['id'], json_encode($aFirst));
        $iParent = (int)$aFirst['id'];

        $this->assertSame(2, $this->post($oFirst)['code'] ?? null);
        $this->assertNotEmpty($this->post($oFirst, $iParent)['id']);
        $this->assertNotEmpty($this->post($oFirst, $iParent)['id']);
        $this->assertSame(2, $this->post($oSecond, $iParent)['code'] ?? null);
        $this->assertNotEmpty($this->post($oSecond)['id']);
        $this->assertSame(_t('_bx_classes_cmts_already_answered'), $oFirst->getFormPost()['msg'] ?? null);
        $this->assertSame(1, (int)BxDolDb::getInstance()->getOne("SELECT COUNT(*) FROM `bx_classes_cmts`
            WHERE `cmt_object_id` = :id AND `cmt_parent_id` = 0", ['id' => $oFirst->getId()]));
    }

    public function testStudentsHaveIndependentLimitsAndRepliesDoNotUseAnAnswer(): void
    {
        $iFirst = bx_get_logged_profile_id();
        $this->bxLoginAsUser();
        $iSecond = bx_get_logged_profile_id();
        $this->assertNotSame($iFirst, $iSecond);
        $oCmts = $this->lesson(4);
        $iParent = (int)$this->post($oCmts, 0, $iFirst)['id'];
        $this->assertNotEmpty($this->post($oCmts, $iParent, $iSecond)['id']);
        $this->assertNotEmpty($this->post($oCmts, 0, $iSecond)['id']);
        $this->assertSame(2, $this->post($oCmts, 0, $iFirst)['code'] ?? null);
        $this->assertSame(2, $this->post($oCmts, 0, $iSecond)['code'] ?? null);
    }

    public function testAppCanStillReplyAfterAnAnonymousAnswer(): void
    {
        $aGet = $_GET;
        $aPost = $_POST;
        try {
            $_GET = ['api' => 1];
            $_POST = [];
            $oCmts = $this->lesson(4);
            $iStudent = (int)bx_get_logged_profile_id();
            $iAnswer = (int)$this->post($oCmts, 0, -$iStudent)['id'];
            $this->assertSame(-$iStudent, (int)$oCmts->getCommentSimple($iAnswer)['cmt_author_id']);
            $this->assertSame('_bx_classes_cmts_already_answered', $this->post($oCmts)['message']);
            $this->assertSame('_bx_classes_cmts_already_answered', $this->post($oCmts, 0, -$iStudent)['message']);

            $oService = new BxTemplCmtsServices();
            $aParams = ['module' => 'bx_classes', 'object_id' => $oCmts->getId()];
            (function () { $this->_unsetFormObject(); })->call($oCmts);
            $aBlock = $oService->serviceGetDataApi($aParams);
            $this->assertNotEmpty($aBlock['form']);

            // NEO sends the parent in the form body and leaves parent_id out of the URL.
            $_POST = ['cmt_parent_id' => $iAnswer, 'cmt_text' => 'Student reply', 'cmt_submit' => 'Post',
                'sys' => 'bx_classes', 'id' => $oCmts->getId(), 'action' => 'SubmitPostForm'];
            (function () { $this->_unsetFormObject(); })->call($oCmts);
            $oService->serviceGetDataApi($aParams);
            $this->assertSame(1, (int)BxDolDb::getInstance()->getOne("SELECT COUNT(*) FROM `bx_classes_cmts`
                WHERE `cmt_object_id` = :id AND `cmt_parent_id` = :parent", ['id' => $oCmts->getId(), 'parent' => $iAnswer]));
        } finally {
            $_GET = $aGet;
            $_POST = $aPost;
        }
    }

    public function testReviewedLessonNeedsApprovalAndARejectedStudentCanTryAgain(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_groups'))
            $this->markTestSkipped('Groups is not installed.');

        $oDb = BxDolDb::getInstance();
        $iTeacher = (int)bx_get_logged_profile_id();
        $iAccount = (int)BxDolSession::getInstance()->getUserId();
        $this->bxLoginAsUser();
        $iStudent = (int)bx_get_logged_profile_id();
        $this->assertNotSame($iTeacher, $iStudent);
        $oDb->query("INSERT INTO `bx_groups_data` SET `author` = :teacher, `group_name` = 'Review class',
            `status` = 'active', `status_admin` = 'active', `allow_view_to` = :privacy", ['teacher' => $iTeacher, 'privacy' => BX_DOL_PG_ALL]);
        $this->iGroup = (int)$oDb->lastId();
        $oDb->query("INSERT INTO `sys_profiles` SET `account_id` = :account, `type` = 'bx_groups', `content_id` = :id, `status` = 'active'",
            ['account' => $iAccount, 'id' => $this->iGroup]);
        $this->iContext = (int)$oDb->lastId();
        foreach ([$iTeacher, $iStudent] as $iProfile)
            $oDb->query("INSERT INTO `bx_groups_fans` SET `initiator` = :profile, `content` = :context, `mutual` = 1, `added` = :now",
                ['profile' => $iProfile, 'context' => $this->iContext, 'now' => time()]);

        $oModule = BxDolModule::getInstance('bx_classes');
        $oCmts = $this->lesson(4, $iTeacher, 3);
        $iClass = (int)$oCmts->getId();
        $aClass = $oModule->_oDb->getContentInfoById($iClass);
        $iFirst = (int)$this->post($oCmts)['id'];
        $fnDecide = (function ($iId, $sDecision) use ($iClass) {
            return $this->reviewAnswer($iClass, $iId, $sDecision);
        })->bindTo($oModule, $oModule);
        $this->assertSame('pending', $oCmts->getCommentSimple($iFirst)['cmt_answer']);
        $this->assertFalse($fnDecide($iFirst, 'approved'));
        $this->assertFalse($oModule->serviceAnswerReviews($this->iContext));
        $this->assertSame(_t('_bx_classes_txt_err_answer_required'), $oModule->checkAllowedMarkAsCompleted($aClass, false, $iStudent));

        $this->bxLoginAsAdmin();
        $this->assertStringContainsString(_t('_bx_classes_answers_pending'), $oModule->serviceAnswerReviews($this->iContext));
        $this->assertFalse($fnDecide($iFirst, 'invalid'));
        $this->assertTrue($fnDecide($iFirst, 'rejected'));
        $this->assertFalse($fnDecide($iFirst, 'approved'));
        $this->assertFalse($oModule->_oDb->hasApprovedAnswer($iClass, $iStudent));

        $this->bxLoginAsUser();
        $this->assertSame('rejected', $oCmts->getCommentSimple($iFirst)['cmt_answer']);
        $iSecond = (int)$this->post($oCmts)['id'];
        $this->assertNotSame($iFirst, $iSecond);
        $this->assertSame('pending', $oCmts->getCommentSimple($iSecond)['cmt_answer']);
        $this->bxBecomeGuest();
        $this->assertArrayNotHasKey('cmt_answer', $oCmts->getCommentSimple($iSecond));
        $this->assertArrayNotHasKey('cmt_answer', $oCmts->getDataAPI($oCmts->getCommentRow($iSecond)));
        $this->assertFalse($oModule->serviceAnswerReviews($this->iContext));
        $this->bxLoginAsAdmin();
        $this->assertTrue($fnDecide($iSecond, 'approved'));
        $this->assertFalse($fnDecide($iSecond, 'approved'));
        $this->assertCount(0, $oModule->_oDb->getAnswersForReview($this->iContext, false, 0, 10));
        $this->assertCount(2, $oModule->_oDb->getAnswersForReview($this->iContext, true, 0, 10));

        $this->bxLoginAsUser();
        $this->assertSame('approved', $oCmts->getCommentSimple($iSecond)['cmt_answer']);
        $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $oModule->checkAllowedMarkAsCompleted($aClass, false, $iStudent));
        $this->assertSame('_bx_classes_cmts_already_answered', $this->post($oCmts)['message']);
        if (BxDolModuleQuery::getInstance()->isEnabledByName('bx_notifications')) {
            $aEvents = $oDb->getAll("SELECT * FROM `bx_notifications_events` WHERE `type` = 'bx_classes'
                AND `object_id` = :id AND `action` = 'answer_reviewed' ORDER BY `id`", ['id' => (string)$iClass]);
            $this->assertCount(2, $aEvents);
            foreach (['rejected', 'approved'] as $i => $sStatus) {
                $this->assertSame($iStudent, (int)$aEvents[$i]['object_owner_id']);
                $this->assertSame('_bx_classes_txt_notification_answer_' . $sStatus,
                    $oModule->serviceGetNotificationsAnswerReviewed($aEvents[$i])['lang_key']);
            }
        }
    }

    public function testHiddenReviewStateStillLocksAnswersAfterChangingCompletionMode(): void
    {
        $iTeacher = (int)bx_get_logged_profile_id();
        $this->bxLoginAsUser();
        $oCmts = $this->lesson(2, $iTeacher);
        $iReply = (int)$this->post($oCmts)['id'];
        $aIds = [];
        foreach (['pending', 'approved', 'rejected'] as $sState) {
            $iId = (int)$this->post($oCmts)['id'];
            BxDolDb::getInstance()->query("UPDATE `bx_classes_cmts` SET `cmt_answer` = :state
                WHERE `cmt_id` = :id AND `cmt_object_id` = :class",
                ['state' => $sState, 'id' => $iId, 'class' => $oCmts->getId()]);
            $aIds[] = $iId;
        }

        foreach (['author', 'admin'] as $sViewer) {
            if ($sViewer === 'admin')
                $this->bxLoginAsAdmin();
            $this->assertTrue($oCmts->isEditAllowed($oCmts->getCommentSimple($iReply)), $sViewer);
            foreach ($aIds as $iId) {
                $aPreview = $oCmts->getCommentRow($iId);
                unset($aPreview['cmt_answer']);
                $this->assertFalse($oCmts->isEditAllowed($aPreview), $sViewer);
                $aRow = $oCmts->getCommentSimple($iId);
                $this->assertArrayNotHasKey('cmt_answer', $aRow);
                $this->assertFalse($oCmts->isEditAllowed($aRow), $sViewer);
                $this->assertFalse($oCmts->isEditAllowed($oCmts->getCommentRow($iId)), $sViewer);
            }
        }
    }

    public function testDefaultCommentsAndTeacherFeedbackStayUnlimited(): void
    {
        foreach ([$this->lesson(2), $this->lesson(4, bx_get_logged_profile_id())] as $oCmts) {
            $this->assertNotEmpty($this->post($oCmts)['id']);
            $this->assertNotEmpty($this->post($oCmts)['id']);
        }
    }
}
