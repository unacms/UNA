<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * BxDolMigrations against the test database: the ledger, order across folders and module
 * dependencies, failures, transactions, versions, language files, baselines, changed and removed
 * files, channels and the rebuild after a run. Each case uses
 * its own ledger table, data tables, language keys and folders, and removes them afterwards.
 *
 * testShippedMigrationsRun runs the real migrations of migrations/ and of the installed modules,
 * which changes the test database the way a deploy changes a site.
 */
#[Group('integration')]
class MigrationsDbTest extends BxDolIntegrationTestCase
{
    private const SQL_META = "-- UNA-Migration-Min-System-Version: 15.0.0\n";
    private const PHP_HEAD = "<?php defined('BX_DOL') or die('hack attempt');\n// UNA-Migration-Min-System-Version: 15.0.0\n";
    private const XML_HEAD = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<!-- UNA-Migration-Min-System-Version: 15.0.0 -->\n";

    private PDO $_oPdo;
    private string $_sSuffix = '';
    private string $_sDir = '';
    private array $_aTables = [];
    private array $_aKeys = [];

    protected function setUp(): void
    {
        parent::setUp();

        BxDolDb::getInstance();
        $this->_oPdo = BxDolDb::getLink();
        $this->_sSuffix = bin2hex(random_bytes(4));
        $this->_sDir = sys_get_temp_dir() . '/una-migrations-' . $this->_sSuffix;
        mkdir($this->_sDir . '/common', 0777, true);
        mkdir($this->_sDir . '/module');
        mkdir($this->_sDir . '/module2');
    }

    protected function tearDown(): void
    {
        foreach ($this->_aTables as $sTable)
            $this->_oPdo->exec("DROP TABLE IF EXISTS `$sTable`");

        $oLanguages = BxDolStudioLanguagesUtils::getInstance();
        foreach ($this->_aKeys as $sKey)
            $oLanguages->deleteLanguageString($sKey, 0, false);

        foreach (['common', 'module', 'module2'] as $sFolder) {
            array_map('unlink', glob($this->_sDir . "/$sFolder/*"));
            rmdir($this->_sDir . "/$sFolder");
        }
        rmdir($this->_sDir);

        parent::tearDown();
    }

    public function testRunsInOrderOnce(): void
    {
        $sData = $this->_table('data');
        $this->_write('2026110100_create.sql', self::SQL_META . "CREATE TABLE IF NOT EXISTS `$sData` (`v` varchar(32) NOT NULL, `n` int NOT NULL, PRIMARY KEY (`v`));");
        // An INSERT that leaves out a NOT NULL column without a default works, as in install SQL.
        // A statement that returns rows (here from a variable) must not block the next one.
        $this->_write('2026110200_rows.sql', self::SQL_META . "INSERT IGNORE INTO `$sData` (`v`) VALUES ('a');\nSELECT @n := 5;\nUPDATE `$sData` SET `n` = @n\nWHERE `v` = 'a';", 'module');
        $this->_write('2026110300_php.php', self::PHP_HEAD . "BxDolDb::getInstance()->query(\"INSERT INTO `$sData` (`v`) VALUES ('php')\");");
        $this->_write('2026110400_function.php', self::PHP_HEAD . "return function () { BxDolDb::getInstance()->query(\"INSERT INTO `$sData` (`v`) VALUES ('function')\"); };", 'module');

        $oMigrations = $this->_migrations();
        $aResult = $oMigrations->run(function () { return ''; });

        $this->assertSame(['common: 2026110100_create.sql', 'bx_test: 2026110200_rows.sql', 'common: 2026110300_php.php', 'bx_test: 2026110400_function.php'], $aResult['applied']);
        $this->assertSame('', $aResult['failed']);
        $this->assertSame(['a' => 5, 'function' => 0, 'php' => 0], $this->_rows($sData));

        $aRecorded = $oMigrations->getRecorded();
        $this->assertSame(['2026110100_create', '2026110300_php'], array_keys($aRecorded['']));
        $this->assertSame(['2026110200_rows', '2026110400_function'], array_keys($aRecorded['bx_test']));
        $this->assertSame('applied', $aRecorded['bx_test']['2026110200_rows']['status']);
        $this->assertSame(hash_file('sha256', $this->_sDir . '/module/2026110200_rows.sql'), $aRecorded['bx_test']['2026110200_rows']['checksum']);

        // The PHP migrations are not idempotent: a second run would fail on the duplicate key.
        $aResult = $oMigrations->run(function () { return ''; });
        $this->assertSame([], $aResult['applied']);
        $this->assertSame('', $aResult['failed']);
    }

    public function testFailureStopsAndRetries(): void
    {
        $sData = $this->_table('data');
        // MyISAM, as a site may have it: no migration names an engine (--check refuses one).
        $this->_oPdo->exec("CREATE TABLE `$sData` (`v` varchar(32) NOT NULL, PRIMARY KEY (`v`)) ENGINE=MyISAM");
        $this->_write('2026110100_create.sql', self::SQL_META . "CREATE TABLE IF NOT EXISTS `$sData` (`v` varchar(32) NOT NULL, PRIMARY KEY (`v`));");
        $this->_write('2026110200_broken.sql', self::SQL_META . "INSERT INTO `$sData` (`v`) VALUES ('before');\nINSERT INTO `{$sData}_missing` (`v`) VALUES ('x');\nSELECT 1;", 'module');
        $this->_write('2026110300_later.sql', self::SQL_META . "INSERT INTO `$sData` (`v`) VALUES ('later');");

        $oMigrations = $this->_migrations();
        $aResult = $oMigrations->run(function () { return ''; });

        $this->assertSame(['common: 2026110100_create.sql'], $aResult['applied']);
        $this->assertSame('bx_test: 2026110200_broken.sql', $aResult['failed']);
        $this->assertStringContainsString('statement 2', $aResult['error']);
        $this->assertSame([''], array_keys($oMigrations->getRecorded()));
        $this->assertSame(['before' => ''], $this->_rows($sData), 'a MyISAM table keeps the statements before the failure');

        $aFailure = $oMigrations->getFailures()['bx_test']['2026110200_broken'];
        $this->assertSame('failed', $aFailure['status']);
        $this->assertSame(0, $aFailure['applied']);
        $this->assertGreaterThan(0, $aFailure['attempted']);
        $this->assertStringContainsString('statement 2', $aFailure['error']);
        $this->assertSame(['bx_test: 2026110200_broken failed'], array_map(function ($s) {
            return substr($s, 0, strlen('bx_test: 2026110200_broken failed'));
        }, $oMigrations->status()['failures']));

        // Fixed in a later commit by editing the same file, made safe to run again.
        $this->_write('2026110200_broken.sql', self::SQL_META . "INSERT IGNORE INTO `$sData` (`v`) VALUES ('before');", 'module');
        $aResult = $oMigrations->run(function () { return ''; });

        $this->assertSame(['bx_test: 2026110200_broken.sql', 'common: 2026110300_later.sql'], $aResult['applied']);
        $this->assertSame('', $aResult['failed']);
        $this->assertSame(['before' => '', 'later' => ''], $this->_rows($sData));
        $this->assertSame([], $oMigrations->getFailures(), 'success replaces the failure');
        $this->assertSame('applied', $oMigrations->getRecorded()['bx_test']['2026110200_broken']['status']);
        $this->assertSame('', $oMigrations->getRecorded()['bx_test']['2026110200_broken']['error']);
    }

    public function testFailureRollsBackInnoDb(): void
    {
        $sData = $this->_table('data');
        $this->_oPdo->exec("CREATE TABLE `$sData` (`v` varchar(32) NOT NULL) ENGINE=InnoDB");
        $this->_write('2026110100_broken.sql', self::SQL_META . "INSERT INTO `$sData` (`v`) VALUES ('before');\nINSERT INTO `{$sData}_missing` (`v`) VALUES ('x');");

        $aResult = $this->_migrations()->run(function () { return ''; });

        $this->assertSame('common: 2026110100_broken.sql', $aResult['failed']);
        $this->assertSame([], $this->_rows($sData));
        $this->assertFalse($this->_oPdo->inTransaction());
    }

    public function testPhpReturningFalseFails(): void
    {
        $this->_write('2026110100_false.php', self::PHP_HEAD . 'return false;');
        $this->_write('2026110200_function_false.php', self::PHP_HEAD . 'return function () { return false; };');
        $this->_write('2026110300_throws.php', self::PHP_HEAD . "throw new RuntimeException('no transcoder');");

        $oMigrations = $this->_migrations();
        $this->assertSame('common: 2026110100_false.php', $oMigrations->run(function () { return ''; })['failed']);

        unlink($this->_sDir . '/common/2026110100_false.php');
        $this->assertSame('common: 2026110200_function_false.php', $oMigrations->run(function () { return ''; })['failed']);

        unlink($this->_sDir . '/common/2026110200_function_false.php');
        $aResult = $oMigrations->run(function () { return ''; });
        $this->assertSame('common: 2026110300_throws.php', $aResult['failed']);
        $this->assertSame('no transcoder', $aResult['error']);
        $this->assertSame([], $oMigrations->getRecorded());
    }

