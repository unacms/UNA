<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

class BxDolCronUpgradeModulesCheck extends BxDolCron
{
    public function processing()
    {
        // A successful core patch schedules this check in a fresh PHP process.
        // Never install apps implicitly on behalf of a manual series.
        if (getParam('sys_upgrade_series', false)) {
            $oSeries = bx_instance('BxDolUpgradeSeries');
            if (!$oSeries->advance(true))
                throw new RuntimeException($oSeries->getError());
            return;
        }

        if('on' != getParam('sys_autoupdate'))
            return;

        BxDolStudioInstallerUtils::getInstance()->performModulesUpgrade(array(
            'directly' => true,
            'transient' => true,
            'autoupdate' => true
        ));
    }
}

/** @} */
