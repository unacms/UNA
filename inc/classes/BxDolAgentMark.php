<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * Marks of what an AI assistant connected over MCP added in its person's name: which of their
 * assistants (Claude, Cursor ...) sent a message, added a task or wrote a comment.
 *
 * The assistant acts as the person, and the record stays theirs; the mark only says "via Claude".
 * An assistant (`sys_agents_clients`) is one connection of one account: a personal token, or an app
 * that signed in with OAuth. The person names it in account settings > Connectors and chooses there
 * whether others see its marks: by default only they do. A mark (`sys_agents_marks`) keeps that
 * choice as it was when the record was added, so turning it on reveals nothing older.
 *
 * Records are named by their table and id: add('bx_tasks_tasks', 5) and add('bx_tasks_cmts', 5) are
 * two records. add() does nothing outside a tool call of the MCP server (enter() and leave()).
 */
class BxDolAgentMark
{
    const NAME_MAX = 64;

    /** The assistant whose tool call runs now: its sys_agents_clients row. */
    protected static $_aClient = [];

    /** Marks read in this request: table => record id => the mark's row, or false for none. */
    protected static $_aMarks = [];

    /**
     * A tool call of the MCP server starts: what is added until leave() is its assistant's.
     */
    public static function enter(BxDolApiV2Auth $oAuth)
    {
        self::$_aClient = [];
        self::$_aClient = self::connect($oAuth);
    }

    /**
     * An assistant connects or calls a tool: from its first request on it is in account settings > Connectors, so
     * the person can name it and choose who sees its marks before it adds anything.
     * @return array its sys_agents_clients row, empty for a request that is no assistant's
     */
    public static function connect(BxDolApiV2Auth $oAuth)
    {
        $sRef = self::getRef($oAuth->getTokenRef());
        $oProfile = $sRef !== '' ? BxDolProfile::getInstance($oAuth->getProfileId()) : false;
        if (!$oProfile || !($iAccountId = (int)$oProfile->getAccountId()))
            return [];

        return self::_client($iAccountId, $sRef, $oAuth->getTokenRef());
    }

    public static function leave()
    {
        self::$_aClient = [];
    }

    /**
     * How a connection is kept in sys_agents_clients.
     * @param array $aToken BxDolApiV2Auth::getTokenRef(), or a part of it
     */
    public static function getRef($aToken)
    {
        if (!empty($aToken['personal_id']))
            return 'token:' . (int)$aToken['personal_id'];

        return !empty($aToken['client_id']) ? 'oauth:' . $aToken['client_id'] : '';
    }

    /**
     * Mark a record that was just added, when an assistant added it.
     * @param string $sObject the record's table
     * @param int $iAuthorId the profile it is added for: a record of anyone else than the assistant's person (the
     * site's robot), or an anonymous one, gets no mark
     */
    public static function add($sObject, $iId, $iAuthorId)
    {
        if (!self::$_aClient || (int)$iId <= 0 || (int)$iAuthorId <= 0)
            return false;

        $oAuthor = BxDolProfile::getInstance((int)$iAuthorId);
        if (!$oAuthor || (int)$oAuthor->getAccountId() !== (int)self::$_aClient['account_id'])
            return false;

        unset(self::$_aMarks[$sObject][(int)$iId]);
        return BxDolAgentMarkQuery::getInstance()->setMark($sObject, $iId, self::$_aClient['id'], self::$_aClient['public'], time()) !== false;
    }

    /**
     * The same for something that changes hands, such as a task's claim: without an assistant the old mark goes.
     */
    public static function replace($sObject, $iId, $iAuthorId)
    {
        return self::add($sObject, $iId, $iAuthorId) || self::remove($sObject, $iId);
    }

    /**
     * Read the marks of a page's records in one query; get() then takes them from here.
     */
    public static function prime($sObject, $aIds)
    {
        $aIds = array_values(array_unique(array_filter(array_map('intval', (array)$aIds))));
        $aIds = array_values(array_diff($aIds, array_keys(self::$_aMarks[$sObject] ?? [])));
        if (!$aIds)
            return;

        self::$_aMarks[$sObject] = BxDolAgentMarkQuery::getInstance()->getMarks($sObject, $aIds) + array_fill_keys($aIds, false) + (self::$_aMarks[$sObject] ?? []);
    }

