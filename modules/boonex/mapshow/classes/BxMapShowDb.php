<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    MapShow Members Map
 * @ingroup     UnaModules
 *
 * @{
 */

class BxMapShowDb extends BxBaseModGeneralDb
{
    public function share($iProfile, $aArea, $iExpires)
    {
        $sTable = $this->_oConfig->CNF['TABLE_ENTRIES'];
        $this->query("DELETE FROM `{$sTable}` WHERE `expires` <= :now LIMIT 100", ['now' => time()]);
        return $this->query("INSERT INTO `{$sTable}` (`profile_id`, `lat`, `lng`, `expires`)
            VALUES (:profile, :lat, :lng, :expires)
            ON DUPLICATE KEY UPDATE `lat` = VALUES(`lat`), `lng` = VALUES(`lng`), `expires` = VALUES(`expires`)",
            ['profile' => $iProfile, 'lat' => $aArea['lat'], 'lng' => $aArea['lng'], 'expires' => $iExpires]) !== false;
    }

    public function withdraw($iProfile)
    {
        $sTable = $this->_oConfig->CNF['TABLE_ENTRIES'];
        return $this->query("DELETE FROM `{$sTable}` WHERE `profile_id` = :profile", ['profile' => $iProfile]) !== false;
    }

    public function isSharing($iProfile, $iCutoff)
    {
        $sTable = $this->_oConfig->CNF['TABLE_ENTRIES'];
        return (bool)$this->getOne("SELECT 1 FROM `{$sTable}` WHERE `profile_id` = :profile AND `expires` > :cutoff",
            ['profile' => $iProfile, 'cutoff' => $iCutoff]);
    }

    public function getAreas($iCutoff)
    {
        $sTable = $this->_oConfig->CNF['TABLE_ENTRIES'];
        return $this->getAll("SELECT `s`.`lat`, `s`.`lng`, COUNT(*) AS `members` FROM `{$sTable}` AS `s`
            INNER JOIN `sys_profiles` AS `p` ON `p`.`id` = `s`.`profile_id`
            INNER JOIN `sys_modules` AS `m` ON `m`.`name` = `p`.`type`
            WHERE `s`.`expires` > :cutoff AND `p`.`status` = 'active' AND `m`.`enabled` = 1
            GROUP BY `s`.`lat`, `s`.`lng` ORDER BY `members` DESC, `s`.`lat`, `s`.`lng` LIMIT 500",
            ['cutoff' => $iCutoff]);
    }
}

/** @} */
