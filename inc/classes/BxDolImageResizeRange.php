<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/** Limits and cache comparisons for the optional ResizeVar filter range. */
final class BxDolImageResizeRange
{
    private const MIN_EDGE = 16;
    private const MAX_EDGE = 2048;

    public static function limit(int $iEdge): int
    {
        return $iEdge ? max(self::MIN_EDGE, min(self::MAX_EDGE, $iEdge)) : 0;
    }

    public static function dimensions(int $x, int $y, $aParams): array
    {
        if (!self::hasResizeRange($aParams)) {
            return [$x, $y];
        }

        $iMax = max(self::MIN_EDGE, min(self::MAX_EDGE, (int)($aParams['max'] ?? self::MAX_EDGE)));
        $iMin = max(self::MIN_EDGE, min($iMax, (int)($aParams['min'] ?? self::MIN_EDGE)));
        $iStep = max(1, min(self::MAX_EDGE, (int)($aParams['step'] ?? 1)));
        if (!empty($aParams['square_resize']) && empty($aParams['crop_resize'])) {
            $x = $y = max($x, $y);
        }

        // Round up from the minimum. The maximum is also a valid last size for an uneven range.
        $fit = static function ($iEdge) use ($iMin, $iMax, $iStep) {
            if (!$iEdge) {
                return 0;
            }

            $iSteps = intdiv(max(0, $iEdge - $iMin) + $iStep - 1, $iStep);
            return min($iMax, $iMin + $iSteps * $iStep);
        };
        return [$fit($x), $fit($y)];
    }

    private static function hasResizeRange($aParams): bool
    {
        return isset($aParams['min']) || isset($aParams['max']) || isset($aParams['step']);
    }

    public static function needsResize($aParams, array $aDimensions, $aData): bool
    {
        [$x, $y] = $aDimensions;
        if (!$x && !$y) {
            return false;
        }

        // A width-only request drops a previous height constraint. Legacy filters only compare supplied axes.
        $bRange = self::hasResizeRange($aParams);
        return (($bRange || $x) && $x != ($aData['x'] ?? 0)) || (($bRange || $y) && $y != ($aData['y'] ?? 0));
    }
}

/** @} */
