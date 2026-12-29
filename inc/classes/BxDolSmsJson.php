<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

abstract class BxDolSmsJson extends BxDolSms
{
    protected $_oClient;
    protected $_sSender;

    public function send($sTo, $sMessage, $sFrom = '')
    {
        $sNumber = preg_replace('/[ ()-]/', '', trim($sTo));
        if (!preg_match('/^\+?([1-9][0-9]{3,14})$/D', $sNumber, $aMatch) || trim($sMessage) === '') {
            return false;
        }

        $sSender = trim($sFrom) ?: $this->_sSender;
        if (!$this->_submit($aMatch[1], $sMessage, $sSender)) {
            // A provider error can echo the destination, credentials or a sign-in code.
            $this->_writeLog($this->_sObject . ' did not confirm SMS submission.');
            return false;
        }

        return true;
    }

    abstract protected function _submit(string $sDigits, string $sMessage, string $sSender): bool;

    protected function _post(string $sUrl, string $sAuthorization, array $aPayload, int $iExpected): array
    {
        $this->_oClient ??= new Client();
        try {
            $oResponse = $this->_oClient->request('POST', $sUrl, [
                'headers' => ['Authorization' => $sAuthorization, 'Accept' => 'application/json'],
                'json' => $aPayload,
                'timeout' => max(1, (int)getParam('sys_default_curl_timeout')),
                'allow_redirects' => false,
                'http_errors' => false
            ]);
            if ($oResponse->getStatusCode() !== $iExpected) {
                return [];
            }

            $aResponse = json_decode((string)$oResponse->getBody(), true);
            return is_array($aResponse) ? $aResponse : [];
        } catch (GuzzleException | InvalidArgumentException $oException) {
            // A timeout may occur after acceptance. Retrying here can send a second SMS.
            return [];
        }
    }
}
