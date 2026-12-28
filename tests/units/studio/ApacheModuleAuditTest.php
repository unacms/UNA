<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ApacheModuleAuditTest extends TestCase
{
    public static function listings(): array
    {
        return [
            'loaded rewrite' => ["Loaded Modules:\n rewrite_module (shared)", '', 'rewrite_module', 'mod_rewrite', 'ok'],
            'static deflate' => [" deflate_module (static)", '', 'deflate_module', '', 'ok'],
            'compiled expires' => ['unsupported option', "Compiled in modules:\n  mod_expires.c", 'expires_module', '', 'ok'],
            'different module' => [' rewrite_module_extra_module (shared)', '', 'rewrite_module', 'mod_rewrite', 'fail'],
            'absent compiled module' => ['', ' mod_other.c', 'expires_module', '', 'fail'],
            'unknown compiled name' => ['', ' mod_other.c', 'other_module', '', 'fail'],
            'wrapper errors' => ['Invalid option -M', 'unsupported -l', 'rewrite_module', 'mod_rewrite', 'undef'],
            'diagnostics mentioning module' => ['Cannot load rewrite_module into server', 'error in mod_rewrite.c', 'rewrite_module', 'mod_rewrite', 'undef'],
            'no output' => ['', '', 'deflate_module', '', 'undef'],
        ];
    }

    #[DataProvider('listings')]
    public function testModuleStatus(string $sLoaded, string $sCompiled, string $sModule, string $sName, string $sExpected): void
    {
        require_once dirname(__DIR__, 3) . '/studio/classes/BxDolStudioToolsAudit.php';
        $oAudit = new class ($sLoaded, $sCompiled) extends BxDolStudioToolsAudit {
            public function __construct(private string $sLoaded, private string $sCompiled) {}

            protected function apacheModuleListing(bool $bCompiled): string
            {
                return $bCompiled ? $this->sCompiled : $this->sLoaded;
            }

            public function status($sModule, $sName)
            {
                return $this->checkApacheModule($sModule, $sName)['type'];
            }
        };

        $this->assertSame($sExpected, $oAudit->status($sModule, $sName));
    }
}
