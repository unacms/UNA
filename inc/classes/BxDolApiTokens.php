<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * Personal access tokens: keys an account makes for itself in account settings > Connectors (and an
 * operator in Studio > Agents > Connectors), for API v2 and its MCP server (/api/mcp). Sent as
 * `Authorization: Bearer <token>`, a token acts as its account's current profile, like the site's
 * session and an OAuth token do (BxDolApiV2Auth). It can't be handed to another account: it is the
 * account's own, and the account revokes it.
 *
 * A token can be pinned to one profile of the account (`profile_id`): it then always acts as that profile,
 * whichever profile the account switches to on the site, and can't switch profiles itself. One account can so
 * keep a person's own profile and an agent's profile apart, each with its own token.
 *
 * A token is PREFIX followed by 40 hex characters. Only its sha256 is kept, with its last characters
 * (the hint) to tell tokens apart, so it is shown once, when it is made.
 */
class BxDolApiTokens
{
    const PREFIX = 'una_pat_';

    /** Lifetimes offered when a token is made, in days; 0 is never. */
    const LIFETIMES = [30, 90, 365, 0];

    const TITLE_MAX = 64;

    /** Tokens an account may have at once. */
    const MAX_PER_ACCOUNT = 20;

    const HINT_LENGTH = 4;

    /** The membership action (Studio > Memberships) that lets an account make and use tokens. */
    const ACL_ACTION = 'use connectors';

    /**
     * Whether the profile's membership level lets it make and use tokens.
     * @param int $iProfileId profile, the signed-in one by default
     */
    public static function isAllowed($iProfileId = 0)
    {
        $iProfileId = (int)$iProfileId ? (int)$iProfileId : (int)bx_get_logged_profile_id();
        $aCheck = checkActionModule($iProfileId, self::ACL_ACTION, 'system');
        return $aCheck[CHECK_ACTION_RESULT] === CHECK_ACTION_RESULT_ALLOWED;
    }

    /**
     * Whether account settings show Connectors: to a level which may use tokens, while the MCP server is on,
     * or while the account still has tokens to revoke.
     */
    public static function isAvailable()
    {
        if (!isLogged() || !self::isAllowed())
            return false;

        return BxDolMcpServer::isEnabled() || count(BxDolApiQuery::getInstance()->getTokensByAccount(getLoggedId())) > 0;
    }

    /**
     * Whether a bearer credential is a personal access token (and not an OAuth access token).
     */
    public static function isToken($sToken)
    {
        return is_string($sToken) && (bool)preg_match('/^' . preg_quote(self::PREFIX, '/') . '[0-9a-f]{40}\z/', $sToken);
    }

    public static function hash($sToken)
    {
        return hash('sha256', (string)$sToken);
    }

    /**
     * Make a token for an account.
     * @param int $iDays lifetime in days, 0 for never (one of LIFETIMES)
     * @param int $iProfileId the profile it is pinned to (one of getPinnableProfiles()), 0 to follow the account's current profile
     * @return array|string ['id' => ..., 'token' => the token, shown once] or an error message
     */
    public static function create($iAccountId, $sTitle, $iDays, $iNow = null, $iProfileId = 0)
    {
        $iAccountId = (int)$iAccountId;
        if ($iAccountId <= 0 || !BxDolAccount::getInstance($iAccountId))
            return _t('_sys_txt_access_denied');

        $sTitle = trim((string)$sTitle);
        if ($sTitle === '' || get_mb_len($sTitle) > self::TITLE_MAX)
            return _t('_sys_api_tokens_err_title', self::TITLE_MAX);

        $iDays = (int)$iDays;
        if (!in_array($iDays, self::LIFETIMES, true))
            return _t('_sys_api_tokens_err_expires');

        $iProfileId = (int)$iProfileId;
        if ($iProfileId && !isset(self::getPinnableProfiles($iAccountId)[$iProfileId]))
            return _t('_sys_api_tokens_err_profile');

        $oQuery = BxDolApiQuery::getInstance();
        if (count($oQuery->getTokensByAccount($iAccountId)) >= self::MAX_PER_ACCOUNT)
            return _t('_sys_api_tokens_err_too_many', self::MAX_PER_ACCOUNT);

        $iNow = $iNow === null ? time() : (int)$iNow;
        $sToken = self::PREFIX . bin2hex(random_bytes(20));
        $iId = $oQuery->addToken($iAccountId, $sTitle, self::hash($sToken), substr($sToken, -self::HINT_LENGTH), $iNow, $iDays ? $iNow + $iDays * 86400 : 0, $iProfileId);
        if (!$iId)
            return _t('_sys_txt_error_occured');

        return ['id' => $iId, 'token' => $sToken];
    }

