<?php defined('BX_DOL') or die('hack attempt');

/**
 * Each notification can accept one reply from its original confirmed mailbox.
 * Only the site's trusted local mail receiver may supply the authenticated sender.
 */
class BxCnvEmailReply
{
    private const KEY_SCOPE = 7;
    private string $domain;

    public function __construct(private BxCnvModule $module)
    {
        $sDomain = mb_strtolower(trim((string)getenv('UNA_CONVOS_REPLY_DOMAIN')));
        $this->domain = filter_var('reply+' . str_repeat('a', 32) . '@' . $sDomain, FILTER_VALIDATE_EMAIL)
            && filter_var($sDomain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) ? $sDomain : '';
    }

    public function audience(array $aConversation, array $aParticipants): string
    {
        // A reply can bring the original author back. Do not allow a stale email
        // to reach a different set of people from the one on the notification.
        if (!$this->domain || count($aParticipants) < 2 || !isset($aParticipants[$aConversation['author']])) {
            return '';
        }

        $aIds = array_keys($aParticipants);
        sort($aIds, SORT_NUMERIC);
        return hash('sha256', implode(',', $aIds));
    }

    private function key(string $sRecipient, string $sSender): string
    {
        return get_mb_substr(hash('sha256', mb_strtolower($sRecipient . "\n" . $sSender)), 0, 32);
    }

    private function account(int $iProfile)
    {
        $oProfile = BxDolProfile::getInstance($iProfile);
        $oAccount = $oProfile && $oProfile->getStatus() === BX_PROFILE_STATUS_ACTIVE ? $oProfile->getAccountObject() : false;
        $aInfo = $oAccount ? $oAccount->getInfo() : [];
        if (empty($aInfo['email_confirmed']) || empty($aInfo['receive_updates']) || $oAccount->isLocked()
            || !filter_var($aInfo['email'], FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        return $oAccount;
    }

    private function allowsReplies($folder): bool
    {
        return is_numeric($folder) && !in_array((int)$folder, [BX_CNV_FOLDER_SPAM, BX_CNV_FOLDER_TRASH, BX_CNV_FOLDER_DRAFTS], true);
    }

    public function address(int $iConversation, string $sAudience, int $iProfile, ?array $aFolders = null): string
    {
        if ($sAudience === '' || !$this->domain || !($oAccount = $this->account($iProfile))) {
            return '';
        }

        $aFolders ??= $this->module->_oDb->getCollaboratorFolders($iConversation);
        if (!$this->allowsReplies($aFolders[$iProfile] ?? null)) {
            return '';
        }

        $sRecipient = 'reply+' . bin2hex(random_bytes(16)) . '@' . $this->domain;
        $aKey = [
            'key' => $this->key($sRecipient, $oAccount->getEmail()),
            'scope' => self::KEY_SCOPE,
            'salt' => '',
            'data' => json_encode([
                'conversation' => $iConversation, 'audience' => $sAudience,
                'profile' => $iProfile, 'account' => (int)$oAccount->id(),
                'changed' => $oAccount->getPasswordChangedDate($oAccount->getInfo()),
            ]),
        ];

        return (new BxDolKeyQuery())->insertByParams($aKey) ? $sRecipient : '';
    }

    public function receive(array $aMail): bool
    {
        $sRecipient = $aMail['recipient'] ?? null;
        $sSender = $aMail['authenticated_sender'] ?? null;
        $sText = $aMail['text'] ?? null;
        if (PHP_SAPI !== 'cli' || !$this->domain || ($aMail['automated'] ?? true) !== false
            || !is_string($sRecipient) || !preg_match('/^reply\+[a-f0-9]{32}@' . preg_quote($this->domain, '/') . '$/iD', $sRecipient)
            || !is_string($sSender) || !filter_var($sSender, FILTER_VALIDATE_EMAIL)
            || !is_string($sText) || !preg_match('/\S/u', $sText) || str_contains($sText, "\0")) {
            return false;
        }

        // Atomic consumption prevents a second delivery racing the first.
        $sKey = $this->key($sRecipient, $sSender);
        $aRoute = json_decode((string)(new BxDolKeyQuery())->take($sKey, self::KEY_SCOPE), true);
        if (!$aRoute || !($oAccount = $this->account($aRoute['profile']))
            || (int)$oAccount->id() !== $aRoute['account'] || mb_strtolower($sSender) !== mb_strtolower($oAccount->getEmail())
            || $oAccount->getPasswordChangedDate($oAccount->getInfo()) !== $aRoute['changed'] || bx_check_login_allowed($oAccount->id())) {
            return false;
        }

        return $this->asParticipant($aRoute, $oAccount, trim($sText));
    }

    private function asParticipant(array $aRoute, BxDolAccount $oAccount, string $sText): bool
    {
        // One local delivery per process. Never create a browser session or
        // change the account's selected profile.
        $aLogged = $GLOBALS['logged'] ?? null;
        $iForced = $GLOBALS['glForceCurrentProfileId'] ?? null;
        $iPrevious = $this->module->setProfileId($aRoute['profile']);
        try {
            $iRole = (int)$oAccount->getInfo()['role'];
            $GLOBALS['logged'] = ['member' => (bool)($iRole & BX_DOL_ROLE_MEMBER), 'admin' => (bool)($iRole & BX_DOL_ROLE_ADMIN)];
            $GLOBALS['glForceCurrentProfileId'] = $aRoute['profile'];
            return $this->post($aRoute, $sText);
        } finally {
            $this->module->setProfileId($iPrevious);
            $GLOBALS['glForceCurrentProfileId'] = $iForced;
            $GLOBALS['logged'] = $aLogged;
        }
    }

    private function post(array $aRoute, string $sText): bool
    {
        $iId = $aRoute['conversation'];
        $iProfile = $aRoute['profile'];
        $oDb = $this->module->_oDb;
        $aConversation = $oDb->getContentInfoById($iId);
        $aParticipants = $oDb->getCollaborators($iId);
        if (!$aConversation || !isset($aParticipants[$iProfile]) || !isMember()
            || $this->audience($aConversation, $aParticipants) !== $aRoute['audience']
            || !$this->allowsReplies($oDb->getConversationFolder($iId, $iProfile))
            || $this->module->checkAllowedView($aConversation) !== CHECK_ACTION_RESULT_ALLOWED) {
            return false;
        }

        $oCmts = BxDolCmts::getObjectInstance($this->module->_oConfig->CNF['OBJECT_COMMENTS'], $iId);
        if (!$oCmts || !$oCmts->isEnabled() || !$oCmts->isPostAllowed()) {
            return false;
        }

        $sBody = $this->module->_oTemplate->parseHtmlByName('email_reply.html', [
            'bx_repeat:lines' => array_map(static fn($sLine) => ['line' => htmlspecialchars($sLine, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')], preg_split('/\R/u', $sText)),
        ]);
        $aResult = $oCmts->add(['cmt_text' => $sBody, 'cmt_parent_id' => 0]);
        $bPosted = !empty($aResult['id']);
        if ($bPosted) {
            // The direct add path leaves membership usage accounting to its caller.
            $oCmts->isPostAllowed(true);
        }
        return $bPosted;
    }
}
