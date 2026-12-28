<?php

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

#[Group('integration')]
class EventsCalendarDataTest extends BxDolIntegrationTestCase
{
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

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testRepeatsUseTheEventLocalCalendarAndOccurrenceInstants(): void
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
        $aAdded = $oModule->serviceEntityAddForcedly($oAuthor->id(), [
            'event_name' => 'Calendar series ' . bin2hex(random_bytes(5)),
            'event_desc' => 'Recurring calendar test',
            'event_cat' => 1,
            'date_start' => '2030-01-02 09:00:00',
            'date_end' => '2030-01-02 10:00:00',
            'timezone' => 'UTC',
            'join_confirmation' => 0,
            'allow_view_to' => BX_DOL_PG_ALL,
            'allow_post_to' => 'p',
        ]);
        $iId = (int)($aAdded['content']['id'] ?? 0);
        $this->assertGreaterThan(0, $iId);
        $oDb = BxDolDb::getInstance();
        try {
            $oDb->query("UPDATE `bx_events_data` SET `timezone` = 'Europe/Berlin' WHERE `id` = :id", ['id' => $iId]);
            $oDb->query("INSERT INTO `bx_events_intervals` (`event_id`, `repeat_year`, `repeat_month`, `repeat_week_of_month`, `repeat_day_of_month`, `repeat_day_of_week`, `repeat_stop`)
                VALUES (:id, 2, 7, 0, 2, 0, :stop)", ['id' => $iId, 'stop' => strtotime('2032-07-02 UTC')]);

            $oCalendar = $oModule->_oDb;
            $this->assertSame([], $oCalendar->getEntriesByDate('2031-07-01', '2031-07-03', $iId));
            $aEntries = $oCalendar->getEntriesByDate('2032-07-01', '2032-07-03', $iId);
            $this->assertCount(1, $aEntries);
            $aEntry = reset($aEntries);
            $this->assertSame(strtotime('2032-07-02 08:00 UTC'), $aEntry['start_utc']);
            $this->assertSame($aEntry['start_utc'], strtotime($aEntry['start']));
            $this->assertSame($aEntry['start_utc'] + 3600, $aEntry['end_utc']);
            $this->assertSame($aEntry['end_utc'], strtotime($aEntry['end']));
            $this->assertSame([], $oCalendar->getEntriesByDate('2034-07-01', '2034-07-03', $iId));

            // December 31, 2030 is ISO week one of the following year but the sixth calendar week of December.
            $oDb->query("UPDATE `bx_events_intervals` SET `repeat_year` = 1, `repeat_month` = 12, `repeat_week_of_month` = 6, `repeat_day_of_month` = 31 WHERE `event_id` = :id", ['id' => $iId]);
            $this->assertCount(1, $oCalendar->getEntriesByDate('2030-12-30', '2031-01-01', $iId));

            // The seed starts on January 3 in this zone. A UTC-day comparison creates a duplicate.
            $oDb->query("UPDATE `bx_events_data` SET `timezone` = 'Pacific/Kiritimati', `date_start` = :start, `date_end` = :end WHERE `id` = :id",
                ['id' => $iId, 'start' => strtotime('2030-01-02 11:00 UTC'), 'end' => strtotime('2030-01-02 12:00 UTC')]);
            $oDb->query("UPDATE `bx_events_intervals` SET `repeat_year` = 1, `repeat_month` = 1, `repeat_week_of_month` = 0, `repeat_day_of_month` = 3 WHERE `event_id` = :id", ['id' => $iId]);
            $this->assertCount(1, $oCalendar->getEntriesByDate('2030-01-01', '2030-01-05', $iId));
            $aNext = $oCalendar->getEntriesByDate('2031-01-01', '2031-01-05', $iId);
            $this->assertCount(1, $aNext);
            $this->assertSame(strtotime('2031-01-02 11:00 UTC'), reset($aNext)['start_utc']);
        } finally {
            $oDb->query("DELETE FROM `bx_events_intervals` WHERE `event_id` = :id", ['id' => $iId]);
            $oModule->serviceDeleteEntity($iId);
        }
    }

