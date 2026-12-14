<?php

use PHPUnit\Framework\TestCase;

class Rc5BaselineTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../../';

    public function testEveryHistoricalInputIsCoveredInItsOwnFolder(): void
    {
        $sRoot = self::ROOT . 'tests/fixtures/rc5/';
        $aFolders = array_merge(['migrations'], glob($sRoot . 'modules/*/*/migrations', GLOB_ONLYDIR));
        foreach ($aFolders as $sFolder) {
            $sRelative = str_replace($sRoot, '', $sFolder);
            $aInputs = glob($sRoot . $sRelative . '/20*.*');
            $this->assertNotEmpty($aInputs, $sRelative);
            $aBaselines = glob(self::ROOT . $sRelative . '/*_baseline_15_0_0_rc5*');
            $this->assertNotEmpty($aBaselines, $sRelative);
            foreach ($aBaselines as $sBaseline) {
                $this->assertSame(1, preg_match('/UNA-Migration-Baseline-Covers: ([^\\r\\n]+)/', file_get_contents($sBaseline), $aMatch), $sBaseline);
                $aCovered = array_flip(explode(' ', trim($aMatch[1])));
                foreach ($aInputs as $sInput) {
                    $this->assertArrayHasKey(pathinfo($sInput, PATHINFO_FILENAME), $aCovered, $sBaseline);
                    $this->assertFileDoesNotExist(self::ROOT . $sRelative . '/' . basename($sInput));
                }
            }
        }
    }

    public function testPreviewReadsAlreadyLoadedModuleConfigs(): void
    {
        $aFiles = glob(self::ROOT . 'migrations/*_install_baseline_15_0_0_rc5.php');
        $this->assertCount(1, $aFiles);
        $sCode = file_get_contents($aFiles[0]);
        $this->assertStringContainsString('PhpToken::tokenize($sSource)', $sCode);
        $this->assertDoesNotMatchRegularExpression('/(?:require|include)(?:_once)?\s+\$sConfig/', $sCode);
    }

    public function testTaskUpgradeWorksBeforeRc5ModuleClassesLoad(): void
    {
        $aFiles = glob(self::ROOT . 'modules/boonex/tasks/migrations/*_enable_baseline_15_0_0_rc5.php');
        $this->assertCount(1, $aFiles);
        $sCode = file_get_contents($aFiles[0]);
        $this->assertStringNotContainsString('BxDolModule::', $sCode);
        $this->assertStringNotContainsString('bx_srv(', $sCode);
        $this->assertStringContainsString('bx_tasks_timer_stopped', $sCode);
        $this->assertStringContainsString('INSERT IGNORE INTO bx_tasks_former_links', $sCode);
        $this->assertMatchesRegularExpression("/'bx_tasks_personal_prefix', '_bx_tasks_option_personal_prefix', '', 'TASK'.*SELECT value FROM sys_options WHERE name = 'bx_tasks_personal_prefix'.*ORDER BY added, id LIMIT 1000/s", $sCode);
    }

    public function testDigestPriorityIsSeededOnlyWhenTheColumnIsAdded(): void
    {
        $aFiles = glob(self::ROOT . 'modules/boonex/notifications/migrations/*_install_baseline_15_0_0_rc5.php');
        $this->assertCount(1, $aFiles);
        $sSql = file_get_contents($aFiles[0]);
        $sColumn = "BxDolMigrationsHelper::addColumn('bx_notifications_settings', 'important',";
        $this->assertSame(1, substr_count($sSql, $sColumn));
        $this->assertStringContainsString('if(' . $sColumn, $sSql);
        $this->assertStringContainsString("WHERE `delivery`='email' AND (`group` IN ('action_required', 'invite') OR (`group`='join' AND `type`='personal'))", $sSql);
        $this->assertStringNotContainsString("UPDATE `bx_notifications_settings` SET `important` = '1' WHERE `handler_id`", $sSql);
    }

    public function testGuestSignupIsInTheSystemAndAppBaselines(): void
    {
        $sFolder = self::ROOT . 'migrations/';
        $aInstall = glob($sFolder . '*_install_baseline_15_0_0_rc5.php');
        $aApp = glob($sFolder . '*_app_baseline_15_0_0_rc5.sql');
        $this->assertCount(1, $aInstall);
        $this->assertCount(1, $aApp);
        $sWhere = "`set_name` = 'sys_toolbar_member' AND `module` = 'system' AND `name` = 'create-account'";
        $this->assertStringContainsString("WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE " . $sWhere . ");", file_get_contents($aInstall[0]));
        $this->assertStringContainsString("UPDATE `sys_menu_items` SET `active_api` = '1' WHERE " . $sWhere . " AND `active_api` = '0';", file_get_contents($aApp[0]));
    }
}
