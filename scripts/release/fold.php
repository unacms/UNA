<?php
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * Folds the migrations of a release into baselines (see migrations/README.md, "Folding").
 *
 *   php scripts/release/fold.php --release 15.0.0-RC5 --from 15.0.0-RC4 --old <tree> [--new <tree>]
 *       [--date YYYYMMDD] [--write] [--dsn mysql:host=mysql] [--user root] [--pass root]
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
 *   before rows (data moves the install SQL cannot show);
 * - one .xml baseline per language and category, with the strings that the folder's .xml
 *   migrations added since the previous release leave: a key added and then deleted is only
 *   deleted, one deleted and added again only added. Deletions remove a key in every language, so
 *   they go only in the English baseline.
 *
 * Every baseline of a folder covers every migration file of the folder, which --write deletes.
 * Baselines that are there already stay and are never covered. Files the previous release already
 * had changed nothing there, so they only add to the cover lists. Without --write it prints
 * what it would write.
 */

if (PHP_SAPI !== 'cli')
    exit(1);

class Fold
{
    /** Tables whose rows have no unique key of their own, with the columns that name a row. */
    public const KEYS = [
        'sys_acl_actions' => ['Module', 'Name'],
        'sys_agents_tools' => ['type', 'title'],
        'sys_cron_jobs' => ['name'],
        'sys_email_templates' => ['Name'],
        'sys_injections' => ['name'],
        'sys_menu_items' => ['set_name', 'module', 'name'],
        'sys_menu_templates' => ['id'],
        'sys_objects_rss' => ['object'],
        // A block's content tells apart blocks of one page with the same title.
        'sys_pages_blocks' => ['object', 'module', 'title_system', 'title', 'type', 'content'],
        'sys_preloader' => ['module', 'type', 'content'],
        'sys_rewrite_rules' => ['preg'],
        'sys_std_pages_widgets' => ['page_id', 'widget_id'],
        'sys_std_roles' => ['name'],
        'sys_std_roles_actions' => ['name'],
        'sys_std_widgets' => ['module', 'type', 'caption'],
        'sys_acl_levels' => ['ID'],
    ];

    /** Columns that hold another row's auto-increment id: table.column => target table. */
    public const REFS = [
        'sys_options.category_id' => 'sys_options_categories',
        'sys_options_categories.type_id' => 'sys_options_types',
        'sys_acl_matrix.IDAction' => 'sys_acl_actions',
        'sys_menu_items.parent_id' => 'sys_menu_items',
        'sys_alerts.handler_id' => 'sys_alerts_handlers',
        'sys_objects_page.layout_id' => 'sys_pages_layouts',
        'sys_pages_layout_columns.layout_id' => 'sys_pages_layouts',
        'sys_std_roles_actions2roles.role_id' => 'sys_std_roles',
        'sys_std_roles_actions2roles.action_id' => 'sys_std_roles_actions',
        'sys_std_pages_widgets.page_id' => 'sys_std_pages',
        'sys_std_pages_widgets.widget_id' => 'sys_std_widgets',
        'sys_std_widgets.page_id' => 'sys_std_pages',
    ];

    /** Columns that belong to the apps: a change to them goes to the app baseline. */
    public const APP_COLUMNS = ['active_api', 'config_api'];

    protected const SCOPES = ['install', 'enable', 'app'];

    protected PDO $_oPdo;
    protected array $_aOpt;
    /** [old|new][label] => [table => [before rows, after rows]] */
    protected array $_aEffects = [];
    /** [old|new][label] => list of tables in the order the file first writes to them */
    protected array $_aOrder = [];
    /** [old|new][label] => folder of migrations, relative to the tree */
    protected array $_aFolders = [];
    /** [old|new][table] => schema */
    protected array $_aSchema = [];
    /** [old|new][table] => [id => natural key] */
    protected array $_aIds = [];
    public array $aWarnings = [];

    public function __construct(PDO $oPdo, array $aOpt)
    {
        $this->_oPdo = $oPdo;
        $this->_aOpt = $aOpt;
    }

    // ---- loading ----

    /** Statements of an install file, split the way BxDolDb::executeSQL() does. */
    public static function statements(string $sPath): array
    {
        $aResult = [];
        $sQuery = '';
        $sDelimiter = ';';
        foreach (file($sPath) as $sLine) {
            $sStr = trim($sLine);
            if ($sStr === '' || $sStr[0] === '#' || ($sStr[0] === '-' && ($sStr[1] ?? '') === '-'))
                continue;
            if (strpos($sStr, 'DELIMITER //') !== false || strpos($sStr, 'DELIMITER ;') !== false) {
                $sDelimiter = trim(str_replace('DELIMITER', '', $sStr));
                continue;
            }
            $sQuery .= $sStr;
            if (substr($sStr, -strlen($sDelimiter)) !== $sDelimiter)
                continue;
            if ($sDelimiter !== ';')
                $sQuery = str_replace($sDelimiter, '', $sQuery);
            $aResult[] = trim($sQuery);
            $sQuery = '';
        }
        return $aResult;
    }

