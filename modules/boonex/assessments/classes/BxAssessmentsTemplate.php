<?php defined('BX_DOL') or die('hack attempt');

class BxAssessmentsTemplate extends BxDolModuleTemplate
{
    private function text($value): string
    {
        return is_scalar($value) ? htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '';
    }

    private function name(int $profile): string
    {
        return $this->text(BxDolProfile::getInstanceMagic($profile)->getDisplayName());
    }

    public function link(array $params): string
    {
        $url = bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=assessments'));
        return bx_append_url_params($url, $params);
    }

    private function pages(array $params, array $previous, array $next): string
    {
        return $this->parseHtmlByName('navigation.html', [
            'bx_if:back' => ['condition' => (bool)$previous, 'content' => [
                'url' => $this->text($this->link($params + $previous)), 'label' => _t('_bx_assessments_previous'),
            ]],
            'bx_if:next' => ['condition' => (bool)$next, 'content' => [
                'url' => $this->text($this->link($params + $next)), 'label' => _t('_bx_assessments_next'),
            ]],
        ]);
    }

    private function fields(int $viewer, int $test = 0, array $attempt = []): string
    {
        return $this->parseHtmlByName('fields.html', [
            'viewer' => $viewer, 'test' => $test, 'student' => $attempt['student'] ?? 0,
            'revision' => $attempt['revision'] ?? 0, 'request' => bin2hex(random_bytes(16)),
            'token' => BxDolForm::getCsrfToken(),
        ]);
    }

    public function page(array $views, string $active, string $body, string $error): string
    {
        $links = [];
        foreach ($views as $view) {
            $links[] = ['url' => $this->text($this->link(['show' => $view])),
                'current' => $active === $view ? 'page' : 'false', 'label' => _t('_bx_assessments_' . $view)];
        }
        return $this->parseHtmlByName('assessments.html', [
            'bx_repeat:views' => $links, 'body' => $body, 'message' => $error ? MsgBox(_t($error)) : '',
        ]);
    }

    private function links(array $items, array $params, int|string $before, int|string $after): string
    {
        $reverse = $items ? [] : ['include' => 1];
        return $this->parseHtmlByName('links.html', [
            'bx_repeat:items' => $items, 'pages' => $this->pages($params,
                $before ? ['before' => $before] + $reverse : [],
                $after ? ['after' => $after] + $reverse : []),
            'empty' => $items ? '' : MsgBox(_t('_bx_assessments_empty')),
        ]);
    }

    public function courseLink(int $course): string
    {
        return $this->parseHtmlByName('course.html', [
            'url' => $this->text($this->link(['show' => 'assigned', 'course' => $course])),
        ]);
    }

