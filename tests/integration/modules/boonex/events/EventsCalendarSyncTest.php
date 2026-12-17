<?php

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

#[Group('integration')]
class EventsCalendarSyncTest extends BxDolIntegrationTestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testGuestReceivesPublicEventAsCalendarFile(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_events'))
            $this->markTestSkipped('Events module is not installed.');

        $this->bxLoginAsAdmin();
        $iAuthor = (int)bx_get_logged_profile_id();
        if (!$iAuthor)
            $this->markTestSkipped('Admin profile is not available.');

        $oModule = BxDolModule::getInstance('bx_events');
        $sTitle = 'Café ' . bin2hex(random_bytes(4));
        $iStart = strtotime('tomorrow noon');
        $aAdded = $oModule->serviceEntityAddForcedly($iAuthor, [
            'event_name' => $sTitle,
            'event_desc' => 'Calendar export test',
            'event_cat' => 1,
            'date_start' => date('Y-m-d H:i:s', $iStart),
            'date_end' => date('Y-m-d H:i:s', $iStart + 3600),
            'timezone' => 'UTC',
            'join_confirmation' => 0,
            'allow_view_to' => BX_DOL_PG_ALL,
            'allow_post_to' => 'p',
        ]);
        $iId = (int)($aAdded['content']['id'] ?? 0);
        $this->assertGreaterThan(0, $iId);

        try {
            $aEvent = $oModule->_oDb->getContentInfoById($iId);
            $this->bxBecomeGuest();
            ob_start();
            try {
                $oModule->actionCalendarSync($iId);
                $sCalendar = ob_get_contents();
            } finally {
                ob_end_clean();
            }

            $this->assertStringStartsWith("BEGIN:VCALENDAR\r\n", $sCalendar);
            $this->assertStringContainsString("BEGIN:VEVENT\r\n", $sCalendar);
            $this->assertStringContainsString("SUMMARY:$sTitle\r\n", $sCalendar);
            $this->assertStringContainsString('DTSTART:' . gmdate('Ymd\THis\Z', $aEvent['date_start']), $sCalendar);
            $this->assertStringContainsString('DTEND:' . gmdate('Ymd\THis\Z', $aEvent['date_end']), $sCalendar);
            $this->assertStringEndsWith("END:VEVENT\r\nEND:VCALENDAR", rtrim($sCalendar));
        } finally {
            $oModule->serviceDeleteEntity($iId);
        }
    }
}
