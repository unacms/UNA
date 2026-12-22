<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Podcasts Podcasts
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Adds the new episodes of the feeds of the podcasts that were created from one.
 */
class BxPodcastsCronImport extends BxDolCron
{
    public function processing()
    {
        $oModule = BxDolModule::getInstance('bx_podcasts');
        if (!$oModule)
            return;

        $iAdded = $oModule->importExternalPodcasts();
        if ($iAdded)
            bx_log('bx_podcasts_import', 'Imported ' . $iAdded . ' episode(s)', BX_LOG_INFO);
    }
}

/** @} */
