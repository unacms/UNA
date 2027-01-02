<?php

class OrganizationMenuNamesTest extends BxDolIntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_organizations')) {
            $this->markTestSkipped('Organizations is not enabled.');
        }
    }

    public function testStudioResolvesEachSharedItemToItsOwnModule(): void
    {
        $bPersons = BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons');
        $aItems = [
            'sys_account_notifications' => ['notifications-', ['friend-requests', 'relation-requests']],
            'sys_profile_stats' => ['profile-stats-', ['friend-requests', 'subscriptions', 'subscribed-me', 'relations', 'related-me']],
        ];
        foreach ($aItems as $sSet => [$sPrefix, $aNames]) {
            foreach ($aNames as $sName) {
                $aOrg = BxDolMenuQuery::getMenuItemByName($sSet, $sPrefix . 'org-' . $sName);
                $this->assertSame('bx_organizations', $aOrg['module'] ?? null, $sName);
                if ($bPersons) {
                    $aPerson = BxDolMenuQuery::getMenuItemByName($sSet, $sPrefix . $sName);
                    $this->assertSame('bx_persons', $aPerson['module'] ?? null, $sName);
                    $this->assertNotSame($aOrg['id'], $aPerson['id']);
                }
            }
        }
    }

    public function testLiveFriendRequestCountTargetsTheOrganizationItem(): void
    {
        $aSystems = (new BxDolLiveUpdatesQuery())->getSystems();
        $aCall = unserialize($aSystems['bx_organizations_friend_requests']['service_call'], ['allowed_classes' => false]);
        $this->assertSame('bx_organizations', $aCall['params'][0]);
        $this->assertSame('sys_account_notifications', $aCall['params'][3]['menu_object']);
        $this->assertSame('notifications-org-friend-requests', $aCall['params'][3]['menu_item']);
    }
}
