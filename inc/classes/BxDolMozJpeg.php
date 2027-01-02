<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

/**
 * Optional lossless post-processing of a local transcoder working copy.
 * The operator supplies the absolute path to MozJPEG's jpegtran, without options.
 */
class BxDolMozJpeg
{
    // Limit extra work per uncached image, including high density copies.
    private const MAX_PIXELS = 16777216;
    private const MAX_BYTES = 16777216;
    private const TIMEOUT_NS = 3000000000;

    public static function optimize(string $sFile, string $sBinary): bool
    {
        if (!self::available($sBinary)) {
            return false;
        }

        clearstatcache(true, $sFile);
        $iBytes = @filesize($sFile);
        if (!$iBytes || $iBytes > self::MAX_BYTES) {
            return false;
        }
        $aImage = @getimagesize($sFile);
        if (!$aImage || $aImage[2] !== IMAGETYPE_JPEG || $aImage[0] * $aImage[1] > self::MAX_PIXELS) {
            return false;
        }

        $sOutput = @tempnam(dirname($sFile), 'mozjpeg_');
        if (!$sOutput) {
            return false;
        }

        try {
            if (!static::run($sBinary, $sFile, $sOutput) || !self::smallerCopy($sOutput, $aImage, $iBytes)) {
                return false;
            }

            return @rename($sOutput, $sFile);
        } finally {
            if (is_file($sOutput)) {
                @unlink($sOutput);
            }
        }
    }

    private static function available(string $sBinary): bool
    {
        if (!str_starts_with($sBinary, '/') || str_contains($sBinary, "\0") || !is_file($sBinary) || !is_executable($sBinary)) {
            return false;
        }

        foreach (['proc_open', 'proc_get_status', 'proc_terminate', 'proc_close'] as $sFunction) {
            if (!function_exists($sFunction)) {
                return false;
            }
        }
        return true;
    }

    protected static function run(string $sBinary, string $sFile, string $sOutput): bool
    {
        // No shell or user filenames in the command. File descriptors also avoid blocking on a full pipe.
        $rProcess = @proc_open([$sBinary, '-copy', 'all', '-optimize', '-progressive'], [
            ['file', $sFile, 'rb'],
            ['file', $sOutput, 'wb'],
            ['file', '/dev/null', 'ab'],
        ], $aPipes);
        if (!$rProcess) {
            return false;
        }

        try {
            $iDeadline = hrtime(true) + self::TIMEOUT_NS;
            do {
                $aStatus = proc_get_status($rProcess);
                if (!$aStatus['running']) {
                    return $aStatus['exitcode'] === 0;
                }
                usleep(10000);
            } while (hrtime(true) < $iDeadline);

            proc_terminate($rProcess, 9);
            return false;
        } finally {
            proc_close($rProcess);
        }
    }

    private static function smallerCopy(string $sOutput, array $aImage, int $iBytes): bool
    {
        clearstatcache(true, $sOutput);
        $iSize = @filesize($sOutput);
        if (!$iSize || $iSize >= $iBytes || @file_get_contents($sOutput, false, null, -2) !== "\xFF\xD9") {
            return false;
        }

        $aCopy = @getimagesize($sOutput);
        return $aCopy && $aCopy[2] === IMAGETYPE_JPEG && $aCopy[0] === $aImage[0] && $aCopy[1] === $aImage[1];
    }
}
