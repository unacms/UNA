<?php

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestWith;

class BxAppointmentsContactDenied extends BxDolAlertsResponse
{
    public function response($alert)
    {
        $alert->aExtras['override_result'] = 'denied';
    }
}

class AppointmentFixtureQuery
{
    public function slot(string $service): array
    {
        return BxDolDb::getInstance()->getRow("SELECT * FROM bx_appointments_slots WHERE service=:service ORDER BY id DESC LIMIT 1",
            ['service' => $service]) ?: [];
    }

    public function offer(string $service, int $provider, int $starts, int $ends): void
    {
        BxDolDb::getInstance()->query("INSERT INTO bx_appointments_slots (provider,service,starts,ends,zone,fee,currency)
            VALUES (:provider,:service,:starts,:ends,'UTC',25.00,'USD')", compact('provider', 'service', 'starts', 'ends'));
    }

    public function clear(string $service): void
    {
        BxDolDb::getInstance()->query("DELETE FROM bx_appointments_slots WHERE service=:service", compact('service'));
    }
}

#[Group('integration')]
class AppointmentsTest extends BxDolIntegrationTestCase
{
    private $module;
    private $db;
    private AppointmentFixtureQuery $fixture;
    private string $service;
    private int $provider;
    private int $client;
    private array $params;
    private int $start;

    protected function setUp(): void
    {
        parent::setUp();
        $this->params = $_GET;
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_appointments')) {
            $this->markTestSkipped('Appointments is not installed.');
        }
        $this->module = BxDolModule::getInstance('bx_appointments');
        $this->db = $this->module->_oDb;
        $this->fixture = new AppointmentFixtureQuery();
        $this->service = 'Consultation <b>' . bin2hex(random_bytes(8)) . '</b>';
        $this->start = (int)(time() / 60) * 60 + random_int(10, 150) * 86400;
        $this->bxLoginAsUser();
        $this->provider = (int)bx_get_logged_profile_id();
        $this->client = (int)BxDolProfile::getInstanceByAccount($this->bxAccount('admin')->id())->id();
        $_GET = [];
    }

    protected function tearDown(): void
    {
        if (isset($this->service)) {
            $this->fixture->clear($this->service);
        }
        $_GET = $this->params;
        parent::tearDown();
    }

    private function submit(string $action, array $data = [], bool $offer = true, bool $book = true): string
    {
        $viewer = (int)bx_get_logged_profile_id();
        $data += ['appointment_action' => $action, 'csrf_token' => BxDolForm::getCsrfToken(),
            'viewer' => $viewer, 'start' => gmdate('Y-m-d\TH:i', $this->start), 'zone' => 'UTC',
            'duration' => '60', 'service' => $this->service, 'fee' => '49,95', 'currency' => getParam('currency_code')];
        return (new ReflectionMethod($this->module, 'submit'))->invoke($this->module, $viewer, $offer, $book, $data);
    }

    public function testAccessAndPublishing(): void
    {
        $this->assertNotSame('', $this->submit('publish', [], false));
        $this->assertNotSame('', $this->submit('publish', ['viewer' => $this->client]));
        if (getParam('sys_security_form_token_enable') === 'on') {
            $this->assertNotSame('', $this->submit('publish', ['csrf_token' => 'invalid']));
        }
        $this->assertSame([], $this->fixture->slot($this->service));
        $this->assertSame('', $this->submit('publish'));
        $slot = $this->fixture->slot($this->service);
        $this->assertSame('49.95', $slot['fee']);
        $this->assertSame(getParam('currency_code'), $slot['currency']);
        $this->assertEquals($this->start, $slot['starts']);
        $this->assertEquals($this->start + 3600, $slot['ends']);
        $this->assertNotSame('', $this->submit('book', ['slot' => $slot['id']]));
        $this->assertNotSame('', $this->submit('cancel', ['slot' => $slot['id']]));
        $this->assertSame('', $this->submit('remove', ['slot' => $slot['id']]));
        $this->assertSame([], $this->db->availability($slot['id']));
        $this->bxBecomeGuest();
        $this->assertFalse($this->module->serviceAppointments());
    }

    #[TestWith(['fee', '1.234'])]
    #[TestWith(['fee', '-1'])]
    #[TestWith(['fee', '1e5'])]
    #[TestWith(['fee', '10000000000'])]
    #[TestWith(['fee', []])]
    #[TestWith(['currency', 'INVALID'])]
    #[TestWith(['duration', '0'])]
    #[TestWith(['duration', '1441'])]
    #[TestWith(['duration', '30.5'])]
    #[TestWith(['service', ' '])]
    #[TestWith(['zone', 'Unknown/zone'])]
    #[TestWith(['start', '2031-02-29T12:30'])]
    #[TestWith(['start', '2000-01-01T12:00'])]
    public function testInvalidInput(string $key, mixed $value): void
    {
        $this->assertSame('_bx_appointments_invalid', $this->submit('publish', [$key => $value]));
        $this->assertSame([], $this->fixture->slot($this->service));
    }

