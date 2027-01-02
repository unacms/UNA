<?php
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * What scripts/release/fold.php uses, apart so that tests can load it.
 */

defined('BX_DOL') or die('hack attempt');

class Fold
{
    /** Tables whose rows have no unique key of their own, with the columns that name a row. */
    public const KEYS = [
        // The Homepage group is seeded with UNIX_TIMESTAMP() on each install.
        'bx_messenger_groups' => ['module', 'url'],
        'sys_acl_actions' => ['Module', 'Name'],
        // Only the id is unique: the seeds are told apart by what they are. A copy made in Studio keeps
        // those and has duplicate = 1, so `duplicate` in the key leaves the site's copies alone.
        'sys_agents_models' => ['type', 'model', 'duplicate'],
        'sys_agents_vector_store' => ['type', 'title', 'duplicate'],
        'sys_agents_tools' => ['type', 'title', 'duplicate'],
        'sys_cron_jobs' => ['name'],
        'sys_email_templates' => ['Name'],
        'sys_injections' => ['name'],
        'sys_menu_items' => ['set_name', 'module', 'name'],
        // Not the id: modules pick a random one on every install.
        'sys_menu_templates' => ['template', 'title'],
        'sys_objects_rss' => ['object'],
        // BxDolSearch::getSections keys sections by name. Order depends on which modules ran first.
        'sys_objects_search' => ['ObjectName'],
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
        'sys_agents_agents.model_id' => 'sys_agents_models',
        'sys_agents_agents.vector_store_id' => 'sys_agents_vector_store',
        'sys_agents_vector_store.embedding_provider_id' => 'sys_agents_models',
        'sys_menu_items.parent_id' => 'sys_menu_items',
        'sys_objects_menu.template_id' => 'sys_menu_templates',
        'sys_alerts.handler_id' => 'sys_alerts_handlers',
        'sys_objects_page.layout_id' => 'sys_pages_layouts',
        'sys_pages_layout_columns.layout_id' => 'sys_pages_layouts',
        'sys_std_roles_actions2roles.role_id' => 'sys_std_roles',
        'sys_std_roles_actions2roles.action_id' => 'sys_std_roles_actions',
        'sys_recommendation_criteria.object_id' => 'sys_objects_recommendation',
        'sys_std_pages_widgets.page_id' => 'sys_std_pages',
        'sys_std_pages_widgets.widget_id' => 'sys_std_widgets',
        'sys_std_widgets.page_id' => 'sys_std_pages',
    ];

    /** Columns that belong to the apps: a change to them goes to the app baseline. */
    public const APP_COLUMNS = ['active_api', 'config_api'];

    /**
     * Columns whose changed value is not carried to a site that has the row. Their values are positions the
     * install order hands out (every module that comes before another shifts the others), and a site sorts
     * its own menus, blocks and settings. A row that is new still comes with its order. The tables of
     * ORDER_TABLES are the exception.
     */
    public const SKIPPED_COLUMNS = ['order'];

    /**
     * Tables whose changed `order` is carried to a site that has the row, as an UPDATE guarded by the old
     * value (so a site's own sorting stays). For every other table SKIPPED_COLUMNS applies.
     */
    public const ORDER_TABLES = [
        'bx_reputation_levels',
        'bx_reminders_types',
        'bx_payment_providers_options',
        'bx_notifications_settings',
        'sys_std_roles',
        'sys_preloader',
        'sys_pages_content_placeholders',
        'sys_pages_design_boxes',
        'sys_pages_types',
        'sys_transcoder_filters',
        'sys_grid_actions',
        'sys_grid_fields',
        'sys_menu_items',
        'sys_form_pre_values',
        'sys_form_display_inputs',
        'sys_privacy_groups',
        'sys_acl_levels',
        'sys_options',
        'sys_objects_file_handlers',
    ];

    /**
     * Rows whose column the operator chooses, table => [the row's key value => [columns]]: the update channel, the
     * splash on or off, whether accounts need a profile. A baseline never writes a changed install default over
     * them, not even where the site still has the old default: a site that chose that value looks like one that
     * never changed it. The new default is for new sites. Only a table with a one-column key is listed.
     * A change of a default that the migrations did write to updated sites (an UPDATE ... WHERE the old value) is
     * not listed here: the baseline carries it like they did. When a release changes a default that a
     * member's or admin's choice may hold, look at its migrations before you list it.
     */
    public const KEEP_VALUES = [
        'sys_options' => [
            'sys_upgrade_channel' => ['value'],
            'sys_site_splash_enabled' => ['value'],
            'sys_account_require_profile' => ['value'],
            // Updated sites keep their icon set, htmx off and the Jitsi server they have (the migration turns the
            // calls off and leaves the server). Icon names follow the release on every site, whatever its icon set.
            'sys_iconset_default' => ['value'],
            'bx_artificer_use_htmx' => ['value'],
            'bx_messenger_jitsi_server' => ['value'],
        ],
    ];

    /**
     * New rows whose value on a site that updates is not the one a new install gets: table => [the row's key
     * value => [column => value]]. A value is a string, or ['sql' => 'EXPRESSION'] for one the database works out
     * when the baseline runs. The migrations of the release gave an updated site these values on purpose (the old
     * behaviour of its header, files that were already there), and the baseline has to give the same. It
     * applies only when the baseline inserts the row. Keep what belongs to the release being folded; entries for
     * rows an earlier release already had do nothing and can go.
     */
    public const UPGRADE_VALUES = [
        'sys_options' => [
            // Editor files uploaded before the update keep opening by links without a signature.
            'sys_transcoder_unsigned_before' => ['value' => ['sql' => 'UNIX_TIMESTAMP()']],
            // The headers of updated sites keep their look: the new defaults (start, site, visitor) are for new sites.
            'sys_header_align_standard_visitor' => ['value' => 'center'],
            'sys_header_menu_standard_visitor' => ['value' => 'main'],
            'sys_header_toolbar_standard_visitor' => ['value' => 'member'],
            'sys_header_toolbar_application_visitor' => ['value' => 'member'],
        ],
    ];

    /**
     * Tables whose rows have fixed ids that the code or the install SQL refers to by number
     * (BX_MENU_TEMPLATE_TILES in inc/design.inc.php is 37), table => the first id allocated to modules.
     * Older releases chose module ids randomly. New installs use AUTO_INCREMENT from that limit.
     * A baseline keeps ids below the limit and refers to them by number. Other rows are found by key.
     */
    public const FIXED_IDS = [
        'sys_menu_templates' => 1000,
    ];

    /**
     * Pages whose blocks and layout an admin arranges by hand and a baseline never rearranges: the home page and the
     * dashboard. On an updated site a baseline
     * - adds a block the release brought (the row is new, `object` is one of these pages) as an INSERT ... WHERE NOT
     *   EXISTS with `active` 0, so the admin switches it on and places it as it suits the site;
     * - never changes or deletes a block the site has (no UPDATE, no DELETE, also when its key several rows share
     *   went and came again), and never changes the page's `layout_id`.
     * `active` and `active_api` of a block the baseline adds are always 0; the apps' `config_api` of it goes to the app baseline, as for any row.
     * The template blocks (`object` = '', the catalog of Studio) are not pages, they follow the common rules.
     */
    public const KEPT_PAGES = ['sys_home', 'sys_dashboard'];

    /**
     * .php migrations of the release whose code runs in a baseline of its own, after the one with the rows (by id, the
     * file name without its extension). The rows of a baseline are guarded by the value the previous release had:
     * a migration that rewrites that value first (a REPLACE inside a default) leaves them nothing to find. Run after the
     * rows, it finds the new default untouched, and the rewrite changes only what the operator edited. The others run
     * before the rows, as they did when they were written. Keep what belongs to the release being folded.
     */
    public const PHP_AFTER_ROWS = [
        '2026112382_splash_site_description',
    ];

    /** Whether the code of a .php migration goes in the baseline that runs after the rows (PHP_AFTER_ROWS). */
    public static function runsAfterRows(string $sPath): bool
    {
        return in_array(pathinfo($sPath, PATHINFO_FILENAME), self::PHP_AFTER_ROWS, true);
    }

    /**
     * Tables where an updated site has to end up with what the migrations gave it. fold.php --check <db> --against
     * <db of the migrations> compares only these: the settings and the menu templates, where the migrations
     * deliberately differ from install SQL (see KEEP_VALUES, UPGRADE_VALUES, FIXED_IDS).
     */
    public const SITE_TABLES = ['sys_options', 'sys_menu_templates'];

