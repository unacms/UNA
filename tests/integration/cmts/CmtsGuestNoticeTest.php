<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class CmtsGuestNoticeTest extends BxDolIntegrationTestCase
{
    public function testGuestNoticeOnlyAccompaniesAVisibleThreadWithAForm(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts'))
            $this->markTestSkipped('Posts is not installed.');

        $this->bxBecomeGuest();
        $aGet = $_GET;
        $_GET['api'] = 1;
        $oDb = BxDolDb::getInstance();
        $aIds = [];
        try {
            $oService = new BxTemplCmtsServices();
            foreach ([BX_DOL_PG_ALL, BX_DOL_PG_MEONLY] as $iPrivacy) {
                $oDb->query("INSERT INTO `bx_posts_posts` SET " . $oDb->arrayToSQL([
                    'author' => BxDolProfile::getInstanceAccountProfile($this->bxAccount('admin')->id())->id(),
                    'added' => time(), 'changed' => time(), 'published' => time(),
                    'thumb' => 0, 'thumb_data' => '', 'title' => 'CmtsGuestNoticeTest', 'cat' => 0,
                    'multicat' => '', 'abstract' => '', 'text' => '', 'labels' => '', 'location' => '',
                    'allow_view_to' => $iPrivacy, 'status' => 'active', 'status_admin' => 'active',
                ]));
                $aIds[] = $iId = (int)$oDb->lastId();
                $aParams = ['module' => 'bx_posts', 'object_id' => $iId];
                $aBlock = $oService->serviceGetDataApi($aParams);
                $this->assertArrayNotHasKey('form', $aBlock);
                $this->assertArrayNotHasKey('form_msg', $aBlock);
                if ($iPrivacy === BX_DOL_PG_ALL) {
                    $oLinks = BxDolPermalinks::getInstance();
                    $this->assertSame(_t('_cmt_msg_login_required',
                        '/' . $oLinks->permalink('page.php?i=login'),
                        '/' . $oLinks->permalink('page.php?i=create-account')
                    ), $aBlock['browse']['guest_notice'] ?? null);
                    $aList = $oService->serviceGetDataApi($aParams + ['is_form' => false]);
                    $this->assertArrayNotHasKey('guest_notice', $aList['browse']);
                } else
                    $this->assertFalse(isset($aBlock['browse']['guest_notice']));
            }
        } finally {
            $_GET = $aGet;
            foreach ($aIds as $iId)
                $oDb->query("DELETE FROM `bx_posts_posts` WHERE `id` = :id", ['id' => $iId]);
            $oDb->cleanMemoryAll();
        }
    }
}
