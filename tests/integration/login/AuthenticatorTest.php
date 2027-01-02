<?php

use PHPUnit\Framework\Attributes\Group;
use PragmaRX\Google2FA\Google2FA;

#[Group('integration')]
class AuthenticatorTest extends BxDolIntegrationTestCase
{
    private BxDolAuthenticator $oApp;
    private BxDolAuthenticatorQuery $oQuery;
    private int $iId;
    private string $sBinding = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->oApp = new BxDolAuthenticator();
        $this->oQuery = new BxDolAuthenticatorQuery();
        $this->iId = (int)$this->bxAccount('admin')->id();
        // Never replace a real enrollment on an existing test site.
        $this->assertSame('', $this->oApp->binding($this->iId));
        $this->bxBecomeGuest();
        BxTemplServiceLogin::reset2faLogin();
    }

    protected function tearDown(): void
    {
        if ($this->sBinding && $this->sBinding === $this->oApp->binding($this->iId))
            $this->oQuery->remove($this->oQuery->credential($this->iId));
        BxTemplServiceLogin::reset2faLogin();
        foreach (['sys_login_step2', 'sys_login_step3'] as $sDisplay)
            BxDolForm::unSetObjectInstance('sys_login', $sDisplay);
        parent::tearDown();
    }

    private function enroll(): array
    {
        $sEncrypted = $this->oApp->generate($this->iId);
        $sSecret = $this->oApp->open($this->iId, $sEncrypted);
        $this->assertTrue($sSecret !== '');
        $this->assertTrue($this->oApp->open($this->iId + 1, $sEncrypted) === '');
        $this->assertSame([], $this->oApp->enroll($this->iId, $sEncrypted, 'invalid'));
        $this->assertFalse((bool)$this->oQuery->credential($this->iId));
        $sCode = (new Google2FA())->getCurrentOtp($sSecret);
        $aCodes = $this->oApp->enroll($this->iId, $sEncrypted, $sCode);
        $this->sBinding = hash('sha256', $sEncrypted);
        $this->assertCount(10, $aCodes);
        $this->assertSame($this->sBinding, $this->oApp->binding($this->iId));
        $aRow = $this->oQuery->credential($this->iId);
        $this->assertFalse(str_contains($aRow['secret'], $sSecret));
        $this->assertFalse(str_contains($aRow['recovery'], $aCodes[0]['code']));
        $this->assertFalse($this->oApp->verify($this->iId, $this->sBinding, $sCode));
        $this->assertSame([], $this->oApp->enroll($this->iId, $sEncrypted, $sCode));
        return array_column($aCodes, 'code');
    }

    public function testOneWinnerForConcurrentClaims(): void
    {
        $aCodes = $this->enroll();
        $aRow = $this->oQuery->credential($this->iId);
        $iNext = $aRow['last_step'] + 1;
        $this->assertTrue($this->oQuery->advance($aRow, $iNext));
        $this->assertFalse($this->oQuery->advance($aRow, $iNext));
        $this->assertTrue($this->oApp->verify($this->iId, $this->sBinding, $aCodes[0], false));
        $this->assertTrue($this->oApp->verify($this->iId, $this->sBinding, $aCodes[0]));
        $this->assertFalse($this->oQuery->redeem($aRow, '[]'));
        $this->assertFalse($this->oApp->verify($this->iId, $this->sBinding, $aCodes[0]));
        $this->assertFalse($this->oApp->verify($this->iId, 'old', $aCodes[1]));
        $this->assertTrue($this->oApp->verify($this->iId, $this->sBinding, $aCodes[1], true, true));
        $this->assertSame('', $this->oApp->binding($this->iId));
        $this->assertFalse($this->oApp->verify($this->iId, $this->sBinding, $aCodes[2]));
    }

    public function testChallengeRejectsSmsAndExpiredOrReplacedCredentials(): void
    {
        $aCodes = $this->enroll();
        $this->assertSame(BxDolPermalinks::getInstance()->permalink('page.php?i=login-step3'),
            BxTemplServiceLogin::start2faLogin($this->iId, true, '/'));
        $oSession = BxDolSession::getInstance();
        $aCode = $oSession->getValue(BX_ACCOUNT_SESSION_KEY_FOR_2FA_LOGIN_CODE);
        $this->assertSame($this->sBinding, $aCode['authenticator']);
        $this->assertArrayNotHasKey('code', $aCode);
        $this->assertFalse((new BxTemplServiceLogin())->serviceLoginFormStep2());
        BxDolForm::getObjectInstance('sys_login', 'sys_login_step3');
        $oChecker = new BxFormLoginCheckerHelper();
        $aExpired = $aCode;
        $aExpired['expires'] = time() - 1;
        $oSession->setValue(BX_ACCOUNT_SESSION_KEY_FOR_2FA_LOGIN_CODE, $aExpired);
        $this->assertNotSame(true, $oChecker->checkCodeExist($aCodes[0]));
        $aSms = $aCode;
        unset($aSms['authenticator']);
        $aSms['code'] = '123456';
        $oSession->setValue(BX_ACCOUNT_SESSION_KEY_FOR_2FA_LOGIN_CODE, $aSms);
        $this->assertNotSame(true, $oChecker->checkCodeExist('123456'));
        $oSession->setValue(BX_ACCOUNT_SESSION_KEY_FOR_2FA_LOGIN_CODE, $aCode);
        $this->assertTrue($oChecker->checkCodeExist($aCodes[0]) === true);
        $this->assertTrue($this->oApp->verify($this->iId, $this->sBinding, $aCodes[1], true, true));
        $aNew = $this->enroll();
        $this->assertNotSame(true, $oChecker->checkCodeExist($aNew[0]));
    }
}
