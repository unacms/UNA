<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

/**
 * Cloudinary stores original files as raw assets and handles audio and video conversions separately.
 * https://cloudinary.com/documentation/image_upload_api_reference
 */
class BxDolCloudinary
{
    private const HOSTS = ['US' => 'api.cloudinary.com', 'EU' => 'api-eu.cloudinary.com', 'AP' => 'api-ap.cloudinary.com'];
    private const CHUNK_BYTES = 10000000;

    public function __construct(
        private string $sCloud,
        private string $sKey,
        #[\SensitiveParameter] private string $sSecret,
        private string $sRegion
    ) {}

    public static function fromSettings(): self
    {
        return new self(
            trim((string)getParam('sys_storage_cloudinary_cloud')),
            trim((string)getParam('sys_storage_cloudinary_key')),
            trim((string)getParam('sys_storage_cloudinary_secret')),
            (string)getParam('sys_storage_cloudinary_region')
        );
    }

    public function configured(): bool
    {
        return isset(self::HOSTS[$this->sRegion]) && preg_match('/^[a-zA-Z0-9_-]+$/D', $this->sCloud)
            && $this->sKey !== '' && $this->sSecret !== '';
    }

    public function url(string $sId, bool $bPrivate, int $iLifetime, bool $bAttachment = false): string
    {
        if (!$this->configured())
            return '';

        if (!$bPrivate && !$bAttachment)
            return 'https://res.cloudinary.com/' . $this->sCloud . '/raw/upload/' . $sId;

        $aFields = [
            'public_id' => $sId,
            'format' => pathinfo($sId, PATHINFO_EXTENSION),
            'type' => $this->deliveryType($bPrivate),
            'expires_at' => $this->timestamp() + max(1, $iLifetime),
        ];
        if ($bAttachment)
            $aFields['attachment'] = 'true';

        return $this->endpoint('download') . '?' . http_build_query($this->signedFields($aFields), '', '&', PHP_QUERY_RFC3986);
    }

    public function upload(string $sId, bool $bPrivate, string $sFile): bool
    {
        if (!$this->configured() || !is_readable($sFile) || !($iSize = filesize($sFile)))
            return false;

        $aFields = ['public_id' => $sId, 'type' => $this->deliveryType($bPrivate), 'overwrite' => 'false'];
        $aResult = $this->uploadAsset($aFields, $sFile, basename($sId), $iSize, 'raw');

        return $this->matches($aResult, $sId, $bPrivate) && empty($aResult['existing'])
            && (int)($aResult['bytes'] ?? 0) === $iSize;
    }

    /**
     * Apply an incoming transformation. The working asset is authenticated even for public originals.
     * A failed transfer never replaces the input needed by the local encoder.
     */
    public function convert(string $sFile, string $sFormat, string $sTransformation): bool
    {
        if (!$this->configured() || !is_readable($sFile) || !($iSize = filesize($sFile))
            || !in_array($sFormat, ['mp3', 'mp4', 'webm'], true) || !extension_loaded('fileinfo') || !extension_loaded('curl'))
            return false;

        $sId = 'una/transcode/' . bin2hex(random_bytes(16));
        $aFields = [
            'public_id' => $sId, 'type' => 'authenticated', 'overwrite' => 'false',
            'format' => $sFormat, 'transformation' => $sTransformation,
        ];
        $sOutput = tempnam(dirname($sFile), 'converted_');
        if (!$sOutput)
            return false;

        $bCleanup = true;
        try {
            $aAsset = $this->uploadAsset($aFields, $sFile, 'original', $iSize, 'video');
            if (!empty($aAsset['existing'])) {
                $bCleanup = false;
                return false;
            }
            $iBytes = (int)($aAsset['bytes'] ?? 0);
            if (($aAsset['public_id'] ?? '') !== $sId || ($aAsset['resource_type'] ?? '') !== 'video'
                || ($aAsset['type'] ?? '') !== 'authenticated' || ($aAsset['format'] ?? '') !== $sFormat || $iBytes <= 0)
                return false;

            $aDownload = $this->signedFields([
                'public_id' => $sId, 'type' => 'authenticated', 'format' => $sFormat,
                'expires_at' => $this->timestamp() + BX_DOL_FILE_TRANSFER_TIMEOUT,
            ]);
            $sUrl = $this->endpoint('download', 'video') . '?' . http_build_query($aDownload, '', '&', PHP_QUERY_RFC3986);
            if (!$this->downloadConversion($sUrl, $sOutput, $iBytes))
                return false;

            clearstatcache(true, $sOutput);
            $aTypes = ['mp3' => ['audio/mpeg'], 'mp4' => ['video/mp4'], 'webm' => ['video/webm']];
            $sType = (new finfo(FILEINFO_MIME_TYPE))->file($sOutput);
            return filesize($sOutput) === $iBytes && in_array($sType, $aTypes[$sFormat], true) && rename($sOutput, $sFile);
        } finally {
            if (is_file($sOutput))
                unlink($sOutput);
            if ($bCleanup) {
                $aResult = $this->request('destroy', [
                    'public_id' => $sId, 'type' => 'authenticated', 'invalidate' => 'true',
                ], null, [], 'video');
                if (!in_array($aResult['result'] ?? '', ['ok', 'not found'], true))
                    bx_log('sys_transcoder', 'Cloudinary cleanup failed for ' . $sId, BX_LOG_ERR);
            }
        }
    }

