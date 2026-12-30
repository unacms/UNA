<?php

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

#[Group('integration')]
class EventsReminderTest extends BxDolIntegrationTestCase
{
    public function testOnlyOneHourlyTickSelectsTheConfiguredLead(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_events'))
            $this->markTestSkipped('Events module is not installed.');

        $oModule = BxDolModule::getInstance('bx_events');
        $oMethod = new ReflectionMethod($oModule, 'dueReminders');
        $iStart = 1800000000;
        $due = static fn($sLead, $iSeconds, $bInternal = true) => $oMethod->invoke(
            $oModule, ['start_utc' => $iStart, 'reminder' => $sLead], $bInternal, $iStart - $iSeconds
        );

        $this->assertSame([], $due('0', 1800));
        foreach ([1, 2, 3, 6, 12, 24] as $iLead) {
            $iSeconds = $iLead * 3600;
            $this->assertSame([], $due((string)$iLead, $iSeconds + 3600));
            $this->assertSame([$iLead], $due((string)$iLead, $iSeconds + 3599));
            $this->assertSame([$iLead], $due((string)$iLead, $iSeconds));
            $this->assertSame([], $due((string)$iLead, $iSeconds - 1));
        }

        // Without internal email, the separate Notifications schedule still applies.
        $this->assertSame([24], $due('0', 24 * 3600, false));
        $this->assertSame([1], $due('0', 3600, false));
        $this->assertSame([], $due('6', 6 * 3600, false));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testDisabledReminderDoesNotSendParticipantMailBeforeStart(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_events'))
            $this->markTestSkipped('Events module is not installed.');

        $oModule = BxDolModule::getInstance('bx_events');
        $oAuthor = BxDolProfile::getInstanceByAccount($this->bxAccount()->id());
        $this->assertNotFalse($oAuthor);
        $this->bxBecomeGuest();
        if (!defined('BX_API'))
            define('BX_API', true);
        $iStart = time() + 1800;
        $aAdded = $oModule->serviceEntityAddForcedly($oAuthor->id(), [
            'event_name' => 'Reminder ' . bin2hex(random_bytes(5)),
            'event_desc' => 'Event reminder test',
            'event_cat' => 1,
            'date_start' => gmdate('Y-m-d H:i:s', $iStart),
            'date_end' => gmdate('Y-m-d H:i:s', $iStart + 3600),
            'timezone' => 'UTC',
            'join_confirmation' => 0,
            'allow_view_to' => BX_DOL_PG_ALL,
            'allow_post_to' => 'p',
        ]);
        $iId = (int)($aAdded['content']['id'] ?? 0);
        $this->assertGreaterThan(0, $iId);
        try {
            $oJob = $this->getMockBuilder(get_class($oModule))
                ->disableOriginalConstructor()->onlyMethods(['sendReminders'])->getMock();
            $oJob->_aModule = $oModule->_aModule;
            $oConfig = $this->createStub(get_class($oModule->_oConfig));
            $oConfig->CNF = $oModule->_oConfig->CNF;
            $oConfig->method('isInternalNotifications')->willReturn(true);
            $oDb = $this->createStub(get_class($oModule->_oDb));
            $oDb->method('getEntriesByDate')->willReturn([
                ['id' => $iId, 'start_utc' => $iStart, 'reminder' => '0'],
            ]);
            (new ReflectionProperty(BxDolModule::class, '_aInstancesStorage'))->setValue($oJob, [
                '_oDb' => $oDb, '_oConfig' => $oConfig,
            ]);
            $oJob->expects($this->never())->method('sendReminders');
            $oJob->serviceProcessReminders();
        } finally {
            $oModule->serviceDeleteEntity($iId);
        }
    }
}
