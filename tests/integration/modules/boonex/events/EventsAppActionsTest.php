<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class EventsAppActionsTest extends BxDolIntegrationTestCase
{
    public function testEventCoverShowsAttendanceAndFollowingAsSeparateToggles(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_events'))
            $this->markTestSkipped('Events module is not installed.');

        $aItems = BxDolDb::getInstance()->getAllWithKey(
            "SELECT `name`, `active_api` FROM `sys_menu_items`
             WHERE `set_name` = 'bx_events_view_actions_all' AND `module` = 'bx_events'",
            'name'
        );
        foreach (['profile-fans', 'profile-subscriptions'] as $sName)
            $this->assertSame(1, (int)$aItems[$sName]['active_api'], $sName);

        foreach (['profile-fan-add', 'profile-fan-remove', 'profile-subscribe-add', 'profile-subscribe-remove'] as $sName)
            $this->assertSame(0, (int)$aItems[$sName]['active_api'], $sName);
    }
}