    public function directory(string $view, int $course, array $rows, int|string $before, int|string $after): string
    {
        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'title' => $this->text($row['title']), 'url' => $this->text($this->link(['test' => $row['id']])),
                'meta' => $this->name($row['teacher']), 'note' => $row['closed'] ? _t('_bx_assessments_closed') : '',
            ];
        }
        $params = ['show' => $view];
        if ($course) {
            $params['course'] = $course;
        }
        return $this->links($items, $params, $before, $after);
    }

    public function inbox(array $test, array $rows, int|string $before, int|string $after): string
    {
        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'title' => $this->name($row['student']), 'note' => '',
                'url' => $this->text($this->link(['test' => $test['id'], 'student' => $row['student']])),
                'meta' => _t('_bx_assessments_' . $row['state']),
            ];
        }
        return $this->parseHtmlByName('inbox.html', [
            'links' => $this->links($items, ['test' => $test['id']], $before, $after),
        ]);
    }

    public function setup(): string
    {
        return $this->parseHtmlByName('setup.html', [
            'max' => BxAssessmentsPaper::MAX_QUESTIONS, 'uid' => bin2hex(random_bytes(6)),
            'bx_if:plain' => ['condition' => isset($_GET['i']), 'content' => []],
        ]);
    }

    public function editor(int $viewer, string $audience, array $targets, int $count, array $data): string
    {
        $options = [];
        foreach ($targets as $id) {
            $options[] = ['id' => $id, 'name' => $this->name($id),
                'selected' => (string)$id === ($data['target'] ?? '') ? 'selected' : ''];
        }
        $questions = [];
        $uid = bin2hex(random_bytes(6));
        for ($i = 0; $i < $count; $i++) {
            $raw = $data['questions'][$i] ?? [];
            $questions[] = $this->question($uid, $i, is_array($raw) ? $raw : []);
        }
        return $this->parseHtmlByName('editor.html', [
            'fields' => $this->fields($viewer), 'uid' => $uid, 'audience' => $audience,
            'title' => $this->text($data['title'] ?? ''), 'pass' => $this->text($data['pass_mark'] ?? '60'),
            'bx_if:direct' => ['condition' => (bool)$options, 'content' => ['uid' => $uid, 'bx_repeat:targets' => $options]],
            'bx_if:public' => ['condition' => !$options, 'content' => []],
            'questions' => implode('', $questions),
        ]);
    }

    private function question(string $uid, int $i, array $raw): string
    {
        $options = [];
        $selected = is_array($raw['correct'] ?? null) ? $raw['correct'] : [];
        for ($k = 0; $k < BxAssessmentsPaper::MAX_OPTIONS; $k++) {
            $options[] = [
                'uid' => $uid, 'i' => $i, 'k' => $k, 'option' => _t('_bx_assessments_option', $k + 1),
                'correct' => _t('_bx_assessments_correct', $k + 1),
                'text' => $this->text($raw['options'][$k] ?? ''),
                'checked' => in_array((string)$k, $selected, true) ? 'checked' : '',
            ];
        }
        return $this->parseHtmlByName('question.html', [
            'uid' => $uid, 'i' => $i, 'label' => _t('_bx_assessments_question', $i + 1),
            'prompt' => $this->text($raw['prompt'] ?? ''), 'weight' => $this->text($raw['weight'] ?? '1'),
            'choice' => ($raw['type'] ?? '') === 'choice' ? 'selected' : '', 'bx_repeat:options' => $options,
        ]);
    }

    public function detail(int $viewer, array $test, string $body, bool $owner, bool $feature): string
    {
        $fields = ($owner || $feature) && !$test['closed'] ? $this->fields($viewer, $test['id']) : '';
        $action = $test['featured'] ? 'unfeature' : 'feature';
        return $this->parseHtmlByName('detail.html', [
            'title' => $this->text($test['title']), 'teacher' => $this->name($test['teacher']), 'body' => $body,
            'closed' => $test['closed'] ? _t('_bx_assessments_closed') : '',
            'bx_if:close' => ['condition' => $owner && !$test['closed'], 'content' => ['fields' => $fields]],
            'bx_if:feature' => ['condition' => $feature, 'content' => [
                'fields' => $fields, 'action' => $action, 'label' => _t('_bx_assessments_' . $action),
            ]],
        ]);
    }

    public function answer(int $viewer, array $test, array $attempt, array $data): string
    {
        $answers = $attempt ? json_decode($attempt['answers'], true) : [];
        $questions = [];
        $uid = bin2hex(random_bytes(6));
        foreach (json_decode($test['questions'], true) as $i => $question) {
            $current = $data['answers'][$i] ?? $answers[$i] ?? '';
            $values = is_array($current) ? array_filter($current, 'is_scalar') : [];
            $options = [];
            foreach ($question['options'] as $key => $label) {
                $options[] = [
                    'uid' => $uid, 'i' => $i, 'key' => $key, 'label' => $this->text($label),
                    'checked' => in_array((string)$key, array_map('strval', $values), true) ? 'checked' : '',
                ];
            }
            $questions[] = $this->parseHtmlByName('response.html', [
                'prompt' => $this->text($question['prompt']), 'weight' => $question['weight'],
                'bx_repeat:options' => $options,
                'bx_if:written' => ['condition' => !$options, 'content' => [
                    'uid' => $uid, 'i' => $i, 'value' => $this->text($current),
                ]],
            ]);
        }
        return $this->parseHtmlByName('answer.html', [
            'fields' => $this->fields($viewer, $test['id'], $attempt), 'questions' => implode('', $questions),
            'status' => $attempt ? _t('_bx_assessments_returned') : '',
        ]);
    }

    private function grade(array $questions, int $points, int $pass, ?int $rank): string
    {
        $result = BxAssessmentsPaper::result($questions, $points, $pass);
        return $this->parseHtmlByName('grade.html', [
            'points' => _t('_bx_assessments_points', $points, $result['total']),
            'grade' => _t('_bx_assessments_grade', round($result['percent'], 2), $result['letter']),
            'passed' => _t($result['passed'] ? '_bx_assessments_passed' : '_bx_assessments_failed'),
            'percentile' => $rank === null ? '' : _t('_bx_assessments_percentile', $rank),
        ]);
    }

    public function review(int $viewer, array $test, array $attempt, ?int $rank): string
    {
        $teacher = $viewer === (int)$test['teacher'];
        $release = $teacher && $attempt['state'] === 'submitted';
        $return = $teacher && !$test['closed'] && $attempt['state'] !== 'returned';
        $questions = json_decode($test['questions'], true);
        $answers = json_decode($attempt['answers'], true);
        $scores = json_decode($attempt['scores'], true);
        $items = [];
        $uid = bin2hex(random_bytes(6));
        foreach ($questions as $i => $question) {
            $value = $answers[$i];
            $choice = (bool)$question['options'];
            if ($choice) {
                $value = implode(', ', array_map(fn($k) => $question['options'][$k], $value));
            }
            $score = $scores[$i] ?? null;
            if ($choice && $release) {
                $score = $answers[$i] === $question['correct'] ? $question['weight'] : 0;
            }
            $items[] = $this->parseHtmlByName('mark.html', [
                'prompt' => $this->text($question['prompt']), 'answer' => $this->text($value),
                'score' => $score === null ? '' : _t('_bx_assessments_points', $score, $question['weight']),
                'bx_if:mark' => ['condition' => !$choice && $release, 'content' => [
                    'uid' => $uid, 'i' => $i, 'weight' => $question['weight'],
                    'label' => _t('_bx_assessments_award', $question['weight']),
                ]],
            ]);
        }
        return $this->parseHtmlByName('review.html', [
            'student' => $this->name($attempt['student']), 'status' => _t('_bx_assessments_' . $attempt['state']),
            'grade' => $scores ? $this->grade($questions, $attempt['points'], $test['pass_mark'], $rank) : '',
            'items' => implode('', $items), 'fields' => $release || $return ? $this->fields($viewer, $test['id'], $attempt) : '',
            'bx_if:release' => ['condition' => $release, 'content' => []],
            'bx_if:return' => ['condition' => $return, 'content' => []],
        ]);
    }

    public function discussion(int $viewer, array $test, array $attempt, array $rows, int $page, bool $more): string
    {
        $items = [];
        foreach ($rows as $row) {
            $items[] = ['author' => $this->name($row['author']), 'message' => $this->text($row['message']),
                'when' => bx_time_js($row['created'], BX_FORMAT_DATE_TIME)];
        }
        return $this->parseHtmlByName('discussion.html', [
            'fields' => $this->fields($viewer, $test['id'], $attempt), 'bx_repeat:messages' => $items,
            'uid' => bin2hex(random_bytes(6)),
            'pages' => $this->pages(['test' => $test['id'], 'student' => $attempt['student']],
                $page ? ['p' => $page - 1] : [], $more ? ['p' => $page + 1] : []),
        ]);
    }
}
