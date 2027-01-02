<?php

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestWith;

class AssessmentFixtureQuery
{
    public static function cleanup(string $request): void
    {
        BxDolDb::getInstance()->query("DELETE t,a,m FROM bx_assessments_tests t
            LEFT JOIN bx_assessments_attempts a ON a.test=t.id LEFT JOIN bx_assessments_messages m ON m.attempt=a.id
            WHERE t.request_id=:request", ['request' => $request]);
    }
}

#[Group('integration')]
class AssessmentsTest extends BxDolIntegrationTestCase
{
    private $module;
    private $db;
    private string $request;
    private int $teacher;
    private int $student;
    private array $params;

    protected function setUp(): void
    {
        parent::setUp();
        $this->params = $_GET;
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_assessments')) {
            $this->markTestSkipped('Assessments is not installed.');
        }
        $this->module = BxDolModule::getInstance('bx_assessments');
        $this->db = $this->module->_oDb;
        $this->request = bin2hex(random_bytes(16));
        $this->bxLoginAsAdmin();
        $this->teacher = (int)bx_get_logged_profile_id();
        $this->student = (int)BxDolProfile::getInstanceByAccount($this->bxAccount('user')->id())->id();
        $_GET = [];
    }

    protected function tearDown(): void
    {
        if (isset($this->request)) {
            AssessmentFixtureQuery::cleanup($this->request);
        }
        $_GET = $this->params;
        parent::tearDown();
    }

    private function login(string $kind): void
    {
        $this->bxBecomeGuest();
        $this->bxLoginAs($kind);
        BxDolService::cleanMemoryCache();
    }

    private function action(string $action, array $input = [])
    {
        $viewer = (int)bx_get_logged_profile_id();
        $data = $input + [
            'assessment_action' => $action, 'viewer' => (string)$viewer, 'csrf_token' => BxDolForm::getCsrfToken(),
            'test' => (string)($_GET['test'] ?? 0), 'request_id' => $this->request, 'revision' => '0',
            'student' => (string)$this->student,
        ];
        return (new ReflectionMethod($this->module, 'submit'))->invoke($this->module, $viewer, $data);
    }

    private function form(): array
    {
        return [
            'title' => 'Quiz <b>' . $this->request . '</b>', 'audience' => 'student',
            'target' => (string)$this->student, 'pass_mark' => '75',
            'questions' => [
                ['prompt' => 'Select even numbers', 'weight' => '3', 'type' => 'choice',
                    'options' => ['2', '3', '4'], 'correct' => ['0', '2']],
                ['prompt' => 'Why?', 'weight' => '2', 'type' => 'written'],
            ],
        ];
    }

    private function publish(array $params = []): int
    {
        $result = $this->action('publish', $params + $this->form());
        $this->assertIsArray($result, is_string($result) ? $result : '');
        $_GET = ['test' => (string)$result['test']];
        return $result['test'];
    }

    #[TestWith(['1', ['0', '2'], 1])]
    #[TestWith(['5', ['2', '0'], 5])]
    #[TestWith(['4', ['2'], 0])]
    #[TestWith(['3', ['1', '0', '2'], 0])]
    public function testExactSelectionsOnly(string $weight, array $answer, int $points): void
    {
        $form = $this->form();
        $form['questions'][0]['weight'] = $weight;
        $q = BxAssessmentsPaper::questions($form['questions']);
        $a = BxAssessmentsPaper::answers($q, [$answer, '0']);
        $this->assertSame([$points, 1], BxAssessmentsPaper::scores($q, $a, ['5','1']));
        $this->assertSame([], BxAssessmentsPaper::scores($q, $a, ['5','3']));
        $this->assertSame([], BxAssessmentsPaper::answers($q, [['0','0'],'Text']));
        $this->assertSame([], BxAssessmentsPaper::answers($q, [['3'],'Text']));
        $this->assertSame([], BxAssessmentsPaper::answers($q, [['0'],' ']));
    }

