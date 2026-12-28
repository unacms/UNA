<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class DolphinTimelineTargetsTest extends BxDolIntegrationTestCase
{
    private $oMigration;
    private int $iProfile;

    protected function setUp(): void
    {
        parent::setUp();
        $oModules = BxDolModuleQuery::getInstance();
        if (!$oModules->isEnabledByName('bx_dolphin_migration') || !$oModules->isEnabledByName('bx_timeline') || !$oModules->isEnabledByName('bx_posts')) {
            $this->markTestSkipped('Requires Dolphin Migration, Timeline and Posts.');
        }
        $this->oMigration = BxDolModule::getInstance('bx_dolphin_migration');
        bx_import('Timeline', $this->oMigration->_aModule);
        $this->iProfile = (int)BxDolProfile::getInstanceAccountProfile($this->bxAccount('admin')->id())->id();
    }

    private function importer(): BxDolMTimeline
    {
        // Stand in for the Dolphin database and its import ledger. Use an existing
        // source key to exercise the real UNA lookup without changing a table.
        $oSource = null;
        $oImport = new class($this->oMigration, $oSource) extends BxDolMTimeline {
            public int $iTransfers = 0;

            protected function getProfileId($iId)
            {
                return $iId;
            }

            protected function isModuleContentTransferred($sModule)
            {
                ++$this->iTransfers;
                return 1;
            }
        };
        (new ReflectionProperty($oImport, '_sTransferFieldIdent'))->setValue($oImport, 'id');
        return $oImport;
    }

    private function format(BxDolMTimeline $oImport, array $aInfo): array
    {
        $aInfo += ['owner_id' => $this->iProfile, 'object_id' => 1, 'action' => 'add', 'date' => time(), 'active' => 1, 'hidden' => 0];
        $this->bxCallProtected($oImport, 'loadTargets', [$aInfo]);
        return $this->bxCallProtectedArgs($oImport, 'getFormatedData', [&$aInfo]);
    }

    public function testAbsentAndDisabledDestinationsAreSkipped(): void
    {
        $oImport = $this->importer();
        $this->assertSame([], $this->format($oImport, ['type' => 'unknown']));
        $this->assertSame([], $this->format($oImport, ['type' => 'wall_common_repost', 'content' => serialize(['type' => 'unknown'])]));
        $this->assertSame([], $this->format($oImport, ['type' => 'bx_blogs', 'action' => 'delete']));
        $this->assertSame([], $this->format($oImport, ['type' => 'bx_blogs', 'object_id' => 0]));

        foreach (['broken', serialize(new stdClass()), serialize(1)] as $sInvalid) {
            $this->assertSame([], $this->format($oImport, ['type' => 'wall_common_repost', 'content' => $sInvalid]));
        }

        $oModules = BxDolModuleQuery::getInstance();
        $sKey = 'sys_module_enabled_bx_posts';
        try {
            $iEnabled = &$oModules->fromMemory($sKey, 'getOne', 'SELECT 0');
            $iEnabled = 0;
            $aPost = ['type' => 'bx_blogs', 'object_id' => 1, 'action' => 'create'];
            $this->assertSame([], $this->format($oImport, $aPost));
            $this->assertSame([], $this->format($oImport, ['type' => 'wall_common_repost', 'content' => serialize($aPost)]));
            $this->assertSame(0, $oImport->iTransfers);
        } finally {
            $oModules->cleanMemory($sKey);
        }
        $oMissing = $this->importer();
        (new ReflectionProperty($oMissing, '_sTransferFieldIdent'))->setValue($oMissing, 'no_such_transfer_key');
        $this->assertSame([], $this->format($oMissing, $aPost));
    }

    public function testTransferredItemAndRepostKeepOwnerAndPrivacy(): void
    {
        $oDb = BxDolDb::getInstance();
        $oImport = $this->importer();
        $iEvent = 0;
        $oDb->query("INSERT INTO `bx_posts_posts` SET `author`=:author, `added`=:now, `changed`=:now, `published`=:now, `thumb`=0, `thumb_data`='', `title`='Test post', `cat`=1, `multicat`='', `abstract`='', `text`='Test', `labels`='', `location`='', `allow_view_to`='2'", [
            'author' => $this->iProfile, 'now' => time(),
        ]);
        $iPost = (int)$oDb->lastId();
        $this->assertGreaterThan(0, $iPost);
        try {
            $aPost = ['type' => 'bx_blogs', 'action' => 'add', 'object_id' => $iPost];
            $aEvent = $this->format($oImport, $aPost);
            $this->assertSame('bx_posts', $aEvent['type']);
            $this->assertSame('Test post', $aEvent['title']);
            $this->assertSame($iPost, (int)$aEvent['object_id']);
            $iEvent = $this->oMigration->_oDb->insertTimelineEvent($aEvent);
            $this->assertGreaterThan(0, $iEvent);
            $aSaved = $oDb->getRow("SELECT * FROM `bx_timeline_events` WHERE `id`=:id", ['id' => $iEvent]);
            $this->assertSame('2', $aSaved['object_privacy_view']);
            $this->assertSame($this->iProfile, (int)$aSaved['object_owner_id']);

            $aRepost = ['type' => 'wall_common_repost', 'content' => serialize($aPost)];
            $aShared = $this->format($oImport, $aRepost);
            $this->assertSame('2', $aShared['privacy']);
            $this->assertSame('bx_posts', unserialize($aShared['content'], ['allowed_classes' => false])['type']);

            $oDb->query("UPDATE `bx_posts_posts` SET `status_admin`='hidden' WHERE `id`=:id", ['id' => $iPost]);
            $this->assertSame([], $this->format($oImport, $aPost));
            $this->assertSame([], $this->format($oImport, $aRepost));
            $this->assertSame(1, $oImport->iTransfers);
            $this->assertSame('timeline_common_post', $this->format($oImport, ['type' => 'wall_common_text', 'content' => 'Hello'])['type']);
        } finally {
            $oDb->query("DELETE FROM `bx_timeline_events` WHERE `id`=:id", ['id' => $iEvent]);
            $oDb->query("DELETE FROM `bx_posts_posts` WHERE `id`=:id", ['id' => $iPost]);
        }
    }
}