    /**
     * The profiles of an account a token can be pinned to: active ones of an enabled profile module that can be acted
     * as, the profiles the account's profile switcher lists.
     * @return array [profile id => display name]
     */
    public static function getPinnableProfiles($iAccountId)
    {
        $oAccount = BxDolAccount::getInstance((int)$iAccountId);
        if (!$oAccount)
            return [];

        $oModuleQuery = BxDolModuleQuery::getInstance();
        $aResult = [];
        foreach ($oAccount->getProfiles() as $aProfile) {
            if (!$oModuleQuery->isEnabledByName($aProfile['type']) || !BxDolService::call($aProfile['type'], 'act_as_profile'))
                continue;

            $oProfile = BxDolProfile::getInstance($aProfile['id']);
            if (!$oProfile || $oProfile->getStatus() != BX_PROFILE_STATUS_ACTIVE)
                continue;

            $aResult[(int)$aProfile['id']] = $oProfile->getDisplayName();
        }

        return $aResult;
    }

    /**
     * The token's row while it can be used: known and not expired. Notes its use.
     * @return array|false
     */
    public static function find($sToken, $iNow = null)
    {
        if (!self::isToken($sToken))
            return false;

        $oQuery = BxDolApiQuery::getInstance();
        $aToken = $oQuery->getTokenByHash(self::hash($sToken));
        if (empty($aToken))
            return false;

        $iNow = $iNow === null ? time() : (int)$iNow;
        if ((int)$aToken['expires'] && (int)$aToken['expires'] <= $iNow)
            return false;

        $oQuery->touchToken($aToken['id'], $iNow);

        return $aToken;
    }

    /**
     * @return bool whether the account had the token
     */
    public static function revoke($iId, $iAccountId)
    {
        if (!BxDolApiQuery::getInstance()->deleteToken($iId, $iAccountId))
            return false;

        BxDolAgentMark::onDisconnect($iAccountId, ['personal_id' => $iId]);
        return true;
    }

    public static function revokeAll($iAccountId)
    {
        return BxDolApiQuery::getInstance()->deleteTokensByAccount($iAccountId);
    }

