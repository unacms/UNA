<?php defined('BX_DOL') or die('hack attempt');

class BxAssessmentsModule extends BxDolModule
{
    private const MAX_BATCHES = 6;
    private const LIMIT = 12;
    private const DENIED = '_bx_assessments_unavailable';
    private const INVALID = '_bx_assessments_invalid';

    public function __construct($module)
    {
        parent::__construct($module);
        bx_import('Paper', $module);
    }

    public function serviceAssessments()
    {
        if (bx_is_api() || !isMember()) {
            return false;
        }
        $viewer = (int)bx_get_logged_profile_id();
        if (!$this->profile($viewer)) {
            return false;
        }
        if (!headers_sent()) {
            header('Cache-Control: private, no-store');
        }
        $this->_oTemplate->addCss('assessments.css');
        $error = '';
        if (isset($_POST['assessment_action'])) {
            $result = $this->submit($viewer, $_POST);
            if (is_array($result)) {
                header('Location: ' . $this->_oTemplate->link($result), true, 303);
                exit;
            }
            $error = $result;
        }

        $views = ['public', 'featured', 'assigned', 'attempted', 'completed', 'mine'];
        if ($this->allowed($viewer, 'create assessments')) {
            $views[] = 'new';
        }
        $view = $_GET['show'] ?? 'public';
        if (!in_array($view, $views, true)) {
            $view = 'public';
        }
        $page = max(0, BxAssessmentsPaper::number($_GET['p'] ?? '0', 100000));
        if (isset($_GET['test'])) {
            $view = '';
            $body = $this->detail($viewer, $page, $view);
        } elseif ($view === 'new') {
            $body = $this->create($viewer);
        } else {
            $course = $view === 'assigned' && isset($_GET['course']) ? BxAssessmentsPaper::number($_GET['course']) : 0;
            $body = $course && !$this->course($course, $viewer, false)
                ? MsgBox(_t(self::DENIED)) : $this->directory($viewer, $view, $course);
        }
        return $this->_oTemplate->page($views, $view, $body, $error);
    }

    private function profile(int $id)
    {
        $profile = $id > 0 ? BxDolProfile::getInstance($id) : null;
        return $profile && $profile->isActive() ? $profile : null;
    }

    private function allowed(int $viewer, string $action): bool
    {
        return checkActionModule($viewer, $action, $this->_aModule['name'])[CHECK_ACTION_RESULT] === CHECK_ACTION_RESULT_ALLOWED;
    }

    private function contact(int $id): bool
    {
        $profile = $this->profile($id);
        return $profile && $profile->checkAllowedProfileView() === CHECK_ACTION_RESULT_ALLOWED
            && $profile->checkAllowedProfileContact() === CHECK_ACTION_RESULT_ALLOWED;
    }

    private function course(int $id, int $viewer, bool $admin): bool
    {
        $profile = $this->profile($id);
        if (!$profile || $profile->checkAllowedProfileView() !== CHECK_ACTION_RESULT_ALLOWED) {
            return false;
        }
        $module = $profile->getModule();
        $query = BxDolModuleQuery::getInstance();
        $method = $admin ? 'is_admin' : 'is_fan';
        return $query->isEnabledByName($module) && $query->isModuleContext($module)
            && BxDolRequest::serviceExists($module, $method) && bx_srv($module, $method, [$id, $viewer]);
    }

    private function target(string $audience, int $id, int $viewer): bool
    {
        return match ($audience) {
            'public' => $id === 0,
            'student' => $id !== $viewer && $this->contact($id)
                && BxDolModuleQuery::getInstance()->isModuleProfile($this->profile($id)->getModule()),
            'course' => $this->course($id, $viewer, true),
            default => false,
        };
    }

    private function access(array $test, int $viewer): bool
    {
        if (!$test) {
            return false;
        }
        $teacher = (int)$test['teacher'];
        $target = (int)$test['target'];
        if ($teacher === $viewer) {
            return $test['audience'] !== 'course' || $this->course($target, $viewer, true);
        }
        if (!$this->contact($teacher)) {
            return false;
        }
        return match ($test['audience']) {
            'student' => $target === $viewer,
            'course' => $this->course($target, $viewer, false) && $this->course($target, $teacher, true),
            'public' => true,
            default => false,
        };
    }

    // Course pages can be cached. Keep test titles and all private data on the uncached directory.
    public function serviceCourseTests($profile_id)
    {
        $viewer = (int)bx_get_logged_profile_id();
        $course = is_scalar($profile_id) ? BxAssessmentsPaper::number((string)$profile_id) : 0;
        if (bx_is_api() || !$this->profile($viewer) || !$this->course($course, $viewer, false)) {
            return false;
        }
        return $this->_oTemplate->courseLink($course);
    }

    // Never expose an inaccessible test or submission ID in the continuation link.
    private function continuation(int $cursor): string
    {
        $session = BxDolSession::getInstance();
        $cursors = $session->getValue('bx_assessments_cursors') ?: [];
        $token = bin2hex(random_bytes(16));
        $cursors[$token] = $cursor;
        $session->setValue('bx_assessments_cursors', array_slice($cursors, -12, null, true));
        return $token;
    }

