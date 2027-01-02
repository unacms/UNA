<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Shopify Shopify
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Entry forms helper functions
 */
class BxShopifyFormsEntryHelper extends BxBaseModTextFormsEntryHelper
{
    public function __construct($oModule)
    {
        parent::__construct($oModule);
    }

    public function onDataDeleteAfter($iContentId, $aContentInfo, $oProfile)
    {
        $this->_oModule->listingImage()->remove((int)$iContentId);
        return parent::onDataDeleteAfter($iContentId, $aContentInfo, $oProfile);
    }
}

/** @} */