    /**
     * The mark of a record as the viewer may see it.
     * @param bool $bEveryone only what everyone may see: for a socket event, which anyone may listen to
     * @return array|null `name` of the assistant, `public` (others see it too), and as it is shown `text` ("via Claude")
     * and `hint`; null for none
     */
    public static function get($sObject, $iId, $bEveryone = false)
    {
        self::prime($sObject, [$iId]);

        $aMark = self::$_aMarks[$sObject][(int)$iId] ?? false;
        if (!$aMark)
            return null;

        $bPublic = (bool)(int)$aMark['public'];
        if (!$bPublic && ($bEveryone || (int)$aMark['account_id'] !== (int)getLoggedId()))
            return null;

        return [
            'name' => $aMark['name'],
            'public' => $bPublic,
            'text' => _t('_sys_agents_mark_via', $aMark['name']),
            'hint' => $bPublic ? '' : _t('_sys_agents_mark_private'),
        ];
    }

    /** The mark for API v2 (the AgentMark schema). */
    public static function getApiV2($sObject, $iId)
    {
        $aMark = self::get($sObject, $iId);
        return $aMark ? ['name' => $aMark['name'], 'public' => $aMark['public']] : null;
    }

    /** The mark on a page of the site, an empty string for none. */
    public static function getCode($sObject, $iId, $oTemplate = null)
    {
        $aMark = self::get($sObject, $iId);
        if (!$aMark)
            return '';

        return ($oTemplate ?: BxDolTemplate::getInstance())->parseHtmlByName('agent_mark.html', [
            'text' => bx_process_output($aMark['text']),
            'hint' => bx_html_attribute($aMark['hint']),
        ]);
    }

    /**
     * The records are deleted.
     */
    public static function remove($sObject, $mixedIds)
    {
        $aIds = array_values(array_filter(array_map('intval', (array)$mixedIds)));
        if (!$aIds)
            return true;

        foreach ($aIds as $iId)
            unset(self::$_aMarks[$sObject][$iId]);

        return BxDolAgentMarkQuery::getInstance()->deleteMarks($sObject, $aIds) !== false;
    }

    /**
     * Name an assistant of the account, or show its marks to others from now on.
     * @param array $aSet `name` and/or `public`
     */
    public static function updateClient($iId, $iAccountId, $aSet)
    {
        if (isset($aSet['name']) && ($aSet['name'] = self::_name($aSet['name'])) === '')
            return false;

        self::$_aMarks = [];
        return BxDolAgentMarkQuery::getInstance()->updateClient($iId, $iAccountId, $aSet) !== false;
    }

    /**
     * A connection is gone. Its marks stay with their name; connected again, it is a new assistant, whose marks only
     * the person sees until they choose otherwise.
     */
    public static function onDisconnect($iAccountId, $aToken)
    {
        if (($sRef = self::getRef($aToken)) !== '')
            BxDolAgentMarkQuery::getInstance()->detachClient($iAccountId, $sRef);
    }

    /**
     * Take an assistant's access away: its token is revoked, or the app it signed in with is disconnected.
     * @return bool whether the account has the assistant and its access is gone
     */
    public static function disconnectClient($iId, $iAccountId)
    {
        $aClient = BxDolAgentMarkQuery::getInstance()->getClientById($iId, $iAccountId);
        if (!$aClient)
            return false;

        list($sType, $sKey) = explode(':', $aClient['ref'], 2);
        if ($sType == 'token') {
            // a token that is gone already leaves only the assistant's row
            if (!BxDolApiTokens::revoke((int)$sKey, $iAccountId))
                self::onDisconnect($iAccountId, ['personal_id' => (int)$sKey]);
            return true;
        }

        return BxDolModuleQuery::getInstance()->isEnabledByName('bx_oauth') && BxDolModule::getInstance('bx_oauth')->disconnectAccountApp($sKey, $iAccountId);
    }