    /** Install times of the scratch databases differ by seconds between two loads of the same SQL. */
    public const TIME_JITTER = 3600;

    protected const SCOPES = ['install', 'enable', 'app'];

    /**
     * What the {markers} of addon.sql (the admin's name and password, the site's title, the time
     * of the install) become in the scratch databases. They are different on every site, so a row
     * that holds this is left out of the comparison, and no baseline carries it.
     */
    public const PLACEHOLDER = '__placeholder__';

    /**
     * Tables whose rows the install SQL writes but a baseline never carries: the installer and
     * the updater own them, and their values (install times, versions) are of the run, not of
     * the release. Their columns and indexes are still compared.
     * `sys_pages_wiki_blocks` is the wiki text of the blocks: it belongs to the site (members edit it) and
     * refers to `sys_pages_blocks`.`id`, which is different on every site, so no id of a scratch database
     * can be written into a migration.
     */
    public const SKIPPED_ROWS = ['sys_modules', 'sys_pages_wiki_blocks'];

    /**
     * Columns that are a time of the run (`sys_pages_blocks`.`text_updated` is when a wiki block's text was
     * last saved) and differ on every site: their change is never carried, whatever the distance in time.
     */
    public const TIME_COLUMNS = ['text_updated'];

    protected PDO $_oPdo;
    protected array $_aOpt;
    /** [old|new][label] => [table => [before rows, after rows]] */
    protected array $_aEffects = [];
    /** [json of a key] => true: blocks of KEPT_PAGES that took the place of a block of the sites, see _pairKeptBlocks() */
    protected array $_aTakenBlocks = [];
    /** [old|new][label] => list of tables in the order the file first writes to them */
    protected array $_aOrder = [];
    /** [old|new][label] => folder of migrations, relative to the tree */
    protected array $_aFolders = [];
    /** [old|new][table] => schema */
    protected array $_aSchema = [];
    /** [old|new][table] => the ENGINE its CREATE TABLE in the install SQL names */
    protected array $_aEngines = [];
    /** [old|new][table] => [id => natural key] */
    protected array $_aIds = [];
    /** [old|new][label] => statements that fold can't read, see unsupported() */
    protected array $_aUnsupported = [];
    /**
     * Things fold can't decide or generate, each a message: the person who folds writes those
     * changes by hand (or asks an AI to). fold.php refuses --write while there are any, unless
     * told with --accept-warnings.
     */
    public array $aWarnings = [];
    /** Notes that need no action: a statement that fails the same way in both releases changes nothing. */
    public array $aNotes = [];
    /** [old|new][message] => true: statements of the install SQL that failed */
    protected array $_aErrors = [];

    public function __construct(PDO $oPdo, array $aOpt)
    {
        $this->_oPdo = $oPdo;
        $this->_aOpt = $aOpt;
    }

    // ---- loading ----

    /** Statements of an install file, split the way BxDolDb::executeSQL() does. */
    public static function statements(string $sPath): array
    {
        if (is_dir($sPath)) {
            $aFiles = glob($sPath . '/*.sql');
            if (!$aFiles)
                throw new RuntimeException("Missing split SQL in $sPath");
            sort($aFiles, SORT_STRING);
            return array_merge(...array_map([self::class, 'statements'], $aFiles));
        }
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

    /** Whether any of the rows holds a value that came from a {marker} of addon.sql. */
    public static function hasPlaceholder(array $aRows): bool
    {
        foreach ($aRows as $aRow)
            foreach ($aRow as $v)
                if (is_string($v) && strpos($v, self::PLACEHOLDER) !== false)
                    return true;
        return false;
    }

    /**
     * A statement without its quoted strings and comments: they hold text, not table names
     * ("UPDATE existing content" in a description is no statement on a table `existing`).
     * Quoted identifiers stay as they are. One pass, left to right, so an apostrophe in a comment
     * or a comment mark in a string does not start the wrong one.
     */
    public static function withoutLiterals(string $sSql): string
    {
        $s = preg_replace(
            '~`[^`]*`(*SKIP)(*FAIL)|\'(?:[^\'\\\\]|\\\\.|\'\')*\'|"(?:[^"\\\\]|\\\\.|"")*"|/\*.*?\*/|(?:--\s|#)[^\n]*~s',
            ' ',
            $sSql
        );
        return $s ?? $sSql;
    }

    /** Tables a statement writes to. */
    public static function tables(string $sSql): array
    {
        $sSql = self::withoutLiterals($sSql);
        preg_match_all('/\b(?:INSERT\s+(?:IGNORE\s+)?INTO|REPLACE\s+INTO|UPDATE(?:\s+IGNORE)?|DELETE\s+(?:\w+\s+)?FROM|CREATE\s+TABLE(?:\s+IF\s+NOT\s+EXISTS)?|ALTER\s+TABLE|DROP\s+TABLE(?:\s+IF\s+EXISTS)?|TRUNCATE(?:\s+TABLE)?)\s+`?(\w+)`?/i', $sSql, $m);
        return array_values(array_unique($m[1]));
    }

    /** Tables whose rows a statement writes to (not their structure). */
    public static function writes(string $sSql): array
    {
        // `ON DUPLICATE KEY UPDATE col` is not an UPDATE of a table.
        $sSql = self::withoutLiterals($sSql);
        preg_match_all('/\b(?:INSERT\s+(?:IGNORE\s+)?INTO|REPLACE\s+INTO|(?<!KEY\s)UPDATE(?:\s+IGNORE)?|DELETE\s+(?:\w+\s+)?FROM)\s+`?(\w+)`?/i', $sSql, $m);
        return array_values(array_unique($m[1]));
    }

    /**
     * What a statement is when fold can't carry its effect to a baseline: a view, trigger,
     * procedure, function or event, a renamed table, a prepared statement, or one that names no
     * table fold knows (CREATE INDEX, GRANT and so on). Null for a statement it reads.
     */
    public static function unsupported(string $sSql): ?string
    {
        if (preg_match('/^\s*(?:CREATE|DROP|ALTER)\s+(?:OR\s+REPLACE\s+)?(?:DEFINER\s*=\s*\S+\s+)?(?:ALGORITHM\s*=\s*\w+\s+)?(?:SQL\s+SECURITY\s+\w+\s+)?(VIEW|TRIGGER|PROCEDURE|FUNCTION|EVENT)\b/i', $sSql, $m))
            return strtoupper($m[1]);
        if (preg_match('/^\s*(RENAME\s+TABLE|DEALLOCATE\s+PREPARE|PREPARE|EXECUTE|CALL)\b/i', $sSql, $m))
            return strtoupper(preg_replace('/\s+/', ' ', $m[1]));
        if (!self::tables($sSql) && !preg_match('/^\s*(?:SET|USE|SELECT|DO|START|BEGIN|COMMIT|LOCK|UNLOCK)\b/i', $sSql))
            return 'a statement of a kind it does not read';
        return null;
    }

    /**
     * Install files of a tree in the order a new site runs them: label => [path, folder, scope].
     */
    public static function files(string $sTree): array
    {
        $aResult = [];
        // Keep one logical source across the split so old and new effects have the same label.
        if (is_dir("$sTree/install/sql/system")) {
            if (is_file("$sTree/install/sql/system.sql"))
                throw new RuntimeException("Two system SQL sources");
            $aResult['system/system.sql'] = ["$sTree/install/sql/system", 'migrations', 'install'];
        }
        // addon.sql is what the installer runs after system.sql, with the site's own values in {markers}.
        foreach (['system.sql', 'addon.sql', 'sys-alerts-desc.sql'] as $s)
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
            if ($sLabel === 'system/addon.sql')
                $aStatements = preg_replace('/\{[a-z_]+\}/', "'" . self::PLACEHOLDER . "'", $aStatements);
            $aTables = [];
            foreach ($aStatements as $s) {
                if (self::unsupported($s) !== null) {
                    $this->_aUnsupported[$sSide][$sLabel][] = $s;
                    continue;
                }
                foreach (self::tables($s) as $t)
                    $aTables[$t] = true;
                if (($aEngine = self::declaredEngine($s)) !== null)
                    $this->_aEngines[$sSide][$aEngine[0]] = $aEngine[1];
            }
            $aBefore = [];
            foreach (array_keys($aTables) as $t)
                $aBefore[$t] = $this->_rows($t);
            foreach ($aStatements as $s) {
                try {
                    $this->_oPdo->exec(str_replace('{db_name}', $sDb, $s));
                }
                catch (PDOException $e) {
                    // Told apart in compare(): the same error in both releases changes nothing.
                    $this->_aErrors[$sSide]["$sLabel: " . $e->getMessage()] = true;
                }
            }
            foreach (array_keys($aTables) as $t)
                $this->_aEffects[$sSide][$sLabel][$t] = [$aBefore[$t], $this->_rows($t)];
            $this->_aOrder[$sSide][$sLabel] = array_keys($aTables);
            $this->_aFolders[$sSide][$sLabel] = [$sFolder, $sScope];
        }

        $this->_aSchema[$sSide] = $this->_readSchema($sDb, $this->_aEngines[$sSide] ?? []);
    }

