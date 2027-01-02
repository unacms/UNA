<?php defined('BX_DOL') or die('hack attempt');

class BxPasskeysModule extends BxBaseModConnectModule
{
    // A separate sys_keys scope for short-lived WebAuthn challenges consumed with BxDolKeyQuery::take.
    private const KEY_SCOPE = 5;
    private const PAGE = 'bx_passkeys_page';
    private const CHALLENGE = 'bx_passkeys_challenge';

    protected function isAppHandoffSupported()
    {
        return $this->isConfigured();
    }

    public function isConfigured()
    {
        $aSite = parse_url(BX_DOL_URL_ROOT);
        return $aSite['scheme'] === 'https' || ($aSite['scheme'] === 'http' && $aSite['host'] === 'localhost');
    }

    public function serviceIsConfigured()
    {
        return $this->isConfigured();
    }

    private function origin(): string
    {
        $aSite = parse_url(BX_DOL_URL_ROOT);
        $iDefaultPort = $aSite['scheme'] === 'https' ? 443 : 80;
        $iPort = $aSite['port'] ?? $iDefaultPort;
        return $aSite['scheme'] . '://' . mb_strtolower($aSite['host']) . ($iPort !== $iDefaultPort ? ':' . $iPort : '');
    }

    public function actionStart()
    {
        $this->page(false);
    }

    public function actionManage()
    {
        $this->page(true);
    }

    private function page(bool $bManage): void
    {
        header('Cache-Control: private, no-store');
        header('X-Frame-Options: DENY');
        $iAccount = (int)getLoggedId();
        if (!$this->isConfigured() || $this->_bIsApi || $bManage !== (bool)$iAccount) {
            $this->_redirect(BX_DOL_URL_ROOT);
            return;
        }

        $sMode = 'sign_in';
        $iPrevious = null;
        if ($bManage) {
            $aStored = $this->_oDb->byAccount($iAccount);
            $iPrevious = $aStored ? (int)$aStored['password_changed'] : null;
            $sMode = $iPrevious === BxDolAccount::getInstance($iAccount)->getPasswordChangedDate() ? 'remove' : 'add';
        }
        $sToken = bin2hex(random_bytes(32));
        BxDolSession::getInstance()->setValue(self::PAGE, [
            'token' => $sToken, 'account' => $iAccount, 'mode' => $sMode,
            'previous' => $iPrevious, 'handoff' => BxDolAuthHandoff::getPending(), 'expires' => time() + 900,
        ]);

        $this->_oTemplate->addJs('passkeys.js');
        $this->_oTemplate->getPage(_t('_bx_passkeys'), $this->_oTemplate->parseHtmlByName('passkeys.html', [
            'mode' => $sMode,
            'token' => $sToken,
            'base' => bx_html_attribute(BX_DOL_URL_ROOT . $this->_oConfig->getBaseUri()),
            'caption' => _t('_bx_passkeys_' . $sMode),
            'bx_if:manage' => ['condition' => $bManage, 'content' => ['password_label' => _t('_bx_passkeys_password')]],
            'bx_if:signin' => ['condition' => !$bManage, 'content' => [
                'login' => bx_html_attribute(BX_DOL_URL_ROOT . BxDolPermalinks::getInstance()->permalink('page.php?i=login')),
            ]],
        ]));
    }

    public function actionOptions()
    {
        $this->respond(false);
    }

    public function actionVerify()
    {
        $this->respond(true);
    }

    private function respond(bool $bVerify): void
    {
        header('Content-Type: application/json');
        header('Cache-Control: private, no-store');
        $aResult = [];
        try {
            $aPage = BxDolSession::getInstance()->getValue(self::PAGE);
            if ($this->isConfigured() && !$this->_bIsApi && $_SERVER['REQUEST_METHOD'] === 'POST'
                && ($_SERVER['HTTP_ORIGIN'] ?? '') === $this->origin() && $aPage && $aPage['expires'] > time()
                && $aPage['account'] === (int)getLoggedId() && $aPage['handoff'] === BxDolAuthHandoff::getPending()
                && hash_equals($aPage['token'], $_POST['token'] ?? '')) {
                bx_import('Verifier', $this->_aModule);
                $oVerifier = new BxPasskeysVerifier($this->origin());
                $aResult = $bVerify ? $this->verify($aPage, $oVerifier) : $this->begin($aPage, $oVerifier);
                if (!empty($aResult) && !isset($aResult['options'])) {
                    BxDolSession::getInstance()->unsetValue(self::PAGE);
                }
            }
        } catch (Throwable $oError) {
            // Invalid credentials and unknown accounts get the same response. Never log the request.
            $aResult = [];
        }

        if (!$aResult) {
            http_response_code(400);
        }
        echo json_encode($aResult ?: ['error' => _t('_bx_passkeys_failed')]);
        exit;
    }

