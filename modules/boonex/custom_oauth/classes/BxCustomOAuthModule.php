<?php defined('BX_DOL') or die('hack attempt');

class BxCustomOAuthModule extends BxBaseModConnectModule
{
    private const FORM = 'bx_custom_oauth_form';
    private const PENDING = 'bx_custom_oauth_pending';
    private const KEY_SCOPE = 6;

    protected function providers(): array
    {
        $aSite = parse_url(BX_DOL_URL_ROOT);
        if ($aSite['scheme'] !== 'https' && $aSite['host'] !== 'localhost') {
            return [];
        }

        bx_import('Provider', $this->_aModule);
        return BxCustomOAuthProvider::configured((string)getParam('bx_custom_oauth_providers'));
    }

    public function serviceGetSettingsCheckerHelper()
    {
        bx_import('Provider', $this->_aModule);
        bx_import('FormCheckerHelper', $this->_aModule);
        return 'BxCustomOAuthFormCheckerHelper';
    }

    public function isConfigured()
    {
        return !empty($this->providers());
    }

    public function serviceCanManage()
    {
        $iAccount = (int)getLoggedId();
        return $iAccount && ($this->isConfigured() || $this->_oDb->providers($iAccount));
    }

    private function url(string $sAction): string
    {
        return BX_DOL_URL_ROOT . $this->_oConfig->getBaseUri() . $sAction;
    }

    private function preparePage(): void
    {
        require_once BX_DIRECTORY_PATH_INC . 'design.inc.php';
        BxDolLanguages::getInstance();
        header('Cache-Control: private, no-store');
        header('Referrer-Policy: no-referrer');
        header('X-Frame-Options: DENY');
        if ($this->_bIsApi) {
            $this->_redirect(BX_DOL_URL_ROOT);
        }
    }

    public function actionManage()
    {
        $this->page(true);
    }

    public function actionStart()
    {
        $this->page(false);
    }

    private function page(bool $bManage): void
    {
        $this->preparePage();
        $iAccount = (int)getLoggedId();
        if ($bManage !== (bool)$iAccount) {
            $this->_redirect(BX_DOL_URL_ROOT);
        }

        $aProviders = $this->providers();
        $aLinked = $iAccount ? $this->_oDb->providers($iAccount) : [];
        // An account can still revoke a link if the operator retired the provider.
        $aNames = array_unique(array_merge(array_keys($aProviders), $aLinked));
        if (!$aNames) {
            $this->_redirect(BX_DOL_URL_ROOT);
        }

        $sToken = bin2hex(random_bytes(32));
        $aRows = [];
        $aActions = [];
        foreach ($aNames as $sName) {
            $sAction = 'sign_in';
            if ($bManage) {
                $sAction = in_array($sName, $aLinked, true) ? 'unlink' : 'link';
            }
            $aActions[$sName] = [$sAction, isset($aProviders[$sName]) ? $aProviders[$sName]->fingerprint() : ''];
            $aRows[] = [
                'action' => bx_html_attribute($this->url('begin')),
                'token' => $sToken,
                'name' => bx_html_attribute($sName),
                'title' => bx_process_output($aProviders[$sName]->title ?? $sName, BX_DATA_TEXT, ['no_process_macros']),
                'caption' => _t('_bx_custom_oauth_' . $sAction),
                'bx_if:manage' => ['condition' => $bManage, 'content' => [
                    'name' => bx_html_attribute($sName),
                    'password_label' => _t('_bx_custom_oauth_password'),
                ]],
            ];
        }
        BxDolSession::getInstance()->setValue(self::FORM, [
            'token' => $sToken, 'account' => $iAccount, 'actions' => $aActions, 'expires' => time() + 900,
        ]);
        $this->_oTemplate->getPage(_t('_bx_custom_oauth_' . ($bManage ? 'manage' : 'sign_in')),
            $this->_oTemplate->parseHtmlByName('providers.html', [
                'hint' => _t('_bx_custom_oauth_' . ($bManage ? 'manage_hint' : 'hint')),
                'bx_repeat:providers' => $aRows,
            ]));
    }

    public function actionBegin()
    {
        $this->preparePage();
        $sToken = $_POST['token'] ?? null;
        $sName = $_POST['provider'] ?? null;
        $oSession = BxDolSession::getInstance();
        $aForm = $oSession->getValue(self::FORM);
        $iAccount = (int)getLoggedId();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($sToken) || !is_string($sName)
            || empty($aForm['actions'][$sName]) || $aForm['expires'] <= time() || $aForm['account'] !== $iAccount
            || !hash_equals($aForm['token'], $sToken)) {
            $this->_showHandoffError('_bx_custom_oauth_failed');
        }

        $oSession->unsetValue(self::FORM);
        [$sAction, $sFingerprint] = $aForm['actions'][$sName];
        $iChanged = 0;
        if ($iAccount) {
            $sPassword = $_POST['password'] ?? '';
            if (!is_string($sPassword) || $sPassword === '' || bx_check_password($iAccount, $sPassword)) {
                $this->_showHandoffError('_bx_custom_oauth_failed');
            }

            if ($sAction === 'unlink') {
                $this->_oDb->unlinkProvider($iAccount, $sName);
                $this->_redirect($this->url('manage'), 303);
            }
            $iChanged = BxDolAccount::getInstance($iAccount)->getPasswordChangedDate();
        }

