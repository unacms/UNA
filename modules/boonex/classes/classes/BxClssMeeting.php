<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

class BxClssMeeting
{
    private string $sApi;
    private string $sSecret;

    public function __construct(string $sApi, #[\SensitiveParameter] string $sSecret)
    {
        $this->sApi = rtrim($sApi, '/');
        $this->sSecret = $sSecret;
    }

    public function isConfigured(): bool
    {
        return $this->sSecret !== '' && $this->validUrl($this->sApi)
            && !str_contains($this->sApi, '?');
    }

    // Only the client session URL may leave the server. Never redirect to a signed API call.
    public function join(array $aClass, int $iProfile, string $sName, bool $bModerator): ?string
    {
        if (!$this->isConfigured() || $iProfile <= 0 || trim($sName) === '')
            return null;

        $sId = hash('sha256', BX_DOL_URL_ROOT . ':' . $aClass['id']);
        $aMeeting = array('meetingID' => $sId);
        if ($bModerator) {
            $oInfo = $this->call('create', $aMeeting + array(
                'name' => get_mb_substr($aClass['title'], 0, 64),
                'record' => 'false',
                'allowStartStopRecording' => 'false',
                'endWhenNoModerator' => 'true',
            ));
        } else {
            $oInfo = $this->call('getMeetingInfo', $aMeeting);
            if ((string)$oInfo?->messageKey === 'notFound')
                return '';
        }

        if ((string)$oInfo?->returncode !== 'SUCCESS' || (string)$oInfo->meetingID !== $sId
            || !ctype_digit((string)$oInfo->createTime))
            return null;
        if (!$bModerator && (int)$oInfo->moderatorCount < 1)
            return '';

        $oJoin = $this->call('join', $aMeeting + array(
            'createTime' => (string)$oInfo->createTime,
            'userID' => (string)$iProfile,
            'fullName' => $sName,
            'role' => $bModerator ? 'MODERATOR' : 'VIEWER',
            'redirect' => 'false',
        ));
        $sUrl = (string)$oJoin?->url;
        if ((string)$oJoin?->returncode !== 'SUCCESS' || !$this->validUrl($sUrl)
            || strcasecmp(parse_url($sUrl, PHP_URL_HOST), parse_url($this->sApi, PHP_URL_HOST)) !== 0
            || (parse_url($sUrl, PHP_URL_PORT) ?? 443) !== (parse_url($this->sApi, PHP_URL_PORT) ?? 443))
            return null;

        parse_str((string)parse_url($sUrl, PHP_URL_QUERY), $aSession);
        if (!is_string($aSession['sessionToken'] ?? null) || $aSession['sessionToken'] === '' || isset($aSession['checksum']))
            return null;

        return $sUrl;
    }

    private function validUrl(string $sUrl): bool
    {
        return filter_var($sUrl, FILTER_VALIDATE_URL) && parse_url($sUrl, PHP_URL_SCHEME) === 'https'
            && parse_url($sUrl, PHP_URL_USER) === null && parse_url($sUrl, PHP_URL_FRAGMENT) === null
            && !str_contains($sUrl, '\\');
    }

    private function call(string $sMethod, array $aParams): ?SimpleXMLElement
    {
        $sQuery = http_build_query($aParams, '', '&', PHP_QUERY_RFC3986);
        $sChecksum = hash('sha256', $sMethod . $sQuery . $this->sSecret);
        $sBody = $this->request($this->sApi . '/' . $sMethod . '?' . $sQuery . '&checksum=' . $sChecksum);
        if ($sBody === '' || preg_match('/<!DOCTYPE|\x00/i', $sBody))
            return null;

        $oXml = @simplexml_load_string($sBody, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        return $oXml === false ? null : $oXml;
    }

    protected function request(#[\SensitiveParameter] string $sUrl): string
    {
        $sBody = '';
        $oCurl = curl_init($sUrl);
        curl_setopt_array($oCurl, array(
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_WRITEFUNCTION => static function ($oCurl, $sChunk) use (&$sBody) {
                // The transport limit is in bytes, including multibyte XML.
                if (mb_strlen($sBody, '8bit') + mb_strlen($sChunk, '8bit') > 1048576)
                    return 0;
                $sBody .= $sChunk;
                return mb_strlen($sChunk, '8bit');
            },
        ));
        return curl_exec($oCurl) && curl_getinfo($oCurl, CURLINFO_RESPONSE_CODE) === 200 ? $sBody : '';
    }
}
