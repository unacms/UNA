<?php defined('BX_DOL') or die('hack attempt');

class BxThreadsTemplate extends BxDolModuleTemplate
{
    public function link(int $id, array $params = []): string
    {
        $url = bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=threads'));
        if ($id) {
            $params['post'] = $id;
        }
        return $params ? bx_append_url_params($url, $params) : $url;
    }

    private function text(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function page(int $viewer, array $focus, array $context, string $form, string $feed, string $error): string
    {
        $root = (int)($focus['root_id'] ?? 0);
        $parent = (int)($context['id'] ?? 0);
        $excerpt = '';
        if ($context && !$context['deleted']) {
            $excerpt = get_mb_substr($context['body'], 0, 160);
            if (get_mb_len($context['body']) > 160) {
                $excerpt .= '…';
            }
        }
        return $this->parseHtmlByName('threads.html', [
            'home' => $this->text($this->link(0)),
            'bx_if:root' => ['condition' => $root && $root !== (int)$focus['id'] && $root !== $parent, 'content' => [
                'url' => $this->text($this->link($root)),
            ]],
            'bx_if:parent' => ['condition' => $parent > 0, 'content' => [
                'url' => $this->text($this->link($parent)),
                'excerpt' => $excerpt === '' ? _t('_bx_threads_deleted') : $this->text($excerpt),
            ]],
            'message' => $error ? MsgBox(_t($error)) : '',
            'current' => $focus ? $this->post($viewer, $focus, true) : '',
            'form' => $form, 'feed' => $feed,
        ]);
    }

    public function composer(int $viewer, string $action, array $focus, array $data): string
    {
        $labels = [
            'publish' => ['new','post'], 'reply' => ['answer','reply'],
            'edit' => ['edit','save'], 'remove' => ['confirm','remove'],
        ];
        $body = $data['body'] ?? ($action === 'edit' ? $focus['body'] : '');
        $id = (int)($focus['id'] ?? 0);
        return $this->parseHtmlByName('composer.html', [
            'id' => $id, 'viewer' => $viewer, 'revision' => $focus['revision'] ?? 0,
            'token' => BxDolForm::getCsrfToken(), 'request' => bin2hex(random_bytes(16)),
            'action' => $action, 'button' => _t('_bx_threads_' . $labels[$action][1]),
            'bx_if:confirm' => ['condition' => $action === 'remove', 'content' => []],
            'bx_if:body' => ['condition' => $action !== 'remove', 'content' => [
                'label' => _t('_bx_threads_' . $labels[$action][0]), 'uid' => bin2hex(random_bytes(6)),
                'body' => is_string($body) ? $this->text($body) : '',
            ]],
            'bx_if:cancel' => ['condition' => $action === 'edit' || $action === 'remove',
                'content' => ['url' => $this->text($this->link($id))]],
        ]);
    }

    private function post(int $viewer, array $row, bool $focus): string
    {
        $id = (int)$row['id'];
        $deleted = (bool)$row['deleted'];
        $author = $deleted ? null : BxDolProfile::getInstanceMagic($row['author']);
        return $this->parseHtmlByName('post.html', [
            'bx_if:live' => ['condition' => !$deleted, 'content' => [
                'author' => $author ? $this->text($author->getDisplayName()) : '',
                'profile' => $author ? $this->text($author->getUrl()) : '',
                'posted' => bx_time_js($row['created'], BX_FORMAT_DATE_TIME),
                'edited' => $row['revision'] > 1 ? _t('_bx_threads_edited') : '',
                'body' => $this->text($row['body']),
            ]],
            'bx_if:deleted' => ['condition' => $deleted, 'content' => []],
            'bx_if:open' => ['condition' => !$focus, 'content' => [
                'url' => $this->text($this->link($id)),
                'label' => _t($row['parent_id'] ? '_bx_threads_open' : '_bx_threads_root'),
            ]],
            'bx_if:owner' => ['condition' => !$deleted && $viewer === (int)$row['author'], 'content' => [
                'edit' => $this->text($this->link($id, ['mode' => 'edit'])),
                'remove' => $this->text($this->link($id, ['mode' => 'remove'])),
            ]],
        ]);
    }

    public function feed(int $viewer, int $parent, array $rows, int $previous, int $next): string
    {
        $items = array_map(fn($row) => $this->post($viewer, $row, false), $rows);
        $reverse = $items ? [] : ['include' => 1];
        $links = $this->parseHtmlByName('navigation.html', [
            'bx_if:back' => ['condition' => $previous > 0, 'content' => [
                'url' => $this->text($this->link($parent, ['before' => $previous] + $reverse)), 'label' => _t('_bx_threads_previous'),
            ]],
            'bx_if:next' => ['condition' => $next > 0, 'content' => [
                'url' => $this->text($this->link($parent, ['after' => $next] + $reverse)), 'label' => _t('_bx_threads_next'),
            ]],
        ]);
        return (!$parent && !$items ? MsgBox(_t('_bx_threads_empty')) : implode('', $items)) . $links;
    }
}
