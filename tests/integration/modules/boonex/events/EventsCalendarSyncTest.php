<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

#[Group('integration')]
class EventsCalendarSyncTest extends BxDolIntegrationTestCase
{
    public static function reminders(): array
    {
        return [
            'off on the event' => [true, 0],
            'off in Studio' => [false, 2],
            'two hours' => [true, 2],
            'previous day' => [true, 24],
        ];
    }

    #[DataProvider('reminders')]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testGuestReceivesPublicEventAsCalendarFile(bool $bEnabled, int $iHours): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_events'))
            $this->markTestSkipped('Events module is not installed.');

        $this->bxLoginAsAdmin();
        $iAuthor = (int)bx_get_logged_profile_id();
        if (!$iAuthor)
            $this->markTestSkipped('Admin profile is not available.');

        $oModule = BxDolModule::getInstance('bx_events');
        $sSetting = $oModule->_oConfig->CNF['PARAM_USE_IN'];
        $sOriginal = getParam($sSetting);
        try {
            setParam($sSetting, 'on');
            $this->exportEvent($oModule, $iAuthor, $bEnabled, $iHours);
        } finally {
            setParam($sSetting, $sOriginal);
        }
    }

    private function exportEvent($oModule, int $iAuthor, bool $bEnabled, int $iHours): void
    {
        $sTitle = 'Café ' . bin2hex(random_bytes(4));
        $iStart = strtotime('tomorrow noon');
        $aAdded = $oModule->serviceEntityAddForcedly($iAuthor, [
            'event_name' => $sTitle,
            'event_desc' => 'Calendar export test',
            'event_cat' => 1,
            'reminder' => $iHours,
            'date_start' => date('Y-m-d H:i:s', $iStart),
            'date_end' => date('Y-m-d H:i:s', $iStart + 3600),
            'timezone' => 'Asia/Kathmandu',
            'join_confirmation' => 0,
            'allow_view_to' => BX_DOL_PG_ALL,
            'allow_post_to' => 'p',
        ]);
        $iId = (int)($aAdded['content']['id'] ?? 0);
        $this->assertGreaterThan(0, $iId);

        try {
            $aEvent = $oModule->_oDb->getContentInfoById($iId);
            $this->assertSame($iHours, (int)$aEvent['reminder']);
            if (!$bEnabled)
                setParam($oModule->_oConfig->CNF['PARAM_USE_IN'], '');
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
            if ($bEnabled && $iHours) {
                $sAlarm = gmdate('Ymd\THis\Z', $aEvent['date_start'] - 3600 * $iHours);
                $this->assertSame(1, substr_count($sCalendar, 'BEGIN:VALARM'));
                $this->assertStringContainsString("BEGIN:VALARM\r\nACTION:DISPLAY\r\nDESCRIPTION:$sTitle\r\nTRIGGER;VALUE=DATE-TIME:$sAlarm\r\nEND:VALARM\r\nEND:VEVENT", $sCalendar);
            } else {
                $this->assertStringNotContainsString('VALARM', $sCalendar);
            }
            $this->assertStringEndsWith("END:VEVENT\r\nEND:VCALENDAR", rtrim($sCalendar));
        } finally {
            $oModule->serviceDeleteEntity($iId);
        }
    }
}
