<?php

/**
 * A site's tables may be MyISAM or Aria (BX_DATABASE_ENGINE, or the installer's fallback when the
 * server has no InnoDB), where a transaction does nothing: a rollback leaves every change in
 * place. So code does not rely on one. It uses a statement that does the whole change at once
 * (UPDATE ... WHERE the expected value, then the affected rows; INSERT IGNORE on a unique key) or
 * GET_LOCK, as BxDolApiV2Idempotency and BxAnalyticsDb do.
 */
class NoTransactionsTest extends \PHPUnit\Framework\TestCase
{
    private const DIRS = ['inc', 'modules', 'studio', 'template', 'periodic'];

    private const PATTERN = '/->\s*(?:beginTransaction|commit|rollBack)\s*\(|\b(?:START\s+TRANSACTION|BEGIN\s+WORK)\b/i';

    /**
     * The code that may use one, and why.
     */
    private const ALLOWED = [
        // The database class itself.
        'inc/classes/BxDolDb.php',
        // The migration runner: each migration with its ledger row, where the tables allow (migrations/README.md).
        'inc/classes/BxDolMigrations.php',
        'inc/classes/BxDolMigrationsQuery.php',
        // A paused timer's time is logged once; its tables say ENGINE=InnoDB (TableOptionsTest).
        'modules/boonex/tasks/classes/BxTasksDb.php',
    ];

    public function testNoCodeReliesOnATransaction(): void
    {
        $sRoot = realpath(__DIR__ . '/../../..') . '/';
        $aFound = [];
        foreach (self::DIRS as $sDir) {
            $oFiles = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
                new RecursiveDirectoryIterator($sRoot . $sDir, FilesystemIterator::SKIP_DOTS),
                function (SplFileInfo $oFile) {
                    return $oFile->isDir() ? !in_array($oFile->getFilename(), ['plugins', 'updates', 'node_modules'], true) : $oFile->getExtension() === 'php';
                }
            ));
            foreach ($oFiles as $oFile) {
                $sFile = substr($oFile->getPathname(), strlen($sRoot));
                if (in_array($sFile, self::ALLOWED, true))
                    continue;
                foreach (file($oFile->getPathname()) as $iLine => $sLine)
                    if (preg_match(self::PATTERN, $sLine))
                        $aFound[] = $sFile . ':' . ($iLine + 1) . ': ' . trim($sLine);
            }
        }

        $this->assertSame([], $aFound, 'the tables may be MyISAM or Aria, where a transaction does nothing; use one statement that does the whole change, or GET_LOCK');
    }
}
