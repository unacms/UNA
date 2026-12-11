<?php
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * Railway: the full reinstall that UNA_DB_RESET asks for (see entrypoint.sh).
 *
 *   php reset.php pending   exit 0 when UNA_DB_RESET is set and this database has not been reset
 *                           for that value yet, 1 otherwise
 *   php reset.php drop      drop every table and view of the database
 *   php reset.php mark      record UNA_DB_RESET as done, after the install succeeded
 *
 * The value of the last reset is kept in the database it reset (a hidden option), so a lost or
 * replaced storage volume can't make a deploy reset again, and an install that failed before
 * `mark` is reset again on the next start. The database itself stays, since the service's user
 * may not be allowed to create one. The connection comes from the DB_* variables that
 * entrypoint.sh exports, because the site's header may be gone.
 */

const RESET_OPTION = 'sys_railway_db_reset';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function resetLog(string $s): void
{
    fwrite(STDERR, "[reset] $s\n");
}

$sWanted = (string)getenv('UNA_DB_RESET');
$m = new mysqli(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), getenv('DB_NAME'), (int)(getenv('DB_PORT') ?: 3306));

switch ($argv[1] ?? '') {
    case 'pending':
        if ($sWanted === '')
            exit(1);
        $sDone = '';
        if ($m->query("SHOW TABLES LIKE 'sys_options'")->num_rows) {
            $q = $m->prepare('SELECT `value` FROM `sys_options` WHERE `name` = ?');
            $sName = RESET_OPTION;
            $q->bind_param('s', $sName);
            $q->execute();
            $sDone = (string)($q->get_result()->fetch_row()[0] ?? '');
        }
        exit($sDone === $sWanted ? 1 : 0);

    case 'drop':
        $m->query('SET FOREIGN_KEY_CHECKS = 0');
        $iTables = $iViews = 0;
        foreach ($m->query('SHOW FULL TABLES')->fetch_all() as [$sName, $sType]) {
            $sQuoted = '`' . str_replace('`', '``', $sName) . '`';
            if ($sType === 'VIEW') {
                $m->query("DROP VIEW IF EXISTS $sQuoted");
                $iViews++;
            } else {
                $m->query("DROP TABLE IF EXISTS $sQuoted");
                $iTables++;
            }
        }
        $m->query('SET FOREIGN_KEY_CHECKS = 1');
        resetLog("dropped $iTables table(s) and $iViews view(s) from " . getenv('DB_NAME'));
        exit(0);

    case 'mark':
        $q = $m->prepare("INSERT INTO `sys_options` (`category_id`, `name`, `value`, `type`, `extra`, `check`, `check_params`)
            SELECT `id`, ?, ?, 'value', '', '', '' FROM `sys_options_categories` WHERE `name` = 'hidden'
            ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)");
        $sName = RESET_OPTION;
        $q->bind_param('ss', $sName, $sWanted);
        $q->execute();
        if ($m->affected_rows < 1)
            throw new RuntimeException('could not record the reset: no hidden options category');
        resetLog("recorded '$sWanted'");
        exit(0);
}

resetLog('usage: reset.php pending|drop|mark');
exit(2);
