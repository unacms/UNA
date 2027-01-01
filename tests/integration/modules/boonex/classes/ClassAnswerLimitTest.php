<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ClassAnswerLimitTest extends BxDolIntegrationTestCase
{
    private array $aClasses = [];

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
            $oDb->query("DELETE FROM `bx_classes_statuses` WHERE `class_id` = :id", ['id' => $iClass]);
            $oDb->query("DELETE FROM `bx_classes_classes` WHERE `id` = :id", ['id' => $iClass]);
        }
        parent::tearDown();
    }

    private function lesson(int $iMode, int $iAuthor = 0)
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `bx_classes_classes` SET `title` = 'Answer limit', `text` = 'Question',
            `author` = :author, `avail` = 1, `cmts` = :mode, `allow_view_to` = :privacy, `completed_when` = 2",
            ['author' => $iAuthor, 'mode' => $iMode, 'privacy' => BX_DOL_PG_ALL]);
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

    public function testDefaultCommentsAndTeacherFeedbackStayUnlimited(): void
    {
        foreach ([$this->lesson(2), $this->lesson(4, bx_get_logged_profile_id())] as $oCmts) {
            $this->assertNotEmpty($this->post($oCmts)['id']);
            $this->assertNotEmpty($this->post($oCmts)['id']);
        }
    }
}