    /**
     * A migration that needs a newer UNA waits, with the later files of its folder, which may
     * depend on it; other folders go on, and the next run with the version picks them up.
     */
    public function testNewerSystemVersionWaits(): void
    {
        $sData = $this->_table('data');
        $this->_oPdo->exec("CREATE TABLE `$sData` (`v` varchar(32) NOT NULL)");
        $this->_write('2026110100_now.sql', "-- UNA-Migration-Min-System-Version: 15.0.0-RC3\nINSERT INTO `$sData` VALUES ('now');");
        $this->_write('2026110200_later.sql', "-- UNA-Migration-Min-System-Version: 15.0.0\nINSERT INTO `$sData` VALUES ('later');");
        $this->_write('2026110300_after.sql', "-- UNA-Migration-Min-System-Version: 15.0.0-RC3\nINSERT INTO `$sData` VALUES ('after');");
        $this->_write('2026120300_app_skip.sql', $this->_scoped('app') . "INSERT INTO `$sData` VALUES ('skip');");
        $this->_write('2026110400_module.sql', "-- UNA-Migration-Min-System-Version: 15.0.0-RC3\nINSERT INTO `$sData` VALUES ('module');", 'module');
        $aSources = [$this->_source('common') + ['sync_app' => false], $this->_source('module')];

        $oMigrations = $this->_migrations($aLog, '15.0.0-RC3', 'ledger', 'stable', $aSources);
        $aResult = $oMigrations->run(function () { return ''; });

        $this->assertSame(['common: 2026110100_now.sql', 'bx_test: 2026110400_module.sql'], $aResult['applied'], 'another folder is not held back');
        $this->assertSame(['common: 2026110200_later.sql', 'common: 2026110300_after.sql', 'common: 2026120300_app_skip.sql'], $aResult['waiting'], 'later files of the folder wait, a skipped one too');
        $this->assertSame([], $aResult['skipped']);
        $this->assertSame('', $aResult['failed']);
        $this->assertSame(['module' => '', 'now' => ''], $this->_rows($sData));
        $this->assertSame([], $oMigrations->getFailures());
        $this->assertContains('common: 2026110200_later.sql waits: needs UNA 15.0.0 or later; this site has 15.0.0-RC3', $aLog);

        $aStatus = $oMigrations->status();
        $this->assertSame([], $aStatus['pending']);
        $this->assertSame([
            'common: 2026110200_later.sql: needs UNA 15.0.0 or later; this site has 15.0.0-RC3',
            'common: 2026110300_after.sql: an earlier migration of its folder waits',
            'common: 2026120300_app_skip.sql: needs UNA 15.0.0 or later; this site has 15.0.0-RC3',
        ], $aStatus['waiting']);

        $aResult = $this->_migrations($aLog, '15.0.0', 'ledger', 'stable', $aSources)->run(function () { return ''; });
        $this->assertSame(['common: 2026110200_later.sql', 'common: 2026110300_after.sql'], $aResult['applied']);
        $this->assertSame(['common: 2026120300_app_skip.sql'], $aResult['skipped']);
        $this->assertSame([], $aResult['waiting']);
        $this->assertSame(['after' => '', 'later' => '', 'module' => '', 'now' => ''], $this->_rows($sData));
    }

    public function testModulesRunAfterTheirDependencies(): void
    {
        $sData = $this->_table('data');
        $this->_oPdo->exec("CREATE TABLE `$sData` (`n` int NOT NULL AUTO_INCREMENT, `v` varchar(32) NOT NULL, PRIMARY KEY (`n`))");
        $this->_write('2026110100_test.sql', self::SQL_META . "INSERT INTO `$sData` (`v`) VALUES ('bx_test');", 'module');
        $this->_write('2026110100_other.sql', self::SQL_META . "INSERT INTO `$sData` (`v`) VALUES ('bx_other');", 'module2');

        // bx_test depends on bx_other, so it comes second though its name sorts first.
        $aSources = [$this->_source('common'), $this->_source('module') + ['rank' => 1], $this->_source('module2') + ['rank' => 0]];
        $aResult = $this->_migrations($aLog, '99.0.0', 'ledger', 'dev', $aSources)->run(function () { return ''; });

        $this->assertSame(['bx_other: 2026110100_other.sql', 'bx_test: 2026110100_test.sql'], $aResult['applied']);
        $this->assertSame(['bx_other', 'bx_test'], $this->_oPdo->query("SELECT `v` FROM `$sData` ORDER BY `n`")->fetchAll(PDO::FETCH_COLUMN));
    }

    public function testMissingDependencyStops(): void
    {
        $this->_write('2026110100_test.sql', self::SQL_META . 'SELECT 1;', 'module');
        $this->_write('2026110200_later.sql', self::SQL_META . 'SELECT 1;');

        $aSources = [$this->_source('common'), $this->_source('module') + ['dependency_error' => 'needs the oauth2 module, which is not installed and enabled']];
        $oMigrations = $this->_migrations($aLog, '99.0.0', 'ledger', 'dev', $aSources);
        $aResult = $oMigrations->run(function () { return ''; });

        $this->assertSame([], $aResult['applied']);
        $this->assertSame('bx_test: 2026110100_test.sql', $aResult['failed']);
        $this->assertSame('the bx_test module needs the oauth2 module, which is not installed and enabled', $aResult['error']);
        $this->assertArrayHasKey('2026110100_test', $oMigrations->getFailures()['bx_test']);
    }

    /**
     * The channel only decides which files a site gets: every migration in them runs on any channel.
     */
    public function testEveryChannelRuns(): void
    {
        $sData = $this->_table('data');
        $this->_oPdo->exec("CREATE TABLE `$sData` (`v` varchar(32) NOT NULL)");

        foreach (BxDolMigrations::CHANNELS as $i => $sChannel) {
            $this->_write("202611010{$i}_$sChannel.sql", self::SQL_META . "INSERT INTO `$sData` VALUES ('$sChannel');", 'module');
            $oMigrations = $this->_migrations($aLog, '99.0.0', 'ledger', $sChannel);
            $aResult = $oMigrations->run(function () { return ''; });

            $this->assertSame(["bx_test: 202611010{$i}_$sChannel.sql"], $aResult['applied'], $sChannel);
            $this->assertSame([], $aResult['waiting'], $sChannel);
            $this->assertSame($sChannel, $oMigrations->status()['channel']);
        }
        $this->assertSame(['beta' => '', 'dev' => '', 'stable' => ''], $this->_rows($sData));
    }

    /**
     * On a site that follows the repository, each installed module gets the version of its
     * files; a module whose files say nothing, or say what it has, is left alone.
     */
    public function testSyncVersionsSetsTheFilesVersion(): void
    {
        $sName = 'bx_test_sync_' . $this->_sSuffix;
        $this->_oPdo->exec("INSERT INTO `sys_modules` (`type`, `name`, `title`, `vendor`, `version`, `path`, `uri`, `class_prefix`, `db_prefix`, `lang_category`, `dependencies`, `date`, `enabled`) VALUES ('module', '$sName', 'Sync fixture', 'UNA INC', '15.0.1', 'boonex/$sName/', '$sName', 'BxTestSync', '{$sName}_', 'Sync fixture', '', 0, 1)");
        try {
            $aVersions = [$sName => '15.0.2.DEV'];
            $fVersion = function (array $aModule) use (&$aVersions): ?string {
                return $aVersions[$aModule['name']] ?? null;
            };
            $oMigrations = $this->_migrations($aLog);

            $this->assertSame(["$sName: 15.0.1 -> 15.0.2.DEV"], $oMigrations->syncVersions($fVersion));
            $this->assertSame('15.0.2.DEV', $this->_oPdo->query("SELECT `version` FROM `sys_modules` WHERE `name` = '$sName'")->fetchColumn());
            $this->assertTrue($oMigrations->isRefreshPending(), 'caches that hold versions are rebuilt by the next refresh');

            $this->assertSame([], $oMigrations->syncVersions($fVersion), 'nothing to change');
        }
        finally {
            $this->_oPdo->exec("DELETE FROM `sys_modules` WHERE `name` = '$sName'");
        }
    }

