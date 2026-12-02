<?php

use PHPUnit\Framework\TestCase;

/**
 * scripts/manage.php -c migrate runs periodic/migration.php with the site's database.
 */
class ManageMigrateTest extends TestCase
{
    /**
     * @return array{0: int, 1: string} exit code, output
     */
    private function _manage(string $sOption): array
    {
        $sRoot = dirname(__DIR__, 3);
        $aEnv = getenv();
        $aEnv['UNA_SKIP_REDIRECT'] = '1';
        $rProcess = proc_open([PHP_BINARY, "$sRoot/scripts/manage.php", '-u', $sRoot, '-c', 'migrate', '-o', $sOption],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $aPipes, $sRoot, $aEnv);
        $sOutput = stream_get_contents($aPipes[1]) . stream_get_contents($aPipes[2]);
        fclose($aPipes[1]);
        fclose($aPipes[2]);

        return [proc_close($rProcess), $sOutput];
    }

    public function testCheckRunsTheMigrationScript(): void
    {
        [$iCode, $sOutput] = $this->_manage('check');
        $this->assertSame(0, $iCode, $sOutput);
        $this->assertStringContainsString('[migrations] all migration files are valid', $sOutput);
    }

    public function testUnknownOptionFails(): void
    {
        [$iCode, $sOutput] = $this->_manage('drop');
        $this->assertSame(6, $iCode, $sOutput);
        $this->assertStringContainsString("unknown option 'drop'", $sOutput);
    }
}
