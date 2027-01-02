<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class CmtsAuthorCountTest extends BxDolIntegrationTestCase
{
    public function testThreadCountsFollowVisibilityAndReuseOneQuery(): void
    {
        $this->bxBecomeGuest();
        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_timeline'))
            $this->markTestSkipped('Timeline is not installed.');

        $oDb = BxDolDb::getInstance();
        $iAuthor = (int)$oDb->getOne("SELECT id FROM sys_profiles WHERE status = 'active' LIMIT 1");
        $this->assertGreaterThan(0, $iAuthor);
        $oCmts = new class('bx_timeline', 91) extends BxTemplCmts {
            public bool $moderator = false;
            public function isModerator($isPerformAction = false)
            {
                return $this->moderator;
            }
        };
        $oQuery = new class($oCmts) extends BxDolCmtsQuery {
            public int $calls = 0;
            public function useFixtures(): void
            {
                $this->_sTable = 'test_cmt_counts';
                $this->_sTableIds = 'test_cmt_count_ids';
            }
            public function getThreadAuthorCounts($iId, $iViewerId)
            {
                $this->calls++;
                return parent::getThreadAuthorCounts($iId, $iViewerId);
            }
        };
        $oQuery->useFixtures();
        $this->bxSetProtected($oCmts, '_oQuery', $oQuery, BxDolCmts::class);
        $oDb->query('CREATE TEMPORARY TABLE test_cmt_counts LIKE bx_timeline_comments');
        try {
            $oDb->query('CREATE TEMPORARY TABLE test_cmt_count_ids LIKE sys_cmts_ids');
            $iSystem = (int)$oCmts->getSystemId();
            foreach([[91, $iAuthor, 'active'], [91, $iAuthor, 'active'], [91, $iAuthor, 'hidden'],
                     [91, $iAuthor, 'pending'], [91, -$iAuthor, 'active'], [91, 0, 'active'],
                     [92, $iAuthor, 'active']] as $i => [$iObject, $iProfile, $sState]) {
                $oDb->query('INSERT INTO test_cmt_counts SET cmt_id = ?, cmt_object_id = ?, cmt_author_id = ?,
                    cmt_vparent_id = ?, cmt_text = ?, cmt_time = ?', [$i+1, $iObject, $iProfile, $i == 1 ? 1 : 0, 'Count', time()]);
                $oDb->query('INSERT INTO test_cmt_count_ids SET system_id = ?, cmt_id = ?, author_id = ?, status_admin = ?',
                    [$iSystem, $i+1, $iProfile, $sState]);
            }

            $aRow = ['cmt_object_id' => 91, 'cmt_author_id' => $iAuthor];
            foreach([0, -$iAuthor] as $iAnonymous)
                $this->assertSame(0, $oCmts->getThreadAuthorCount(['cmt_object_id' => 91, 'cmt_author_id' => $iAnonymous]));
            $this->assertSame(0, $oQuery->calls);
            $this->assertSame(2, $oCmts->getThreadAuthorCount($aRow));
            $this->assertSame(2, $oCmts->getThreadAuthorCount($aRow));
            $this->assertSame(1, $oQuery->calls);
            $this->assertSame(4, (int)$oQuery->getThreadAuthorCounts(91, $iAuthor)[$iAuthor]);
            $oCmts->moderator = true;
            $this->assertSame(4, $oCmts->getThreadAuthorCount($aRow));
            $oCmts->setId(92);
            $this->assertSame(0, $oCmts->getThreadAuthorCount($aRow));
            $aRow['cmt_object_id'] = 92;
            $this->assertSame(1, $oCmts->getThreadAuthorCount($aRow));
        }
        finally {
            $oDb->query('DROP TEMPORARY TABLE IF EXISTS test_cmt_counts, test_cmt_count_ids');
        }
    }
}
