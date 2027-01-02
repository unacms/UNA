<?php

use PHPUnit\Framework\Attributes\Group;

class ThreadsFixtureQuery
{
    public static function cleanup(array $requests): void
    {
        if ($requests) {
            $db = BxDolDb::getInstance();
            $db->query('DELETE FROM bx_threads_posts WHERE request_id IN (' . $db->implode_escape($requests) . ')');
        }
    }
}

#[Group('integration')]
class ThreadsTest extends BxDolIntegrationTestCase
{
    private $module;
    private $db;
    private array $requests = [];
    private array $params;
    private int $viewer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->params = $_GET;
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_threads')) {
            $this->markTestSkipped('Threads is not installed.');
        }
        $this->module = BxDolModule::getInstance('bx_threads');
        $this->db = $this->module->_oDb;
        $this->bxLoginAsUser();
        $this->viewer = (int)bx_get_logged_profile_id();
        $_GET = [];
    }

    protected function tearDown(): void
    {
        ThreadsFixtureQuery::cleanup($this->requests);
        $_GET = $this->params;
        parent::tearDown();
    }

    private function key(): string
    {
        return $this->requests[] = bin2hex(random_bytes(16));
    }

    private function submit(string $action, int $post = 0, array $data = [])
    {
        $form = $data + [
            'thread_action' => $action, 'viewer' => (string)bx_get_logged_profile_id(),
            'csrf_token' => BxDolForm::getCsrfToken(), 'body' => 'Test message',
            'post' => (string)$post, 'revision' => '1', 'request_id' => $this->key(),
        ];
        return (new ReflectionMethod($this->module, 'submit'))->invoke($this->module, (int)bx_get_logged_profile_id(), $form);
    }

    public function testValidationAndDuplicateRequests(): void
    {
        foreach (['  ', chr(255), [], str_repeat('a', 2001)] as $body) {
            $this->assertIsString($this->submit('publish', 0, ['body' => $body]));
        }
        if (getParam('sys_security_form_token_enable') === 'on') {
            $this->assertIsString($this->submit('publish', 0, ['csrf_token' => 'invalid']));
        }
        $this->assertIsString($this->submit('publish', 0, ['viewer' => '0']));
        $key = $this->key();
        $id = $this->submit('publish', 0, ['request_id' => $key, 'body' => 'Zero <b>bold</b>']);
        $this->assertIsInt($id);
        $this->assertIsString($this->submit('publish', 0, ['request_id' => $key]));
        $this->assertSame($id, (int)$this->db->post($id)['root_id']);
        $_GET = ['post' => (string)$id];
        $this->assertStringContainsString('Zero &lt;b&gt;bold&lt;/b&gt;', $this->module->serviceThreads());
        $this->bxBecomeGuest();
        $this->assertFalse($this->module->serviceThreads());
    }

    public function testNestedRepliesAndDeletedParent(): void
    {
        $root = $this->submit('publish', 0, ['body' => 'Original']);
        $this->assertIsInt($root);
        $this->bxBecomeGuest();
        $this->bxLoginAsAdmin();
        $this->assertIsString($this->submit('edit', $root));
        $this->assertIsString($this->submit('remove', $root));
        $reply = $this->submit('reply', $root, ['body' => 'First response']);
        $this->assertIsInt($reply);
        $child = $this->submit('reply', $reply, ['body' => 'Nested response']);
        $this->assertIsInt($child);
        $this->assertEquals($root, $this->db->post($child)['root_id']);
        $this->assertEquals($reply, $this->db->post($child)['parent_id']);
        $this->assertSame($root, $this->submit('remove', $reply));
        $this->assertSame('', $this->db->post($reply)['body']);
        $this->assertEquals(0, $this->db->post($reply)['author']);
        $this->assertIsString($this->submit('reply', $reply));
        $_GET = ['post' => (string)$reply];
        $view = $this->module->serviceThreads();
        $this->assertStringNotContainsString('First response', $view);
        $this->assertStringContainsString(_t('_bx_threads_deleted'), $view);
        $this->assertStringContainsString('Nested response', $view);
        $this->bxBecomeGuest();
        $this->bxLoginAsUser();
        $this->assertSame(0, $this->submit('remove', $root));
        $_GET = ['post' => (string)$child];
        $this->assertStringContainsString('Nested response', $this->module->serviceThreads());
    }

    public function testRevisionGuardsAllMutations(): void
    {
        $root = $this->submit('publish');
        $this->assertSame($root, $this->submit('edit', $root, ['body' => 'Revised']));
        foreach (['edit', 'reply', 'remove'] as $action) {
            $this->assertIsString($this->submit($action, $root));
        }
        $this->assertSame(0, $this->db->publish($this->viewer, 'Too late', $this->key(), $root, 1));
        $this->assertSame('Revised', $this->db->post($root)['body']);
        $this->assertSame(0, $this->submit('remove', $root, ['revision' => '2']));
        $this->assertFalse($this->db->edit($root, $this->viewer, 3, 'Restore'));
    }

    public function testChildrenHaveStableBoundaries(): void
    {
        $root = $this->submit('publish');
        $children = [];
        for ($i = 0; $i < 41; $i++) {
            $children[] = $this->db->publish($this->viewer, 'Reply-' . $i . '-end', $this->key(), $root, 1);
        }
        $_GET = ['post' => (string)$root];
        $first = $this->module->serviceThreads();
        $this->assertSame(20, substr_count($first, 'Reply-'));
        $this->assertStringContainsString('after=' . $children[19], $first);
        $_GET['after'] = (string)$children[19];
        $second = $this->module->serviceThreads();
        $this->assertSame(20, substr_count($second, 'Reply-'));
        $this->assertStringContainsString('before=' . $children[20], $second);
        $_GET['after'] = (string)$children[39];
        $this->assertSame(1, substr_count($this->module->serviceThreads(), 'Reply-'));
        unset($_GET['after']);
        $_GET['before'] = (string)$children[20];
        $previous = $this->module->serviceThreads();
        $this->assertStringContainsString('Reply-0-end', $previous);
        $this->assertStringContainsString('Reply-19-end', $previous);
        $this->assertStringNotContainsString('Reply-20-end', $previous);
    }

    public function testProfileRemovalKeepsReplies(): void
    {
        $expired = 4294967294;
        $root = $this->db->publish($expired, 'Former author', $this->key());
        $child = $this->db->publish($this->viewer, 'Keep this reply', $this->key(), $root, 1);
        $_GET = ['post' => (string)$child];
        $this->assertStringNotContainsString('Keep this reply', $this->module->serviceThreads());
        bx_import('Alerts', $this->module->_aModule);
        (new BxThreadsAlerts())->response(new BxDolAlerts('profile', 'delete', $expired));
        $this->assertSame('', $this->db->post($root)['body']);
        $this->assertStringContainsString('Keep this reply', $this->module->serviceThreads());
    }

    public function testEmptyPageReversesAtTheVisibleBoundary(): void
    {
        $root = $this->submit('publish');
        $label = $this->key();
        $cursor = (string)$this->submit('reply', $root, ['body' => $label]);
        $params = ['post' => (string)$root];
        foreach (['after' => 'prev', 'before' => 'next'] as $direction => $link) {
            $_GET = [$direction => $cursor] + $params;
            $empty = $this->module->serviceThreads();
            $this->assertStringNotContainsString($label, $empty);
            $this->assertSame(1, preg_match('/href="([^"]+)" rel="' . $link . '"/', $empty, $match));
            parse_str(parse_url(html_entity_decode($match[1]), PHP_URL_QUERY), $_GET);
            $this->assertStringContainsString($label, $this->module->serviceThreads());
        }
    }

    public function testBrowserLineEndingsCountOnce(): void
    {
        $value = str_repeat("x\r\n", 999) . 'ok';
        $root = $this->submit('publish', 0, ['body' => $value]);
        $this->assertIsInt($root);
        $this->assertSame(str_repeat("x\n", 999) . 'ok', $this->db->post($root)['body']);
        $this->assertIsString($this->submit('edit', $root, ['body' => $value . '!']));
    }

    public function testRootInFeedUntilLastDescendantIsDeleted(): void
    {
        $root = $this->submit('publish');
        $branch = $this->submit('reply', $root);
        $leaf = $this->submit('reply', $branch);
        $this->assertSame(0, $this->submit('remove', $root));
        $this->assertSame($root, $this->submit('remove', $branch));
        $this->assertContains($root, array_map('intval', array_column($this->db->page(0, 0, false, 20), 'id')));
        $this->assertSame($branch, $this->submit('remove', $leaf));
        $this->assertNotContains($root, array_map('intval', array_column($this->db->page(0, 0, false, 20), 'id')));
    }

    public function testPrivatePageBoundaryIsOpaque(): void
    {
        $root = $this->submit('publish');
        $label = $this->key();
        for ($i = 0; $i < 160; $i++) {
            $this->db->publish(4294967294, 'Not visible', $this->key(), $root, 1);
        }
        $this->submit('reply', $root, ['body' => $label]);
        $_GET = ['post' => (string)$root];
        $html = $this->module->serviceThreads();
        $this->assertStringNotContainsString('Not visible', $html);
        $this->assertSame(1, preg_match('/href="([^"]+)" rel="next"/', $html, $match));
        parse_str(parse_url(html_entity_decode($match[1]), PHP_URL_QUERY), $_GET);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/D', $_GET['after']);
        $this->assertArrayNotHasKey('include', $_GET);
        $this->assertStringContainsString($label, $this->module->serviceThreads());
    }
}