    /**
     * A run on the dev channel sets a module's version only once every migration of its folder
     * ran: a failed run changes no version, and a folder with a waiting migration keeps its own.
     */
    public function testRunSetsVersionsAfterItsMigrations(): void
    {
        $sName = 'bx_test_sync_' . $this->_sSuffix;
        $sData = $this->_table('data');
        $this->_oPdo->exec("CREATE TABLE `$sData` (`v` varchar(32) NOT NULL)");
        $this->_oPdo->exec("INSERT INTO `sys_modules` (`type`, `name`, `title`, `vendor`, `version`, `path`, `uri`, `class_prefix`, `db_prefix`, `lang_category`, `dependencies`, `date`, `enabled`) VALUES ('module', '$sName', 'Sync fixture', 'UNA INC', '15.0.1', 'boonex/$sName/', '$sName', 'BxTestSync', '{$sName}_', 'Sync fixture', '', 0, 1)");
        try {
            $aVersions = [$sName => '15.0.2.DEV'];
            $fVersion = function (array $aModule) use (&$aVersions): ?string {
                return $aVersions[$aModule['name']] ?? null;
            };
            $aRefreshed = [];
            $fRefresh = function () use (&$aRefreshed) {
                $aRefreshed[] = true;
                return '';
            };
            $aSource = ['scope' => 'module', 'module' => $sName, 'dir' => $this->_sDir . '/module', 'lang_category' => ''];
            $oMigrations = $this->_migrations($aLog, '15.0.0', 'ledger', 'dev', [$aSource]);
            $fModuleVersion = function () use ($sName) {
                return $this->_oPdo->query("SELECT `version` FROM `sys_modules` WHERE `name` = '$sName'")->fetchColumn();
            };

            $this->_write('2026110100_fails.sql', self::SQL_META . "INSERT INTO `$sData` (`missing`) VALUES ('x');", 'module');
            $aResult = $oMigrations->run($fRefresh, true, $fVersion);
            $this->assertNotSame('', $aResult['failed']);
            $this->assertSame([], $aResult['versions'], 'a failed run sets no version');
            $this->assertSame('15.0.1', $fModuleVersion());

            $this->_write('2026110100_fails.sql', self::SQL_META . "INSERT INTO `$sData` VALUES ('fixed');", 'module');
            $aRefreshed = [];
            $aResult = $oMigrations->run($fRefresh, true, $fVersion);
            $this->assertSame('', $aResult['failed']);
            $this->assertSame(["$sName: 15.0.1 -> 15.0.2.DEV"], $aResult['versions']);
            $this->assertSame('15.0.2.DEV', $fModuleVersion());
            $this->assertTrue($aResult['refreshed'], 'caches that hold versions are rebuilt in the same run');
            $this->assertFalse($oMigrations->isRefreshPending());

            $aVersions[$sName] = '15.0.3.DEV';
            $this->_write('2026110200_later.sql', str_replace('15.0.0', '99.0.0', self::SQL_META) . "INSERT INTO `$sData` VALUES ('later');", 'module');
            $aResult = $oMigrations->run($fRefresh, true, $fVersion);
            $this->assertCount(1, $aResult['waiting']);
            $this->assertSame([], $aResult['versions'], 'a folder with a waiting migration keeps its version');
            $this->assertSame('15.0.2.DEV', $fModuleVersion());

            $this->assertSame([], $oMigrations->run($fRefresh, false, $fVersion)['versions'], 'only when asked');
        }
        finally {
            $this->_oPdo->exec("DELETE FROM `sys_modules` WHERE `name` = '$sName'");
        }
    }

    /**
     * A migration that sets a version leaves it to the update pack it came with: the pack sets
     * the version once all of it went through, so a pack that failed can be run again.
     */
    public function testMigrationsKnowWhenAnUpdatePackRunsThem(): void
    {
        $sData = $this->_table('data');
        $this->_oPdo->exec("CREATE TABLE `$sData` (`v` varchar(32) NOT NULL)");
        $sPhp = self::PHP_HEAD . "\$oDb = BxDolDb::getInstance();\n\$oDb->query(\"INSERT INTO `$sData` VALUES ('\" . (BxDolMigrations::isUpdatePack() ? 'pack' : 'run') . \"')\");\n";
        $this->_write('2026110100_where.php', $sPhp, 'module');
        $fRefresh = function () { return ''; };

        $this->_migrations($aLog, '99.0.0', 'ledger_pack', 'stable')->forUpdate('bx_test')->run($fRefresh);
        $this->_migrations($aLog, '99.0.0', 'ledger_run', 'dev')->run($fRefresh);

        $this->assertSame(['pack' => '', 'run' => ''], $this->_rows($sData));
        $this->assertFalse(BxDolMigrations::isUpdatePack(), 'only while the pack runs');
    }

    /**
     * An update pack runs its own migrations on a beta or stable site: the system pack the common
     * folder, a module's pack that module's folder, and nothing else.
     */
    public function testUpdatePackRunsItsMigrationsOnAnyChannel(): void
    {
        $sData = $this->_table('data');
        $this->_oPdo->exec("CREATE TABLE `$sData` (`v` varchar(32) NOT NULL)");
        $this->_write('2026110100_one.sql', self::SQL_META . "INSERT INTO `$sData` VALUES ('one');");
        $this->_write('2026110200_two.sql', self::SQL_META . "INSERT INTO `$sData` VALUES ('two');", 'module');
        $this->_write('2026110300_three.sql', self::SQL_META . "INSERT INTO `$sData` VALUES ('three');", 'module2');
        $aSources = [$this->_source('common'), $this->_source('module'), $this->_source('module2')];
        $fRefresh = function () { return ''; };

        $oMigrations = $this->_migrations($aLog, '99.0.0', 'ledger', 'stable', $aSources);

        // A pack is the site's runner: it reports the site's channel, not a made-up one.
        $this->assertSame('stable', $oMigrations->forUpdate()->getChannel());

        $aResult = $oMigrations->forUpdate()->run($fRefresh);
        $this->assertSame(['common: 2026110100_one.sql'], $aResult['applied']);
        $this->assertSame([], $aResult['waiting']);

        $aResult = $oMigrations->forUpdate('bx_test')->run($fRefresh);
        $this->assertSame(['bx_test: 2026110200_two.sql'], $aResult['applied']);
        $this->assertSame(['one' => '', 'two' => ''], $this->_rows($sData));

        // Migrations run on every channel: the site's own run takes what no pack ran, and a second pack run does nothing.
        $this->assertSame(['bx_other: 2026110300_three.sql'], $oMigrations->run($fRefresh)['applied']);
        $this->assertSame([], $oMigrations->forUpdate('bx_test')->run($fRefresh)['applied']);
        $this->assertSame([], $oMigrations->forUpdate('bx_missing')->run($fRefresh)['applied']);
    }

    public function testRunForModuleReportsWhatFailed(): void
    {
        $sData = $this->_table('data');
        $this->_oPdo->exec("CREATE TABLE `$sData` (`v` varchar(32) NOT NULL)");
        $this->_write('2026110200_two.sql', self::SQL_META . "INSERT INTO `$sData` VALUES ('two');", 'module');
        $this->_write('2026110300_bad.sql', self::SQL_META . "INSERT INTO `no_such_table_{$this->_sSuffix}` VALUES (1);", 'module');

        $oMigrations = $this->_migrations($aLog, '99.0.0', 'ledger', 'stable', [$this->_source('module')]);

        // A module's update pack goes through it: the good one is applied, the bad one is named.
        $sError = $oMigrations->runForModule('bx_test');
        $this->assertStringContainsString('2026110300_bad', $sError);
        $this->assertSame(['two' => ''], $this->_rows($sData));

        // A module that is not among the enabled ones runs nothing and reports nothing.
        $this->assertSame('', $oMigrations->runForModule('bx_missing'));
    }

    public static function providerModuleStates(): array
    {
        // [enabled, sync_app, what each scope does]
        return [
            'enabled, sync_app on' => [true, true, ['install' => 'applied', 'enable' => 'applied', 'app' => 'applied']],
            'enabled, sync_app off' => [true, false, ['install' => 'applied', 'enable' => 'applied', 'app' => 'skipped']],
            'disabled' => [false, true, ['install' => 'applied', 'enable' => 'skipped', 'app' => 'skipped']],
            'disabled, sync_app off' => [false, false, ['install' => 'applied', 'enable' => 'skipped', 'app' => 'skipped']],
        ];
    }

    /**
     * The scope of a migration and its module's state decide whether it runs or is recorded as
     * skipped; nothing waits, and nothing skipped runs later when the state changes (enabling the
     * module or turning sync_app on runs the install SQL that has the change).
     */
    #[DataProvider('providerModuleStates')]
    public function testScopeByModuleState(bool $bEnabled, bool $bSync, array $aExpected): void
    {
        $sData = $this->_table('data');
        $this->_oPdo->exec("CREATE TABLE `$sData` (`v` varchar(32) NOT NULL)");
        foreach (['install' => '00', 'enable' => '01', 'app' => '02'] as $sKind => $sSerial)
            $this->_write("20261202{$sSerial}_{$sKind}_row.sql", $this->_scoped($sKind) . "INSERT INTO `$sData` VALUES ('$sKind');", 'module');
        $sKey = $this->_key('scoped');
        $this->_write('2026120203_install_strings_en.xml', self::XML_HEAD . "<!-- UNA-Migration-Scope: install -->\n<resources name=\"en\" flag=\"gb\" title=\"English\"><string_add name=\"$sKey\"><![CDATA[Scoped]]></string_add></resources>", 'module');

        $aSources = [$this->_source('common'), $this->_source('module') + ['enabled' => $bEnabled, 'sync_app' => $bSync]];
        $oMigrations = $this->_migrations($aLog, '99.0.0', 'ledger', 'dev', $aSources);
        $aResult = $oMigrations->run(function () { return ''; });

        $aStatus = [];
        foreach ($oMigrations->getRecorded()['bx_test'] as $sId => $aRow)
            $aStatus[explode('_', $sId)[1]] = $aRow['status'];
        $this->assertSame($aExpected, array_intersect_key($aStatus, $aExpected));
        $this->assertSame('applied', $oMigrations->getRecorded()['bx_test']['2026120203_install_strings_en']['status'], 'strings are install');
        $this->assertSame(['en' => 'Scoped'], $this->_strings($sKey));
        $aApplied = array_keys(array_filter($aExpected, function ($s) { return $s === 'applied'; }));
        sort($aApplied);
        $this->assertSame($aApplied, array_keys($this->_rows($sData)));
        $this->assertSame([], $aResult['waiting']);
        $this->assertSame('', $aResult['failed']);
        $this->assertCount(count(array_filter($aExpected, function ($s) { return $s === 'skipped'; })), $aResult['skipped']);
        $this->assertSame([], $oMigrations->status()['pending']);

        // Enabled with sync_app on now: what was skipped stays skipped.
        $aSources[1] = $this->_source('module') + ['enabled' => true, 'sync_app' => true];
        $aResult = $this->_migrations($aLog, '99.0.0', 'ledger', 'dev', $aSources)->run(function () { return ''; });
        $this->assertSame([], $aResult['applied']);

        // A skipped file never ran, so changing it is no problem.
        if ($aExpected['app'] === 'skipped') {
            $this->_write('2026120202_app_row.sql', $this->_scoped('app') . "INSERT INTO `$sData` VALUES ('app2');", 'module');
            $this->assertSame([], $this->_migrations($aLog, '99.0.0', 'ledger', 'dev', $aSources)->status()['problems']);
        }
    }

