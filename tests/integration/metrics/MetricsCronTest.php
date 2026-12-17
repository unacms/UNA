<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * `sys_cron_success_time` is set by a cron run in which every job finished without an exception
 * (`periodic/cron.php` is run as a separate process, as the system cron does), and the daily
 * certificate check of `BxDolCronMetrics` only touches `sys_ssl_expiry_time` when it is meant to.
 */
#[Group('integration')]
class MetricsCronTest extends BxDolIntegrationTestCase
{
    private const JOB = 'sys_metrics_test_failing';
    private const SENTINEL = '1';

    private array $_aBackup = [];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['sys_cron_success_time', 'sys_ssl_expiry_time', 'sys_metrics_enabled'] as $sOption)
            $this->_aBackup[$sOption] = $this->option($sOption);

        $this->removeJob();
    }

    protected function tearDown(): void
    {
        $this->removeJob();

        foreach ($this->_aBackup as $sOption => $sValue)
            setParam($sOption, $sValue);

        parent::tearDown();
    }

    /**
     * An option as the database holds it: a cron run in another process updates it behind this process's caches.
     */
    private function option(string $sName): string
    {
        return (string)BxDolDb::getInstance()->getOne("SELECT `value` FROM `sys_options` WHERE `name` = :name", ['name' => $sName]);
    }

    private function removeJob(): void
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query("DELETE FROM `sys_cron_jobs` WHERE `name` = :name", ['name' => self::JOB]);
        $oDb->cleanCache('sys_cron_jobs');
    }

    private function addFailingJob(): void
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `sys_cron_jobs` (`name`, `time`, `class`, `file`, `service_call`) VALUES (:name, '* * * * *', 'BxDolCronMetricsFailing', 'tests/fixtures/metrics/BxDolCronMetricsFailing.php', '')", ['name' => self::JOB]);
        $oDb->cleanCache('sys_cron_jobs');
    }

    /**
     * @return array{0: int, 1: string} exit code, output
     */
    private function runCron(): array
    {
        $sRoot = dirname(__DIR__, 3);
        $rProcess = proc_open([PHP_BINARY, "$sRoot/periodic/cron.php"], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $aPipes, $sRoot, array_merge(getenv(), ['UNA_SKIP_REDIRECT' => '1']));
        $sOutput = stream_get_contents($aPipes[1]) . stream_get_contents($aPipes[2]);
        fclose($aPipes[1]);
        fclose($aPipes[2]);

        return [proc_close($rProcess), $sOutput];
    }

    public function testCleanRunSetsSuccessTime(): void
    {
        if ($this->option('sys_maintenance_mode') == 'on')
            $this->markTestSkipped('A cron run in maintenance mode never counts as a success.');

        setParam('sys_cron_success_time', self::SENTINEL);

        [$iCode, $sOutput] = $this->runCron();

        $this->assertSame(0, $iCode, $sOutput);
        $this->assertGreaterThanOrEqual(time() - 600, (int)$this->option('sys_cron_success_time'), 'a clean run records its time');
    }

    public function testFailingJobKeepsPreviousSuccessTime(): void
    {
        if ($this->option('sys_maintenance_mode') == 'on')
            $this->markTestSkipped('A cron run in maintenance mode never counts as a success.');

        setParam('sys_cron_success_time', self::SENTINEL);
        $this->addFailingJob();

        [$iCode, $sOutput] = $this->runCron();

        $this->assertSame(0, $iCode, $sOutput);
        $this->assertSame(self::SENTINEL, $this->option('sys_cron_success_time'), 'a run with a failed job is not a success');
        $this->assertGreaterThan(0, (int)BxDolDb::getInstance()->getOne("SELECT `ts` FROM `sys_cron_jobs` WHERE `name` = :name", ['name' => self::JOB]), 'the failing job did run');
    }

    public function testCertificateCheckDoesNothingWhileMetricsAreOff(): void
    {
        setParam('sys_metrics_enabled', '');
        setParam('sys_ssl_expiry_time', '0');

        (new BxDolCronMetrics())->processing();

        $this->assertSame('0', $this->option('sys_ssl_expiry_time'));
    }

    public function testCertificateOfAnUnreachableHostIsZero(): void
    {
        $this->assertSame(0, BxDolCronMetrics::getCertificateExpiry('127.0.0.1', 1, 1));
    }
}
