<?php

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestWith;

/** Exercise the real preparation sequence without downloading or installing a release. */
class UpgradeSeriesFixture extends BxDolUpgradeSeries
{
    public array $info = ['latest_version' => '99.0.0', 'patch' => ['ver' => '98.0.0']];
    public $apps = [];
    public int $queued = 0;
    public int $calls = 0;
    public bool $validChecksum = true;
    public bool $busy = false;

    public function getVersionUpdateInfo($sChannel = '', $iTimeout = 10)
    {
        $this->calls++;
        return $this->info;
    }

    public function pending() { return $this->busy; }
    protected function appUpdates() { return $this->apps; }
    protected function checkFilesChecksums(&$fChangedFilesPercent) { $fChangedFilesPercent = 0; return []; }
    protected function downloadPatch($a) { return 'fixture'; }
    protected function isPatchChecksumCorrect($sPatchPath, $aVersionUpdateInfo) { return $this->validChecksum; }
    protected function unpackPatch($sPatchPath) { return 'fixture'; }
    protected function deleteUpgradePatch($sPatchPath) {}
    protected function deleteUpgradeFolder($sPatchPath) {}
    protected function isValidPatch($sUnpackedPath, $aVersionUpdateInfo) { return true; }
    protected function performCheck($sUnpackedPath, $aVersionUpdateInfo) { return true; }
    public function setTransientUpgradeCronJob($sUnpackedPath) { $this->queued++; return true; }
}

