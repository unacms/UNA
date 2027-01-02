<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PopulatedCategoriesTest extends TestCase
{
    public static function categoryServices(): iterable
    {
        foreach (['groups', 'organizations', 'spaces', 'events', 'courses', 'jobs'] as $sModule) {
            yield $sModule => [$sModule, $sModule === 'spaces' ? 2 : 1];
        }
    }

    #[DataProvider('categoryServices')]
    public function testStockBlocksOmitEmptyCategoriesAndEmptyMessages(string $sModule, int $iBlocks): void
    {
        $sPath = dirname(__DIR__, 4) . '/modules/boonex/' . $sModule;
        $sInstall = file_get_contents($sPath . '/install/sql/enable.sql');
        $sUpgrade = file_get_contents($sPath . '/migrations/2026122926_enable_populated_categories.sql');
        $aCall = [
            'module' => 'system',
            'method' => 'categories_list',
            'params' => ['bx_' . $sModule . '_cats', ['show_empty' => false, 'show_empty_categories' => false]],
            'class' => 'TemplServiceCategory',
        ];
        $sCall = serialize($aCall);
        $this->assertSame($iBlocks, substr_count(str_replace('\"', '"', $sInstall), $sCall));
        $this->assertStringContainsString("SET `content` = '$sCall'", $sUpgrade);

        $aCall['params'][1] = ['show_empty' => true, 'show_empty_categories' => true];
        $this->assertStringContainsString("AND BINARY `content` = '" . serialize($aCall) . "'", $sUpgrade);
    }
}
