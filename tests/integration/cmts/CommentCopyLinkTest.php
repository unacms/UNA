<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class CommentCopyLinkTest extends BxDolIntegrationTestCase
{
    public function testCopyLinkResolvesOnlyForTheReadableDiscussionComment(): void
    {
        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_forum'))
            $this->markTestSkipped('Discussions is not installed.');

        // An earlier app request can have cached the API version of the menu.
        $aGet = $_GET;
        try {
            unset($_GET['api']);
            $oMenu = new BxTemplCmtsMenuManage(BxDolMenuQuery::getMenuObject('sys_cmts_item_manage'), false);
        }
        finally {
            $_GET = $aGet;
        }

        $oThread = new class {
            public string $sSystem = 'bx_forum';
            public int $iId = 21;
            public string $sStatus = 'active';
            public bool $bReadable = true;
            public int $iUrls = 0;

            public function getSystemName() { return $this->sSystem; }
            public function getId() { return $this->iId; }
            public function getJsObjectName() { return 'oComments'; }
            public function getCommentRow($iId)
            {
                return ['cmt_id' => $iId, 'cmt_pinned' => 0, 'cmt_status_admin' => $this->sStatus];
            }
            public function isViewAllowed() { return $this->bReadable ? CHECK_ACTION_RESULT_ALLOWED : 'denied'; }
            public function getItemUrl($iId)
            {
                ++$this->iUrls;
                return BX_DOL_URL_ROOT . 'view-discussion/test#cmt-anchor-bx-forum-21-' . $iId;
            }
        };

        foreach([4, 7] as $iId) {
            $oMenu->setCmtsData($oThread, $iId);
            $aItem = $oMenu->getMenuItem('item-copy-link');
            $this->assertStringContainsString('#cmt-anchor-bx-forum-21-' . $iId . '"', $aItem['item']);
            $this->assertStringContainsString('bx_copy_to_clipboard(this.href', $aItem['item']);
        }

        foreach([
            ['bx_forum', 21, 'pending', true],
            ['bx_forum', 21, 'active', false],
            ['bx_forum', -21, 'active', true],
            ['bx_forum_notes', 21, 'active', true],
            ['bx_timeline', 21, 'active', true],
        ] as [$oThread->sSystem, $oThread->iId, $oThread->sStatus, $oThread->bReadable]) {
            $oMenu->setCmtsData($oThread, 4);
            $this->assertFalse($oMenu->getMenuItem('item-copy-link'));
        }
        $this->assertSame(2, $oThread->iUrls);
    }
}
