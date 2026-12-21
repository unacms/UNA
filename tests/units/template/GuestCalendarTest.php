<?php

class GuestCalendarTest extends BxDolTestCase
{
    public function testCalendarsLoadTheirScriptsBeforeRenderingEachBlock(): void
    {
        $oCalendar = new BxTemplCalendar(['initialDate' => '2026-12-03']);
        $aIds = [];
        foreach (['calendar.html', 'calendar_compact.html'] as $sTemplate) {
            $sHtml = $oCalendar->display($sTemplate);
            $this->assertSame(1, preg_match('/id="([^"]+)" data-bx-calendar/', $sHtml, $aMatch));
            $this->assertNotContains($aMatch[1], $aIds);
            $aIds[] = $aMatch[1];
            $this->assertStringContainsString("document.getElementById('" . $aMatch[1] . "')", $sHtml);
            $this->assertStringContainsString('2026-12-03', $sHtml);
            $this->assertStringContainsString('bx_get_scripts(', $sHtml);
            $this->assertStringContainsString('rel="preload" as="fetch"', $sHtml);
            $this->assertSame(2, preg_match_all('/index\.global\.min\.js/', $sHtml));
            $this->assertStringNotContainsString('DOMContentLoaded', $sHtml);
        }
    }

    public function testDynamicallyInsertedCalendarsLoadWithoutAnotherPreload(): void
    {
        $sHeader = 'HTTP_X_REQUESTED_WITH';
        $sPrevious = $_SERVER[$sHeader] ?? null;
        try {
            $_SERVER[$sHeader] = 'XMLHttpRequest';
            $sHtml = (new BxTemplCalendar([]))->display('calendar_compact.html');
            $this->assertStringContainsString('bx_get_scripts(', $sHtml);
            $this->assertStringNotContainsString('rel="preload"', $sHtml);
        } finally {
            if ($sPrevious === null)
                unset($_SERVER[$sHeader]);
            else
                $_SERVER[$sHeader] = $sPrevious;
        }
    }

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