    public function testRepeatPresetsAndCustomRulesCanShareOneEvent(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_events'))
            $this->markTestSkipped('Events module is not installed.');

        $this->bxLoginAsAdmin();
        $oModule = BxDolModule::getInstance('bx_events');
        $aAdded = $oModule->serviceEntityAddForcedly((int)bx_get_logged_profile_id(), [
            'event_name' => 'Repeat presets ' . bin2hex(random_bytes(5)),
            'event_desc' => 'Multiple interval test',
            'event_cat' => 1,
            'date_start' => '2030-04-17 10:00:00',
            'date_end' => '2030-04-17 11:00:00',
            'timezone' => 'UTC',
            'join_confirmation' => 0,
            'allow_view_to' => BX_DOL_PG_ALL,
            'allow_post_to' => 'p',
        ]);
        $iId = (int)($aAdded['content']['id'] ?? 0);
        $this->assertGreaterThan(0, $iId);
        $oDb = BxDolDb::getInstance();
        try {
            $aPost = $_POST;
            try {
                $_POST = [
                    'do_submit' => 'Submit',
                    'csrf_token' => BxDolForm::getCsrfToken(),
                    'allow_view_to' => BX_DOL_PG_ALL,
                    'allow_post_to' => 'p',
                    'date_start' => '2030-04-17 10:00:00',
                    'date_end' => '2030-04-17 11:00:00',
                    'event_cat' => 1,
                    'event_name' => $aAdded['content']['event_name'],
                    'timezone' => 'UTC',
                    'reoccurring' => [-1, -2, -3, -4, -5],
                    'interval_id' => [0, 0, 0, 0, 0],
                    'repeat_preset' => ['daily', 'weekly', 'monthly', 'yearly', 'custom'],
                    'repeat_year' => [2, 2, 2, 2, 2],
                    'repeat_month' => [9, 9, 9, 9, 9],
                    'repeat_week_of_month' => [2, 2, 2, 2, 2],
                    'repeat_day_of_month' => [1, 1, 1, 1, 0],
                    'repeat_day_of_week' => [1, 1, 1, 1, 1],
                    'repeat_stop' => ['', '2030-06-18', '2030-06-19', '2030-06-20', '2030-06-21'],
                ];
                // API edits can leave the cached form in specific-values mode. Model a new browser request.
                BxDolForm::unSetObjectInstance('bx_event', 'bx_event_edit');
                $oForm = BxDolForm::getObjectInstance('bx_event', 'bx_event_edit');
                $this->assertSame(BX_DOL_FORM_METHOD_POST, $oForm->aFormAttrs['method']);
                $oForm->initChecker($aAdded['content']);
                $this->assertTrue($oForm->isSubmittedAndValid(), $oForm->getFormErrors());
                $this->assertNotFalse($oForm->update($iId));
            } finally {
                BxDolForm::unSetObjectInstance('bx_event', 'bx_event_edit');
                $_POST = $aPost;
            }
            $aRows = $oModule->_oDb->getIntervals($iId);
            ksort($aRows);
            $aRules = [];
            foreach ($aRows as $aRow)
                $aRules[] = [(int)$aRow['repeat_year'], (int)$aRow['repeat_month'], (int)$aRow['repeat_week_of_month'], (int)$aRow['repeat_day_of_month'], (int)$aRow['repeat_day_of_week']];
            $this->assertSame([[1,0,0,0,0], [1,0,0,0,3], [1,0,0,17,0], [1,4,0,17,0], [2,9,2,0,1]], $aRules);

            $fnMax = static fn() => (int)$oDb->getOne("SELECT `date_max` FROM `bx_events_data` WHERE `id` = :id", ['id' => $iId]);
            $this->assertSame(0, $fnMax());
            $oModule->_oDb->deleteIntervalById(array_key_first($aRows));
            $oModule->_oDb->refreshRepeatEnd($iId);
            $this->assertSame(strtotime('2030-06-21 UTC'), $fnMax());
        } finally {
            $oDb->query("DELETE FROM `bx_events_intervals` WHERE `event_id` = :id", ['id' => $iId]);
            $oModule->serviceDeleteEntity($iId);
        }
    }
}