    /**
     * The block of account settings > Connectors: how to connect an assistant, the account's assistants, and under
     * "Advanced" its tokens (the grid sys_grid_api_tokens) and the other apps and sites it signed in to. Studio >
     * Agents > Connectors draws its own (BxBaseStudioAgents).
     * @param BxDolTemplate|null $oTemplate the template the grid and its popups are drawn with
     */
    public static function getBlockCode($oTemplate = null)
    {
        if (!isLogged())
            return '';

        if (!self::isAllowed())
            return bx_is_api() ? [bx_api_get_msg(_t('_sys_txt_access_denied'))] : MsgBox(_t('_sys_txt_access_denied'));

        $oGrid = BxDolGrid::getObjectInstance('sys_grid_api_tokens', $oTemplate);
        if (!$oGrid)
            return '';

        // the apps (NEO) draw the page themselves
        if (bx_is_api())
            return [bx_api_get_block('connectors', self::getBlockDataAPI())];

        // the other sites and apps the account signed in to with OAuth, without the assistants listed above them
        $bOAuth = BxDolModuleQuery::getInstance()->isEnabledByName('bx_oauth');
        $mixedApps = $bOAuth ? bx_srv('bx_oauth', 'connected_apps') : '';
        // the assistants, signed in or with a token: their names, who sees them on what they add, and disconnecting
        $mixedAgents = BxDolAgentMark::getBlockCode($oTemplate);

        if (!$oTemplate)
            $oTemplate = BxDolTemplate::getInstance();

        $bMcp = BxDolMcpServer::isEnabled();
        return $oTemplate->parseHtmlByName('api_tokens_info.html', [
            'txt_info' => self::getInfoText(),
            'clients' => $bMcp ? self::getMcpClientsCode($oTemplate) : '',
            'agents' => $mixedAgents,
            // while the MCP server is off the page is there for the tokens to revoke
            'open' => $bMcp ? '' : 'open="open"',
            'txt_advanced' => _t('_sys_connectors_txt_advanced'),
            'txt_tokens' => _t('_sys_connectors_txt_tokens'),
            'txt_tokens_info' => _t('_sys_connectors_txt_tokens_info'),
            'grid' => $oGrid->getCode(),
            'apps' => is_string($mixedApps) ? $mixedApps : '',
        ]);
    }

    /**
     * The same block for the apps (NEO), as plain texts and lists. Adding and revoking a token, renaming, showing and
     * disconnecting an assistant are the actions of the grids it names.
     */
    public static function getBlockDataAPI()
    {
        $iAccountId = (int)getLoggedId();
        $bMcp = BxDolMcpServer::isEnabled();

        $aTokens = [];
        foreach (BxDolApiQuery::getInstance()->getTokensByAccount($iAccountId) as $aToken) {
            $iExpires = (int)$aToken['expires'];
            $iProfileId = (int)$aToken['profile_id'];
            $oProfile = $iProfileId ? BxDolProfile::getInstance($iProfileId) : false;

            $aTokens[] = [
                'id' => (int)$aToken['id'],
                'title' => $aToken['title'],
                'hint' => self::PREFIX . '...' . $aToken['hint'],
                'last_used' => (int)$aToken['last_used'],
                'expires' => $iExpires,
                'expired' => $iExpires && $iExpires <= time(),
                // only a token kept to one profile names it
                'profile' => $iProfileId ? ($oProfile ? $oProfile->getDisplayName() : _t('_sys_api_tokens_txt_profile_gone')) : '',
            ];
        }

        return [
            'info' => self::getInfoText(),
            'txt_copy' => _t('_sys_api_tokens_btn_copy'),
            'clients' => $bMcp ? [
                [
                    'name' => 'web',
                    'title' => _t('_sys_api_mcp_clients_txt_web_title'),
                    'for' => _t('_sys_api_mcp_clients_txt_web_for'),
                    'text' => _t('_sys_api_mcp_clients_txt_web'),
                    'value' => self::getMcpUrl(),
                ],
                [
                    'name' => 'app',
                    'title' => _t('_sys_api_mcp_clients_txt_app_title'),
                    'for' => _t('_sys_api_mcp_clients_txt_app_for'),
                    'text' => _t('_sys_api_mcp_clients_txt_any'),
                    'value' => self::getMcpPrompt(),
                ],
            ] : [],
            'agents' => BxDolAgentMark::getBlockDataAPI(),
            'txt_advanced' => _t('_sys_connectors_txt_advanced'),
            // while the MCP server is off the page is there for the tokens to revoke
            'open' => !$bMcp,
            'tokens' => [
                'object' => 'sys_grid_api_tokens',
                'title' => _t('_sys_connectors_txt_tokens'),
                'info' => _t('_sys_connectors_txt_tokens_info'),
                'txt_add' => _t('_sys_api_tokens_btn_add'),
                'txt_revoke' => _t('_sys_api_tokens_btn_revoke'),
                'txt_last_used' => _t('_sys_api_tokens_txt_last_used'),
                'txt_never_used' => _t('_sys_api_tokens_txt_never_used'),
                'txt_expires' => _t('_sys_api_tokens_txt_expires'),
                'txt_expired' => _t('_sys_api_tokens_txt_expired'),
                'items' => $aTokens,
            ],
            'apps' => BxDolModuleQuery::getInstance()->isEnabledByName('bx_oauth') ? bx_srv('bx_oauth', 'connected_apps') : [],
        ];
    }

