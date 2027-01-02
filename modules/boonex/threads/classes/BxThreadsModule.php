<?php defined('BX_DOL') or die('hack attempt');

class BxThreadsModule extends BxDolModule
{
    private const LIMIT = 20;
    private const CHANGED = '_bx_threads_changed';

    public function serviceThreads()
    {
        if (!isMember() || bx_is_api()) {
            return false;
        }
        $viewer = (int)bx_get_logged_profile_id();
        $profile = $viewer ? BxDolProfile::getInstance($viewer) : null;
        if (!$profile || !$profile->isActive()) {
            return false;
        }
        if (!headers_sent()) {
            header('Cache-Control: private, no-store');
        }
        $this->_oTemplate->addCss('threads.css');
        $error = '';
        if (isset($_POST['thread_action'])) {
            $result = $this->submit($viewer, $_POST);
            if (is_int($result)) {
                header('Location: ' . $this->_oTemplate->link($result), true, 303);
                exit;
            }
            $error = $result;
        }
        $id = $this->id($_GET['post'] ?? '');
        $focus = $id ? $this->_oDb->post($id) : [];
        if (isset($_GET['post']) && !$this->accessible($focus, $viewer)) {
            return MsgBox(_t('_bx_threads_unavailable'));
        }
        $mode = $_GET['mode'] ?? '';
        $own = $focus && !$focus['deleted'] && (int)$focus['author'] === $viewer;
        $action = '';
        if (!$id && $this->allowed($viewer, 'create threads')) {
            $action = 'publish';
        } elseif ($own && in_array($mode, ['edit', 'remove'], true)) {
            $action = $mode;
        } elseif ($id && $this->replyAllowed($focus, $viewer)) {
            $action = 'reply';
        }
        $form = $action ? $this->_oTemplate->composer($viewer, $action, $focus, $error === '_bx_threads_invalid' ? $_POST : []) : '';
        $parent = !empty($focus['parent_id']) ? $this->_oDb->post($focus['parent_id']) : [];
        if (!$this->visible($parent, $viewer)) {
            $parent = [];
        }
        $feed = $this->feed($id, $viewer);
        return $this->_oTemplate->page($viewer, $focus, $parent, $form, $feed, $error);
    }

    private function id($value): int
    {
        return is_string($value) && preg_match('/^[1-9][0-9]{0,9}$/D', $value) && (int)$value <= 4294967295 ? (int)$value : 0;
    }

    private function allowed(int $viewer, string $action): bool
    {
        return checkActionModule($viewer, $action, $this->_aModule['name'])[CHECK_ACTION_RESULT] === CHECK_ACTION_RESULT_ALLOWED;
    }

    private function visible(array $post, int $viewer): bool
    {
        if (!$post) {
            return false;
        }
        if ($post['deleted'] || (int)$post['author'] === $viewer) {
            return true;
        }
        $profile = BxDolProfile::getInstance($post['author']);
        return $profile && $profile->isActive() && $profile->checkAllowedProfileView() === CHECK_ACTION_RESULT_ALLOWED;
    }

    private function accessible(array $post, int $viewer): bool
    {
        if (!$this->visible($post, $viewer)) {
            return false;
        }
        return !$post['parent_id'] || $this->visible($this->_oDb->post($post['root_id']), $viewer);
    }

    private function replyAllowed(array $post, int $viewer): bool
    {
        return !$post['deleted'] && $this->allowed($viewer, 'reply to threads')
            && ((int)$post['author'] === $viewer
                || BxDolProfile::getInstance($post['author'])->checkAllowedProfileContact() === CHECK_ACTION_RESULT_ALLOWED);
    }

    private function feed(int $parent, int $viewer): string
    {
        $start = $cursor = $this->id($_GET['before'] ?? $_GET['after'] ?? '');
        $back = $cursor && isset($_GET['before']);
        // The reverse link from an empty page includes the boundary post.
        if ($start && ($_GET['include'] ?? '') === '1') {
            $cursor += (bool)$parent !== (bool)$back ? -1 : 1;
        }
        $items = [];
        $access = [];
        $limit = self::LIMIT * 2;
        $more = false;
        for ($batch = 0; $batch < 4; $batch++) {
            $rows = $this->_oDb->page($parent, $cursor, $back, $limit);
            BxDolProfileQuery::getInstance()->primeInfos(array_unique(array_filter(array_column($rows, 'author'))));
            foreach ($rows as $row) {
                $cursor = (int)$row['id'];
                $access[$row['author']] ??= $this->visible($row, $viewer);
                if (!$access[$row['author']]) {
                    continue;
                }
                if (count($items) === self::LIMIT) {
                    $more = true;
                    $cursor = end($items)['id'];
                    break 2;
                }
                $items[] = $row;
            }
            $more = count($rows) === $limit;
            if (!$more) {
                break;
            }
        }
        $reverse = $items ? $items[0]['id'] : $start;
        $previous = $start ? $reverse : 0;
        $next = $more ? $cursor : 0;
        if ($back) {
            $items = array_reverse($items);
            [$previous, $next] = [$next, $previous];
        }
        return $this->_oTemplate->feed($viewer, $parent, $items, $previous, $next);
    }

    private function submit(int $viewer, array $data)
    {
        $token = $data['csrf_token'] ?? null;
        $action = $data['thread_action'];
        if ($this->id($data['viewer'] ?? '') !== $viewer || !is_string($token) || !BxDolForm::isCsrfTokenValid($token)
            || !in_array($action, ['publish', 'edit', 'remove', 'reply'], true)) {
            return self::CHANGED;
        }
        $id = $this->id($data['post'] ?? '');
        $revision = $this->id($data['revision'] ?? '');
        $post = $id ? $this->_oDb->post($id) : [];
        if ($action !== 'publish' && (!$this->accessible($post, $viewer) || $post['deleted'] || (int)$post['revision'] !== $revision)) {
            return self::CHANGED;
        }
        if ($action === 'remove') {
            return $this->_oDb->remove($id, $viewer, $revision) ? (int)$post['parent_id'] : self::CHANGED;
        }
        $body = $data['body'] ?? '';
        if (!is_string($body) || !preg_match('//u', $body) || trim($body) === '' || get_mb_len($body) > 2000) {
            return '_bx_threads_invalid';
        }
        $body = trim(str_replace(["\r\n", "\r"], "\n", $body));
        if ($action === 'edit') {
            return $this->_oDb->edit($id, $viewer, $revision, $body) ? $id : self::CHANGED;
        }
        $key = $data['request_id'] ?? '';
        $allowed = $action === 'reply' ? $this->replyAllowed($post, $viewer)
            : (!$id && $this->allowed($viewer, 'create threads'));
        if (!$allowed || !is_string($key) || !preg_match('/^[a-f0-9]{32}$/D', $key)) {
            return self::CHANGED;
        }
        return $this->_oDb->publish($viewer, $body, $key, $id, $revision) ?: self::CHANGED;
    }
}
