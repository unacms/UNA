<?php defined('BX_DOL') or die('hack attempt');

class BxTravelerTemplate extends BxDolModuleTemplate
{
    private function text(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function link(array $params = []): string
    {
        $url = bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=trips'));
        return $params ? bx_append_url_params($url, $params) : $url;
    }

    private function name(int $id): string
    {
        return $this->text(BxDolProfile::getInstance($id)->getDisplayName());
    }

    private function navigation(array $params, int $page, bool $more, string $key = 'p'): string
    {
        return $this->parseHtmlByName('navigation.html', [
            'bx_if:back' => ['condition' => $page > 0, 'content' => [
                'url' => $this->text($this->link($params + [$key => $page - 1])),
                'label' => _t($key === 'p' ? '_bx_traveler_previous' : '_bx_traveler_back'),
            ]],
            'bx_if:next' => ['condition' => $more, 'content' => [
                'url' => $this->text($this->link($params + [$key => $page + 1])),
                'label' => _t($key === 'p' ? '_bx_traveler_next' : '_bx_traveler_more'),
            ]],
        ]);
    }

    public function listing(string $view, array $items, int $page, bool $more): string
    {
        $rows = [];
        foreach ($items as $trip) {
            $restricted = !empty($trip['unavailable']);
            $rows[] = [
                'url' => $this->text($this->link(['trip' => $trip['id']])),
                'title' => $restricted ? _t('_bx_traveler_missing') : $this->text($trip['title']),
                'bx_if:info' => ['condition' => !$restricted, 'content' => $restricted ? [] : [
                    'name' => $this->name($trip['organizer']),
                    'access' => _t($trip['published'] ? '_bx_traveler_open' : '_bx_traveler_private'),
                ]],
            ];
        }
        return $this->parseHtmlByName('listing.html', [
            'heading' => _t('_bx_traveler_' . $view),
            'bx_repeat:trips' => $rows, 'empty' => $rows ? '' : MsgBox(_t('_bx_traveler_empty')),
            'pages' => $this->navigation(['show' => $view], $page, $more),
        ]);
    }

    public function editor(array $trip, array $vars): string
    {
        return $this->parseHtmlByName('editor.html', $vars + [
            'action' => $trip ? 'edit' : 'create', 'id' => (int)($trip['id'] ?? 0),
            'revision' => (int)($trip['revision'] ?? 0),
            'heading' => _t($trip ? '_bx_traveler_edit' : '_bx_traveler_create'),
            'title' => $this->text($trip['title'] ?? ''),
            'route' => $this->text($trip['route'] ?? ''),
            'story' => $this->text($trip['story'] ?? ''),
            'checked' => empty($trip['published']) ? '' : 'checked',
        ]);
    }

    public function friends(int $trip, array $ids, int $page, bool $more): string
    {
        $rows = [];
        foreach ($ids as $id) {
            $rows[] = ['id' => (int)$id, 'name' => $this->name($id)];
        }
        return $this->parseHtmlByName('friends.html', [
            'bx_if:choose' => ['condition' => (bool)$rows, 'content' => ['bx_repeat:friends' => $rows]],
            'empty' => $rows || $page || $more ? '' : _t('_bx_traveler_no_friends'),
            'pages' => $this->navigation(['trip' => $trip], $page, $more, 'friends'),
        ]);
    }

    private function companions(array $members, bool $mine, array $vars): array
    {
        $rows = [];
        foreach ($members as $member) {
            $rows[] = [
                'name' => empty($member['unavailable']) ? $this->name($member['profile_id']) : _t('_anonymous'),
                'note' => $member['joined'] ? $this->text($member['note'] ?? '') : _t('_bx_traveler_pending'),
                'bx_if:remove' => ['condition' => $mine, 'content' => $vars + [
                    'other' => $member['profile_id'],
                    'label' => _t($member['joined'] ? '_bx_traveler_remove' : '_bx_traveler_cancel'),
                ]],
            ];
        }
        return $rows;
    }

    public function exitOnly(array $trip, array $vars): string
    {
        return $this->parseHtmlByName('leave.html', [
            'identity' => $this->parseHtmlByName('identity.html', $vars + ['id' => (int)$trip['id'], 'revision' => 0]),
            'leave' => _t($trip['joined'] ? '_bx_traveler_leave' : '_bx_traveler_decline'),
        ]);
    }

    public function detail(array $trip, array $members, string $friends, bool $canPlan, array $vars, int $page, bool $more): string
    {
        $id = (int)$trip['id'];
        $mine = $vars['viewer'] === (int)$trip['organizer'];
        $joined = !empty($trip['joined']);
        $vars += ['id' => $id, 'revision' => (int)$trip['revision']];
        $vars = ['identity' => $this->parseHtmlByName('identity.html', $vars)];
        $stops = array_map(fn($place) => ['place' => $this->text($place)], explode("\n", $trip['route']));
        return $this->parseHtmlByName('detail.html', [
            'title' => $this->text($trip['title']), 'name' => $this->name($trip['organizer']),
            'access' => _t($trip['published'] ? '_bx_traveler_open' : '_bx_traveler_private'),
            'link' => $this->text($this->link(['trip' => $id])),
            'bx_repeat:stops' => $stops,
            'bx_if:story' => ['condition' => $trip['story'] !== '', 'content' => ['story' => $this->text($trip['story'])]],
            'bx_if:manage' => ['condition' => $mine && $canPlan, 'content' => $vars + [
                'edit' => $this->text($this->link(['trip' => $id, 'show' => 'edit'])), 'friends' => $friends,
            ]],
            'bx_if:delete' => ['condition' => $mine, 'content' => $vars],
            'bx_if:group' => ['condition' => $mine || $joined, 'content' => [
                'bx_repeat:members' => $this->companions($members, $mine, $vars),
                'pages' => $this->navigation(['trip' => $id], $page, $more),
            ]],
            'bx_if:write' => ['condition' => $joined && $canPlan, 'content' => $vars + ['note' => $this->text($trip['note'] ?? '')]],
            'bx_if:respond' => ['condition' => isset($trip['joined']), 'content' => $vars + [
                'bx_if:accept' => ['condition' => !$joined && $canPlan, 'content' => []],
                'leave' => _t($joined ? '_bx_traveler_leave' : '_bx_traveler_decline'),
            ]],
        ]);
    }
}
