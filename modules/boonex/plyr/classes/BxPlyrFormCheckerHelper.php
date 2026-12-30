<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

class BxPlyrFormCheckerHelper
{
    public static function checkAdTag($sValue)
    {
        if($sValue === '') {
            return true;
        }

        if(!is_string($sValue) || !filter_var($sValue, FILTER_VALIDATE_URL) || preg_match('/[<>"\\\\]/', $sValue)) {
            return false;
        }

        $aUrl = parse_url($sValue);
        return !empty($aUrl['host']) && strcasecmp($aUrl['scheme'] ?? '', 'https') === 0
            && !isset($aUrl['user']) && !isset($aUrl['pass']) && !isset($aUrl['fragment']);
    }
}
