<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * Sign-in hand-off to an app (NEO on the web and on phones) after a sign-in on the site's own pages, for
 * connect apps whose sign-in runs through the provider's pages and ends with the site's session cookie,
 * which an app on another origin never gets.
 *
 * 1. The app opens a connect module's `app_start` with `return` (its `/auth/complete` address, whose origin
 *    is in Studio > API > Origins) and `challenge` (PKCE S256: base64url of the SHA-256 of a random
 *    verifier only the app holds). start() keeps both in the browser's session.
 * 2. The module signs the member in as on the site (two-factor sign-in included); its last redirect goes to
 *    the module's `app_finish` instead (BxBaseModConnectModule::_getRelocateUrl).
 * 3. finish() makes a one-time code for the signed-in account, bound to the return address and the
 *    challenge, ends the site session it started in that browser and sends the browser to `return?code=`.
 * 4. The app posts code, verifier and return address to `system/auth_code_exchange/TemplServiceLogin`;
 *    exchange() takes the code (it works once, for CODE_TTL seconds) and checks both bindings.
 *
 * A code without its verifier is useless, so a code read from a URL, or one an attacker gets for their
 * own account and sends to someone's app (sign-in CSRF), signs nobody in.
 */
class BxDolAuthHandoff
{
    /** sys_keys scope of the codes */
    const KEY_SCOPE = 3;

    /** how long a code works, seconds */
    const CODE_TTL = 120;

    /** how long a started sign-in waits for the provider and two-factor sign-in, seconds */
    const PENDING_TTL = 1800;

    /** the path of the app's page that takes the code */
    const RETURN_PATH = '/auth/complete';

    const SESSION_KEY = 'sys_auth_handoff';

    /**
     * The return address when an app may get codes there: its path is RETURN_PATH, it has no user,
     * query or fragment, and its origin (scheme://host[:port]) is listed in Studio > API > Origins.
     * @return string|false
     */
    public static function getReturnUrl($sUrl)
    {
        return self::getAppUrl($sUrl, self::RETURN_PATH);
    }

    /**
     * An address of an app the site may send the browser to: its path is $sPath, it has no user, query or
     * fragment, and its origin (scheme://host[:port]) is listed in Studio > API > Origins.
     * @return string|false
     */
    public static function getAppUrl($sUrl, $sPath)
    {
        if (!is_string($sUrl) || $sUrl === '' || strlen($sUrl) > 512 || preg_match('/[\s\\\\]/', $sUrl)) {
            return false;
        }

        $a = parse_url($sUrl);
        if (!is_array($a) || empty($a['scheme']) || empty($a['host']) || !isset($a['path'])) {
            return false;
        }

        if (isset($a['user']) || isset($a['pass']) || isset($a['query']) || isset($a['fragment'])) {
            return false;
        }

        if (!preg_match('/^[a-z][a-z0-9+.-]*$/', $a['scheme']) || !preg_match('/^[A-Za-z0-9.-]+$/', $a['host'])) {
            return false;
        }

        if ($sPath !== $a['path']) {
            return false;
        }

        $sOrigin = $a['scheme'] . '://' . $a['host'] . (isset($a['port']) ? ':' . (int)$a['port'] : '');
        // the same address put together again, so nothing parse_url skipped gets through
        if ($sOrigin . $sPath !== $sUrl) {
            return false;
        }

        $oApiQuery = BxDolApiQuery::getInstance();
        $sAllowed = $oApiQuery->getOrigin($sOrigin) ?: $oApiQuery->getOrigin($sOrigin . '/');

        // the address is made from the operator's list and the fixed path, nothing of the request is in it
        return $sAllowed ? rtrim($sAllowed, '/') . $sPath : false;
    }

    /**
     * A PKCE S256 challenge: 43 base64url characters.
     */
    public static function isChallenge($s)
    {
        return is_string($s) && (bool)preg_match('/^[A-Za-z0-9_-]{43}$/D', $s);
    }

    /**
     * The PKCE S256 challenge of a verifier (RFC 7636: 43 to 128 unreserved characters).
     * @return string|false
     */
    public static function getChallenge($sVerifier)
    {
        if (!is_string($sVerifier) || !preg_match('/^[A-Za-z0-9._~-]{43,128}$/D', $sVerifier)) {
            return false;
        }

        return rtrim(strtr(base64_encode(hash('sha256', $sVerifier, true)), '+/', '-_'), '=');
    }

