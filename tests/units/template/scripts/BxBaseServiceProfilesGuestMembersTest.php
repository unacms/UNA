<?php

class BxBaseServiceProfilesGuestMembersTest extends BxDolTestCase
{
    public function testOnlyTheFirstBoundedGuestMemberListCanBeEmbedded(): void
    {
        $oProfiles = new BxTemplServiceProfiles();
        $oMethod = new ReflectionMethod($oProfiles, '_canEmbedGuestMembers');
        $aFirst = ['perPage' => 10, 'start' => 0];

        $this->assertTrue($oMethod->invoke($oProfiles, 'members', $aFirst, true));
        $this->assertFalse($oMethod->invoke($oProfiles, 'members', $aFirst, false));
        $this->assertFalse($oMethod->invoke($oProfiles, 'friends', $aFirst, true));
        foreach ([['forceStart' => 10], ['start' => 10], ['perPage' => 0], ['perPage' => 51]] as $aOther) {
            $this->assertFalse($oMethod->invoke($oProfiles, 'members', $aOther + $aFirst, true));
        }
        $this->assertFalse($oMethod->invoke($oProfiles, 'members', [], true));
    }
}