    private function begin(array $aPage, BxPasskeysVerifier $oVerifier): array
    {
        $iAccount = $aPage['account'];
        $iChanged = 0;
        $sName = null;
        if ($iAccount) {
            $sPassword = $_POST['password'] ?? '';
            if (!is_string($sPassword) || $sPassword === '' || bx_check_password($iAccount, $sPassword)) {
                return [];
            }

            if ($aPage['mode'] === 'remove') {
                return $this->_oDb->revoke($iAccount) ? ['message' => _t('_bx_passkeys_removed')] : [];
            }

            $oAccount = BxDolAccount::getInstance($iAccount);
            $aInfo = $oAccount->getInfo();
            $sName = $aInfo['name'] ?: $aInfo['email'];
            $iChanged = $oAccount->getPasswordChangedDate($aInfo);
        }

        return $this->issueChallenge($aPage['token'], $oVerifier->options($sName), $iChanged);
    }

    private function issueChallenge(string $sToken, string $sOptions, int $iChanged): array
    {
        $sKey = bin2hex(random_bytes(16));
        $oSession = BxDolSession::getInstance();
        $oKeys = new BxDolKeyQuery();
        if ($sPrevious = $oSession->getUnsetValue(self::CHALLENGE)) {
            $oKeys->take($sPrevious, self::KEY_SCOPE);
        }
        if (!$oKeys->insertByParams([
            'key' => $sKey, 'scope' => self::KEY_SCOPE, 'expire' => 180, 'salt' => '',
            'data' => serialize(['page' => $sToken, 'options' => $sOptions, 'changed' => $iChanged]),
        ])) {
            return [];
        }

        $oSession->setValue(self::CHALLENGE, $sKey);
        return ['options' => json_decode($sOptions)];
    }

    private function verify(array $aPage, BxPasskeysVerifier $oVerifier): array
    {
        $aState = $this->takeChallenge($aPage['token']);
        $oCredential = $oVerifier->credential($_POST['credential']);
        if ($aPage['mode'] === 'add') {
            return $this->registerPasskey($aPage, $oVerifier, $oCredential, $aState);
        }

        if ($aPage['mode'] !== 'sign_in' || !($aStored = $this->_oDb->byCredential($oCredential->rawId))) {
            return [];
        }

        $oRecord = $oVerifier->authenticate($oCredential, $aState['options'], $aStored['record']);
        return $this->signIn($aStored, $oVerifier->encode($oRecord));
    }

    private function takeChallenge(string $sToken): array
    {
        $sKey = BxDolSession::getInstance()->getUnsetValue(self::CHALLENGE);
        if (!$sKey || !($sData = (new BxDolKeyQuery())->take($sKey, self::KEY_SCOPE))) {
            throw new InvalidArgumentException('Missing passkey challenge');
        }

        $aState = unserialize($sData, ['allowed_classes' => false]);
        $sJson = $_POST['credential'] ?? null;
        if (!hash_equals($sToken, $aState['page']) || !is_string($sJson) || get_mb_len($sJson) > 65536) {
            throw new InvalidArgumentException('Invalid passkey response');
        }

        return $aState;
    }

    private function registerPasskey(array $aPage, BxPasskeysVerifier $oVerifier, Webauthn\PublicKeyCredential $oCredential, array $aState): array
    {
        $iAccount = $aPage['account'];
        $oRecord = $oVerifier->register($oCredential, $aState['options']);
        if (bx_check_login_allowed($iAccount) || $aState['changed'] !== BxDolAccount::getInstance($iAccount)->getPasswordChangedDate()) {
            return [];
        }

        $sRecord = $oVerifier->encode($oRecord);
        $bAdded = $aPage['previous'] === null
            ? $this->_oDb->enroll($iAccount, $aState['changed'], $oRecord->publicKeyCredentialId, $sRecord)
            : $this->_oDb->replaceInvalidated($iAccount, $aPage['previous'], $aState['changed'], $oRecord->publicKeyCredentialId, $sRecord);
        return $bAdded ? ['message' => _t('_bx_passkeys_added')] : [];
    }

    private function signIn(array $aStored, string $sRecord): array
    {
        $iAccount = (int)$aStored['account_id'];
        $oAccount = BxDolAccount::getInstance($iAccount);
        $oProfile = BxDolProfile::getInstanceAccountProfile($iAccount);
        if (!$oAccount || !$oProfile || (int)$oProfile->getAccountId() !== $iAccount
            || (int)$aStored['password_changed'] !== $oAccount->getPasswordChangedDate()
            || !$this->_oDb->advance($aStored, $sRecord)) {
            return [];
        }

        $mixedResult = $this->setLogged($oProfile->id(), '', false);
        if ($mixedResult === true) {
            return ['redirect' => $this->_getHandoffFinishUrl() ?: BX_DOL_URL_ROOT];
        }

        return is_array($mixedResult) ? $mixedResult : [];
    }
}