    /**
     * Keep a started hand-off in the browser's session: the return address, the challenge and whether the
     * browser was signed in already (then finish() leaves that session alone).
     * @return bool false when the return address isn't allowed or the challenge isn't one
     */
    public static function start($sReturn, $sChallenge, $sMethod)
    {
        if (!self::getReturnUrl($sReturn) || !self::isChallenge($sChallenge)) {
            return false;
        }

        BxDolSession::getInstance()->setValue(self::SESSION_KEY, [
            'return' => $sReturn,
            'challenge' => $sChallenge,
            'method' => (string)$sMethod,
            'time' => time(),
            'was_logged' => isLogged() ? 1 : 0,
        ]);

        return true;
    }

    /**
     * The hand-off this browser started and hasn't finished, false when there is none or it waited too long.
     */
    public static function getPending()
    {
        $oSession = BxDolSession::getInstance();
        $a = $oSession->getValue(self::SESSION_KEY);
        if (!is_array($a) || empty($a['return']) || empty($a['challenge']) || empty($a['time'])) {
            return false;
        }

        if ((int)$a['time'] + self::PENDING_TTL < time()) {
            $oSession->unsetValue(self::SESSION_KEY);
            return false;
        }

        return $a;
    }

    public static function isPending()
    {
        return false !== self::getPending();
    }

    /**
     * Make the code for the signed-in account and end the hand-off. A session the hand-off started in this
     * browser is ended too: the member is signed in to the app, not to the site in the browser.
     * @return string|false the address to send the browser to, false when there is nothing to finish
     */
    public static function finish()
    {
        $aPending = self::getPending();
        $iAccountId = (int)getLoggedId();
        if (!$aPending || !$iAccountId) {
            return false;
        }

        // the origin could have been removed from the list since the start
        if (!self::getReturnUrl($aPending['return'])) {
            return false;
        }

        $sCode = bin2hex(random_bytes(32));
        $bAdded = (new BxDolKeyQuery())->insertByParams([
            'key' => self::_getKey($sCode),
            // serialized like the other keys, with none of the fields their readers look for (email, account_id ...)
            'data' => serialize([
                'account' => $iAccountId,
                'return' => $aPending['return'],
                'challenge' => $aPending['challenge'],
            ]),
            'scope' => self::KEY_SCOPE,
            'expire' => self::CODE_TTL,
            'salt' => '',
        ]);
        if (!$bAdded) {
            return false;
        }

        BxDolSession::getInstance()->unsetValue(self::SESSION_KEY);
        // without the account/logout alert: it isn't the member signing out, and a connect app's handler would
        // sign them out of the provider too (Cidaas shows its own page then)
        if (empty($aPending['was_logged'])) {
            bx_logout(false);
        }

        return $aPending['return'] . '?code=' . $sCode;
    }

    /**
     * Take a code for its account. The code works once whatever the result, so a wrong verifier can't be
     * tried again with the same code.
     * @return int account id, or 0 when the code is unknown, expired, used, or bound to another return
     *         address or challenge
     */
    public static function exchange($sCode, $sVerifier, $sReturn)
    {
        if (!is_string($sCode) || !preg_match('/^[0-9a-f]{64}$/D', $sCode) || !is_string($sReturn)) {
            return 0;
        }

        $sData = (new BxDolKeyQuery())->take(self::_getKey($sCode), self::KEY_SCOPE);
        $a = $sData ? @unserialize($sData, ['allowed_classes' => false]) : null;
        if (!is_array($a) || empty($a['account']) || !isset($a['return'], $a['challenge'])) {
            return 0;
        }

        $sChallenge = self::getChallenge($sVerifier);
        if (false === $sChallenge || !hash_equals((string)$a['challenge'], $sChallenge) || !hash_equals((string)$a['return'], $sReturn)) {
            return 0;
        }

        return (int)$a['account'];
    }

    /**
     * sys_keys keeps a hash of the code, so the table alone gives no working codes.
     */
    protected static function _getKey($sCode)
    {
        return substr(hash('sha256', $sCode), 0, 32);
    }
}

/** @} */
