<?php

class GuestCalendarTest extends BxDolTestCase
{
    public function testGuestDateControlsUseTheSharedHooksAndKeepModuleOverrides(): void
    {
        $sRoot = __DIR__ . '/../../../';
        foreach(['calendar.html', 'calendar_compact.html'] as $sTemplate) {
            $sCalendar = file_get_contents($sRoot . 'template/' . $sTemplate);
            $this->assertStringContainsString('bx_calendar_options(oDefaults, oOptions)', $sCalendar);
            $this->assertStringContainsString('navLinks: true', $sCalendar);
        }

        $sJs = file_get_contents($sRoot . 'inc/js/functions.js');
        $this->assertStringContainsString("document.body.classList.contains('bx-user-unauthorized')", $sJs);
        $this->assertStringContainsString('todayHint: null', $sJs);
        $this->assertStringContainsString("eventClass: 'bx-calendar-event'", $sJs);
        $this->assertStringContainsString("eventContrastColor: 'currentColor'", $sJs);
        $this->assertStringContainsString('$.extend({}, oDefaults, oGuest, oOptions)', $sJs);
        $sCss = file_get_contents($sRoot . 'template/css/fullcalendar.css');
        $this->assertStringContainsString('.bx-calendar-day-heading .bx-calendar-date', $sCss);
        $this->assertMatchesRegularExpression('/a\.bx-calendar-event\s*\{\s*min-block-size: var\(--bx-control-mini\)/', $sCss);
        $this->assertStringContainsString('min-inline-size: var(--bx-control-mini)', $sCss);
        $this->assertStringContainsString('min-block-size: var(--bx-control-mini)', $sCss);
        $this->assertStringContainsString('.bx-calendar-adjacent .bx-calendar-date', $sCss);
    }
}
