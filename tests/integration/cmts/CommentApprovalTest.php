<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class CommentApprovalTest extends BxDolIntegrationTestCase
{
    private array $rows = [];
    private int $comment = 0;

    protected function tearDown(): void
    {
        foreach ($this->rows as $iId)
            CommentApprovalTestDb::removeGlobal($iId);
        if ($this->comment)
            CommentApprovalTestDb::removeComment($this->comment);
        parent::tearDown();
    }

    public function testApprovalUsesGlobalIdAndNotifiesOnlyOnTransition(): void
    {
        $oModules = BxDolModuleQuery::getInstance();
        foreach (['bx_notifications', 'bx_persons', 'bx_posts'] as $sModule)
            if (!$oModules->isEnabledByName($sModule))
                $this->markTestSkipped($sModule . ' is not installed.');

        $this->bxLoginAsUser();
        $iAuthor = (int)bx_get_logged_profile_id();
        $this->bxLoginAsAdmin();
        $iModerator = (int)bx_get_logged_profile_id();
        $this->assertNotSame($iModerator, $iAuthor);
        $iContent = (int)BxDolProfile::getInstance($iAuthor)->getContentId();
        $this->comment = CommentApprovalTestDb::addComment($iAuthor, $iContent);
        $this->rows[] = $iId = CommentApprovalTestDb::addGlobal('bx_persons', $this->comment, $iAuthor);
        $this->rows[] = $iOther = CommentApprovalTestDb::addGlobal('bx_posts', $this->comment, $iModerator);

        $oGrid = BxDolGrid::getObjectInstance('sys_cmts_administration');
        $oEnable = new ReflectionMethod($oGrid, '_enable');
        $this->assertTrue($oEnable->invoke($oGrid, $iId, 1));
        $this->assertSame('active', BxDolCmts::getGlobalInfo($iId)['status_admin']);
        $this->assertSame('pending', BxDolCmts::getGlobalInfo($iOther)['status_admin']);
        $aEvents = CommentApprovalTestDb::events($iId);
        $this->assertCount(1, $aEvents);
        $this->assertSame($iAuthor, (int)$aEvents[0]['object_owner_id']);
        $this->assertSame($iModerator, (int)$aEvents[0]['author_id']);
        $this->assertSame([], CommentApprovalTestDb::events($iOther));

        $this->assertFalse($oEnable->invoke($oGrid, $iId, 1));
        $this->assertTrue($oEnable->invoke($oGrid, $iId, 0));
        $this->assertTrue($oEnable->invoke($oGrid, $iId, 1));
        $this->assertCount(1, CommentApprovalTestDb::events($iId));

        bx_alert('comment', 'deleted', $this->comment, $iModerator, ['comment_uniq_id' => $iId]);
        $this->assertSame([], CommentApprovalTestDb::events($iId));
    }
}

final class CommentApprovalTestDb
{
    public static function addComment(int $iAuthor, int $iContent): int
    {
        $oDb = BxDolDb::getInstance();
        $iId = 1 + (int)$oDb->getOne("SELECT GREATEST(
            COALESCE((SELECT MAX(`cmt_id`) FROM `bx_persons_cmts`), 0),
            COALESCE((SELECT MAX(`cmt_id`) FROM `bx_posts_cmts`), 0))");
        $iCount = $oDb->query("INSERT INTO `bx_persons_cmts` SET `cmt_id`=:id, `cmt_author_id`=:author, `cmt_object_id`=:content, `cmt_text`='Comment approval test', `cmt_time`=:time", [
            'id' => $iId, 'author' => $iAuthor, 'content' => $iContent, 'time' => time(),
        ]);
        if (!$iCount)
            throw new RuntimeException('Unable to create the comment fixture.');
        return $iId;
    }

    public static function addGlobal(string $sName, int $iLocalId, int $iAuthor): int
    {
        $oDb = BxDolDb::getInstance();
        $iCount = $oDb->query("INSERT INTO `sys_cmts_ids` (`system_id`, `cmt_id`, `author_id`, `status_admin`)
            SELECT `ID`, :local_id, :author, 'pending' FROM `sys_objects_cmts` WHERE `Name`=:name", [
            'local_id' => $iLocalId, 'author' => $iAuthor, 'name' => $sName,
        ]);
        if (!$iCount)
            throw new RuntimeException('Unable to create the comment moderation fixture.');
        return (int)$oDb->lastId();
    }

    public static function events(int $iId): array
    {
        return BxDolDb::getInstance()->getAll("SELECT `object_owner_id`, `author_id` FROM `bx_notifications_events`
            WHERE `type`='sys_cmts' AND `action`='approved' AND `object_id`=:id", ['id' => $iId]);
    }

    public static function removeGlobal(int $iId): void
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query("DELETE FROM `bx_notifications_events` WHERE `type`='sys_cmts' AND `action`='approved' AND `object_id`=:id", ['id' => $iId]);
        $oDb->query("DELETE FROM `sys_cmts_ids` WHERE `id`=:id", ['id' => $iId]);
    }

    public static function removeComment(int $iId): void
    {
        BxDolDb::getInstance()->query("DELETE FROM `bx_persons_cmts` WHERE `cmt_id`=:id", ['id' => $iId]);
    }
}