    /** Tables a statement writes to. */
    public static function tables(string $sSql): array
    {
        preg_match_all('/\b(?:INSERT\s+(?:IGNORE\s+)?INTO|REPLACE\s+INTO|UPDATE(?:\s+IGNORE)?|DELETE\s+(?:\w+\s+)?FROM|CREATE\s+TABLE(?:\s+IF\s+NOT\s+EXISTS)?|ALTER\s+TABLE|DROP\s+TABLE(?:\s+IF\s+EXISTS)?|TRUNCATE(?:\s+TABLE)?)\s+`?(\w+)`?/i', $sSql, $m);
        return array_values(array_unique($m[1]));
    }

    /**
     * Install files of a tree in the order a new site runs them: label => [path, folder, scope].
     */
    public static function files(string $sTree): array
    {
        $aResult = [];
        foreach (['system.sql', 'sys-alerts-desc.sql'] as $s)
            if (is_file("$sTree/install/sql/$s"))
                $aResult["system/$s"] = ["$sTree/install/sql/$s", 'migrations', 'install'];
        foreach (glob("$sTree/modules/system/install/sql/*.sql") as $s)
            $aResult['system/' . basename($s)] = [$s, 'migrations', strpos(basename($s), 'enable-app') === 0 ? 'app' : 'install'];

        $aModules = [];
        foreach (glob("$sTree/modules/*/*/install/config.php") as $sConfig) {
            $sText = (string)file_get_contents($sConfig);
            if (!preg_match("/'name'\\s*=>\\s*'([^']+)'/", $sText, $m))
                continue;
            $aDeps = [];
            if (preg_match("/'dependencies'\\s*=>\\s*(?:array\\(|\\[)([^)\\]]*)/", $sText, $d) && preg_match_all("/'([^']+)'/", $d[1], $x))
                $aDeps = $x[1];
            $aModules[$m[1]] = ['dir' => dirname($sConfig, 2), 'deps' => $aDeps];
        }
        ksort($aModules);
        $aOrder = [];
        $aSeen = [];
        $fVisit = function (string $sName) use (&$fVisit, &$aOrder, &$aSeen, $aModules) {
            if (isset($aSeen[$sName]) || !isset($aModules[$sName]))
                return;
            $aSeen[$sName] = true;
            foreach ($aModules[$sName]['deps'] as $sDep)
                $fVisit($sDep);
            $aOrder[$sName] = true;
        };
        foreach (array_keys($aModules) as $sName)
            $fVisit($sName);
        foreach (array_keys($aOrder) as $sName) {
            $sDir = $aModules[$sName]['dir'];
            $sFolder = substr($sDir, strlen($sTree) + 1) . '/migrations';
            foreach (['install' => 'install', 'enable' => 'enable', 'enable-app' => 'app'] as $sFile => $sScope)
                if (is_file($sPath = "$sDir/install/sql/$sFile.sql"))
                    $aResult["$sName/$sFile.sql"] = [$sPath, $sFolder, $sScope];
        }
        return $aResult;
    }

    protected function _rows(string $sTable): array
    {
        try {
            return $this->_oPdo->query("SELECT * FROM `$sTable`")->fetchAll(PDO::FETCH_ASSOC);
        }
        catch (PDOException $e) {
            return [];
        }
    }

