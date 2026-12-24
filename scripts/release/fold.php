<?php
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * Folds the migrations of a release into baselines (see migrations/README.md, "Folding").
 *
 *   php scripts/release/fold.php --release 15.0.0-RC5 --from 15.0.0-RC4 --old <tree> [--new <tree>]
 *       [--date YYYYMMDD] [--out <dir> | --write] [--originals <dir>]
 *   php scripts/release/fold.php --check <database> [--against <database>]
 *       how it differs from the new release's install SQL, or from another scratch database: with --against, in the
 *       tables of Fold::SITE_TABLES only (the settings and menu templates an updated site must keep as the migrations left them)
 *   php scripts/release/fold.php --copy <from> <to>      copy a scratch database
 *
 * scripts/release/fold.sh runs these with the check; use it rather than this file.
 * The database server is FOLD_DSN (mysql:host=mysql), with FOLD_USER and FOLD_PASS (root, root):
 * it needs to create and drop the fold_* databases.
 *
 * <tree> is a copy of a release's files with at least install/sql, modules/system/install/sql,
 * modules/<vendor>/<module>/install and every migrations/ folder (scripts/release/fold.sh makes
 * one from a git tag). --new defaults to this checkout.
 *
 * It loads the install SQL of both trees into two scratch databases (fold_old and fold_new on the
 * server of --dsn, dropped and made again), one file at a time in the order a new site runs them,
 * and compares what each file did. For each migrations/ folder of the new tree it then writes:
 *
 * - one baseline per scope with what the folder's install SQL changed between the releases (table
 *   changes always in the install one),
 *   written so it can run on a database of either release: CREATE TABLE IF NOT EXISTS, columns
 *   and indexes through BxDolMigrationsHelper, INSERT ... WHERE NOT EXISTS on the row's key,
 *   UPDATE ... WHERE the column still has the old value, DELETE by key. Rows without a key are
 *   deleted and inserted again. `install.sql` and the system's install files give the install
 *   baseline, `enable.sql` the enable one, `enable-app*.sql` and every `active_api` or
 *   `config_api` change the app one. The code of the folder's .php migrations added since the
 *   previous release runs in the baseline of their scope, after new tables and columns and
 *   before rows (data moves the install SQL cannot show). Those listed in Fold::PHP_AFTER_ROWS run in
 *   a `..._after.php` baseline of their own, the last of the folder, so that the rows find the
 *   values the previous release had;
 * - one .xml baseline per language and category, with the strings that the folder's .xml
 *   migrations added since the previous release leave: a key added and then deleted is only
 *   deleted, one deleted and added again only added. Deletions remove a key in every language, so
 *   they go only in the English baseline;
 * - one `..._strings.sql` baseline, after those, with the statements of the folder's .sql
 *   migrations added since the previous release that write language strings or `sys_modules`
 *   (module titles, for one). Install SQL has neither, so the comparison cannot see them.
 *
 * Every baseline of a folder covers every migration file of the folder, which --write deletes.
 * Baselines that are there already stay and are never covered. Files the previous release already
 * had changed nothing there, so they only add to the cover lists. Without --write it prints
 * what it would write.
 */

if (PHP_SAPI !== 'cli')
    exit(1);

// ---- main ----

// An error goes to stderr with a non-zero status, so fold.sh (set -e) stops the release.
function foldFail($sMessage)
{
    fwrite(STDERR, "fold.php: $sMessage\n");
    exit(1);
}

