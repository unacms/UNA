<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Tokens pinned to one profile (BxDolApiV2Auth::isProfilePinned): a personal access token made for one profile of
 * its account, and an OAuth grant given with "Act only as this profile", act as that profile whatever profile the
 * account switches to on the site, and can't switch it themselves. Tokens that aren't pinned follow the account's
 * current profile, as before.
 */
#[Group('integration')]
class ApiPinnedProfileTest extends ApiV2TestCase
{
    protected $_aPersonalTokens = [];
    protected $_aPins = [];
    protected $_aLevels = [];

    protected function tearDown(): void
    {
        foreach ($this->_aPersonalTokens as list($iId, $iAccountId))
            BxDolApiTokens::revoke($iId, $iAccountId);
        foreach ($this->_aPins as list($sClientId, $iProfileId))
            BxDolDb::getInstance()->query("DELETE FROM `bx_oauth_profile_pins` WHERE `client_id` = :c AND `profile_id` = :p", ['c' => $sClientId, 'p' => $iProfileId]);
        $this->tearDownLevels();
        parent::tearDown();
    }

    /**
     * The test user's account with a second profile: [account, the profile it acts as, the second profile].
     */
    protected function accountWithTwoProfiles(): array
    {
        $oAccount = $this->bxAccount('user');
        $oCurrent = BxDolProfile::getInstanceByAccount($oAccount->id());
        if (!$oCurrent)
            $this->markTestSkipped('The test user has no profile.');

        $iSecond = $this->seedSecondProfile($oAccount);
        BxDolDb::getInstance()->cleanMemoryAll();
        $iCurrent = (int)BxDolProfileQuery::getInstance()->getCurrentProfileByAccount($oAccount->id(), true);
        return [BxDolAccount::getInstance($oAccount->id(), true), $iCurrent, $iSecond];
    }

    protected function personalToken(BxDolAccount $oAccount, int $iProfileId = 0): string
    {
        $a = BxDolApiTokens::create($oAccount->id(), 'ApiPinnedProfileTest', 30, null, $iProfileId);
        $this->assertIsArray($a, is_string($a) ? $a : '');
        $this->_aPersonalTokens[] = [$a['id'], $oAccount->id()];
        return $a['token'];
    }

    /**
     * Puts the profile on a membership level from now on, until tearDown.
     */
    protected function setLevel(int $iProfileId, int $iLevelId): void
    {
        BxDolDb::getInstance()->query("INSERT INTO `sys_acl_levels_members` (`IDMember`, `IDLevel`, `DateStarts`, `DateExpires`, `State`, `TransactionID`) VALUES (:p, :l, NOW(), NULL, 'active', 'ApiPinnedTest')", ['p' => $iProfileId, 'l' => $iLevelId]);
        $this->_aLevels[] = $iProfileId;
        BxDolDb::getInstance()->cleanMemoryAll();
    }

    protected function activeProfile(string $sToken): string
    {
        $a = $this->http('GET', 'me', ['Authorization' => 'Bearer ' . $sToken]);
        $this->assertSame(200, $a['status'], $a['body']);
        return (string)$a['json']['active_profile_id'];
    }

    public function testPersonalTokenPinnedToAProfileActsAsIt()
    {
        list($oAccount, $iCurrent, $iSecond) = $this->accountWithTwoProfiles();

        $sFollows = $this->personalToken($oAccount);
        $sPinned = $this->personalToken($oAccount, $iSecond);
        $this->assertSame((int)$iSecond, (int)BxDolApiQuery::getInstance()->getTokenById(end($this->_aPersonalTokens)[0])['profile_id']);

        $this->assertSame((string)$iCurrent, $this->activeProfile($sFollows));
        $this->assertSame((string)$iSecond, $this->activeProfile($sPinned));

        // the account switches on the site: the token that follows goes along, the pinned one stays
        $oAccount->updateProfileContext($iSecond);
        try {
            BxDolDb::getInstance()->cleanMemoryAll();
            $this->assertSame((string)$iSecond, $this->activeProfile($sFollows));
            $this->assertSame((string)$iSecond, $this->activeProfile($sPinned));

            $oAccount->updateProfileContext($iCurrent);
            BxDolDb::getInstance()->cleanMemoryAll();
            $this->assertSame((string)$iCurrent, $this->activeProfile($sFollows));
            $this->assertSame((string)$iSecond, $this->activeProfile($sPinned));
        }
        finally {
            $oAccount->updateProfileContext($iCurrent);
        }
    }

