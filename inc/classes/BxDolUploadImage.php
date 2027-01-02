<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

/**
 * Optional at-rest optimization of a storage object's private upload staging file.
 * Never rewrite an existing storage file, a remote import or a transcoder's output.
 */
class BxDolUploadImage
{
    private const TYPES = ['jpg' => IMAGETYPE_JPEG, 'jpeg' => IMAGETYPE_JPEG, 'png' => IMAGETYPE_PNG];
    private const MAX_PIXELS = 25000000;
    private const MAX_BYTES = 33554432;

    public static function optimize(string $sPath, string $sExt, array $aPolicy, bool $bAllowWebp): ?string
    {
        $iLimit = (int)($aPolicy['max_side'] ?? 0);
        $bWebp = $bAllowWebp && !empty($aPolicy['webp']) && defined('BX_SYSTEM_CWEBP') && function_exists('proc_open');
        if (!isset(self::TYPES[$sExt]) || (!$bWebp && $iLimit <= 0) || filesize($sPath) > self::MAX_BYTES)
            return null;

        $bPreserve = ($aPolicy['preserve_metadata'] ?? true) !== false;
        $aInfo = @getimagesize($sPath);
        if (!$aInfo || $aInfo[2] !== self::TYPES[$sExt] || !self::supportedImage($sPath, $aInfo, $bPreserve))
            return null;

        $iSide = max($aInfo[0], $aInfo[1]);
        $bResize = $iLimit > 0 && $iSide > $iLimit;
        if (!$bResize && !$bWebp)
            return null;

        $iWidth = $bResize ? max(1, (int)round($aInfo[0] * $iLimit / $iSide)) : $aInfo[0];
        $iHeight = $bResize ? max(1, (int)round($aInfo[1] * $iLimit / $iSide)) : $aInfo[1];
        $iQuality = max(1, min(100, (int)($aPolicy['quality'] ?? 85)));
        return self::encode($sPath, $sExt, [$iWidth, $iHeight], $iQuality, $bResize, $bWebp, $bPreserve);
    }

    private static function encode(string $sPath, string $sExt, array $aSize, int $iQuality, bool $bResize, bool $bWebp, bool $bPreserve): ?string
    {
        [$iWidth, $iHeight] = $aSize;
        $sTarget = tempnam(BX_DIRECTORY_PATH_TMP, 'image-');
        if ($sTarget === false)
            return null;

        try {
            if ($bWebp && self::webp($sPath, $sTarget, $iWidth, $iHeight, $iQuality, $bResize, $bPreserve)
                && self::replace($sPath, $sTarget, $iWidth, $iHeight, IMAGETYPE_WEBP))
                return 'webp';

            if ($bResize && self::resize($sPath, $sTarget, $iWidth, $iHeight, $iQuality, self::TYPES[$sExt], $bPreserve)
                && self::replace($sPath, $sTarget, $iWidth, $iHeight, self::TYPES[$sExt]))
                return $sExt;
        } catch (Throwable) {
            // A missing codec or failed decode must leave the accepted upload intact.
            return null;
        } finally {
            if (is_file($sTarget))
                unlink($sTarget);
        }
        return null;
    }

    private static function supportedImage(string $sPath, array $aInfo, bool $bPreserve): bool
    {
        if (!$aInfo[0] || !$aInfo[1] || $aInfo[0] * $aInfo[1] > self::MAX_PIXELS)
            return false;

        if ($aInfo[2] === IMAGETYPE_JPEG) {
            if (($aInfo['channels'] ?? 0) === 4)
                return false;
            // Dropping orientation without rotating pixels would turn a photo on its side.
            return $bPreserve || (function_exists('exif_read_data') && (int)(@exif_read_data($sPath)['Orientation'] ?? 1) === 1);
        }

        // APNG declares acTL before the first IDAT. Skip unusually long headers as well.
        $sHeader = file_get_contents($sPath, false, null, 0, 65536);
        return $sHeader !== false && str_contains($sHeader, 'IDAT') && !str_contains($sHeader, 'acTL');
    }

    private static function webp(string $sPath, string $sTarget, int $iWidth, int $iHeight, int $iQuality, bool $bResize, bool $bPreserve): bool
    {
        if (!str_starts_with(BX_SYSTEM_CWEBP, '/') || !is_executable(BX_SYSTEM_CWEBP))
            return false;

        $aCommand = [BX_SYSTEM_CWEBP, '-quiet', '-metadata', $bPreserve ? 'all' : 'none', '-q', (string)$iQuality];
        if ($bResize)
            array_push($aCommand, '-resize', (string)$iWidth, (string)$iHeight);
        array_push($aCommand, '-o', $sTarget, '--', $sPath);
        $aDiscard = ['file', '/dev/null', 'w'];
        $rProcess = proc_open($aCommand, [['file', '/dev/null', 'r'], $aDiscard, $aDiscard], $aPipes);
        return is_resource($rProcess) && proc_close($rProcess) === 0;
    }

    private static function resize(string $sPath, string $sTarget, int $iWidth, int $iHeight, int $iQuality, int $iType, bool $bPreserve): bool
    {
        if (!$bPreserve && extension_loaded('gd'))
            return self::resizeGd($sPath, $sTarget, $iWidth, $iHeight, $iQuality, $iType);

        // GD strips profiles. Use a format-specific decoder and retain the original profiles.
        if (!extension_loaded('imagick'))
            return false;

        $oImage = new Imagick();
        try {
            $oImage->readImage(($iType === IMAGETYPE_JPEG ? 'jpeg:' : 'png:') . $sPath);
            if ($oImage->getNumberImages() !== 1)
                return false;
            $oImage->resizeImage($iWidth, $iHeight, Imagick::FILTER_LANCZOS, 1);
            if (!$bPreserve)
                $oImage->stripImage();
            $oImage->setImageCompressionQuality($iQuality);
            return $oImage->writeImage($sTarget);
        } finally {
            $oImage->clear();
        }
    }

    private static function resizeGd(string $sPath, string $sTarget, int $iWidth, int $iHeight, int $iQuality, int $iType): bool
    {
        $aSize = getimagesize($sPath);
        $iBudget = ini_parse_quantity(ini_get('memory_limit'));
        if ($iBudget > 0 && memory_get_usage(true) + 8 * ($aSize[0] * $aSize[1] + $iWidth * $iHeight) > $iBudget)
            return false;

        $bPng = $iType === IMAGETYPE_PNG;
        $oSource = $bPng ? @imagecreatefrompng($sPath) : @imagecreatefromjpeg($sPath);
        if (!$oSource)
            return false;

        $oDest = imagecreatetruecolor($iWidth, $iHeight);
        imagealphablending($oDest, false);
        imagesavealpha($oDest, true);
        if (!imagecopyresampled($oDest, $oSource, 0, 0, 0, 0, $iWidth, $iHeight, imagesx($oSource), imagesy($oSource)))
            return false;
        return $bPng ? imagepng($oDest, $sTarget) : imagejpeg($oDest, $sTarget, $iQuality);
    }

    private static function replace(string $sPath, string $sTarget, int $iWidth, int $iHeight, int $iType): bool
    {
        clearstatcache(true, $sTarget);
        $aOutput = @getimagesize($sTarget);
        return $aOutput && [$aOutput[0], $aOutput[1], $aOutput[2]] === [$iWidth, $iHeight, $iType]
            && filesize($sTarget) < filesize($sPath) && rename($sTarget, $sPath);
    }
}
