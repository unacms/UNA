<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

/** Operator-initiated, resumable scan of the same entry keywords handled by live alerts. */
class BxCnlImportQuery extends BxDolMetatagsQuery
{
    private const BATCH_SIZE = 20;

    public static function runBatch($oChannels, string $sSource, int $iAfter): array
    {
        $oDb = BxDolDb::getInstance();
        $sLock = (string)$oDb->getOne("SELECT CONCAT('channels:', LEFT(DATABASE(), 54))");
        if(!$oDb->getOne('SELECT GET_LOCK(:lock_name, 0)', ['lock_name' => $sLock])) {
            return ['code' => 1, 'message' => _t('_bx_channels_import_busy')];
        }

        try {
            return self::importNext($oChannels, $sSource, $iAfter);
        } finally {
            $oDb->getOne('SELECT RELEASE_LOCK(:lock_name)', ['lock_name' => $sLock]);
        }
    }

    private static function sources($oChannels): array
    {
        $aSources = [];
        $oDb = BxDolDb::getInstance();
        $oModules = BxDolModuleQuery::getInstance();
        $oModules->primeEnabledByName();
        foreach(self::getMetatagsObjects() ?: [] as $aObject) {
            $sName = $aObject['module'];
            // Comments and media have a different object ID space.
            if($sName && $sName === $aObject['object'] && $sName !== $oChannels->getName()
                && $oDb->isValidFieldName($aObject['table_keywords'], true) && $oModules->isEnabledByName($sName)) {
                $aSources[$sName] = $aObject;
            }
        }
        ksort($aSources, SORT_STRING);
        return $aSources;
    }

    private static function importNext($oChannels, string $sSource, int $iAfter): array
    {
        foreach(self::sources($oChannels) as $sName => $aObject) {
            if(strcmp($sName, $sSource) < 0) {
                continue;
            }

            // Advance even over a full batch of unavailable posts.
            $oQuery = new self($aObject);
            $aIds = $oQuery->getColumn("SELECT `id` FROM `{$aObject['table_keywords']}` WHERE `id` > :after ORDER BY `id` LIMIT " . self::BATCH_SIZE,
                ['after' => $sSource === $sName ? max(0, $iAfter) : 0]);
            if(!$aIds) {
                continue;
            }

            $iAdded = 0;
            foreach($oQuery->publicKeywords((int)reset($aIds), (int)end($aIds)) as $aRow) {
                $sTag = trim($aRow['keyword']);
                if($sTag !== '' && get_mb_len($sTag) <= 191 && $oChannels->processHashtag($sTag, $sName, (int)$aRow['object_id'], 0, (int)$aRow['date'])) {
                    ++$iAdded;
                }
            }
            return ['code' => 0, 'source' => $sName, 'after' => (int)end($aIds), 'added' => $iAdded];
        }
        return ['code' => 0, 'added' => 0, 'done' => true];
    }

    private function publicKeywords(int $iFirst, int $iLast): array
    {
        $aParts = $this->getPublicContentSQLParts('kw', 'object_id');
        if(!$aParts) {
            return [];
        }

        $aConfig = BxDolModule::getInstance($this->_aObject['module'])->_oConfig->CNF;
        if(empty($aConfig['FIELD_AUTHOR']) || empty($aConfig['FIELD_ADDED'])) {
            return [];
        }

        $sDate = "`ce`.`{$aConfig['FIELD_ADDED']}`";
        if(!empty($aConfig['FIELD_PUBLISHED'])) {
            $sDate = "COALESCE(NULLIF(`ce`.`{$aConfig['FIELD_PUBLISHED']}`, 0), $sDate)";
        }

        // Negative owners are anonymous. Never turn a hidden author into a public attribution.
        return $this->getAll("SELECT `kw`.`keyword`, `kw`.`object_id`, $sDate AS `date`
            FROM `{$this->_aObject['table_keywords']}` AS `kw` " . $aParts['join'] . "
            INNER JOIN `sys_profiles` AS `author` ON `author`.`id` = `ce`.`{$aConfig['FIELD_AUTHOR']}` AND `author`.`status` = 'active'
            WHERE `kw`.`id` BETWEEN :first AND :last AND `ce`.`{$aConfig['FIELD_AUTHOR']}` > 0
            AND $sDate BETWEEN 1 AND :now" . $aParts['where'] . " ORDER BY `kw`.`id`",
            ['first' => $iFirst, 'last' => $iLast, 'now' => time()]);
    }
}
