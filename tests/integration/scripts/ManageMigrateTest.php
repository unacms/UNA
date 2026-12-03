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
    private function _manage(string $sOption, array $aEnvExtra = [], array $aArgs = []): array
    {
        $sRoot = dirname(__DIR__, 3);
        $aEnv = array_merge(getenv(), ['UNA_SKIP_REDIRECT' => '1'], $aEnvExtra);
        $rProcess = proc_open(array_merge([PHP_BINARY, "$sRoot/scripts/manage.php", '-u', $sRoot, '-c', 'migrate', '-o', $sOption], $aArgs),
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

    /**
     * The script started and failed: here because it is not on the database that was asked for.
     */
    public function testScriptFailureIsReturnCode6(): void
    {
        [$iCode, $sOutput] = $this->_manage('status', ['UNA_MIGRATE_DB_NAME' => 'not_this_database']);
        $this->assertSame(6, $iCode, $sOutput);
        $this->assertStringContainsString('the database is not not_this_database', $sOutput);
        $this->assertStringContainsString('periodic/migration.php exited with 1', $sOutput);
    }

    public function testQuietPrintsNothing(): void
    {
        [$iCode, $sOutput] = $this->_manage('check', [], ['-q']);
        $this->assertSame(0, $iCode, $sOutput);
        $this->assertSame('', $sOutput);
    }
}
