<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

/**
 * Match the standard audio and video filters. Unknown options stay with FFmpeg.
 * https://cloudinary.com/documentation/transformation_reference#br_bitrate
 */
class BxDolCloudinaryTranscoder
{
    private const FORMATS = ['applyFilter_Mp3' => 'mp3', 'applyFilter_Mp4' => 'mp4', 'applyFilter_Webm' => 'webm'];

    public static function conversion(string $sMethod, array $aParams): ?array
    {
        $sFormat = self::FORMATS[$sMethod] ?? null;
        if (!$sFormat || ($aParams['force_type'] ?? $sFormat) !== $sFormat)
            return null;

        unset($aParams['force_type']);
        $aSupported = $sFormat === 'mp3' ? ['audio_bitrate'] : ['w', 'h', 'video_bitrate', 'audio_bitrate'];
        if (array_diff(array_keys($aParams), $aSupported))
            return null;

        foreach ($aParams as $mValue)
            if ((!is_string($mValue) && !is_int($mValue)) || !preg_match('/^[1-9][0-9]*$/D', (string)$mValue))
                return null;

        $sAudio = ($aParams['audio_bitrate'] ?? 128) . 'k';
        if ($sFormat === 'mp3')
            return ['format' => $sFormat, 'transformation' => 'br_' . $sAudio . ',af_44100'];

        if (!isset($aParams['w']) && !isset($aParams['h']))
            $aParams['h'] = 360;

        $sVideo = ($aParams['video_bitrate'] ?? 512) . 'k';
        $aOptions = ['c_scale'];
        foreach (['w', 'h'] as $sDimension)
            if (isset($aParams[$sDimension]))
                $aOptions[] = $sDimension . '_' . $aParams[$sDimension];

        if ($sFormat === 'mp4') {
            $aOptions[] = 'vc_h264';
            $aOptions[] = 'ac_aac';
        }
        $aOptions[] = 'af_44100';
        $aOptions[] = "br_av:video_(value_{$sVideo});audio_(value_{$sAudio})";
        return ['format' => $sFormat, 'transformation' => implode(',', $aOptions)];
    }
}
