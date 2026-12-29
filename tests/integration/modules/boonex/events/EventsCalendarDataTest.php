<?php

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

#[Group('integration')]
class EventsCalendarDataTest extends BxDolIntegrationTestCase
{
    public function testFullCalendarRangesKeepTheSourceAndPageByWholePeriods(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_events'))
            $this->markTestSkipped('Events module is not installed.');

        $this->bxBecomeGuest();
        $oModule = BxDolModule::getInstance('bx_events');
        $aFull = $this->calendarOptions($oModule->serviceCalendar());
        $aCompact = $this->calendarOptions($oModule->serviceCalendar([], 'calendar_compact.html'));
        self::assertSame($aCompact['eventSources'], $aFull['eventSources']);
        self::assertStringContainsString('type=browse', $aFull['eventSources'][0]);
        self::assertSame(62, $aFull['eventPageDays']);
        self::assertArrayNotHasKey('eventPageDays', $aCompact);
        self::assertArrayNotHasKey('views', $aCompact);
        self::assertArrayNotHasKey('headerToolbar', $aCompact);
        self::assertSame('dayGridDay,dayGridWeek,twoWeeks dayGridMonth,threeMonths,sixMonths', $aFull['headerToolbar']['right']);

        foreach (['twoWeeks' => ['weeks' => 2], 'threeMonths' => ['months' => 3], 'sixMonths' => ['months' => 6]] as $sView => $aDuration) {
            $aView = $aFull['views'][$sView];
            self::assertSame($aDuration, $aView['duration']);
            self::assertSame($aDuration, $aView['dateIncrement']);
            self::assertNotEmpty($aFull['buttons'][$sView]['text']);
            self::assertStringNotContainsString('_bx_events_', $aFull['buttons'][$sView]['text']);
            if (isset($aDuration['months']))
                self::assertSame('auto', $aView['height']);
        }
    }

    private function calendarOptions(string $sHtml): array
    {
        self::assertSame(1, preg_match('/var oOptions = (.+);/', $sHtml, $aMatch));
        return json_decode($aMatch[1], true, 512, JSON_THROW_ON_ERROR);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testCalendarBlockOnlyReturnsItsOwnEvent(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_events'))
            $this->markTestSkipped('Events module is not installed.');

        $iAccount = BxDolAccountQuery::getInstance()->getIdByEmail($this->bxTestEmail());
        $oAuthor = $iAccount ? BxDolProfile::getInstanceByAccount($iAccount) : false;
        if (!$oAuthor)
            $this->markTestSkipped('Test author is not installed.');

        $this->bxBecomeGuest();
        if (!defined('BX_API'))
            define('BX_API', true);
        $oModule = BxDolModule::getInstance('bx_events');
        $iStart = strtotime('tomorrow noon');
        $aIds = [];
        try {
            foreach ([BX_DOL_PG_ALL, BX_DOL_PG_ALL, BX_DOL_PG_HIDDEN] as $sVisibility) {
                $aAdded = $oModule->serviceEntityAddForcedly($oAuthor->id(), [
                    'event_name' => 'Public event ' . bin2hex(random_bytes(5)),
                    'event_desc' => 'Guest calendar test',
                    'event_cat' => 1,
                    'date_start' => date('Y-m-d H:i:s', $iStart),
                    'date_end' => date('Y-m-d H:i:s', $iStart + 2 * 86400),
                    'timezone' => 'UTC',
                    'join_confirmation' => 0,
                    'allow_view_to' => $sVisibility,
                    'allow_post_to' => 'p',
                ]);
                $iId = (int)($aAdded['content']['id'] ?? 0);
                $this->assertGreaterThan(0, $iId);
                $aIds[] = $iId;
            }

            $aBlock = $oModule->serviceCalendar(['event' => (string)$aIds[0]])[0];
            $this->assertSame('calendar', $aBlock['type']);
            parse_str($aBlock['data']['request_url'], $aRequest);
            $aParams = json_decode($aRequest['params'][0], true)['params'];
            $aParams['start'] = $iStart;
            $aParams['end'] = $iStart + 86400;
            $aResult = $oModule->serviceCalendarData(json_encode(['params' => $aParams]));
            $this->assertSame([$aIds[0]], array_map('intval', array_column($aResult['data'], 'id')));

            // The final day of a 48-hour event is beyond the timezone buffer.
            $aLastDay = [
                'start' => gmdate('Y-m-d', $iStart + 2 * 86400),
                'end' => gmdate('Y-m-d', $iStart + 3 * 86400),
            ];
            $aCalendar = $oModule->serviceCalendarData($aLastDay + $aParams);
            $this->assertSame([$aIds[0]], array_map('intval', array_column($aCalendar['data'], 'id')));
            // Reminder lookups must not pick up a start outside their window.
            $this->assertSame([], $oModule->_oDb->getEntriesByDate($aLastDay['start'], $aLastDay['end'], $aIds[0]));
            $aBrowse = $oModule->serviceCalendarData($aLastDay + ['type' => 'browse']);
            $aVisible = array_intersect(array_map('intval', array_column($aBrowse['data'], 'id')), $aIds);
            $this->assertEqualsCanonicalizing([$aIds[0], $aIds[1]], $aVisible);

            $aLater = $oModule->serviceCalendarData([
                'start' => gmdate('Y-m-d', $iStart + 4 * 86400),
                'end' => gmdate('Y-m-d', $iStart + 5 * 86400),
            ] + $aParams);
            $this->assertSame([], $aLater['data']);

            $aParams['event_id'] = $aIds[1];
            $aResult = $oModule->serviceCalendarData($aParams);
            $this->assertSame([$aIds[1]], array_map('intval', array_column($aResult['data'], 'id')));

            $aParams['event_id'] = $aIds[2];
            $this->assertSame([], $oModule->serviceCalendarData($aParams)['data']);

            foreach ([0, -1, [$aIds[0]], $aIds[0] . 'bad'] as $mixedInvalidId) {
                $aParams['event_id'] = $mixedInvalidId;
                $this->assertSame([], $oModule->serviceCalendarData($aParams)['data']);
            }

            $this->bxLoginAsAdmin();
            $this->assertTrue((bool)isLogged());
            unset($aParams['event_id']);
            $aMember = $oModule->serviceCalendarData(json_encode(['params' => $aLastDay + $aParams]));
            $this->assertSame([$aIds[0]], array_map('intval', array_column($aMember['data'], 'id')));
        } finally {
            foreach ($aIds as $iId)
                $oModule->serviceDeleteEntity($iId);
        }
    }
}