    /**
     * What Connectors says first: what a connected assistant can do (an operator's tools too), or, while the MCP
     * server is off, that it is (and to an operator, where to turn it on).
     */
    public static function getInfoText()
    {
        if (!BxDolMcpServer::isEnabled())
            return _t(isAdmin() ? '_sys_api_mcp_txt_off_admin' : '_sys_api_mcp_txt_off');

        return _t(isAdmin() ? '_sys_api_tokens_txt_info_operator' : '_sys_api_tokens_txt_info');
    }

    /**
     * Where an MCP client connects.
     */
    public static function getMcpUrl()
    {
        return BX_DOL_URL_ROOT . 'api/mcp';
    }

    /**
     * The site's host as a name: letters, digits and dashes (example-com).
     */
    public static function getMcpHostName()
    {
        $s = preg_replace('/^www\./i', '', (string)parse_url(BX_DOL_URL_ROOT, PHP_URL_HOST));
        // only ASCII is left after the first replace, so strtolower is safe
        $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $s), '-'));
        return $s !== '' ? $s : 'una';
    }

    /**
     * The name a command line client (Claude Code, Codex) gives the site's server, which only takes letters, digits,
     * dashes and underscores: the site's title then its host (my-community-example-com), the host alone when the
     * title has no Latin letters or digits.
     */
    public static function getMcpServerName()
    {
        $sHost = self::getMcpHostName();
        // only ASCII is left after the replace, so strtolower is safe
        $sTitle = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', strip_tags((string)getParam('site_title'))), '-'));
        $sName = $sTitle !== '' && $sTitle !== $sHost ? $sTitle . '-' . $sHost : $sHost;
        return trim(substr($sName, 0, 64), '-');
    }

    /**
     * What a person tells any assistant, so that it connects itself (BxDolMcpServer::serveGuide).
     */
    public static function getMcpPrompt()
    {
        return _t('_sys_api_mcp_clients_txt_prompt', BxDolMcpServer::getGuideUrl());
    }

    /**
     * How to connect an assistant, in Connectors: the address for those on the web, which take it in their settings,
     * and a message for those on the person's computer, which then connect themselves.
     * @param BxDolTemplate|null $oTemplate the site's or Studio's
     */
    public static function getMcpClientsCode($oTemplate = null)
    {
        if (!$oTemplate)
            $oTemplate = BxDolTemplate::getInstance();

        return $oTemplate->parseHtmlByName('api_mcp_clients.html', [
            'txt_web_title' => _t('_sys_api_mcp_clients_txt_web_title'),
            'txt_web_for' => _t('_sys_api_mcp_clients_txt_web_for'),
            'txt_web' => _t('_sys_api_mcp_clients_txt_web'),
            'txt_app_title' => _t('_sys_api_mcp_clients_txt_app_title'),
            'txt_app_for' => _t('_sys_api_mcp_clients_txt_app_for'),
            'txt_any' => _t('_sys_api_mcp_clients_txt_any'),
            'txt_copy' => _t('_sys_api_tokens_btn_copy'),
            'prompt' => bx_html_attribute(self::getMcpPrompt()),
            'mcp_url' => bx_html_attribute(self::getMcpUrl()),
        ]);
    }
}

/** @} */
