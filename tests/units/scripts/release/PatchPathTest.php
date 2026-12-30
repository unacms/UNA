<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../../../scripts/release/patch-path.php';

class PatchPathTest extends TestCase
{
    private string $sDir;

    protected function setUp(): void
    {
        $this->sDir = sys_get_temp_dir() . '/una_[patch]_' . bin2hex(random_bytes(8));
        mkdir($this->sDir);
    }

    protected function tearDown(): void
    {
        $oEntries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->sDir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($oEntries as $oEntry) {
            if ($oEntry->isDir()) {
                rmdir($oEntry->getPathname());
            } else {
                unlink($oEntry->getPathname());
            }
        }
        rmdir($this->sDir);
    }

    private function step(string $sFrom, string $sTo): string
    {
        $sStep = "$this->sDir/$sFrom-$sTo";
        mkdir("$sStep/files/inc", 0700, true);
        touch("$sStep/check.php");
        touch("$sStep/files/inc/version.inc.php");
        return $sStep;
    }

    public function testOnlyStepsBetweenTheRequestedVersionsArePackaged(): void
    {
        for ($i = 1; $i <= 5; ++$i) {
            $this->step("15.0.0.RC$i", '15.0.0.RC' . ($i + 1));
        }
        $this->step('15.0.0.RC1', '15.0.0.RC7');
        $this->step('14.0.0', '15.0.0.RC5');
        $this->assertSame(implode(',', [
            'files/15.0.0.RC1-15.0.0.RC2/**/*',
            'files/15.0.0.RC2-15.0.0.RC3/**/*',
            'files/15.0.0.RC3-15.0.0.RC4/**/*',
            'files/15.0.0.RC4-15.0.0.RC5/**/*',
        ]), unaPatchIncludes($this->sDir, '15.0.0.RC1', '15.0.0.RC5'));
    }

    public function testPreferTheStableShortcutOverPreReleases(): void
    {
        $this->step('13.1.0', '14.0.0.A2');
        $this->step('14.0.0.A2', '14.0.0.B1');
        $this->step('14.0.0.B1', '14.0.0.RC1');
        $this->step('14.0.0.RC1', '14.0.0');
        $this->assertCount(4, unaPatchPath($this->sDir, '13.1.0', '14.0.0'));
        $this->step('13.1.0', '14.0.0');
        $this->assertSame('files/13.1.0-14.0.0/**/*', unaPatchIncludes($this->sDir, '13.1.0', '14.0.0'));
    }

    public function testMissingIntermediateStepStopsPackaging(): void
    {
        $this->step('15.0.0.RC1', '15.0.0.RC2');
        $this->step('15.0.0.RC3', '15.0.0.RC4');
        $this->expectException(RuntimeException::class);
        unaPatchIncludes($this->sDir, '15.0.0.RC1', '15.0.0.RC4');
    }

    public function testEveryIntermediateStepNeedsItsVersionFile(): void
    {
        $this->step('15.0.0.RC1', '15.0.0.RC2');
        $sMiddle = $this->step('15.0.0.RC2', '15.0.0.RC3');
        $this->step('15.0.0.RC3', '15.0.0.RC4');
        unlink("$sMiddle/files/inc/version.inc.php");
        $this->expectExceptionMessage('15.0.0.RC2-15.0.0.RC3, missing files/inc/version.inc.php');
        unaPatchIncludes($this->sDir, '15.0.0.RC1', '15.0.0.RC4');
    }

    public static function invalidRanges(): array
    {
        return [['15.0.0', '14.0.0'], ['15.0.0', '15.0.0'], ['*', '15.0.0'], ['15.0.0', '../other']];
    }

    #[DataProvider('invalidRanges')]
    public function testInvalidRange(string $sFrom, string $sTo): void
    {
        $this->expectException(InvalidArgumentException::class);
        unaPatchIncludes($this->sDir, $sFrom, $sTo);
    }
}
