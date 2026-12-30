<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class CmtsReadPositionTest extends BxDolIntegrationTestCase
{
    private BxTemplCmts $oComments;
    private int $iAccount;
    private int $iThread;

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_timeline')) {
            $this->markTestSkipped('Timeline is not installed.');
        }
        $this->bxLoginAsAdmin();
        $this->iAccount = (int)getLoggedId();
        $this->iThread = random_int(1500000000, 1900000000);
        $this->oComments = new class('bx_timeline', $this->iThread) extends BxTemplCmts {
            public function tracksUnreadComments(): bool
            {
                return true;
            }

            public function isViewAllowed($isPerformAction = false)
            {
                return CHECK_ACTION_RESULT_ALLOWED;
            }

            public function getCommentRow($iCmtId)
            {
                return match ($iCmtId) {
                    3 => ['cmt_id' => 3, 'cmt_status_admin' => 'hidden'],
                    4 => ['cmt_id' => 4, 'cmt_status_admin' => 'pending'],
                    5 => ['cmt_id' => 5, 'cmt_status_admin' => 'active'],
                    default => false,
                };
            }
        };
    }

    protected function tearDown(): void
    {
        if (isset($this->oComments)) {
            BxDolDb::getInstance()->query('DELETE FROM sys_cmts_reads WHERE system_id = ? AND object_id BETWEEN ? AND ?',
                [$this->oComments->getSystemId(), $this->iThread, $this->iThread + 1]);
        }
        parent::tearDown();
    }

    public function testPositionsAreScopedAndCanOnlyAdvance(): void
    {
        $oQuery = $this->oComments->getQueryObject();
        $oQuery->advanceReadPosition($this->iAccount, $this->iThread, 12);
        $oQuery->advanceReadPosition($this->iAccount, $this->iThread, 9);
        $this->assertSame(12, $oQuery->getReadPosition($this->iAccount, $this->iThread));
        $this->assertSame(0, $oQuery->getReadPosition($this->iAccount + 1, $this->iThread));
        $this->assertSame(0, $oQuery->getReadPosition($this->iAccount, $this->iThread + 1));

        $aRow = ['cmt_id' => 13, 'cmt_status_admin' => 'active', 'cmt_author_id' => 0];
        $this->assertTrue($this->oComments->isUnreadComment($aRow));
        $aRow['cmt_author_id'] = -bx_get_logged_profile_id();
        $this->assertFalse($this->oComments->isUnreadComment($aRow));
        $this->assertSame(12, $oQuery->getReadPosition($this->iAccount, $this->iThread));
    }

    public function testRenderDoesNotMarkReadAndActionRequiresAnActiveComment(): void
    {
        $oQuery = $this->oComments->getQueryObject();
        $aRow = ['cmt_id' => 5, 'cmt_status_admin' => 'active', 'cmt_author_id' => 0];
        $this->assertTrue($this->oComments->shouldObserveComment($aRow));
        $this->assertFalse($this->oComments->isUnreadComment($aRow));

        $aServer = $_SERVER;
        try {
            $_SERVER['REQUEST_METHOD'] = 'GET';
            $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
            $_POST = ['token' => (string)BxDolForm::getCsrfToken(), 'comment' => 5];
            $this->oComments->actionMarkRead();
            $this->assertSame(0, $oQuery->getReadPosition($this->iAccount, $this->iThread));

            $_SERVER['REQUEST_METHOD'] = 'POST';
            foreach ([0, 2, 3, 4] as $iComment) {
                $_POST['comment'] = $iComment;
                $this->oComments->actionMarkRead();
                $this->assertSame(0, $oQuery->getReadPosition($this->iAccount, $this->iThread));
            }
            $_POST['comment'] = 5;
            $this->oComments->actionMarkRead();
            $this->assertSame(5, $oQuery->getReadPosition($this->iAccount, $this->iThread));
            $this->assertFalse($this->oComments->shouldObserveComment($aRow));
        } finally {
            $_SERVER = $aServer;
        }
    }

    public function testSharedCountersDoNotIncludeSessionScript(): void
    {
        $aParams = ['show_counter_empty' => true, 'show_counter_number_only' => true];
        $sCounter = $this->oComments->getCounter($aParams + ['show_script' => false]);
        $this->assertNotSame('', $sCounter);
        $this->assertStringNotContainsString('sReadToken', $sCounter);
        $this->assertStringNotContainsString('.cmtInit()', $sCounter);
        $this->assertStringContainsString('sReadToken', $this->oComments->getCounter($aParams + ['show_script' => true]));
    }

    public function testReadTokenIsReusedForTheSessionDuringOneRequest(): void
    {
        $sScript = $this->oComments->getJsScript();
        $this->assertSame(1, preg_match('/"sReadToken":"([^"]+)"/', $sScript, $aMatch));
        $this->assertTrue(BxDolForm::isCsrfTokenValid($aMatch[1], false));
        $this->assertTrue(str_contains($this->oComments->getJsScript(), $aMatch[0]));
        $this->assertTrue(str_contains($this->oComments->getCounter(['show_script' => true]), $aMatch[0]));
    }

    public function testGuestsNeverTrackComments(): void
    {
        $this->bxBecomeGuest();
        $this->assertFalse((new BxTemplCmts('bx_timeline', $this->iThread))->tracksUnreadComments());
    }
}
