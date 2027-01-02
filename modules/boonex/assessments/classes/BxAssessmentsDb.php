<?php defined('BX_DOL') or die('hack attempt');

class BxAssessmentsDb extends BxDolModuleDb
{
    private function seek(string $column, int $cursor, bool $back, int $limit): string
    {
        $op = $back ? '>' : '<';
        $order = $back ? 'ASC' : 'DESC';
        $seek = $cursor ? "AND $column $op $cursor" : '';
        return "$seek ORDER BY $column $order LIMIT $limit";
    }

    public function directory(string $view, int $viewer, int $course, int $cursor, bool $back, int $limit): array
    {
        $params = [];
        $join = '';
        if ($view === 'attempted' || $view === 'completed') {
            $join = 'JOIN bx_assessments_attempts a ON a.test=t.id AND a.student=:student';
            $params['student'] = $viewer;
        }
        if ($view === 'mine' || $view === 'assigned') {
            $params['viewer'] = $viewer;
        }
        $where = match ($view) {
            'mine' => 't.teacher=:viewer',
            'assigned' => "t.closed=0 AND ((t.audience='student' AND t.target=:viewer) OR t.audience='course')",
            'attempted' => "a.state<>'graded'",
            'completed' => "a.state='graded'",
            'public' => "t.closed=0 AND t.audience='public'",
            'featured' => "t.closed=0 AND t.audience='public' AND t.featured=1",
        };
        if ($course) {
            $where .= " AND t.audience='course' AND t.target=:course";
            $params['course'] = $course;
        }
        $seek = $this->seek('t.id', $cursor, $back, $limit);
        return $this->getAll("SELECT t.id,t.title,t.teacher,t.audience,t.target,t.closed FROM bx_assessments_tests t
            $join WHERE $where $seek", $params);
    }

    public function publish(array $data): int
    {
        if (!$this->query("INSERT IGNORE INTO bx_assessments_tests (teacher,title,questions,audience,target,pass_mark,request_id)
            VALUES (:teacher,:title,:questions,:audience,:target,:pass_mark,:request_id)", $data)) {
            return 0;
        }
        return (int)$this->lastId();
    }

    public function paper(int $id): array
    {
        return $this->getRow("SELECT * FROM bx_assessments_tests WHERE id=:id", compact('id')) ?: [];
    }

    public function feature(int $id, int $featured): bool
    {
        return (bool)$this->query("UPDATE bx_assessments_tests SET featured=:featured
            WHERE id=:id AND audience='public' AND closed=0", compact('id', 'featured'));
    }

    public function close(int $id, int $teacher): bool
    {
        return (bool)$this->query("UPDATE bx_assessments_tests SET closed=1,featured=0
            WHERE id=:id AND teacher=:teacher AND closed=0", compact('id', 'teacher'));
    }

    public function submissions(int $test, int $teacher, int $cursor, bool $back, int $limit): array
    {
        $seek = $this->seek('a.id', $cursor, $back, $limit);
        return $this->getAll("SELECT a.id,a.student,a.state FROM bx_assessments_attempts a JOIN bx_assessments_tests t
            ON a.test=t.id WHERE a.test=:test AND t.teacher=:teacher $seek",
            compact('test', 'teacher'));
    }

    public function attempt(int $test, int $student, int $viewer): array
    {
        return $this->getRow("SELECT a.* FROM bx_assessments_attempts a JOIN bx_assessments_tests t ON a.test=t.id
            WHERE a.test=:test AND a.student=:student AND (t.teacher=:viewer OR a.student=:self)",
            compact('test', 'student', 'viewer') + ['self' => $viewer]) ?: [];
    }

    public function submit(int $test, int $student, string $answers, int $revision): bool
    {
        $params = compact('test', 'student', 'answers');
        if ($revision === 0) {
            return (bool)$this->query("INSERT IGNORE INTO bx_assessments_attempts (test,student,answers,scores)
                SELECT id,:student,:answers,'[]' FROM bx_assessments_tests
                WHERE id=:test AND closed=0 AND teacher<>:viewer", $params + ['viewer' => $student]);
        }
        return (bool)$this->query("UPDATE bx_assessments_attempts a JOIN bx_assessments_tests t ON t.id=a.test
            SET a.answers=:answers,a.state='submitted',a.revision=a.revision+1
            WHERE a.test=:test AND a.student=:student AND a.state='returned' AND a.revision=:revision AND t.closed=0",
            $params + ['revision' => $revision]);
    }

    public function review(int $id, int $teacher, int $revision, array $scores): bool
    {
        $state = $scores ? 'graded' : 'returned';
        $condition = $scores ? "a.state='submitted'" : "a.state IN ('graded','submitted') AND t.closed=0";
        return (bool)$this->query("UPDATE bx_assessments_attempts a JOIN bx_assessments_tests t ON t.id=a.test
            SET a.scores=:marks,a.points=:points,a.state=:state,a.revision=a.revision+1
            WHERE a.id=:id AND t.teacher=:teacher AND a.revision=:revision AND $condition",
            compact('id', 'teacher', 'revision', 'state') + ['marks' => json_encode($scores), 'points' => array_sum($scores)]);
    }

    public function percentile(int $test, int $points): ?int
    {
        $rank = $this->getOne("SELECT ROUND(100*SUM(points<=:points)/COUNT(*)) FROM bx_assessments_attempts
            WHERE test=:test AND state='graded' HAVING COUNT(*)>=10", compact('test', 'points'));
        return is_numeric($rank) ? (int)$rank : null;
    }

    public function messages(int $attempt, int $viewer, int $offset, int $limit): array
    {
        return $this->getAll("SELECT m.author,m.message,m.created FROM bx_assessments_messages m
            JOIN bx_assessments_attempts a ON m.attempt=a.id JOIN bx_assessments_tests t ON t.id=a.test
            WHERE m.attempt=:attempt AND (a.student=:student OR t.teacher=:teacher)
            ORDER BY m.id DESC LIMIT $offset,$limit", ['attempt' => $attempt, 'student' => $viewer, 'teacher' => $viewer]);
    }

    public function message(int $attempt, int $author, string $message, string $request): bool
    {
        return (bool)$this->query("INSERT IGNORE INTO bx_assessments_messages (attempt,author,message,created,request_id)
            SELECT a.id,:author,:message,UNIX_TIMESTAMP(),:request FROM bx_assessments_attempts a
            JOIN bx_assessments_tests t ON t.id=a.test WHERE a.id=:attempt AND (a.student=:student OR t.teacher=:teacher)",
            compact('attempt', 'author', 'message', 'request') + ['student' => $author, 'teacher' => $author]);
    }

    public function removeProfile(int $profile): void
    {
        if ($profile <= 0) {
            return;
        }
        $this->query("DELETE t,a,m FROM bx_assessments_tests t
            LEFT JOIN bx_assessments_attempts a ON a.test=t.id LEFT JOIN bx_assessments_messages m ON m.attempt=a.id
            WHERE t.teacher=:teacher OR t.target=:target", ['teacher' => $profile, 'target' => $profile]);
        $this->query("DELETE a,m FROM bx_assessments_attempts a LEFT JOIN bx_assessments_messages m ON m.attempt=a.id
            WHERE a.student=:student", ['student' => $profile]);
    }
}
