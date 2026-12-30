<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

/**
 * One membership action per viewer and search kind in this request. A window can
 * load the selected tab and all counts, and a ranked search can fall back to SQL.
 */
class BxDolSearchAccess
{
    private static array $aDenials = [];

    // Module field chips use the same custom search as the module form.
    public static function window(array $aQuery): string
    {
        $sDenial = self::keyword($aQuery['keyword']);
        if ($sDenial === '' && !empty($aQuery['filters']) && count($aQuery['section']) === 1)
            return self::custom($aQuery['section'][0]);

        return $sDenial;
    }

    public static function keyword($mixedKeyword): string
    {
        if (!is_scalar($mixedKeyword) || trim((string)$mixedKeyword) === '')
            return '';

        return self::perform('system', 'keyword search');
    }

    public static function custom(string $sModule): string
    {
        return self::perform($sModule, 'custom search');
    }

    private static function perform(string $sModule, string $sName): string
    {
        $iProfile = (int)bx_get_logged_profile_id();
        if (isset(self::$aDenials[$iProfile][$sModule][$sName]))
            return self::$aDenials[$iProfile][$sModule][$sName];

        // A third-party module or an installation awaiting its migration can
        // have a search form without the corresponding membership action.
        $oAcl = BxDolAcl::getInstance();
        $iAction = $oAcl->getMembershipActionId($sName, $sModule);
        if (!$iAction)
            return '';

        $aCheck = $oAcl->checkAction($iProfile, $iAction, true);
        $sMessage = $aCheck[CHECK_ACTION_RESULT] == CHECK_ACTION_RESULT_ALLOWED
            ? '' : (!empty($aCheck[CHECK_ACTION_MESSAGE]) ? $aCheck[CHECK_ACTION_MESSAGE] : _t('_Access denied'));

        self::$aDenials[$iProfile][$sModule][$sName] = $sMessage;
        return $sMessage;
    }
}