    #[TestWith([0, 'F', false])]
    #[TestWith([3, 'D', false])]
    #[TestWith([4, 'B', true])]
    #[TestWith([5, 'A', true])]
    public function testWeightedGrades(int $points, string $letter, bool $pass): void
    {
        $q = BxAssessmentsPaper::questions($this->form()['questions']);
        $grade = BxAssessmentsPaper::result($q, $points, 75);
        $this->assertSame($letter, $grade['letter']);
        $this->assertSame($pass, $grade['passed']);
        $this->assertEquals(20 * $points, $grade['percent']);
    }

    public function testCannotForgeOrReplayPublication(): void
    {
        $form = $this->form();
        $this->assertIsString($this->action('publish', ['viewer' => (string)$this->student] + $form));
        if (getParam('sys_security_form_token_enable') === 'on') {
            $this->assertIsString($this->action('publish', ['csrf_token' => 'invalid'] + $form));
        }
        foreach (['0','6','1.5', []] as $bad) {
            $invalid = $form;
            $invalid['questions'][0]['weight'] = $bad;
            $this->assertIsString($this->action('publish', $invalid));
        }
        $this->assertIsString($this->action('publish', ['target' => (string)$this->teacher] + $form));
        $id = $this->publish();
        $this->assertIsString($this->action('publish', $form));
        $this->assertFalse($this->db->feature($id, 1));
        $this->bxBecomeGuest();
        $this->assertFalse($this->module->serviceAssessments());
    }

    public function testReviewIsPrivateAndStaleGradingFails(): void
    {
        $id = $this->publish();
        $this->login('user');
        $html = $this->module->serviceAssessments();
        $this->assertStringContainsString('Select even numbers', $html);
        $this->assertStringNotContainsString('correct]', $html);
        $this->assertStringNotContainsString('<b>' . $this->request, $html);
        $data = ['answers' => [['2','0'], 'Private <b>answer</b>']];
        $this->assertIsArray($this->action('send', $data));
        $this->assertIsString($this->action('send', $data));
        $attempt = $this->db->attempt($id, $this->student, $this->teacher);
        $this->assertNotEmpty($attempt);
        $outsider = 4294967294;
        $this->assertSame([], $this->db->attempt($id, $this->student, $outsider));
        $this->assertIsString($this->action('release', ['revision' => '1', 'marks' => ['3','2']]));
        $this->assertIsArray($this->action('post', ['message' => 'Private note']));
        $this->assertIsString($this->action('post', ['message' => 'Replay']));
        $this->assertFalse($this->db->message($attempt['id'], $outsider, 'Other', bin2hex(random_bytes(16))));
        $this->assertSame([], $this->db->messages($attempt['id'], $outsider, 0, 5));
        $this->assertCount(1, $this->db->messages($attempt['id'], $this->teacher, 0, 5));
        $this->login('admin');
        $this->assertIsArray($this->action('return', ['revision' => '1']));
        $this->login('user');
        $this->assertIsArray($this->action('send', ['revision' => '2'] + $data));
        $this->login('admin');
        $this->assertIsString($this->action('release', ['revision' => '1', 'marks' => ['3','2']]));
        $this->assertIsString($this->action('release', ['revision' => '3', 'marks' => ['3','5']]));
        $this->assertIsArray($this->action('release', ['revision' => '3', 'marks' => ['0','1']]));
        $graded = $this->db->attempt($id, $this->student, $this->teacher);
        $this->assertEquals(4, $graded['points']);
        $this->assertSame('graded', $graded['state']);
        $this->assertNull($this->db->percentile($id, 4));
        $this->assertIsArray($this->action('close'));
        $this->assertIsString($this->action('return', ['revision' => '4']));
        $this->login('user');
        $this->assertStringContainsString('Private &lt;b&gt;answer&lt;/b&gt;', $this->module->serviceAssessments());
    }

    public function testFeatureOnlyPublicTestsAndClose(): void
    {
        $id = $this->publish(['target' => '0', 'audience' => 'public']);
        $this->assertIsArray($this->action('feature'));
        $this->assertEquals(1, $this->db->paper($id)['featured']);
        $this->assertIsArray($this->action('close'));
        $this->assertEquals(0, $this->db->paper($id)['featured']);
        $this->login('user');
        $this->assertIsString($this->action('send', ['answers' => [['2','0'],'No']]));
    }

