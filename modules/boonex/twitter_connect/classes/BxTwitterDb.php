<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    TwitterConnect Twitter Connect
 * @ingroup     UnaModules
 *
 * @{
 */

class BxTwitterDb extends BxBaseModConnectDb
{
    function __construct(&$oConfig)
    {
        parent::__construct($oConfig);
    }

    public function canBeFound($iProfile)
    {
        return (bool)$this->getOne("SELECT `discoverable` FROM `{$this->sTablePrefix}accounts` WHERE `local_profile` = :id", ['id' => $iProfile]);
    }

    public function setDiscoverable($iProfile, $sRemote, $bEnabled)
    {
        return $this->query("UPDATE `{$this->sTablePrefix}accounts` SET `discoverable` = :enabled
            WHERE `local_profile` = :id AND `remote_profile` = :remote", [
                'enabled' => (int)$bEnabled, 'id' => $iProfile, 'remote' => $sRemote
            ]);
    }

    public function getFollowMatches(array $aIds)
    {
        if (!$aIds)
            return [];

        // Keep decimal IDs quoted. Numeric SQL comparisons lose precision for large IDs.
        $sIds = implode(',', array_map([$this, 'escape'], $aIds));
        return $this->getColumn("SELECT MIN(`local_profile`) FROM `{$this->sTablePrefix}accounts`
            WHERE `remote_profile` IN ($sIds)
            GROUP BY `remote_profile` HAVING COUNT(*) = 1 AND MIN(`discoverable`) = 1");
    }
}

/** @} */