    public function load(string $sSide, string $sTree): void
    {
        $sDb = "fold_$sSide";
        $this->_oPdo->exec("DROP DATABASE IF EXISTS `$sDb`");
        $this->_oPdo->exec("CREATE DATABASE `$sDb` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $this->_oPdo->exec("USE `$sDb`");
        $this->_oPdo->exec("SET SESSION sql_mode = ''");

        foreach (self::files($sTree) as $sLabel => [$sPath, $sFolder, $sScope]) {
            $aStatements = self::statements($sPath);
            $aTables = [];
            foreach ($aStatements as $s)
                foreach (self::tables($s) as $t)
                    $aTables[$t] = true;
            $aBefore = [];
            foreach (array_keys($aTables) as $t)
                $aBefore[$t] = $this->_rows($t);
            foreach ($aStatements as $s) {
                try {
                    $this->_oPdo->exec(str_replace('{db_name}', $sDb, $s));
                }
                catch (PDOException $e) {
                    // The same error in both releases changes nothing; say it once.
                    $this->aWarnings["$sLabel: " . $e->getMessage()] = true;
                }
            }
            foreach (array_keys($aTables) as $t)
                $this->_aEffects[$sSide][$sLabel][$t] = [$aBefore[$t], $this->_rows($t)];
            $this->_aOrder[$sSide][$sLabel] = array_keys($aTables);
            $this->_aFolders[$sSide][$sLabel] = [$sFolder, $sScope];
        }

        $this->_aSchema[$sSide] = $this->_readSchema($sDb);
    }

    protected function _readSchema(string $sDb): array
    {
        $aResult = [];
        $q = $this->_oPdo->prepare('SELECT * FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? ORDER BY TABLE_NAME, ORDINAL_POSITION');
        $q->execute([$sDb]);
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r)
            $aResult[$r['TABLE_NAME']]['columns'][$r['COLUMN_NAME']] = $r;
        $q = $this->_oPdo->prepare('SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, INDEX_TYPE, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS cols FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? GROUP BY TABLE_NAME, INDEX_NAME, NON_UNIQUE, INDEX_TYPE');
        $q->execute([$sDb]);
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r)
            $aResult[$r['TABLE_NAME']]['indexes'][$r['INDEX_NAME']] = $r;
        foreach (array_keys($aResult) as $t) {
            $aResult[$t]['create'] = preg_replace('/ AUTO_INCREMENT=\d+/', '', (string)$this->_oPdo->query("SHOW CREATE TABLE `$sDb`.`$t`")->fetchColumn(1));
            $aResult[$t]['auto'] = '';
            foreach ($aResult[$t]['columns'] as $c => $r)
                if (strpos($r['EXTRA'], 'auto_increment') !== false)
                    $aResult[$t]['auto'] = $c;
        }
        return $aResult;
    }

    // ---- keys and rows ----

    /** Columns that name a row of a table, from the new release's schema. */
    public function key(string $sTable): array
    {
        if (isset(self::KEYS[$sTable]))
            return self::KEYS[$sTable];
        $aSchema = $this->_aSchema['new'][$sTable] ?? $this->_aSchema['old'][$sTable] ?? null;
        if ($aSchema === null)
            return [];
        $aUnique = [];
        foreach ($aSchema['indexes'] ?? [] as $sName => $r)
            if (!$r['NON_UNIQUE'] && $r['cols'] !== $aSchema['auto'])
                $aUnique[$sName === 'PRIMARY' ? '' : $sName] = explode(',', $r['cols']);
        ksort($aUnique);
        return $aUnique ? reset($aUnique) : [];
    }

    /** id => natural key of the target table of a reference, in one database's final state. */
    protected function _ids(string $sSide, string $sTable): array
    {
        if (isset($this->_aIds[$sSide][$sTable]))
            return $this->_aIds[$sSide][$sTable];
        $this->_oPdo->exec('USE `' . (in_array($sSide, ['old', 'new'], true) ? "fold_$sSide" : $sSide) . '`');
        $sAuto = $this->_aSchema[$sSide][$sTable]['auto'] ?? 'id';
        $aResult = [];
        foreach ($this->_rows($sTable) as $r)
            $aResult[$r[$sAuto]] = array_intersect_key($r, array_flip($this->key($sTable)));
        return $this->_aIds[$sSide][$sTable] = $aResult;
    }

    /**
     * A row as the new release's columns see it: no auto-increment id, a reference as the
     * natural key of the row it points to, a column the old release lacks at the new default.
     */
    protected function _normal(string $sSide, string $sTable, array $aRow): array
    {
        $aSchema = $this->_aSchema['new'][$sTable] ?? $this->_aSchema[$sSide][$sTable];
        $aResult = [];
        foreach ($aSchema['columns'] as $c => $r) {
            if ($c === $aSchema['auto'] && !in_array($c, $this->key($sTable), true))
                continue;
            $v = array_key_exists($c, $aRow) ? $aRow[$c] : self::defaultValue($r);
            if (($sTarget = self::REFS["$sTable.$c"] ?? null) !== null && (int)$v !== 0) {
                $aIds = $this->_ids($sSide, $sTarget);
                $v = isset($aIds[$v]) ? ['ref' => $sTarget, 'key' => $aIds[$v]] : $v;
            }
            $aResult[$c] = $v;
        }
        return $aResult;
    }

    /** A column's default as a value: information_schema quotes strings and writes NULL. */
    public static function defaultValue(array $r): ?string
    {
        $s = $r['COLUMN_DEFAULT'];
        if ($s === null || $s === 'NULL')
            return null;
        if (preg_match("/^'(.*)'$/s", $s, $m))
            return str_replace("''", "'", $m[1]);
        return $s;
    }

    protected function _group(string $sSide, string $sTable, array $aRows): array
    {
        $aKey = $this->key($sTable);
        $aResult = [];
        foreach ($aRows as $r) {
            $n = $this->_normal($sSide, $sTable, $r);
            $k = json_encode($aKey ? array_intersect_key($n, array_flip($aKey)) : $n);
            $aResult[$k][] = $n;
        }
        return $aResult;
    }

    // ---- SQL ----

    protected function _value($v): string
    {
        if ($v === null)
            return 'NULL';
        if (is_array($v)) {
            $sAuto = $this->_aSchema['new'][$v['ref']]['auto'] ?? 'id';
            return "(SELECT `$sAuto` FROM (SELECT `$sAuto` FROM `{$v['ref']}` WHERE " . $this->_where($v['key']) . ") AS `ref`)";
        }
        return $this->_oPdo->quote((string)$v);
    }

    protected function _where(array $aRow): string
    {
        $a = [];
        foreach ($aRow as $c => $v)
            $a[] = $v === null ? "`$c` IS NULL" : "`$c` = " . $this->_value($v);
        return implode(' AND ', $a);
    }

    protected function _insert(string $sTable, array $aRow, array $aMatch): string
    {
        $aValues = array_map([$this, '_value'], $aRow);
        return "INSERT INTO `$sTable` (`" . implode('`, `', array_keys($aRow)) . "`) SELECT " . implode(', ', $aValues)
            . " FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `$sTable` WHERE " . $this->_where($aMatch) . ");";
    }

    protected function _delete(string $sTable, array $aMatch, bool $bOne = false): string
    {
        return "DELETE FROM `$sTable` WHERE " . $this->_where($aMatch) . ($bOne ? ' LIMIT 1' : '') . ';';
    }

    // ---- comparing ----

    /**
     * What one install file changes between the releases, as SQL: [scope => [statements]], with
     * deletions apart so they run after the other rows.
     */
    public function rows(string $sLabel, string $sScope): array
    {
        $aResult = [];
        $aTables = self::refOrder(array_values(array_unique(array_merge($this->_aOrder['new'][$sLabel] ?? [], $this->_aOrder['old'][$sLabel] ?? []))));
        foreach ($aTables as $t) {
            if (!isset($this->_aSchema['new'][$t]))
                continue; // gone in the new release: the table goes
            $aKey = $this->key($t);
            [$aOldBefore, $aOldAfter] = $this->_aEffects['old'][$sLabel][$t] ?? [[], []];
            [$aNewBefore, $aNewAfter] = $this->_aEffects['new'][$sLabel][$t] ?? [[], []];
            if (!isset($this->_aSchema['old'][$t]))
                $aOldBefore = $aOldAfter = [];
            $aOB = $this->_group('old', $t, $aOldBefore);
            $aOA = $this->_group('old', $t, $aOldAfter);
            $aNB = $this->_group('new', $t, $aNewBefore);
            $aNA = $this->_group('new', $t, $aNewAfter);

            $aTouched = [];
            foreach ([[$aOB, $aOA], [$aNB, $aNA]] as [$aB, $aA])
                foreach (array_unique(array_merge(array_keys($aB), array_keys($aA))) as $k)
                    if (($aB[$k] ?? null) != ($aA[$k] ?? null))
                        $aTouched[$k] = true;

            foreach (array_keys($aTouched) as $k) {
                // A row the old release never had is there as the new release had it before this
                // file: an earlier baseline added it.
                $aOld = $aOA[$k] ?? $aNB[$k] ?? [];
                $aNew = $aNA[$k] ?? [];
                if ($aOld == $aNew)
                    continue;
                if ($aKey && count($aOld) <= 1 && count($aNew) <= 1) {
                    $aMatch = array_intersect_key($aNew[0] ?? $aOld[0], array_flip($aKey));
                    if (!$aOld) {
                        $aResult[$sScope]['rows'][] = $this->_insert($t, $aNew[0], $aMatch);
                    }
                    else if (!$aNew) {
                        $aResult[$sScope]['delete'][] = $this->_delete($t, $aMatch);
                    }
                    else {
                        foreach ($aNew[0] as $c => $v) {
                            if ($v === $aOld[0][$c])
                                continue;
                            $s = in_array($c, self::APP_COLUMNS, true) && $sScope !== 'app' ? 'app' : $sScope;
                            $aResult[$s]['rows'][] = "UPDATE `$t` SET `$c` = " . $this->_value($v) . ' WHERE ' . $this->_where($aMatch + [$c => $aOld[0][$c]]) . ';';
                        }
                    }
                    continue;
                }
                if ($aKey) {
                    // Several rows under one key: they go and come again, as the new release has them.
                    $aMatch = array_intersect_key($aNew[0] ?? $aOld[0], array_flip($aKey));
                    $aResult[$sScope]['rows'][] = $this->_delete($t, $aMatch);
                    foreach ($aNew as $aRow)
                        $aResult[$sScope]['rows'][] = "INSERT INTO `$t` (`" . implode('`, `', array_keys($aRow)) . '`) VALUES (' . implode(', ', array_map([$this, '_value'], $aRow)) . ');';
                    continue;
                }
                // No key: whole rows go and come.
                $aOldJson = array_map('json_encode', $aOld);
                $aNewJson = array_map('json_encode', $aNew);
                foreach (array_diff($aOldJson, $aNewJson) as $s)
                    $aResult[$sScope]['delete'][] = $this->_delete($t, json_decode($s, true), true);
                foreach (array_diff($aNewJson, $aOldJson) as $s) {
                    $aRow = json_decode($s, true);
                    $aResult[$sScope]['rows'][] = $this->_insert($t, $aRow, $aRow);
                }
            }
        }
        return $aResult;
    }

    /**
     * Tables in the order their rows can be written: a table that another one refers to (REFS)
     * first, so a new row is there before a row that points to it. Deletions run in reverse.
     */
    public static function refOrder(array $aTables): array
    {
        $aResult = [];
        $fVisit = function (string $t, array $aPath) use (&$fVisit, &$aResult, $aTables) {
            if (isset($aResult[$t]) || isset($aPath[$t]))
                return;
            $aPath[$t] = true;
            foreach (self::REFS as $sColumn => $sTarget)
                if (strpos($sColumn, "$t.") === 0 && $sTarget !== $t && in_array($sTarget, $aTables, true))
                    $fVisit($sTarget, $aPath);
            $aResult[$t] = true;
        };
        foreach ($aTables as $t)
            $fVisit($t, []);
        return array_keys($aResult);
    }

    protected function _columnDefinition(array $r): string
    {
        $s = $r['COLUMN_TYPE'] . ($r['IS_NULLABLE'] === 'YES' ? ' NULL' : ' NOT NULL');
        if ($r['COLUMN_DEFAULT'] !== null && $r['COLUMN_DEFAULT'] !== 'NULL')
            $s .= ' DEFAULT ' . (preg_match("/^'|^[0-9.-]+$|^current_timestamp/i", $r['COLUMN_DEFAULT']) ? $r['COLUMN_DEFAULT'] : $this->_oPdo->quote($r['COLUMN_DEFAULT']));
        else if ($r['IS_NULLABLE'] === 'YES')
            $s .= ' DEFAULT NULL';
        if (($sExtra = trim(str_ireplace(['auto_increment', 'DEFAULT_GENERATED'], '', $r['EXTRA']))) !== '')
            $s .= " $sExtra";
        return $s;
    }

    /**
     * Schema changes of a table between the releases: [add => [php], drop => [php]].
     */
    public function schema(string $sTable): array
    {
        $aOld = $this->_aSchema['old'][$sTable] ?? null;
        $aNew = $this->_aSchema['new'][$sTable] ?? null;
        $aResult = ['add' => [], 'drop' => []];
        if ($aNew === null) {
            $aResult['drop'][] = "BxDolMigrationsHelper::sql('DROP TABLE IF EXISTS `$sTable`;');";
            return $aResult;
        }
        if ($aOld === null) {
            $aResult['add'][] = 'BxDolMigrationsHelper::sql(' . var_export(preg_replace('/^CREATE TABLE/', 'CREATE TABLE IF NOT EXISTS', $aNew['create']) . ';', true) . ');';
            return $aResult;
        }
        $sPrev = '';
        foreach ($aNew['columns'] as $c => $r) {
            $sDef = $this->_columnDefinition($r);
            if (!isset($aOld['columns'][$c]))
                $aResult['add'][] = "BxDolMigrationsHelper::addColumn('$sTable', '$c', " . var_export($sDef . ($sPrev !== '' ? " AFTER `$sPrev`" : ' FIRST'), true) . ');';
            else if ($this->_columnDefinition($aOld['columns'][$c]) !== $sDef)
                $aResult['add'][] = 'BxDolMigrationsHelper::sql(' . var_export("ALTER TABLE `$sTable` MODIFY `$c` $sDef;", true) . ');';
            $sPrev = $c;
        }
        foreach (array_diff_key($aOld['columns'], $aNew['columns']) as $c => $r)
            $aResult['drop'][] = "BxDolMigrationsHelper::dropColumn('$sTable', '$c');";
        foreach ($aNew['indexes'] ?? [] as $i => $r) {
            $o = $aOld['indexes'][$i] ?? null;
            if ($i === 'PRIMARY' || ($o !== null && $o['cols'] === $r['cols'] && $o['NON_UNIQUE'] === $r['NON_UNIQUE'] && $o['INDEX_TYPE'] === $r['INDEX_TYPE']))
                continue;
            if ($o !== null)
                $aResult['add'][] = "BxDolMigrationsHelper::dropIndex('$sTable', '$i');";
            $sType = $r['INDEX_TYPE'] === 'FULLTEXT' ? 'FULLTEXT' : (!$r['NON_UNIQUE'] ? 'UNIQUE' : '');
            $aResult['add'][] = "BxDolMigrationsHelper::addIndex('$sTable', '$i', " . var_export(explode(',', $r['cols']), true) . ", '$sType');";
        }
        foreach (array_diff_key($aOld['indexes'] ?? [], $aNew['indexes'] ?? []) as $i => $r)
            if ($i !== 'PRIMARY')
                $aResult['drop'][] = "BxDolMigrationsHelper::dropIndex('$sTable', '$i');";
        return $aResult;
    }

    /**
     * How a database differs from fold_new (left by an earlier run), table by table and row by row.
     *
     * @return list<string>
     */
    public function diffFinal(string $sDb): array
    {
        $this->_aSchema['new'] = $this->_readSchema('fold_new');
        $this->_aSchema[$sDb] = $this->_readSchema($sDb);
        $aResult = [];
        foreach ($this->_aSchema['new'] as $t => $aNew) {
            // Not set up by install SQL: the ledger, strings and modules come from the installer,
            // the alerts log from running UNA.
            if (preg_match('/^(sys_migrations|sys_localization_.*|sys_modules|sys_alerts_log)$/', $t))
                continue;
            if (!isset($this->_aSchema[$sDb][$t])) {
                $aResult[] = "$t: missing";
                continue;
            }
            foreach ($aNew['columns'] as $c => $r)
                if (!isset($this->_aSchema[$sDb][$t]['columns'][$c]))
                    $aResult[] = "$t.$c: missing";
                else if ($this->_columnDefinition($this->_aSchema[$sDb][$t]['columns'][$c]) !== $this->_columnDefinition($r))
                    $aResult[] = "$t.$c: " . $this->_columnDefinition($this->_aSchema[$sDb][$t]['columns'][$c]) . ' instead of ' . $this->_columnDefinition($r);
            foreach ($aNew['indexes'] ?? [] as $i => $r)
                if (($this->_aSchema[$sDb][$t]['indexes'][$i]['cols'] ?? null) !== $r['cols'])
                    $aResult[] = "$t index $i: " . ($this->_aSchema[$sDb][$t]['indexes'][$i]['cols'] ?? 'missing') . " instead of {$r['cols']}";
            $this->_oPdo->exec('USE `fold_new`');
            $aA = $this->_group('new', $t, $this->_rows($t));
            $this->_oPdo->exec("USE `$sDb`");
            $aB = $this->_group($sDb, $t, $this->_rows($t));
            foreach (array_unique(array_merge(array_keys($aA), array_keys($aB))) as $k)
                if (($aA[$k] ?? null) != ($aB[$k] ?? null))
                    $aResult[] = "$t $k: " . (isset($aB[$k]) ? json_encode($aB[$k], JSON_UNESCAPED_UNICODE) : 'missing') . ' instead of ' . (isset($aA[$k]) ? json_encode($aA[$k], JSON_UNESCAPED_UNICODE) : 'none');
        }
        foreach (array_diff_key($this->_aSchema[$sDb], $this->_aSchema['new']) as $t => $x)
            if (!preg_match('/^(sys_migrations|test_)/', $t))
                $aResult[] = "$t: not in a new site";
        return $aResult;
    }

    /**
     * Everything the install SQL changes, by folder and scope:
     * [folder][scope] => [schema_add => [], rows => [], delete => [], schema_drop => []]
     */
    public function compare(): array
    {
        $aResult = [];
        $aSeen = [];
        foreach (['new', 'old'] as $sSide) {
            foreach ($this->_aOrder[$sSide] ?? [] as $sLabel => $aTables) {
                [$sFolder, $sScope] = $this->_aFolders[$sSide][$sLabel];
                foreach ($aTables as $t) {
                    if (isset($aSeen[$t]))
                        continue;
                    $aSeen[$t] = true;
                    $a = $this->schema($t);
                    // Table changes are install, whichever file made the table.
                    foreach (['add' => 'schema_add', 'drop' => 'schema_drop'] as $k => $sPart)
                        foreach ($a[$k] as $s)
                            $aResult[$sFolder]['install'][$sPart][] = $s;
                }
                if ($sSide === 'old' && isset($this->_aOrder['new'][$sLabel]))
                    continue;
                foreach ($this->rows($sLabel, $sScope) as $s => $aParts)
                    foreach ($aParts as $sPart => $aStatements)
                        foreach ($aStatements as $sStatement)
                            $aResult[$sFolder][$s][$sPart][] = $sStatement;
            }
        }
        return $aResult;
    }
}