    public function testRejectsInvalidEncodingBeforeStorage(): void
    {
        $form = $this->form();
        $this->assertSame('', BxAssessmentsPaper::text(chr(255), 20));
        $form['questions'][0]['options'][1] = chr(255);
        $this->assertIsString($this->action('publish', $form));
    }

    public function testRankCountsTiesOnlyAfterTenReleasedResults(): void
    {
        $id = $this->publish(['target' => '0', 'audience' => 'public']);
        foreach ([5, 3, 2, 5, 2, 3, 4, 1, 1, 4] as $index => $points) {
            $student = 4294967294 - $index;
            $this->assertTrue($this->db->submit($id, $student, '[]', 0));
            $attempt = $this->db->attempt($id, $student, $this->teacher);
            $this->assertNull($this->db->percentile($id, 3));
            $this->assertTrue($this->db->review($attempt['id'], $this->teacher, 1, [$points]));
        }
        $this->assertSame(60, $this->db->percentile($id, 3));
        $this->assertSame(100, $this->db->percentile($id, 5));
    }

    public function testProfileDeletionLeavesUnrelatedAndPublicTests(): void
    {
        $id = $this->publish(['audience' => 'public', 'target' => '0']);
        bx_import('Alerts', $this->module->_aModule);
        $handler = new BxAssessmentsAlerts();
        $handler->response(new BxDolAlerts('profile', 'delete', 0));
        $this->assertNotEmpty($this->db->paper($id));
        $student = 4294967294;
        $this->assertTrue($this->db->submit($id, $student, '[]', 0));
        $attempt = $this->db->attempt($id, $student, $this->teacher);
        $this->assertTrue($this->db->message($attempt['id'], $student, 'Private note', $this->request));
        $handler->response(new BxDolAlerts('profile', 'delete', $student));
        $this->assertSame([], $this->db->attempt($id, $student, $this->teacher));
        $this->assertNotEmpty($this->db->paper($id));
    }

    public function testLongPrivateRunHasAnOpaqueContinuation(): void
    {
        $fetch = function (int $cursor, bool $back, int $limit): array {
            $first = $cursor ? $cursor - 1 : 150;
            $items = [];
            for ($i = $first; $i > 0 && count($items) < $limit; $i--) {
                $items[] = ['id' => $i];
            }
            return $items;
        };
        $allow = fn($row) => $row['id'] === 1;
        $method = new ReflectionMethod($this->module, 'visiblePage');
        [$rows, $before, $after] = $method->invoke($this->module, $fetch, $allow);
        $this->assertSame([], $rows);
        $this->assertSame(0, $before);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/D', $after);
        $_GET['after'] = $after;
        [$rows, , $after] = $method->invoke($this->module, $fetch, $allow);
        $this->assertSame([['id' => 1]], $rows);
        $this->assertSame(0, $after);
    }

    public function testPageFillsAcrossHiddenResultsAndGoesBack(): void
    {
        $ids = [];
        $requests = [];
        try {
            for ($i = 0; $i < 40; $i++) {
                $request = bin2hex(random_bytes(16));
                $requests[] = $request;
                $hidden = $i >= 13;
                $id = $this->db->publish([
                    'teacher' => $this->teacher, 'title' => $this->request . '-' . $i . '-end',
                    'questions' => '[]', 'audience' => $hidden ? 'course' : 'student',
                    'target' => $hidden ? $this->teacher : $this->student,
                    'pass_mark' => 70, 'request_id' => $request,
                ]);
                $this->assertGreaterThan(0, $id);
                $ids[] = $id;
            }
            $this->login('user');
            $_GET = ['show' => 'assigned'];
            $first = $this->module->serviceAssessments();
            $this->assertSame(12, substr_count($first, $this->request));
            $this->assertStringContainsString('after=' . $ids[1], $first);
            $this->assertStringNotContainsString($this->request . '-13-end', $first);
            $_GET['after'] = (string)$ids[1];
            $second = $this->module->serviceAssessments();
            $this->assertSame(1, substr_count($second, $this->request));
            $this->assertStringContainsString('before=' . $ids[0], $second);
            $_GET = ['show' => 'assigned', 'before' => (string)$ids[0]];
            $this->assertSame($first, $this->module->serviceAssessments());
        } finally {
            foreach ($requests as $request) {
                AssessmentFixtureQuery::cleanup($request);
            }
        }
    }