$aOpt = ['dsn' => 'mysql:host=mysql;charset=utf8mb4', 'user' => 'root', 'pass' => 'root', 'new' => '.', 'date' => date('Ymd'), 'write' => false, 'out' => '', 'check' => '', 'against' => 'fold_new', 'originals' => '', 'accept-warnings' => false];
if (($argv[1] ?? '') === '--copy') {
    // --copy <from> <to>: a scratch database copied, for the check to run baselines on.
    $oPdo = new PDO(getenv('FOLD_DSN') ?: $aOpt['dsn'], getenv('FOLD_USER') ?: $aOpt['user'], getenv('FOLD_PASS') ?: $aOpt['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    [$sFrom, $sTo] = [$argv[2] ?? '', $argv[3] ?? ''];
    if (!preg_match('/^fold_\w+$/', $sFrom) || !preg_match('/^fold_\w+$/', $sTo))
        foldFail('--copy works on fold_* databases only');
    $oPdo->exec("DROP DATABASE IF EXISTS `$sTo`");
    $oPdo->exec("CREATE DATABASE `$sTo` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    foreach ($oPdo->query("SHOW TABLES FROM `$sFrom`")->fetchAll(PDO::FETCH_COLUMN) as $t) {
        $oPdo->exec("CREATE TABLE `$sTo`.`$t` LIKE `$sFrom`.`$t`");
        $oPdo->exec("INSERT INTO `$sTo`.`$t` SELECT * FROM `$sFrom`.`$t`");
    }
    exit(0);
}
foreach (['dsn' => 'FOLD_DSN', 'user' => 'FOLD_USER', 'pass' => 'FOLD_PASS'] as $k => $sEnv)
    if (getenv($sEnv) !== false)
        $aOpt[$k] = getenv($sEnv);
for ($i = 1; $i < $argc; $i++) {
    if ($argv[$i] === '--write')
        $aOpt['write'] = true;
    else if ($argv[$i] === '--accept-warnings')
        $aOpt['accept-warnings'] = true;
    else if (preg_match('/^--(dsn|user|pass|old|new|release|from|date|out|check|against|originals)$/', $argv[$i], $m))
        $aOpt[$m[1]] = $argv[++$i] ?? '';
    else
        foldFail("unknown argument {$argv[$i]}");
}
foreach ($aOpt['check'] !== '' ? [] : ['old', 'release', 'from'] as $s)
    if (empty($aOpt[$s]))
        foldFail("--$s is required");
if (!preg_match('/^\d{8}$/', $aOpt['date']))
    foldFail('--date is YYYYMMDD');

if (!defined('BX_DOL'))
    define('BX_DOL', 1);
require_once __DIR__ . '/../../inc/classes/BxDolMigrations.php';
require_once __DIR__ . '/fold.lib.php';

$sNew = rtrim($aOpt['new'], '/');
$sOld = rtrim($aOpt['old'] ?? '', '/');
$sRelease = strtolower(preg_replace('/[^A-Za-z0-9]+/', '_', $aOpt['release'] ?? ''));
$sTag = '_baseline_' . $sRelease;

// A baseline has to sort after every migration it covers, and a migration made today is
// YYYYMMDDNN with NN up to 99, so a baseline stamped with today's date (NN from 00) sorts before
// them. Stamp it with the day after the newest migration file when today is not later than that.
$sLatest = '';
foreach (array_merge(glob("$sNew/migrations/*"), glob("$sNew/modules/*/*/migrations/*")) as $sPath)
    if (preg_match('/^(\d{8})\d{2}_/', basename($sPath), $m) && $m[1] > $sLatest)
        $sLatest = $m[1];
if ($sLatest !== '' && $aOpt['date'] <= $sLatest) {
    $aOpt['date'] = date('Ymd', strtotime($sLatest . ' +1 day'));
    fwrite(STDERR, "fold.php: the newest migration is of $sLatest, so the baselines are dated {$aOpt['date']}\n");
}

$oFold = new Fold(new PDO($aOpt['dsn'], $aOpt['user'], $aOpt['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]), $aOpt);
if ($aOpt['check'] !== '') {
    // --check <db>: how a database differs from a new site of the release, which `load` made.
    if (!preg_match('/^fold_\w+$/', $aOpt['against']))
        foldFail('--against works on fold_* databases only');
    // Against the migrations only the tables of Fold::SITE_TABLES: install SQL changes that no migration carried make the rest differ on purpose.
    $aDiff = $oFold->diffFinal($aOpt['check'], $aOpt['against'], $aOpt['against'] === 'fold_new' ? [] : Fold::SITE_TABLES);
    foreach ($aDiff as $sLine)
        echo "$sLine\n";
    fwrite(STDERR, count($aDiff) . " differences\n");
    exit($aDiff ? 1 : 0);
}
$oFold->load('old', $sOld);
$oFold->load('new', $sNew);
$aSql = $oFold->compare();

$aFolders = array_unique(array_merge(
    array_map(function ($s) use ($sNew) { return substr(dirname($s), strlen($sNew) + 1); }, array_merge(glob("$sNew/migrations/*"), glob("$sNew/modules/*/*/migrations/*"))),
    array_keys($aSql)
));
sort($aFolders);

// The .xml files of all folders that no earlier release has: a deleted string is gone in every language, so the
// strings are folded together (foldAllStrings()), not folder by folder.
$aXmlByFolder = [];
foreach ($aFolders as $sFolder)
    foreach (is_dir("$sNew/$sFolder") ? BxDolMigrations::readFolder("$sNew/$sFolder") : [] as $sId => $aFile)
        if ($aFile['type'] === 'xml' && !(BxDolMigrations::baselineRelease($sId) !== '' && $aFile['covers']) && !is_file("$sOld/$sFolder/{$aFile['name']}"))
            $aXmlByFolder[$sFolder][] = $aFile['path'];
try {
    // Nothing is written yet: a covered migration is deleted, so a fold that changes a result is refused.
    $aStringGroups = foldAllStrings($aXmlByFolder);
}
catch (RuntimeException $e) {
    foldFail($e->getMessage());
}

$iFiles = 0;
$aOriginals = [];
$aWritten = [];
$aPlan = [];
$aDelete = [];
foreach ($aFolders as $sFolder) {
    $aCovered = [];
    $aNewPhp = [];
    $aNewSql = [];
    foreach (is_dir("$sNew/$sFolder") ? BxDolMigrations::readFolder("$sNew/$sFolder") : [] as $sId => $aFile) {
        if (BxDolMigrations::baselineRelease($sId) !== '' && $aFile['covers'])
            continue; // an earlier release's baseline stays
        $aCovered[$sId] = $aFile;
        if (is_file("$sOld/$sFolder/{$aFile['name']}"))
            continue; // the previous release had it
        $aOriginals[$sFolder][] = $aFile['path'];
        if ($aFile['type'] === 'php')
            // A file without a scope: install when it changes tables or is common, enable otherwise.
            $aNewPhp[$aFile['kind'] !== '' ? $aFile['kind'] : ($sFolder === 'migrations' || preg_match(BxDolMigrations::TABLE_CHANGE_PATTERN, (string)file_get_contents($aFile['path'])) ? 'install' : 'enable')][] = $aFile['path'];
        else if ($aFile['type'] === 'xml')
            continue; // folded with the strings of all folders, above
        else if ($aFile['type'] === 'sql' && foldCarriesSql((string)file_get_contents($aFile['path'])))
            $aNewSql[] = $aFile['path'];
        else if ($aFile['type'] === 'sql')
            $oFold->checkSqlMigration($aFile['path']);
    }
    $aParts = $aSql[$sFolder] ?? [];
    if (!$aCovered && !$aParts)
        continue;

    $sCovers = implode(' ', array_keys($aCovered));
    $iNn = 0;
    $aOut = [];
    $aAfter = [];
    foreach (['install', 'enable', 'app'] as $sScope) {
        $p = $aParts[$sScope] ?? [];
        // The code of a migration of Fold::PHP_AFTER_ROWS goes in a baseline of its own, after the rows.
        $aPhp = array_values(array_filter($aNewPhp[$sScope] ?? [], function ($s) { return !Fold::runsAfterRows($s); }));
        $aPhpAfter = array_values(array_filter($aNewPhp[$sScope] ?? [], [Fold::class, 'runsAfterRows']));
        if ($aPhpAfter)
            $aAfter[$sScope] = $aPhpAfter;
        if (!array_filter($p) && !$aPhp)
            continue;
        $sComment = "{$aOpt['from']} to {$aOpt['release']}: what the $sScope SQL of the two releases differs in, written by scripts/release/fold.php.";
        $bPhp = $aPhp || !empty($p['schema_add']) || !empty($p['schema_drop']);
        $sRows = implode("\n", array_merge($p['rows'] ?? [], array_reverse($p['delete'] ?? [])));
        if ($bPhp) {
            $s = "<?php defined('BX_DOL') or die('hack attempt');\n/*\n * UNA-Migration-Min-System-Version: {$aOpt['from']}\n * UNA-Migration-Scope: $sScope\n"
                . ($sCovers !== '' ? " * " . BxDolMigrations::META_COVERS . ": $sCovers\n" : '') . " *\n * $sComment\n */\n\n";
            $s .= implode("\n", $p['schema_add'] ?? []) . ($p['schema_add'] ?? [] ? "\n\n" : '');
            foreach ($aPhp as $sPath)
                $s .= foldPhpCode($sPath) . "\n";
            if ($sRows !== '')
                $s .= "BxDolMigrationsHelper::sql(<<<'SQL'\n$sRows\nSQL);\n\n";
            $s .= implode("\n", $p['schema_drop'] ?? []) . "\n";
            $sExt = 'php';
        }
        else {
            $s = "-- UNA-Migration-Min-System-Version: {$aOpt['from']}\n-- UNA-Migration-Scope: $sScope\n"
                . ($sCovers !== '' ? '-- ' . BxDolMigrations::META_COVERS . ": $sCovers\n" : '') . "-- $sComment\n\n$sRows\n";
            $sExt = 'sql';
        }
        $aOut[sprintf('%s%02d_%s%s.%s', $aOpt['date'], $iNn++, $sScope, $sTag, $sExt)] = $s;
    }
    foreach ($aStringGroups[$sFolder] ?? [] as $g) {
        $sCat = $g['category'] !== '' ? '_' . strtolower(preg_replace('/[^A-Za-z0-9]+/', '_', $g['category'])) : '';
        // Several categories in one folder: the category's slug before the language keeps names apart.
        $aOut[sprintf('%s%02d_install%s%s_%s.xml', $aOpt['date'], $iNn++, $sTag, $sCat, $g['name'])] = foldStringFile($g, $aOpt['from'], $sCovers);
    }
    if ($aNewSql) {
        // After the .xml baselines of the folder: the strings these update are there by then.
        $aOut[sprintf('%s%02d_install%s_strings.sql', $aOpt['date'], $iNn++, $sTag)] = "-- UNA-Migration-Min-System-Version: {$aOpt['from']}\n-- UNA-Migration-Scope: install\n-- "
            . BxDolMigrations::META_COVERS . ": $sCovers\n-- {$aOpt['from']} to {$aOpt['release']}: the .sql migrations that change strings or modules, which install SQL does not show, as they were.\n\n"
            . foldCarriedSql($aNewSql);
    }
    // Last: the code of the migrations of Fold::PHP_AFTER_ROWS runs after the rows and the strings of the folder.
    foreach ($aAfter as $sScope => $aPaths) {
        $s = "<?php defined('BX_DOL') or die('hack attempt');\n/*\n * UNA-Migration-Min-System-Version: {$aOpt['from']}\n * UNA-Migration-Scope: $sScope\n"
            . ($sCovers !== '' ? ' * ' . BxDolMigrations::META_COVERS . ": $sCovers\n" : '') . " *\n * {$aOpt['from']} to {$aOpt['release']}: the .php migrations that rewrite what the rows of the $sScope baseline set, after those rows (Fold::PHP_AFTER_ROWS).\n */\n\n";
        foreach ($aPaths as $sPath)
            $s .= foldPhpCode($sPath) . "\n";
        $aOut[sprintf('%s%02d_%s%s_after.php', $aOpt['date'], $iNn++, $sScope, $sTag)] = $s;
    }
    if (!$aOut && $aCovered) {
        $aOut[sprintf('%s%02d_install%s.sql', $aOpt['date'], $iNn++, $sTag)] = "-- UNA-Migration-Min-System-Version: {$aOpt['from']}\n-- UNA-Migration-Scope: install\n-- "
            . BxDolMigrations::META_COVERS . ": $sCovers\n-- {$aOpt['from']} to {$aOpt['release']}: the install SQL of the two releases is the same here.\n\nDO 0;\n";
    }
    if ($iNn > 100)
        foldFail("$sFolder needs $iNn baselines, more than one date holds");

    foreach ($aOut as $sName => $s) {
        $s = foldInnoDbMeta($s, $aOpt['from'], $aOpt['release']);
        $aWritten[] = "$sFolder/$sName";
        $aPlan[] = [$sFolder, $sName, $s];
    }
    foreach ($aCovered as $aFile)
        $aDelete[] = $aFile['path'];
    $iFiles += count($aCovered);
}

// The migrations the baselines replace, as they are now: fold.sh runs them on a copy of the previous release's database
// and compares it with the baselines on another copy.
if ($aOpt['originals'] !== '')
    foreach ($aOriginals as $sFolder => $aPaths) {
        @mkdir("{$aOpt['originals']}/$sFolder", 0777, true);
        foreach ($aPaths as $sPath)
            copy($sPath, "{$aOpt['originals']}/$sFolder/" . basename($sPath));
    }

// What fold can't decide or generate comes before anything is written: a covered migration is
// deleted, so a change that no baseline carries would be gone with it.
foreach (array_keys($oFold->aNotes) as $s)
    fwrite(STDERR, "note: $s\n");
foreach (array_keys($oFold->aWarnings) as $s)
    fwrite(STDERR, "warning: $s\n");
if ($aOpt['write'] && $oFold->aWarnings && !$aOpt['accept-warnings']) {
    fwrite(STDERR, count($oFold->aWarnings) . " warnings: nothing written. Write what they say by hand (or have an AI do it), then run again with --accept-warnings\n");
    exit(1);
}

foreach ($aPlan as [$sFolder, $sName, $s]) {
    if ($aOpt['write']) {
        // A module that has never had a migration has no migrations/ folder yet.
        if (!is_dir("$sNew/$sFolder"))
            mkdir("$sNew/$sFolder", 0777, true);
        file_put_contents("$sNew/$sFolder/$sName", $s);
    }
    else if ($aOpt['out'] !== '') {
        @mkdir("{$aOpt['out']}/$sFolder", 0777, true);
        file_put_contents("{$aOpt['out']}/$sFolder/$sName", $s);
    }
    else
        echo "== $sFolder/$sName (" . strlen($s) . " bytes)\n";
}
if ($aOpt['write'])
    foreach ($aDelete as $sPath)
        unlink($sPath);
fwrite(STDERR, count($aWritten) . " baselines covering $iFiles files" . ($aOpt['write'] ? ' written; the files they cover are deleted' : ' (nothing written; add --write)') . "\n");
