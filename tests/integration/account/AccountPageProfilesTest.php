<?php

use PHPUnit\Framework\Attributes\Group;

require_once __DIR__ . '/BxDolAccountTestCase.php';

/**
 * The account pages (BxBasePageAccount):
 * - "Create your profile" on account-profile-switcher says "Add another profile" to an account that has a profile;
 * - the "Your account is pending approval" banner is for the account itself (its system profile), a profile that waits
 *   for approval while the account is active gets its module's "This profile is pending approval".
 *
 * Statuses of the test user's profiles are changed for a moment and put back.
 */
#[Group('integration')]
class AccountPageProfilesTest extends BxDolAccountTestCase
{
    protected $_aStatusBackup = [];

    protected function tearDown(): void
    {
        foreach ($this->_aStatusBackup as $iProfileId => $sStatus) {
            BxDolProfileQuery::getInstance()->changeStatus($iProfileId, $sStatus);
            BxDolProfileQuery::getInstance()->cleanMemory('sys_profiles_id_' . $iProfileId);
        }
        $this->_aStatusBackup = [];

        parent::tearDown();
    }

    protected function bxPage(): BxTemplPageAccount
    {
        $aObject = BxDolPageQuery::getPageObject('sys_account_profile_switcher');
        $this->assertIsArray($aObject);

        return new BxTemplPageAccount($aObject, BxDolTemplate::getInstance());
    }

    protected function bxSetStatus(int $iProfileId, string $sStatus): void
    {
        if (!isset($this->_aStatusBackup[$iProfileId]))
            $this->_aStatusBackup[$iProfileId] = BxDolProfile::getInstance($iProfileId)->getStatus();

        BxDolProfileQuery::getInstance()->changeStatus($iProfileId, $sStatus);
        BxDolProfileQuery::getInstance()->cleanMemory('sys_profiles_id_' . $iProfileId);
    }

    /**
     * The test user signed in, acting as a profile of its own. Skips when the user has none.
     */
    protected function bxUserWithProfile(): array
    {
        $oAccount = $this->bxAccount('user');
        $aProfiles = $oAccount->getProfilesIds(false);
        if (!$aProfiles)
            $this->markTestSkipped('The test user account has no profile of its own.');

        $this->bxLoginAsUser();

        $oProfile = BxDolProfile::getInstance();
        if (!$oProfile || $oProfile->getModule() == 'system')
            $oProfile = BxDolProfile::getInstance((int)$aProfiles[0]);

        $oAccountProfile = BxDolProfile::getInstanceAccountProfile($oAccount->id());
        if (!$oAccountProfile)
            $this->markTestSkipped('The test user account has no system profile.');

        return [$oAccount, $oAccountProfile, $oProfile];
    }

    public function testProfileCreateBlockSaysAddAnotherForAnAccountWithAProfile(): void
    {
        $this->bxUserWithProfile();

        $oPage = $this->bxPage();
        $aBlock = [
            'id' => 1,
            'title' => '_sys_page_block_title_account_profile_create',
            'description' => '_sys_page_block_desc_account_profile_create',
        ];

        $this->assertSame(_t('_sys_page_block_title_account_profile_add'), $oPage->getBlockTitle($aBlock));
        $this->assertSame(_t('_sys_page_block_desc_account_profile_add'), $oPage->getBlockDescription($aBlock));

        // a title an admin gave the block stays
        $this->assertSame('Own title', $oPage->getBlockTitle(['id' => 1, 'title' => 'Own title']));
    }

    public function testProfileCreateBlockSaysCreateForAnAccountWithoutAProfile(): void
    {
        $sAutoProfile = getParam('sys_account_auto_profile_creation');
        $this->bxSetParamCache('sys_account_auto_profile_creation', '');

        $sEmail = 'account-page-' . bin2hex(random_bytes(4)) . '@example.test';
        $this->_aCreatedEmails[] = $sEmail;
        try {
            $aResult = (new BxTemplAccountForms())->createAccount([
                'name' => 'Account Page',
                'email' => $sEmail,
                'password' => 'UnaTest1a',
            ], BX_PROFILE_ACTION_EXTERNAL, false);
        }
        finally {
            $this->bxSetParamCache('sys_account_auto_profile_creation', $sAutoProfile);
        }
        $this->assertArrayHasKey('account_id', $aResult, $aResult['error'] ?? '');

        $oAccount = BxDolAccount::getInstance((int)$aResult['account_id'], true);
        $this->assertSame([], $oAccount->getProfilesIds(false));

        $aInfo = bx_login($oAccount->id());
        $this->bxSyncSessionCookie();
        $this->bxSetLoggedFlags((int)$aInfo['role']);

        $oPage = $this->bxPage();
        $aBlock = [
            'id' => 1,
            'title' => '_sys_page_block_title_account_profile_create',
            'description' => '_sys_page_block_desc_account_profile_create',
        ];

        $this->assertSame(_t('_sys_page_block_title_account_profile_create'), $oPage->getBlockTitle($aBlock));
        $this->assertSame(_t('_sys_page_block_desc_account_profile_create'), $oPage->getBlockDescription($aBlock));
    }

    public function testPendingProfileOfAnActiveAccountIsNotTheAccountBanner(): void
    {
        [, $oAccountProfile, $oProfile] = $this->bxUserWithProfile();

        $oModule = BxDolModule::getInstance($oProfile->getModule());
        $oConfig = $oModule ? $oModule->_oConfig : null;
        $sProfileKey = $oConfig && isset($oConfig->CNF['INFORMERS']['status']['map'][BX_PROFILE_STATUS_PENDING]) ? $oConfig->CNF['INFORMERS']['status']['map'][BX_PROFILE_STATUS_PENDING] : '';
        if ($sProfileKey === '')
            $this->markTestSkipped('The profile module has no pending status text.');

        $this->bxSetStatus($oAccountProfile->id(), BX_PROFILE_STATUS_ACTIVE);
        $this->bxSetStatus($oProfile->id(), BX_PROFILE_STATUS_PENDING);

        $sMsg = $this->bxPage()->getStatusMessage($oProfile);
        $this->assertSame(_t($sProfileKey), $sMsg);
        $this->assertNotSame(_t('_sys_txt_account_pending'), $sMsg);

        $this->bxSetStatus($oProfile->id(), BX_PROFILE_STATUS_ACTIVE);
        $this->assertSame('', $this->bxPage()->getStatusMessage($oProfile));
    }

    public function testPendingAccountGetsTheAccountBanner(): void
    {
        [, $oAccountProfile, $oProfile] = $this->bxUserWithProfile();

        $this->bxSetStatus($oAccountProfile->id(), BX_PROFILE_STATUS_PENDING);
        $this->bxSetStatus($oProfile->id(), BX_PROFILE_STATUS_PENDING);

        $this->assertSame(_t('_sys_txt_account_pending'), $this->bxPage()->getStatusMessage($oProfile));
        $this->assertSame(_t('_sys_txt_account_pending'), $this->bxPage()->getStatusMessage($oAccountProfile));
    }
}
