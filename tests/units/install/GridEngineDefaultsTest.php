<?php

/**
 * Which grids AG Grid draws: every grid (the default of sys_objects_grid.engine) and none is set one by one.
 */
class GridEngineDefaultsTest extends \PHPUnit\Framework\TestCase
{
    /**
     * The files that install grids: the core and the modules whose grids once stayed classic.
     */
    private const INSTALL = [
        'install/sql/system.sql',
        'modules/boonex/dolphin_migration/install/sql/enable.sql',
        'modules/boonex/se_migration/install/sql/enable.sql',
        'modules/boonex/editor/install/sql/enable.sql',
        'modules/boonex/help_tours/install/sql/enable.sql',
    ];

    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testANewSiteDrawsEveryGridWithAgGrid(): void
    {
        $sSql = self::read('install/sql/system.sql');

        $this->assertMatchesRegularExpression("/CREATE TABLE IF NOT EXISTS `sys_objects_grid` \\([^;]*\\n  `engine` varchar\\(16\\) NOT NULL DEFAULT 'ag',/", $sSql);

        // No grid is set one by one, to AG Grid or back to the classic grid.
        foreach (self::INSTALL as $sPath)
            $this->assertDoesNotMatchRegularExpression("/SET `engine` = /", self::read($sPath), $sPath . ' sets a grid\'s engine.');
    }
}