    /** The apps among the account's assistants: their OAuth client ids. */
    public static function getClientApps($iAccountId)
    {
        $aApps = [];
        foreach (BxDolAgentMarkQuery::getInstance()->getClientRefs($iAccountId) as $sRef)
            if (strncmp($sRef, 'oauth:', 6) === 0)
                $aApps[] = explode(':', $sRef, 2)[1];

        return $aApps;
    }

    public static function onAccountDelete($iAccountId)
    {
        self::$_aMarks = [];
        BxDolAgentMarkQuery::getInstance()->deleteAccount($iAccountId);
    }

    /**
     * The account's assistants (the grid sys_grid_agents_clients), for account settings > Connectors.
     * @return array|string a list of blocks for the apps, a code for the site; empty while there are none
     */
    public static function getBlockCode($oTemplate = null)
    {
        if (!isLogged() || !BxDolAgentMarkQuery::getInstance()->hasClients((int)getLoggedId()) || !($oGrid = BxDolGrid::getObjectInstance('sys_grid_agents_clients', $oTemplate)))
            return '';

        return ($oTemplate ?: BxDolTemplate::getInstance())->parseHtmlByName('agents_clients.html', [
            'title' => _t('_sys_agents_clients'),
            'info' => _t('_sys_agents_clients_txt_info'),
            'grid' => $oGrid->getCode(),
        ]);
    }

    /** The same list for the apps (NEO), as plain texts, see BxDolApiTokens::getBlockDataAPI. Empty when there are none. */
    public static function getBlockDataAPI()
    {
        $aClients = isLogged() ? BxDolAgentMarkQuery::getInstance()->getClients((int)getLoggedId()) : [];
        if (!$aClients)
            return [];

        return [
            'object' => 'sys_grid_agents_clients',
            'title' => _t('_sys_agents_clients'),
            'info' => _t('_sys_agents_clients_txt_info'),
            'txt_public' => _t('_sys_agents_clients_txt_public'),
            'txt_last_used' => _t('_sys_api_tokens_txt_last_used'),
            'txt_edit' => _t('_sys_agents_clients_btn_edit'),
            'txt_disconnect' => _t('_sys_agents_clients_btn_disconnect'),
            'items' => array_map(function ($aClient) {
                return [
                    'id' => (int)$aClient['id'],
                    'name' => $aClient['name'],
                    'public' => (bool)$aClient['public'],
                    'last_used' => (int)$aClient['last_used'],
                ];
            }, $aClients),
        ];
    }

    /** The connection's row, added when it is used for the first time under the name it came with. */
    protected static function _client($iAccountId, $sRef, $aToken)
    {
        $oQuery = BxDolAgentMarkQuery::getInstance();
        $iNow = time();

        $aClient = $oQuery->getClient($iAccountId, $sRef);
        if (!$aClient) {
            $oQuery->addClient($iAccountId, $sRef, self::_name(self::_connectionTitle($aToken)) ?: 'MCP', $iNow);
            $aClient = $oQuery->getClient($iAccountId, $sRef);
        }
        elseif ((int)$aClient['last_used'] < $iNow - 60)
            $oQuery->touchClient($aClient['id'], $iNow);

        return $aClient ?: [];
    }

    /** What the person called the token, or what the app calls itself. */
    protected static function _connectionTitle($aToken)
    {
        if (!empty($aToken['personal_id']))
            return (string)(BxDolApiQuery::getInstance()->getTokenById($aToken['personal_id'])['title'] ?? '');

        return BxDolModuleQuery::getInstance()->isEnabledByName('bx_oauth') ? (string)bx_srv('bx_oauth', 'get_app_title', [$aToken['client_id']]) : '';
    }

    protected static function _name($s)
    {
        return trim(get_mb_substr(trim(preg_replace('/[\s\p{C}]+/u', ' ', strip_tags((string)$s))), 0, self::NAME_MAX));
    }
}

/** @} */