    protected function downloadConversion(#[\SensitiveParameter] string $sUrl, string $sFile, int $iBytes): bool
    {
        $rFile = fopen($sFile, 'wb');
        if (!$rFile)
            return false;

        try {
            $oCurl = curl_init($sUrl);
            curl_setopt_array($oCurl, [
                CURLOPT_FILE => $rFile,
                CURLOPT_FAILONERROR => true,
                CURLOPT_MAXFILESIZE => $iBytes,
                CURLOPT_CONNECTTIMEOUT => (int)getParam('sys_default_curl_timeout'),
                CURLOPT_TIMEOUT => BX_DOL_FILE_TRANSFER_TIMEOUT,
            ]);
            return curl_exec($oCurl) && curl_getinfo($oCurl, CURLINFO_RESPONSE_CODE) === 200;
        } finally {
            fclose($rFile);
        }
    }

    private function uploadAsset(array $aFields, string $sFile, string $sName, int $iSize, string $sResource): array
    {
        if ($iSize <= self::CHUNK_BYTES)
            return $this->request('upload', $aFields, new CURLFile($sFile, 'application/octet-stream', $sName), [], $sResource);

        $rFile = fopen($sFile, 'rb');
        if (!$rFile)
            return [];

        try {
            $sUpload = 'X-Unique-Upload-Id: ' . bin2hex(random_bytes(16));
            for ($iStart = 0; $iStart < $iSize; $iStart += self::CHUNK_BYTES) {
                $iEnd = min($iStart + self::CHUNK_BYTES, $iSize) - 1;
                $sData = stream_get_contents($rFile, $iEnd - $iStart + 1);
                if ($sData === false || ftell($rFile) !== $iEnd + 1)
                    return [];

                $aResult = $this->request('upload', $aFields, new CURLStringFile($sData, $sName),
                    [$sUpload, "Content-Range: bytes $iStart-$iEnd/$iSize"], $sResource);
                if (!$aResult || ($iEnd + 1 < $iSize && ($aResult['done'] ?? null) !== false))
                    return [];
            }
            return $aResult;
        } finally {
            fclose($rFile);
        }
    }

    public function remove(string $sId, bool $bPrivate): bool
    {
        $aResult = $this->request('destroy', [
            'public_id' => $sId, 'type' => $this->deliveryType($bPrivate), 'invalidate' => 'true'
        ]);
        return in_array($aResult['result'] ?? '', ['ok', 'not found'], true);
    }

    public function move(string $sFrom, string $sTo, bool $bPrivate): bool
    {
        $aResult = $this->request('rename', [
            'from_public_id' => $sFrom, 'to_public_id' => $sTo,
            'type' => $this->deliveryType(!$bPrivate), 'to_type' => $this->deliveryType($bPrivate),
            'invalidate' => 'true', 'overwrite' => 'false'
        ]);
        return $this->matches($aResult, $sTo, $bPrivate);
    }

    private function matches(array $aResult, string $sId, bool $bPrivate): bool
    {
        return ($aResult['public_id'] ?? '') === $sId && ($aResult['resource_type'] ?? '') === 'raw'
            && ($aResult['type'] ?? '') === $this->deliveryType($bPrivate);
    }

    private function deliveryType(bool $bPrivate): string
    {
        return $bPrivate ? 'authenticated' : 'upload';
    }

    private function endpoint(string $sAction, string $sResource = 'raw'): string
    {
        return 'https://' . self::HOSTS[$this->sRegion] . '/v1_1/' . $this->sCloud . '/' . $sResource . '/' . $sAction;
    }

    protected function timestamp(): int
    {
        return time();
    }

    private function signedFields(array $aFields): array
    {
        $aFields['timestamp'] = $this->timestamp();
        ksort($aFields);
        $aPairs = [];
        foreach ($aFields as $sName => $sValue)
            $aPairs[] = $sName . '=' . $sValue;

        $aFields['signature'] = hash('sha256', implode('&', $aPairs) . $this->sSecret);
        $aFields['api_key'] = $this->sKey;
        return $aFields;
    }

    private function request(string $sAction, array $aFields, CURLFile|CURLStringFile|null $oFile = null, array $aHeaders = [], string $sResource = 'raw'): array
    {
        if (!$this->configured())
            return [];

        $aForm = $this->signedFields($aFields);
        if ($oFile)
            $aForm['file'] = $oFile;
        return $this->post($this->endpoint($sAction, $sResource), $aForm, $aHeaders);
    }

    protected function post(string $sUrl, #[\SensitiveParameter] array $aForm, array $aHeaders): array
    {
        $oCurl = curl_init($sUrl);
        curl_setopt_array($oCurl, [
            CURLOPT_POSTFIELDS => $aForm,
            CURLOPT_HTTPHEADER => $aHeaders,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FAILONERROR => true,
            CURLOPT_CONNECTTIMEOUT => (int)getParam('sys_default_curl_timeout'),
            CURLOPT_TIMEOUT => BX_DOL_FILE_TRANSFER_TIMEOUT,
        ]);
        $sReply = curl_exec($oCurl);
        if ($sReply === false || curl_getinfo($oCurl, CURLINFO_RESPONSE_CODE) !== 200)
            return [];

        $aResult = json_decode($sReply, true);
        return is_array($aResult) && !isset($aResult['error']) ? $aResult : [];
    }
}
