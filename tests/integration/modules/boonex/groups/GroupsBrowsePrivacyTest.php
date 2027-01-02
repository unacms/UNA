<?php

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

/**
 * Group/context browse visibility & API decoding for private, closed, secret, and
 * membership-gated groups (BxBaseModGroupsSearchResult, BxBaseModGroupsDb, BxBaseModProfileModule).
 */
#[Group('integration')]
class GroupsBrowsePrivacyTest extends BxDolIntegrationTestCase
{
    protected $_oGroups;
    protected $_aCreatedContentIds = [];
    protected $_aCreatedProfileIds = [];
    protected $_aCreatedAccountIds = [];
    protected $_aCreatedPersonIds = [];
    protected $_aCreatedCustomPrivacyIds = [];
    protected $_aRestoredAcl = [];
    protected $_iRegularAccountId = 0;

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_groups'))
            $this->markTestSkipped('bx_groups module is not installed.');

        $this->_oGroups = BxDolModule::getInstance('bx_groups');
        // Load BxBaseModGroupsPrivacy constants (BX_BASE_MOD_GROUPS_PG_CLOSED / _SECRET).
        BxDolPrivacy::getObjectInstance('bx_groups_allow_view_to');
        $this->bxClearCaches();
    }

    protected function tearDown(): void
    {
        $this->bxBecomeGuest();

        $oDb = BxDolDb::getInstance();

        foreach ($this->_aRestoredAcl as $aRow) {
            $oDb->query(
                "INSERT IGNORE INTO `sys_acl_matrix` (`IDLevel`, `IDAction`) VALUES (:level, :action)",
                ['level' => (int)$aRow['IDLevel'], 'action' => (int)$aRow['IDAction']]
            );
        }
        $this->_aRestoredAcl = [];

        foreach ($this->_aCreatedCustomPrivacyIds as $iGroupId) {
            $oDb->query("DELETE FROM `sys_privacy_groups_custom_memberships` WHERE `group_id` = :id", ['id' => $iGroupId]);
            $oDb->query("DELETE FROM `sys_privacy_groups_custom` WHERE `id` = :id", ['id' => $iGroupId]);
        }
        $this->_aCreatedCustomPrivacyIds = [];

        foreach ($this->_aCreatedProfileIds as $iProfileId) {
            $oDb->query("DELETE FROM `bx_groups_fans` WHERE `content` = :pid OR `initiator` = :pid", ['pid' => $iProfileId]);
            $oDb->query("DELETE FROM `bx_groups_invites` WHERE `group_profile_id` = :pid OR `invited_profile_id` = :pid", ['pid' => $iProfileId]);
            $oDb->query("DELETE FROM `sys_acl_levels_members` WHERE `IDMember` = :pid", ['pid' => $iProfileId]);
            $oDb->query("DELETE FROM `sys_profiles` WHERE `id` = :pid", ['pid' => $iProfileId]);
        }
        $this->_aCreatedProfileIds = [];

        foreach ($this->_aCreatedContentIds as $iContentId) {
            $oDb->query("DELETE FROM `bx_groups_data` WHERE `id` = :id", ['id' => $iContentId]);
        }
        $this->_aCreatedContentIds = [];

        foreach ($this->_aCreatedPersonIds as $iPersonId) {
            $oDb->query("DELETE FROM `bx_persons_data` WHERE `id` = :id", ['id' => $iPersonId]);
        }
        $this->_aCreatedPersonIds = [];

        foreach ($this->_aCreatedAccountIds as $iAccountId) {
            $oDb->query("DELETE FROM `sys_sessions` WHERE `user_id` = :aid", ['aid' => $iAccountId]);
            $oDb->query("DELETE FROM `sys_accounts` WHERE `id` = :aid", ['aid' => $iAccountId]);
        }
        $this->_aCreatedAccountIds = [];
        $this->_iRegularAccountId = 0;

        $this->bxClearCaches();

        parent::tearDown();
    }

    protected function bxClearCaches(): void
    {
        $oProp = new ReflectionProperty(BxDolDb::class, '_aDbCacheData');
        $oProp->setAccessible(true);
        $oProp->setValue(null, []);

        $oCache = BxDolCacheUtilities::getInstance();
        if ($oCache)
            $oCache->clear('db');

        $GLOBALS['glMemCache'] = [];
    }

    protected function bxSwitchToGuest(): void
    {
        $this->bxBecomeGuest();
        $this->bxClearCaches();
    }

    /**
     * Log in as a regular (non-admin, Standard membership) member, creating a temporary
     * fixture account + profile when the optional `user` test account is not installed.
     * @return array{account_id: int, profile_id: int}
     */
    protected function bxSwitchToRegularUser(bool $bCreate = false): array
    {
        $oAccount = BxDolAccount::getInstance($this->bxTestEmail('user'), true);
        if (!$bCreate && $oAccount) {
            $this->bxLoginAsUser();
            $this->bxClearCaches();
            return [
                'account_id' => (int)$oAccount->id(),
                'profile_id' => (int)bx_get_logged_profile_id(),
            ];
        }

        $oDb = BxDolDb::getInstance();
        if ($this->_iRegularAccountId <= 0) {
            $sSuffix = substr(md5(uniqid('grp_priv_', true)), 0, 10);
            $iNow = time();
            $oDb->query(
                "INSERT INTO `sys_accounts` SET " . $oDb->arrayToSQL([
                    'name' => 'PrivTest_' . $sSuffix,
                    'email' => 'privtest_' . $sSuffix . '@example.test',
                    'password' => md5($sSuffix),
                    'salt' => $sSuffix,
                    'role' => BX_DOL_ROLE_MEMBER,
                    'lang_id' => 0,
                    'added' => $iNow,
                    'changed' => $iNow,
                    'logged' => $iNow,
                    'email_confirmed' => 1,
                    'profile_id' => 0,
                ])
            );
            $iAccountId = (int)$oDb->lastId();
            $this->assertGreaterThan(0, $iAccountId);
            $this->_aCreatedAccountIds[] = $iAccountId;

            if (BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons')) {
                $oDb->query(
                    "INSERT INTO `bx_persons_data` SET " . $oDb->arrayToSQL([
                        'author' => 0,
                        'added' => $iNow,
                        'changed' => $iNow,
                        'fullname' => 'PrivTest User ' . $sSuffix,
                        'allow_view_to' => BX_DOL_PG_ALL,
                    ])
                );
                $iPersonId = (int)$oDb->lastId();
                $this->_aCreatedPersonIds[] = $iPersonId;

                $oDb->query(
                    "INSERT INTO `sys_profiles` SET " . $oDb->arrayToSQL([
                        'account_id' => $iAccountId,
                        'type' => 'bx_persons',
                        'content_id' => $iPersonId,
                        'status' => 'active',
                    ])
                );
                $iProfileId = (int)$oDb->lastId();
                $this->_aCreatedProfileIds[] = $iProfileId;
                $oDb->query("UPDATE `bx_persons_data` SET `author` = :pid WHERE `id` = :id", ['pid' => $iProfileId, 'id' => $iPersonId]);
            } else {
                $oDb->query(
                    "INSERT INTO `sys_profiles` SET " . $oDb->arrayToSQL([
                        'account_id' => $iAccountId,
                        'type' => 'system',
                        'content_id' => $iAccountId,
                        'status' => 'active',
                    ])
                );
                $iProfileId = (int)$oDb->lastId();
                $this->_aCreatedProfileIds[] = $iProfileId;
            }

            $oDb->query("UPDATE `sys_accounts` SET `profile_id` = :pid WHERE `id` = :aid", ['pid' => $iProfileId, 'aid' => $iAccountId]);
            $this->_iRegularAccountId = $iAccountId;
        }

        $aInfo = bx_login($this->_iRegularAccountId, false);
        $this->assertIsArray($aInfo);
        $this->bxSyncSessionCookie();
        $this->bxSetLoggedFlags((int)$aInfo['role']);
        $iProfileId = (int)bx_get_logged_profile_id();
        $this->bxSyncModuleProfiles($iProfileId);
        $this->bxClearCaches();

        return [
            'account_id' => $this->_iRegularAccountId,
            'profile_id' => $iProfileId,
        ];
    }

    protected function bxSwitchToAdmin(): int
    {
        $this->bxLoginAsAdmin();
        $iProfileId = (int)bx_get_logged_profile_id();
        $this->bxClearCaches();
        return $iProfileId;
    }

    /**
     * Create an active bx_groups row + active sys_profiles row with the given privacy and timestamp.
     * @return array{content_id: int, profile_id: int, name: string}
     */
    protected function createGroup(int $iAuthorProfileId, int $iAccountId, string $sName, string $sAllowViewTo, int $iAdded): array
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query(
            "INSERT INTO `bx_groups_data` SET " . $oDb->arrayToSQL([
                'author' => $iAuthorProfileId,
                'added' => $iAdded,
                'changed' => $iAdded,
                'picture' => 0,
                'cover' => 0,
                'group_name' => $sName,
                'group_cat' => 0,
                'group_desc' => 'Description for ' . $sName,
                'allow_view_to' => $sAllowViewTo,
                'status' => 'active',
                'status_admin' => 'active',
            ])
        );
        $iContentId = (int)$oDb->lastId();
        $this->assertGreaterThan(0, $iContentId);
        $this->_aCreatedContentIds[] = $iContentId;

        $oDb->query(
            "INSERT INTO `sys_profiles` SET " . $oDb->arrayToSQL([
                'account_id' => $iAccountId,
                'type' => 'bx_groups',
                'content_id' => $iContentId,
                'status' => 'active',
            ])
        );
        $iProfileId = (int)$oDb->lastId();
        $this->assertGreaterThan(0, $iProfileId);
        $this->_aCreatedProfileIds[] = $iProfileId;

        return [
            'content_id' => $iContentId,
            'profile_id' => $iProfileId,
            'name' => $sName,
        ];
    }

    protected function addFan(int $iMemberProfileId, int $iGroupProfileId, int $iMutual = 1): void
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query(
            "INSERT IGNORE INTO `bx_groups_fans` (`initiator`, `content`, `mutual`, `added`) VALUES (:init, :cnt, :mut, :added)",
            ['init' => $iMemberProfileId, 'cnt' => $iGroupProfileId, 'mut' => $iMutual, 'added' => time()]
        );
    }

    protected function addInvite(int $iGroupProfileId, int $iAuthorProfileId, int $iInvitedProfileId): void
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query(
            "INSERT INTO `bx_groups_invites` (`key`, `group_profile_id`, `author_profile_id`, `invited_profile_id`, `added`) VALUES (:k, :gid, :aid, :iid, :added)",
            [
                'k' => 'test_inv_' . $iGroupProfileId . '_' . $iInvitedProfileId,
                'gid' => $iGroupProfileId,
                'aid' => $iAuthorProfileId,
                'iid' => $iInvitedProfileId,
                'added' => time(),
            ]
        );
    }

    protected function addCustomMembershipPrivacy(int $iAuthorProfileId, int $iContentId, array $aMembershipIds): void
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query(
            "INSERT INTO `sys_privacy_groups_custom` (`profile_id`, `content_id`, `object`, `group_id`) VALUES (:pid, :cid, :obj, :gid)",
            [
                'pid' => $iAuthorProfileId,
                'cid' => $iContentId,
                'obj' => 'bx_groups_allow_view_to',
                'gid' => (int)BX_DOL_PG_MEMBERSHIPS_SELECTED,
            ]
        );
        $iCustomId = (int)$oDb->lastId();
        $this->assertGreaterThan(0, $iCustomId);
        $this->_aCreatedCustomPrivacyIds[] = $iCustomId;

        foreach ($aMembershipIds as $iLevelId) {
            $oDb->query(
                "INSERT INTO `sys_privacy_groups_custom_memberships` (`group_id`, `membership_id`) VALUES (:gid, :mid)",
                ['gid' => $iCustomId, 'mid' => (int)$iLevelId]
            );
        }
    }

    protected function browseApi(string $sMode, array $aParams = []): array
    {
        bx_import('SearchResult', $this->_oGroups->_aModule);
        $o = new BxGroupsSearchResult($sMode, $aParams);
        $aResult = $o->processingAPI(true);
        return is_array($aResult['data'] ?? null) ? $aResult['data'] : [];
    }

    protected function browseSiteHtml(string $sMode, array $aParams = []): string
    {
        bx_import('SearchResult', $this->_oGroups->_aModule);
        $o = new BxGroupsSearchResult($sMode, $aParams);
        $mixed = $o->processing();
        return is_array($mixed) ? (string)($mixed['content'] ?? '') : (string)$mixed;
    }

    protected function assertNoPrivatePlaceholders(array $aItems, string $sContext = ''): void
    {
        foreach ($aItems as $aItem) {
            if (($aItem['module'] ?? '') === 'sys_private') {
                $aRaw = $this->_oGroups->_oDb->getContentInfoById((int)($aItem['id'] ?? 0), true);
                $this->fail('Unexpected sys_private placeholder in ' . $sContext . ': ' . json_encode($aItem) . ' | raw=' . json_encode([
                    'group_name' => $aRaw['group_name'] ?? null,
                    'allow_view_to' => $aRaw['allow_view_to'] ?? null,
                    'logged_pid' => bx_get_logged_profile_id(),
                    'is_member' => isMember(),
                    'check' => $aRaw ? $this->_oGroups->serviceCheckAllowedViewForProfile($aRaw) : null,
                ]));
            }
            $this->assertNotSame(_t('_sys_private_content'), $aItem['title'] ?? '', 'Unexpected Private content title in ' . $sContext);
        }
    }

    protected function itemsById(array $aItems): array
    {
        $aMap = [];
        foreach ($aItems as $aItem)
            if (isset($aItem['id']))
                $aMap[(int)$aItem['id']] = $aItem;
        return $aMap;
    }

    // getPageAPI defines BX_API_PAGE for the rest of the process.
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testGuestMembersEndOnTheOnlyPage(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons'))
            $this->markTestSkipped('bx_persons module is not installed.');

        $iOwner = $this->bxSwitchToAdmin();
        $aGroup = $this->createGroup($iOwner, (int)$this->bxAccount('admin')->id(), 'Guest members', BX_DOL_PG_ALL, time());
        $aMember = $this->bxSwitchToRegularUser(true);
        $this->addFan($aMember['profile_id'], $aGroup['profile_id']);
        $this->addFan($aGroup['profile_id'], $aMember['profile_id']);
        $this->bxSwitchToGuest();

        $_GET = ['api' => 1, 'i' => 'group-fans', 'profile_id' => $aGroup['profile_id'], 'params' => ['group-fans']];
        $_SERVER['HTTP_X_NEO_GUEST_LIST'] = '1';
        unset($GLOBALS['bxDolClasses']['bx_groups'], $GLOBALS['bxDolClasses']['BxGroupsModule']);
        BxDolService::cleanMemoryCache();
        $aPage = BxDolPage::getObjectInstance('bx_groups_fans')->getPageAPI();
        $aList = [];
        foreach ($aPage['elements'] as $aCell)
            foreach ($aCell as $aBlock)
                if (($aBlock['source'] ?? '') === 'bx_groups:browse_members')
                    $aList = $aBlock['content'][0]['data'] ?? [];

        $this->assertTrue($aList['guest_first_page'] ?? false);
        $this->assertCount(1, $aList['data']);
        $this->assertFalse($aList['has_more'] ?? null);
    }

    public function testGuestBrowseHidesPrivateAndShowsClosedNormally(): void
    {
        $iAdminProfileId = $this->bxSwitchToAdmin();
        $iAdminAccountId = (int)$this->bxAccount('admin')->id();
        $iBaseTs = time() + 10000;

        $aPublic = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'Test Public Group', BX_DOL_PG_ALL, $iBaseTs + 10);
        $aClosed = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'Test Closed Group', BX_BASE_MOD_GROUPS_PG_CLOSED, $iBaseTs + 20);
        $aMembers = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'Test Members Group', BX_DOL_PG_MEMBERS, $iBaseTs + 30);
        $aSecret = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'Test Secret Group', BX_BASE_MOD_GROUPS_PG_SECRET, $iBaseTs + 40);
        $aMeOnly = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'Test MeOnly Group', BX_DOL_PG_MEONLY, $iBaseTs + 50);
        $aPremium = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'Test Premium Group', 'ml9', $iBaseTs + 60);

        $this->bxSwitchToGuest();

        $aItems = $this->browseApi('recent', ['per_page' => 50]);
        $this->assertNoPrivatePlaceholders($aItems, 'guest recent browse');

        $aById = $this->itemsById($aItems);

        // Public & Closed appear normally (never "? Private content").
        $this->assertArrayHasKey($aPublic['content_id'], $aById);
        $this->assertSame('bx_groups', $aById[$aPublic['content_id']]['module']);
        $this->assertSame('Test Public Group', $aById[$aPublic['content_id']]['title']);

        $this->assertArrayHasKey($aClosed['content_id'], $aById);
        $this->assertSame('bx_groups', $aById[$aClosed['content_id']]['module']);
        $this->assertSame('Test Closed Group', $aById[$aClosed['content_id']]['title']);

        // Members-only, Secret, Me-only, and Premium membership groups are excluded from the list.
        $this->assertArrayNotHasKey($aMembers['content_id'], $aById);
        $this->assertArrayNotHasKey($aSecret['content_id'], $aById);
        $this->assertArrayNotHasKey($aMeOnly['content_id'], $aById);
        $this->assertArrayNotHasKey($aPremium['content_id'], $aById);

        // Site HTML browse matches: Public & Closed shown, Secret/Members/MeOnly/Premium absent.
        $sHtml = $this->browseSiteHtml('recent', ['per_page' => 50]);
        $this->assertStringContainsString('Test Public Group', $sHtml);
        $this->assertStringContainsString('Test Closed Group', $sHtml);
        $this->assertStringNotContainsString('Test Members Group', $sHtml);
        $this->assertStringNotContainsString('Test Secret Group', $sHtml);
        $this->assertStringNotContainsString('Test MeOnly Group', $sHtml);
        $this->assertStringNotContainsString('Test Premium Group', $sHtml);
    }

    public function testNonMemberLoggedInUserSeesAllowedAndExcludesSecretAndHigherMembership(): void
    {
        $iAdminProfileId = $this->bxSwitchToAdmin();
        $iAdminAccountId = (int)$this->bxAccount('admin')->id();
        $iBaseTs = time() + 20000;

        $aPublic = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'MemberCheck Public', BX_DOL_PG_ALL, $iBaseTs + 10);
        $aMembers = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'MemberCheck Members', BX_DOL_PG_MEMBERS, $iBaseTs + 20);
        $aClosed = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'MemberCheck Closed', BX_BASE_MOD_GROUPS_PG_CLOSED, $iBaseTs + 30);
        $aSecret = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'MemberCheck Secret', BX_BASE_MOD_GROUPS_PG_SECRET, $iBaseTs + 40);
        $aMeOnly = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'MemberCheck MeOnly', BX_DOL_PG_MEONLY, $iBaseTs + 50);
        $aOtherLevel = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'MemberCheck PremiumML', 'ml9', $iBaseTs + 60);
        $aOtherCustom = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'MemberCheck PremiumCustom', BX_DOL_PG_MEMBERSHIPS_SELECTED, $iBaseTs + 70);
        $this->addCustomMembershipPrivacy($iAdminProfileId, $aOtherCustom['content_id'], [9]);

        $this->bxSwitchToRegularUser();

        $oPrivacy = BxDolPrivacy::getObjectInstance('bx_groups_allow_view_to');
        $aMembersGroup = $oPrivacy->getGroupsBy(['type' => 'id', 'id' => BX_DOL_PG_MEMBERS]);
        $bMembersGroupActive = !empty($aMembersGroup) && (int)$aMembersGroup['active'] === 1;

        $aItems = $this->browseApi('recent', ['per_page' => 50]);
        $this->assertNoPrivatePlaceholders($aItems, 'logged-in non-member recent browse');

        $aById = $this->itemsById($aItems);

        $this->assertArrayHasKey($aPublic['content_id'], $aById);
        if ($bMembersGroupActive)
            $this->assertArrayHasKey($aMembers['content_id'], $aById);
        else
            $this->assertArrayNotHasKey($aMembers['content_id'], $aById);
        $this->assertArrayHasKey($aClosed['content_id'], $aById);
        $this->assertSame('MemberCheck Closed', $aById[$aClosed['content_id']]['title']);

        $this->assertArrayNotHasKey($aSecret['content_id'], $aById);
        $this->assertArrayNotHasKey($aMeOnly['content_id'], $aById);
        $this->assertArrayNotHasKey($aOtherLevel['content_id'], $aById);
        $this->assertArrayNotHasKey($aOtherCustom['content_id'], $aById);
    }

    public function testMemberAuthorInvitedAndAdminSeeSecretGroupNormally(): void
    {
        $iAdminProfileId = $this->bxSwitchToAdmin();
        $iAdminAccountId = (int)$this->bxAccount('admin')->id();
        $aUser = $this->bxSwitchToRegularUser();
        $iUserProfileId = $aUser['profile_id'];
        $iUserAccountId = $aUser['account_id'];
        $iBaseTs = time() + 30000;

        $aSecretFan = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'Secret Fan Group', BX_BASE_MOD_GROUPS_PG_SECRET, $iBaseTs + 10);
        $aSecretInvited = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'Secret Invited Group', BX_BASE_MOD_GROUPS_PG_SECRET, $iBaseTs + 20);
        $aSecretAuthored = $this->createGroup($iUserProfileId, $iUserAccountId, 'Secret Authored Group', BX_BASE_MOD_GROUPS_PG_SECRET, $iBaseTs + 30);
        $aSecretOther = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'Secret Unrelated Group', BX_BASE_MOD_GROUPS_PG_SECRET, $iBaseTs + 40);

        $this->addFan($iUserProfileId, $aSecretFan['profile_id'], 1);
        $this->addInvite($aSecretInvited['profile_id'], $iAdminProfileId, $iUserProfileId);

        // Regular user sees the secret groups they belong to, were invited to, or authored — not unrelated ones.
        $this->bxSwitchToRegularUser();
        $aUserItems = $this->browseApi('recent', ['per_page' => 50]);
        $this->assertNoPrivatePlaceholders($aUserItems, 'secret group member browse');
        $aUserById = $this->itemsById($aUserItems);

        $this->assertArrayHasKey($aSecretFan['content_id'], $aUserById);
        $this->assertSame('Secret Fan Group', $aUserById[$aSecretFan['content_id']]['title']);
        $this->assertArrayHasKey($aSecretInvited['content_id'], $aUserById);
        $this->assertSame('Secret Invited Group', $aUserById[$aSecretInvited['content_id']]['title']);
        $this->assertArrayHasKey($aSecretAuthored['content_id'], $aUserById);
        $this->assertSame('Secret Authored Group', $aUserById[$aSecretAuthored['content_id']]['title']);
        $this->assertArrayNotHasKey($aSecretOther['content_id'], $aUserById);

        // Admin / moderator sees all active secret groups normally.
        $this->bxSwitchToAdmin();
        $aAdminItems = $this->browseApi('recent', ['per_page' => 50]);
        $this->assertNoPrivatePlaceholders($aAdminItems, 'admin recent browse');
        $aAdminById = $this->itemsById($aAdminItems);

        $this->assertArrayHasKey($aSecretFan['content_id'], $aAdminById);
        $this->assertArrayHasKey($aSecretInvited['content_id'], $aAdminById);
        $this->assertArrayHasKey($aSecretAuthored['content_id'], $aAdminById);
        $this->assertArrayHasKey($aSecretOther['content_id'], $aAdminById);
    }

    public function testMembershipLevelPrivacyAllowsMatchingMemberAndExcludesOthers(): void
    {
        $iAdminProfileId = $this->bxSwitchToAdmin();
        $iAdminAccountId = (int)$this->bxAccount('admin')->id();
        $aUser = $this->bxSwitchToRegularUser();
        $iUserProfileId = $aUser['profile_id'];
        $iUserLevelId = (int)(BxDolAcl::getInstance()->getMemberMembershipInfo($iUserProfileId)['id'] ?? 0);
        $this->assertGreaterThan(1, $iUserLevelId);

        $iOtherLevelId = ($iUserLevelId === 9) ? 3 : 9;
        $iBaseTs = time() + 40000;

        $aMatchingSingle = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'ML Matching Single', 'ml' . $iUserLevelId, $iBaseTs + 10);
        $aMatchingCustom = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'ML Matching Custom', BX_DOL_PG_MEMBERSHIPS_SELECTED, $iBaseTs + 20);
        $this->addCustomMembershipPrivacy($iAdminProfileId, $aMatchingCustom['content_id'], [$iUserLevelId]);

        $aOtherSingle = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'ML Other Single', 'ml' . $iOtherLevelId, $iBaseTs + 30);
        $aOtherCustom = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'ML Other Custom', BX_DOL_PG_MEMBERSHIPS_SELECTED, $iBaseTs + 40);
        $this->addCustomMembershipPrivacy($iAdminProfileId, $aOtherCustom['content_id'], [$iOtherLevelId]);

        // Logged-in user with matching membership sees matching groups, not other-level ones.
        $this->bxSwitchToRegularUser();
        $aUserById = $this->itemsById($this->browseApi('recent', ['per_page' => 50]));
        $this->assertArrayHasKey($aMatchingSingle['content_id'], $aUserById);
        $this->assertSame('ML Matching Single', $aUserById[$aMatchingSingle['content_id']]['title']);
        $this->assertArrayHasKey($aMatchingCustom['content_id'], $aUserById);
        $this->assertSame('ML Matching Custom', $aUserById[$aMatchingCustom['content_id']]['title']);
        $this->assertArrayNotHasKey($aOtherSingle['content_id'], $aUserById);
        $this->assertArrayNotHasKey($aOtherCustom['content_id'], $aUserById);

        // Guest sees none of the membership-gated groups.
        $this->bxSwitchToGuest();
        $aGuestById = $this->itemsById($this->browseApi('recent', ['per_page' => 50]));
        $this->assertArrayNotHasKey($aMatchingSingle['content_id'], $aGuestById);
        $this->assertArrayNotHasKey($aMatchingCustom['content_id'], $aGuestById);
        $this->assertArrayNotHasKey($aOtherSingle['content_id'], $aGuestById);
        $this->assertArrayNotHasKey($aOtherCustom['content_id'], $aGuestById);
    }

    /**
     * The apps get the invitation the site shows in its popup with the group's page (NEO has no popup of its own):
     * the invited member gets `invitation` with the requests that accept or decline it, anyone else gets none.
     */
    public function testInvitedMemberGetsInvitationWithGroupPageApi(): void
    {
        $iAdminProfileId = $this->bxSwitchToAdmin();
        $iAdminAccountId = (int)$this->bxAccount('admin')->id();
        $aUser = $this->bxSwitchToRegularUser();
        $iUserProfileId = $aUser['profile_id'];

        $aGroup = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'Invitation Popup Group', BX_DOL_PG_ALL, time());
        $this->addInvite($aGroup['profile_id'], $iAdminProfileId, $iUserProfileId);

        $this->bxSwitchToRegularUser();
        $aInvitation = $this->groupInvitationApi($aGroup['content_id']);
        $sCallback = '/api.php?r=bx_groups/process_invite/&params[]=test_inv_' . $aGroup['profile_id'] . '_' . $iUserProfileId . '&params[]=' . $aGroup['profile_id'] . '&params[]=';
        $this->assertSame($sCallback . '1', $aInvitation['callback_accept'] ?? null);
        $this->assertSame($sCallback . '0', $aInvitation['callback_decline'] ?? null);
        foreach (['title', 'text', 'accept', 'decline'] as $sKey)
            $this->assertNotSame('', (string)($aInvitation[$sKey] ?? ''), $sKey);

        // Its author was not invited, and a guest has nothing to answer.
        $this->bxSwitchToAdmin();
        $this->assertSame([], $this->groupInvitationApi($aGroup['content_id']));
        $this->bxSwitchToGuest();
        $this->assertSame([], $this->groupInvitationApi($aGroup['content_id']));
    }

    protected function groupInvitationApi(int $iContentId): array
    {
        $_GET['id'] = $_REQUEST['id'] = $iContentId;
        try {
            $oPage = BxDolPage::getObjectInstance('bx_groups_view_profile');
            $this->assertInstanceOf(BxBaseModGroupsPageEntry::class, $oPage);

            $oMethod = new ReflectionMethod($oPage, '_getInvitationAPI');
            $oMethod->setAccessible(true);

            return $oMethod->invoke($oPage);
        } finally {
            unset($_GET['id'], $_REQUEST['id']);
        }
    }

    public function testJoinedEntriesExcludesSecretGroupsFromNonMembers(): void
    {
        $iAdminProfileId = $this->bxSwitchToAdmin();
        $iAdminAccountId = (int)$this->bxAccount('admin')->id();
        $aUser = $this->bxSwitchToRegularUser();
        $iUserProfileId = $aUser['profile_id'];
        $iBaseTs = time() + 50000;

        $aPublic = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'Joined Public Group', BX_DOL_PG_ALL, $iBaseTs + 10);
        $aSecret = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'Joined Secret Group', BX_BASE_MOD_GROUPS_PG_SECRET, $iBaseTs + 20);

        $this->addFan($iAdminProfileId, $aPublic['profile_id'], 1);
        $this->addFan($iAdminProfileId, $aSecret['profile_id'], 1);

        // Guest viewing admin's joined groups does NOT see admin's secret group.
        $this->bxSwitchToGuest();
        $aGuestItems = $this->browseApi('joined_entries', ['joined_profile' => $iAdminProfileId, 'per_page' => 50]);
        $this->assertNoPrivatePlaceholders($aGuestItems, 'guest joined_entries');
        $aGuestById = $this->itemsById($aGuestItems);
        $this->assertArrayHasKey($aPublic['content_id'], $aGuestById);
        $this->assertArrayNotHasKey($aSecret['content_id'], $aGuestById);

        // Non-member logged-in user does NOT see admin's secret group.
        $this->bxSwitchToRegularUser();
        $aNonMemberItems = $this->browseApi('joined_entries', ['joined_profile' => $iAdminProfileId, 'per_page' => 50]);
        $this->assertNoPrivatePlaceholders($aNonMemberItems, 'non-member joined_entries');
        $aNonMemberById = $this->itemsById($aNonMemberItems);
        $this->assertArrayHasKey($aPublic['content_id'], $aNonMemberById);
        $this->assertArrayNotHasKey($aSecret['content_id'], $aNonMemberById);

        // Once the user also joins the secret group, it appears normally.
        $this->addFan($iUserProfileId, $aSecret['profile_id'], 1);
        $this->bxClearCaches();
        $aMemberItems = $this->browseApi('joined_entries', ['joined_profile' => $iAdminProfileId, 'per_page' => 50]);
        $this->assertNoPrivatePlaceholders($aMemberItems, 'member joined_entries');
        $aMemberById = $this->itemsById($aMemberItems);
        $this->assertArrayHasKey($aSecret['content_id'], $aMemberById);
        $this->assertSame('Joined Secret Group', $aMemberById[$aSecret['content_id']]['title']);
    }

    public function testPaginationRemainsAccurateWhenUnauthorizedGroupsAreInterleaved(): void
    {
        $iAdminProfileId = $this->bxSwitchToAdmin();
        $iAdminAccountId = (int)$this->bxAccount('admin')->id();
        $iBaseTs = time() + 60000;

        $aPubOlder = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'Page Public Older', BX_DOL_PG_ALL, $iBaseTs + 10);
        $this->createGroup($iAdminProfileId, $iAdminAccountId, 'Page Secret 1', BX_BASE_MOD_GROUPS_PG_SECRET, $iBaseTs + 20);
        $this->createGroup($iAdminProfileId, $iAdminAccountId, 'Page Secret 2', BX_BASE_MOD_GROUPS_PG_SECRET, $iBaseTs + 30);
        $this->createGroup($iAdminProfileId, $iAdminAccountId, 'Page Secret 3', BX_BASE_MOD_GROUPS_PG_SECRET, $iBaseTs + 40);
        $aPubNewer = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'Page Public Newer', BX_DOL_PG_ALL, $iBaseTs + 50);

        $this->bxSwitchToGuest();

        $aPage1 = $this->browseApi('recent', ['per_page' => 2, 'start' => 0]);
        $this->assertCount(2, $aPage1, 'SQL filtering must return a full page of 2 visible groups.');
        $this->assertNoPrivatePlaceholders($aPage1, 'paginated guest recent browse');
        $this->assertSame($aPubNewer['content_id'], (int)$aPage1[0]['id']);
        $this->assertSame($aPubOlder['content_id'], (int)$aPage1[1]['id']);
    }

    public function testRevokedViewEntryAclExcludesGroupsAndBlocksPartialVisibility(): void
    {
        $iAdminProfileId = $this->bxSwitchToAdmin();
        $iAdminAccountId = (int)$this->bxAccount('admin')->id();
        $iBaseTs = time() + 70000;

        $this->createGroup($iAdminProfileId, $iAdminAccountId, 'AclTest Public', BX_DOL_PG_ALL, $iBaseTs + 10);
        $aClosed = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'AclTest Closed', BX_BASE_MOD_GROUPS_PG_CLOSED, $iBaseTs + 20);

        $oDb = BxDolDb::getInstance();
        $iActionId = (int)$oDb->getOne("SELECT `ID` FROM `sys_acl_actions` WHERE `Module` = 'bx_groups' AND `Name` = 'view entry'");
        $this->assertGreaterThan(0, $iActionId);

        $bHadGrant = (bool)$oDb->getOne(
            "SELECT 1 FROM `sys_acl_matrix` WHERE `IDLevel` = :level AND `IDAction` = :action",
            ['level' => MEMBERSHIP_ID_NON_MEMBER, 'action' => $iActionId]
        );
        if ($bHadGrant) {
            $this->_aRestoredAcl[] = ['IDLevel' => MEMBERSHIP_ID_NON_MEMBER, 'IDAction' => $iActionId];
            $oDb->query(
                "DELETE FROM `sys_acl_matrix` WHERE `IDLevel` = :level AND `IDAction` = :action",
                ['level' => MEMBERSHIP_ID_NON_MEMBER, 'action' => $iActionId]
            );
        }

        $this->bxSwitchToGuest();

        // Guest without 'view entry' ACL sees no groups in browse (no "? Private content" cards).
        $aItems = $this->browseApi('recent', ['per_page' => 50]);
        $this->assertSame([], $aItems);

        // Partial visibility in decodeDataAPI must never bypass missing 'view entry' ACL.
        $aClosedRow = $this->_oGroups->_oDb->getContentInfoById($aClosed['content_id']);
        $aDecoded = $this->_oGroups->decodeDataAPI($aClosedRow, ['extended' => true]);
        $this->assertSame('sys_private', $aDecoded['module']);
    }

    public function testPartiallyVisibleClosedGroupDoesNotLeakExtendedTextInDecodeDataApi(): void
    {
        $iAdminProfileId = $this->bxSwitchToAdmin();
        $iAdminAccountId = (int)$this->bxAccount('admin')->id();
        $iBaseTs = time() + 80000;

        $aClosed = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'Closed NoLeak Group', BX_BASE_MOD_GROUPS_PG_CLOSED, $iBaseTs + 10);

        $this->bxSwitchToGuest();
        $aRow = $this->_oGroups->_oDb->getContentInfoById($aClosed['content_id']);
        $aDecoded = $this->_oGroups->decodeDataAPI($aRow, ['extended' => true]);

        $this->assertSame('bx_groups', $aDecoded['module']);
        $this->assertSame('Closed NoLeak Group', $aDecoded['title']);
        $this->assertArrayNotHasKey('text', $aDecoded);
    }

    public function testFriendsOnlyPersonIsPartiallyVisibleWithoutPrivateFields(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons'))
            $this->markTestSkipped('bx_persons module is not installed.');

        $oPersons = BxDolModule::getInstance('bx_persons');
        $oDb = BxDolDb::getInstance();
        $iAdminAccountId = (int)$this->bxAccount('admin')->id();
        $iNow = time();

        $oDb->query(
            "INSERT INTO `bx_persons_data` SET " . $oDb->arrayToSQL([
                'author' => 0,
                'added' => $iNow,
                'changed' => $iNow,
                'fullname' => 'FriendsOnly Test Person',
                'description' => 'Private bio text',
                'allow_view_to' => BX_DOL_PG_FRIENDS,
            ])
        );
        $iPersonId = (int)$oDb->lastId();
        $this->_aCreatedPersonIds[] = $iPersonId;

        $oDb->query(
            "INSERT INTO `sys_profiles` SET " . $oDb->arrayToSQL([
                'account_id' => $iAdminAccountId,
                'type' => 'bx_persons',
                'content_id' => $iPersonId,
                'status' => 'active',
            ])
        );
        $iProfileId = (int)$oDb->lastId();
        $this->_aCreatedProfileIds[] = $iProfileId;
        $oDb->query("UPDATE `bx_persons_data` SET `author` = :pid WHERE `id` = :id", ['pid' => $iProfileId, 'id' => $iPersonId]);

        $this->bxSwitchToGuest();
        $aRow = $oPersons->_oDb->getContentInfoById($iPersonId);
        $aDecoded = $oPersons->decodeDataAPI($aRow, ['extended' => true]);

        $this->assertSame('bx_persons', $aDecoded['module']);
        $this->assertSame('FriendsOnly Test Person', $aDecoded['title']);
        $this->assertArrayNotHasKey('text', $aDecoded);

        // Switching to Me-only must still produce sys_private for non-owners.
        $oDb->query("UPDATE `bx_persons_data` SET `allow_view_to` = :pg WHERE `id` = :id", ['pg' => BX_DOL_PG_MEONLY, 'id' => $iPersonId]);
        $this->bxClearCaches();
        $aPrivateRow = $oPersons->_oDb->getContentInfoById($iPersonId, true);
        $aPrivateDecoded = $oPersons->decodeDataAPI($aPrivateRow, ['extended' => true]);
        $this->assertSame('sys_private', $aPrivateDecoded['module']);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testMessengerRoleFollowsCurrentGroupMembership(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_messenger'))
            $this->markTestSkipped('Messenger is not installed.');

        $iOwner = $this->bxSwitchToAdmin();
        $aGroup = $this->createGroup($iOwner, (int)$this->bxAccount('admin')->id(), 'Chat roles', BX_DOL_PG_ALL, time());
        $iContext = $aGroup['profile_id'];
        $sUrl = 'i=view-group-profile&id=' . $aGroup['content_id'];
        $oDb = BxDolModule::getInstance('bx_messenger')->_oDb;
        $aLots = [];
        $iGroup = 0;
        try {
            $aEntry = $this->_oGroups->_oDb->getContentInfoById($aGroup['content_id']);
            $oForm = BxDolForm::getObjectInstance('bx_group', 'bx_group_edit', false);
            $oForm->initChecker($aEntry);
            $this->assertSame('any', $oForm->aInputs['messenger_role']['value']);
            $this->assertArrayHasKey('r2', $oForm->aInputs['messenger_role']['values']);

            $_POST['messenger_role'] = 'r2';
            $this->assertNotFalse($oForm->update($aGroup['content_id'], [
                'group_name' => $aEntry['group_name'],
                'group_desc' => $aEntry['group_desc'],
                'allow_view_to' => BX_DOL_PG_ALL,
                'author' => $iOwner,
            ]));
            unset($_POST['messenger_role']);
            $this->assertSame(2, (int)$oDb->getChatRole($iContext));
            $oDb->setChatRole($iContext, 'bx_groups', null);

            $iMember = $this->bxSwitchToRegularUser(true)['profile_id'];
            $this->addFan($iMember, $iContext);
            $oForm = BxDolForm::getObjectInstance('bx_group', 'bx_group_edit', false);
            $oForm->initChecker($aEntry);
            $this->assertArrayNotHasKey('messenger_role', $oForm->aInputs);

            $aParts = [$iOwner, $iMember];
            $aLots[] = $iLot = $oDb->createNewLot($iMember, ['type' => BX_IM_TYPE_PUBLIC, 'url' => $sUrl], $aParts);
            $_GET['id'] = $_REQUEST['id'] = $aGroup['content_id'];
            $this->assertTrue((bool)$oDb->registerGroup($sUrl, $iLot));
            $iGroup = (int)$oDb->getGroupIdByLotId($iLot);
            $this->assertSame($iContext, (int)$oDb->getGroupById($iGroup)['profile_id']);
            $aLots[] = $iShortcut = $oDb->createNewLot($iMember, ['url' => $sUrl], $aParts);
            $aLots[] = $iDirect = $oDb->createNewLot($iMember, ['type' => BX_IM_TYPE_PRIVATE], $aParts);
            $iJot = (int)$oDb->addJot($iLot, 'classroommessage', $iOwner);
            $aLots[] = $iThread = $oDb->createNewLot($iMember, ['thread' => $iJot], $aParts);
            $this->assertTrue($oDb->isParticipant($iLot, $iMember));
            $this->assertContains($iJot, array_keys($oDb->searchMessage('classroommessage', $iMember)));
            $this->assertArrayHasKey($iLot, $oDb->getLotsWithUnreadMessages($iMember));

            $oDb->setChatRole($iContext, 'bx_groups', 2);
            $this->assertTrue($oDb->canAccessChat($iLot, $iOwner));
            $this->assertFalse($oDb->canAccessChat($iLot, 0));
            $this->assertFalse($oDb->canAccessChat($iShortcut, $iMember));
            $this->assertFalse($oDb->isAuthor($iLot, $iMember));
            $this->assertEmpty($oDb->getNewJots($iMember, $iLot));
            $this->assertFalse($oDb->canUseChatGroup($iGroup, $iMember));
            $this->assertFalse($oDb->isParticipant($iLot, $iMember));
            $this->assertFalse($oDb->canAccessChat($iThread, $iMember));
            $this->assertSame([$iOwner], $oDb->filterChatRecipients($iLot, $aParts));
            $this->assertEmpty($oDb->getJotById($iJot));
            $this->assertFalse($oDb->getLotByJotId($iJot));
            $this->assertEmpty($oDb->getLotByIdOrUrl(0, $sUrl));
            $this->assertEmpty($oDb->getMyLotsByGroups($iMember));
            $this->assertEmpty($oDb->getLotByParentId($iJot));
            $this->assertEmpty($oDb->getJotFiles($iJot));
            $this->assertNotEmpty($oDb->getLotsByParticipantsList($aParts, BX_IM_TYPE_PRIVATE));
            $this->assertFalse($oDb->saveMessage(['group_id' => $iGroup, 'member_id' => $iMember, 'type' => BX_IM_TYPE_PUBLIC]));
            $this->assertEmpty($oDb->getLotInfoById($iLot));
            $_GET['lot_id'] = $iLot;
            ob_start();
            BxDolModule::getInstance('bx_messenger')->actionLoadTalk();
            $aDenied = json_decode(ob_get_clean(), true, 512, JSON_THROW_ON_ERROR);
            unset($_GET['lot_id']);
            $this->assertSame(1, $aDenied['code']);
            $this->assertSame(_t('_bx_messenger_not_participant'), trim(strip_tags($aDenied['html'])));
            $this->assertStringNotContainsString('classroommessage', $aDenied['html']);
            $this->assertEmpty($oDb->getJotsByLotId(['lot' => $iLot]));
            $this->assertEmpty($oDb->getJotsByLotIdApi(['lot' => $iLot]));
            $this->assertFalse($oDb->addJot($iLot, 'denied', $iMember));
            $this->assertFalse($oDb->saveMessage(['lot' => $iLot, 'member_id' => $iMember, 'type' => BX_IM_TYPE_PUBLIC]));
            $this->assertEmpty($oDb->searchMessage('classroommessage', $iMember));
            $this->assertArrayNotHasKey($iLot, $oDb->getLotsWithUnreadMessages($iMember));
            $this->assertArrayNotHasKey($iLot, $oDb->getTalksByGroupId($iGroup));
            $this->assertNotContains((int)$iLot, array_map('intval', array_column($oDb->getMyLots($iMember), 'id')));
            $this->assertTrue($oDb->isParticipant($iDirect, $iMember));
            $this->assertGreaterThan(0, $oDb->addJot($iDirect, 'private', $iMember));

            $this->_oGroups->_oDb->setRole($iContext, $iMember, 2);
            $this->assertTrue($oDb->isParticipant($iLot, $iMember));
            $this->assertTrue($oDb->canAccessChat($iThread, $iMember));
            $this->assertNotEmpty($oDb->getJotById($iJot));
            $this->assertNotEmpty($oDb->getMyLotsByGroups($iMember));
            $this->assertNotEmpty($oDb->getLotByParentId($iJot));
            $this->assertSame($aParts, $oDb->filterChatRecipients($iLot, $aParts));
            $this->_oGroups->_oDb->updateRoles(['expired' => time() - 1], ['group_profile_id' => $iContext, 'fan_id' => $iMember]);
            $this->assertFalse($oDb->isParticipant($iLot, $iMember));
            $oDb->setChatRole($iContext, 'bx_groups', 0);
            $this->assertTrue($oDb->isParticipant($iLot, $iMember));
            $this->_oGroups->_oDb->unsetRole($iContext, $iMember);
            $this->assertTrue($oDb->isParticipant($iLot, $iMember));
            $oDb->query("UPDATE `bx_groups_fans` SET `mutual` = 0 WHERE `content` = :id", ['id' => $iContext]);
            $this->assertFalse($oDb->isParticipant($iLot, $iMember));
            $oDb->setChatRole($iContext, 'bx_groups', null);
            $this->assertTrue($oDb->isParticipant($iLot, $iMember));
        } finally {
            $oDb->setChatRole($iContext, 'bx_groups', null);
            $this->_oGroups->_oDb->deleteAdminsByGroupId($iContext);
            foreach (array_reverse($aLots) as $iId)
                $oDb->deleteLot($iId);
            if ($iGroup) {
                $oDb->query("DELETE FROM `bx_messenger_groups_lots` WHERE `group_id` = :id", ['id' => $iGroup]);
                $oDb->query("DELETE FROM `bx_messenger_groups` WHERE `id` = :id", ['id' => $iGroup]);
            }
        }
    }
}