    /**
     * Files without a scope, from before scopes, keep the old rule: a disabled module's files
     * wait until it is enabled, and so do its later files, which may depend on them.
     */
    public function testFileWithoutScopeWaitsWhileDisabled(): void
    {
        $sData = $this->_table('data');
        $this->_oPdo->exec("CREATE TABLE `$sData` (`v` varchar(32) NOT NULL)");
        $this->_write('2026110100_old.sql', self::SQL_META . "INSERT INTO `$sData` VALUES ('old');", 'module');
        $this->_write('2026120200_install_new.sql', $this->_scoped('install') . "INSERT INTO `$sData` VALUES ('new');", 'module');
        $this->_write('2026120201_install_other.sql', $this->_scoped('install') . "INSERT INTO `$sData` VALUES ('other');", 'module2');

        $aSources = [$this->_source('common'), $this->_source('module') + ['enabled' => false], $this->_source('module2') + ['enabled' => false]];
        $oMigrations = $this->_migrations($aLog, '99.0.0', 'ledger', 'dev', $aSources);
        $aResult = $oMigrations->run(function () { return ''; });

        $this->assertSame(['bx_other: 2026120201_install_other.sql'], $aResult['applied'], 'another folder is not held back');
        $this->assertSame([], $aResult['waiting']);
        $this->assertSame([], $oMigrations->status()['pending']);

        $aSources[1] = $this->_source('module') + ['enabled' => true];
        $aResult = $this->_migrations($aLog, '99.0.0', 'ledger', 'dev', $aSources)->run(function () { return ''; });
        $this->assertSame(['bx_test: 2026110100_old.sql', 'bx_test: 2026120200_install_new.sql'], $aResult['applied']);
        $this->assertSame(['new' => '', 'old' => '', 'other' => ''], $this->_rows($sData));
    }

