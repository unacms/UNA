<?php

class SignupCaptchaTest extends BxDolTestCase
{
    private array $_aPost;
    private string $_sKey;
    private $_oPrevious;

    protected function setUp(): void
    {
        parent::setUp();
        $this->_aPost = $_POST;
        $_POST = [];
        $this->_sKey = 'BxDolCaptcha!' . getParam('sys_captcha_default');
        $this->_oPrevious = $GLOBALS['bxDolClasses'][$this->_sKey] ?? null;
        $GLOBALS['bxDolClasses'][$this->_sKey] = new class extends BxDolCaptcha {
            public array $aTokens = [];

            public function __construct()
            {
                $this->_sApiProvider = 'recaptcha';
                $this->_sKeyPublic = 'fixture-public';
                $this->_sKeyPrivate = 'fixture-private';
            }

            public function checkApiResponse(string $sToken): bool
            {
                $this->aTokens[] = $sToken;
                return $sToken === 'accepted-token';
            }
        };
    }

    protected function tearDown(): void
    {
        $_POST = $this->_aPost;
        if ($this->_oPrevious === null)
            unset($GLOBALS['bxDolClasses'][$this->_sKey]);
        else
            $GLOBALS['bxDolClasses'][$this->_sKey] = $this->_oPrevious;
        parent::tearDown();
    }

    private function form(bool $bWithCaptcha = true, string $sDisplay = 'sys_account_create'): BxTemplFormAccount
    {
        $aForm = BxDolFormQuery::getFormArray('sys_account', 'sys_account_create');
        $aForm['params']['csrf']['disable'] = true;
        $aForm['params']['display'] = $sDisplay;
        $aForm['inputs'] = [];
        if ($bWithCaptcha)
            $aForm['inputs']['captcha'] = [
                'type' => 'captcha', 'name' => 'captcha', 'caption' => 'CAPTCHA',
                'required' => true, 'checker' => ['func' => 'Captcha', 'error' => 'invalid'],
            ];
        $aForm['inputs']['do_publish'] = ['type' => 'submit', 'name' => 'do_publish', 'value' => '1'];

        $oForm = new class($aForm) extends BxTemplFormAccount {
            public function initChecker($aValues = [], $aSpecificValues = [])
            {
                $this->_bIsApi = true;
                parent::initChecker($aValues, $aSpecificValues);
            }
        };
        $oForm->initChecker();
        return $oForm;
    }

    public function testOnlyConfiguredSignupExposesPublicChallenge(): void
    {
        $this->assertArrayNotHasKey('captcha', $this->form(false)->getCodeAPI()['inputs']);
        $this->assertArrayNotHasKey('captcha', $this->form(true, 'sys_account_settings_pwd')->getCodeAPI()['inputs']);
        $aForm = $this->form()->getCodeAPI();
        $this->assertSame('fixture-public', $aForm['inputs']['captcha']['captcha']['sitekey']);
        $this->assertStringNotContainsString('fixture-private', json_encode($aForm));
        $GLOBALS['bxDolClasses'][$this->_sKey] = false;
        $this->assertArrayNotHasKey('captcha', $this->form()->getCodeAPI()['inputs']);
    }

    public function testOnlyAcceptedProofPassesAndIsNeverEchoed(): void
    {
        $_POST = ['do_publish' => '1'];
        foreach ([null, ' ', ['nested'], 'invalid-token', 'accepted-token'] as $mixedProof) {
            $_POST['captcha'] = $mixedProof;
            $oForm = $this->form();
            $this->assertSame($mixedProof === 'accepted-token', $oForm->isSubmittedAndValid());
            $aInput = $oForm->getCodeAPI()['inputs']['captcha'];
            $this->assertArrayNotHasKey('value', $aInput);
            if ($mixedProof !== 'accepted-token')
                $this->assertSame('invalid', $aInput['error']);
        }
        $this->assertSame(['invalid-token', 'accepted-token'], BxDolCaptcha::getObjectInstance()->aTokens);
    }
}
