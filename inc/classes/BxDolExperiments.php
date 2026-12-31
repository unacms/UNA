<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

/**
 * Studio feature flags and two-variant experiments. A is the existing behaviour.
 * Choose a variant before rendering. Never use a flag to grant permissions.
 */
class BxDolExperiments
{
    public static function isValidName($sName)
    {
        return is_string($sName) && preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $sName);
    }

    public static function isEnabled($sName)
    {
        return self::getVariant($sName) === 'B';
    }

    public static function getVariant($sName)
    {
        if (!self::isValidName($sName)) {
            return 'A';
        }

        $aFlag = BxDolExperimentsQuery::getFlag($sName);
        return self::variantFor($aFlag, ($aFlag['mode'] ?? '') === 'test' ? getLoggedId() : 0);
    }

    public static function variantFor($aFlag, $iAccount)
    {
        $sMode = $aFlag['mode'] ?? 'off';
        if ($sMode === 'on') {
            return 'B';
        }
        if ($sMode !== 'test' || $iAccount <= 0) {
            return 'A';
        }

        // Keep the same bucket when the share changes. No new identifier or per-member record.
        $iBucket = (int)sprintf('%u', crc32($aFlag['name'] . ':' . (int)$iAccount)) % 100;
        return $iBucket < (int)$aFlag['percent_b'] ? 'B' : 'A';
    }
}