/**
 * The strings the .xml migrations of a folder leave, by language and category, per item 19:
 * in the order of the files, the last operation on a key wins; a key added and then deleted is
 * only deleted, one deleted and added again only added. Deletions go to English.
 *
 * @param list<string> $aPaths .xml files in id order
 * @return array<string, array{name: string, flag: string, title: string, category: string, add: array, upd: array, del: array}>
 */
function foldStrings(array $aPaths): array
{
    $aResult = [];
    foreach ($aPaths as $sPath) {
        $sXml = (string)file_get_contents($sPath);
        $a = BxDolMigrations::readLanguageFile($sXml);
        $oXml = simplexml_load_string($sXml);
        $sGroup = $a['name'] . '|' . $a['category'];
        $aResult[$sGroup] = $aResult[$sGroup] ?? ['name' => $a['name'], 'flag' => (string)$oXml['flag'], 'title' => (string)$oXml['title'], 'category' => $a['category'], 'add' => [], 'upd' => [], 'del' => []];
        $g = &$aResult[$sGroup];
        foreach ($a['del'] as $k) {
            unset($g['add'][$k], $g['upd'][$k]);
            $g['del'][$k] = true;
        }
        foreach ($a['add'] as $k => $v) {
            unset($g['del'][$k], $g['upd'][$k]);
            $g['add'][$k] = $v;
        }
        foreach ($a['upd'] as $k => $v) {
            if (isset($g['add'][$k]))
                $g['add'][$k] = $v;
            else
                $g['upd'][$k] = $v;
        }
        unset($g);
    }

    $aDel = [];
    foreach ($aResult as $sGroup => $g) {
        if ($g['name'] !== 'en' && $g['del']) {
            $aDel += $g['del'];
            $aResult[$sGroup]['del'] = [];
        }
    }
    if ($aDel) {
        $sEn = null;
        foreach ($aResult as $sGroup => $g)
            if ($g['name'] === 'en' && $sEn === null)
                $sEn = $sGroup;
        if ($sEn === null)
            $aResult[$sEn = 'en|'] = ['name' => 'en', 'flag' => 'gb', 'title' => 'English', 'category' => '', 'add' => [], 'upd' => [], 'del' => []];
        $aResult[$sEn]['del'] += $aDel;
    }
    foreach ($aResult as $sGroup => $g)
        if (!$g['add'] && !$g['upd'] && !$g['del'])
            unset($aResult[$sGroup]);
    ksort($aResult);
    return $aResult;
}

