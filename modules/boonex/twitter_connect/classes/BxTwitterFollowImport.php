<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

/**
 * One explicit X authorization per page. Never persist the access token or list.
 */
class BxTwitterFollowImport
{
    const PAGE_SIZE = 100;
    const SESSION_KEY = 'bx_twitter_follow_request';

    public function __construct(
        private BxTwitterDb $oDb,
        private ClientInterface $oHttp,
        private string $sClient,
        private string $sSecret,
        private string $sCallback
    ) {}

    public function start($bDiscoverable, $sCursor = '')
    {
        $iProfile = (int)bx_get_logged_profile_id();
        $sRemote = (string)$this->oDb->getRemoteProfileId($iProfile);
        if (!$iProfile || !self::validId($sRemote))
            return false;

        $sState = bin2hex(random_bytes(32));
        $sVerifier = bin2hex(random_bytes(32));
        BxDolSession::getInstance()->setValue(self::SESSION_KEY, [
            'profile' => $iProfile, 'remote' => $sRemote, 'state' => $sState,
            'verifier' => $sVerifier, 'expires' => time() + 300,
            'discoverable' => $bDiscoverable, 'cursor' => $sCursor
        ]);
        return 'https://x.com/i/oauth2/authorize?' . http_build_query([
            'response_type' => 'code', 'client_id' => $this->sClient, 'redirect_uri' => $this->sCallback,
            'scope' => $bDiscoverable ? 'tweet.read users.read' : 'tweet.read users.read follows.read',
            'state' => $sState, 'code_challenge_method' => 'S256',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $sVerifier, true)), '+/', '-_'), '=')
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function finish($sState, $sCode)
    {
        $oSession = BxDolSession::getInstance();
        $aRequest = $oSession->getValue(self::SESSION_KEY);
        if (!$aRequest || !is_string($sState) || !hash_equals($aRequest['state'], $sState))
            return false;

        $oSession->unsetValue(self::SESSION_KEY);
        $iProfile = (int)bx_get_logged_profile_id();
        if (!$iProfile || $aRequest['profile'] !== $iProfile || $aRequest['expires'] < time() ||
            !is_string($sCode) || $sCode === '' || $aRequest['remote'] !== (string)$this->oDb->getRemoteProfileId($iProfile))
            return false;

        $aToken = $this->request('POST', 'oauth2/token', [
            'auth' => [$this->sClient, $this->sSecret],
            'form_params' => [
                'grant_type' => 'authorization_code', 'code' => $sCode, 'redirect_uri' => $this->sCallback,
                'code_verifier' => $aRequest['verifier']
            ]
        ]);
        if (empty($aToken['access_token']) || !is_string($aToken['access_token']) ||
            !preg_match('/^[a-zA-Z0-9._~+\/=-]+$/D', $aToken['access_token']))
            return false;

        $aOptions = ['headers' => ['Authorization' => 'Bearer ' . $aToken['access_token']]];
        $aMe = $this->request('GET', 'users/me', $aOptions);
        $sId = $aRequest['remote'];
        if (($aMe['data']['id'] ?? null) !== $sId)
            return false;

        if ($aRequest['discoverable']) {
            $this->oDb->setDiscoverable($iProfile, $sId, true);
            return $this->oDb->canBeFound($iProfile) ? [] : false;
        }

        $aOptions['query'] = ['max_results' => self::PAGE_SIZE];
        if ($aRequest['cursor'] !== '')
            $aOptions['query']['pagination_token'] = $aRequest['cursor'];
        $aPage = $this->request('GET', 'users/' . $sId . '/following', $aOptions);
        $aUsers = $aPage['data'] ?? [];
        $sNext = $aPage['meta']['next_token'] ?? '';
        if (!is_array($aUsers) || !array_is_list($aUsers) || count($aUsers) > self::PAGE_SIZE ||
            ($aPage['meta']['result_count'] ?? null) !== count($aUsers) || !is_string($sNext))
            return false;

        $aIds = [];
        foreach ($aUsers as $aUser) {
            if (!self::validId($aUser['id'] ?? null))
                return false;
            $aIds[] = $aUser['id'];
        }

        $oConnection = BxDolConnection::getObjectInstance('sys_profiles_subscriptions');
        if (!$oConnection)
            return false;

        $iAdded = 0;
        $aTargets = $this->oDb->getFollowMatches($aIds);
        $oConnection->primeConnections($iProfile, $aTargets);
        foreach ($aTargets as $iTarget) {
            $iTarget = (int)$iTarget;
            if (!$iTarget || $iProfile === $iTarget || $oConnection->isConnected($iProfile, $iTarget))
                continue;

            $oProfile = BxDolProfile::getInstance($iTarget);
            if (!$oProfile || !$oProfile->isActive() || $oProfile->checkAllowedProfileView() !== CHECK_ACTION_RESULT_ALLOWED)
                continue;

            $aResult = $oConnection->actionAdd($iTarget, $iProfile);
            if (($aResult['err'] ?? true) === false)
                ++$iAdded;
        }

        return ['added' => $iAdded, 'cursor' => $sNext];
    }

    private static function validId($sId)
    {
        return is_string($sId) && preg_match('/^[1-9][0-9]{0,19}$/D', $sId);
    }

    private function request($sMethod, $sPath, $aOptions)
    {
        try {
            $oResponse = $this->oHttp->request($sMethod, 'https://api.x.com/2/' . $sPath, $aOptions + [
                'allow_redirects' => false, 'timeout' => 8, 'http_errors' => false
            ]);
            if ($oResponse->getStatusCode() !== 200)
                return false;

            $aResult = json_decode((string)$oResponse->getBody(), true);
            return is_array($aResult) && empty($aResult['errors']) && empty($aResult['error']) ? $aResult : false;
        } catch (GuzzleException $e) {
            return false;
        }
    }
}