    private function visiblePage(callable $fetch, callable $accept): array
    {
        $back = isset($_GET['before']);
        $key = $_GET[$back ? 'before' : 'after'] ?? '0';
        $cursor = max(0, BxAssessmentsPaper::number($key));
        if (is_string($key) && preg_match('/^[a-f0-9]{32}$/D', $key)) {
            $cursor = BxDolSession::getInstance()->getValue('bx_assessments_cursors')[$key] ?? 0;
        }
        $back = $back && $cursor;
        $hasOther = $cursor > 0;
        // Reverse an empty page inclusively, keeping subsequent batch comparisons strict.
        if ($hasOther && ($_GET['include'] ?? '') === '1') {
            $cursor += $back ? -1 : 1;
        }
        $items = [];
        $remaining = self::MAX_BATCHES;
        $limit = self::LIMIT * 2;
        do {
            $rows = $fetch($cursor, $back, $limit);
            $ids = array_merge(array_column($rows, 'teacher'), array_column($rows, 'target'), array_column($rows, 'student'));
            BxDolProfileQuery::getInstance()->primeInfos(array_unique(array_filter($ids)));
            foreach ($rows as $row) {
                $cursor = (int)$row['id'];
                if ($accept($row)) {
                    $items[] = $row;
                    if (count($items) > self::LIMIT) {
                        break 2;
                    }
                }
            }
        } while (count($rows) === $limit && --$remaining);

        $more = count($items) > self::LIMIT;
        $items = array_slice($items, 0, self::LIMIT);
        if ($back) {
            $items = array_reverse($items);
        }
        $before = ($back ? $more : $hasOther) ? ($items[0]['id'] ?? $key) : 0;
        $after = ($back ? $hasOther : $more) ? ($items[count($items) - 1]['id'] ?? $key) : 0;
        if (!$remaining) {
            if ($back) {
                $before = $this->continuation($cursor);
            } else {
                $after = $this->continuation($cursor);
            }
        }
        return [$items, $before, $after];
    }

    private function directory(int $viewer, string $view, int $course): string
    {
        $access = [];
        $visible = function ($row) use ($viewer, $view, &$access) {
            if ($view === 'assigned' && (int)$row['teacher'] === $viewer) {
                return false;
            }
            $key = [$row['teacher'], $row['audience'], $row['target']];
            return $access[implode('-', $key)] ??= $this->access($row, $viewer);
        };
        $fetch = fn($cursor, $back, $limit) => $this->_oDb->directory($view, $viewer, $course, $cursor, $back, $limit);
        return $this->_oTemplate->directory($view, $course, ...$this->visiblePage($fetch, $visible));
    }

    private function create(int $viewer): string
    {
        $audience = $_GET['audience'] ?? '';
        $count = BxAssessmentsPaper::number($_GET['count'] ?? null, BxAssessmentsPaper::MAX_QUESTIONS);
        $term = BxAssessmentsPaper::text($_GET['term'] ?? '', 80);
        if ($count < 1 || !in_array($audience, ['public','student','course'], true)) {
            return $this->_oTemplate->setup();
        }
        $targets = [];
        if ($audience !== 'public') {
            $search = $audience === 'course' ? 'contexts_search' : 'profiles_search';
            $rows = $term !== '' ? bx_srv('system', $search, [$term, self::LIMIT], 'TemplServiceProfiles') : [];
            foreach ($rows as $row) {
                $id = (int)($row['value'] ?? 0);
                if ($this->target($audience, $id, $viewer)) {
                    $targets[$id] = $id;
                }
            }
            if (!$targets) {
                return MsgBox(_t('_bx_assessments_none')) . $this->_oTemplate->setup();
            }
        }
        return $this->_oTemplate->editor($viewer, $audience, $targets, $count, $_POST);
    }

    private function detail(int $viewer, int $page, string &$view): string
    {
        $test = $this->_oDb->paper(BxAssessmentsPaper::number($_GET['test']));
        if (!$this->access($test, $viewer)) {
            return MsgBox(_t(self::DENIED));
        }
        $owner = (int)$test['teacher'] === $viewer;
        $view = $owner ? 'mine' : ($test['audience'] === 'public' ? 'public' : 'assigned');
        $student = isset($_GET['student']) ? BxAssessmentsPaper::number($_GET['student']) : $viewer;
        if ($owner && $student === $viewer) {
            $body = $this->inbox($test, $viewer);
        } else {
            $body = $this->work($test, $student, $viewer, $page, $view);
        }
        $feature = !$test['closed'] && $test['audience'] === 'public' && $this->allowed($viewer, 'feature assessments');
        return $this->_oTemplate->detail($viewer, $test, $body, $owner, $feature);
    }

    private function inbox(array $test, int $teacher): string
    {
        $fetch = fn($cursor, $back, $limit) => $this->_oDb->submissions($test['id'], $teacher, $cursor, $back, $limit);
        $visible = fn($row) => $this->contact($row['student']);
        return $this->_oTemplate->inbox($test, ...$this->visiblePage($fetch, $visible));
    }

