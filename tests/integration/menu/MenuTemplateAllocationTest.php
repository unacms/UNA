<?php

use PHPUnit\Framework\Attributes\Group;

/** Run the installer statements on a connection-local copy, never on the site's menu table. */
#[Group('integration')]
class MenuTemplateAllocationTest extends BxDolIntegrationTestCase
{
    public function testModuleMenusUseTheAllocatedIdOutsideTheFixedRange(): void
    {
        $oDb = BxDolDb::getInstance();
        $sSystem = file_get_contents(BX_DIRECTORY_PATH_ROOT . 'install/sql/system.sql');
        self::assertSame(1, preg_match('/CREATE TABLE IF NOT EXISTS `sys_menu_templates`[^;]+;/', $sSystem, $aCreate));

        $sTable = '`test_menu_template_ids`';
        $oDb->query(str_replace('CREATE TABLE IF NOT EXISTS `sys_menu_templates`', 'CREATE TEMPORARY TABLE ' . $sTable, $aCreate[0]));
        try {
            $oDb->query("INSERT INTO $sTable (`id`, `template`, `title`) VALUES (37, 'fixed', 'fixed')");
            $aTemplates = [];
            foreach (glob(BX_DIRECTORY_PATH_MODULES . '*/*/install/sql/enable.sql') as $sPath) {
                $sSql = file_get_contents($sPath);
                if (!preg_match('/INSERT INTO `sys_menu_templates`[^;]+;/', $sSql, $aInsert)) {
                    continue;
                }

                self::assertSame(1, preg_match('/SET @iTemplId = [^;]+;/', $sSql, $aCapture), $sPath);
                self::assertStringNotContainsString('`id`', $aInsert[0], $sPath);
                $oDb->query(str_replace('`sys_menu_templates`', $sTable, $aInsert[0]));
                $iId = (int)$oDb->getOne('SELECT LAST_INSERT_ID()');
                $oDb->query(str_replace('`sys_menu_templates`', $sTable, $aCapture[0]));
                self::assertSame($iId, (int)$oDb->getOne('SELECT @iTemplId'), $sPath);
                self::assertGreaterThanOrEqual(1000, $iId, $sPath);
                self::assertArrayNotHasKey($iId, $aTemplates);
                $aTemplates[$iId] = $sPath;
                if (count($aTemplates) === 1) {
                    // An existing site can already have a higher module ID.
                    $oDb->query("INSERT INTO $sTable (`id`, `template`, `title`) VALUES (6325, 'existing', 'existing')");
                }
            }
            self::assertGreaterThan(1, count($aTemplates));
            self::assertGreaterThan(6325, max(array_keys($aTemplates)));
            self::assertSame('existing', $oDb->getOne("SELECT `title` FROM $sTable WHERE `id` = 6325"));
        } finally {
            $oDb->query("DROP TEMPORARY TABLE $sTable");
        }
    }
}