#[Group('integration')]
class UpgradeSeriesTest extends BxDolIntegrationTestCase
{
    private array $backup = [];
    private UpgradeSeriesFixture $series;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['sys_upgrade_channel', 'sys_upgrade_series', 'sys_autoupdate'] as $name)
            $this->backup[$name] = getParam($name, false);
        setParam('sys_upgrade_channel', 'beta');
        setParam('sys_upgrade_series', '');
        setParam('sys_autoupdate', '');
        $this->series = new UpgradeSeriesFixture();
    }

    protected function tearDown(): void
    {
        foreach ($this->backup as $name => $value)
            setParam($name, $value);
        BxDolDb::getInstance()->cacheParams(true, true);
        parent::tearDown();
    }

    private function afterStep(string $target = '99.0.0'): void
    {
        setParam('sys_upgrade_series', json_encode([
            'channel' => 'beta', 'from' => '14.0.0', 'next' => bx_get_ver(), 'target' => $target, 'status' => 'queued'
        ]));
    }

    public function testRealCronAndDashboardSharePausedStateAndAppNames(): void
    {
        $this->afterStep();
        $oDashboard = new class extends BxTemplStudioDashboard {
            public $apps = [];
            public function __construct() {}
            protected function getVersionAppUpdates() { return $this->apps; }
        };
        $oDashboard->apps = $this->series->apps = [['name' => 'example', 'title' => 'Example app'], ['name' => 'second']];
        $aSaved = [];
        foreach (['BxDolUpgrader', 'BxDolUpgradeSeries'] as $sClass) {
            $aSaved[$sClass] = $GLOBALS['bxDolClasses'][$sClass] ?? null;
            $GLOBALS['bxDolClasses'][$sClass] = $this->series;
        }
        try {
            $oCron = new BxDolCronUpgradeModulesCheck();
            $oCron->processing();
            $this->assertSame('apps', $this->series->state()['status']);
            $aResponse = $oDashboard->getPageCodeVersionAvailable();
            $this->assertSame(0, $aResponse['upgrade']);
            $this->assertFalse($aResponse['series']['available']);
            $this->assertStringContainsString('Example app, second', $aResponse['series']['message']);
            $this->assertStringContainsString('99.0.0', $aResponse['series']['message']);
            $this->series->apps = $oDashboard->apps = [];
            $oCron->processing();
            $this->assertSame(0, $this->series->queued);
            $aResponse = $oDashboard->getPageCodeVersionAvailable();
            $this->assertSame('beta', getParam('sys_upgrade_channel'));
            $this->assertTrue($aResponse['series']['available']);
            $this->assertTrue($this->series->advance(false, false, '99.0.0'));
            $this->assertSame(1, $this->series->queued);
        } finally {
            foreach ($aSaved as $sClass => $oSaved)
                if ($oSaved === null)
                    unset($GLOBALS['bxDolClasses'][$sClass]);
                else
                    $GLOBALS['bxDolClasses'][$sClass] = $oSaved;
        }
    }

    public function testQueuesOnlyOnePatchAndKeepsAutomaticUpdatesOff(): void
    {
        $this->assertTrue($this->series->advance(false, false, '99.0.0'));
        $this->assertSame('98.0.0', $this->series->state()['next']);
        $this->assertSame('99.0.0', $this->series->state()['target']);
        $this->assertTrue($this->series->advance(true));
        $this->assertSame(1, $this->series->queued);
        $this->assertSame(1, $this->series->calls);
        $this->assertSame('', getParam('sys_autoupdate', false));
        $this->assertFalse((new BxDolUpgrader())->prepare(false));
        $this->assertTrue($this->series->advance(false, true, '99.0.0'));
        $this->assertSame([], $this->series->state());
    }

    public function testAppsPauseUntilExplicitResumeAndKeepOriginalTarget(): void
    {
        $this->afterStep();
        $this->series->apps = [['name' => 'first'], ['name' => 'second']];
        $this->assertTrue($this->series->advance(true));
        $this->assertSame('apps', $this->series->state()['status']);
        $this->series->apps = [];
        $this->assertTrue($this->series->advance(true));
        $this->assertSame(0, $this->series->queued);
        $this->series->info['latest_version'] = '100.0.0';
        $this->assertFalse($this->series->advance(false, false, '100.0.0'));
        $this->assertTrue($this->series->advance(false, false, '99.0.0'));
        $this->assertSame('99.0.0', $this->series->state()['target']);
        $this->assertSame(1, $this->series->queued);
    }

    public function testCronContinuesAfterSuccessAndStopsAtApprovedVersion(): void
    {
        $this->afterStep();
        $this->assertTrue($this->series->advance(true));
        $this->assertSame(1, $this->series->queued);
        $this->afterStep(bx_get_ver());
        $this->assertTrue($this->series->advance(true));
        $this->assertSame([], $this->series->state());
        $this->assertSame(1, $this->series->calls);
    }

    #[TestWith(['dev'])]
    #[TestWith(['stable'])]
    public function testChannelChangePausesBeforeDownload(string $channel): void
    {
        $this->afterStep();
        setParam('sys_upgrade_channel', $channel);
        $this->assertFalse($this->series->advance(true));
        $this->assertSame(0, $this->series->calls);
        $this->assertSame('paused', $this->series->state()['status']);
    }

    #[TestWith(['1.0.0'])]
    #[TestWith([''])]
    #[TestWith(['100.0.0'])]
    #[TestWith(['99.0.0/'])]
    public function testStopsOnInvalidOrOutOfRangeNextVersion(string $next): void
    {
        $this->afterStep();
        $this->series->info['patch']['ver'] = $next;
        $this->assertFalse($this->series->advance(true));
        $this->assertSame('paused', $this->series->state()['status']);
        $this->assertSame(0, $this->series->queued);
    }

    #[TestWith(['98.0.0-A1', '98.0.0-B1', false])]
    #[TestWith(['98.0.0-B1', '98.0.0-A3', true])]
    public function testAlphaAndBetaStepsRespectTheApprovedRelease(string $target, string $next, bool $allowed): void
    {
        $this->afterStep($target);
        $this->series->info['patch']['ver'] = $next;
        $this->assertSame($allowed, $this->series->advance(true));
        $this->assertSame((int)$allowed, $this->series->queued);
    }

    public function testStaleDashboardDoesNotApproveANewerRelease(): void
    {
        $this->series->info['latest_version'] = '100.0.0';
        $this->assertFalse($this->series->advance(false, false, '99.0.0'));
        $this->assertSame([], $this->series->state());
        $this->assertSame(0, $this->series->queued);
    }

    public function testPendingJobAndUnknownAppListBlockPreparation(): void
    {
        $this->series->busy = true;
        $this->assertFalse($this->series->advance(false, false, '99.0.0'));
        $this->assertSame(0, $this->series->calls);
        $this->series->busy = false;
        $this->series->apps = false;
        $this->assertFalse($this->series->advance(false, false, '99.0.0'));
        $this->assertSame([], $this->series->state());
        $this->assertSame(0, $this->series->queued);
    }

    public function testFirstPatchFailureDoesNotSuspendOtherUpdates(): void
    {
        $this->series->validChecksum = false;
        $this->assertFalse($this->series->advance(false, false, '99.0.0'));
        $this->assertSame(_t('_sys_upgrade_patch_checksum_failed'), $this->series->getError());
        $this->assertSame([], $this->series->state());
        $this->assertSame(0, $this->series->queued);
    }

    public function testExistingPatchChecksStillGateEveryStep(): void
    {
        $this->afterStep();
        $this->series->validChecksum = false;
        $this->assertFalse($this->series->advance(true));
        $this->assertSame(_t('_sys_upgrade_patch_checksum_failed'), $this->series->getError());
        $this->assertSame('paused', $this->series->state()['status']);
        $this->assertSame(0, $this->series->queued);
    }
}