    /**
     * [table, engine] when the statement is a CREATE TABLE that names its ENGINE, otherwise null.
     */
    public static function declaredEngine(string $sSql): ?array
    {
        $sSql = self::withoutLiterals($sSql);
        if (!preg_match('/^\s*CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?(\w+)`?/i', $sSql, $m))
            return null;
        if (!preg_match('/\)[^)]*\bENGINE\s*=\s*`?(\w+)/i', $sSql, $e))
            return null;
        return [$m[1], $e[1]];
    }

    /**
     * The CREATE TABLE of SHOW CREATE TABLE without what the server adds on its own: the
     * AUTO_INCREMENT counter, and the engine, charset and collation the site's connection decides.
     * A column keeps its own CHARACTER SET and COLLATE, and $sEngine is the ENGINE the install
     * SQL names ('' for none).
     */
    public static function createTable(string $sShow, string $sEngine = ''): string
    {
        $iEnd = strrpos($sShow, "\n)");
        if ($iEnd === false)
            return $sShow;
        $iEnd++;
        $sOptions = preg_replace('/\s*\b(?:AUTO_INCREMENT|ENGINE|(?:DEFAULT\s+)?(?:CHARSET|CHARACTER\s+SET)|(?:DEFAULT\s+)?COLLATE|PAGE_CHECKSUM|TRANSACTIONAL)\s*=\s*\w+/i', '', substr($sShow, $iEnd + 1));
        return substr($sShow, 0, $iEnd + 1) . ($sEngine !== '' ? " ENGINE=$sEngine" : '') . rtrim($sOptions);
    }

