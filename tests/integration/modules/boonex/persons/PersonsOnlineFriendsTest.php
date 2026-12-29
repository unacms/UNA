<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class PersonsOnlineFriendsTest extends BxDolIntegrationTestCase
{
    private const MACRO = 'bx_persons:browse_online_friends';

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons'))
            $this->markTestSkipped('Persons is not installed.');

        BxDolService::cleanMemoryCache();
    }

    protected function tearDown(): void
    {
        BxDolService::cleanMemoryCache();
        BxDolDb::getInstance()->cleanMemoryAll();
        parent::tearDown();
    }

    public function testMacroIsViewerOnly(): void
    {
        $this->bxBecomeGuest();
        $this->assertTrue(BxDolService::isMacroService('bx_persons', 'browse_online_friends'));
        $this->assertSame('', BxDolService::callMacro(self::MACRO));
        $this->assertSame(_t('_sys_macros_too_many_args'), BxDolService::callMacro(self::MACRO . '[1]'));
        $oPeople = BxDolModule::getInstance('bx_persons');
        $this->assertTrue($oPeople->getObjectBrowse('online_friends', ['profile' => 1])->isError);
    }

    public function testOnlyConfirmedFriendsWithCurrentSessionsAreListed(): void
    {
        $this->bxLoginAsAdmin();
        $iViewer = bx_get_logged_profile_id();
        $oDb = BxDolDb::getInstance();
        $oPeople = BxDolModule::getInstance('bx_persons');
        $sFriends = getParam('bx_persons_friends');
        $sName = 'Friend' . bin2hex(random_bytes(5));
        $aAccount = (new BxTemplAccountForms())->createAccount([
            'name' => $sName,
            'email' => $sName . '@example.test',
            'password' => bin2hex(random_bytes(12)) . 'Aa1!',
        ], BX_PROFILE_ACTION_EXTERNAL, false);
        $this->assertArrayHasKey('account_id', $aAccount);
        $iAccount = (int)$aAccount['account_id'];
        $oAccount = BxDolAccount::getInstance($iAccount, true);
        $iFriend = 0;
        try {
            setParam('bx_persons_friends', 'on');
            foreach ($oAccount->getProfiles(false) as $iId => $aProfile)
                if ($aProfile['type'] === 'bx_persons')
                    $iFriend = (int)$iId;
            if (!$iFriend) {
                $a = bx_srv('bx_persons', 'entity_add_forcedly', [(int)$aAccount['profile_id'], ['fullname' => $sName, 'allow_view_to' => BX_DOL_PG_ALL]]);
                $iFriend = (int)($a['content']['profile_id'] ?? 0);
            }
            $this->assertGreaterThan(0, $iFriend);
            $oAccount->updateEmailConfirmed(true);
            foreach (array_unique([(int)$aAccount['profile_id'], $iFriend]) as $iId) {
                $oProfile = BxDolProfile::getInstance($iId);
                if ($oProfile->getStatus() !== BX_PROFILE_STATUS_ACTIVE)
                    $oProfile->activate(BX_PROFILE_ACTION_AUTO, $iId, false);
            }
            $oAccount->updateProfileContext($iFriend);
            $aPair = ['viewer' => $iViewer, 'friend' => $iFriend];
            $aSession = ['account' => $iAccount, 'now' => time()];
            for ($i = 0; $i < 2; ++$i)
                $oDb->query("INSERT INTO `sys_sessions` (`id`, `user_id`, `date`) VALUES (:id, :account, :now)", ['id' => bin2hex(random_bytes(16))] + $aSession);

            $fnCount = static function() use ($oPeople, $iFriend, $iAccount) {
                BxDolDb::getInstance()->cleanMemoryAll();
                $oBrowse = $oPeople->getObjectBrowse('online_friends', ['profile' => $iFriend, 'mutual' => false]);
                return count(array_filter($oBrowse->getSearchData(), static fn($a) => (int)$a['account_id'] === $iAccount));
            };
            $this->assertSame(0, $fnCount());
            $oDb->query("INSERT INTO `sys_profiles_conn_friends` (`initiator`, `content`, `mutual`, `added`) VALUES (:viewer, :friend, 0, UNIX_TIMESTAMP())", $aPair);
            $this->assertSame(0, $fnCount());
            $oDb->query("UPDATE `sys_profiles_conn_friends` SET `mutual` = 1 WHERE `initiator` = :viewer AND `content` = :friend", $aPair);
            $this->assertSame(1, $fnCount(), 'Two sessions should produce one confirmed friend.');
            $this->assertStringContainsString($sName, BxDolService::callMacro(self::MACRO));
            $oAccount->updateProfileContext((int)$aAccount['profile_id']);
            $this->assertSame(0, $fnCount(), 'The session now belongs to a different profile.');
            $oAccount->updateProfileContext($iFriend);
            $this->assertSame(1, $fnCount());
            $oDb->query("UPDATE `sys_sessions` SET `date` = 1 WHERE `user_id` = :id", ['id' => $iAccount]);
            $this->assertSame(0, $fnCount());
            setParam('bx_persons_friends', '');
            $this->assertTrue($oPeople->getObjectBrowse('online_friends')->isError);
            $this->assertSame('', $oPeople->serviceBrowseOnlineFriends());
        } finally {
            setParam('bx_persons_friends', $sFriends);
            $oDb->query("DELETE FROM `sys_sessions` WHERE `user_id` = :id", ['id' => $iAccount]);
            if ($iFriend)
                $oDb->query("DELETE FROM `sys_profiles_conn_friends` WHERE `initiator` = :viewer AND `content` = :friend", ['viewer' => $iViewer, 'friend' => $iFriend]);
            $oAccount->delete(true);
        }
    }
}
