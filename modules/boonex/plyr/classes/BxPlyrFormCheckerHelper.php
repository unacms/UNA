<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

class BxPlyrFormCheckerHelper extends BxDolStudioFormCheckerHelper
{
    public static function checkAdTag($sValue)
    {
        return BxPlyrAdTag::isValid($sValue);
    }
}
