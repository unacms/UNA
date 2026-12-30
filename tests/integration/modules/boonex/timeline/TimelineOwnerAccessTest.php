<?php

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

class BxTestTimelineOwnerOverride extends BxDolAlertsResponse
{
    public static array $aDefaults = [];

    public function response($oAlert)
    {
        self::$aDefaults[$oAlert->sAction] = $oAlert->aExtras['result'];
        $oAlert->aExtras['result'] = !$oAlert->aExtras['result'];
    }
}

#[Group('integration')]
class TimelineOwnerAccessTest extends BxDolIntegrationTestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testOwnerRulesRunBeforeCustomHooksWithoutProfileListeners(): void
    {
        $oModules = BxDolModuleQuery::getInstance();
        if (!$oModules->isEnabledByName('bx_timeline') || !$oModules->isEnabledByName('bx_persons'))
            $this->markTestSkipped('Timeline and Persons must be enabled.');

        $this->bxBecomeGuest();
        $aProfiles = $this->bxAccount()->getProfiles(false);
        $iOwner = array_search('bx_persons', array_map(fn($a) => $a['type'], $aProfiles), true);
        $this->assertNotFalse($iOwner);
        $oOwner = BxDolProfile::getInstance($iOwner);
        $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $oOwner->checkAllowedProfileView());
        $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, bx_srv($oOwner->getModule(), 'check_allowed_with_content', ['Post', $oOwner->getContentId()]));

        $oModule = BxDolModule::getInstance('bx_timeline');
        $oApply = new ReflectionMethod($oModule, '_applyOwnerPermission');
        foreach (['Post', 'Edit'] as $sAction) {
            $aCheck = [CHECK_ACTION_RESULT => CHECK_ACTION_RESULT_ALLOWED];
            $oApply->invokeArgs($oModule, [$oOwner, $sAction, &$aCheck]);
            $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $aCheck[CHECK_ACTION_RESULT]);
            $this->assertSame(bx_srv($oOwner->getModule(), 'check_allowed_with_content', [$sAction, $oOwner->getContentId()]), $aCheck[CHECK_ACTION_MESSAGE]);
        }

        $aCheck = [CHECK_ACTION_RESULT => CHECK_ACTION_RESULT_ALLOWED];
        $oApply->invokeArgs($oModule, [$oOwner, 'repost', &$aCheck]);
        $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $aCheck[CHECK_ACTION_RESULT]);
        $aDenied = [CHECK_ACTION_RESULT => CHECK_ACTION_RESULT_NOT_ALLOWED, CHECK_ACTION_MESSAGE => 'denied'];
        $aCheck = $aDenied;
        $oApply->invokeArgs($oModule, [$oOwner, 'repost', &$aCheck]);
        $this->assertSame($aDenied, $aCheck);

        $oTimeline = $this->getMockBuilder(get_class($oModule))
            ->setConstructorArgs([$oModules->getModuleByName('bx_timeline')])
            ->onlyMethods(['getVoteObject', 'getScoreObject', 'getReportObject'])->getMock();
        $oAllowed = new class {
            public function isAllowedVote($bPerform) { return true; }
            public function isAllowedReport($bPerform) { return true; }
        };
        foreach (['getVoteObject', 'getScoreObject', 'getReportObject'] as $sGetter)
            $oTimeline->expects($this->exactly(2))->method($sGetter)->willReturn($oAllowed);

        $aData = ['system' => 'example', 'object_id' => 1];
        $aEvent = ['owner_id' => $iOwner, 'votes' => $aData, 'scores' => $aData, 'reports' => $aData];

        // Remove all listeners in this process to test the default separately from extensions.
        new BxDolAlerts('system', 'phpunit_init', 0, 0);
        $oProperty = new ReflectionProperty(BxDolAlerts::class, '_aCacheData');
        $aCache = $oProperty->getValue();
        $aDefaults = ['timeline_vote' => false, 'timeline_score' => false, 'timeline_report' => true];
        foreach ($aDefaults as $sAction => $bAllowed)
            unset($aCache['alerts'][$oOwner->getModule()][$sAction]);
        $oProperty->setValue(null, $aCache);
        $this->assertFalse($oTimeline->isAllowedVote($aEvent));
        $this->assertFalse($oTimeline->isAllowedScore($aEvent));
        $this->assertTrue($oTimeline->isAllowedReport($aEvent));

        $sHandler = 'phpunit_timeline_owner';
        $aCache['handlers'][$sHandler] = [
            'name' => $sHandler,
            'class' => BxTestTimelineOwnerOverride::class,
            'file' => 'tests/integration/modules/boonex/timeline/TimelineOwnerAccessTest.php',
            'service_call' => '',
            'active' => 1,
        ];
        foreach ($aDefaults as $sAction => $bAllowed)
            $aCache['alerts'][$oOwner->getModule()][$sAction][] = $sHandler;
        $oProperty->setValue(null, $aCache);

        $this->assertTrue($oTimeline->isAllowedVote($aEvent));
        $this->assertTrue($oTimeline->isAllowedScore($aEvent));
        $this->assertFalse($oTimeline->isAllowedReport($aEvent));
        $this->assertSame($aDefaults, BxTestTimelineOwnerOverride::$aDefaults);
    }
}
