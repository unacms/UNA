<?php

class BxDolCmtsRemovalTest extends BxDolTestCase
{
    private function comments(): BxDolCmts
    {
        return new class extends BxDolCmts {
            public array $aAllowed = [];
            public bool $bThread = false;
            public array $aLookups = [];
            public array $aDeletes = [];
            public bool $bCycle = false;

            public function __construct()
            {
                $this->_iId = 11;
                $this->_oQuery = $this;
            }

            public function getCommentsBy($aParams = [])
            {
                $this->aLookups[] = $aParams;
                if ($aParams['type'] === 'parent_id')
                    return [['cmt_id' => $this->bCycle ? 1 : 2]];
                $iId = $aParams['id'];
                return [
                    'cmt_id' => $iId, 'cmt_object_id' => 11, 'cmt_author_id' => 8,
                    'cmt_parent_id' => $iId === 1 ? 0 : 1, 'cmt_replies' => $iId === 1 ? 1 : 0,
                ];
            }

            public function isRemoveAllowed($aCmt, $isPerformAction = false)
            {
                return in_array($aCmt['cmt_id'], $this->aAllowed, true);
            }

            public function isThreadRemovalAllowed()
            {
                return $this->bThread;
            }

            public function isModerator($isPerformAction = false)
            {
                return true;
            }

            public function removeComment($iObjectId, $iId, $iParentId)
            {
                $this->aDeletes[] = $iId;
                return false;
            }

            public function getObjectAuthorId($iObjectId = 0)
            {
                return 8;
            }

            public function getObjectPrivacyView($iObjectId = 0)
            {
                return BX_DOL_PG_ALL;
            }

            protected function _getAuthorId()
            {
                return 9;
            }
        };
    }

    public function testRootPermissionIsCheckedBeforeReadingReplies(): void
    {
        $o = $this->comments();
        $o->bThread = true;
        $o->aAllowed = [2];
        $this->assertArrayHasKey('msg', $o->remove(1));
        $this->assertCount(1, $o->aLookups);
        $this->assertSame([], $o->aDeletes);
    }

    public function testEditModeratorCannotDeleteOthersReplies(): void
    {
        $o = $this->comments();
        $o->aAllowed = [1, 2];
        $this->assertTrue($o->isModerator());
        $this->assertFalse($o->canRemoveComment(['cmt_id' => 1, 'cmt_replies' => 1]));
        $this->assertTrue($o->canRemoveComment(['cmt_id' => 2, 'cmt_replies' => 0]));
        $this->assertArrayHasKey('msg', $o->remove(1));
        $this->assertCount(1, $o->aLookups);
        $this->assertSame([], $o->aDeletes);
    }

    public function testChildFailureStopsBeforeDeletingParent(): void
    {
        $o = $this->comments();
        $o->bThread = true;
        $o->aAllowed = [1, 2];
        $this->assertTrue($o->canRemoveComment(['cmt_id' => 1, 'cmt_replies' => 1]));
        $this->assertArrayHasKey('msg', $o->remove(1));
        $this->assertSame(11, $o->aLookups[1]['object_id']);
        $this->assertSame([2], $o->aDeletes);
    }

    public function testMismatchedObjectAndCyclicDataStopRemoval(): void
    {
        $o = $this->comments();
        $o->bThread = true;
        $o->aAllowed = [1, 2];
        $o->setId(12);
        $this->assertArrayHasKey('msg', $o->remove(1));
        $this->assertCount(1, $o->aLookups);
        $o->setId(11);
        $o->bCycle = true;
        $this->assertArrayHasKey('msg', $o->remove(1));
        $this->assertSame([], $o->aDeletes);
    }
}
