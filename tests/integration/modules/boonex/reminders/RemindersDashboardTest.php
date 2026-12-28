<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class RemindersDashboardTest extends BxDolIntegrationTestCase
{
    private $oModule;
    private $oCron;
    private $bApi;

    protected function setUp(): void
    {
        parent::setUp();
        $oQuery = BxDolModuleQuery::getInstance();
        if (!$oQuery->isEnabledByName('bx_reminders'))
            $this->markTestSkipped('Reminders is not installed.');

        $this->oModule = BxDolModule::getInstance('bx_reminders');
        $this->bApi = $this->bxGetProtected($this->oModule, '_bIsApi', BxBaseModGeneralModule::class);
        bx_import('Cron', $oQuery->getModuleByName('bx_reminders'));
        $this->oCron = new BxRemindersCron();
    }

    protected function tearDown(): void
    {
        if ($this->oModule)
            $this->bxSetProtected($this->oModule, '_bIsApi', $this->bApi, BxBaseModGeneralModule::class);
        parent::tearDown();
    }

    public function testDecemberRemindersTargetTheNextJanuary(): void
    {
        $oDate = new ReflectionMethod($this->oCron, 'nextOccurrence');
        $this->assertSame('2027-01-04', date('Y-m-d', $oDate->invoke($this->oCron, '01-04', 2026, 12, 28)));
        $this->assertSame('2028-02-29', date('Y-m-d', $oDate->invoke($this->oCron, '02-29', 2028, 2, 20)));
        $this->assertFalse($oDate->invoke($this->oCron, '02-30', 2028, 2, 20));
    }

    public function testNotificationBecomesVisibleOnceAndOnlyForTheRecipient(): void
    {
        $this->bxLoginAs('user');
        $iViewer = (int)bx_get_logged_profile_id();
        $this->assertGreaterThan(0, $iViewer);
        $oDb = $this->oModule->_oDb;
        $aType = $oDb->getType(['type' => 'all', 'personal' => 0, 'active' => 1]);
        $this->assertNotEmpty($aType);
        $aType = reset($aType);
        $iExpired = time() + 604800;
        $aType['expired'] = $iExpired;
        $aType['show'] = 7;
        $aType['notify'] = 7;
        $iId = $oDb->insertEntry([
            'type_id' => $aType['id'], 'rmd_pid' => $iViewer, 'cnt_pid' => 0, 'active' => 1,
            'visible' => 0, 'added' => time(), 'expired' => $iExpired,
            'notified' => serialize([$iExpired => [14, 7]])
        ]);
        $this->assertGreaterThan(0, $iId);

        try {
            $oRun = new ReflectionMethod($this->oCron, 'processSystemReminder');
            $oRun->invoke($this->oCron, $aType, $iViewer, 0, time());
            $oRun->invoke($this->oCron, $aType, $iViewer, 0, time());
            $aRow = $oDb->isEntryPersonal($aType['id'], $iViewer, 0, $iExpired);
            $this->assertSame(1, (int)$aRow['visible']);
            $this->assertSame([14, 7], $aRow['notified'][$iExpired]);
            $this->assertSame((int)$iId, (int)$aRow['id']);

            $this->bxSetProtected($this->oModule, '_bIsApi', false, BxBaseModGeneralModule::class);
            $sHtml = $this->oModule->serviceGetBlockView();
            $this->assertStringContainsString('bx-rmr-item-' . $iId, $sHtml);
            $this->assertStringNotContainsString('javascript:', $sHtml);
            $this->assertSame('', $this->oModule->serviceGetBlockView($iViewer + 1));

            $this->bxSetProtected($this->oModule, '_bIsApi', true, BxBaseModGeneralModule::class);
            $aBlocks = $this->oModule->serviceGetBlockView();
            $this->assertSame('html', $aBlocks[0]['type']);
            $this->assertSame($sHtml, $aBlocks[0]['data']['content']);
            $this->assertSame([], $this->oModule->serviceGetBlockView($iViewer + 1));
            $this->bxBecomeGuest();
            $this->assertSame([], $this->oModule->serviceGetBlockView($iViewer));
        } finally {
            $oDb->deleteEntry($iId);
        }
    }
}
