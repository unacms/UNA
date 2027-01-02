<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class InvitesHistoryTest extends BxDolIntegrationTestCase
{
    private BxInvModule $oInvites;
    private array $aInvites = [];
    private int $iSender;
    private int $iFirst;

    protected function setUp(): void
    {
        parent::setUp();
        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_invites'))
            $this->markTestSkipped('Invites are not installed.');

        $this->oInvites = BxDolModule::getInstance('bx_invites');
        $this->iSender = random_int(1000000000, 1500000000);
        $this->iFirst = random_int(1600000000, 2000000000);
        $this->assertSame(0, (int)BxDolDb::getInstance()->getOne(
            "SELECT COUNT(*) FROM `bx_inv_joins` WHERE `account_id` BETWEEN :first AND :last",
            ['first' => $this->iFirst, 'last' => $this->iFirst + 2]));
    }

    protected function tearDown(): void
    {
        foreach($this->aInvites as $iId)
            $this->oInvites->deleteInvite($iId);
        parent::tearDown();
    }

    private function createInvite(bool $bMulti, int $iProfile = 1): string
    {
        $sKey = bin2hex(random_bytes(24));
        $iId = $this->oInvites->_oDb->insertInvite([
            'key' => $sKey, 'account_id' => $this->iSender, 'profile_id' => $iProfile,
            'date' => time() - 86400, 'email' => '', 'multi' => (int)$bMulti,
            'aj_action' => 'invite_to_context', 'aj_params' => '123',
        ]);
        $this->assertGreaterThan(0, $iId);
        $this->aInvites[] = $iId;
        return $sKey;
    }

    private function deleteRecipient(int $iAccount): void
    {
        bx_import('Response', $this->oInvites->_aModule);
        (new BxInvResponse())->response((object)['sUnit' => 'account', 'sAction' => 'delete', 'iObject' => $iAccount]);
    }

    public function testSharedCodeKeepsBothRegistrationsAndTheEarlierContext(): void
    {
        $oDb = $this->oInvites->_oDb;
        $sCode = $this->createInvite(true);
        $this->createInvite(false);
        $this->createInvite(true, 2);
        $iSecond = $this->iFirst + 1;
        $iNow = time();
        $iBefore = $oDb->getInitValueForCharts($iNow + 60, true);

        foreach([$this->iFirst, $iSecond, $this->iFirst] as $iAccount)
            $oDb->attachAccountIdToInvite($iAccount, $sCode);

        $aTotals = $oDb->getSenderTotals($this->iSender, 1);
        $this->assertSame(2, (int)$aTotals['issued']);
        $this->assertSame(2, (int)$aTotals['joined']);
        $this->assertSame(0, (int)$oDb->getSenderTotals($this->iSender, 2)['joined']);
        $this->assertSame(0, (int)$oDb->getSenderTotals($this->iSender + 1, 1)['issued']);
        $this->assertEquals($iBefore + 2, $oDb->getInitValueForCharts($iNow + 60, true));
        $this->assertGreaterThanOrEqual(2, array_sum(array_column($oDb->getDataForCharts($iNow, $iNow + 60, true), 'count')));
        $aLookup = ['type' => 'by_joined_account_id', 'account_id' => $this->iFirst];
        $aFirst = $oDb->getInvites($aLookup);
        $this->assertSame('123', $aFirst['aj_params']);
        $this->assertSame($this->iFirst, (int)$aFirst['joined_account_id']);
        $this->assertEquals(1, $oDb->getInvites(['type' => 'profile_id_by_joined_account_id', 'value' => $this->iFirst]));
        $aKey = ['type' => 'by_key', 'key' => $sCode];
        $this->assertEquals($iSecond, $oDb->getInvites($aKey)['joined_account_id']);

        $this->deleteRecipient($iSecond);
        $this->assertEquals($this->iFirst, $oDb->getInvites($aKey)['joined_account_id']);
        $this->assertEquals(1, $oDb->getSenderTotals($this->iSender, 1)['joined']);
        $this->deleteRecipient($this->iFirst);
        $this->assertNull($oDb->getInvites($aKey)['joined_account_id']);
        $this->assertEmpty($oDb->getInvites($aLookup));
        $oDb->attachAccountIdToInvite($this->iFirst + 2, $sCode);
        $this->assertTrue($this->oInvites->deleteInvite($aFirst['id']));
        $this->assertEquals($iBefore, $oDb->getInitValueForCharts($iNow + 60, true));
    }

    public function testOnlyOwnTotalsAreInTheInviteBlock(): void
    {
        $this->bxLoginAsAdmin();
        $iProfile = bx_get_logged_profile_id();
        $this->iSender = $this->oInvites->getAccountId($iProfile);
        $oDb = $this->oInvites->_oDb;
        $aBefore = $oDb->getSenderTotals($this->iSender, $iProfile);
        $sKey = $this->createInvite(true, $iProfile);
        $oDb->attachAccountIdToInvite($this->iFirst, $sKey);
        $oDb->attachAccountIdToInvite($this->iFirst + 1, $sKey);
        $sExpected = _t('_bx_invites_txt_invite_totals', $aBefore['issued'] + 1, $aBefore['joined'] + 2);

        $oTemplate = $this->oInvites->_oTemplate;
        if($oTemplate instanceof BxDolModuleProxy)
            $oTemplate = $this->bxGetProtected($oTemplate, '_oProxifiedObject');
        $oTemplate = clone $oTemplate;
        $this->bxSetProtected($oTemplate, '_bIsApi', true);
        $aApi = $oTemplate->getBlockInvite($this->iSender, $iProfile);
        $this->assertSame($sExpected, $aApi[0]['data']['summary']);
        $this->assertStringNotContainsString($sKey, json_encode($aApi));
        $this->assertStringNotContainsString((string)$this->iFirst, json_encode($aApi));
        $this->bxSetProtected($oTemplate, '_bIsApi', false);
        $this->assertStringContainsString(bx_html_attribute($sExpected), $oTemplate->getBlockInvite($this->iSender, $iProfile));
        $this->bxBecomeGuest();
        $this->bxSetProtected($oTemplate, '_bIsApi', true);
        $this->assertSame('', $oTemplate->getBlockInvite($this->iSender, $iProfile)[0]['data']['summary']);
    }

    public function testAdministratorHistoryUsesGridLimitAndChecksViewerOnEveryRead(): void
    {
        $this->bxLoginAsAdmin();
        $oGrid = BxDolGrid::getObjectInstance('bx_invites_invites');
        $this->assertInstanceOf(BxInvGridInvites::class, $oGrid);
        $oGrid = clone $oGrid;
        $aOptions = $this->bxGetProtected($oGrid, '_aOptions');
        $aOptions['paginate_per_page'] = 1;
        $this->bxSetProtected($oGrid, '_aOptions', $aOptions);

        $sCode = $this->createInvite(true);
        $iId = $this->aInvites[0];
        $iAdmin = (int)$this->bxAccount()->id();
        $iUser = (int)$this->bxAccount('user')->id();
        $this->oInvites->attachAccountIdToInvite($iAdmin, $sCode);
        $this->oInvites->attachAccountIdToInvite($iUser, $sCode);
        $aRows = $this->oInvites->_oDb->getJoinHistory($iId, 0, 2);
        $this->assertCount(2, $aRows);
        $aOldGet = $_GET;
        try {
            $_GET['start'] = 0;
            $sFirst = $oGrid->getJoinHistory($iId);
            $this->assertStringContainsString('(#' . $aRows[0]['account_id'] . ')', $sFirst);
            $this->assertStringNotContainsString('(#' . $aRows[1]['account_id'] . ')', $sFirst);
            $this->assertStringContainsString('invite_id=' . $iId, $sFirst);
            $this->assertStringNotContainsString($sCode, $sFirst);
            $_GET['start'] = 1;
            $this->assertStringContainsString('(#' . $aRows[1]['account_id'] . ')', $oGrid->getJoinHistory($iId));
            $this->bxBecomeGuest();
            $this->assertSame('', $oGrid->getJoinHistory($iId));
            $this->bxLoginAsUser();
            $this->assertSame('', $oGrid->getJoinHistory($iId));
        }
        finally {
            $_GET = $aOldGet;
        }
    }


    public function testSingleUseCannotTransferOrBeReclaimed(): void
    {
        $oDb = $this->oInvites->_oDb;
        $sKey = $this->createInvite(false);
        $oDb->attachAccountIdToInvite(0, $sKey);
        $oDb->attachAccountIdToInvite($this->iFirst, '');
        $oDb->attachAccountIdToInvite($this->iFirst, $sKey);
        $oDb->attachAccountIdToInvite($this->iFirst + 1, $sKey);
        $this->assertEquals(1, $oDb->getSenderTotals($this->iSender, 1)['joined']);
        $this->assertEquals($this->iFirst, $oDb->getInvites(['type' => 'by_key', 'key' => $sKey])['joined_account_id']);
        $this->deleteRecipient($this->iFirst);
        $this->assertEmpty($oDb->getInvites(['type' => 'by_key', 'key' => $sKey]));
    }
}
