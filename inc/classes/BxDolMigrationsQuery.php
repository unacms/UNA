<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * Database side of BxDolMigrations: the `sys_migrations` ledger, the lock and running the
 * statements of SQL migrations.
 *
 * Works on the PDO link directly and throws PDOException on every error, whatever error mode
 * the connection has, so a failed statement stops the migration that ran it.
 */
class BxDolMigrationsQuery extends BxDolDb
{
    public const LEDGER = 'sys_migrations';

    protected string $_sLedger;

    /**
     * @param string $sLedger the ledger table; tests use their own
     */
    public function __construct(string $sLedger = self::LEDGER)
    {
        if (!preg_match('/^[a-z0-9_]+$/', $sLedger))
            throw new InvalidArgumentException("Bad ledger table name: $sLedger");

        parent::__construct();

        $this->_sLedger = $sLedger;
    }

    public function getLedger(): string
    {
        return $this->_sLedger;
    }

    public function isLedger(): bool
    {
        $oStatement = $this->_pdo()->prepare('SHOW TABLES LIKE ?');
        $oStatement->execute([$this->_sLedger]);
        $bResult = $oStatement->fetchColumn() !== false;
        $oStatement->closeCursor();
        return $bResult;
    }

    /**
     * Every row, failures included.
     *
     * @return array<string, array<string, array{checksum: string, status: string, applied: int, attempted: int, error: string}>> by module ('' for common), then by migration id
     */
    public function getRecorded(): array
    {
        $aResult = [];
        $oStatement = $this->_pdo()->query("SELECT `module`, `id`, `checksum`, `status`, `applied`, `attempted`, `error` FROM `{$this->_sLedger}`", PDO::FETCH_ASSOC);
        foreach ($oStatement as $aRow)
            $aResult[$aRow['module']][$aRow['id']] = [
                'checksum' => $aRow['checksum'],
                'status' => $aRow['status'],
                'applied' => (int)$aRow['applied'],
                'attempted' => (int)$aRow['attempted'],
                'error' => $aRow['error'],
            ];
        $oStatement->closeCursor();

        return $aResult;
    }

    /**
     * Record a migration as done. A failure recorded for it earlier is replaced; a row that
     * says it is done already is kept.
     */
    public function record(string $sModule, string $sId, string $sScope, string $sType, string $sChecksum, string $sStatus): void
    {
        $oStatement = $this->_pdo()->prepare("DELETE FROM `{$this->_sLedger}` WHERE `module` = ? AND `id` = ? AND `status` = 'failed'");
        $oStatement->execute([$sModule, $sId]);

        $iTime = time();
        $oStatement = $this->_pdo()->prepare("INSERT IGNORE INTO `{$this->_sLedger}` (`module`, `id`, `scope`, `type`, `checksum`, `status`, `applied`, `attempted`, `error`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, '')");
        $oStatement->execute([$sModule, $sId, $sScope, $sType, $sChecksum, $sStatus, $iTime, $iTime]);
    }

