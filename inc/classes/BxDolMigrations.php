<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * Database migrations: changes to the database of an installed site, each applied once.
 *
 * Install SQL reaches only new installs. A change that an installed site also needs goes in a
 * migration file, which periodic/migration.php applies once per database and records in the
 * `sys_migrations` ledger. migrations/README.md has the rules for writing one.
 *
 * Folders:
 * - `migrations/` at the root: common migrations, which belong to no module;
 * - `modules/<vendor>/<module>/migrations/`: a module's own. They run while the module is
 *   installed, as its scope allows (see below); installing a module records its migrations
 *   without running them, since its install SQL has them. The system has no such folder: its
 *   migrations are the common ones.
 *
 * File names are `YYYYMMDDNN_short_desc.ext`, NN a serial number for the day (00, 01, ...).
 * The name without extension is the migration id; the YYYYMMDDNN part is unique in its folder.
 * The extension sets the format:
 * - `.sql`: statements, run one by one with an empty sql_mode, like install SQL;
 * - `.php`: code run with UNA loaded; returning false or throwing fails it, and a returned
 *   function is called the same way;
 * - `.xml`: language strings in the update format of module update packs: `string_add`,
 *   `string_upd` and `string_del` inside `<resources name="en" flag="gb" title="English">`.
 *   A `string_upd` with `old="text"` or `old_md5="hash"` changes a string only while it still has
 *   that text, so a site's own wording stays; without them (or with `force="1"`) it always does.
 *
 * Every file declares `UNA-Migration-Min-System-Version: X.Y.Z` in a comment: it does not run,
 * and the run stops, while the installed system is older.
 *
 * A file also declares `UNA-Migration-Scope: install | enable | app`, the install SQL file its
 * change belongs to, and its name starts with that word after the date
 * (`YYYYMMDDNN_<scope>_short_desc.ext`, `.xml` ending in `_<language>`). The scope decides
 * whether it runs, from the state of its module (see _decide()):
 * - `install` (also every `.xml`): whenever the module is installed, enabled or not;
 * - `enable`: while the module is enabled; otherwise it is recorded as `skipped`, since enabling
 *   the module runs its enable.sql, which already has the change;
 * - `app`: while the module is enabled and its `sync_app` is on (the system module's for common
 *   files); otherwise `skipped`, since turning `sync_app` on runs enable-app.sql again.
 * Files up to SCOPE_REQUIRED_AFTER may have no scope: they run only while their module is
 * enabled, and a disabled module's files wait from the first of them on.
 *
 * A baseline also declares `UNA-Migration-Baseline-Covers: <id> <id> ...`, earlier migrations
 * of its folder that were folded into install SQL and deleted. A database that has all of them
 * in the ledger just records the baseline. One that misses some runs the baseline's own
 * statements, code or strings (an `.xml` baseline adds or updates each string to its text),
 * which must bring it to the state the covered migrations would have. It runs where the first
 * migration it covers ran. A release baseline (BASELINE_PATTERN, written by `fold`) runs with
 * the other baselines of its release, where the first migration any of them covers ran. Baselines
 * stay for good: a later one never covers a baseline, or a file that another release's covers.
 *
 * Migrations run in id order across all folders; on the same id common runs first, then
 * modules, each after the modules it depends on and otherwise by name. The first failure
 * stops the run: it is rolled back where the tables allow, recorded as `failed` with its error,
 * and tried again on the next run.
 *
 * A run takes every migration in the site's files, on any update channel: the channel
 * (`sys_upgrade_channel`) only decides which files a site gets. A migration whose
 * Min-System-Version is above the site's version waits, and so do the later files of its
 * folder; other folders go on. The caller decides what waiting means: periodic/migration.php
 * reports it, and an update pack stops before it sets the new version.
 *
 * A run first compares the files of migrations that ran with the checksums in the ledger. A
 * changed or removed file (one no baseline covers) stops it until someone checks the database
 * and accepts the files as they are (accept()).
 */
class BxDolMigrations
{
    /**
     * A release baseline, written by `fold`: `YYYYMMDDNN_<scope>_baseline_<release>[_<category>]_<language>`,
     * the release as in 15_0_0_rc5. Its release groups the baselines of all folders (see
     * listMigrations()).
     */
    public const BASELINE_PATTERN = '/^\d{10}_[a-z]+_baseline_(\d+_\d+_\d+(?:_(?:rc|beta|b|alpha|a)\d+)?)(?:_[a-z0-9_]+)?$/';

    public const ID_PATTERN = '/^(\d{4})(\d{2})(\d{2})\d{2}_[a-z0-9]+(?:_[a-z0-9]+)*$/';
    public const TYPES = ['sql', 'php', 'xml'];
    public const META_MIN_VERSION = 'UNA-Migration-Min-System-Version';
    public const META_COVERS = 'UNA-Migration-Baseline-Covers';
    public const META_SCOPE = 'UNA-Migration-Scope';
    /** `UNA-Migration-InnoDB: <tables and why>`: the file may say ENGINE=InnoDB (see findTableOptions()). */
    public const META_INNODB = 'UNA-Migration-InnoDB';
    /** Storage engines findTableOptions() looks for after ENGINE=, so a column named `engine` is not one. */
    public const TABLE_ENGINES = ['InnoDB', 'MyISAM', 'Aria', 'MEMORY', 'HEAP', 'CSV', 'ARCHIVE', 'BLACKHOLE', 'MERGE', 'MRG_MyISAM', 'FEDERATED', 'FederatedX', 'RocksDB', 'TokuDB', 'ColumnStore', 'S3', 'Spider', 'CONNECT', 'Mroonga', 'SEQUENCE', 'NDB', 'NDBCLUSTER'];
    /**
     * Earlier checksums of migration files changed on master on purpose, by module ('' for common)
     * and id. The change does nothing on a database that ran the old file, so a run takes the file
     * as it is now instead of stopping until accept(). CI lets a PR change a migration only when
     * the checksum of its file on the base branch is listed here.
     *
     * The 15.0.0-RC5 baselines lost the ENGINE, CHARSET and COLLATE that fold copied from
     * SHOW CREATE TABLE: each is a CREATE TABLE IF NOT EXISTS.
     */
    public const REPLACED_CHECKSUMS = [
        '' => [
            '2026121400_install_baseline_15_0_0_rc5' => ['23fb1655fd8449ba6c37aa814d32b601d1225c57a91a0b0ac5a1aa844d2de2d2'],
        ],
        'bx_media' => [
            '2026121400_install_baseline_15_0_0_rc5' => ['a00a68a87fc22d1411a285f762a0552747bb7fdb9e4a071cf276bc2b76223afd'],
        ],
        'bx_notifications' => [
            '2026121400_install_baseline_15_0_0_rc5' => ['cc956bb5c3fd04161481d1bb68861679be2ed06afc21ad57095440ce3fcf8ed7'],
        ],
        'bx_oauth' => [
            '2026121400_install_baseline_15_0_0_rc5' => ['cdaf6b959fdcfcb67c7c5979c4168168652cf2c919aee39dda59ca6cfeb02598'],
        ],
        'bx_podcasts' => [
            '2026121400_install_baseline_15_0_0_rc5' => ['4912f08732eea6fd11cda24b6c1d53882d34efd1f161e9c9b8f6c03ec39089db'],
        ],
        'bx_tasks' => [
            '2026121400_install_baseline_15_0_0_rc5' => ['5da0454b84a348167da6f003a8ad7de1a92ddbb8261169c0b318df6568499647'],
        ],
    ];
    public const KIND_INSTALL = 'install';
    public const KIND_ENABLE = 'enable';
    public const KIND_APP = 'app';
    public const KINDS = [self::KIND_INSTALL, self::KIND_ENABLE, self::KIND_APP];
    /**
     * Runtime compatibility for installed extensions predating the RC5 fold.
     * Source validation requires a scope even when the file has an older date.
     */
    public const SCOPE_REQUIRED_AFTER = '2026120199';
    public const VERSION_PATTERN = '/^\d+\.\d+\.\d+(?:-[A-Za-z]+\d*)?$/';
    public const SCOPE_COMMON = 'common';
    public const SCOPE_MODULE = 'module';
    public const STATUS_APPLIED = 'applied';
    public const STATUS_BASELINE = 'baseline';
    /** Not run, and never will be: its module was disabled, or its sync_app off (see _decide()). */
    public const STATUS_SKIPPED = 'skipped';
    public const STATUS_FAILED = 'failed';
    public const CHANNEL_OPTION = 'sys_upgrade_channel';
    public const CHANNEL_DEV = 'dev';
    public const CHANNELS = ['stable', 'beta', self::CHANNEL_DEV];
    /** Ledger row, never a migration id: migrations ran and caches and languages still need rebuilding. */
    public const REFRESH_PENDING = '~refresh-pending';

