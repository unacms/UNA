<?php defined('BX_DOL') or die('hack attempt');

class BxAppleConnectModule extends BxBaseModConnectModule
{
    private const FORM = 'bx_apple_connect_form';
    private const PENDING = 'bx_apple_connect_pending';
    private const KEY_SCOPE = 7;

    protected function provider(): ?BxAppleConnectProvider
    {
        bx_import('Provider', $this->_aModule);
        return BxAppleConnectProvider::configured();
    }

    public function isConfigured()
    {
        return parse_url(BX_DOL_URL_ROOT, PHP_URL_SCHEME) === 'https' && $this->provider() !== null;
    }

    public function serviceCanManage()
    {
        $iAccount = (int)getLoggedId();
        return $iAccount && ($this->isConfigured() || $this->_oDb->hasLink($iAccount));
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
        if ($this->_bIsApi || parse_url(BX_DOL_URL_ROOT, PHP_URL_SCHEME) !== 'https')
            $this->_redirect(BX_DOL_URL_ROOT);
    }

    public function actionManage()
    {
        $this->preparePage();
        if (!$this->serviceCanManage())
            $this->_redirect(BX_DOL_URL_ROOT);

        $iAccount = (int)getLoggedId();
        $bLinked = $this->_oDb->hasLink($iAccount);
        $sAction = $bLinked ? 'unlink' : 'link';
        $sToken = bin2hex(random_bytes(32));
        BxDolSession::getInstance()->setValue(self::FORM, [
            'token' => $sToken, 'account' => $iAccount, 'unlink' => $bLinked, 'expires' => time() + 900,
        ]);
        $this->_oTemplate->getPage(_t('_bx_apple_connect_manage'),
            $this->_oTemplate->parseHtmlByName('manage.html', [
                'action' => bx_html_attribute($this->url('confirm')), 'token' => $sToken,
                'hint' => _t('_bx_apple_connect_' . $sAction . '_hint'),
                'caption' => _t('_bx_apple_connect_' . $sAction),
            ]));
    }

    public function actionConfirm()
    {
        $this->preparePage();
        $iAccount = (int)getLoggedId();
        $oSession = BxDolSession::getInstance();
        $aForm = $oSession->getValue(self::FORM);
        $sPassword = $_POST['password'] ?? '';
        $sToken = $_POST['token'] ?? '';
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$iAccount || !$aForm || $aForm['account'] !== $iAccount
            || $aForm['expires'] <= time() || !is_string($sToken) || !hash_equals($aForm['token'], $sToken)
            || !is_string($sPassword) || $sPassword === '' || bx_check_password($iAccount, $sPassword))
            $this->_showHandoffError('_bx_apple_connect_failed');