    #[TestWith(['bx_groups', 'group_name'])]
    #[TestWith(['bx_spaces', 'space_name'])]
    #[TestWith(['bx_events', 'event_name'])]
    public function testCourseMembership(string $module, string $field): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName($module)) {
            $this->markTestSkipped('Course module is not installed.');
        }
        $data = [
            $field => 'Course ' . $this->request, 'allow_view_to' => BX_DOL_PG_ALL,
        ];
        if ($field === 'event_name') {
            $data['date_start'] = time() + 86400;
            $data['date_end'] = $data['date_start'] + 3600;
        }
        $result = bx_srv($module, 'entity_add_forcedly', [$this->teacher, $data]);
        $course = (int)($result['content']['profile_id'] ?? 0);
        $this->assertGreaterThan(0, $course);
        try {
            $profile = BxDolProfile::getInstance($course);
            if (!$profile->isActive()) {
                $profile->activate(BX_PROFILE_ACTION_AUTO, $course, false);
                BxDolDb::getInstance()->cleanMemoryAll();
                BxDolService::cleanMemoryCache();
                $this->assertTrue(BxDolProfile::getInstance($course, true)->isActive());
            }
            $this->publish(['audience' => 'course', 'target' => (string)$course]);
            $this->login('user');
            $members = BxDolConnection::getObjectInstance($module . '_fans');
            $this->assertStringNotContainsString('Select even numbers', $this->module->serviceAssessments());
            $this->assertFalse($this->module->serviceCourseTests($course));
            $members->addConnection($this->student, $course);
            $members->addConnection($course, $this->student);
            BxDolService::cleanMemoryCache();
            $this->assertStringContainsString('Select even numbers', $this->module->serviceAssessments());
            $this->assertStringContainsString('course=' . $course, $this->module->serviceCourseTests($course));
            $detail = $_GET;
            $_GET = ['show' => 'assigned', 'course' => (string)$course];
            $this->assertStringContainsString($this->request, $this->module->serviceAssessments());
            $members->removeConnection($this->student, $course);
            BxDolService::cleanMemoryCache();
            $this->assertFalse($this->module->serviceCourseTests($course));
            $this->assertStringNotContainsString($this->request, $this->module->serviceAssessments());
            $_GET = $detail;
            $this->assertIsString($this->action('send', ['answers' => [['2','0'],'No']]));
        } finally {
            $this->login('admin');
            BxDolModule::getInstance($module)->serviceDeleteEntity($result['content']['id']);
        }
    }

    public function testEmptyPageReversesAtTheVisibleBoundary(): void
    {
        $id = $this->publish();
        $this->login('user');
        $this->assertIsArray($this->action('send', ['answers' => [['2','0'], 'Test']]));
        $cursor = (string)$this->db->attempt($id, $this->student, $this->teacher)['id'];
        $this->login('admin');
        $params = ['test' => (string)$id];
        $label = _t('_bx_assessments_submitted');
        foreach (['after' => 'prev', 'before' => 'next'] as $direction => $link) {
            $_GET = [$direction => $cursor] + $params;
            $empty = $this->module->serviceAssessments();
            $this->assertStringNotContainsString($label, $empty);
            $this->assertSame(1, preg_match('/href="([^"]+)" rel="' . $link . '"/', $empty, $match));
            parse_str(parse_url(html_entity_decode($match[1]), PHP_URL_QUERY), $_GET);
            $this->assertStringContainsString($label, $this->module->serviceAssessments());
        }
    }

    public function testMalformedQuestionsAndMarks(): void
    {
        $this->assertSame([], BxAssessmentsPaper::questions(['foo']));
        $questions = [['options' => [], 'weight' => 5]];
        $this->assertSame([], BxAssessmentsPaper::scores($questions, ['Answer'], '5'));
    }
}