    protected const SCOPE_ORDER = [self::SCOPE_COMMON => 0, self::SCOPE_MODULE => 1];
    protected const LANGUAGE_OPERATIONS = ['string_add', 'string_upd', 'string_del'];
    /** A file without a scope of a disabled module: it and its folder's later files wait. */
    protected const DECISION_HOLD = 'hold';
    /** Its Min-System-Version is above the site's version: it and its folder's later files wait. */
    protected const DECISION_WAIT = 'wait';
    /** Table changes belong in install SQL, so an enable or app migration has none. */
    public const TABLE_CHANGE_PATTERN = '/\b(?:(?:ALTER|CREATE|DROP)\s+(?:TEMPORARY\s+)?(?:TABLE|(?:UNIQUE\s+|FULLTEXT\s+)?INDEX)|RENAME\s+TABLE)\b|BxDolMigrationsHelper\s*::\s*(?:addColumn|dropColumn|addIndex|dropIndex)\b/i';

    protected BxDolMigrationsQuery $_oQuery;
    /** @var list<array{scope: string, module: string, dir: string, lang_category: string, enabled?: bool, sync_app?: bool}>|null */
    protected ?array $_aSources;
    /** @var callable */
    protected $_fLog;
    protected ?string $_sSystemVersion;
    /** An update pack's instance (forUpdate()). */
    protected bool $_bUpdatePack = false;
    protected static bool $_bRunningUpdatePack = false;
    protected ?string $_sChannel;

    /**
     * @param array|null $aSources folders to read, see getSources(); null reads the site's
     * @param string|null $sSystemVersion null reads the installed system version
     * @param string|null $sChannel null reads the site's update channel
     */
    public function __construct(BxDolMigrationsQuery $oQuery, ?array $aSources = null, ?callable $fLog = null, ?string $sSystemVersion = null, ?string $sChannel = null)
    {
        $this->_oQuery = $oQuery;
        $this->_aSources = $aSources;
        $this->_fLog = $fLog ?? function (string $s): void {};
        $this->_sSystemVersion = $sSystemVersion;
        $this->_sChannel = $sChannel;
    }

    public static function getInstance(): self
    {
        if (!isset($GLOBALS['bxDolClasses'][__CLASS__])) {
            BxDolDb::getInstance();
            $GLOBALS['bxDolClasses'][__CLASS__] = new self(new BxDolMigrationsQuery());
        }

        return $GLOBALS['bxDolClasses'][__CLASS__];
    }

    /**
     * The site's update channel: dev, beta or stable.
     */
    public function getChannel(): string
    {
        return $this->_sChannel ?? (string)getParam(self::CHANNEL_OPTION);
    }

    /**
     * Folders of migrations: the common one and those of installed modules. `enabled` and
     * `sync_app` are the module's state, which decides what runs (see _decide()); the common
     * folder takes the system module's `sync_app`. A module's `rank` puts it after the modules
     * it depends on; `dependency_error` says why its migrations cannot run.
     *
     * @return list<array{scope: string, module: string, dir: string, lang_category: string, enabled: bool, sync_app: bool, rank?: int, dependency_error?: string}>
     */
    public function getSources(): array
    {
        if ($this->_aSources !== null)
            return $this->_aSources;

        $aModules = $this->_oQuery->getInstalledModules();
        $bSystemSync = true;
        foreach ($aModules as $aModule)
            if ($aModule['name'] === 'system')
                $bSystemSync = (int)$aModule['sync_app'] !== 0;

        $aResult = [[
            'scope' => self::SCOPE_COMMON,
            'module' => '',
            'dir' => BX_DIRECTORY_PATH_ROOT . 'migrations',
            'lang_category' => '',
            'enabled' => true,
            'sync_app' => $bSystemSync,
        ]];

        $aOrder = self::orderModules($aModules);
        foreach ($aModules as $aModule)
            if (($aSource = $this->_getModuleSource($aModule)) !== null)
                $aResult[] = array_merge($aSource, [
                    'enabled' => (int)$aModule['enabled'] !== 0,
                    'sync_app' => (int)$aModule['sync_app'] !== 0,
                    'rank' => $aOrder['rank'][$aModule['name']],
                    'dependency_error' => $aOrder['errors'][$aModule['name']] ?? '',
                ]);

        return $aResult;
    }