    /**
     * Record why a migration failed, for whoever looks into it. The row never counts as done.
     */
    public function recordFailure(string $sModule, string $sId, string $sScope, string $sType, string $sChecksum, string $sError): void
    {
        $oStatement = $this->_pdo()->prepare("INSERT INTO `{$this->_sLedger}` (`module`, `id`, `scope`, `type`, `checksum`, `status`, `applied`, `attempted`, `error`) VALUES (?, ?, ?, ?, ?, 'failed', 0, ?, ?)
            ON DUPLICATE KEY UPDATE
                `checksum` = IF(`status` = 'failed', VALUES(`checksum`), `checksum`),
                `attempted` = IF(`status` = 'failed', VALUES(`attempted`), `attempted`),
                `error` = IF(`status` = 'failed', VALUES(`error`), `error`)");
        $oStatement->execute([$sModule, $sId, $sScope, $sType, $sChecksum, time(), $sError]);
    }

    /**
     * After the files of migrations that ran were changed or removed and someone checked that
     * the database is right: the ledger takes the file as it is now ('' for a removed file).
     */
    public function setChecksum(string $sModule, string $sId, string $sChecksum): void
    {
        $oStatement = $this->_pdo()->prepare("UPDATE `{$this->_sLedger}` SET `checksum` = ? WHERE `module` = ? AND `id` = ? AND `status` <> 'failed'");
        $oStatement->execute([$sChecksum, $sModule, $sId]);
    }

    public function forget(string $sModule, string $sId): void
    {
        $oStatement = $this->_pdo()->prepare("DELETE FROM `{$this->_sLedger}` WHERE `module` = ? AND `id` = ?");
        $oStatement->execute([$sModule, $sId]);
    }

    public function isRecorded(string $sModule, string $sId): bool
    {
        $oStatement = $this->_pdo()->prepare("SELECT 1 FROM `{$this->_sLedger}` WHERE `module` = ? AND `id` = ?");
        $oStatement->execute([$sModule, $sId]);
        $bResult = (bool)$oStatement->fetchColumn();
        $oStatement->closeCursor();
        return $bResult;
    }

    /**
     * Installed modules with their state, which decides what of their migrations runs.
     * `sync_app` reads 1, its column default, on a database that does not have the column yet.
     *
     * @return list<array{name: string, uri: string, path: string, lang_category: string, dependencies: string, enabled: int, sync_app: int}>
     */
    public function getInstalledModules(): array
    {
        $sSync = $this->isColumn('sys_modules', 'sync_app') ? '`sync_app`' : '1';
        $oStatement = $this->_pdo()->query("SELECT `name`, `uri`, `path`, `version`, `lang_category`, `dependencies`, `enabled`, $sSync AS `sync_app` FROM `sys_modules` ORDER BY `name`", PDO::FETCH_ASSOC);
        $aResult = $oStatement->fetchAll();
        $oStatement->closeCursor();
        foreach ($aResult as &$aRow) {
            $aRow['enabled'] = (int)$aRow['enabled'];
            $aRow['sync_app'] = (int)$aRow['sync_app'];
        }
        return $aResult;
    }

    /**
     * Installed and enabled modules.
     *
     * @return list<array{name: string, uri: string, path: string, lang_category: string, dependencies: string}>
     */
    public function getEnabledModules(): array
    {
        $oStatement = $this->_pdo()->query("SELECT `name`, `uri`, `path`, `lang_category`, `dependencies` FROM `sys_modules` WHERE `enabled` = 1 ORDER BY `name`", PDO::FETCH_ASSOC);
        $aResult = $oStatement->fetchAll();
        $oStatement->closeCursor();
        return $aResult;
    }

    /**
     * @return array{name: string, path: string, lang_category: string}|null
     */
    public function getModuleByPath(string $sPath): ?array
    {
        $oStatement = $this->_pdo()->prepare("SELECT `name`, `path`, `lang_category` FROM `sys_modules` WHERE `path` = ? LIMIT 1");
        $oStatement->execute([$sPath]);
        $aResult = $oStatement->fetch(PDO::FETCH_ASSOC);
        $oStatement->closeCursor();
        return $aResult ?: null;
    }

    /**
     * @return array{name: string, path: string, version: string, note: string}|null
     */
    public function getModuleByUri(string $sUri): ?array
    {
        $oStatement = $this->_pdo()->prepare("SELECT `name`, `path`, `version`, `note` FROM `sys_modules` WHERE `uri` = ? LIMIT 1");
        $oStatement->execute([$sUri]);
        $aResult = $oStatement->fetch(PDO::FETCH_ASSOC);
        $oStatement->closeCursor();
        return $aResult ?: null;
    }

    /**
     * The text a language key has now in a language, or null where it has none.
     */
    public function getLanguageString(string $sKey, int $iLanguage): ?string
    {
        $oStatement = $this->_pdo()->prepare("SELECT `s`.`String` FROM `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` WHERE `k`.`Key` = ? AND `s`.`IDLanguage` = ? LIMIT 1");
        $oStatement->execute([$sKey, $iLanguage]);
        $mixedResult = $oStatement->fetchColumn();
        $oStatement->closeCursor();
        return $mixedResult === false ? null : (string)$mixedResult;
    }

    /**
     * Set the text of a language key in a language, only while it has one of the texts whose md5
     * hashes are given. The comparison and the write are one statement, so a text saved in
     * Studio in between is never overwritten.
     *
     * @param list<string> $aOldMd5 lowercase md5 hashes of the texts that may be replaced
     * @return bool whether the text was changed
     */
    public function updateLanguageStringFrom(string $sKey, int $iLanguage, string $sValue, array $aOldMd5): bool
    {
        $aOldMd5 = array_values(array_unique($aOldMd5));
        if (!$aOldMd5)
            return false;

        $sMarks = implode(', ', array_fill(0, count($aOldMd5), '?'));
        $oStatement = $this->_pdo()->prepare("UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` SET `s`.`String` = ? WHERE `k`.`Key` = ? AND `s`.`IDLanguage` = ? AND MD5(`s`.`String`) IN ($sMarks)");
        $oStatement->execute(array_merge([$sValue, $sKey, $iLanguage], $aOldMd5));
        return $oStatement->rowCount() > 0;
    }

    /**
     * Move a language key to a category.
     */
    public function setLanguageKeyCategory(string $sKey, int $iCategory): void
    {
        $oStatement = $this->_pdo()->prepare("UPDATE `sys_localization_keys` SET `IDCategory` = ? WHERE `Key` = ? AND `IDCategory` <> ?");
        $oStatement->execute([$iCategory, $sKey, $iCategory]);
    }

    /**
     * Set a module's version, only while it still has one of $aFrom (compared case-insensitive).
     *
     * @param list<string> $aFrom
     * @return bool whether the version was changed
     */
    public function setModuleVersion(string $sUri, array $aFrom, string $sTo): bool
    {
        $aFrom = array_values(array_unique(array_map('strtolower', $aFrom)));
        if (!$aFrom)
            return false;

        $sMarks = implode(', ', array_fill(0, count($aFrom), '?'));
        $oStatement = $this->_pdo()->prepare("UPDATE `sys_modules` SET `version` = ?, `updated` = ? WHERE `uri` = ? AND LOWER(`version`) IN ($sMarks)");
        $oStatement->execute(array_merge([$sTo, time(), $sUri], $aFrom));
        return $oStatement->rowCount() > 0;
    }

    /**
     * Set a module's version, whatever it has now.
     *
     * @return bool whether it changed
     */
    public function setModuleVersionByName(string $sName, string $sVersion): bool
    {
        $oStatement = $this->_pdo()->prepare("UPDATE `sys_modules` SET `version` = ?, `updated` = ? WHERE `name` = ? AND `version` <> ?");
        $oStatement->execute([$sVersion, time(), $sName, $sVersion]);
        return $oStatement->rowCount() > 0;
    }

    public function setModuleNote(string $sUri, string $sNote): void
    {
        $oStatement = $this->_pdo()->prepare("UPDATE `sys_modules` SET `note` = ? WHERE `uri` = ? AND `note` <> ?");
        $oStatement->execute([$sNote, $sUri, $sNote]);
    }

    /**
     * Deprecation that a module's install/config.php declares, as stored in `sys_modules`: `'deprecated' => true`,
     * or `'deprecated' => array('replaced_by' => 'bx_polls')`, 'system' when the core now does what the module did.
     *
     * It is here, not in BxDolModuleQuery (which calls it), because migrations also run inside a system update
     * pack, in the request that copied the new files: classes that request loaded before the copy, such as
     * BxDolModuleQuery, are still the previous version there. Migration code uses only the migration classes.
     *
     * @return array{deprecated: int, replaced_by: string}|null null when the config doesn't say
     */
    public static function getConfigDeprecation($aConfig): ?array
    {
        if (!is_array($aConfig) || !array_key_exists('deprecated', $aConfig))
            return null;

        $mixedValue = $aConfig['deprecated'];
        $sReplacedBy = is_array($mixedValue) && isset($mixedValue['replaced_by']) && is_string($mixedValue['replaced_by']) ? $mixedValue['replaced_by'] : '';

        return [
            'deprecated' => !empty($mixedValue) ? 1 : 0,
            'replaced_by' => !empty($mixedValue) ? get_mb_substr($sReplacedBy, 0, 32) : '',
        ];
    }

    /**
     * Copies a module config's deprecation to `sys_modules`, when the config says and the columns are there.
     */
    public function setModuleDeprecation(string $sUri, array $aConfig): void
    {
        $aSet = self::getConfigDeprecation($aConfig);
        if ($aSet === null || !$this->isColumn('sys_modules', 'deprecated') || !$this->isColumn('sys_modules', 'replaced_by'))
            return;

        $oStatement = $this->_pdo()->prepare("UPDATE `sys_modules` SET `deprecated` = ?, `replaced_by` = ? WHERE `uri` = ?");
        $oStatement->execute([$aSet['deprecated'], $aSet['replaced_by'], $sUri]);
    }

    /**
     * Whether a module's install/config.php marks it as a preview (`'preview' => true`); a config without the key
     * is a finished module. Here rather than in BxDolModuleQuery (which calls it) for the reason given at
     * getConfigDeprecation: a system update pack runs migrations with the previous BxDolModuleQuery loaded.
     *
     * @return array{preview: int}|null null when there is no config to read
     */
    public static function getConfigPreview($aConfig): ?array
    {
        if (!is_array($aConfig) || empty($aConfig['name']))
            return null;

        return ['preview' => !empty($aConfig['preview']) ? 1 : 0];
    }

    /**
     * Copies a module config's preview mark to `sys_modules`, when the column is there.
     */
    public function setModulePreview(string $sUri, array $aConfig): void
    {
        $aSet = self::getConfigPreview($aConfig);
        if ($aSet === null || !$this->isColumn('sys_modules', 'preview'))
            return;

        $oStatement = $this->_pdo()->prepare("UPDATE `sys_modules` SET `preview` = ? WHERE `uri` = ?");
        $oStatement->execute([$aSet['preview'], $sUri]);
    }

    public function isColumn(string $sTable, string $sColumn): bool
    {
        self::_checkName($sTable);
        self::_checkName($sColumn);
        $oStatement = $this->_pdo()->prepare("SHOW COLUMNS FROM `$sTable` WHERE `Field` = ?");
        $oStatement->execute([$sColumn]);
        $bResult = $oStatement->fetchColumn() !== false;
        $oStatement->closeCursor();
        return $bResult;
    }

    public function isIndex(string $sTable, string $sIndex): bool
    {
        self::_checkName($sTable);
        $oStatement = $this->_pdo()->prepare("SHOW INDEXES FROM `$sTable` WHERE `Key_name` = ?");
        $oStatement->execute([$sIndex]);
        $bResult = $oStatement->fetchColumn() !== false;
        $oStatement->closeCursor();
        return $bResult;
    }

    /**
     * @param string $sDefinition column type and options, as in install SQL: "tinyint(4) NOT NULL DEFAULT '0' AFTER `data`"
     */
    public function addColumn(string $sTable, string $sColumn, string $sDefinition): void
    {
        self::_checkName($sTable);
        self::_checkName($sColumn);
        if (strpbrk($sDefinition, ';') !== false)
            throw new InvalidArgumentException('Bad column definition');

        $this->runStatement("ALTER TABLE `$sTable` ADD COLUMN `$sColumn` $sDefinition");
    }

    public function dropColumn(string $sTable, string $sColumn): void
    {
        self::_checkName($sTable);
        self::_checkName($sColumn);

        $this->runStatement("ALTER TABLE `$sTable` DROP COLUMN `$sColumn`");
    }

    /**
     * @param list<string> $aColumns
     */
    /**
     * @param string $sType '', 'UNIQUE' or 'FULLTEXT'
     */
    public function addIndex(string $sTable, string $sIndex, array $aColumns, string $sType = ''): void
    {
        if (!in_array($sType, ['', 'UNIQUE', 'FULLTEXT'], true))
            throw new InvalidArgumentException("Bad index type: $sType");
        $sType = $sType !== '' ? "$sType " : '';
        self::_checkName($sTable);
        self::_checkName($sIndex);
        if (!$aColumns)
            throw new InvalidArgumentException('An index needs columns');
        // A column may carry a prefix length, as `Name(191)`.
        $aParts = [];
        foreach ($aColumns as $sColumn) {
            if (!preg_match('/^(\w+)(?:\((\d+)\))?$/', $sColumn, $aMatches))
                throw new InvalidArgumentException("Bad index column: $sColumn");
            $aParts[] = '`' . $aMatches[1] . '`' . (isset($aMatches[2]) ? '(' . (int)$aMatches[2] . ')' : '');
        }

        $this->runStatement("ALTER TABLE `$sTable` ADD " . $sType . "INDEX `$sIndex` (" . implode(', ', $aParts) . ')');
    }

    public function dropIndex(string $sTable, string $sIndex): void
    {
        self::_checkName($sTable);
        self::_checkName($sIndex);

        $this->runStatement("ALTER TABLE `$sTable` DROP INDEX `$sIndex`");
    }

    /**
     * The cache engine of the db cache as the options table has it, regardless of the loaded params.
     */
    public function getDbCacheEngine(): string
    {
        $oStatement = $this->_pdo()->query("SELECT `value` FROM `sys_options` WHERE `name` = 'sys_db_cache_engine'");
        $sResult = (string)$oStatement->fetchColumn();
        $oStatement->closeCursor();
        return $sResult;
    }

    public function getSystemVersion(): string
    {
        $oStatement = $this->_pdo()->query("SELECT `version` FROM `sys_modules` WHERE `name` = 'system'");
        $sResult = (string)$oStatement->fetchColumn();
        $oStatement->closeCursor();
        return $sResult;
    }

    /**
     * Two runs at once (a deploy and a restart, or the command line and an install) must not
     * both apply a migration.
     */
    public function lock(int $iTimeout = 600): bool
    {
        $oStatement = $this->_pdo()->prepare('SELECT GET_LOCK(?, ?)');
        $oStatement->execute([$this->_lockName(), $iTimeout]);
        $bResult = (int)$oStatement->fetchColumn() === 1;
        $oStatement->closeCursor();
        return $bResult;
    }

    public function unlock(): void
    {
        $oStatement = $this->_pdo()->prepare('SELECT RELEASE_LOCK(?)');
        $oStatement->execute([$this->_lockName()]);
        $oStatement->closeCursor();
    }

    /**
     * Run one statement of a migration. PDO::exec() leaves a result set unread (a
     * `SELECT @v := ...`, a CALL), and the connection then refuses the next statement, so every
     * result is read and the cursor closed.
     */
    /**
     * An empty sql_mode for this connection, as install SQL runs with: it relies on column defaults.
     */
    public function useEmptySqlMode(): void
    {
        $this->runStatement("SET SESSION sql_mode = ''");
    }

    public function runStatement(string $sStatement): void
    {
        $oStatement = $this->_pdo()->query($sStatement);
        do {
            if ($oStatement->columnCount() > 0)
                $oStatement->fetchAll();
        } while ($oStatement->nextRowset());
        $oStatement->closeCursor();
    }

    public function beginTransaction(): void
    {
        $this->_pdo()->beginTransaction();
    }

    /**
     * DDL commits on its own, so a migration with a CREATE or ALTER has no transaction left
     * by the time it ends.
     */
    public function commitTransaction(): void
    {
        if ($this->_pdo()->inTransaction())
            $this->_pdo()->commit();
    }

    public function rollbackTransaction(): void
    {
        if ($this->_pdo()->inTransaction())
            $this->_pdo()->rollBack();
    }

    /**
     * Run $f with the link throwing on errors, and put its error mode back after.
     */
    public function withExceptions(callable $f)
    {
        $oPdo = self::getLink();
        $iErrorMode = $oPdo->getAttribute(PDO::ATTR_ERRMODE);
        $oPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        try {
            return $f();
        }
        finally {
            $oPdo->setAttribute(PDO::ATTR_ERRMODE, $iErrorMode);
        }
    }

    protected static function _checkName(string $sName): void
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $sName))
            throw new InvalidArgumentException("Bad table, column or index name: $sName");
    }

    protected function _pdo(): PDO
    {
        return self::getLink();
    }

    protected function _lockName(): string
    {
        $oStatement = $this->_pdo()->query('SELECT DATABASE()');
        $sDatabase = (string)$oStatement->fetchColumn();
        $oStatement->closeCursor();
        // GET_LOCK names are at most 64 characters.
        return 'una_migrations_' . substr(hash('sha256', $sDatabase . '.' . $this->_sLedger), 0, 48);
    }
}

/** @} */