function foldXml(array $g): string
{
    $fCdata = function (string $s): string {
        return '<![CDATA[' . str_replace(']]>', ']]]]><![CDATA[>', $s) . ']]>';
    };
    $s = '<resources name="' . htmlspecialchars($g['name']) . '" flag="' . htmlspecialchars($g['flag']) . '" title="' . htmlspecialchars($g['title']) . '"'
        . ($g['category'] !== '' ? ' category="' . htmlspecialchars($g['category']) . '"' : '') . ">\n";
    foreach (array_keys($g['del']) as $k)
        $s .= '    <string_del name="' . htmlspecialchars($k) . "\"></string_del>\n";
    foreach ($g['add'] as $k => $v)
        $s .= '    <string_add name="' . htmlspecialchars($k) . '">' . $fCdata($v) . "</string_add>\n";
    foreach ($g['upd'] as $k => $v)
        $s .= '    <string_upd name="' . htmlspecialchars($k) . '">' . $fCdata($v) . "</string_upd>\n";
    return $s . "</resources>\n";
}

/** The code of a .php migration, to run inside a baseline. */
function foldPhpCode(string $sPath): string
{
    $s = (string)file_get_contents($sPath);
    $s = preg_replace('/^<\?php\s+defined\([^)]*\)\s+or\s+die\([^)]*\);\s*/', '', $s);
    $s = preg_replace('/^\/\*.*?\*\/\s*/s', '', $s);
    $s = preg_replace('/\?>\s*$/', '', $s);
    $sId = pathinfo($sPath, PATHINFO_FILENAME);
    $sBody = preg_replace('/^(?=.)/m', '    ', rtrim($s));
    return "// $sId\n\$mixedResult = (static function () {\n$sBody\n})();\nif (is_callable(\$mixedResult))\n    \$mixedResult = \$mixedResult();\nif (\$mixedResult === false)\n    throw new RuntimeException('$sId returned false');\n";
}