    /**
     * Order modules so each comes after the modules it depends on (`sys_modules`.`dependencies`,
     * from `dependencies` in the module's config.php: names or URIs), otherwise by name.
     *
     * @param list<array{name: string, uri: string, dependencies: string, enabled?: int|bool}> $aModules installed modules; `enabled` defaults to on
     * @return array{rank: array<string, int>, errors: array<string, string>} rank by module name; errors for enabled modules whose dependencies are not installed and enabled, and for modules that depend on each other
     */
    public static function orderModules(array $aModules): array
    {
        $aByKey = [];
        $aEnabled = [];
        foreach ($aModules as $aModule) {
            $aByKey[$aModule['name']] = $aModule['name'];
            if (($aModule['uri'] ?? '') !== '' && !isset($aByKey[$aModule['uri']]))
                $aByKey[$aModule['uri']] = $aModule['name'];
            $aEnabled[$aModule['name']] = (int)($aModule['enabled'] ?? 1) !== 0;
        }

        $aErrors = [];
        $aDepends = [];
        foreach ($aModules as $aModule) {
            $sName = $aModule['name'];
            $aDepends[$sName] = [];
            foreach (preg_split('/\s*,\s*/', trim((string)($aModule['dependencies'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) as $sKey) {
                // A disabled module runs only install migrations, which need its dependencies installed.
                if (!isset($aByKey[$sKey]) || ($aEnabled[$sName] && !$aEnabled[$aByKey[$sKey]]))
                    $aErrors[$sName] = "needs the $sKey module, which is not installed and enabled";
                else if ($aByKey[$sKey] !== $sName)
                    $aDepends[$sName][$aByKey[$sKey]] = true;
            }
        }

        $aRank = [];
        $aLeft = $aDepends;
        ksort($aLeft, SORT_STRING);
        while ($aLeft) {
            $sNext = null;
            foreach ($aLeft as $sName => $aNeeds)
                if (!array_diff_key($aNeeds, $aRank)) {
                    $sNext = $sName;
                    break;
                }

            if ($sNext === null) {
                // What is left depends on each other; they go last, by name.
                foreach ($aLeft as $sName => $aNeeds) {
                    $aErrors[$sName] = 'depends on modules that depend on it: ' . implode(', ', array_keys(array_intersect_key($aNeeds, $aLeft)));
                    $aRank[$sName] = count($aRank);
                }
                break;
            }

            $aRank[$sNext] = count($aRank);
            unset($aLeft[$sNext]);
        }

        return ['rank' => $aRank, 'errors' => $aErrors];
    }

    /**
     * The migrations an update pack applies, as an instance of the same runner (it runs on every
     * update channel): the pack is the release a site was given, and its files are on the site
     * by then. With no module: the common folder, for the system update pack. With a module's name: that module's folder, for its update pack. A disabled module's
     * install migrations run and its enable and app ones are skipped, as in any run (see _decide()).
     *
     * @param string $sModule module name (`sys_modules`.`name`), '' for common
     */
    public function forUpdate(string $sModule = '', ?callable $fLog = null): self
    {
        $aSources = [];
        foreach ($this->getSources() as $aSource) {
            if ($sModule === '' ? $aSource['scope'] !== self::SCOPE_MODULE : $aSource['module'] === $sModule) {
                $aSources[] = $aSource;
            }
        }

        $oResult = new self($this->_oQuery, $aSources, $fLog ?? $this->_fLog, $this->_sSystemVersion, $this->_sChannel);
        $oResult->_bUpdatePack = true;
        return $oResult;
    }

    /**
     * Whether the migrations running now are an update pack's (forUpdate()). A migration that
     * sets a version leaves it to the pack, which sets it once all of the pack went through.
     */
    public static function isUpdatePack(): bool
    {
        return self::$_bRunningUpdatePack;
    }

    /**
     * Run a module's pending migrations, whatever the site's update channel, after its update
     * pack copied them (BxDolStudioUpdater). A migration that waits is an error here, so the pack
     * stops before it sets the new version and can be run again later.
     *
     * @param string $sModule module name (`sys_modules`.`name`)
     * @return string '' when nothing failed, otherwise what did
     */
    public function runForModule(string $sModule): string
    {
        $aResult = $this->forUpdate($sModule)->run();

        if ($aResult['problems']) {
            $sError = implode('; ', $aResult['problems']);
        }
        elseif ($aResult['failed'] !== '') {
            $sError = $aResult['failed'] . ': ' . $aResult['error'];
        }
        elseif ($aResult['waiting']) {
            $sError = 'migrations wait: ' . implode(', ', $aResult['waiting']);
        }
        else {
            $sError = $aResult['refresh_error'];
        }

        return $sError;
    }

    /**
     * Set each installed module's version to the version of its files, on a site that follows
     * the code repository (the dev channel), where no update pack sets it: a module's
     * install/config.php, and BX_DOL_VERSION for the system (whose folder is the common one).
     *
     * A version says that the module's update finished, so a module keeps its old one while
     * its folder has a migration that has not run: failed, waiting or held. Call it after
     * run(), as run(..., true) does; a later run sets the rest once their migrations ran.
     *
     * @param callable|null $fVersion function (array $aModule): ?string, the version of a module's
     * files (null leaves the module as it is); null reads the files
     * @return list<string> what changed, as "name: old -> new"
     */
    public function syncVersions(?callable $fVersion = null): array
    {
        $aResult = [];
        $this->_withLock(function () use ($fVersion, &$aResult) {
            $aResult = $this->_syncVersions($fVersion);
        });

        return $aResult;
    }

    /**
     * Every migration of the sources, in the order they run.
     *
     * @return list<array> source fields plus readFile() fields and `label`
     */
    public function listMigrations(): array
    {
        $aResult = [];
        foreach ($this->getSources() as $aSource)
            foreach (self::readFolder($aSource['dir']) as $aFile)
                $aResult[] = array_merge($aSource, $aFile, [
                    'label' => ($aSource['module'] !== '' ? $aSource['module'] : self::SCOPE_COMMON) . ': ' . $aFile['name'],
                ]);

        // A baseline takes the place of the first migration it covers, so whatever other folders'
        // migrations came after that one still runs after the baseline's changes. The baselines
        // of one release take the place of the first migration any of them covers, so they run
        // together: common first, then modules after their dependencies, as
        // migrations of one id do. A module's baseline may need what the common one adds.
        $aRelease = [];
        foreach ($aResult as $a)
            if ($a['covers'] && ($sRelease = self::baselineRelease($a['id'])) !== '')
                $aRelease[$sRelease] = min($aRelease[$sRelease] ?? $a['covers'][0], ...$a['covers']);
        $fPosition = function (array $a) use ($aRelease): string {
            if (!$a['covers'])
                return substr($a['id'], 0, 10);
            $sRelease = self::baselineRelease($a['id']);
            return substr($sRelease !== '' ? $aRelease[$sRelease] : min($a['covers']), 0, 10);
        };
        usort($aResult, function ($a, $b) use ($fPosition) {
            return [$fPosition($a), self::SCOPE_ORDER[$a['scope']], $a['rank'] ?? 0, $a['module'], $a['id']]
                <=> [$fPosition($b), self::SCOPE_ORDER[$b['scope']], $b['rank'] ?? 0, $b['module'], $b['id']];
        });

        return $aResult;
    }

    /**
     * Run every migration the ledger lacks, in order, and stop at the first failure.
     *
     * Nothing runs while a migration that ran has a changed or removed file (`problems`, see
     * accept()). A migration that needs a newer UNA waits (`waiting`), and so do the later
     * files of its folder.
     *
     * $fRefresh rebuilds what the migrations made stale and returns what failed, or ''; null
     * means refresh(). It runs while the refresh flag is set, also after a failure (the
     * migrations before it did run), and under the same lock as the migrations, so one run
     * cannot clear the flag that another run set after its own migrations.
     *
     * With $bSyncVersions (the dev channel), a run that had no failure and no problem then sets
     * module versions from the files (see syncVersions()), before that refresh. A run that
     * failed leaves every version as it was, so the version still shows what did not finish.
     *
     * @param callable|null $fVersion for syncVersions(); null reads the files
     * @return array{applied: list<string>, baseline: list<string>, skipped: list<string>, waiting: list<string>, failed: string, error: string, problems: list<string>, versions: list<string>, refreshed: bool, refresh_error: string}
     */
    public function run(?callable $fRefresh = null, bool $bSyncVersions = false, ?callable $fVersion = null): array
    {
        $aResult = ['applied' => [], 'baseline' => [], 'skipped' => [], 'waiting' => [], 'failed' => '', 'error' => '', 'problems' => [], 'versions' => [], 'refreshed' => false, 'refresh_error' => ''];
        $fRefresh = $fRefresh ?? [$this, 'refresh'];

        $this->_withLock(function () use ($fRefresh, $bSyncVersions, $fVersion, &$aResult) {
            self::$_bRunningUpdatePack = $this->_bUpdatePack;
            try {
                $this->_runLocked($fRefresh, $bSyncVersions, $fVersion, $aResult);
            }
            finally {
                self::$_bRunningUpdatePack = false;
            }
        });

        return $aResult;
    }

    /**
     * run() under its lock.
     */
    protected function _runLocked(callable $fRefresh, bool $bSyncVersions, ?callable $fVersion, array &$aResult): void
    {
        $aMigrations = $this->listMigrations();
        $this->_takeReplacedFiles($aMigrations);
        foreach ($this->_checkFiles($aMigrations) as $aProblem)
            $aResult['problems'][] = $aProblem['message'];
        if (!$aResult['problems'])
            $this->_runMigrations($aMigrations, $aResult);
        if ($bSyncVersions && !$aResult['problems'] && $aResult['failed'] === '') {
            $aResult['versions'] = $this->_syncVersions($fVersion);
        }
        if (!$this->isRefreshPending())
            return;

        try {
            $aResult['refresh_error'] = (string)$fRefresh();
        }
        catch (Throwable $e) {
            $aResult['refresh_error'] = $e->getMessage();
        }
        if ($aResult['refresh_error'] === '') {
            $this->_oQuery->forget('', self::REFRESH_PENDING);
            $aResult['refreshed'] = true;
        }
    }

    /**
     * What a run would do, without running anything.
     *
     * @return array{channel: string, version: string, recorded: int, pending: list<string>, waiting: list<string>, failures: list<string>, problems: list<string>}
     */
    public function status(): array
    {
        $aMigrations = $this->listMigrations();
        $aDone = $this->getRecorded();

        $sVersion = $this->_getSystemVersion();
        $aResult = [
            'channel' => $this->getChannel(),
            'version' => $sVersion,
            'recorded' => array_sum(array_map('count', $aDone)),
            'pending' => [],
            'waiting' => [],
            'failures' => [],
            'problems' => array_column($this->_checkFiles($aMigrations), 'message'),
        ];
        $aFailures = $this->getFailures();
        $aHeld = [];
        foreach ($aMigrations as $aMigration) {
            if (isset($aDone[$aMigration['module']][$aMigration['id']]))
                continue;
            $sDecision = $this->_hold($aMigration, $sVersion, $aHeld);
            if ($sDecision === self::DECISION_HOLD) {
                continue;
            }
            if ($sDecision === self::DECISION_WAIT) {
                $aResult['waiting'][] = $aMigration['label'] . ': ' . $this->_waitReason($aMigration, $sVersion);
                continue;
            }

            $aResult['pending'][] = $aMigration['label'];
            // Only for files still waiting: a failed file that was removed has nothing to fix.
            if (($aFailure = $aFailures[$aMigration['module']][$aMigration['id']] ?? null) !== null)
                $aResult['failures'][] = ($aMigration['module'] !== '' ? $aMigration['module'] : self::SCOPE_COMMON) . ": {$aMigration['id']} failed " . date('Y-m-d H:i:s', $aFailure['attempted']) . ': ' . $aFailure['error'];
        }

        return $aResult;
    }

    /**
     * Take the files of migrations that ran as they are now, after someone checked that the
     * database is right: a changed file's new checksum, or none for a removed file. A run
     * stops until then (see run()).
     *
     * @return list<string> what was accepted
     */
    public function accept(): array
    {
        $aResult = [];

        $this->_withLock(function () use (&$aResult) {
            foreach ($this->_checkFiles($this->listMigrations()) as $aProblem) {
                $this->_oQuery->setChecksum($aProblem['module'], $aProblem['id'], $aProblem['checksum']);
                $aResult[] = $aProblem['message'];
            }
        });

        return $aResult;
    }

    /**
     * Record every migration as done without running it: for a database the installer has just
     * created from this same code, whose install SQL already has every change.
     *
     * @return int number of migrations recorded
     */
    public function baseline(): int
    {
        $iCount = 0;

        $this->_withLock(function () use (&$iCount) {
            $iCount = $this->_recordBaseline($this->listMigrations());
        });

        return $iCount;
    }

    /**
     * Record a module's migrations without running them, when the module is installed: its
     * install SQL has them. Does nothing on a site without the ledger table.
     *
     * @param string $sPath the module's path, as in `sys_modules`: `vendor/module/`
     * @return int number of migrations recorded
     */
    public function baselineModule(string $sPath): int
    {
        return $this->_oQuery->withExceptions(function () use ($sPath) {
            if (!$this->_oQuery->isLedger())
                return 0;

            $aModule = $this->_oQuery->getModuleByPath($sPath);
            if ($aModule === null || ($aSource = $this->_getModuleSource($aModule)) === null)
                return 0;

            $aMigrations = [];
            foreach (self::readFolder($aSource['dir']) as $aFile)
                $aMigrations[] = array_merge($aSource, $aFile);

            return $this->_recordBaseline($aMigrations);
        });
    }

    /**
     * Migrations that are done: applied, recorded as a baseline, or skipped.
     *
     * @return array<string, array<string, array{checksum: string, status: string, applied: int, attempted: int, error: string}>> by module ('' for common), then by id
     */
    public function getRecorded(): array
    {
        return $this->_getRows(function (array $aRow) {
            return in_array($aRow['status'], [self::STATUS_APPLIED, self::STATUS_BASELINE, self::STATUS_SKIPPED], true);
        });
    }

    /**
     * Migrations whose last run failed, with the error.
     *
     * @return array<string, array<string, array{checksum: string, status: string, applied: int, attempted: int, error: string}>> by module ('' for common), then by id
     */
    public function getFailures(): array
    {
        return $this->_getRows(function (array $aRow) {
            return $aRow['status'] === self::STATUS_FAILED;
        });
    }

    /**
     * Whether migrations ran and the rebuild after them (languages, caches) has not succeeded
     * yet. The flag is set before the first migration of a run, so a run that dies or fails to
     * rebuild leaves it for the next run.
     */
    public function isRefreshPending(): bool
    {
        return $this->_oQuery->withExceptions(function () {
            return $this->_oQuery->isLedger() && $this->_oQuery->isRecorded('', self::REFRESH_PENDING);
        });
    }

    /**
     * Migrations change rows that UNA caches: options, pages, menus, language strings.
     *
     * @return string what failed, or '' on success
     */
    public function refresh(): string
    {
        $oDb = BxDolDb::getInstance();
        $oDb->cleanMemoryAll();

        /**
         * Take the db cache object while the params (and the engine among them) are still loaded. An update pack runs
         * this in the process that started the update, which has the previous release's BxDolDb loaded: its
         * cacheParams(true) empties the params before asking for the cache object, so it kept the base BxDolCache
         * (clears nothing) and "clearing the db cache" failed.
         */
        $oDb->getDbCacheObject();
        $this->_fixDbCacheObject($oDb);
        $oDb->cacheParams(true, true);

        /**
         * Make the main languages instance first. An update pack runs this in the process that started the update,
         * which has the previous release's BxDolLanguages loaded, and its init() (called at the end of
         * compileLanguage()) reads that instance from $GLOBALS: with none made, as in cron, it fails with
         * "Call to a member function getCurrentLangName() on null". Its getInstance() sets the global before init().
         */
        BxDolLanguages::getInstance();

        if (!BxDolStudioLanguagesUtils::getInstance()->compileLanguage())
            return 'compiling languages';

        $iRevision = (int)getParam('sys_revision', false);
        $oCache = BxDolCacheUtilities::getInstance();
        foreach (['db', 'content', 'template', 'css', 'js'] as $sCache) {
            // false: that cache is off, so there is nothing to clear.
            $mixedResult = $oCache->clear($sCache);
            if (is_array($mixedResult) && (int)$mixedResult['code'] !== 0)
                return "clearing the $sCache cache" . ($sCache === 'db' ? ' (' . get_class($oDb->getDbCacheObject()) . ')' : '');
        }

        // clear() bumps it only when the CSS or JS cache is on.
        if ((int)getParam('sys_revision', false) === $iRevision)
            setParam('sys_revision', $iRevision + 1);

        return '';
    }

    /**
     * The db cache object is made once per process, from the params. A process that started the update (the previous
     * release's code) may have made it while the params were not loaded: it is the base BxDolCache then, which
     * clears nothing, and the object stays. Replace it with the engine the options table names.
     */
    protected function _fixDbCacheObject(BxDolDb $oDb): void
    {
        if (get_class($oDb->getDbCacheObject()) !== 'BxDolCache')
            return;

        $sEngine = preg_replace('/[^A-Za-z0-9]/', '', $this->_oQuery->getDbCacheEngine());
        $oCache = $sEngine !== '' ? bx_instance('BxDolCache' . $sEngine) : null;
        if (!$oCache || get_class($oCache) === 'BxDolCache' || !$oCache->isAvailable())
            $oCache = bx_instance('BxDolCacheFile');

        (new ReflectionProperty(BxDolDb::class, '_oDbCacheObject'))->setValue($oDb, $oCache);
    }

    /**
     * The release of a release baseline (BASELINE_PATTERN), as in 15_0_0_rc5; '' for any other id.
     */
    public static function baselineRelease(string $sId): string
    {
        return preg_match(self::BASELINE_PATTERN, $sId, $aMatch) ? $aMatch[1] : '';
    }

    /**
     * Migration files of a folder, keyed by id. Dot files and `*.md` are not migrations.
     *
     * @return array<string, array> readFile() fields
     * @throws UnexpectedValueException naming the file, for a file that is not a valid migration
     */
    public static function readFolder(string $sDir): array
    {
        if (!is_dir($sDir))
            return [];

        $aNames = array_filter(scandir($sDir), function ($s) {
            return $s[0] !== '.' && !preg_match('/\.md$/i', $s);
        });
        sort($aNames, SORT_STRING);

        $aResult = [];
        $aSerials = [];
        foreach ($aNames as $sName) {
            $aFile = self::readFile($sDir . '/' . $sName);

            $sSerial = substr($aFile['id'], 0, 10);
            if (isset($aSerials[$sSerial]))
                throw new UnexpectedValueException("$sName: {$aSerials[$sSerial]} has the same YYYYMMDDNN; give one of them the next NN");
            $aSerials[$sSerial] = $sName;

            $aResult[$aFile['id']] = $aFile;
        }

        self::_checkCovers($aResult);

        return $aResult;
    }

    /**
     * Files of a folder that a baseline of the same folder covers, which readFolder() refuses. An
     * update pack deletes them (BxDolStudioUpdater): a site installed from a release package can
     * have migrations the previous pack never brought, so the pack cannot list them all. A file
     * with covers of its own, or one not earlier than the baseline, is never in the list.
     *
     * @return list<string> file names
     */
    public static function coveredFiles(string $sDir): array
    {
        if (!is_dir($sDir))
            return [];

        $aNames = [];
        $aCoveredBy = [];
        foreach (scandir($sDir) as $sName) {
            if (!in_array(strtolower(pathinfo($sName, PATHINFO_EXTENSION)), self::TYPES, true) || !is_file($sDir . '/' . $sName))
                continue;

            $sId = pathinfo($sName, PATHINFO_FILENAME);
            if (($sCovers = self::parseMeta((string)file_get_contents($sDir . '/' . $sName), self::META_COVERS)) === null) {
                $aNames[$sId] = $sName;
                continue;
            }

            foreach (preg_split('/[\s,]+/', $sCovers, -1, PREG_SPLIT_NO_EMPTY) as $sCovered)
                if (strcmp($sCovered, $sId) < 0)
                    $aCoveredBy[$sCovered] = $sId;
        }

        $aResult = array_values(array_intersect_key($aNames, $aCoveredBy));
        sort($aResult, SORT_STRING);
        return $aResult;
    }

    /**
     * The rules for what the baselines of a folder cover (see the class docblock).
     *
     * @param array<string, array> $aFiles readFile() fields by id
     * @throws UnexpectedValueException naming the baseline
     */
    protected static function _checkCovers(array $aFiles): void
    {
        // Baselines of one release may share what they cover (an old file without a scope may
        // have changed install, enable and app SQL); baselines of different releases may not.
        $aCoveredBy = [];
        foreach ($aFiles as $aFile) {
            foreach ($aFile['covers'] as $sCovered) {
                if (($sError = self::_coverError($aFile, $sCovered, $aFiles, $aCoveredBy[$sCovered] ?? null)) !== '')
                    throw new UnexpectedValueException("{$aFile['name']}: covers $sCovered, $sError");
                $aCoveredBy[$sCovered] = $aFile['id'];
            }
        }
    }

    /**
     * What is wrong with a baseline covering $sCovered, or ''.
     *
     * @param string|null $sOther the baseline that covers it already
     */
    protected static function _coverError(array $aFile, string $sCovered, array $aFiles, ?string $sOther): string
    {
        $sRelease = self::baselineRelease($aFile['id']);
        $aRules = [
            'which is not earlier than the baseline' => strcmp($sCovered, $aFile['id']) >= 0,
            'which is still in the folder; a fold deletes what it covers' => isset($aFiles[$sCovered]),
            'a baseline; baselines stay for good' => self::baselineRelease($sCovered) !== '',
            "which $sOther covers too" => $sOther !== null && ($sRelease === '' || self::baselineRelease($sOther) !== $sRelease),
        ];
        return (string)array_search(true, $aRules, true);
    }

    /**
     * Read and check one migration file.
     *
     * @return array{name: string, id: string, path: string, type: string, checksum: string, min_version: string, covers: list<string>, kind: string}
     * @throws UnexpectedValueException naming the file
     */
    public static function readFile(string $sPath): array
    {
        $sName = basename($sPath);
        if (!is_file($sPath))
            throw new UnexpectedValueException("$sName: not a file");

        $sType = strtolower(pathinfo($sName, PATHINFO_EXTENSION));
        $sId = pathinfo($sName, PATHINFO_FILENAME);
        if (!in_array($sType, self::TYPES, true))
            throw new UnexpectedValueException("$sName: unknown migration type; use .sql, .php or .xml");
        if (!preg_match(self::ID_PATTERN, $sId, $aMatch) || !checkdate((int)$aMatch[2], (int)$aMatch[3], (int)$aMatch[1]) || $sName !== $sId . '.' . $sType)
            throw new UnexpectedValueException("$sName: migration file names are YYYYMMDDNN_short_desc.$sType, lowercase, words joined by _");

        $sContent = (string)file_get_contents($sPath);

        $sVersion = self::parseMeta($sContent, self::META_MIN_VERSION);
        if ($sVersion === null)
            throw new UnexpectedValueException("$sName: no " . self::META_MIN_VERSION . ' line');
        if (!preg_match(self::VERSION_PATTERN, $sVersion))
            throw new UnexpectedValueException("$sName: " . self::META_MIN_VERSION . " is '$sVersion', not a version like 15.0.0");

        $aCovers = [];
        if (($sCovers = self::parseMeta($sContent, self::META_COVERS)) !== null) {
            $aCovers = preg_split('/[\s,]+/', $sCovers, -1, PREG_SPLIT_NO_EMPTY);
            if (!$aCovers)
                throw new UnexpectedValueException("$sName: " . self::META_COVERS . ' lists no migrations');
            foreach ($aCovers as $sCovered)
                if (!preg_match(self::ID_PATTERN, $sCovered))
                    throw new UnexpectedValueException("$sName: covers '$sCovered', which is not a migration id (a file name without extension)");
        }

        if ($sType === 'sql' && !mb_check_encoding($sContent, 'UTF-8'))
            throw new UnexpectedValueException("$sName: not valid UTF-8");

        if ($sType === 'php' && !preg_match('/^<\?php\s+defined\(\s*[\'"]BX_DOL[\'"]\s*\)\s+or\s+die\b/', $sContent))
            throw new UnexpectedValueException("$sName: a PHP migration starts with <?php defined('BX_DOL') or die('hack attempt');");

        $sLanguage = '';
        if ($sType === 'xml') {
            try {
                $sLanguage = self::readLanguageFile($sContent)['name'];
            }
            catch (UnexpectedValueException $e) {
                throw new UnexpectedValueException("$sName: " . $e->getMessage(), 0, $e);
            }
        }

        $sKind = self::_readKind($sName, $sId, $sType, $sContent, $sLanguage);

        if ($sType !== 'xml' && ($aOptions = self::findTableOptions($sContent))) {
            if (self::parseMeta($sContent, self::META_INNODB) !== null)
                $aOptions = array_values(array_diff($aOptions, ['ENGINE=InnoDB']));
            if ($aOptions)
                throw new UnexpectedValueException("$sName: " . implode(', ', array_unique($aOptions)) . ': the site decides the engine and the collation (BX_DATABASE_ENGINE, BX_DATABASE_COLLATE), so leave them out; a column may have a *_bin collation, and ENGINE=InnoDB needs a ' . self::META_INNODB . ' line (see migrations/README.md)');
        }

        return [
            'name' => $sName,
            'id' => $sId,
            'path' => $sPath,
            'type' => $sType,
            'checksum' => hash('sha256', $sContent),
            'min_version' => $sVersion,
            'covers' => $aCovers,
            'kind' => $sKind,
        ];
    }

    /**
     * Read and check the scope (UNA-Migration-Scope) against the name and the content.
     *
     * @return string one of KINDS, or '' for a file up to SCOPE_REQUIRED_AFTER without one
     * @throws UnexpectedValueException naming the file
     */
    protected static function _readKind(string $sName, string $sId, string $sType, string $sContent, string $sLanguage): string
    {
        $sKind = self::parseMeta($sContent, self::META_SCOPE);
        if ($sKind === null) {
            if (strcmp(substr($sId, 0, 10), self::SCOPE_REQUIRED_AFTER) > 0)
                throw new UnexpectedValueException("$sName: no " . self::META_SCOPE . ' line; use ' . implode(', ', self::KINDS));
            return '';
        }

        if (!in_array($sKind, self::KINDS, true))
            throw new UnexpectedValueException("$sName: " . self::META_SCOPE . " is '$sKind', not one of " . implode(', ', self::KINDS));
        if (!preg_match('/^\d{10}_' . $sKind . '_/', $sId))
            throw new UnexpectedValueException("$sName: a migration with " . self::META_SCOPE . ": $sKind is named YYYYMMDDNN_{$sKind}_short_desc.$sType");
        if ($sType === 'xml') {
            if ($sKind !== self::KIND_INSTALL)
                throw new UnexpectedValueException("$sName: language strings are " . self::KIND_INSTALL . ', whether the module is enabled or not');
            if (!str_ends_with($sId, '_' . $sLanguage))
                throw new UnexpectedValueException("$sName: the name ends with _$sLanguage, the language of its strings");
        }
        else if ($sKind !== self::KIND_INSTALL && preg_match(self::TABLE_CHANGE_PATTERN, $sType === 'sql' ? self::_withoutStrings(implode("\n", self::splitSql($sContent))) : $sContent))
            throw new UnexpectedValueException("$sName: an $sKind migration changes no tables; table changes are " . self::KIND_INSTALL);

        return $sKind;
    }

    /**
     * What the SQL fixes that the site's connection decides: an engine (`ENGINE=InnoDB`), a
     * charset (`DEFAULT CHARSET=utf8mb4`, `CHARACTER SET utf8mb4`) or a collation
     * (`COLLATE=utf8mb4_unicode_ci`). A column's `CHARACTER SET x COLLATE x_bin` and a `COLLATE
     * x_bin` are not listed: a binary comparison means the same on every site. An engine is only
     * one of TABLE_ENGINES, so `engine` = 'ag' of sys_objects_grid is not one, and a charset is not
     * followed by `-`, so the charset=UTF-8 of HTML in an option is not one either.
     *
     * @return list<string> each as found, the engine as `ENGINE=` and its name in the case of TABLE_ENGINES
     */
    public static function findTableOptions(string $sSql): array
    {
        $sQuote = '[\'"`]?';
        $sName = $sQuote . '(\w+)(?![\w-])' . $sQuote;
        $aResult = [];

        preg_match_all('/\bENGINE\s*=\s*' . $sQuote . '(' . implode('|', self::TABLE_ENGINES) . ')(?![\w-])/i', $sSql, $aMatches);
        foreach ($aMatches[1] as $sEngine)
            foreach (self::TABLE_ENGINES as $sKnown)
                if (strcasecmp($sKnown, $sEngine) === 0)
                    $aResult[] = 'ENGINE=' . $sKnown;

        preg_match_all('/\b(DEFAULT\s+)?(?:CHARSET|CHARACTER\s+SET)(\s*=\s*|\s+)' . $sName . '(\s+COLLATE\s+' . $sQuote . '\w+_bin(?![\w-]))?/i', $sSql, $aMatches, PREG_SET_ORDER);
        foreach ($aMatches as $m)
            if ($m[1] !== '' || strpos($m[2], '=') !== false || empty($m[4]))
                $aResult[] = preg_replace('/\s+/', ' ', $m[0]);

        preg_match_all('/\b(DEFAULT\s+)?COLLATE(\s*=\s*|\s+)' . $sName . '/i', $sSql, $aMatches, PREG_SET_ORDER);
        foreach ($aMatches as $m)
            if ($m[1] !== '' || strpos($m[2], '=') !== false || !preg_match('/_bin$/i', $m[3]))
                $aResult[] = preg_replace('/\s+/', ' ', $m[0]);

        return $aResult;
    }

    /**
     * The value on the first `Key: value` line, in any comment style, or null.
     */
    public static function parseMeta(string $sContent, string $sKey): ?string
    {
        if (!preg_match('/' . preg_quote($sKey, '/') . ':[ \t]*([^\r\n]*?)[ \t]*(?:\*\/|-->)?[ \t]*\r?$/m', $sContent, $aMatch))
            return null;

        return $aMatch[1];
    }

    /**
     * Check a language migration and read its changes.
     *
     * `old` has the keys of `upd` that change a string only while it still has one of the texts
     * the file names (`old="text"`, `old_md5="hash hash"`, the hashes of texts), as the md5 of
     * each text. A key of `upd` that `old` has not is changed whatever the string is now (also
     * with `force="1"`, which says it was meant).
     *
     * @return array{name: string, category: string, add: array<string, string>, upd: array<string, string>, old: array<string, list<string>>, del: list<string>}
     * @throws UnexpectedValueException
     */
    public static function readLanguageFile(string $sXml): array
    {
        $bErrors = libxml_use_internal_errors(true);
        libxml_clear_errors();
        $oXml = simplexml_load_string($sXml, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
        $aErrors = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($bErrors);

        if ($oXml === false) {
            $oError = $aErrors[0] ?? null;
            throw new UnexpectedValueException('not valid XML' . ($oError ? ' (line ' . $oError->line . ': ' . trim($oError->message) . ')' : ''));
        }
        if ($oXml->getName() !== 'resources')
            throw new UnexpectedValueException('the root element is <resources>');
        foreach (['name', 'flag', 'title'] as $sAttribute)
            if (trim((string)$oXml[$sAttribute]) === '')
                throw new UnexpectedValueException("<resources> has no $sAttribute attribute");

        $aResult = ['name' => (string)$oXml['name'], 'category' => (string)$oXml['category'], 'add' => [], 'upd' => [], 'old' => [], 'del' => []];
        foreach ($oXml->children() as $oString) {
            $sOperation = $oString->getName();
            if (!in_array($sOperation, self::LANGUAGE_OPERATIONS, true))
                throw new UnexpectedValueException("<$sOperation> is not one of <" . implode('>, <', self::LANGUAGE_OPERATIONS) . '>');

            $sKey = (string)$oString['name'];
            // Old keys may have spaces inside (`_Member Login`), but not at the ends.
            if (!preg_match('/^\S(?:.*\S)?$/s', $sKey) || preg_match('/[\x00-\x1f]/', $sKey))
                throw new UnexpectedValueException("<$sOperation> has no name attribute, or it has spaces at its ends or line breaks in it");

            $aOld = self::_readStringGuard($oString, $sOperation, $sKey);

            if ($sOperation === 'string_del')
                $aResult['del'][] = $sKey;
            else
                $aResult[$sOperation === 'string_add' ? 'add' : 'upd'][$sKey] = (string)$oString;

            if ($sOperation === 'string_upd' && $aOld)
                $aResult['old'][$sKey] = $aOld;
            else if ($sOperation !== 'string_del')
                unset($aResult['old'][$sKey]);
        }

        return $aResult;
    }

    /**
     * The `old`, `old_md5` and `force` attributes of a string, which only `string_upd` takes.
     *
     * @return list<string> md5 of the texts the string may have for the change to apply; empty
     *         where it applies whatever the string is
     * @throws UnexpectedValueException
     */
    protected static function _readStringGuard(SimpleXMLElement $oString, string $sOperation, string $sKey): array
    {
        $aAttributes = array_filter(['old', 'old_md5', 'force'], function (string $s) use ($oString): bool {
            return isset($oString[$s]);
        });
        if (!$aAttributes)
            return [];
        if ($sOperation !== 'string_upd')
            throw new UnexpectedValueException("<$sOperation name=\"$sKey\"> takes no " . reset($aAttributes) . ' attribute, only <string_upd> does');

        if (isset($oString['force'])) {
            if ((string)$oString['force'] !== '1')
                throw new UnexpectedValueException("<string_upd name=\"$sKey\"> has force=\"" . (string)$oString['force'] . '", it is force="1"');
            if (count($aAttributes) > 1)
                throw new UnexpectedValueException("<string_upd name=\"$sKey\"> is force=\"1\", it cannot also name the old text");
            return [];
        }

        $aResult = [];
        if (isset($oString['old']))
            $aResult[] = md5((string)$oString['old']);
        if (isset($oString['old_md5'])) {
            $aHashes = preg_split('/\s+/', trim((string)$oString['old_md5']), -1, PREG_SPLIT_NO_EMPTY);
            if (!$aHashes)
                throw new UnexpectedValueException("<string_upd name=\"$sKey\"> has an empty old_md5");
            foreach ($aHashes as $sHash) {
                if (!preg_match('/^[0-9a-f]{32}$/', $sHash))
                    throw new UnexpectedValueException("<string_upd name=\"$sKey\"> has old_md5 \"$sHash\", which is not 32 lowercase hex digits");
                $aResult[] = $sHash;
            }
        }

        return array_values(array_unique($aResult));
    }

    /**
     * Check every migration folder of a source tree without a database, for CI.
     *
     * @return list<string> problems, each naming its folder and file
     */
    public static function validateTree(string $sRoot): array
    {
        $sRoot = rtrim($sRoot, '/');
        $aDirs = array_merge(
            [$sRoot . '/migrations'],
            glob($sRoot . '/modules/*/*/migrations', GLOB_ONLYDIR) ?: []
        );

        $aResult = [];
        foreach ($aDirs as $sDir) {
            $sRelative = preg_replace('~^' . preg_quote($sRoot . '/', '~') . '~', '', $sDir);
            try {
                foreach (self::readFolder($sDir) as $aFile) {
                    if ($aFile['kind'] !== '') {
                        continue;
                    }
                    $aResult[] = $sRelative . '/' . $aFile['name'] . ': no ' . self::META_SCOPE . ' line; use ' . implode(', ', self::KINDS);
                }
            }
            catch (UnexpectedValueException $e) {
                $aResult[] = $sRelative . '/' . $e->getMessage();
            }
        }

        return $aResult;
    }

    /**
     * Split SQL into statements. Comments are dropped, except MySQL's executable `/*! ... *\/`.
     * Unlike BxDolDb::executeSQL, line breaks inside a statement are kept, so a line may end
     * or begin with a keyword. Walks characters, not bytes, so text in any language is kept
     * whole.
     *
     * @return list<string>
     * @throws UnexpectedValueException for SQL that is not valid UTF-8
     */
    public static function splitSql(string $sSql): array
    {
        $aChars = preg_split('//u', $sSql, -1, PREG_SPLIT_NO_EMPTY);
        if ($aChars === false)
            throw new UnexpectedValueException('not valid UTF-8');

        $aResult = [];
        $aDelimiter = [';'];
        $sCurrent = '';
        $sQuote = '';
        $iLen = count($aChars);
        // Index of the next line break at or after $i, or $iLen.
        $fLineEnd = function (int $i) use ($aChars, $iLen): int {
            while ($i < $iLen && $aChars[$i] !== "\n")
                $i++;
            return $i;
        };

        for ($i = 0; $i < $iLen; $i++) {
            $c = $aChars[$i];

            if ($sQuote !== '') {
                $sCurrent .= $c;
                if ($c === '\\' && $sQuote !== '`' && $i + 1 < $iLen)
                    $sCurrent .= $aChars[++$i];
                else if ($c === $sQuote)
                    $sQuote = '';
                continue;
            }

            if (($i === 0 || $aChars[$i - 1] === "\n") && trim($sCurrent) === '') {
                $iEnd = $fLineEnd($i);
                if (preg_match('/^[ \t]*DELIMITER[ \t]+(\S+)/i', implode('', array_slice($aChars, $i, $iEnd - $i)), $aMatch)) {
                    $aDelimiter = preg_split('//u', $aMatch[1], -1, PREG_SPLIT_NO_EMPTY);
                    $i = $iEnd;
                    continue;
                }
            }

            $sNext = $aChars[$i + 1] ?? '';
            if ($c === '#' || ($c === '-' && $sNext === '-' && ($i + 2 >= $iLen || ctype_space($aChars[$i + 2])))) {
                $i = $fLineEnd($i) - 1;
                continue;
            }
            if ($c === '/' && $sNext === '*') {
                $iEnd = $i + 2;
                while ($iEnd < $iLen && !($aChars[$iEnd] === '*' && ($aChars[$iEnd + 1] ?? '') === '/'))
                    $iEnd++;
                $iEnd = min($iEnd + 2, $iLen);
                // A space keeps `SELECT/**/1` two tokens.
                $sCurrent .= ($aChars[$i + 2] ?? '') === '!' ? implode('', array_slice($aChars, $i, $iEnd - $i)) : ' ';
                $i = $iEnd - 1;
                continue;
            }

            if (array_slice($aChars, $i, count($aDelimiter)) === $aDelimiter) {
                if (($sStatement = trim($sCurrent)) !== '')
                    $aResult[] = $sStatement;
                $sCurrent = '';
                $i += count($aDelimiter) - 1;
                continue;
            }

            if ($c === '\'' || $c === '"' || $c === '`')
                $sQuote = $c;
            $sCurrent .= $c;
        }

        if (($sStatement = trim($sCurrent)) !== '')
            $aResult[] = $sStatement;

        return $aResult;
    }

    protected function _runMigrations(array $aMigrations, array &$aResult): void
    {
        $aDone = $this->getRecorded();
        $sVersion = $this->_getSystemVersion();
        $bFlagged = false;
        $aHeld = [];

        foreach ($aMigrations as $aMigration) {
            $sModule = $aMigration['module'];
            $sId = $aMigration['id'];
            $sLabel = $aMigration['label'];

            if (isset($aDone[$sModule][$sId]))
                continue;

            switch ($this->_hold($aMigration, $sVersion, $aHeld)) {
                case self::DECISION_HOLD:
                    continue 2;
                case self::DECISION_WAIT:
                    $aResult['waiting'][] = $sLabel;
                    ($this->_fLog)("$sLabel waits: " . $this->_waitReason($aMigration, $sVersion));
                    continue 2;
                case self::STATUS_SKIPPED:
                    $this->_record($aMigration, self::STATUS_SKIPPED);
                    $aDone[$sModule][$sId] = ['checksum' => $aMigration['checksum'], 'status' => self::STATUS_SKIPPED];
                    $aResult['skipped'][] = $sLabel;
                    ($this->_fLog)("$sLabel skipped: " . ($aMigration['enabled'] ?? true ? 'sync_app is off' : 'the module is disabled'));
                    continue 2;
                default:
                    // Runs: the checks below.
                    break;
            }

            if (($aMigration['dependency_error'] ?? '') !== '') {
                $this->_fail($aMigration, "the $sModule module " . $aMigration['dependency_error'], $aResult);
                return;
            }

            $aMissing = array_values(array_filter($aMigration['covers'], function ($s) use ($aDone, $sModule) {
                return !isset($aDone[$sModule][$s]);
            }));
            if ($aMigration['covers'] && !$aMissing) {
                $this->_record($aMigration, self::STATUS_BASELINE);
                $aDone[$sModule][$sId] = ['checksum' => $aMigration['checksum'], 'status' => self::STATUS_BASELINE];
                $aResult['baseline'][] = $sLabel;
                ($this->_fLog)("$sLabel recorded: this database ran everything it covers");
                continue;
            }

            if (!$bFlagged) {
                // Before the migration, outside its transaction: a failure may leave changes too.
                $this->_oQuery->record('', self::REFRESH_PENDING, '', '', '', 'pending');
                $bFlagged = true;
            }

            $this->_oQuery->beginTransaction();
            try {
                $this->_apply($aMigration);
                $this->_record($aMigration, self::STATUS_APPLIED);
                $this->_oQuery->commitTransaction();
            }
            catch (Throwable $e) {
                $this->_oQuery->rollbackTransaction();
                $this->_fail($aMigration, ($aMissing ? 'this database never ran ' . implode(', ', $aMissing) . ', which the baseline covers; ' : '') . $e->getMessage(), $aResult);
                return;
            }

            $aDone[$sModule][$sId] = ['checksum' => $aMigration['checksum'], 'status' => self::STATUS_APPLIED];
            $aResult['applied'][] = $sLabel;
            ($this->_fLog)("$sLabel applied");
        }
    }

    /**
     * SQL with its quoted strings emptied, so a value that reads like a statement is not one.
     */
    protected static function _withoutStrings(string $sSql): string
    {
        return (string)preg_replace('/\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*"/su', "''", $sSql);
    }

    /**
     * What happens to a pending migration in this run. A folder stops at its first migration that
     * waits or is held, so its later files, which may depend on it, wait too; other folders go on.
     *
     * @param array<string, string> $aHeld folders that stopped, with why; updated
     * @return string '' to run it, STATUS_SKIPPED, DECISION_WAIT (Min-System-Version above
     * $sVersion) or DECISION_HOLD (a file without a scope of a disabled module; not reported)
     */
    protected function _hold(array $aMigration, string $sVersion, array &$aHeld): string
    {
        $sModule = $aMigration['module'];
        if (isset($aHeld[$sModule])) {
            return $aHeld[$sModule];
        }

        $sDecision = $this->_decide($aMigration);
        if ($sDecision === '' && version_compare($sVersion, $aMigration['min_version'], '<')) {
            $sDecision = self::DECISION_WAIT;
        }
        if ($sDecision === self::DECISION_HOLD || $sDecision === self::DECISION_WAIT) {
            $aHeld[$sModule] = $sDecision;
        }

        return $sDecision;
    }

    protected function _waitReason(array $aMigration, string $sVersion): string
    {
        if (!version_compare($sVersion, $aMigration['min_version'], '<')) {
            return 'an earlier migration of its folder waits';
        }

        $sHas = $sVersion !== '' ? $sVersion : 'no version';
        return "needs UNA {$aMigration['min_version']} or later; this site has $sHas";
    }

    /**
     * syncVersions() without the lock.
     *
     * @return list<string> what changed
     */
    protected function _syncVersions(?callable $fVersion): array
    {
        $fVersion = $fVersion ?? Closure::fromCallable([$this, '_getFilesVersion']);

        $aUnfinished = $this->_getUnfinishedModules();
        $aResult = [];
        foreach ($this->_oQuery->getInstalledModules() as $aModule) {
            if (isset($aUnfinished[$aModule['name']])) {
                continue;
            }
            $sVersion = $fVersion($aModule);
            if ($sVersion === null || $sVersion === '' || $sVersion === $aModule['version']) {
                continue;
            }
            // Pages, menus and Studio read versions through caches, which the run's refresh
            // clears. Flagged before the write, so a sync stopped after it still gets one.
            if (!$aResult) {
                $this->_oQuery->record('', self::REFRESH_PENDING, '', '', '', 'pending');
            }
            if ($this->_oQuery->setModuleVersionByName($aModule['name'], $sVersion)) {
                $aResult[] = "{$aModule['name']}: {$aModule['version']} -> $sVersion";
            }
        }
        if ($aResult) {
            ($this->_fLog)('versions set from the files: ' . implode(', ', $aResult));
        }

        return $aResult;
    }

    /**
     * Modules whose folder has a migration that has not run; the common folder is the system's.
     *
     * @return array<string, true> by module name
     */
    protected function _getUnfinishedModules(): array
    {
        $aDone = $this->getRecorded();
        $aResult = [];
        foreach ($this->listMigrations() as $aMigration) {
            if (!isset($aDone[$aMigration['module']][$aMigration['id']])) {
                $aResult[$aMigration['module'] !== '' ? $aMigration['module'] : 'system'] = true;
            }
        }

        return $aResult;
    }

    /**
     * The version of a module's files, for syncVersions(): BX_DOL_VERSION for the system, its
     * install/config.php for a module; null when there is none.
     */
    protected function _getFilesVersion(array $aModule): ?string
    {
        if ($aModule['name'] === 'system') {
            return defined('BX_DOL_VERSION') ? BX_DOL_VERSION : null;
        }

        $aConfig = BxDolInstallerUtils::getModuleConfig($aModule);
        return isset($aConfig['version']) && is_string($aConfig['version']) ? $aConfig['version'] : null;
    }

    protected function _getSystemVersion(): string
    {
        return $this->_sSystemVersion ?? $this->_oQuery->getSystemVersion();
    }

    /**
     * Whether a pending migration runs, from its scope and its module's state:
     *
     * | module                 | install | enable  | app     | no scope |
     * |------------------------|---------|---------|---------|----------|
     * | enabled, sync_app on   | runs    | runs    | runs    | runs     |
     * | enabled, sync_app off  | runs    | runs    | skipped | runs     |
     * | disabled               | runs    | skipped | skipped | waits    |
     *
     * @return string '' to run it, STATUS_SKIPPED or DECISION_HOLD
     */
    protected function _decide(array $aMigration): string
    {
        $bEnabled = $aMigration['enabled'] ?? true;
        switch ($aMigration['kind'] ?? '') {
            case self::KIND_INSTALL:
                $bRuns = true;
                break;
            case self::KIND_APP:
                $bRuns = $bEnabled && ($aMigration['sync_app'] ?? true);
                break;
            case self::KIND_ENABLE:
                $bRuns = $bEnabled;
                break;
            default:
                // No scope: from before scopes.
                return $bEnabled ? '' : self::DECISION_HOLD;
        }

        return $bRuns ? '' : self::STATUS_SKIPPED;
    }

    protected function _fail(array $aMigration, string $sError, array &$aResult): void
    {
        $aResult['failed'] = $aMigration['label'];
        $aResult['error'] = $sError;

        if (get_mb_len($sError) > 4000)
            $sError = get_mb_substr($sError, 0, 4000) . '...';
        $this->_oQuery->recordFailure($aMigration['module'], $aMigration['id'], $aMigration['scope'], $aMigration['type'], $aMigration['checksum'], $sError);
    }

    /**
     * Migrations that ran and whose files changed since, or are gone without a baseline that
     * covers them. A checksum of '' is a removed file someone accepted.
     *
     * @return list<array{module: string, id: string, checksum: string, message: string}> checksum: the file's now, '' when it is gone
     */
    protected function _checkFiles(array $aMigrations): array
    {
        $aFiles = [];
        $aCovered = [];
        foreach ($aMigrations as $aMigration) {
            $aFiles[$aMigration['module']][$aMigration['id']] = $aMigration;
            foreach ($aMigration['covers'] as $sCovered)
                $aCovered[$aMigration['module']][$sCovered] = true;
        }

        $aModules = [];
        foreach ($this->getSources() as $aSource)
            $aModules[$aSource['module']] = true;

        $aResult = [];
        foreach ($this->getRecorded() as $sModule => $aRows) {
            // A module that is not installed has no folder to compare.
            if (!isset($aModules[$sModule]))
                continue;

            $sPrefix = ($sModule !== '' ? $sModule : self::SCOPE_COMMON) . ': ';
            foreach ($aRows as $sId => $aRow) {
                // It never ran, so a change to its file changes nothing in this database.
                if ($aRow['status'] === self::STATUS_SKIPPED)
                    continue;

                $aFile = $aFiles[$sModule][$sId] ?? null;
                if ($aFile !== null && $aFile['checksum'] !== $aRow['checksum'] && !$this->_isReplaced($sModule, $sId, $aRow['checksum']))
                    $aResult[] = ['module' => $sModule, 'id' => $sId, 'checksum' => $aFile['checksum'],
                        'message' => $sPrefix . $aFile['name'] . ' changed after it ' . ($aRow['status'] === self::STATUS_BASELINE ? 'was recorded' : 'ran')];
                else if ($aFile === null && $aRow['checksum'] !== '' && !isset($aCovered[$sModule][$sId]))
                    $aResult[] = ['module' => $sModule, 'id' => $sId, 'checksum' => '',
                        'message' => $sPrefix . $sId . ' ' . ($aRow['status'] === self::STATUS_BASELINE ? 'was recorded' : 'ran') . ', and its file is gone with no baseline covering it'];
            }
        }

        return $aResult;
    }

    /**
     * The ledger takes the files whose recorded checksum is one of their REPLACED_CHECKSUMS.
     */
    protected function _takeReplacedFiles(array $aMigrations): void
    {
        $aRecorded = $this->getRecorded();
        foreach ($aMigrations as $aMigration) {
            $aRow = $aRecorded[$aMigration['module']][$aMigration['id']] ?? null;
            if ($aRow === null || $aRow['checksum'] === $aMigration['checksum'] || !$this->_isReplaced($aMigration['module'], $aMigration['id'], $aRow['checksum']))
                continue;

            $this->_oQuery->setChecksum($aMigration['module'], $aMigration['id'], $aMigration['checksum']);
            ($this->_fLog)($aMigration['label'] . ' changed on purpose (REPLACED_CHECKSUMS); the ledger takes it');
        }
    }

    protected function _isReplaced(string $sModule, string $sId, string $sChecksum): bool
    {
        return in_array($sChecksum, $this->_getReplacedChecksums()[$sModule][$sId] ?? [], true);
    }

    /**
     * @return array<string, array<string, list<string>>> REPLACED_CHECKSUMS
     */
    protected function _getReplacedChecksums(): array
    {
        return self::REPLACED_CHECKSUMS;
    }

    protected function _getRows(callable $fFilter): array
    {
        return $this->_oQuery->withExceptions(function () use ($fFilter) {
            $aResult = [];
            foreach ($this->_oQuery->getRecorded() as $sModule => $aRows)
                if ($aRows = array_filter($aRows, $fFilter))
                    $aResult[$sModule] = $aRows;
            return $aResult;
        });
    }

    protected function _apply(array $aMigration): void
    {
        switch ($aMigration['type']) {
            case 'php':
                // Not require_once: a check runs the same migration again under another ledger.
                $mixedResult = (static function (string $sPath) {
                    return require $sPath; // NOSONAR
                })($aMigration['path']);

                if (is_callable($mixedResult))
                    $mixedResult = $mixedResult();
                if ($mixedResult === false)
                    throw new RuntimeException('the migration returned false');
                return;

            case 'xml':
                $this->_applyLanguage($aMigration);
                return;
        }

        $aStatements = self::splitSql((string)file_get_contents($aMigration['path']));
        if (!$aStatements && $aMigration['covers'])
            throw new RuntimeException('the baseline has no statements to bring it to that state');

        // Install SQL relies on column defaults; a strict server would refuse its INSERTs.
        $this->_oQuery->useEmptySqlMode();
        foreach ($aStatements as $iIndex => $sStatement) {
            try {
                $this->_oQuery->runStatement($sStatement);
            }
            catch (PDOException $e) {
                $sShort = preg_replace('/\s+/', ' ', $sStatement);
                if (get_mb_len($sShort) > 200)
                    $sShort = get_mb_substr($sShort, 0, 200) . '...';
                throw new RuntimeException('statement ' . ($iIndex + 1) . ' (' . $sShort . '): ' . $e->getMessage(), 0, $e);
            }
        }
    }

    /**
     * The way BxDolStudioUpdater applies the language file of an update pack: deletions from
     * every language, additions and updates to the file's language, in the module's category.
     */
    protected function _applyLanguage(array $aMigration): void
    {
        $aLanguage = self::readLanguageFile((string)file_get_contents($aMigration['path']));

        $oLanguages = BxDolStudioLanguagesUtils::getInstance();
        $aInstalled = $oLanguages->getLanguagesExt();
        if (!isset($aInstalled[$aLanguage['name']])) {
            // Installing the language later brings its current strings.
            ($this->_fLog)("{$aMigration['label']}: language {$aLanguage['name']} is not installed; nothing to change");
            return;
        }
        $iLanguage = (int)$aInstalled[$aLanguage['name']]['id'];

        $sCategory = $aLanguage['category'] !== '' ? $aLanguage['category'] : $aMigration['lang_category'];
        $iCategory = $sCategory !== '' ? $oLanguages->getLanguageCategory($sCategory) : 0;
        if ($iCategory === 0 && $aLanguage['category'] !== '') {
            // A language module's file for a module that is not installed: installing the module brings its strings.
            ($this->_fLog)("{$aMigration['label']}: category {$aLanguage['category']} does not exist; nothing to change");
            return;
        }
        if ($iCategory === 0)
            $iCategory = BX_DOL_LANGUAGE_CATEGORY_SYSTEM;

        foreach ($aLanguage['del'] as $sKey)
            $oLanguages->deleteLanguageString($sKey, 0, false);
        foreach ($aLanguage['add'] as $sKey => $sValue) {
            $oLanguages->addLanguageString($sKey, $sValue, $iLanguage, $iCategory, false);
            // A baseline brings the string to the release's text, also where an older text is there.
            if ($aMigration['covers'])
                $oLanguages->updateLanguageString($sKey, $sValue, $iLanguage, $iCategory, false);
        }
        foreach ($aLanguage['upd'] as $sKey => $sValue) {
            if (isset($aLanguage['old'][$sKey])) {
                $this->_updateStringFrom($sKey, $sValue, $iLanguage, $iCategory, $aLanguage['old'][$sKey], $aMigration['label']);
                continue;
            }
            $oLanguages->updateLanguageString($sKey, $sValue, $iLanguage, $iCategory, false);
        }
    }

    /**
     * Change a string that a migration changes only from the texts it names. If it has none of
     * them, or if the string is gone, the site changed it, and it stays as it is.
     *
     * The comparison and the write are one statement: a text saved in Studio in between is not
     * overwritten.
     *
     * @param list<string> $aOldMd5
     */
    protected function _updateStringFrom(string $sKey, string $sValue, int $iLanguage, int $iCategory, array $aOldMd5, string $sLabel): void
    {
        if ($this->_oQuery->updateLanguageStringFrom($sKey, $iLanguage, $sValue, $aOldMd5)) {
            $this->_oQuery->setLanguageKeyCategory($sKey, $iCategory);
            return;
        }

        // Only for the log; the string was not written, whatever it has now.
        $sCurrent = $this->_oQuery->getLanguageString($sKey, $iLanguage);
        if ($sCurrent === null)
            ($this->_fLog)("$sLabel: $sKey has no string in this language; left as it is");
        elseif ($sCurrent !== $sValue)
            ($this->_fLog)("$sLabel: $sKey was changed on this site; left as it is");
    }

    protected function _recordBaseline(array $aMigrations): int
    {
        $aDone = $this->getRecorded();
        $iCount = 0;
        foreach ($aMigrations as $aMigration) {
            if (isset($aDone[$aMigration['module']][$aMigration['id']]))
                continue;

            $this->_record($aMigration, self::STATUS_BASELINE);
            $iCount++;
        }

        return $iCount;
    }

    protected function _record(array $aMigration, string $sStatus): void
    {
        $this->_oQuery->record($aMigration['module'], $aMigration['id'], $aMigration['scope'], $aMigration['type'], $aMigration['checksum'], $sStatus);
    }

    /**
     * Only module folders under modules/, the application's own files, ever run PHP. A module
     * without the folder is a source with nothing in it, so the files of migrations it ran
     * count as gone. The system has no such folder (its path is `system/`, not
     * `<vendor>/<module>/`): its migrations are the common ones.
     */
    protected function _getModuleSource(array $aModule): ?array
    {
        if (!preg_match('/^[a-z0-9_]+\/[a-z0-9_]+\/$/i', $aModule['path'])) {
            return null;
        }

        $sDir = BX_DIRECTORY_PATH_MODULES . $aModule['path'] . 'migrations';
        if (file_exists($sDir)) {
            $sDir = realpath($sDir);
            $sModules = realpath(BX_DIRECTORY_PATH_MODULES);
            if ($sDir === false || $sModules === false || !str_starts_with($sDir, $sModules . DIRECTORY_SEPARATOR) || !is_dir($sDir))
                return null;
        }

        return [
            'scope' => self::SCOPE_MODULE,
            'module' => $aModule['name'],
            'dir' => $sDir,
            'lang_category' => (string)$aModule['lang_category'],
        ];
    }

    protected function _withLock(callable $f): void
    {
        $this->_oQuery->withExceptions(function () use ($f) {
            if (!$this->_oQuery->lock())
                throw new RuntimeException('another run is applying migrations; waited 10 minutes');

            try {
                $f();
            }
            finally {
                $this->_oQuery->unlock();
            }
        });
    }
}

/** @} */
