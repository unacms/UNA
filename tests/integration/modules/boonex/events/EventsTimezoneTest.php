<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class EventsTimezoneTest extends BxDolIntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_events'))
            $this->markTestSkipped('Events is not installed.');
        $this->bxLoginAsAdmin();
    }

    public static function dates(): array
    {
        return [
            'winter' => ['Europe/Prague', '2027-01-15 12:00', '2027-01-15 11:00'],
            'summer' => ['Europe/Prague', '2027-07-15 12:00', '2027-07-15 10:00'],
            'spring before change' => ['Europe/Prague', '2027-03-28 01:30', '2027-03-28 00:30'],
            'spring after change' => ['Europe/Prague', '2027-03-28 03:30', '2027-03-28 01:30'],
            'other hemisphere' => ['Australia/Sydney', '2027-01-01 08:00', '2026-12-31 21:00'],
            'fractional offset' => ['Asia/Kathmandu', '2027-07-15 12:00', '2027-07-15 06:15'],
            'UTC' => ['UTC', '2027-07-15 12:00', '2027-07-15 12:00'],
        ];
    }

    #[DataProvider('dates')]
    public function testFormConvertsBetweenWallTimeAndInstant(string $sZone, string $sLocal, string $sUtc): void
    {
        $oForm = BxDolForm::getObjectInstance('bx_event', 'bx_event_add');
        $oConvert = new ReflectionMethod($oForm, 'fixTimezone');
        $iWallTime = BxDolFormCheckerHelper::passDateTimeUtc($sLocal);
        $iInstant = strtotime($sUtc . ' UTC');
        $aValues = ['timezone' => $sZone, 'date_start' => $iWallTime, 'date_end' => 0];
        $oConvert->invokeArgs($oForm, [&$aValues, false]);
        $this->assertSame($iInstant, $aValues['date_start']);
        $oConvert->invokeArgs($oForm, [&$aValues, true]);
        $this->assertSame($iWallTime, $aValues['date_start']);
        $this->assertSame(0, $aValues['date_end']);
    }

    public function testPublishedPragueEventAndTimelineAgree(): void
    {
        $oModule = BxDolModule::getInstance('bx_events');
        $iAuthor = (int)bx_get_logged_profile_id();
        $aAdded = $oModule->serviceEntityAddForcedly($iAuthor, [
            'event_name' => 'Prague event ' . bin2hex(random_bytes(4)),
            'event_desc' => 'Summer event.',
            'event_cat' => 1,
            'date_start' => '2027-07-15 12:00:00',
            'date_end' => '2027-07-15 13:00:00',
            'timezone' => 'Europe/Prague',
            'join_confirmation' => 0,
            'allow_view_to' => BX_DOL_PG_ALL,
            'allow_post_to' => 'p',
        ]);
        $iId = (int)($aAdded['content']['id'] ?? 0);
        $this->assertGreaterThan(0, $iId);

        try {
            $aPost = $oModule->serviceGetTimelinePost([
                'id' => 0, 'object_id' => $iId, 'owner_id' => $iAuthor,
                'date' => time(), 'content' => '', 'title' => '', 'description' => '', 'action' => 'added',
            ]);
            $aContent = $aPost['content'];
            $this->assertSame(strtotime('2027-07-15 10:00 UTC'), (int)$aContent['date_start']);
            $this->assertSame(strtotime('2027-07-15 11:00 UTC'), (int)$aContent['date_end']);
            $this->assertStringContainsString('2027-07-15T12:00:00+02:00', $aContent['raw']);
            $this->assertStringContainsString('2027-07-15T13:00:00+02:00', $aContent['raw']);
        } finally {
            $oModule->serviceDeleteEntity($iId);
        }
    }

    public function testEditRangeAcrossClockChange(): void
    {
        $oForm = BxDolForm::getObjectInstance('bx_event', 'bx_event_edit');
        $oConvert = new ReflectionMethod($oForm, 'fixTimezone');
        $aValues = [
            'timezone' => 'Europe/Prague',
            'date_start' => strtotime('2027-10-30 23:30 UTC'),
            'date_end' => strtotime('2027-10-31 02:30 UTC'),
        ];
        $aStored = $aValues;
        $oConvert->invokeArgs($oForm, [&$aValues, true]);
        $this->assertSame('2027-10-31 01:30', gmdate('Y-m-d H:i', $aValues['date_start']));
        $this->assertSame('2027-10-31 03:30', gmdate('Y-m-d H:i', $aValues['date_end']));
        $oConvert->invokeArgs($oForm, [&$aValues, false]);
        $this->assertSame($aStored, $aValues);
    }
}