// ---- main ----

$aOpt = ['dsn' => 'mysql:host=mysql;charset=utf8mb4', 'user' => 'root', 'pass' => 'root', 'new' => '.', 'date' => date('Ymd'), 'write' => false, 'out' => '', 'check' => ''];
for ($i = 1; $i < $argc; $i++) {
    if ($argv[$i] === '--write')
        $aOpt['write'] = true;
    else if (preg_match('/^--(dsn|user|pass|old|new|release|from|date|out|check)$/', $argv[$i], $m))
        $aOpt[$m[1]] = $argv[++$i] ?? '';
    else
        exit("fold.php: unknown argument {$argv[$i]}\n");
}
foreach (['old', 'release', 'from'] as $s)
    if (empty($aOpt[$s]))
        exit("fold.php: --$s is required\n");
if (!preg_match('/^\d{8}$/', $aOpt['date']))
    exit("fold.php: --date is YYYYMMDD\n");

define('BX_DOL', 1);
require_once __DIR__ . '/../../inc/classes/BxDolMigrations.php';

$sNew = rtrim($aOpt['new'], '/');
$sOld = rtrim($aOpt['old'], '/');
$sRelease = strtolower(preg_replace('/[^A-Za-z0-9]+/', '_', $aOpt['release']));
$sTag = '_baseline_' . $sRelease;

