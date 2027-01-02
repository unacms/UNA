<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class DeveloperCloneTest extends BxDolIntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $query = BxDolModuleQuery::getInstance();
        if (!$query->isEnabledByName('bx_developer') || !$query->isEnabledByName('bx_posts'))
            $this->markTestSkipped('Developer and Posts are required.');

        $this->bxLoginAsAdmin();
        $module = $query->getModuleByName('bx_developer');
        bx_import('ModuleClone', $module);
        bx_import('CloneArchive', $module);
    }

    public function testSourceOnlyArchive(): void
    {
        $modules = BxDolModuleQuery::getInstance()->getModules();
        $this->assertArrayHasKey('posts', BxDevCloneArchive::sources($modules));
        $filename = tempnam(sys_get_temp_dir(), 'test-clone-');
        $zip = new ZipArchive();
        try {
            $this->assertNotFalse(file_put_contents($filename, BxDevCloneArchive::build('posts', 'journals', $modules)));
            $this->assertTrue($zip->open($filename, ZipArchive::CHECKCONS));
            $prefix = 'modules/boonex/journals/';
            $files = file(BX_DIRECTORY_PATH_MODULES . 'boonex/posts/install/clone-files.txt', FILE_IGNORE_NEW_LINES);
            $this->assertSame(count($files), $zip->numFiles);
            foreach ($files as $file) {
                $path = $prefix . str_replace('BxPosts', 'BxJournals', $file);
                $this->assertNotFalse($zip->locateName($path), $path);
                $this->assertDoesNotMatchRegularExpression('/bx_posts|BxPosts|boonex\/posts|view-post/', $zip->getFromName($path));
                $this->assertDoesNotMatchRegularExpression('~/(migrations|updates)/~', $path);
            }
            $this->assertStringContainsString("'preview' => true", $zip->getFromName($prefix . 'install/config.php'));
            $this->assertStringContainsString('serviceGetTimelinePost', $zip->getFromName($prefix . 'classes/BxJournalsModule.php'));
            $this->assertStringContainsString('s:11:"bx_journals";', $zip->getFromName($prefix . 'install/sql/enable.sql'));
            $api = $zip->getFromName($prefix . 'classes/BxJournalsApiV2.php');
            foreach (["method: 'POST'", "path: '/journals'", "id: 'createJournal'", "UPLOAD_PURPOSE = 'journal_cover'"] as $expected)
                $this->assertStringContainsString($expected, $api);
            $zip->close();
        } finally {
            unlink($filename);
        }
    }

    public function testLinkedReleaseRootButNoLinksWithinModules(): void
    {
        $dir = sys_get_temp_dir() . '/clone-root-' . bin2hex(random_bytes(8));
        $this->assertTrue(mkdir($dir . '/release/modules/boonex/texts', 0700, true));
        $source = $dir . '/release/modules/boonex/texts';
        $resolve = new ReflectionMethod(BxDevCloneArchive::class, 'resolve');
        try {
            file_put_contents($source . '/request.php', 'source');
            $this->assertTrue(symlink($dir . '/release', $dir . '/current'));
            $this->assertTrue(symlink($source, $dir . '/release/modules/boonex/aliases'));
            $this->assertTrue(symlink($source . '/request.php', $source . '/link.php'));
            $root = $dir . '/current/modules/';
            $this->assertSame(realpath($source . '/request.php'), $resolve->invoke(null, $root, 'boonex/texts/request.php'));
            $this->assertNull($resolve->invoke(null, $root, 'boonex/aliases/request.php'));
            $this->assertNull($resolve->invoke(null, $root, 'boonex/texts/link.php'));
            $this->assertNull($resolve->invoke(null, $root, 'boonex/texts/missing.php'));
        } finally {
            foreach ([$source . '/link.php', $source . '/request.php', dirname($source) . '/aliases', $dir . '/current'] as $path) {
                if (is_link($path) || is_file($path)) {
                    unlink($path);
                }
            }
            foreach ([$source, dirname($source), dirname($source, 2), $dir . '/release', $dir] as $path) {
                rmdir($path);
            }
        }
    }

    public function testRejectsUnlistedAndDisabledSources(): void
    {
        $module = BxDolModuleQuery::getInstance()->getModuleByName('bx_posts');
        foreach (['enabled' => 0, 'preview' => 1, 'deprecated' => 1, 'path' => 'boonex/posts/../posts/'] as $key => $value)
            $this->assertSame([], BxDevCloneArchive::sources([[$key => $value] + $module]));
        $this->expectException(RuntimeException::class);
        BxDevCloneArchive::build('developer', 'journals', BxDolModuleQuery::getInstance()->getModules());
    }

    public function testRejectsUnsafePathsAndOverlappingNames(): void
    {
        foreach (['updates/a.php', 'migrations/a.sql', 'install/../secret.php', 'classes/.env', '/request.php', 'template/link.php.bak'] as $path) {
            try {
                BxDevModuleClone::checkPath($path);
                $this->fail($path);
            } catch (InvalidArgumentException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
        $modules = BxDolModuleQuery::getInstance()->getModules();
        foreach (['posts', 'postss', 'groups', 'a/b', 'A', '../journals', "journals\n", 'journal', 'xs'] as $name) {
            try {
                BxDevCloneArchive::checkName($name, $modules);
                $this->fail($name);
            } catch (DomainException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
    }

    public function testSerializedSqlAccountsForQuotesAndMultibyteValues(): void
    {
        $clone = new BxDevModuleClone('posts', 'journals');
        $value = 's:8:"bx_posts"; s:8:\"bx_posts\"; s:7:"it\'\'s ok"; s:2:"é";';
        $this->assertSame('s:11:"bx_journals"; s:11:\"bx_journals\"; s:7:"it\'\'s ok"; s:2:"é";', $clone->rewriteSql($value));
        foreach (['s:2:"wrong";', 's:8:"bx_posts', 's:2:"x";s:2:"ok";'] as $invalid) {
            try {
                $clone->rewriteSql($invalid);
                $this->fail($invalid);
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('serialized', $e->getMessage());
            }
        }
    }

    public function testSharedApiOperationsCannotBeCloned(): void
    {
        $clone = new BxDevModuleClone('tasks', 'journals');
        $op = "BxDolApiV2Operation(method: 'GET', path: '/tasks', id: 'listTasks')";
        foreach ([
            'Shared API schema' => 'BxDolApiV2Map::taskSchemas()',
            'Shared API hook' => 'public function apiV2ItemTasks($module, $ids)',
            'Unchanged API path' => str_replace('/tasks', '/task-lists', $op),
            'Unchanged API operation ID' => str_replace('listTasks', 'listMyTimers', $op),
            'Unchanged API identifier' => "const UPLOAD_PURPOSE = 'shared'"
        ] as $expected => $input) {
            try {
                $clone->rewriteApi($input);
                $this->fail($input);
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString($expected, $e->getMessage());
            }
        }
    }
}
