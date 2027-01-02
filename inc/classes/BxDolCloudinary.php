<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

/**
 * Cloudinary's raw API preserves original bytes and keeps the extension in the public ID.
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
        $sName = basename($sId);
        if ($iSize <= self::CHUNK_BYTES) {
            $aResult = $this->request('upload', $aFields, new CURLFile($sFile, 'application/octet-stream', $sName));
        } else {
            $aResult = $this->uploadChunks($aFields, $sFile, $sName, $iSize);
        }

        return $this->matches($aResult, $sId, $bPrivate) && empty($aResult['existing'])
            && (int)($aResult['bytes'] ?? 0) === $iSize;
    }

    private function uploadChunks(array $aFields, string $sFile, string $sName, int $iSize): array
    {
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
                    [$sUpload, "Content-Range: bytes $iStart-$iEnd/$iSize"]);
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

    private function endpoint(string $sAction): string
    {
        return 'https://' . self::HOSTS[$this->sRegion] . '/v1_1/' . $this->sCloud . '/raw/' . $sAction;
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

    private function request(string $sAction, array $aFields, CURLFile|CURLStringFile|null $oFile = null, array $aHeaders = []): array
    {
        if (!$this->configured())
            return [];

        $aForm = $this->signedFields($aFields);
        if ($oFile)
            $aForm['file'] = $oFile;
        return $this->post($this->endpoint($sAction), $aForm, $aHeaders);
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
