<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class DashboardLogsTest extends BxDolIntegrationTestCase
{
    private array $aGet;
    private string $sSource;
    private string $sFile;

    protected function setUp(): void
    {
        parent::setUp();
        require_once BX_DIRECTORY_PATH_ROOT . 'studio/inc/utils.inc.php';
        $this->aGet = $_GET;
        $this->sSource = 'test_dbd_' . bin2hex(random_bytes(8));
        $this->sFile = BX_DIRECTORY_PATH_LOGS . $this->sSource . '.log';
        $_GET = ['dbd_log' => $this->sSource];
    }

    protected function tearDown(): void
    {
        $_GET = $this->aGet;
        if (is_link($this->sFile) || is_file($this->sFile))
            unlink($this->sFile);
        BxDolDb::getInstance()->query("DELETE FROM `sys_objects_logs` WHERE `object` = :source", ['source' => $this->sSource]);
        parent::tearDown();
    }

    private function registerSource(string $sStorage = 'Folder', int $iActive = 1): void
    {
        BxDolDb::getInstance()->query("INSERT INTO `sys_objects_logs` (`object`, `module`, `logs_storage`, `title`, `active`, `class_name`, `class_file`)
            VALUES (:source, 'system', :storage, '_sys_log_debug', :active, '', '')",
            ['source' => $this->sSource, 'storage' => $sStorage, 'active' => $iActive]);
    }

    public function testGuestAndMemberCannotReadTheBlock(): void
    {
        $this->bxBecomeGuest();
        $this->assertFalse((new BxTemplStudioDashboard())->serviceGetBlockLogs());
        $this->bxLoginAsUser();
        $this->assertFalse((new BxTemplStudioDashboard())->serviceGetBlockLogs());
    }

    public function testOnlyTheSelectedRegisteredSourceReturnsHeaders(): void
    {
        $this->bxLoginAsAdmin();
        $oDashboard = new BxTemplStudioDashboard();
        file_put_contents($this->sFile, "Apr 02 05:04:03 [ERROR] [987654] /private?ref=example private message\nadditional text\n");
        $this->assertStringNotContainsString('05:04:03', $oDashboard->serviceGetBlockLogs()['content']);
        $this->registerSource();
        $sHtml = $oDashboard->serviceGetBlockLogs()['content'];
        $this->assertStringContainsString($this->sSource, $sHtml);
        $this->assertStringContainsString('Apr 02 05:04:03', $sHtml);
        $this->assertStringContainsString('ERROR', $sHtml);
        foreach (['987654', 'private', 'ref=example', 'additional text'] as $sHidden)
            $this->assertStringNotContainsString($sHidden, $sHtml);

        foreach ([[], ['dbd_log' => [$this->sSource]], ['dbd_log' => '../logs/' . $this->sSource]] as $aGet) {
            $_GET = $aGet;
            $this->assertStringNotContainsString('05:04:03', $oDashboard->serviceGetBlockLogs()['content']);
        }
    }

    public function testInactiveAndExternalSourcesStayOutOfTheSelector(): void
    {
        $this->registerSource('STDErr');
        $this->registerSource('Folder', 0);
        $this->assertArrayNotHasKey($this->sSource, (new BxDolStudioDashboardQuery())->getLocalLogSources());
    }

    public function testSymbolicLinksAreNotLogFiles(): void
    {
        $sTarget = $this->sFile . '.target';
        file_put_contents($sTarget, "Jan 01 10:00:00 [ERROR] [1] CRON sample\n");
        try {
            $this->assertTrue(symlink($sTarget, $this->sFile));
            $this->assertSame([], BxDolLogsStorageFolder::getInstance()->getRecentHeaders($this->sSource));
        } finally {
            unlink($sTarget);
        }
    }

    public function testOnlyCompleteHeadersFromTheBoundedTailInReverseOrder(): void
    {
        $oFolder = BxDolLogsStorageFolder::getInstance();
        $this->assertSame([], $oFolder->getRecentHeaders($this->sSource));
        $this->assertSame([], $oFolder->getRecentHeaders('../logs/' . $this->sSource));
        $sData = "Jan 01 10:00:00 [DEBUG] [5] CRON " . str_repeat('x', 70000) . "\n";
        $sData .= "Jan 01 10:00:01 [WARNING] [6] CRON sample\nJan 01 10:00:02 [INFO] [5] partial";
        file_put_contents($this->sFile, $sData);
        $this->assertSame([['time' => 'Jan 01 10:00:01', 'level' => 'WARNING']], $oFolder->getRecentHeaders($this->sSource));

        file_put_contents($this->sFile, str_repeat("Jan 01 10:00:00 [DEBUG] [1] CRON sample\n", 25)
            . "Jan 01 10:01:01 [ERROR] [2] CRON latest\nJan 01 10:01:02 [OTHER] [1] ignored\n");
        $aRows = $oFolder->getRecentHeaders($this->sSource);
        $this->assertCount(20, $aRows);
        $this->assertSame(['time' => 'Jan 01 10:01:01', 'level' => 'ERROR'], $aRows[0]);
        $this->assertSame('DEBUG', $aRows[1]['level']);
    }
}