        $oProvider = $this->providers()[$sName] ?? null;
        if (!$oProvider || $sFingerprint !== $oProvider->fingerprint()) {
            $this->_showHandoffError('_bx_custom_oauth_failed');
        }

        $sUrl = $this->begin($oProvider, $iAccount, $iChanged);
        if (!$sUrl) {
            $this->_showHandoffError('_bx_custom_oauth_failed');
        }
        $this->_redirect($sUrl, 303);
    }

    protected function begin(BxCustomOAuthProvider $oProvider, int $iAccount, int $iChanged): string
    {
        $oSession = BxDolSession::getInstance();
        $oKeys = new BxDolKeyQuery();
        if ($sPrevious = $oSession->getUnsetValue(self::PENDING)) {
            $oKeys->take($sPrevious, self::KEY_SCOPE);
        }

        $sKey = bin2hex(random_bytes(16));
        $sState = bin2hex(random_bytes(32));
        $sVerifier = bin2hex(random_bytes(32));
        $sCallback = $this->url('callback/' . $oProvider->name);
        if (!$oKeys->insertByParams([
            'key' => $sKey, 'scope' => self::KEY_SCOPE, 'expire' => 300, 'salt' => '',
            'data' => json_encode([
                'provider' => $oProvider->fingerprint(), 'state' => $sState, 'verifier' => $sVerifier,
                'account' => $iAccount, 'changed' => $iChanged, 'callback' => $sCallback,
            ]),
        ])) {
            return '';
        }

        $oSession->setValue(self::PENDING, $sKey);
        return $oProvider->authorize($sCallback, $sState, $sVerifier);
    }

    public function actionCallback($sName = '')
    {
        $this->preparePage();
        $sState = $_GET['state'] ?? '';
        $sCode = $_GET['code'] ?? '';
        $oProvider = $this->providers()[$sName] ?? null;
        if ($_SERVER['REQUEST_METHOD'] !== 'GET' || isset($_GET['error']) || !$oProvider
            || !is_string($sState) || !is_string($sCode) || $sCode === '' || get_mb_len($sCode) > 4096) {
            $this->_showHandoffError('_bx_custom_oauth_failed');
        }

        $sUrl = $this->complete($oProvider, $sState, $sCode);
        if (!$sUrl) {
            $this->_showHandoffError('_bx_custom_oauth_failed');
        }
        $this->_redirect($sUrl);
    }

    protected function complete(BxCustomOAuthProvider $oProvider, string $sState, string $sCode): string
    {
        $sKey = BxDolSession::getInstance()->getUnsetValue(self::PENDING);
        $aPending = $sKey ? json_decode((string)(new BxDolKeyQuery())->take($sKey, self::KEY_SCOPE), true) : null;
        $iAccount = (int)getLoggedId();
        if (!$aPending || $iAccount !== $aPending['account'] || $oProvider->fingerprint() !== $aPending['provider']
            || $this->url('callback/' . $oProvider->name) !== $aPending['callback'] || !hash_equals($aPending['state'], $sState)) {
            return '';
        }

        $sHash = $oProvider->identity($aPending['callback'], $sCode, $aPending['verifier']);
        if (!$sHash) {
            return '';
        }

        return $iAccount
            ? $this->linkIdentity($iAccount, $aPending['changed'], $oProvider->name, $sHash)
            : $this->signInWithIdentity($sHash);
    }

    private function linkIdentity(int $iAccount, int $iChanged, string $sName, string $sHash): string
    {
        $oAccount = BxDolAccount::getInstance($iAccount, true);
        if (!$oAccount || $oAccount->getPasswordChangedDate() !== $iChanged || bx_check_login_allowed($iAccount)) {
            return '';
        }
        return $this->_oDb->link($iAccount, $sName, $sHash, $iChanged) ? $this->url('manage') : '';
    }

    private function signInWithIdentity(string $sHash): string
    {
        $aLink = $this->_oDb->findIdentity($sHash);
        if (!$aLink) {
            return '';
        }

        $iAccount = (int)$aLink['account_id'];
        $oAccount = BxDolAccount::getInstance($iAccount, true);
        $oProfile = BxDolProfile::getInstanceAccountProfile($iAccount);
        if (!$oAccount || !$oProfile || (int)$oProfile->getAccountId() !== $iAccount
            || (int)$aLink['password_changed'] !== $oAccount->getPasswordChangedDate()) {
            return '';
        }

        $mixed = $this->setLogged($oProfile->id(), BX_DOL_URL_ROOT, false);
        $sRedirect = is_array($mixed) ? $mixed['redirect'] : '';
        return $mixed === true ? BX_DOL_URL_ROOT : $sRedirect;
    }
}
