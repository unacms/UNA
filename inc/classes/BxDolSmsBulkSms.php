<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

/** https://www.bulksms.com/developer/json/v1/ */
class BxDolSmsBulkSms extends BxDolSmsJson
{
    protected $_sTokenId;
    protected $_sTokenSecret;

    protected function __construct($aObject, $oTemplate = null, $sDbClassName = '')
    {
        parent::__construct($aObject, $oTemplate, $sDbClassName);
        $this->_sTokenId = trim((string)getParam('sys_sms_bulksms_token_id'));
        $this->_sTokenSecret = trim((string)getParam('sys_sms_bulksms_token_secret'));
        $this->_sSender = trim((string)getParam('sys_sms_bulksms_sender'));
    }

    protected function _submit(string $sDigits, string $sMessage, string $sSender): bool
    {
        if ($this->_sTokenId === '' || $this->_sTokenSecret === '') {
            return false;
        }

        $aPayload = ['to' => '+' . $sDigits, 'body' => $sMessage];
        if ($sSender !== '') {
            $aPayload['from'] = $sSender;
        }

        $aResult = $this->_post('https://api.bulksms.com/v1/messages?auto-unicode=true',
            'Basic ' . base64_encode($this->_sTokenId . ':' . $this->_sTokenSecret), $aPayload, 201);

        return count($aResult) === 1 && !empty($aResult[0]['id'])
            && in_array($aResult[0]['status']['type'] ?? '', ['ACCEPTED', 'SENT', 'DELIVERED'], true);
    }
}
