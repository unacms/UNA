<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    AzureConnect Azure Connect
 * @ingroup     UnaModules
 *
 * @{
 */

class BxAzrConDb extends BxBaseModConnectDb
{
    function __construct(&$oConfig)
    {
        parent::__construct($oConfig);
    }
    public function hasLegacyLink(int $iAccount): bool
    {
        if (!BxDolModuleQuery::getInstance()->getModuleByName('bx_azrb2c')) {
            return false;
        }

        return (bool)$this->getOne("SELECT 1 FROM `sys_profiles` p
            INNER JOIN `bx_azrb2c_accounts` b ON b.`local_profile` = p.`id`
            WHERE p.`account_id` = :account LIMIT 1", ['account' => $iAccount]);
    }

    /** A migration must never replace either side of a link. */
    public function linkOnce(int $iProfile, string $sRemote): bool
    {
        return 1 === (int)$this->query("INSERT INTO `{$this->sTablePrefix}accounts` (`local_profile`, `remote_profile`)
            SELECT :profile, :remote FROM DUAL WHERE NOT EXISTS
            (SELECT 1 FROM `{$this->sTablePrefix}accounts` WHERE `remote_profile` = :identity OR `local_profile` = :owner)",
            ['profile' => $iProfile, 'remote' => $sRemote, 'identity' => $sRemote, 'owner' => $iProfile]);
    }
}

/** @} */