    public function testLanguageStrings(): void
    {
        $sAdd = $this->_key('add');
        $sUpd = $this->_key('upd');
        $sDel = $this->_key('del');
        $oLanguages = BxDolStudioLanguagesUtils::getInstance();
        $iCategory = $oLanguages->getLanguageCategory('System');
        $oLanguages->addLanguageString($sUpd, 'Old', 0, $iCategory, false);
        $oLanguages->addLanguageString($sDel, 'Gone', 0, $iCategory, false);

        $this->_write('2026110100_strings.xml', self::XML_HEAD . "<resources name=\"en\" flag=\"gb\" title=\"English\">
    <string_add name=\"$sAdd\"><![CDATA[New <b>&</b> Grüße]]></string_add>
    <string_upd name=\"$sUpd\"><![CDATA[Changed]]></string_upd>
    <string_del name=\"$sDel\"></string_del>
</resources>", 'module');
        $this->_write('2026110200_other_language.xml', self::XML_HEAD . "<resources name=\"zz\" flag=\"zz\" title=\"Not installed\">
    <string_add name=\"$sAdd\"><![CDATA[Never]]></string_add>
</resources>");

        $aLog = [];
        $aResult = $this->_migrations($aLog)->run(function () { return ''; });

        $this->assertSame(['bx_test: 2026110100_strings.xml', 'common: 2026110200_other_language.xml'], $aResult['applied']);
        $this->assertSame(['en' => 'New <b>&</b> Grüße'], $this->_strings($sAdd));
        $this->assertSame('Changed', $this->_strings($sUpd)['en']);
        $this->assertSame([], $this->_strings($sDel));
        $this->assertStringContainsString('language zz is not installed', implode("\n", $aLog));
    }

    /**
     * A string_upd with the old text changes a string only while it has that text; one without
     * it, or with force, changes it whatever it is now.
     */
    public function testLanguageStringsUpdatedOnlyFromTheOldText(): void
    {
        $sLong = str_repeat("A long text\nwith line breaks. ", 20);
        $aKeys = [];
        foreach (['shipped', 'edited', 'hash', 'hash_edited', 'new_already', 'force', 'always', 'missing'] as $sName)
            $aKeys[$sName] = $this->_key($sName);

        $oLanguages = BxDolStudioLanguagesUtils::getInstance();
        $iCategory = $oLanguages->getLanguageCategory('System');
        foreach (['shipped' => 'Old', 'edited' => 'Mine', 'hash' => $sLong, 'hash_edited' => 'Mine', 'new_already' => 'Changed', 'force' => 'Mine', 'always' => 'Mine'] as $sName => $sText)
            $oLanguages->addLanguageString($aKeys[$sName], $sText, 0, $iCategory, false);

        $sHash = md5($sLong);
        $sOther = md5('Other');
        $this->_write('2026110100_guarded.xml', self::XML_HEAD . "<resources name=\"en\" flag=\"gb\" title=\"English\">
    <string_upd name=\"{$aKeys['shipped']}\" old=\"Old\"><![CDATA[Changed]]></string_upd>
    <string_upd name=\"{$aKeys['edited']}\" old=\"Old\"><![CDATA[Changed]]></string_upd>
    <string_upd name=\"{$aKeys['hash']}\" old_md5=\"$sOther $sHash\"><![CDATA[Changed]]></string_upd>
    <string_upd name=\"{$aKeys['hash_edited']}\" old_md5=\"$sHash\"><![CDATA[Changed]]></string_upd>
    <string_upd name=\"{$aKeys['new_already']}\" old=\"Old\"><![CDATA[Changed]]></string_upd>
    <string_upd name=\"{$aKeys['force']}\" force=\"1\"><![CDATA[Changed]]></string_upd>
    <string_upd name=\"{$aKeys['always']}\"><![CDATA[Changed]]></string_upd>
    <string_upd name=\"{$aKeys['missing']}\" old=\"Old\"><![CDATA[Changed]]></string_upd>
</resources>");

        $aLog = [];
        $aResult = $this->_migrations($aLog)->run(function () { return ''; });

        $this->assertSame(['common: 2026110100_guarded.xml'], $aResult['applied']);
        $this->assertSame('Changed', $this->_strings($aKeys['shipped'])['en'], 'it had the old text');
        $this->assertSame('Mine', $this->_strings($aKeys['edited'])['en'], 'it was changed on the site');
        $this->assertSame('Changed', $this->_strings($aKeys['hash'])['en'], 'one of the hashes is its text');
        $this->assertSame('Mine', $this->_strings($aKeys['hash_edited'])['en']);
        $this->assertSame('Changed', $this->_strings($aKeys['new_already'])['en']);
        $this->assertSame('Changed', $this->_strings($aKeys['force'])['en'], 'force changes it');
        $this->assertSame('Changed', $this->_strings($aKeys['always'])['en'], 'without the old text it changes');
        $this->assertSame([], $this->_strings($aKeys['missing']), 'a guarded change does not add a string');

        $sLog = implode("\n", $aLog);
        $this->assertStringContainsString("{$aKeys['edited']} was changed on this site", $sLog);
        $this->assertStringContainsString("{$aKeys['hash_edited']} was changed on this site", $sLog);
        $this->assertStringNotContainsString($aKeys['new_already'], $sLog, 'a string that has the new text is not a change to report');
        $this->assertStringContainsString("{$aKeys['missing']} has no string in this language", $sLog);
    }

    public function testLanguageStringsSkipMissingCategory(): void
    {
        $sKey = $this->_key('nocat');
        $this->_write('2026110100_nocat.xml', self::XML_HEAD . "<resources name=\"en\" flag=\"gb\" title=\"English\" category=\"No Such Category {$this->_sSuffix}\">
    <string_add name=\"$sKey\"><![CDATA[Never]]></string_add>
</resources>");

        $aLog = [];
        $aResult = $this->_migrations($aLog)->run(function () { return ''; });

        $this->assertSame(['common: 2026110100_nocat.xml'], $aResult['applied']);
        $this->assertSame([], $this->_strings($sKey));
        $this->assertStringContainsString('does not exist; nothing to change', implode("\n", $aLog));
    }

    public function testLanguageStringsKeyWithSpaces(): void
    {
        $sKey = $this->_aKeys[] = '_test migrations spaced ' . $this->_sSuffix;
        $oLanguages = BxDolStudioLanguagesUtils::getInstance();
        $oLanguages->addLanguageString($sKey, 'Old', 0, $oLanguages->getLanguageCategory('System'), false);

        $this->_write('2026110100_spaces.xml', self::XML_HEAD . "<resources name=\"en\" flag=\"gb\" title=\"English\">
    <string_upd name=\"$sKey\"><![CDATA[Changed]]></string_upd>
</resources>");

        $aResult = $this->_migrations()->run(function () { return ''; });

        $this->assertSame(['common: 2026110100_spaces.xml'], $aResult['applied']);
        $this->assertSame('Changed', $this->_strings($sKey)['en']);
    }

    public function testBaselineRecordsWithoutRunning(): void
    {
        $this->_write('2026110100_would_fail.sql', self::SQL_META . "INSERT INTO `table_that_does_not_exist_{$this->_sSuffix}` VALUES (1);");
        $this->_write('2026110100_module.sql', self::SQL_META . "INSERT INTO `table_that_does_not_exist_{$this->_sSuffix}` VALUES (1);", 'module');

        $oMigrations = $this->_migrations();
        $this->assertSame(2, $oMigrations->baseline());
        $this->assertSame(0, $oMigrations->baseline());
        $this->assertSame('baseline', $oMigrations->getRecorded()['bx_test']['2026110100_module']['status']);

        $aResult = $oMigrations->run(function () { return ''; });
        $this->assertSame([], $aResult['applied']);
        $this->assertSame('', $aResult['failed']);
    }

    public function testBaselineModuleWithoutLedger(): void
    {
        $oMigrations = new BxDolMigrations(new BxDolMigrationsQuery('test_migrations_none_' . $this->_sSuffix));
        $this->assertSame(0, $oMigrations->baselineModule('system/'));
    }

    public function testBaselineFile(): void
    {
        $sData = $this->_table('data');
        $this->_oPdo->exec("CREATE TABLE `$sData` (`v` varchar(32) NOT NULL)");
        $sCovers = '-- ' . BxDolMigrations::META_COVERS . ': 2026110100_one 2026110200_two';
        $this->_write('2026110100_one.sql', self::SQL_META . "INSERT INTO `$sData` VALUES ('one');");
        $this->_write('2026110200_two.sql', self::SQL_META . "INSERT INTO `$sData` VALUES ('two');");

        // A database that ran both: the baseline is recorded, its statements never run.
        $oRan = $this->_migrations();
        $oRan->run(function () { return ''; });
        unlink($this->_sDir . '/common/2026110100_one.sql');
        unlink($this->_sDir . '/common/2026110200_two.sql');
        $this->_write('2026110300_baseline.sql', self::SQL_META . "$sCovers\nINSERT INTO `$sData` VALUES ('baseline');");

        $aResult = $oRan->run(function () { return ''; });
        $this->assertSame([], $aResult['applied']);
        $this->assertSame(['common: 2026110300_baseline.sql'], $aResult['baseline']);
        $this->assertSame('baseline', $oRan->getRecorded()['']['2026110300_baseline']['status']);
        $this->assertSame(['one' => '', 'two' => ''], $this->_rows($sData));

        // A database that never ran them runs the baseline's statements.
        $aResult = $this->_migrations($aLog, '99.0.0', 'ledger_new')->run(function () { return ''; });
        $this->assertSame(['common: 2026110300_baseline.sql'], $aResult['applied']);
        $this->assertSame(['baseline' => '', 'one' => '', 'two' => ''], $this->_rows($sData));

        // A baseline with nothing to run fails there and names what that database misses.
        $this->_write('2026110300_baseline.sql', self::SQL_META . "$sCovers\n-- the changes are in install SQL");
        $aResult = $this->_migrations($aLog, '99.0.0', 'ledger_empty')->run(function () { return ''; });
        $this->assertSame('common: 2026110300_baseline.sql', $aResult['failed']);
        $this->assertStringContainsString('never ran 2026110100_one, 2026110200_two', $aResult['error']);
    }

    /**
     * The baselines of one release run together, common first, wherever their covered files were;
     * a later release's baseline covers only its own migrations, and an .xml baseline works like
     * the others.
     */
    public function testReleaseBaselinesChain(): void
    {
        $sData = $this->_table('data');
        $this->_oPdo->exec("CREATE TABLE `$sData` (`v` varchar(32) NOT NULL)");
        $sKey = $this->_key('baseline');
        $fRefresh = function () { return ''; };
        $sInstall = $this->_scoped('install');
        $fCovers = function (string $sIds): string {
            return '-- ' . BxDolMigrations::META_COVERS . ": $sIds\n";
        };

        // Before the fold: the module's file is older than the common one.
        $this->_write('2026110100_mod.sql', self::SQL_META . "INSERT INTO `$sData` VALUES ('mod');", 'module');
        $this->_write('2026110200_common.sql', self::SQL_META . "INSERT INTO `$sData` VALUES ('common');");
        $this->_write('2026110300_strings_en.xml', self::XML_HEAD . "<resources name=\"en\" flag=\"gb\" title=\"English\"><string_add name=\"$sKey\"><![CDATA[Old]]></string_add></resources>", 'module');
        $oRan = $this->_migrations($aLog, '99.0.0', 'ledger_ran');
        $this->assertSame('', $oRan->run($fRefresh)['failed']);

        // The RC5 fold.
        foreach (['module/2026110100_mod.sql', 'common/2026110200_common.sql', 'module/2026110300_strings_en.xml'] as $sFile)
            unlink($this->_sDir . "/$sFile");
        $this->_write('2026120300_install_baseline_15_0_0_rc5.sql', $sInstall . $fCovers('2026110200_common') . "INSERT INTO `$sData` VALUES ('common rc5');");
        $this->_write('2026120300_install_baseline_15_0_0_rc5.sql', $sInstall . $fCovers('2026110100_mod 2026110300_strings_en') . "INSERT INTO `$sData` SELECT 'mod rc5' FROM `$sData` WHERE `v` = 'common rc5';", 'module');
        $this->_write('2026120301_install_baseline_15_0_0_rc5_en.xml', self::XML_HEAD . "<!-- UNA-Migration-Scope: install -->\n<!-- " . BxDolMigrations::META_COVERS . ": 2026110300_strings_en -->\n<resources name=\"en\" flag=\"gb\" title=\"English\"><string_add name=\"$sKey\"><![CDATA[Folded]]></string_add></resources>", 'module');

        $aResult = $oRan->run($fRefresh);
        $this->assertSame([], $aResult['applied'], 'a database that ran everything records the baselines');
        $this->assertSame(['common: 2026120300_install_baseline_15_0_0_rc5.sql', 'bx_test: 2026120300_install_baseline_15_0_0_rc5.sql', 'bx_test: 2026120301_install_baseline_15_0_0_rc5_en.xml'], $aResult['baseline']);

        $oNew = $this->_migrations($aLog, '99.0.0', 'ledger_new');
        $aResult = $oNew->run($fRefresh);
        $this->assertSame('', $aResult['failed'], $aResult['error']);
        $this->assertSame(['common: 2026120300_install_baseline_15_0_0_rc5.sql', 'bx_test: 2026120300_install_baseline_15_0_0_rc5.sql', 'bx_test: 2026120301_install_baseline_15_0_0_rc5_en.xml'], $aResult['applied'], 'common first, although the module covers an older file');
        $this->assertArrayHasKey('mod rc5', $this->_rows($sData));
        $this->assertSame('Folded', $this->_strings($sKey)['en']);

        // A later file, then the RC6 fold: RC5 baselines stay, RC6 covers only the new file.
        $this->_write('2026121000_install_late.sql', $sInstall . "INSERT INTO `$sData` VALUES ('late');");
        $this->assertSame(['common: 2026121000_install_late.sql'], $oRan->run($fRefresh)['applied']);
        unlink($this->_sDir . '/common/2026121000_install_late.sql');
        $this->_write('2026121500_install_baseline_15_0_0_rc6.sql', $sInstall . $fCovers('2026121000_install_late') . "INSERT INTO `$sData` VALUES ('late rc6');");

        $this->assertSame(['common: 2026121500_install_baseline_15_0_0_rc6.sql'], $oRan->run($fRefresh)['baseline']);
        $aResult = $oNew->run($fRefresh);
        $this->assertSame(['common: 2026121500_install_baseline_15_0_0_rc6.sql'], $aResult['applied'], 'only the RC6 baseline runs on a database with the RC5 ones');
        $this->assertArrayHasKey('late rc6', $this->_rows($sData));
    }

    /**
     * The .xml baselines that scripts/release/fold.php writes, run by the runner on a database that never ran the
     * files, leave the strings the files left on a database that did. A module's file deletes strings, and its
     * baseline keeps the deletions, with the module's conditions: a site where common ran and the module's baseline
     * has not gets them when it runs, and a site without the module never deletes what only the module deletes.
     */
    public function testFoldedStringsGiveWhatTheFilesGave(): void
    {
        require_once BX_DIRECTORY_PATH_ROOT . 'scripts/release/fold.lib.php';

        $sGone = $this->_key('gone');
        $sInstalled = $this->_key('installed');
        $sKept = $this->_key('kept');
        $sLater = $this->_key('later');
        $sPlain = $this->_key('plain');
        $fRefresh = function () { return ''; };
        $oLanguages = BxDolStudioLanguagesUtils::getInstance();
        $iCategory = $oLanguages->getLanguageCategory('System');
        $fInstalled = function () use ($oLanguages, $sInstalled, $sKept, $iCategory) {
            // What the previous release's install SQL has.
            $oLanguages->addLanguageString($sInstalled, 'Old', 0, $iCategory, false);
            $oLanguages->addLanguageString($sKept, 'Kept', 0, $iCategory, false);
        };
        $fStrings = function (string $sName): string {
            return "<resources name=\"en\" flag=\"gb\" title=\"English\">$sName</resources>";
        };
        $fAdd = function (string $sKey, string $sText): string {
            return "<string_add name=\"$sKey\"><![CDATA[$sText]]></string_add>";
        };
        $fDel = function (string $sKey): string {
            return "<string_del name=\"$sKey\"></string_del>";
        };
        $aExpected = ['gone' => [], 'installed' => [], 'kept' => [], 'later' => ['en' => 'Again'], 'plain' => ['en' => 'Plain']];
        $fCheck = function (string $sMessage, array $aChanged = []) use ($aExpected, $sGone, $sInstalled, $sKept, $sLater, $sPlain) {
            // English only: a site has the other languages it has, and adds a string to every one of them.
            $fEnglish = function (string $sKey): array {
                return array_intersect_key($this->_strings($sKey), ['en' => true]);
            };
            $this->assertSame(array_merge($aExpected, $aChanged), ['gone' => $fEnglish($sGone), 'installed' => $fEnglish($sInstalled), 'kept' => $fEnglish($sKept), 'later' => $fEnglish($sLater), 'plain' => $fEnglish($sPlain)], $sMessage);
        };

        $fInstalled();
        $this->_write('2026110100_a_en.xml', self::XML_HEAD . $fStrings($fAdd($sGone, 'Gone')));
        $this->_write('2026110200_b_en.xml', self::XML_HEAD . $fStrings($fDel($sGone) . $fDel($sInstalled) . $fDel($sKept) . $fDel($sLater)), 'module');
        $this->_write('2026110300_c_en.xml', self::XML_HEAD . $fStrings($fAdd($sPlain, 'Plain')));
        $this->_write('2026110400_d_en.xml', self::XML_HEAD . $fStrings($fAdd($sLater, 'Again')), 'module');
        $this->assertSame('', $this->_migrations($aLog, '99.0.0', 'ledger_ran')->run($fRefresh)['failed']);
        $fCheck('the files');

        // The same site before the files ran, with the files folded into baselines.
        foreach ([$sGone, $sInstalled, $sKept, $sLater, $sPlain] as $sKey)
            $oLanguages->deleteLanguageString($sKey, 0, false);
        $fInstalled();
        $aGroups = foldAllStrings([
            'migrations' => [$this->_sDir . '/common/2026110100_a_en.xml', $this->_sDir . '/common/2026110300_c_en.xml'],
            'modules/boonex/test/migrations' => [$this->_sDir . '/module/2026110200_b_en.xml', $this->_sDir . '/module/2026110400_d_en.xml'],
        ]);
        $aFolders = ['migrations' => 'common', 'modules/boonex/test/migrations' => 'module'];
        foreach ($aFolders as $sFold => $sDir) {
            $aCovered = array_map(function ($sPath) { return basename($sPath, '.xml'); }, glob($this->_sDir . "/$sDir/*.xml"));
            array_map('unlink', glob($this->_sDir . "/$sDir/*.xml"));
            $sCovers = implode(' ', $aCovered);
            $iNn = 0;
            foreach ($aGroups[$sFold] as $g)
                $this->_write(sprintf('20261203%02d_install_baseline_15_0_0_rc5_%s.xml', $iNn++, $g['name']), foldStringFile($g, '15.0.0', $sCovers), $sDir);
            if (!$aGroups[$sFold])
                $this->_write('2026120300_install_baseline_15_0_0_rc5.sql', self::SQL_META . "-- UNA-Migration-Scope: install\n-- " . BxDolMigrations::META_COVERS . ": $sCovers\nDO 0;\n", $sDir);
        }
        $this->assertCount(1, glob($this->_sDir . '/common/*.xml'), 'the adds, no deletions');
        $this->assertCount(2, glob($this->_sDir . '/module/*.xml'), 'the deletions, and the add after them');
        $this->assertStringNotContainsString('string_del', (string)file_get_contents(glob($this->_sDir . '/common/*.xml')[0]));

        // Common ran, the module's baseline has not: nothing is deleted, as without the module's files.
        $aResult = $this->_migrations($aLog, '99.0.0', 'ledger_new', 'dev', [$this->_source('common')])->run($fRefresh);
        $this->assertSame('', $aResult['failed'], $aResult['error']);
        $fCheck('common only', ['installed' => ['en' => 'Old'], 'kept' => ['en' => 'Kept'], 'later' => []]);

        $aResult = $this->_migrations($aLog, '99.0.0', 'ledger_new')->run($fRefresh);
        $this->assertSame('', $aResult['failed'], $aResult['error']);
        $fCheck('the baselines');
    }

    public static function providerBadCovers(): array
    {
        $sInstall = "-- UNA-Migration-Min-System-Version: 15.0.0\n-- UNA-Migration-Scope: install\n";
        return [
            'covers a file still there' => [['2026110100_one.sql' => "-- UNA-Migration-Min-System-Version: 15.0.0\nSELECT 1;", '2026120300_install_baseline_15_0_0_rc5.sql' => $sInstall . "-- UNA-Migration-Baseline-Covers: 2026110100_one\nSELECT 1;"], 'still in the folder'],
            'covers a baseline' => [['2026120900_install_baseline_15_0_0_rc6.sql' => $sInstall . "-- UNA-Migration-Baseline-Covers: 2026120300_install_baseline_15_0_0_rc5\nSELECT 1;"], 'baselines stay for good'],
            'two releases cover one file' => [['2026120300_install_baseline_15_0_0_rc5.sql' => $sInstall . "-- UNA-Migration-Baseline-Covers: 2026110100_one\nSELECT 1;", '2026120900_install_baseline_15_0_0_rc6.sql' => $sInstall . "-- UNA-Migration-Baseline-Covers: 2026110100_one\nSELECT 1;"], 'covers too'],
        ];
    }

    #[DataProvider('providerBadCovers')]
    public function testBadCoversFailTheCheck(array $aFiles, string $sError): void
    {
        foreach ($aFiles as $sName => $sContent)
            $this->_write($sName, $sContent);

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage($sError);
        BxDolMigrations::readFolder($this->_sDir . '/common');
    }

    public function testChangedFileStopsUntilAccepted(): void
    {
        $sData = $this->_table('data');
        $this->_oPdo->exec("CREATE TABLE `$sData` (`v` varchar(32) NOT NULL)");
        $this->_write('2026110100_row.sql', self::SQL_META . "INSERT INTO `$sData` VALUES ('one');");

        $oMigrations = $this->_migrations();
        $oMigrations->run(function () { return ''; });

        // Overwritten with other content, and a new migration next to it.
        $this->_write('2026110100_row.sql', self::SQL_META . "INSERT INTO `$sData` VALUES ('two');");
        $this->_write('2026110200_next.sql', self::SQL_META . "INSERT INTO `$sData` VALUES ('next');", 'module');

        $aResult = $oMigrations->run(function () { return ''; });
        $this->assertSame(['common: 2026110100_row.sql changed after it ran'], $aResult['problems']);
        $this->assertSame([], $aResult['applied']);
        $this->assertSame(['one' => ''], $this->_rows($sData), 'neither the changed file nor the new one ran');
        $this->assertSame(['common: 2026110100_row.sql changed after it ran'], $oMigrations->status()['problems']);

        $this->assertSame(['common: 2026110100_row.sql changed after it ran'], $oMigrations->accept());
        $this->assertSame(hash_file('sha256', $this->_sDir . '/common/2026110100_row.sql'), $oMigrations->getRecorded()['']['2026110100_row']['checksum']);

        $aResult = $oMigrations->run(function () { return ''; });
        $this->assertSame([], $aResult['problems']);
        $this->assertSame(['bx_test: 2026110200_next.sql'], $aResult['applied']);
        $this->assertSame(['next' => '', 'one' => ''], $this->_rows($sData), 'the accepted file did not run again');
    }

    public function testReplacedFileIsTakenWithoutAccept(): void
    {
        $sData = $this->_table('data');
        $this->_oPdo->exec("CREATE TABLE `$sData` (`v` varchar(32) NOT NULL)");
        $sOld = self::SQL_META . "INSERT INTO `$sData` VALUES ('one');";
        $this->_write('2026110100_row.sql', $sOld);
        $this->_migrations()->run(function () { return ''; });

        $this->_write('2026110100_row.sql', $sOld . "\n-- reworded");
        $this->_write('2026110200_next.sql', self::SQL_META . "INSERT INTO `$sData` VALUES ('next');");

        $aLog = [];
        $oMigrations = new class(
            new BxDolMigrationsQuery($this->_ledger('ledger')),
            [$this->_source('common'), $this->_source('module')],
            function (string $s) use (&$aLog) {
                $aLog[] = $s;
            },
            '99.0.0',
            'dev',
            hash('sha256', $sOld)
        ) extends BxDolMigrations {
            public function __construct(BxDolMigrationsQuery $oQuery, array $aSources, callable $fLog, string $sVersion, string $sChannel, private string $_sReplaced)
            {
                parent::__construct($oQuery, $aSources, $fLog, $sVersion, $sChannel);
            }

            protected function _getReplacedChecksums(): array
            {
                return ['' => ['2026110100_row' => [$this->_sReplaced]]];
            }
        };

        $this->assertSame([], $oMigrations->status()['problems'], 'a listed checksum is no problem');
        $this->assertNotSame(hash_file('sha256', $this->_sDir . '/common/2026110100_row.sql'), $oMigrations->getRecorded()['']['2026110100_row']['checksum'], 'status changes nothing');

        $aResult = $oMigrations->run(function () { return ''; });
        $this->assertSame([], $aResult['problems']);
        $this->assertSame(['common: 2026110200_next.sql'], $aResult['applied']);
        $this->assertSame(['next' => '', 'one' => ''], $this->_rows($sData), 'the replaced file did not run again');
        $this->assertSame(hash_file('sha256', $this->_sDir . '/common/2026110100_row.sql'), $oMigrations->getRecorded()['']['2026110100_row']['checksum']);
        $this->assertContains('common: 2026110100_row.sql changed on purpose (REPLACED_CHECKSUMS); the ledger takes it', $aLog);

        // Any other change still stops the run.
        $this->_write('2026110100_row.sql', $sOld . "\n-- again");
        $this->assertSame(['common: 2026110100_row.sql changed after it ran'], $oMigrations->run(function () { return ''; })['problems']);
    }

    public function testRemovedFileStopsUntilAccepted(): void
    {
        $this->_write('2026110100_gone.sql', self::SQL_META . 'SELECT 1;', 'module');
        $oMigrations = $this->_migrations();
        $oMigrations->baseline();

        unlink($this->_sDir . '/module/2026110100_gone.sql');
        $this->_write('2026110200_next.sql', self::SQL_META . 'SELECT 1;');

        $aProblems = ['bx_test: 2026110100_gone was recorded, and its file is gone with no baseline covering it'];
        $aResult = $oMigrations->run(function () { return ''; });
        $this->assertSame($aProblems, $aResult['problems']);
        $this->assertSame([], $aResult['applied']);

        // A module that is not enabled is not checked: its files are not read.
        $oDisabled = $this->_migrations($aLog, '99.0.0', 'ledger', 'dev', [$this->_source('common')]);
        $this->assertSame([], $oDisabled->status()['problems']);

        $this->assertSame($aProblems, $oMigrations->accept());
        $this->assertSame('', $oMigrations->getRecorded()['bx_test']['2026110100_gone']['checksum']);
        $this->assertSame(['common: 2026110200_next.sql'], $oMigrations->run(function () { return ''; })['applied']);
    }

    public function testInvalidFileStopsBeforeAnything(): void
    {
        $sData = $this->_table('data');
        $this->_oPdo->exec("CREATE TABLE `$sData` (`v` varchar(32) NOT NULL)");
        $this->_write('2026110100_row.sql', self::SQL_META . "INSERT INTO `$sData` VALUES ('one');");
        $this->_write('2026110200_no_version.sql', "INSERT INTO `$sData` VALUES ('two');", 'module');

        try {
            $this->_migrations()->run(function () { return ''; });
            $this->fail('an invalid file was accepted');
        }
        catch (UnexpectedValueException $e) {
            $this->assertStringContainsString('2026110200_no_version.sql', $e->getMessage());
        }
        $this->assertSame([], $this->_rows($sData));
    }

    public function testConnectionKeepsItsErrorMode(): void
    {
        $iMode = $this->_oPdo->getAttribute(PDO::ATTR_ERRMODE);
        $this->_write('2026110100_broken.sql', self::SQL_META . "SELECT * FROM `table_that_does_not_exist_{$this->_sSuffix}`;");

        $this->_migrations()->run(function () { return ''; });

        $this->assertSame($iMode, $this->_oPdo->getAttribute(PDO::ATTR_ERRMODE));
    }

    public function testRefreshUntilItSucceeds(): void
    {
        $this->_write('2026110100_noop.sql', self::SQL_META . 'SELECT 1;');
        $aCalls = [];
        $fRefresh = function () use (&$aCalls) {
            $aCalls[] = 'refresh';
            return count($aCalls) === 1 ? 'clearing the db cache' : '';
        };

        $oMigrations = $this->_migrations();
        $this->assertFalse($oMigrations->isRefreshPending());

        $aResult = $oMigrations->run($fRefresh);
        $this->assertSame(['common: 2026110100_noop.sql'], $aResult['applied']);
        $this->assertFalse($aResult['refreshed']);
        $this->assertSame('clearing the db cache', $aResult['refresh_error']);
        $this->assertTrue($oMigrations->isRefreshPending(), 'a failed rebuild keeps the flag');
        $this->assertSame(['2026110100_noop'], array_keys($oMigrations->getRecorded()['']), 'the flag is not a migration');

        // The next run has nothing to apply but rebuilds again, and clears the flag.
        $aResult = $oMigrations->run($fRefresh);
        $this->assertSame([], $aResult['applied']);
        $this->assertTrue($aResult['refreshed']);
        $this->assertFalse($oMigrations->isRefreshPending());

        $aResult = $oMigrations->run($fRefresh);
        $this->assertFalse($aResult['refreshed'], 'nothing pending, nothing rebuilt');
        $this->assertSame(['refresh', 'refresh'], $aCalls);
    }

    public function testRefreshAfterFailedMigration(): void
    {
        $this->_write('2026110100_ok.sql', self::SQL_META . 'SELECT 1;');
        $this->_write('2026110200_broken.sql', self::SQL_META . "SELECT * FROM `table_that_does_not_exist_{$this->_sSuffix}`;");

        $aResult = $this->_migrations()->run(function () {
            throw new RuntimeException('cache folder is read-only');
        });

        $this->assertSame('common: 2026110200_broken.sql', $aResult['failed']);
        $this->assertSame('cache folder is read-only', $aResult['refresh_error'], 'the migration before the failure still gets its rebuild');
    }

    /**
     * The rebuild compiles the languages, which loads the compiled file through BxDolLanguages::init(). A command
     * line run (periodic/migration.php) has not made the main BxDolLanguages instance by then: init() makes it, where
     * it used to fail with "Call to a member function getCurrentLangName() on null" after every run.
     */
    public function testRebuildCompilesLanguagesWithoutTheMainLanguagesInstance(): void
    {
        $oBefore = $GLOBALS['bxDolClasses']['BxDolLanguages'] ?? null;
        unset($GLOBALS['bxDolClasses']['BxDolLanguages']);

        try {
            $this->assertTrue(BxDolStudioLanguagesUtils::getInstance()->compileLanguage());
            $this->assertInstanceOf(BxDolLanguages::class, $GLOBALS['bxDolClasses']['BxDolLanguages'] ?? null);
            $this->assertNotSame('', (string)$GLOBALS['sCurrentLanguage']);
            $this->assertNotEmpty($GLOBALS['LANG']);
        }
        finally {
            if ($oBefore !== null)
                $GLOBALS['bxDolClasses']['BxDolLanguages'] = $oBefore;
        }
    }

    /**
     * An update pack runs the rebuild in the process that started the update, with the previous release's
     * BxDolLanguages loaded, whose init() needs the main instance in $GLOBALS and fails with "Call to a member function
     * getCurrentLangName() on null" without it. The rebuild itself makes that instance before compiling.
     */
    public function testRefreshMakesTheMainLanguagesInstance(): void
    {
        $oBefore = $GLOBALS['bxDolClasses']['BxDolLanguages'] ?? null;
        $sRevision = (string)getParam('sys_revision', false);
        unset($GLOBALS['bxDolClasses']['BxDolLanguages']);

        try {
            $this->assertSame('', $this->_migrations()->refresh());
            $this->assertInstanceOf(BxDolLanguages::class, $GLOBALS['bxDolClasses']['BxDolLanguages'] ?? null);
            $this->assertNotSame('', (string)$GLOBALS['sCurrentLanguage']);
        }
        finally {
            if ($oBefore !== null)
                $GLOBALS['bxDolClasses']['BxDolLanguages'] = $oBefore;
            setParam('sys_revision', $sRevision);
        }
    }

    /**
     * The rebuild reloads the params first. In a command line run nothing has asked for the database cache object
     * before that, and the params name its engine: asked for while they were empty, it was the base BxDolCache, which
     * clears nothing, and "clearing the db cache" failed after every run.
     */
    public function testRebuildClearsTheDbCacheWhenParamsAreReloadedFirst(): void
    {
        $oDb = BxDolDb::getInstance();
        $oProperty = new ReflectionProperty(BxDolDb::class, '_oDbCacheObject');
        $oBefore = $oProperty->getValue($oDb);
        $oProperty->setValue($oDb, null);

        try {
            $oDb->cleanMemoryAll();
            $oDb->cacheParams(true, true);

            $oCache = $oDb->getDbCacheObject();
            $this->assertNotSame(BxDolCache::class, get_class($oCache), 'an engine, not the base class');
            $this->assertTrue($oCache->removeAllByPrefix('db_zz_no_such_entry_'));

            $mixedResult = BxDolCacheUtilities::getInstance()->clear('db');
            $this->assertTrue($mixedResult === false || (int)$mixedResult['code'] === 0, 'cleared, or the cache is off');
        }
        finally {
            $oProperty->setValue($oDb, $oBefore);
            $oDb->cacheParams(true, true);
        }
    }

    /**
     * An update pack runs the rebuild with the previous release's BxDolDb loaded, which takes the cache object only
     * after it emptied the params and keeps the base BxDolCache. The rebuild takes the object itself first, so it ends
     * with a real engine and a clean result whatever BxDolDb does.
     */
    public function testRefreshTakesTheDbCacheObjectBeforeReloadingParams(): void
    {
        $oDb = BxDolDb::getInstance();
        $oProperty = new ReflectionProperty(BxDolDb::class, '_oDbCacheObject');
        $oBefore = $oProperty->getValue($oDb);
        $sRevision = (string)getParam('sys_revision', false);
        $oProperty->setValue($oDb, null);

        try {
            $this->assertSame('', $this->_migrations()->refresh());
            $this->assertNotSame(BxDolCache::class, get_class($oDb->getDbCacheObject()), 'an engine, not the base class');
        }
        finally {
            $oProperty->setValue($oDb, $oBefore);
            setParam('sys_revision', $sRevision);
        }
    }

    /**
     * The previous release's BxDolDb keeps the base BxDolCache once it made it with no params loaded, and the rebuild
     * cannot take another object from it. The rebuild replaces that object with the engine the options table names.
     */
    public function testRefreshReplacesTheBaseDbCacheObject(): void
    {
        $oDb = BxDolDb::getInstance();
        $oProperty = new ReflectionProperty(BxDolDb::class, '_oDbCacheObject');
        $oBefore = $oProperty->getValue($oDb);
        $sRevision = (string)getParam('sys_revision', false);
        $oProperty->setValue($oDb, new BxDolCache());

        try {
            $this->assertSame('', $this->_migrations()->refresh());
            $this->assertNotSame(BxDolCache::class, get_class($oDb->getDbCacheObject()), 'an engine, not the base class');
        }
        finally {
            $oProperty->setValue($oDb, $oBefore);
            setParam('sys_revision', $sRevision);
        }
    }

    /**
     * Every shipped migration (migrations/ and the installed modules' folders) runs on this
     * database without an error (on CI a fresh install of the same commit, which already has
     * every change), and a second run changes no table.
     */
    public function testShippedMigrationsRun(): void
    {
        $oShipped = new BxDolMigrations(new BxDolMigrationsQuery(), null, null, null, 'dev');
        $aSources = $oShipped->getSources();
        if (!$oShipped->listMigrations())
            $this->markTestSkipped('no migrations in migrations/ or the installed modules yet');

        $this->_assertSecondRunChangesNothing($aSources);
    }

    /**
     * The check above catches a migration that adds its rows again, whether or not it quotes
     * the table name, and one in PHP.
     */
    public function testSecondRunCheckCatchesDuplicates(): void
    {
        $sData = $this->_table('data');
        $this->_oPdo->exec("CREATE TABLE `$sData` (`v` varchar(32) NOT NULL)");

        foreach ([
            '2026110100_unquoted.sql' => self::SQL_META . "INSERT IGNORE INTO $sData (v) VALUES ('again');",
            '2026110100_php.php' => self::PHP_HEAD . "BxDolDb::getInstance()->query(\"INSERT INTO $sData VALUES ('again')\");",
        ] as $sName => $sContent) {
            array_map('unlink', glob($this->_sDir . '/common/*'));
            $this->_write($sName, $sContent);

            try {
                $this->_assertSecondRunChangesNothing([$this->_source('common')], '99.0.0');
            }
            catch (\PHPUnit\Framework\AssertionFailedError $e) {
                $this->assertStringContainsString($sData, $e->getMessage(), $sName);
                continue;
            }
            $this->fail("$sName: a second run added a row and the check missed it");
        }
    }

    /**
     * @param string|null $sVersion null for the installed system version
     */
    private function _assertSecondRunChangesNothing(array $aSources, ?string $sVersion = null): void
    {
        $sSuffix = bin2hex(random_bytes(4));
        $fRefresh = function () { return ''; };

        $aResult = (new BxDolMigrations(new BxDolMigrationsQuery($this->_ledger('ledger_first_' . $sSuffix)), $aSources, null, $sVersion, 'dev'))->run($fRefresh);
        $this->assertSame('', $aResult['failed'], $aResult['failed'] . ': ' . $aResult['error']);
        $this->assertSame([], $aResult['waiting'], 'migrations that need a newer UNA than this database has');

        $aBefore = $this->_checksums();
        $aResult = (new BxDolMigrations(new BxDolMigrationsQuery($this->_ledger('ledger_second_' . $sSuffix)), $aSources, null, $sVersion, 'dev'))->run($fRefresh);
        $this->assertSame('', $aResult['failed'], 'second run: ' . $aResult['failed'] . ': ' . $aResult['error']);
        $this->assertSame([], $aResult['waiting'], 'second run: migrations that need a newer UNA than this database has');

        $aAfter = $this->_checksums();
        $aChanged = array_keys(array_diff_assoc($aAfter, $aBefore) + array_diff_key($aBefore, $aAfter));
        $this->assertSame([], $aChanged, 'a second run of the migrations changed these tables: ' . implode(', ', $aChanged));
    }

    /**
     * Every table but this test's own ledgers, which a run is expected to change.
     */
    private function _checksums(): array
    {
        $aTables = array_filter($this->_oPdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN), function ($sTable) {
            return !str_starts_with($sTable, 'test_migrations_ledger');
        });

        $aResult = [];
        foreach (array_chunk($aTables, 100) as $aChunk)
            foreach ($this->_oPdo->query('CHECKSUM TABLE `' . implode('`, `', $aChunk) . '`', PDO::FETCH_NUM) as $aRow)
                $aResult[$aRow[0]] = $aRow[1];

        return $aResult;
    }

    /**
     * By default two folders: common, and one of a module `bx_test` in the System language category.
     */
    private function _migrations(?array &$aLog = null, string $sVersion = '99.0.0', string $sLedger = 'ledger', string $sChannel = 'dev', ?array $aSources = null): BxDolMigrations
    {
        $aLog = [];
        return new BxDolMigrations(
            new BxDolMigrationsQuery($this->_ledger($sLedger)),
            $aSources ?? [$this->_source('common'), $this->_source('module')],
            function (string $s) use (&$aLog) {
                $aLog[] = $s;
            },
            $sVersion,
            $sChannel
        );
    }

    /**
     * common; module: `bx_test` in the System language category; module2: `bx_other`.
     */
    private function _source(string $sFolder): array
    {
        switch ($sFolder) {
            case 'common':
                return ['scope' => 'common', 'module' => '', 'dir' => $this->_sDir . '/common', 'lang_category' => ''];
            case 'module2':
                return ['scope' => 'module', 'module' => 'bx_other', 'dir' => $this->_sDir . '/module2', 'lang_category' => ''];
        }
        return ['scope' => 'module', 'module' => 'bx_test', 'dir' => $this->_sDir . '/module', 'lang_category' => 'System'];
    }

    private function _scoped(string $sKind): string
    {
        return self::SQL_META . "-- UNA-Migration-Scope: $sKind\n";
    }

    private function _table(string $sName): string
    {
        $sTable = 'test_migrations_' . $sName . '_' . $this->_sSuffix;
        if (!in_array($sTable, $this->_aTables, true))
            $this->_aTables[] = $sTable;

        return $sTable;
    }

    /**
     * A ledger table of its own, shaped like the one install SQL creates.
     */
    private function _ledger(string $sName): string
    {
        $sTable = $this->_table($sName);
        $this->_oPdo->exec("CREATE TABLE IF NOT EXISTS `$sTable` LIKE `sys_migrations`");

        return $sTable;
    }

    private function _key(string $sName): string
    {
        return $this->_aKeys[] = '_test_migrations_' . $sName . '_' . $this->_sSuffix;
    }

    private function _write(string $sName, string $sContent, string $sFolder = 'common'): void
    {
        file_put_contents($this->_sDir . "/$sFolder/$sName", $sContent);
    }

    private function _rows(string $sTable): array
    {
        $aResult = [];
        foreach ($this->_oPdo->query("SELECT * FROM `$sTable` ORDER BY `v`", PDO::FETCH_NUM) as $aRow)
            $aResult[$aRow[0]] = isset($aRow[1]) ? (int)$aRow[1] : '';

        return $aResult;
    }

    /**
     * @return array<string, string> by language name
     */
    private function _strings(string $sKey): array
    {
        $oStatement = $this->_oPdo->prepare("SELECT `l`.`Name`, `s`.`String`
            FROM `sys_localization_keys` AS `k`
            INNER JOIN `sys_localization_strings` AS `s` ON `s`.`IDKey` = `k`.`ID`
            INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage`
            WHERE `k`.`Key` = ?");
        $oStatement->execute([$sKey]);
        return $oStatement->fetchAll(PDO::FETCH_KEY_PAIR);
    }
}