    private function work(array $test, int $student, int $viewer, int $page, string &$view): string
    {
        $attempt = $this->_oDb->attempt($test['id'], $student, $viewer);
        if ($student !== $viewer && (!$attempt || !$this->contact($student))) {
            return MsgBox(_t(self::DENIED));
        }
        if (!$attempt) {
            return $test['closed'] ? '' : $this->_oTemplate->answer($viewer, $test, [], $_POST);
        }

        if ($student === $viewer) {
            $view = $attempt['state'] === 'graded' ? 'completed' : 'attempted';
        }
        if ($attempt['state'] === 'returned' && $student === $viewer && !$test['closed']) {
            $body = $this->_oTemplate->answer($viewer, $test, $attempt, $_POST);
        } else {
            $rank = $attempt['state'] === 'graded' ? $this->_oDb->percentile($test['id'], $attempt['points']) : null;
            $body = $this->_oTemplate->review($viewer, $test, $attempt, $rank);
        }
        $messages = $this->_oDb->messages($attempt['id'], $viewer, $page * self::LIMIT, self::LIMIT + 1);
        return $body . $this->_oTemplate->discussion($viewer, $test, $attempt,
            array_slice($messages, 0, self::LIMIT), $page, count($messages) > self::LIMIT);
    }

    private function submit(int $viewer, array $data)
    {
        $token = $data['csrf_token'] ?? null;
        if (BxAssessmentsPaper::number($data['viewer'] ?? null) !== $viewer
            || !is_string($token) || !BxDolForm::isCsrfTokenValid($token)) {
            return self::DENIED;
        }
        if ($data['assessment_action'] === 'publish') {
            return $this->publish($viewer, $data);
        }
        $id = BxAssessmentsPaper::number($data['test'] ?? null);
        $test = $this->_oDb->paper($id);
        if (!$this->access($test, $viewer)) {
            return self::DENIED;
        }
        $owner = (int)$test['teacher'] === $viewer;
        $action = $data['assessment_action'];
        if ($action === 'close' && $owner && $this->_oDb->close($id, $viewer)) {
            return ['test' => $id];
        }
        if (in_array($action, ['feature', 'unfeature'], true) && $this->allowed($viewer, 'feature assessments')
            && $this->_oDb->feature($id, (int)($action === 'feature'))) {
            return ['test' => $id];
        }
        $revision = BxAssessmentsPaper::number($data['revision'] ?? null);
        if ($action === 'send' && !$owner && !$test['closed'] && $revision >= 0) {
            $answers = BxAssessmentsPaper::answers(json_decode($test['questions'], true), $data['answers'] ?? null);
            if (!$answers) {
                return '_bx_assessments_missing';
            }
            return $this->_oDb->submit($id, $viewer, json_encode($answers, JSON_THROW_ON_ERROR), $revision)
                ? ['test' => $id] : self::DENIED;
        }
        $student = BxAssessmentsPaper::number($data['student'] ?? null);
        $attempt = $this->_oDb->attempt($id, $student, $viewer);
        if (!$attempt || ($owner && !$this->contact($student))) {
            return self::DENIED;
        }
        $back = ['test' => $id, 'student' => $student];
        if ($action === 'post') {
            $message = BxAssessmentsPaper::text($data['message'] ?? '', 2000);
            $request = $this->request($data);
            return $message !== '' && $request && $this->_oDb->message($attempt['id'], $viewer, $message, $request)
                ? $back : self::DENIED;
        }
        if (!$owner || !in_array($action, ['return', 'release'], true)) {
            return self::DENIED;
        }
        $marks = [];
        if ($action === 'release') {
            $marks = BxAssessmentsPaper::scores(json_decode($test['questions'], true),
                json_decode($attempt['answers'], true), $data['marks'] ?? null);
            if (!$marks) {
                return '_bx_assessments_mark';
            }
        }
        return $this->_oDb->review($attempt['id'], $viewer, $revision, $marks) ? $back : self::DENIED;
    }

    private function request(array $data): string
    {
        $key = $data['request_id'] ?? '';
        return is_string($key) && preg_match('/^[a-f0-9]{32}$/D', $key) ? $key : '';
    }

    private function publish(int $viewer, array $data)
    {
        $title = BxAssessmentsPaper::text($data['title'] ?? null, 160);
        $questions = BxAssessmentsPaper::questions($data['questions'] ?? null);
        $pass = BxAssessmentsPaper::number($data['pass_mark'] ?? null, 100);
        $target = BxAssessmentsPaper::number($data['target'] ?? null);
        $audience = $data['audience'] ?? null;
        $request = $this->request($data);
        if (!$this->allowed($viewer, 'create assessments') || !$questions || !$request || $title === ''
            || $pass < 1 || !is_string($audience) || !$this->target($audience, $target, $viewer)) {
            return self::INVALID;
        }
        $id = $this->_oDb->publish(['teacher' => $viewer, 'title' => $title,
            'questions' => json_encode($questions, JSON_THROW_ON_ERROR), 'audience' => $audience,
            'target' => $target, 'pass_mark' => $pass, 'request_id' => $request]);
        return $id ? ['test' => $id] : self::DENIED;
    }
}
