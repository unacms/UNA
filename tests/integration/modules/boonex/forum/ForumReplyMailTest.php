<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

require_once dirname(__DIR__, 3) . '/account/BxDolAccountMailTestCase.php';

#[Group('integration')]
class ForumReplyMailTest extends BxDolAccountMailTestCase
{
    public static function deliveryCases(): array
    {
        return [
            'Notifications controls delivery' => [true, false, 0],
            'standalone Discussions' => [false, false, 1],
            'author replying to own discussion' => [false, true, 0],
        ];
    }

    #[DataProvider('deliveryCases')]
    public function testReplyMail(bool $bNotifications, bool $bOwnReply, int $iExpected): void
    {
        $oModules = BxDolModuleQuery::getInstance();
        if (!$oModules->isEnabledByName('bx_forum')) {
            $this->markTestSkipped('Discussions are not installed.');
        }

        $oForum = BxDolModule::getInstance('bx_forum');
        $iAuthor = (int)BxDolProfile::getInstanceAccountProfile($this->bxAccount('admin')->id())->id();
        $iSender = $bOwnReply ? $iAuthor : (int)BxDolProfile::getInstanceAccountProfile($this->bxAccount('user')->id())->id();
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `bx_forum_discussions` SET `author` = :author, `added` = :now, `changed` = :now, `lr_timestamp` = :now, `thumb` = 0, `thumb_data` = '', `title` = 'Reply mail test', `cat` = 1, `multicat` = '', `text` = 'Fixture', `text_comments` = '', `lr_profile_id` = :author, `lr_comment_id` = 0, `labels` = ''", [
            'author' => $iAuthor,
            'now' => time(),
        ]);
        $iId = (int)$oDb->lastId();

        // Simulate both installations in this request only. Leave the modules on disk and in the database alone.
        $sKey = 'sys_module_enabled_bx_notifications';
        try {
            $iEnabled = &$oModules->fromMemory($sKey, 'getOne', 'SELECT 0');
            $iEnabled = (int)$bNotifications;
            $this->assertSame($bNotifications, $oModules->isEnabledByName('bx_notifications'));
            $this->assertTrue($oForum->serviceTriggerCommentPost($iId, $iSender, 17, time(), 'Example reply'));
            $this->assertSame(17, (int)$oDb->getOne("SELECT `lr_comment_id` FROM `bx_forum_discussions` WHERE `id` = :id", ['id' => $iId]));
            $this->assertCount($iExpected, $this->bxMailsTo($this->bxTestEmail('admin')));
        } finally {
            $oModules->cleanMemory($sKey);
            $oDb->query("DELETE FROM `bx_forum_discussions` WHERE `id` = :id", ['id' => $iId]);
        }
    }
}