        $oSession->unsetValue(self::FORM);
        if ($aForm['unlink']) {
            $this->cancelPending();
            $this->_oDb->unlinkAccount($iAccount);
            $this->_redirect($this->url('manage'), 303);
        }
        $this->start($iAccount);
    }

    public function actionStart()
    {
        $this->preparePage();
        if (getLoggedId())
            $this->_redirect($this->url('manage'));
        $this->start(0);
    }

    private function start(int $iAccount): void
    {
        $oProvider = $this->provider();
        if (!$oProvider || !($sUrl = $this->begin($oProvider, $iAccount)))
            $this->_showHandoffError('_bx_apple_connect_failed');
        $this->_redirect($sUrl, 303);
    }

    private function cancelPending(): void
    {
        if ($sKey = BxDolSession::getInstance()->getUnsetValue(self::PENDING))
            (new BxDolKeyQuery())->take($sKey, self::KEY_SCOPE);
    }

    protected function begin(BxAppleConnectProvider $oProvider, int $iAccount): string
    {
        $this->cancelPending();
        $sKey = bin2hex(random_bytes(16));
        $sState = bin2hex(random_bytes(32));
        $sNonce = bin2hex(random_bytes(32));
        $sCallback = $this->url('callback');
        $iChanged = $iAccount ? BxDolAccount::getInstance($iAccount)->getPasswordChangedDate() : 0;
        if (!(new BxDolKeyQuery())->insertByParams([
            'key' => $sKey, 'scope' => self::KEY_SCOPE, 'expire' => 300, 'salt' => '',
            'data' => json_encode([
                'account' => $iAccount, 'changed' => $iChanged, 'client' => $oProvider->clientId,
                'state' => $sState, 'nonce' => $sNonce, 'callback' => $sCallback,
            ]),
        ]))
            return '';

        BxDolSession::getInstance()->setValue(self::PENDING, $sKey);
        return $oProvider->authorize($sCallback, $sState, $sNonce);
    }

    public function actionCallback()
    {
        $this->preparePage();
        $sState = $_GET['state'] ?? '';
        $sCode = $_GET['code'] ?? '';
        $oProvider = $this->provider();
        if ($_SERVER['REQUEST_METHOD'] !== 'GET' || isset($_GET['error']) || !$oProvider
            || !is_string($sState) || !is_string($sCode) || $sCode === '' || get_mb_len($sCode) > 4096)
            $this->_showHandoffError('_bx_apple_connect_failed');

        $sUrl = $this->complete($oProvider, $sState, $sCode);
        if (!$sUrl)
            $this->_showHandoffError('_bx_apple_connect_failed');
        $this->_redirect($sUrl);
    }

    protected function complete(BxAppleConnectProvider $oProvider, string $sState, string $sCode): string
    {
        $sKey = BxDolSession::getInstance()->getUnsetValue(self::PENDING);
        $aFlow = $sKey ? json_decode((string)(new BxDolKeyQuery())->take($sKey, self::KEY_SCOPE), true) : null;
        $iAccount = (int)getLoggedId();
        if (!$aFlow || $iAccount !== $aFlow['account'] || $aFlow['client'] !== $oProvider->clientId
            || $this->url('callback') !== $aFlow['callback'] || !hash_equals($aFlow['state'], $sState))
            return '';

        $sHash = $oProvider->identity($aFlow['callback'], $sCode, $aFlow['nonce']);
        if (!$sHash)
            return '';

        if ($iAccount) {
            $oAccount = BxDolAccount::getInstance($iAccount, true);
            if (!$oAccount || $oAccount->getPasswordChangedDate() !== $aFlow['changed'] || bx_check_login_allowed($iAccount))
                return '';
            return $this->_oDb->link($iAccount, $sHash, $aFlow['changed']) ? $this->url('manage') : '';
        }

        $aLink = $this->_oDb->findIdentity($sHash);
        if (!$aLink)
            return $this->url('welcome');

        $iAccount = (int)$aLink['account_id'];
        $oAccount = BxDolAccount::getInstance($iAccount, true);
        $oProfile = BxDolProfile::getInstanceAccountProfile($iAccount);
        if (!$oAccount || !$oProfile || (int)$oProfile->getAccountId() !== $iAccount
            || (int)$aLink['password_changed'] !== $oAccount->getPasswordChangedDate())
            return '';

        $mixed = $this->setLogged($oProfile->id(), BX_DOL_URL_ROOT, false);
        return $mixed === true ? BX_DOL_URL_ROOT : (is_array($mixed) ? $mixed['redirect'] : '');
    }

    public function actionWelcome()
    {
        $this->preparePage();
        if (getLoggedId())
            $this->_redirect($this->url('manage'));
        $oUrls = BxDolPermalinks::getInstance();
        $this->_oTemplate->getPage(_t('_bx_apple_connect_sign_in'),
            $this->_oTemplate->parseHtmlByName('welcome.html', [
                'login' => bx_html_attribute(bx_absolute_url($oUrls->permalink('page.php?i=login'))),
                'join' => bx_html_attribute(bx_absolute_url($oUrls->permalink('page.php?i=create-account'))),
            ]));
    }
}
