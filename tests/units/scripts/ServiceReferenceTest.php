<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../../scripts/service_reference.php';

final class ServiceReferenceTest extends TestCase
{
    public function testSignaturesAndDocumentationWithoutExecutingSource(): void
    {
        $source = <<<'SOURCE'
<?php
throw new Exception('Never execute service source');
interface Contract { public function serviceContract(); }
abstract class ExampleModule extends SharedModule {
    // function serviceComment() {}
    abstract public function servicePending();
    private function servicePrivate() {}
    protected function serviceProtected() {}
    public static function serviceExists() {}
    public function service() {}
    /** Example usage */
    /** @ref example */
    public function  serviceGetAPI(
        int $id, array $filters = [], ?string $language = null
    ): string|false { return false; }
    function serviceAdd(&...$args) {}
}
SOURCE;
        $index = new ServiceReference();
        $classes = $index->declarations('example.php', $source);
        $this->assertCount(1, $classes);
        $example = reset($classes);
        $this->assertSame('SharedModule', $example['parent']);
        $this->assertSame(['Add', 'GetAPI'], array_keys($example['methods']));
        $markdown = $index->markdown(['classes' => $classes, 'modules' => ['example' => 'ExampleModule']]);
        $this->assertStringContainsString('[ExampleModule](#examplemodule)', $markdown);
        $this->assertStringContainsString('[`Add(&...$args)`]', $markdown);
        $this->assertStringContainsString('[`GetAPI(int $id, array $filters = [], ?string $language = null): string|false`](../example.php#L11-L13)', $markdown);
    }

    public function testModuleLookupIncludesInheritedServicesAndIgnoresUpdateCopies(): void
    {
        $root = sys_get_temp_dir() . '/service-reference-' . bin2hex(random_bytes(8));
        $module = $root . '/modules/sample/example';
        foreach (['install', 'classes', 'updates'] as $dir)
            mkdir("$module/$dir", 0700, true);

        try {
            file_put_contents("$module/install/config.php", <<<'SOURCE'
<?php
throw new Exception('Never execute the installer');
$aConfig = ['name' => 'example', 'class_prefix' => 'Example', 'type' => UNKNOWN_CONSTANT];
SOURCE);
            file_put_contents("$module/classes/ExampleModule.php", '<?php class ExampleModule extends SharedModule {}');
            file_put_contents("$module/classes/SharedModule.php", '<?php class SharedModule { function serviceRead() {} }');
            file_put_contents("$module/updates/Old.php", '<?php class Old { function serviceHistoric() {} }');

            $index = new ServiceReference();
            $data = $index->collect($root);
            $this->assertSame(['example' => 'ExampleModule'], $data['modules']);
            $markdown = $index->markdown($data);
            $this->assertStringContainsString('Extends [SharedModule](#sharedmodule)', $markdown);
            $this->assertStringContainsString('[`Read()`](../modules/sample/example/classes/SharedModule.php#L1)', $markdown);
            $this->assertStringNotContainsString('Historic', $markdown);
        } finally {
            foreach (['install', 'classes', 'updates'] as $dir) {
                array_map('unlink', glob("$module/$dir/*.php"));
                rmdir("$module/$dir");
            }
            foreach ([$module, "$root/modules/sample", "$root/modules", $root] as $dir)
                rmdir($dir);
        }
    }
}
