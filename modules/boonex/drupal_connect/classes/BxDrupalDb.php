<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    DrupalConnect Drupal Connect
 * @ingroup     UnaModules
 *
 * @{
 */

class BxDrupalDb extends BxBaseModConnectDb
{
    function __construct(&$oConfig)
    {
        parent::__construct($oConfig);
    }
    /** Never reassign a profile or a Drupal ID if another registration completed first. */
    public function linkNewAccount(int $iProfile, string $sUid): bool
    {
        return 1 === (int)$this->query("INSERT INTO `{$this->sTablePrefix}accounts` (`local_profile`, `remote_profile`)
            SELECT :profile, :uid FROM DUAL WHERE NOT EXISTS
            (SELECT 1 FROM `{$this->sTablePrefix}accounts` WHERE `remote_profile` = :remote OR `local_profile` = :local)",
            ['profile' => $iProfile, 'uid' => $sUid, 'remote' => $sUid, 'local' => $iProfile]);
    }
}

/** @} */
