<?php defined('BX_DOL') or die('hack attempt');

class BxReferralsTemplate extends BxDolModuleTemplate
{
    private function text(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function link(array $params = []): string
    {
        $url = bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=referrals'));
        return $params ? bx_append_url_params($url, $params) : $url;
    }

    private function name(int $id): string
    {
        return $this->text(BxDolProfile::getInstance($id)->getDisplayName());
    }

    private function navigation(array $params, int $page, bool $more): string
    {
        return $this->parseHtmlByName('navigation.html', [
            'bx_if:back' => ['condition' => $page > 0, 'content' => [
                'url' => $this->text($this->link($params + ['p' => $page - 1])),
                'label' => _t('_bx_referrals_previous'),
            ]],
            'bx_if:next' => ['condition' => $more, 'content' => [
                'url' => $this->text($this->link($params + ['p' => $page + 1])),
                'label' => _t('_bx_referrals_next'),
            ]],
        ]);
    }

    private function identity(int $viewer, int $group): array
    {
        return ['viewer' => $viewer, 'group' => $group, 'csrf_token' => BxDolForm::getCsrfToken()];
    }

    public function group(int $group, string $body, bool $canSend, bool $admin, string $error): string
    {
        $link = fn($view) => $this->text($this->link(['group' => $group, 'show' => $view]));
        return $this->parseHtmlByName('group.html', [
            'name' => $this->name($group), 'body' => $body, 'message' => $error ? MsgBox(_t($error)) : '',
            'groups' => $this->text($this->link()), 'inbox' => $link('inbox'), 'sent' => $link('sentbox'),
            'bx_if:create' => ['condition' => $canSend, 'content' => ['new' => $link('new')]],
            'bx_if:admin' => ['condition' => $admin, 'content' => ['totals' => $link('totals')]],
        ]);
    }

    public function directory(int $group, int $viewer, array $ids, int $page, bool $more): string
    {
        $items = [];
        foreach ($ids as $id) {
            $items[] = ['name' => $this->name($id), 'id' => $id, 'url' => $this->text($this->link(['group' => $id]))];
        }
        if (!$group) {
            return $this->parseHtmlByName('groups.html', [
                'bx_repeat:groups' => $items, 'pages' => $this->navigation([], $page, $more),
                'message' => _t($ids ? '_bx_referrals_pick' : '_bx_referrals_no_groups'),
            ]);
        }
        return $this->parseHtmlByName('editor.html', [
            'bx_if:form' => ['condition' => (bool)$items, 'content' => $this->identity($viewer, $group) + [
                'bx_repeat:members' => $items, 'request_id' => bin2hex(random_bytes(16)),
            ]],
            'empty' => $items ? '' : MsgBox(_t('_bx_referrals_no_members')),
            'pages' => $this->navigation(['group' => $group, 'show' => 'new'], $page, $more),
        ]);
    }

    public function listing(int $group, int $viewer, bool $sent, array $rows, int $page, bool $more): string
    {
        $items = [];
        $identity = $this->identity($viewer, $group);
        $view = $sent ? 'sentbox' : 'inbox';
        foreach ($rows as $row) {
            $actions = match ($row['status']) {
                'sent' => $sent ? ['cancel'] : ['accept', 'decline'],
                'accepted' => $sent ? [] : ['win', 'lose'],
                default => [],
            };
            $status = _t('_bx_referrals_' . $row['status']);
            $hasText = isset($row['title']) && $row['status'] !== 'withdrawn';
            $items[] = [
                'title' => $hasText ? $this->text($row['title']) : $status,
                'details' => $this->text($row['details'] ?? ''),
                'date' => bx_time_js($row['updated']),
                'bx_if:info' => ['condition' => $hasText, 'content' => $hasText ? [
                    'name' => $this->name($row[$sent ? 'recipient' : 'sender']), 'status' => $status,
                ] : []],
                'bx_if:actions' => ['condition' => (bool)$actions, 'content' => $identity + [
                    'entry' => $row['id'], 'bx_repeat:buttons' => array_map(static fn($action) =>
                        ['value' => $action, 'label' => _t('_bx_referrals_' . $action)], $actions),
                ]],
            ];
        }
        return $this->parseHtmlByName('listing.html', [
            'heading' => _t('_bx_referrals_' . $view), 'bx_repeat:items' => $items,
            'empty' => $items ? '' : MsgBox(_t('_bx_referrals_empty')),
            'pages' => $this->navigation(['group' => $group, 'show' => $view], $page, $more),
        ]);
    }

    public function totals(array $rows): string
    {
        return $this->parseHtmlByName('totals.html', [
            'empty' => $rows ? '' : MsgBox(_t('_bx_referrals_empty')),
            'bx_repeat:totals' => array_map(static fn($row) =>
                ['status' => _t('_bx_referrals_' . $row['status']), 'count' => (int)$row['total']], $rows),
        ]);
    }
}