    protected function _readSchema(string $sDb, array $aEngines = []): array
    {
        $aResult = [];
        $q = $this->_oPdo->prepare('SELECT * FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? ORDER BY TABLE_NAME, ORDINAL_POSITION');
        $q->execute([$sDb]);
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r)
            $aResult[$r['TABLE_NAME']]['columns'][$r['COLUMN_NAME']] = $r;
        $q = $this->_oPdo->prepare('SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, INDEX_TYPE, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS cols, GROUP_CONCAT(CONCAT(COLUMN_NAME, IF(SUB_PART IS NULL, \'\', CONCAT(\'(\', SUB_PART, \')\'))) ORDER BY SEQ_IN_INDEX) AS parts FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? GROUP BY TABLE_NAME, INDEX_NAME, NON_UNIQUE, INDEX_TYPE');
        $q->execute([$sDb]);
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r)
            $aResult[$r['TABLE_NAME']]['indexes'][$r['INDEX_NAME']] = $r;
        foreach (array_keys($aResult) as $t) {
            $aResult[$t]['create'] = self::createTable((string)$this->_oPdo->query("SHOW CREATE TABLE `$sDb`.`$t`")->fetchColumn(1), $aEngines[$t] ?? '');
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
            if ($c === $aSchema['auto'] && !in_array($c, $this->key($sTable), true) && !self::isFixedId($sTable, $aRow[$c] ?? null))
                continue;
            $v = array_key_exists($c, $aRow) ? $aRow[$c] : self::defaultValue($r);
            if (($sTarget = self::REFS["$sTable.$c"] ?? null) !== null && (int)$v !== 0 && !self::isFixedId($sTarget, $v)) {
                $aIds = $this->_ids($sSide, $sTarget);
                if (isset($aIds[$v]))
                    $v = ['ref' => $sTarget, 'key' => $aIds[$v]];
                else
                    // Ids differ from site to site, so a number nobody can look up is written as it is, and is likely wrong.
                    $this->aWarnings["$sTable.$c = $v: no row of $sTarget has this id in the $sSide release, so the number goes into the SQL as it is, but ids differ between sites; point it at a row by its key, by hand"] = true;
            }
            $aResult[$c] = $v;
        }
        return $aResult;
    }

    /** Whether an id of a table is one of the fixed ids of FIXED_IDS, which a baseline keeps and refers to by number. */
    public static function isFixedId(string $sTable, $id): bool
    {
        return isset(self::FIXED_IDS[$sTable]) && $id !== null && (int)$id > 0 && (int)$id < self::FIXED_IDS[$sTable];
    }

    /**
     * A new row as an updated site gets it: the columns of UPGRADE_VALUES set, the others as a new site has them.
     * The row is found by the value of its key, and only a table with a one-column key is listed.
     */
    public function upgraded(string $sTable, array $aRow): array
    {
        $aKey = $this->key($sTable);
        if (!isset(self::UPGRADE_VALUES[$sTable]) || count($aKey) !== 1)
            return $aRow;
        return array_replace($aRow, array_intersect_key(self::UPGRADE_VALUES[$sTable][(string)($aRow[$aKey[0]] ?? '')] ?? [], $aRow));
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
        if (is_array($v) && isset($v['sql']))
            return $v['sql'];
        if (is_array($v)) {
            $sAuto = $this->_aSchema['new'][$v['ref']]['auto'] ?? 'id';
            // The first of the rows when a site has copied the one the key names.
            return "(SELECT `$sAuto` FROM (SELECT `$sAuto` FROM `{$v['ref']}` WHERE " . $this->_where($v['key']) . " ORDER BY `$sAuto` LIMIT 1) AS `ref`)";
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
            if (!isset($this->_aSchema['new'][$t]) || in_array($t, self::SKIPPED_ROWS, true))
                continue; // gone in the new release: the table goes; or its rows are not carried
            $aPending = ['dropped' => [], 'added' => []];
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
                if ($aOld == $aNew || self::hasPlaceholder($aOld) || self::hasPlaceholder($aNew))
                    continue;
                if ($t === 'sys_pages_blocks' && in_array(($aNew[0] ?? $aOld[0])['object'] ?? '', self::KEPT_PAGES, true)) {
                    $this->_keptBlock($aResult, $sScope, $aKey, $aOld, $aNew, isset($aOA[$k]), $aPending);
                    continue;
                }
                if ($aKey && count($aOld) <= 1 && count($aNew) <= 1) {
                    $aMatch = array_intersect_key($aNew[0] ?? $aOld[0], array_flip($aKey));
                    if (!$aOld) {
                        $aResult[$sScope]['rows'][] = $this->_insert($t, $this->upgraded($t, $aNew[0]), $aMatch);
                    }
                    else if (!$aNew) {
                        $aResult[$sScope]['delete'][] = $this->_delete($t, $aMatch);
                    }
                    else {
                        // A reference key can be an array. Only scalar keys name operator choices.
                        $mKey = reset($aMatch);
                        $aKeep = is_scalar($mKey) ? (self::KEEP_VALUES[$t][(string)$mKey] ?? []) : [];
                        foreach ($aNew[0] as $c => $v) {
                            if ($v === $aOld[0][$c] || self::isNoise($t, $c, $aOld[0][$c], $v))
                                continue;
                            if ($t === 'sys_objects_page' && $c === 'layout_id' && in_array($aNew[0]['object'] ?? '', self::KEPT_PAGES, true)) {
                                // The page keeps its layout: the blocks the admin placed in its cells stay where they are.
                                $this->aNotes["sys_objects_page {$aNew[0]['object']}: an updated site keeps its layout (Fold::KEPT_PAGES)"] = true;
                                continue;
                            }
                            if (in_array($c, $aKeep, true)) {
                                // Nothing to write, but somebody changed an install default: it is for new sites only.
                                $this->aNotes["$t.$c of " . json_encode($aMatch, JSON_UNESCAPED_UNICODE) . ' is ' . self::shorten($aOld[0][$c]) . ' in the old release and ' . self::shorten($v) . ' in the new one; an updated site keeps its own value (Fold::KEEP_VALUES)'] = true;
                                continue;
                            }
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
            if ($aPending['dropped'] || $aPending['added'])
                $this->_pairKeptBlocks($aResult, $sScope, $aKey, $aPending);
        }
        return $aResult;
    }

    /**
     * A block of a page of KEPT_PAGES that the install SQL of this file writes ($aOld and $aNew are its rows under one key
     * before and after it; $bOnSite is whether the previous release has the block too, which an updated site may have
     * arranged). Nothing is written for a block that may be on a site: no UPDATE, no DELETE and no new copy of
     * rows that went and came again. A block the release adds is inserted with `active` 0 and `active_api` 0 and stays off:
     * the admin switches it on, on the site and in the apps. Its other columns for the apps (`config_api`) follow the release,
     * in the app baseline.
     */
    protected function _keptBlock(array &$aResult, string $sScope, array $aKey, array $aOld, array $aNew, bool $bOnSite, array &$aPending): void
    {
        $t = 'sys_pages_blocks';
        $aAny = $aNew[0] ?? $aOld[0];
        $aMatch = array_intersect_key($aAny, array_flip($aKey));
        $sName = "$t {$aAny['object']} " . (($aAny['title'] ?? '') !== '' ? $aAny['title'] : ($aAny['title_system'] ?? ''));

        if ($bOnSite) {
            if (!$aNew) {
                // Dropped, or only its key changed (a renamed title, another service call): _pairKeptBlocks() tells.
                $aPending['dropped'][] = $aOld;
                return;
            }
            $aColumns = $this->_changedColumns($t, $aOld, $aNew);
            if ($aColumns)
                $this->aNotes["$sName: the new release changes " . implode(', ', $aColumns) . '; an updated site keeps the block as it is (Fold::KEPT_PAGES)'] = true;
            return;
        }

        if (!$aNew) {
            // Added by an earlier file of this release and dropped by this one: no site ever had it.
            $aResult[$sScope]['delete'][] = $this->_delete($t, $aMatch);
            return;
        }

        if (!$aOld) {
            if (count($aNew) === 1) {
                // Perhaps the old key of a block the site has: _pairKeptBlocks() tells.
                $aPending['added'][] = $aNew[0];
                return;
            }
            foreach ($aNew as $aRow) {
                // Rows under one key are told apart by their other columns, which the admin has not touched yet.
                $aGuard = count($aNew) > 1 ? array_diff_key($aRow, array_flip(['active', 'active_api', 'order'])) : $aMatch;
                $aResult[$sScope]['rows'][] = $this->_insert($t, array_replace($aRow, ['active' => '0', 'active_api' => '0']), $aGuard);
            }
            return;
        }

        if (count($aOld) > 1 || count($aNew) > 1) {
            $this->aNotes["$sName: rows of one key that a later file changes are inserted as the file before it left them (Fold::KEPT_PAGES)"] = true;
            return;
        }
        // A block of this release that a later file changes: its columns follow, but it stays off, on the site and in the apps.
        // One that took the place of a block of the site (its key changed) is the site's: only its columns for the apps follow.
        $bTaken = isset($this->_aTakenBlocks[json_encode($aMatch)]);
        foreach ($aNew[0] as $c => $v) {
            if ($c === 'active' || $c === 'active_api' || $v === $aOld[0][$c] || self::isNoise($t, $c, $aOld[0][$c], $v) || ($bTaken && !in_array($c, self::APP_COLUMNS, true)))
                continue;
            $s = in_array($c, self::APP_COLUMNS, true) && $sScope !== 'app' ? 'app' : $sScope;
            $aResult[$s]['rows'][] = "UPDATE `$t` SET `$c` = " . $this->_value($v) . ' WHERE ' . $this->_where($aMatch + [$c => $aOld[0][$c]]) . ';';
        }
    }

    /**
     * The blocks of KEPT_PAGES that one file drops and adds, as one table sees them ($aPending: rows under a key the new
     * release no longer has, and rows under a key it brings). A block whose key changed (a renamed title, another service
     * call in its content) is both: dropped under the old key, added under the new one. Left alone, the site keeps the old
     * block, which may call what is gone, and gets the new one off. So a dropped block is paired with an added one of the
     * same page, module and type that has the same title and title_system (the content changed) or the same content (the
     * titles changed), and the site's block gets the new key with an UPDATE guarded by the old one: its place, order and
     * `active` stay as the admin left them. What is not paired is added off; a dropped block that has a new one of its page
     * and module beside it, and was not paired, is a warning to settle by hand.
     */
    protected function _pairKeptBlocks(array &$aResult, string $sScope, array $aKey, array $aPending): void
    {
        $t = 'sys_pages_blocks';
        $aAdded = $aPending['added'];
        $aKeyColumns = array_flip($aKey);
        foreach ($aPending['dropped'] as $aOldRows) {
            $aDropped = $aOldRows[0];
            $aMatch = array_intersect_key($aDropped, $aKeyColumns);
            $sName = "$t {$aDropped['object']} " . (($aDropped['title'] ?? '') !== '' ? $aDropped['title'] : ($aDropped['title_system'] ?? ''));
            $iFound = count($aOldRows) === 1 ? $this->_pairedBlock($aDropped, $aAdded) : null;
            if ($iFound !== null) {
                $aNewKey = array_intersect_key($aAdded[$iFound], $aKeyColumns);
                $aSet = [];
                foreach (array_diff_assoc($aNewKey, $aMatch) as $c => $v)
                    $aSet[] = "`$c` = " . $this->_value($v);
                $aResult[$sScope]['rows'][] = "UPDATE `$t` SET " . implode(', ', $aSet) . ' WHERE ' . $this->_where($aMatch) . ';';
                $this->_aTakenBlocks[json_encode($aNewKey)] = true;
                $this->aNotes["$sName: the key of the block changes in the new release ("  . implode(', ', array_keys(array_diff_assoc($aNewKey, $aMatch))) . '); an updated site gets the new key on its own block, which stays where and as it is (Fold::KEPT_PAGES)'] = true;
                unset($aAdded[$iFound]);
                continue;
            }
            $aBeside = array_filter($aAdded, function ($a) use ($aDropped) { return $a['object'] === $aDropped['object'] && $a['module'] === $aDropped['module']; });
            if ($aBeside)
                $this->aWarnings["$sName: the new release drops this block of {$aDropped['module']} and adds another one to the page ("
                    . implode(', ', array_map(function ($a) { return $a['title'] !== '' ? $a['title'] : $a['title_system']; }, $aBeside))
                    . '), and fold cannot tell whether it is the same block with another key; an updated site keeps the old block and gets the new one off. If it is the same one, write an UPDATE of its key by hand (guarded by the old key) in the baseline'] = true;
            else
                $this->aNotes["$sName: the new release drops it; an updated site keeps the block as it is (Fold::KEPT_PAGES)"] = true;
        }
        foreach ($aAdded as $aRow)
            $aResult[$sScope]['rows'][] = $this->_insert($t, array_replace($aRow, ['active' => '0', 'active_api' => '0']), array_intersect_key($aRow, $aKeyColumns));
    }

    /** Index in $aAdded of the block that took the place of the dropped one: same title and title_system, or else the same content. */
    protected function _pairedBlock(array $aDropped, array $aAdded): ?int
    {
        foreach ([['title', 'title_system'], ['content']] as $aSame) {
            $aValues = array_intersect_key($aDropped, array_flip($aSame));
            if (implode('', $aValues) === '')
                continue; // nothing to tell the block by
            foreach ($aAdded as $i => $a)
                if ($a['object'] === $aDropped['object'] && $a['module'] === $aDropped['module'] && $a['type'] === $aDropped['type'] && !array_diff_assoc($aValues, $a))
                    return $i;
        }
        return null;
    }

    /** The columns in which the rows of one key differ (isNoise() left out); 'the rows' when there are several of them. */
    protected function _changedColumns(string $sTable, array $aOld, array $aNew): array
    {
        if (count($aOld) !== 1 || count($aNew) !== 1)
            return $aOld == $aNew ? [] : ['the rows of one key'];
        $a = [];
        foreach ($aNew[0] as $c => $v)
            if ($v !== $aOld[0][$c] && !self::isNoise($sTable, $c, $aOld[0][$c], $v))
                $a[] = $c;
        return $a;
    }

    /**
     * A change of one column that an updated site gains nothing from: a position (SKIPPED_COLUMNS, except in the
     * tables of ORDER_TABLES), an install time that differs between two loads of the same SQL (TIME_COLUMNS
     * whatever the difference), or "no value" written another way (NULL, '' or 0).
     */
    public static function isNoise(string $sTable, string $sColumn, $vOld, $vNew): bool
    {
        if ($sTable === 'sys_objects_search' && $sColumn === 'Order')
            return true;
        if (in_array($sColumn, self::SKIPPED_COLUMNS, true) && !in_array($sTable, self::ORDER_TABLES, true))
            return true;
        if (in_array($sColumn, self::TIME_COLUMNS, true))
            return true;
        if (is_array($vOld) || is_array($vNew))
            return false;
        if ($vOld === null || $vNew === null)
            return in_array((string)($vOld === null ? $vNew : $vOld), ['', '0'], true);
        if (preg_match('/^(added|changed|date|created|updated|modified|time|\w+_(at|time|date|added|changed))$/', $sColumn)
            && preg_match('/^\d{9,}$/', (string)$vOld) && preg_match('/^\d{9,}$/', (string)$vNew))
            return abs((int)$vNew - (int)$vOld) <= self::TIME_JITTER;
        return false;
    }

    /** A value for a message: quoted and cut short. */
    protected static function shorten($v): string
    {
        $s = is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : (string)$v;
        return "'" . (mb_strlen($s) > 40 ? mb_substr($s, 0, 40) . '...' : $s) . "'";
    }

    /** Two versions of the rows under one key that differ in nothing but isNoise() columns. */
    public static function onlyNoise(string $sTable, array $aA, array $aB): bool
    {
        if (count($aA) !== 1 || count($aB) !== 1)
            return false;
        foreach ($aA[0] as $c => $v)
            if ($v !== ($aB[0][$c] ?? null) && !self::isNoise($sTable, $c, $v, $aB[0][$c] ?? null))
                return false;
        return true;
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

    protected function _isAutoIncrement(array $r): bool
    {
        return stripos($r['EXTRA'], 'auto_increment') !== false;
    }

    /** A column definition without AUTO_INCREMENT: see schema(). Character set and collation are left out, they differ between sites. */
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

    /** [base type, arguments inside the parentheses, unsigned] of a COLUMN_TYPE. */
    protected static function _parseType(string $sType): array
    {
        preg_match('/^\s*(\w+)\s*(?:\((.*)\))?(.*)$/s', $sType, $m);
        return [strtolower($m[1] ?? ''), $m[2] ?? '', stripos($m[3] ?? '', 'unsigned') !== false];
    }

    /** Values of an ENUM or SET definition. */
    protected static function _listValues(string $sArgs): array
    {
        preg_match_all("/'((?:[^']|'')*)'/", $sArgs, $m);
        return array_map(function ($s) { return str_replace("''", "'", $s); }, $m[1]);
    }

    /**
     * How a column definition got narrower, so that rows which fit the old one may not fit the
     * new one: NULL to NOT NULL, a smaller integer, a shorter string, fewer decimal digits, a
     * changed sign, ENUM or SET values removed or reordered, or another type altogether.
     * Null when every old value still fits.
     */
    public static function narrowing(array $rOld, array $rNew): ?string
    {
        $aWhy = [];
        if ($rOld['IS_NULLABLE'] === 'YES' && $rNew['IS_NULLABLE'] !== 'YES')
            $aWhy[] = 'NULL to NOT NULL';
        [$sOld, $sOldArgs, $bOldUnsigned] = self::_parseType($rOld['COLUMN_TYPE']);
        [$sNew, $sNewArgs, $bNewUnsigned] = self::_parseType($rNew['COLUMN_TYPE']);

        $aInts = ['tinyint' => 8, 'smallint' => 16, 'mediumint' => 24, 'int' => 32, 'integer' => 32, 'bigint' => 64];
        $aFloats = ['float' => 1, 'double' => 2];
        $aStrings = ['tinytext' => 255, 'text' => 65535, 'mediumtext' => 16777215, 'longtext' => 4294967295];
        $aBlobs = ['tinyblob' => 255, 'blob' => 65535, 'mediumblob' => 16777215, 'longblob' => 4294967295];
        $fCapacity = function (string $sBase, string $sArgs) use ($aStrings, $aBlobs): ?array {
            if (in_array($sBase, ['char', 'varchar'], true))
                return ['string', $sArgs === '' ? 1 : (int)$sArgs];
            if (in_array($sBase, ['binary', 'varbinary'], true))
                return ['binary', $sArgs === '' ? 1 : (int)$sArgs];
            if (isset($aStrings[$sBase]))
                return ['string', $aStrings[$sBase]];
            if (isset($aBlobs[$sBase]))
                return ['binary', $aBlobs[$sBase]];
            return null;
        };

        if (isset($aInts[$sOld], $aInts[$sNew])) {
            [$iOldMin, $iOldMax] = $bOldUnsigned ? [0, 2 ** $aInts[$sOld] - 1] : [-(2 ** ($aInts[$sOld] - 1)), 2 ** ($aInts[$sOld] - 1) - 1];
            [$iNewMin, $iNewMax] = $bNewUnsigned ? [0, 2 ** $aInts[$sNew] - 1] : [-(2 ** ($aInts[$sNew] - 1)), 2 ** ($aInts[$sNew] - 1) - 1];
            if ($iNewMin > $iOldMin || $iNewMax < $iOldMax)
                $aWhy[] = "$sOld" . ($bOldUnsigned ? ' unsigned' : '') . " to $sNew" . ($bNewUnsigned ? ' unsigned' : '') . ': fewer numbers fit';
        }
        else if (isset($aFloats[$sOld], $aFloats[$sNew])) {
            if ($aFloats[$sNew] < $aFloats[$sOld])
                $aWhy[] = "$sOld to $sNew: less precision";
        }
        else if (in_array($sOld, ['decimal', 'numeric'], true) && in_array($sNew, ['decimal', 'numeric'], true)) {
            [$iOldP, $iOldS] = array_map('intval', array_pad(explode(',', $sOldArgs), 2, 0));
            [$iNewP, $iNewS] = array_map('intval', array_pad(explode(',', $sNewArgs), 2, 0));
            if ($iNewS < $iOldS || $iNewP - $iNewS < $iOldP - $iOldS || (!$bOldUnsigned && $bNewUnsigned))
                $aWhy[] = "decimal($sOldArgs) to decimal($sNewArgs): fewer digits or no negatives";
        }
        else if (in_array($sOld, ['enum', 'set'], true) && $sOld === $sNew) {
            $aOldValues = self::_listValues($sOldArgs);
            if (array_slice(self::_listValues($sNewArgs), 0, count($aOldValues)) !== $aOldValues)
                $aWhy[] = "$sOld values are removed or reordered, and the stored values change their meaning";
        }
        else if (($aOldCap = $fCapacity($sOld, $sOldArgs)) !== null && ($aNewCap = $fCapacity($sNew, $sNewArgs)) !== null && $aOldCap[0] === $aNewCap[0]) {
            if ($aNewCap[1] < $aOldCap[1])
                $aWhy[] = $sOld . ($sOldArgs !== '' ? "($sOldArgs)" : '') . " to $sNew" . ($sNewArgs !== '' ? "($sNewArgs)" : '') . ': longer values get cut';
        }
        else if ($sOld !== $sNew) {
            $aWhy[] = "type $sOld to $sNew: values are converted, and those that do not fit are lost or cut";
        }
        return $aWhy ? implode('; ', $aWhy) : null;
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
            // A name that the statement scan picked out of a text (UPDATE existing content, in a tool's description)
            // is no table in either release: there is nothing to drop.
            if ($aOld === null)
                return $aResult;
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
            $bAuto = $this->_isAutoIncrement($r);
            $bOldAuto = isset($aOld['columns'][$c]) && $this->_isAutoIncrement($aOld['columns'][$c]);
            if (($bAuto || $bOldAuto) && (!isset($aOld['columns'][$c]) || $bAuto !== $bOldAuto || $this->_columnDefinition($aOld['columns'][$c]) !== $sDef)) {
                // AUTO_INCREMENT needs a key in the same statement, and the primary key is not
                // migrated here: a script can't get this right, so a person (or an AI) writes it.
                $this->aWarnings["$sTable.$c: an AUTO_INCREMENT column is " . (!isset($aOld['columns'][$c]) ? 'new' : 'changed') . '; no migration is generated, write it by hand (with its key). New definition: ' . $sDef . ($bAuto ? ' AUTO_INCREMENT' : '')] = true;
            }
            else if (!isset($aOld['columns'][$c]))
                $aResult['add'][] = "BxDolMigrationsHelper::addColumn('$sTable', '$c', " . var_export($sDef . ($sPrev !== '' ? " AFTER `$sPrev`" : ' FIRST'), true) . ');';
            else if ($this->_columnDefinition($aOld['columns'][$c]) !== $sDef) {
                $aResult['add'][] = 'BxDolMigrationsHelper::sql(' . var_export("ALTER TABLE `$sTable` MODIFY `$c` $sDef;", true) . ');';
                // The rows of an updated site are what MODIFY has to fit.
                if (($sNarrow = self::narrowing($aOld['columns'][$c], $r)) !== null)
                    $this->aWarnings["$sTable.$c: " . $this->_columnDefinition($aOld['columns'][$c]) . " -> $sDef narrows the column ($sNarrow); MODIFY fails or cuts the rows of an updated site, so check them and fix the data first, in a .php migration"] = true;
            }
            $sPrev = $c;
        }
        $aAdded = array_diff_key($aNew['columns'], $aOld['columns']);
        foreach (array_diff_key($aOld['columns'], $aNew['columns']) as $c => $r) {
            $aResult['drop'][] = "BxDolMigrationsHelper::dropColumn('$sTable', '$c');";
            foreach ($aAdded as $n => $rn)
                if ($rn['COLUMN_TYPE'] === $r['COLUMN_TYPE'])
                    $this->aWarnings["$sTable: `$c` is dropped and `$n` is added with the same type ({$r['COLUMN_TYPE']}); if it is a rename, the migration loses the data, so write it by hand (ALTER TABLE ... CHANGE `$c` `$n` ...)"] = true;
        }
        // A primary key is not migrated by a script (it may be an AUTO_INCREMENT key, and the rows
        // decide whether it can be rebuilt), so a change is reported instead of silently dropped.
        $sOldPrimary = $aOld['indexes']['PRIMARY']['parts'] ?? null;
        $sNewPrimary = $aNew['indexes']['PRIMARY']['parts'] ?? null;
        if ($sOldPrimary !== $sNewPrimary)
            $this->aWarnings["$sTable: unsupported change of the PRIMARY KEY (" . ($sOldPrimary === null ? 'none' : $sOldPrimary) . ' -> ' . ($sNewPrimary === null ? 'none' : $sNewPrimary) . '); no migration is generated, so write it by hand (ALTER TABLE ... DROP PRIMARY KEY, ADD PRIMARY KEY (...)) or ask an AI to, otherwise updated sites keep the old key'] = true;
        foreach ($aNew['indexes'] ?? [] as $i => $r) {
            $o = $aOld['indexes'][$i] ?? null;
            if ($i === 'PRIMARY' || ($o !== null && $o['parts'] === $r['parts'] && $o['NON_UNIQUE'] === $r['NON_UNIQUE'] && $o['INDEX_TYPE'] === $r['INDEX_TYPE']))
                continue;
            if ($o !== null)
                $aResult['add'][] = "BxDolMigrationsHelper::dropIndex('$sTable', '$i');";
            $sType = $r['INDEX_TYPE'] === 'FULLTEXT' ? 'FULLTEXT' : (!$r['NON_UNIQUE'] ? 'UNIQUE' : '');
            // A unique index over the columns of one that was unique already can't be broken by the rows.
            if ($sType === 'UNIQUE' && !($o !== null && !$o['NON_UNIQUE'] && !array_diff(explode(',', $o['cols']), explode(',', $r['cols']))))
                $this->aWarnings["$sTable index $i: UNIQUE ({$r['parts']}) is " . ($o === null ? 'new' : 'changed') . "; the rows of an updated site may hold duplicates, and the migration then fails on them, so remove those in a .php migration first"] = true;
            $aResult['add'][] = "BxDolMigrationsHelper::addIndex('$sTable', '$i', " . var_export(explode(',', $r['parts']), true) . ", '$sType');";
        }
        foreach (array_diff_key($aOld['indexes'] ?? [], $aNew['indexes'] ?? []) as $i => $r)
            if ($i !== 'PRIMARY')
                $aResult['drop'][] = "BxDolMigrationsHelper::dropIndex('$sTable', '$i');";
        return $aResult;
    }

    /** An index as one string: its columns (with prefix lengths), whether it is UNIQUE, and its type. */
    public static function indexSignature(array $r): string
    {
        return $r['parts'] . ' ' . ($r['NON_UNIQUE'] ? 'non-unique' : 'UNIQUE') . ' ' . $r['INDEX_TYPE'];
    }

    /**
     * How a database differs from another one, table by table and row by row: fold_new (left by an earlier
     * run) by default, or the database $sAgainst. Rows are compared by their natural keys, and the noise
     * of isNoise() is left out. With $aOnly, only those tables are compared.
     *
     * @return list<string>
     */
    public function diffFinal(string $sDb, string $sAgainst = 'fold_new', array $aOnly = []): array
    {
        $this->_aSchema['new'] = $this->_readSchema('fold_new');
        // The side of the reference in _group(): 'new' is fold_new, any other name is the database itself.
        $sSide = $sAgainst === 'fold_new' ? 'new' : $sAgainst;
        $aReference = $sSide === 'new' ? $this->_aSchema['new'] : ($this->_aSchema[$sSide] = $this->_readSchema($sAgainst));
        $this->_aSchema[$sDb] = $this->_readSchema($sDb);
        $aResult = [];
        foreach ($aReference as $t => $aNew) {
            // Not set up by install SQL: the ledger, strings and modules come from the installer,
            // the alerts log from running UNA.
            if (preg_match('/^(sys_migrations|sys_localization_.*|sys_modules|sys_alerts_log)$/', $t) || ($aOnly && !in_array($t, $aOnly, true)))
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
                else if ($this->_isAutoIncrement($this->_aSchema[$sDb][$t]['columns'][$c]) !== $this->_isAutoIncrement($r))
                    $aResult[] = "$t.$c: AUTO_INCREMENT " . ($this->_isAutoIncrement($r) ? 'missing' : 'not in a new site');
            foreach (array_diff_key($this->_aSchema[$sDb][$t]['columns'], $aNew['columns']) as $c => $r)
                $aResult[] = "$t.$c: not in a new site";
            $aIndexes = $this->_aSchema[$sDb][$t]['indexes'] ?? [];
            foreach ($aNew['indexes'] ?? [] as $i => $r)
                if (!isset($aIndexes[$i]))
                    $aResult[] = "$t index $i: missing";
                else if (self::indexSignature($aIndexes[$i]) !== self::indexSignature($r))
                    $aResult[] = "$t index $i: " . self::indexSignature($aIndexes[$i]) . ' instead of ' . self::indexSignature($r);
            foreach (array_diff_key($aIndexes, $aNew['indexes'] ?? []) as $i => $r)
                $aResult[] = "$t index $i: not in a new site";
            if (in_array($t, self::SKIPPED_ROWS, true))
                continue; // only the table's structure is compared
            $this->_oPdo->exec('USE `' . $sAgainst . '`');
            $aA = $this->_group($sSide, $t, $this->_rows($t));
            $this->_oPdo->exec("USE `$sDb`");
            $aB = $this->_group($sDb, $t, $this->_rows($t));
            foreach (array_unique(array_merge(array_keys($aA), array_keys($aB))) as $k)
                if (($aA[$k] ?? null) != ($aB[$k] ?? null) && !self::onlyNoise($t, $aA[$k] ?? [], $aB[$k] ?? []))
                    $aResult[] = "$t $k: " . (isset($aB[$k]) ? json_encode($aB[$k], JSON_UNESCAPED_UNICODE) : 'missing') . ' instead of ' . (isset($aA[$k]) ? json_encode($aA[$k], JSON_UNESCAPED_UNICODE) : 'none');
        }
        foreach (array_diff_key($this->_aSchema[$sDb], $aReference) as $t => $x)
            if (!preg_match('/^(sys_migrations|test_)/', $t) && (!$aOnly || in_array($t, $aOnly, true)))
                $aResult[] = "$t: not in a new site";
        return $aResult;
    }

    /** An install statement that fails in one release only leaves the two releases different, and is a warning; one that fails in both is a note. */
    protected function _checkErrors(): void
    {
        foreach (array_keys(($this->_aErrors['old'] ?? []) + ($this->_aErrors['new'] ?? [])) as $s) {
            if (isset($this->_aErrors['old'][$s], $this->_aErrors['new'][$s]))
                $this->aNotes[$s] = true;
            else
                $this->aWarnings[$s . ' (in the ' . (isset($this->_aErrors['new'][$s]) ? 'new' : 'old') . ' release only)'] = true;
        }
    }

    /** A table that is gone while another one with the same columns is new: the fold drops one and creates the other. */
    protected function _checkRenamedTables(): void
    {
        $aGone = array_diff_key($this->_aSchema['old'] ?? [], $this->_aSchema['new'] ?? []);
        $aNew = array_diff_key($this->_aSchema['new'] ?? [], $this->_aSchema['old'] ?? []);
        foreach ($aGone as $sOld => $aOld)
            foreach ($aNew as $sNew => $a)
                if (array_keys($aOld['columns']) === array_keys($a['columns']))
                    $this->aWarnings["$sOld: the table is gone and $sNew has the same columns; if it is a rename, the migration drops the data, so write it by hand (RENAME TABLE `$sOld` TO `$sNew`)"] = true;
    }

    /** Statements fold can't read (see unsupported()) that one release has and the other does not. */
    protected function _checkUnsupported(): void
    {
        $aLabels = array_unique(array_merge(array_keys($this->_aUnsupported['old'] ?? []), array_keys($this->_aUnsupported['new'] ?? [])));
        foreach ($aLabels as $sLabel) {
            $aOld = $this->_aUnsupported['old'][$sLabel] ?? [];
            $aNew = $this->_aUnsupported['new'][$sLabel] ?? [];
            foreach (array_merge(array_diff($aNew, $aOld), array_diff($aOld, $aNew)) as $s)
                $this->aWarnings["$sLabel: " . self::unsupported($s) . ' is added, changed or removed, and fold does not generate that; write it by hand or ask an AI to: ' . mb_substr(preg_replace('/\s+/', ' ', $s), 0, 120)] = true;
        }
    }

    /** Whether the install SQL of the new release puts rows into a table, so a baseline can carry changes of them. */
    public function seeds(string $sTable): bool
    {
        foreach ($this->_aEffects['new'] ?? [] as $aTables)
            if (!empty($aTables[$sTable][1]))
                return true;
        return false;
    }

    /**
     * A new .sql migration is not carried to the baseline (the install SQL is expected to show
     * its effect), unless it writes strings or module rows (foldCarriesSql(): those it carries).
     * Rows of a table the install SQL does not fill, a site's own data, are lost when the file
     * is folded away: say so.
     */
    public function checkSqlMigration(string $sPath): void
    {
        $sSql = (string)file_get_contents($sPath);
        if (foldCarriesSql($sSql))
            return;
        foreach (BxDolMigrations::splitSql($sSql) as $s)
            foreach (self::writes($s) as $t)
                // The ledger and the alerts log are not set up by install SQL (see diffFinal()).
                if (!preg_match('/^(sys_migrations|sys_alerts_log)$/', $t) && !$this->seeds($t))
                    $this->aWarnings[basename($sPath) . ": it changes rows of $t, which the install SQL does not fill, so the baseline does not carry that and the fold deletes the file; carry it by hand, in a .php migration (those are carried)"] = true;
    }

    /**
     * Everything the install SQL changes, by folder and scope:
     * [folder][scope] => [schema_add => [], rows => [], delete => [], schema_drop => []]
     */
    public function compare(): array
    {
        $this->_checkErrors();
        $this->_checkRenamedTables();
        $this->_checkUnsupported();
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
 * only deleted, one deleted and added again only added. An add never changes a string that exists,
 * as running the files does: after an add, or after an unguarded update (which adds the string
 * too), the first text stays.
 * Deletions go to English.
 *
 * Deleting a key removes it in every language, whichever folder or language file does it, so an add or an update
 * of a key is dropped when a file with a later id deletes the key. $aLastDeletion is foldDeletions() of the files
 * of all folders (of the folder's own files when null): a language module's folder is folded apart from the
 * folder of the English file that deletes its strings, and the caller reads the files once for all folders.
 * The baselines of the folders run one after the other, not
 * in the order of the files, so with $bDeletions false the deletions are not written here: foldAllStrings() writes
 * them once, ahead of every add.
 *
 * @param list<string> $aPaths .xml files in id order
 * @param array<string, string>|null $aLastDeletion
 * @return array<string, array{name: string, flag: string, title: string, category: string, add: array, upd: array, old: array, del: array}>
 */
function foldStrings(array $aPaths, ?array $aLastDeletion = null, bool $bDeletions = true): array
{
    $aLastDeletion = $aLastDeletion ?? foldDeletions($aPaths);

    $aResult = [];
    foreach ($aPaths as $sPath) {
        $sXml = (string)file_get_contents($sPath);
        $a = BxDolMigrations::readLanguageFile($sXml);
        $sId = foldFileId($sPath);
        // A key a later file deletes is gone from every language by then: what is added or updated now is not left.
        foreach (['add', 'upd'] as $sPart)
            foreach (array_keys($a[$sPart]) as $k)
                if (isset($aLastDeletion[$k]) && $aLastDeletion[$k] > $sId)
                    unset($a[$sPart][$k], $a['old'][$k]);
        $oXml = simplexml_load_string($sXml);
        $sGroup = $a['name'] . '|' . $a['category'];
        $aResult[$sGroup] = $aResult[$sGroup] ?? ['name' => $a['name'], 'flag' => (string)$oXml['flag'], 'title' => (string)$oXml['title'], 'category' => $a['category'], 'add' => [], 'upd' => [], 'old' => [], 'del' => []];
        $g = &$aResult[$sGroup];
        foreach ($a['del'] as $k) {
            unset($g['add'][$k], $g['upd'][$k], $g['old'][$k]);
            $g['del'][$k] = true;
        }
        foreach ($a['add'] as $k => $v) {
            // An add never changes a string that exists. One that an earlier add brought is there, and so is one
            // that an update applying whatever the text is wrote (it adds a string that is not there): the
            // text stays, through any number of later adds.
            if (isset($g['add'][$k]))
                continue;
            if (isset($g['upd'][$k]) && !isset($g['old'][$k]))
                $v = $g['upd'][$k];
            unset($g['del'][$k], $g['upd'][$k], $g['old'][$k]);
            $g['add'][$k] = $v;
        }
        foreach ($a['upd'] as $k => $v) {
            if (isset($g['add'][$k]))
                $g['add'][$k] = $v;
            else
                foldStringUpdate($g, $k, $v, $a['old'][$k] ?? []);
        }
        unset($g);
    }

    if (!$bDeletions)
        foreach ($aResult as $sGroup => $g)
            $aResult[$sGroup]['del'] = [];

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
            $aResult[$sEn = 'en|'] = ['name' => 'en', 'flag' => 'gb', 'title' => 'English', 'category' => '', 'add' => [], 'upd' => [], 'old' => [], 'del' => []];
        $aResult[$sEn]['del'] += $aDel;
    }
    foreach ($aResult as $sGroup => $g)
        if (!$g['add'] && !$g['upd'] && !$g['del'])
            unset($aResult[$sGroup]);
    ksort($aResult);
    return $aResult;
}

/**
 * The keys that the files delete, with the id of the last file that does.
 *
 * @param list<string> $aPaths .xml files
 * @return array<string, string>
 */
function foldDeletions(array $aPaths): array
{
    $aResult = [];
    foreach ($aPaths as $sPath) {
        $sId = foldFileId($sPath);
        foreach (BxDolMigrations::readLanguageFile((string)file_get_contents($sPath))['del'] as $k)
            if (!isset($aResult[$k]) || $aResult[$k] < $sId)
                $aResult[$k] = $sId;
    }
    return $aResult;
}

/**
 * The strings of every folder, by folder: foldStrings() of each, and for each folder the keys its files delete in an
 * English group that sorts before the others, so that they are deleted before anything its baseline adds. A
 * deletion stays in the baseline of the folder that made it, with that folder's conditions (a module that is not
 * installed does not delete) and covered files (a baseline whose covered files all ran is not run again).
 *
 * The baselines run folder after folder, common first, not in the order of the files. A module's deletion that is
 * followed by an add, or an update that applies whatever the text is (it adds a string that is not there), in another
 * folder would run after it, and delete what the files left. That is refused, to be settled by hand: the order of
 * the modules is not known here, and only common runs before every module. A deletion of the common folder is
 * ahead of everything that comes after it.
 *
 * @param array<string, list<string>> $aXmlByFolder .xml files in id order, by folder
 * @return array<string, array<string, array>> folder => groups of foldStrings(), in the order to write them
 * @throws RuntimeException
 */
function foldAllStrings(array $aXmlByFolder): array
{
    // The files are read once for all folders.
    $aFolderDel = [];
    $aLastDeletion = [];
    foreach ($aXmlByFolder as $sFolder => $aPaths) {
        $aFolderDel[$sFolder] = foldDeletions($aPaths);
        foreach ($aFolderDel[$sFolder] as $k => $sId)
            if (!isset($aLastDeletion[$k]) || $aLastDeletion[$k] < $sId)
                $aLastDeletion[$k] = $sId;
    }

    $aResult = [];
    foreach ($aXmlByFolder as $sFolder => $aPaths) {
        if (!$aPaths) {
            $aResult[$sFolder] = [];
            continue;
        }
        try {
            $aResult[$sFolder] = foldStrings($aPaths, $aLastDeletion, false);
        }
        catch (RuntimeException $e) {
            throw new RuntimeException("$sFolder: " . $e->getMessage(), 0, $e);
        }
    }

    foreach ($aFolderDel as $sFolder => $aKeys) {
        if ($sFolder === 'migrations')
            continue;
        foreach (array_keys($aKeys) as $k)
            foreach ($aResult as $sOther => $aGroups)
                foreach ($sOther === $sFolder ? [] : $aGroups as $g)
                    if (isset($g['add'][$k]) || (isset($g['upd'][$k]) && !isset($g['old'][$k])))
                        throw new RuntimeException("string $k is deleted in $sFolder and added or set again in $sOther ({$g['name']}), whose baseline does not run after the deletion, so a site would lose it. Add it in the same folder as the deletion, or give it another key");
    }

    foreach ($aFolderDel as $sFolder => $aKeys) {
        if (!$aKeys)
            continue;
        $aNames = array_keys($aKeys);
        sort($aNames);
        $aResult[$sFolder][' del'] = ['name' => 'en', 'flag' => 'gb', 'title' => 'English', 'category' => '', 'add' => [], 'upd' => [], 'old' => [], 'del' => array_fill_keys($aNames, true)];
        ksort($aResult[$sFolder]);
    }
    return $aResult;
}

/**
 * The text of an .xml baseline of one group of foldStrings().
 */
function foldStringFile(array $g, string $sFrom, string $sCovers): string
{
    return "<?xml version=\"1.0\" encoding=\"utf-8\"?>\n<!-- UNA-Migration-Min-System-Version: $sFrom -->\n<!-- UNA-Migration-Scope: install -->\n"
        . ($sCovers !== '' ? '<!-- ' . BxDolMigrations::META_COVERS . ": $sCovers -->\n" : '') . foldXml($g);
}

/**
 * The id of a migration file, the YYYYMMDDNN its name starts with ('' when it has none).
 */
function foldFileId(string $sPath): string
{
    return preg_match('/^(\d{10})_/', basename($sPath), $m) ? $m[1] : '';
}

/**
 * Add a `string_upd` to the changes of a group, after the ones before it, as running them one
 * after the other would leave the string. $aOld is the md5 of the texts the change expects
 * (BxDolMigrations::readLanguageFile()'s `old`); empty, it applies whatever the string is.
 * Updates of one key only: each guard compares the key's text at that point. Two guarded updates
 * are combined only when the result is the same for every starting text, otherwise it throws.
 *
 * @param array $g a group of foldStrings()
 * @param list<string> $aOld
 */
function foldStringUpdate(array &$g, string $sKey, string $sValue, array $aOld): void
{
    $aPrevious = $g['old'][$sKey] ?? [];

    if (!isset($g['upd'][$sKey]) || !$aOld) {
        // First change of the key, or one that applies always: it alone decides.
        $g['upd'][$sKey] = $sValue;
        $aKeep = $aOld;
    }
    else if (!$aPrevious) {
        // The earlier change always applied, so the string has its text when this one comes:
        // it applies if it expects that text.
        if (in_array(md5($g['upd'][$sKey]), $aOld, true))
            $g['upd'][$sKey] = $sValue;
        $aKeep = [];
    }
    else if (in_array(md5($g['upd'][$sKey]), $aOld, true)) {
        // Both guarded, and the later one accepts what the earlier leaves: a chain. A site with
        // a text of either gets the last one. It also covers a site whose earlier change did not
        // apply (its text was the later one's already).
        $g['upd'][$sKey] = $sValue;
        $aKeep = array_values(array_unique(array_merge($aPrevious, $aOld)));
    }
    else if (!array_diff($aOld, $aPrevious)) {
        // The later one expects only texts that the earlier one changes, and not what it leaves,
        // so it never applies after it: the earlier one alone decides.
        $aKeep = $aPrevious;
    }
    else if (md5($sValue) === md5($g['upd'][$sKey])) {
        // The two leave the same text, from whichever text of either they start.
        $aKeep = array_values(array_unique(array_merge($aPrevious, $aOld)));
    }
    else {
        // Both guarded and apart: a site with a text of the earlier one ends with its result, one
        // with a text of the later one with the later result. One change with one text cannot
        // do both.
        throw new RuntimeException('string ' . $sKey . ' (' . $g['name'] . ($g['category'] !== '' ? ', ' . $g['category'] : '') . ') has two updates guarded by different texts, and the second does not accept what the first leaves, so a site ends with a different text by where it started; folding them into one changes the result. Merge them by hand into one update, or leave the string out of the fold');
    }

    if ($aKeep)
        $g['old'][$sKey] = $aKeep;
    else
        unset($g['old'][$sKey]);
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
        $s .= '    <string_upd name="' . htmlspecialchars($k) . '"' . (isset($g['old'][$k]) ? ' old_md5="' . implode(' ', $g['old'][$k]) . '"' : '') . '>' . $fCdata($v) . "</string_upd>\n";
    return $s . "</resources>\n";
}

/**
 * Whether a .sql migration writes language strings or module rows. Install SQL has neither: the
 * installer adds strings from the language files and modules from their config. So the fold
 * cannot see such a change in install SQL, and carries the file's statements instead.
 */
function foldCarriesSql(string $sSql): bool
{
    foreach (BxDolMigrations::splitSql($sSql) as $s)
        foreach (Fold::writes($s) as $t)
            if (preg_match('/^(sys_localization_\w+|sys_modules)$/', $t))
                return true;
    return false;
}

/**
 * The statements of the .sql migrations that foldCarriesSql() picks, in id order, for a baseline
 * that runs after the folder's .xml baselines: a string they update is there by then. They are
 * guarded by the old value, as every migration is safe to run twice, so they change nothing
 * where a site already has the new one.
 *
 * @param list<string> $aPaths
 */
function foldCarriedSql(array $aPaths): string
{
    $sResult = '';
    foreach ($aPaths as $sPath) {
        // Split file by file, as the runner does, and end every statement: a file may leave out
        // its last semicolon, which would otherwise run it into the next file's first statement.
        $sResult .= '-- ' . pathinfo($sPath, PATHINFO_FILENAME) . "\n";
        foreach (BxDolMigrations::splitSql((string)file_get_contents($sPath)) as $sStatement) {
            // A statement with ; in it (a routine's body, written with DELIMITER) keeps its own delimiter.
            if (strpos($sStatement, ';') !== false)
                $sResult .= "DELIMITER //\n$sStatement\n//\nDELIMITER ;\n";
            else
                $sResult .= "$sStatement;\n";
        }
        $sResult .= "\n";
    }
    return $sResult;
}

/**
 * A baseline that keeps an ENGINE=InnoDB (from the install SQL, or the code of a covered
 * migration) says so in its header, as --check asks (BxDolMigrations::META_INNODB).
 */
function foldInnoDbMeta(string $sBaseline, string $sFrom, string $sRelease): string
{
    if (!in_array('ENGINE=InnoDB', BxDolMigrations::findTableOptions($sBaseline), true) || BxDolMigrations::parseMeta($sBaseline, BxDolMigrations::META_INNODB) !== null)
        return $sBaseline;

    return preg_replace_callback('/^((?: \* |-- )?)' . preg_quote(BxDolMigrations::META_SCOPE, '/') . ':[^\n]*\n/m', function ($m) use ($sFrom, $sRelease) {
        return $m[0] . $m[1] . BxDolMigrations::META_INNODB . ": $sFrom to $sRelease: as the install SQL or the covered migrations have it\n";
    }, $sBaseline, 1);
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