    public function testPinnedTokenCannotSwitchProfiles()
    {
        list($oAccount, $iCurrent, $iSecond) = $this->accountWithTwoProfiles();
        $aAuth = ['Authorization' => 'Bearer ' . $this->personalToken($oAccount, $iSecond), 'Content-Type' => 'application/json'];

        $a = $this->http('PUT', 'me/active-profile', $aAuth, json_encode(['profile_id' => (string)$iCurrent]));
        $this->assertSame(409, $a['status'], $a['body']);
        $this->assertSame('profile_pinned', $a['json']['code']);
        $this->assertSchema('Problem', $a['json']);

        // its own profile is no switch
        $this->assertSame(204, $this->http('PUT', 'me/active-profile', $aAuth, json_encode(['profile_id' => (string)$iSecond]))['status']);

        // and the account's current profile on the site is left alone
        BxDolDb::getInstance()->cleanMemoryAll();
        $this->assertSame($iCurrent, (int)BxDolProfileQuery::getInstance()->getCurrentProfileByAccount($oAccount->id(), true));
    }

    public function testTokenIsPinnedOnlyToAProfileOfItsAccount()
    {
        $oAccount = $this->bxAccount('user');
        $iForeign = $this->ordinaryProfileIdOtherThan(array_map('intval', $oAccount->getProfilesIds()));

        $this->assertIsString(BxDolApiTokens::create($oAccount->id(), 'ApiPinnedProfileTest', 30, null, $iForeign));
        $this->assertIsString(BxDolApiTokens::create($oAccount->id(), 'ApiPinnedProfileTest', 30, null, 999999999));
        $this->assertArrayNotHasKey($iForeign, BxDolApiTokens::getPinnableProfiles($oAccount->id()));
        foreach (array_keys(BxDolApiTokens::getPinnableProfiles($oAccount->id())) as $iProfileId)
            $this->assertSame((int)$oAccount->id(), (int)BxDolProfile::getInstance($iProfileId)->getAccountId());
    }

    public function testPinnedTokenOfAProfileThatLeftTheAccountIs401()
    {
        list($oAccount, , $iSecond) = $this->accountWithTwoProfiles();
        $sPinned = $this->personalToken($oAccount, $iSecond);

        BxDolDb::getInstance()->query("UPDATE `sys_api_tokens` SET `profile_id` = :p WHERE `id` = :id", ['p' => 999999999, 'id' => end($this->_aPersonalTokens)[0]]);
        $this->assertSame(401, $this->http('GET', 'me', ['Authorization' => 'Bearer ' . $sPinned])['status']);
    }

    public function testOAuthGrantPinnedToAProfileActsAsIt()
    {
        $this->requireModule('bx_oauth');
        list($oAccount, $iCurrent, $iSecond) = $this->accountWithTwoProfiles();
        $sToken = $this->profileToken($iSecond);
        $aAuth = ['Authorization' => 'Bearer ' . $sToken, 'Content-Type' => 'application/json'];

        // not pinned: the token follows the account's current profile, as before
        $this->assertSame((string)$iCurrent, $this->activeProfile($sToken));

        BxDolModule::getInstance('bx_oauth')->_oDb->setProfilePinned('una-desktop', $iSecond, true);
        $this->_aPins[] = ['una-desktop', $iSecond];
        $this->assertSame((string)$iSecond, $this->activeProfile($sToken));
        $this->assertSame(409, $this->http('PUT', 'me/active-profile', $aAuth, json_encode(['profile_id' => (string)$iCurrent]))['status']);

        BxDolModule::getInstance('bx_oauth')->_oDb->setProfilePinned('una-desktop', $iSecond, false);
        $this->assertSame((string)$iCurrent, $this->activeProfile($sToken));
    }

    public function testPinnedTokenAnswersToTheLevelOfItsOwnProfile()
    {
        list($oAccount, $iCurrent, $iSecond) = $this->accountWithTwoProfiles();
        $sFollows = $this->personalToken($oAccount);
        $sPinned = $this->personalToken($oAccount, $iSecond);

        // the pinned profile's level may not use tokens: its token is refused, the one that follows the current profile isn't
        $this->setLevel($iSecond, MEMBERSHIP_ID_SUSPENDED);
        $a = $this->http('GET', 'me', ['Authorization' => 'Bearer ' . $sPinned]);
        $this->assertSame(403, $a['status'], $a['body']);
        $this->assertSame('access_denied', $a['json']['code']);
        $this->assertSame((string)$iCurrent, $this->activeProfile($sFollows));

        // and the other way round: the current profile's level may not, the pinned profile's may
        $this->tearDownLevels();
        $this->setLevel($iCurrent, MEMBERSHIP_ID_SUSPENDED);
        $this->assertSame(403, $this->http('GET', 'me', ['Authorization' => 'Bearer ' . $sFollows])['status']);
        $this->assertSame((string)$iSecond, $this->activeProfile($sPinned));
    }

    protected function tearDownLevels(): void
    {
        foreach ($this->_aLevels as $iProfileId)
            BxDolDb::getInstance()->query("DELETE FROM `sys_acl_levels_members` WHERE `IDMember` = :p AND `TransactionID` = 'ApiPinnedTest'", ['p' => $iProfileId]);
        $this->_aLevels = [];
        BxDolDb::getInstance()->cleanMemoryAll();
    }
}
