<?php defined('BX_DOL') or die('hack attempt');
/**
 * UNA-Migration-Min-System-Version: 15.0.0-RC5
 * UNA-Migration-Scope: install
 *
 * Tasks: the update to 15.0.0-RC5 gave communities prefixes made of their ids (T79499-62). Such a
 * prefix is replaced with 3 letters of the community's name (UNA-62). One which administrators set
 * is left as it is, and so is that of a community whose name can't be read. The former prefix stays
 * the community's in bx_tasks_prefixes, so its links lead to the new ones.
 */

(static function () {
    $oDb = BxDolDb::getInstance();

    // where the profiles which can have tasks keep their names
    $aNames = [
        'bx_channels' => ['bx_cnl_data', 'channel_name'],
        'bx_courses' => ['bx_courses_data', 'name'],
        'bx_events' => ['bx_events_data', 'event_name'],
        'bx_groups' => ['bx_groups_data', 'group_name'],
        'bx_jobs' => ['bx_jobs_data', 'name'],
        'bx_organizations' => ['bx_organizations_data', 'org_name'],
        'bx_persons' => ['bx_persons_data', 'fullname'],
        'bx_projects' => ['bx_projects_data', 'name'],
        'bx_spaces' => ['bx_spaces_data', 'space_name'],
    ];

    // BxTasksModule::_transliterate() of 15.0.0
    $fLatin = static function (string $s): string {
        if (function_exists('transliterator_transliterate') && ($sResult = transliterator_transliterate('Any-Latin; Latin-ASCII', $s)) !== false)
            return $sResult;

        $aCyrillic = ['a', 'b', 'v', 'g', 'd', 'e', 'zh', 'z', 'i', 'y', 'k', 'l', 'm', 'n', 'o', 'p', 'r', 's', 't', 'u', 'f', 'kh', 'ts', 'ch', 'sh', 'shch', '', 'y', '', 'e', 'yu', 'ya'];
        $aCyrillicOther = [0x451 => 'e', 0x454 => 'ye', 0x456 => 'i', 0x457 => 'yi', 0x491 => 'g'];
        $sResult = '';
        foreach (mb_str_split($s) as $sChar) {
            $iCode = mb_ord($sChar);
            if ($iCode >= 0x400 && $iCode <= 0x40F)
                $iCode += 0x50;
            elseif ($iCode >= 0x410 && $iCode <= 0x42F)
                $iCode += 0x20;
            elseif ($iCode == 0x490)
                $iCode++;

            $sResult .= $iCode >= 0x430 && $iCode <= 0x44F ? $aCyrillic[$iCode - 0x430] : ($aCyrillicOther[$iCode] ?? $sChar);
        }

        if (function_exists('iconv') && ($sAscii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $sResult)) !== false)
            $sResult = str_replace('?', '', $sAscii);

        return $sResult;
    };

    // BxTasksModule::getPrefixCandidates() of 15.0.0, without its last resort, the prefix replaced here
    $fCandidates = static function (string $sName) use ($fLatin): array {
        $sName = preg_replace('/^[^A-Z]+/', '', strtoupper(preg_replace('/[^\x20-\x7E]+/', ' ', $fLatin($sName))));
        $aWords = preg_split('/[^A-Z0-9]+/', $sName, -1, PREG_SPLIT_NO_EMPTY);
        $sAll = substr(implode('', $aWords), 0, 32);
        if (strlen($sAll) < 2)
            return [];

        $aResult = [];
        if (count($aWords) > 2)
            $aResult[] = $aWords[0][0] . $aWords[1][0] . $aWords[2][0];
        $aResult[] = substr($sAll, 0, 3);
        for ($i = 1; $i < strlen($sAll) - 1; $i++)
            for ($j = $i + 1; $j < strlen($sAll); $j++)
                $aResult[] = $sAll[0] . $sAll[$i] . $sAll[$j];
        for ($i = 2; $i <= 9; $i++)
            $aResult[] = substr($sAll, 0, 2) . $i;
        for ($i = 10; $i <= 99; $i++)
            $aResult[] = $sAll[0] . $i;

        return array_values(array_unique($aResult));
    };

    // the community with the most tasks chooses first
    $aContexts = $oDb->getAll("SELECT c.id, c.prefix, p.type, p.content_id FROM bx_tasks_contexts c INNER JOIN sys_profiles p ON p.id = c.id WHERE c.id > 0 AND c.prefix = CONCAT('T', c.id) ORDER BY c.last_number DESC, c.id");
    $aTables = [];
    foreach ($aContexts as $aContext) {
        $iContext = (int)$aContext['id'];
        if (!isset($aNames[$aContext['type']]))
            continue;

        list($sTable, $sColumn) = $aNames[$aContext['type']];
        if (!isset($aTables[$sTable]))
            $aTables[$sTable] = (int)$oDb->getOne("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = :table AND column_name = :column", ['table' => $sTable, 'column' => $sColumn]);
        if (!$aTables[$sTable])
            continue;

        $sName = (string)$oDb->getOne("SELECT `" . $sColumn . "` FROM `" . $sTable . "` WHERE id = :id", ['id' => (int)$aContext['content_id']]);

        // the lock BxTasksDb::lockPrefix() takes: no task gets its number between the prefix and the links
        $sLock = "CONCAT(LEFT(MD5(IFNULL(DATABASE(), '')), 12), '_bx_tasks_prefix_" . $iContext . "')";
        if ((int)$oDb->getOne("SELECT GET_LOCK(" . $sLock . ", 10)") !== 1)
            throw new RuntimeException('Cannot lock the task prefix of context ' . $iContext);

        try {
            // an administrator may have changed the prefix before the lock was taken
            if (!$oDb->getOne("SELECT 1 FROM bx_tasks_contexts WHERE id = :id AND prefix = CONCAT('T', id)", ['id' => $iContext]))
                continue;

            foreach ($fCandidates($sName) as $sPrefix) {
                $aPrefix = ['prefix' => $sPrefix, 'id' => $iContext];
                $oDb->query("INSERT IGNORE INTO bx_tasks_prefixes (prefix, context_id, added) VALUES (:prefix, :id, UNIX_TIMESTAMP())", $aPrefix);
                if (!$oDb->getOne("SELECT 1 FROM bx_tasks_prefixes WHERE prefix = :prefix AND context_id = :id", $aPrefix))
                    continue;

                // the links first: a run which stops between the two starts again from the old prefix
                $oDb->query("UPDATE sys_seo_links s INNER JOIN bx_tasks_tasks t ON s.param_value = CAST(t.id AS CHAR) SET s.uri = CONCAT(:prefix, '-', t.number) WHERE s.module = 'bx_tasks' AND s.param_name = 'id' AND t.number_context_id = :id AND t.number > 0", ['prefix' => strtolower($sPrefix), 'id' => $iContext]);
                $oDb->query("UPDATE bx_tasks_contexts SET prefix = :prefix WHERE id = :id AND prefix = CONCAT('T', id)", $aPrefix);
                break;
            }
        } finally {
            $oDb->getOne("SELECT RELEASE_LOCK(" . $sLock . ")");
        }
    }
})();
