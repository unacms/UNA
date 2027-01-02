<?php

/**
 * Install SQL leaves the engine and the collation of its tables to the site (BX_DATABASE_ENGINE,
 * BX_DATABASE_COLLATE): no ENGINE, CHARSET or COLLATE, except a column's *_bin collation, as
 * BxDolMigrations::findTableOptions() finds them in migrations.
 */
class TableOptionsTest extends \PHPUnit\Framework\TestCase
{
    /**
     * The tables that may say ENGINE=InnoDB, and why.
     */
    private const INNODB = [
        // BxTasksDb::logPausedTimer() changes them in a transaction.
        'bx_tasks_time' => 'modules/boonex/tasks/install/sql/install.sql',
        'bx_tasks_time_track' => 'modules/boonex/tasks/install/sql/install.sql',
        'bx_tasks_timers' => 'modules/boonex/tasks/install/sql/install.sql',
        'bx_tasks_budget' => 'modules/boonex/tasks/install/sql/install.sql',
        // Its covering keys with `path` and `title` are over MyISAM's 1000 bytes (error 1071).
        'bx_analytics_events' => 'modules/boonex/analytics/install/sql/install.sql',
        // MariaDB vector tables, created only on MariaDB 11.7 and newer.
        'sys_agents_vector_mariadb_1024' => 'install/sql/mariadb.sql',
        'sys_agents_vector_mariadb_384' => 'install/sql/mariadb.sql',
    ];

    private static function root(): string
    {
        return realpath(__DIR__ . '/../../..') . '/';
    }

    /**
     * @return list<string> install SQL files, relative to the root; the update packs' copies are left out
     */
    private static function files(): array
    {
        $sRoot = self::root();
        $aResult = [];
        foreach (array_merge(glob($sRoot . 'install/sql/*.sql'), BxTestSystemSql::files(), glob($sRoot . 'modules/*/*/install/sql/*.sql')) as $sPath)
            $aResult[] = substr($sPath, strlen($sRoot));
        sort($aResult);
        return $aResult;
    }

    public function testInstallSqlLeavesEngineAndCollationToTheSite(): void
    {
        $aFound = [];
        $aInnoDb = [];
        foreach (self::files() as $sFile) {
            foreach (BxDolMigrations::splitSql((string)file_get_contents(self::root() . $sFile)) as $sStatement) {
                if (!preg_match('/^\s*(?:CREATE|ALTER)\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?(\w+)`?/i', $sStatement, $m))
                    continue;
                foreach (BxDolMigrations::findTableOptions($sStatement) as $sOption) {
                    if ($sOption === 'ENGINE=InnoDB' && (self::INNODB[$m[1]] ?? '') === $sFile) {
                        $aInnoDb[] = $m[1];
                        continue;
                    }
                    $aFound[] = "$sFile: {$m[1]}: $sOption";
                }
            }
        }

        $this->assertSame([], $aFound, 'the site decides the engine and the collation; leave them out (a column may have a *_bin collation)');
        $this->assertEqualsCanonicalizing(array_keys(self::INNODB), $aInnoDb, 'INNODB lists only tables that still say ENGINE=InnoDB');
    }

    public function testFindsWhatInstallSqlMustLeaveOut(): void
    {
        $this->assertSame(['ENGINE=InnoDB', 'DEFAULT CHARSET=utf8mb4', 'COLLATE=utf8mb4_unicode_ci'], BxDolMigrations::findTableOptions("CREATE TABLE `t` (`id` int(11)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;"));
        $this->assertSame(['ENGINE=MyISAM'], BxDolMigrations::findTableOptions("CREATE TABLE `t` (`id` int(11)) ENGINE=MyISAM;"));
        $this->assertSame([], BxDolMigrations::findTableOptions("CREATE TABLE `t` (`k` varchar(16) character set utf8 collate utf8_bin NOT NULL, `engine` varchar(16) NOT NULL DEFAULT 'ag');"));
    }
}
