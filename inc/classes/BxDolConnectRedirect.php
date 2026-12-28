<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

/** Optional site destinations for Connect. Never use an authentication endpoint as the return page. */
class BxDolConnectRedirect
{
    private const LOGIN_PAGE = 'sys_connect_from_login';
    private const LIFETIME = 900;

    /** The usual sign-in form already knows the page before /login. */
    public static function rememberLoginPage($sUrl)
    {
        if (getParam('sys_connect_return_page') === 'on') {
            self::remember(self::LOGIN_PAGE, self::localPage($sUrl));
        }
    }

    /** Capture at provider start, never at its callback or on an app request. */
    public static function start($sModule)
    {
        if (getParam('sys_connect_return_page') !== 'on') {
            return;
        }

        $sFrom = $_SERVER['HTTP_REFERER'] ?? '';
        $sUrl = self::localPage($sFrom);
        $sPrevious = self::take(self::LOGIN_PAGE);
        if (!$sUrl && str_starts_with($sFrom, BX_DOL_URL_ROOT) && self::pageObject($sFrom) === 'sys_login') {
            $sUrl = $sPrevious;
        }
        self::remember(self::key($sModule), $sUrl);
    }

    public static function destination($sModule, $bExisting)
    {
        if (getParam('sys_connect_return_page') === 'on') {
            $sReturn = self::take(self::key($sModule));
            if ($bExisting && $sReturn) {
                return $sReturn;
            }
        }
        return self::localPage($bExisting ? getParam('sys_connect_login_url') : getParam('sys_connect_join_url'));
    }

    private static function key($sModule)
    {
        return 'sys_connect_from_' . $sModule;
    }

    private static function remember($sKey, $sUrl)
    {
        $oSession = BxDolSession::getInstance();
        if ($sUrl) {
            $oSession->setValue($sKey, ['url' => $sUrl, 'time' => time()]);
        } else {
            $oSession->unsetValue($sKey);
        }
    }

    private static function take($sKey)
    {
        $aSaved = BxDolSession::getInstance()->getUnsetValue($sKey);
        return is_array($aSaved) && ($aSaved['time'] ?? 0) > time() - self::LIFETIME
            ? self::localPage($aSaved['url'] ?? '') : '';
    }

    /** Resolve a site-relative setting or a URL under this installation's exact root. */
    public static function localPage($sUrl)
    {
        if (!is_string($sUrl) || $sUrl === '' || get_mb_len($sUrl) > 2048) {
            return '';
        }

        $sPath = bx_ltrim_str($sUrl, BX_DOL_URL_ROOT);
        $sDecoded = rawurldecode($sPath);
        if (preg_match('~(?:^(?:[a-z][a-z0-9+.-]*:|//))|[\x00-\x1f\x7f\\\\]|(?:^|/)\.{1,2}(?:/|$)~i', $sDecoded)) {
            return '';
        }

        $sTarget = BX_DOL_URL_ROOT . ltrim($sPath, '/');
        $sObject = self::pageObject($sTarget);
        $aAuth = ['sys_login', 'sys_login_step2', 'sys_login_step3', 'sys_logout', 'sys_create_account',
            'sys_forgot_password', 'sys_confirm_email', 'sys_confirm_phone', 'sys_redirect', 'sys_account_profile_switcher'];
        return $sObject && !in_array($sObject, $aAuth, true) ? $sTarget : '';
    }

    private static function pageObject($sUrl)
    {
        $sLink = BxDolPermalinks::getInstance()->unpermalink(explode('#', $sUrl, 2)[0]);
        if (!str_starts_with($sLink, 'page.php?')) {
            return '';
        }

        parse_str((string)parse_url($sLink, PHP_URL_QUERY), $aQuery);
        $sUri = $aQuery['i'] ?? '';
        return is_string($sUri) ? BxDolPageQuery::getPageObjectNameByURI($sUri, false, true) : '';
    }
}
