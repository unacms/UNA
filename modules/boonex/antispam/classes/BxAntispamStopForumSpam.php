<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Antispam Antispam
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Spam detection based on email and ip powered by StopForumSpam service - http://www.stopforumspam.com/
 */
class BxAntispamStopForumSpam extends BxDol
{
    protected $_aKeys = array (
        'ip' => 1,
        'email' => 1,
        'username' => 1,
    );

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Check if user is spammer
     * @param $aValues - array with keys: ip, email, username
     * @param $sDesc - desctiption, for example: join
     * @return true - on positive detection, false - on error or no spammer detection
     */
    public function isSpammer ($aValues, $sDesc)
    {
        if (!getParam('bx_antispam_stopforumspam_enable'))
            return false;

        if (!$aValues || !is_array($aValues))
            return false;

        $aRequestParams = array ('f' => 'json');
        foreach ($this->_aKeys as $k => $b)
            if (isset($aValues[$k]))
                $aRequestParams[$k] = rawurlencode($aValues[$k]);

        $s = bx_file_get_contents('http://www.stopforumspam.com/api', $aRequestParams);
        if (!$s)
            return false;

        $aResult = json_decode($s, true);
        if (null === $aResult || !$aResult['success'])
            return false;

        foreach ($this->_aKeys as $k => $b) {
            if (isset($aResult[$k]) && isset($aResult[$k]['appears']) && $aResult[$k]['appears']) {
                $this->onPositiveDetection($sDesc);
                return true;
            }
        }

        return false;
    }

    public function isConfigured()
    {
        return getParam('bx_antispam_stopforumspam_enable') == 'on' && trim((string)getParam('bx_antispam_stopforumspam_api_key')) !== '';
    }

    public function canSubmit($aValues)
    {
        return is_array($aValues) && is_string($aValues['username'] ?? null) && trim($aValues['username']) !== ''
            && is_string($aValues['email'] ?? null) && filter_var($aValues['email'], FILTER_VALIDATE_EMAIL)
            && is_string($aValues['ip'] ?? null) && filter_var($aValues['ip'], FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE);
    }

    public function submitSpammer ($aValues, $sEvidences = false)
    {
        if(!$this->isConfigured() || !$this->canSubmit($aValues) || !function_exists('curl_init'))
            return false;

        // https://www.stopforumspam.com/usage documents a 200 with no response body.
        $iStatus = 0;
        $sResult = $this->postReport([
            'username' => $aValues['username'],
            'email' => $aValues['email'],
            'ip_addr' => $aValues['ip'],
            'evidence' => is_string($sEvidences) ? $sEvidences : '',
            'api_key' => trim(getParam('bx_antispam_stopforumspam_api_key')),
        ], $iStatus);

        return $iStatus === 200 && is_string($sResult) && trim($sResult) === '';
    }

    protected function postReport($aFields, &$iStatus)
    {
        return bx_file_get_contents('https://www.stopforumspam.com/add', $aFields, 'post', [], $iStatus, [], 10, [
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
    }


    public function onPositiveDetection ($sExtraData = '')
    {
        $o = bx_instance('DNSBlacklists', array(), 'bx_antispam');
        $o->onPositiveDetection (getVisitorIP(false), $sExtraData, 'stopforumspam');
    }
}

/** @} */
