<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

/** https://gatewayapi.com/docs/message/overview/ */
class BxDolSmsGatewayApi extends BxDolSmsJson
{
    protected $_sToken;
    protected $_bEu;

    protected function __construct($aObject, $oTemplate = null, $sDbClassName = '')
    {
        parent::__construct($aObject, $oTemplate, $sDbClassName);
        $this->_sToken = trim((string)getParam('sys_sms_gatewayapi_token'));
        $this->_sSender = trim((string)getParam('sys_sms_gatewayapi_sender'));
        $this->_bEu = getParam('sys_sms_gatewayapi_eu') === 'on';
    }

    protected function _submit(string $sDigits, string $sMessage, string $sSender): bool
    {
        if ((string)(int)$sDigits !== $sDigits || $sSender === '' || $this->_sToken === '' || preg_match('/\s/', $this->_sToken)) {
            return false;
        }

        $sUrl = $this->_bEu ? 'https://messaging.gatewayapi.eu/mobile/single' : 'https://messaging.gatewayapi.com/mobile/single';
        $aResult = $this->_post($sUrl, 'Token ' . $this->_sToken, [
            'recipient' => (int)$sDigits,
            'sender' => $sSender,
            'message' => $sMessage
        ], 202);

        return !empty($aResult['msg_id']) && is_string($aResult['msg_id']) && ($aResult['recipient'] ?? null) === (int)$sDigits;
    }
}
