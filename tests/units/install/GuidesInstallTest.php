<?php

class GuidesInstallTest extends \PHPUnit\Framework\TestCase
{
    private const MODULES = __DIR__ . '/../../../modules/boonex/';

    public function testInitialGuideMenusAndBlocksHaveTranslations(): void
    {
        $files = [
            'guides/install/langs/en.xml',
            'russian/data/langs/bx_guides/ru.xml',
        ];
        $keys = [];
        foreach ($files as $file) {
            $catalog = simplexml_load_file(self::MODULES . $file);
            $this->assertNotFalse($catalog);
            $current = [];
            foreach ($catalog->string as $string) {
                if (trim((string)$string) !== '')
                    $current[] = (string)$string['name'];
            }
            if ($keys)
                $this->assertEqualsCanonicalizing($keys, $current);
            $keys = $current;
        }

        foreach (['install', 'enable', 'enable-app'] as $script) {
            $sql = file_get_contents(self::MODULES . "guides/install/sql/$script.sql");
            $sql = preg_replace('/^\s*--.*$/m', '', $sql);
            preg_match_all("/'(_bx_guides\w+)'/", $sql, $matches);
            $this->assertSame([], array_values(array_diff(array_unique($matches[1]), $keys)), $script);
        }
        foreach (['contents', 'progress', 'resume'] as $key)
            $this->assertContains('_bx_guides_' . $key, $keys);
    }

    public function testOnlyAdministratorsCanPublishByDefault(): void
    {
        $sql = file_get_contents(self::MODULES . 'guides/install/sql/enable.sql');
        preg_match_all('/\((@\w+),\s*@iIdActionEntryCreate\)/', $sql, $matches);
        $this->assertSame(['@iAdministrator'], $matches[1]);
    }
}
