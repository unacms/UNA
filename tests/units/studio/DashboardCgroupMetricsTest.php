<?php

class DashboardCgroupMetricsTestProxy extends BxTemplStudioDashboard
{
    public function __construct()
    {
        // only the cgroup readers are used: they need no page, blocks or database
    }

    public function cpu($sCgroup)
    {
        return $this->getCgroupCpu($sCgroup);
    }

    public function memory($sCgroup)
    {
        return $this->getCgroupMemory($sCgroup);
    }
}

/**
 * Studio > Dashboard > Server: CPU and memory of a container (cgroup v2).
 */
class DashboardCgroupMetricsTest extends BxDolTestCase
{
    private string $sDir = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->sDir = sys_get_temp_dir() . '/una-cgroup-' . bin2hex(random_bytes(4)) . '/';
        mkdir($this->sDir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->sDir . '*') as $sFile)
            unlink($sFile);
        rmdir($this->sDir);
        parent::tearDown();
    }

    private function files(array $aFiles): string
    {
        foreach ($aFiles as $sName => $sContent)
            file_put_contents($this->sDir . $sName, $sContent);
        return $this->sDir;
    }

    public static function cpuCases(): array
    {
        return [
            'half a core' => ["50000 100000\n", ['usage' => 123456, 'cores' => 0.5]],
            'two cores' => ["200000 100000\n", ['usage' => 123456, 'cores' => 2.0]],
            'no limit' => ["max 100000\n", false],
            'zero quota' => ["0 100000\n", false],
            'zero period' => ["50000 0\n", false],
            'not a number' => ["abc 100000\n", false],
            'one token' => ["50000\n", false],
        ];
    }

    /**
     * @dataProvider cpuCases
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('cpuCases')]
    public function testCpu(string $sMax, $mExpected): void
    {
        $sCgroup = $this->files(['cpu.max' => $sMax, 'cpu.stat' => "usage_usec 123456\nuser_usec 100000\n"]);
        $this->assertSame($mExpected, (new DashboardCgroupMetricsTestProxy())->cpu($sCgroup));
    }

    public function testCpuWithoutFiles(): void
    {
        $this->assertFalse((new DashboardCgroupMetricsTestProxy())->cpu($this->sDir));
        $this->assertFalse((new DashboardCgroupMetricsTestProxy())->cpu($this->files(['cpu.max' => "50000 100000\n"])));
    }

    public static function memoryCases(): array
    {
        return [
            'quarter used' => ["1000\n", "250\n", null, 25],
            'page cache left out' => ["1000\n", "950\n", "anon 100\ninactive_file 700\nactive_file 150\n", 25],
            'more cache than use' => ["1000\n", "100\n", "inactive_file 700\n", 0],
            'over the limit' => ["1000\n", "1200\n", null, 100],
            'no limit' => ["max\n", "250\n", null, false],
            'zero limit' => ["0\n", "250\n", null, false],
        ];
    }

    /**
     * @dataProvider memoryCases
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('memoryCases')]
    public function testMemory(string $sMax, string $sCurrent, ?string $sStat, $mExpected): void
    {
        $aFiles = ['memory.max' => $sMax, 'memory.current' => $sCurrent];
        if ($sStat !== null)
            $aFiles['memory.stat'] = $sStat;

        $this->assertSame($mExpected, (new DashboardCgroupMetricsTestProxy())->memory($this->files($aFiles)));
    }

    public function testMemoryWithoutFiles(): void
    {
        $this->assertFalse((new DashboardCgroupMetricsTestProxy())->memory($this->sDir));
    }
}