    #[TestWith(['Australia/Sydney', '2027-10-03T02:15', 0])]
    #[TestWith(['Australia/Sydney', '2027-04-04T02:15', 2])]
    #[TestWith(['Australia/Lord_Howe', '2027-04-04T01:45', 2])]
    #[TestWith(['America/New_York', '2027-03-14T02:45', 0])]
    #[TestWith(['Asia/Kathmandu', '2027-04-03T10:30', 1])]
    public function testClockChanges(string $zone, string $local, int $count): void
    {
        $times = (new ReflectionMethod($this->module, 'instants'))->invoke($this->module, $local, new DateTimeZone($zone));
        $this->assertCount($count, $times);
        if ($count === 2) {
            $this->assertSame('_bx_appointments_ambiguous', $this->submit('publish', ['zone' => $zone, 'start' => $local]));
        }
    }

    public function testAdjacentTimesDoNotConflictButOverlapsDo(): void
    {
        $this->assertSame('', $this->submit('publish'));
        foreach ([-59, 0, 59] as $minutes) {
            $this->assertSame('_bx_appointments_conflict', $this->submit('publish', [
                'start' => gmdate('Y-m-d\TH:i', $this->start + $minutes * 60),
            ]));
        }
        $this->assertSame('', $this->submit('publish', ['start' => gmdate('Y-m-d\TH:i', $this->start + 3600)]));
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function testClaimAndCancellation(bool $providerCancels): void
    {
        $this->assertSame('', $this->submit('publish'));
        $slot = $this->fixture->slot($this->service);
        $data = ['slot' => $slot['id']];
        $this->bxBecomeGuest();
        $this->bxLoginAsAdmin();
        $this->assertSame($this->client, (int)bx_get_logged_profile_id());
        $this->assertNotSame('', $this->submit('book', $data, true, false));
        $this->assertNotSame('', $this->submit('remove', $data));
        $this->assertSame('', $this->submit('book', $data));
        $this->assertNotSame('', $this->submit('book', $data));
        $this->assertSame('_bx_appointments_conflict', $this->submit('publish'));
        $this->assertNotSame('', $this->db->book($slot, 4294967294));
        $this->assertFalse($this->db->cancel($slot['id'], 4294967294, false));
        $this->assertFalse($this->db->cancel($slot['id'], $this->provider, true));
        $this->assertEquals($this->client, $this->fixture->slot($this->service)['client']);
        $this->assertSame([], $this->db->availability($slot['id']));
        $booked = $this->fixture->slot($this->service);
        $html = $this->module->_oTemplate->listing([$booked + ['other' => $this->provider]], $this->client, 'mine', [], [], true);
        $this->assertStringNotContainsString($this->service, $html);
        $this->assertStringContainsString(htmlspecialchars($this->service), $html);
        $this->assertStringContainsString('value="cancel"', $html);
        $this->assertStringNotContainsString('value="book"', $html);
        if ($providerCancels) {
            $this->bxBecomeGuest();
            $this->bxLoginAsUser();
        }
        $this->assertSame('', $this->submit('cancel', $data, false, false));
        $this->assertNotSame('', $this->submit('cancel', $data));
        $this->assertSame('cancelled', $this->fixture->slot($this->service)['status']);
        $this->assertSame([], $this->db->availability($slot['id']));
    }

    public function testContactPrivacyGuardsStaleBookingsAndPreservesCancellation(): void
    {
        $this->assertSame('', $this->submit('publish'));
        $slot = $this->fixture->slot($this->service);
        $this->bxBecomeGuest();
        $this->bxLoginAsAdmin();
        $property = new ReflectionProperty(BxDolAlerts::class, '_aCacheData');
        $original = $property->getValue();
        $cache = $original;
        $cache['handlers']['deny_appointment'] = [
            'active' => 1, 'name' => 'deny_appointment', 'class' => BxAppointmentsContactDenied::class,
            'file' => 'tests/integration/modules/boonex/appointments/AppointmentsTest.php',
        ];
        $cache['alerts']['system']['check_allowed_contact'] = ['deny_appointment'];
        try {
            $property->setValue(null, $cache);
            BxDolService::cleanMemoryCache();
            $this->assertNotSame('', $this->submit('book', ['slot' => $slot['id']]));
            $this->assertSame('open', $this->fixture->slot($this->service)['status']);
            $this->assertSame('', $this->db->book($slot, $this->client));
            $this->assertSame('', $this->submit('cancel', ['slot' => $slot['id']], false, false));
        } finally {
            $property->setValue(null, $original);
            BxDolService::cleanMemoryCache();
        }
    }

    public function testUnclaimedTimeExpiresAtStartAndCannotBlockAnotherOffer(): void
    {
        $this->fixture->offer($this->service, $this->provider, time() - 60, $this->start + 3600);
        $slot = $this->fixture->slot($this->service);
        $this->assertSame([], $this->db->availability($slot['id']));
        $this->assertSame('', $this->submit('publish'));
        $this->assertContains($slot['id'], array_column($this->db->slots($this->provider, 'history', 0, 100), 'id'));
        $this->assertNotContains($slot['id'], array_column($this->db->slots($this->provider, 'mine', 0, 100), 'id'));
        $_GET = ['show' => 'history'];
        $this->assertStringContainsString(_t('_bx_appointments_status_ended'), $this->module->serviceAppointments());
    }

    public function testUpcomingTimesAlwaysShowLocalDateAndTime(): void
    {
        $this->fixture->offer($this->service, $this->provider, time() + 3600, time() + 7200);
        $_GET = ['show' => 'mine'];
        $this->assertStringContainsString('data-bx-autoformat="0"', $this->module->serviceAppointments());
    }

    public function testInvisibleProvidersDoNotConsumePageSlots(): void
    {
        $start = time() + 600;
        for ($i = 0; $i < 25; $i++) {
            $this->fixture->offer($this->service, 4294967294, $start, $start + 60);
            $start += 60;
        }
        $this->fixture->offer($this->service, $this->provider, $start, $start + 60);
        $this->loginAsClient();
        $first = $this->module->serviceAppointments();
        $this->assertStringContainsString(htmlspecialchars($this->service), $first);
        $this->assertStringNotContainsString('rel="next"', $first);
        for ($i = 0; $i < 12; $i++) {
            $start += 60;
            $this->fixture->offer($this->service, $this->provider, $start, $start + 60);
        }
        $first = $this->module->serviceAppointments();
        $this->assertSame(12, substr_count($first, htmlspecialchars($this->service)));
        $this->assertSame(1, preg_match('/href="([^"]+)" rel="next"/', $first, $match));
        parse_str(parse_url(html_entity_decode($match[1]), PHP_URL_QUERY), $_GET);
        $last = $this->module->serviceAppointments();
        $this->assertSame(1, substr_count($last, htmlspecialchars($this->service)));
        $this->assertStringNotContainsString('rel="next"', $last);
        $this->assertSame(1, preg_match('/href="([^"]+)" rel="prev"/', $last, $match));
        parse_str(parse_url(html_entity_decode($match[1]), PHP_URL_QUERY), $_GET);
        $this->assertSame(12, substr_count($this->module->serviceAppointments(), htmlspecialchars($this->service)));
    }

    public function testProfileDeletionRequiresAnIdentity(): void
    {
        $id = 4294967294;
        $this->fixture->offer($this->service, $id, $this->start, $this->start + 60);
        bx_import('Alerts', $this->module->_aModule);
        $handler = new BxAppointmentsAlerts();
        $handler->response(new BxDolAlerts('profile', 'delete', 0));
        $this->assertNotEmpty($this->fixture->slot($this->service));
        $handler->response(new BxDolAlerts('profile', 'delete', $id));
        $this->assertSame([], $this->fixture->slot($this->service));
    }

    public function testBoundedScanCanContinueWithoutPublishingHiddenTimes(): void
    {
        $start = time() + 60;
        for ($i = 0; $i < 150; $i++) {
            $this->fixture->offer($this->service, 4294967294 - $i, $start, $start + 60);
        }
        $this->fixture->offer($this->service, $this->provider, $start + 60, $start + 120);
        $this->loginAsClient();
        $first = $this->module->serviceAppointments();
        $this->assertStringNotContainsString(htmlspecialchars($this->service), $first);
        $this->assertSame(1, preg_match('/href="([^"]+)" rel="next"/', $first, $match));
        $this->assertStringNotContainsString((string)$start, $match[1]);
        parse_str(parse_url(html_entity_decode($match[1]), PHP_URL_QUERY), $_GET);
        $this->assertStringContainsString(htmlspecialchars($this->service), $this->module->serviceAppointments());
    }

    private function loginAsClient(): void
    {
        $this->bxBecomeGuest();
        $this->bxLoginAsAdmin();
    }

    public function testEmptyPageReversesAtTheVisibleBoundary(): void
    {
        $this->fixture->offer($this->service, $this->provider, $this->start, $this->start + 60);
        $slot = $this->fixture->slot($this->service);
        $this->loginAsClient();
        $cursor = $this->start . '.' . $slot['id'];
        $params = [];
        $label = htmlspecialchars($this->service);
        foreach (['after' => 'prev', 'before' => 'next'] as $direction => $link) {
            $_GET = [$direction => $cursor] + $params;
            $empty = $this->module->serviceAppointments();
            $this->assertStringNotContainsString($label, $empty);
            $this->assertSame(1, preg_match('/href="([^"]+)" rel="' . $link . '"/', $empty, $match));
            parse_str(parse_url(html_entity_decode($match[1]), PHP_URL_QUERY), $_GET);
            $this->assertStringContainsString($label, $this->module->serviceAppointments());
        }
    }
}