$oFold = new Fold(new PDO($aOpt['dsn'], $aOpt['user'], $aOpt['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]), $aOpt);
if ($aOpt['check'] !== '') {
    // --check <db>: how a database differs from a new site of the release, which `load` made.
    $aDiff = $oFold->diffFinal($aOpt['check']);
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

$iFiles = 0;
$aWritten = [];
foreach ($aFolders as $sFolder) {
    $aCovered = [];
    $aNewPhp = [];
    $aNewXml = [];
    foreach (is_dir("$sNew/$sFolder") ? BxDolMigrations::readFolder("$sNew/$sFolder") : [] as $sId => $aFile) {
        if (BxDolMigrations::baselineRelease($sId) !== '' && $aFile['covers'])
            continue; // an earlier release's baseline stays
        $aCovered[$sId] = $aFile;
        if (is_file("$sOld/$sFolder/{$aFile['name']}"))
            continue; // the previous release had it
        if ($aFile['type'] === 'php')
            // A file without a scope: install when it changes tables or is common, enable otherwise.
            $aNewPhp[$aFile['kind'] !== '' ? $aFile['kind'] : ($sFolder === 'migrations' || preg_match(BxDolMigrations::TABLE_CHANGE_PATTERN, (string)file_get_contents($aFile['path'])) ? 'install' : 'enable')][] = $aFile['path'];
        else if ($aFile['type'] === 'xml')
            $aNewXml[] = $aFile['path'];
    }
    $aParts = $aSql[$sFolder] ?? [];
    if (!$aCovered && !$aParts)
        continue;

    $sCovers = implode(' ', array_keys($aCovered));
    $iNn = 0;
    $aOut = [];
    foreach (['install', 'enable', 'app'] as $sScope) {
        $p = $aParts[$sScope] ?? [];
        $aPhp = $aNewPhp[$sScope] ?? [];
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
    foreach (foldStrings($aNewXml) as $g) {
        $sLang = $g['name'];
        $s = "<?xml version=\"1.0\" encoding=\"utf-8\"?>\n<!-- UNA-Migration-Min-System-Version: {$aOpt['from']} -->\n<!-- UNA-Migration-Scope: install -->\n"
            . ($sCovers !== '' ? '<!-- ' . BxDolMigrations::META_COVERS . ": $sCovers -->\n" : '') . foldXml($g);
        $sCat = $g['category'] !== '' ? '_' . strtolower(preg_replace('/[^A-Za-z0-9]+/', '_', $g['category'])) : '';
        // Several categories in one folder: the category's slug before the language keeps names apart.
        $aOut[sprintf('%s%02d_install%s%s_%s.xml', $aOpt['date'], $iNn++, $sTag, $sCat, $sLang)] = $s;
    }
    if (!$aOut && $aCovered) {
        $aOut[sprintf('%s%02d_install%s.sql', $aOpt['date'], $iNn++, $sTag)] = "-- UNA-Migration-Min-System-Version: {$aOpt['from']}\n-- UNA-Migration-Scope: install\n-- "
            . BxDolMigrations::META_COVERS . ": $sCovers\n-- {$aOpt['from']} to {$aOpt['release']}: the install SQL of the two releases is the same here.\n\nDO 0;\n";
    }
    if ($iNn > 100)
        exit("fold.php: $sFolder needs $iNn baselines, more than one date holds\n");

    foreach ($aOut as $sName => $s) {
        $aWritten[] = "$sFolder/$sName";
        if ($aOpt['write'])
            file_put_contents("$sNew/$sFolder/$sName", $s);
        else if ($aOpt['out'] !== '') {
            @mkdir("{$aOpt['out']}/$sFolder", 0777, true);
            file_put_contents("{$aOpt['out']}/$sFolder/$sName", $s);
        }
        else
            echo "== $sFolder/$sName (" . strlen($s) . " bytes)\n";
    }
    if ($aOpt['write'])
        foreach ($aCovered as $aFile)
            unlink($aFile['path']);
    $iFiles += count($aCovered);
}

foreach (array_keys($oFold->aWarnings) as $s)
    fwrite(STDERR, "warning: $s\n");
fwrite(STDERR, count($aWritten) . " baselines covering $iFiles files" . ($aOpt['write'] ? ' written; the files they cover are deleted' : ' (nothing written; add --write)') . "\n");
