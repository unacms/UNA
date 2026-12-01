<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * A module's `sync_app` (Studio, API settings): a new module takes the system module's flag,
 * and enabling a module applies its enable-app.sql only while its own flag is on. App
 * migrations follow the same flag (see MigrationsDbTest::testScopeByModuleState).
 */
#[Group('integration')]
class ModuleSyncAppTest extends BxDolIntegrationTestCase
{
    private const URI = 'bx_test_sync_app';
    private const PATH = 'boonex/bx_test_sync_app/';

    private BxDolStudioInstallerQuery $_oDb;
    private int $_iSystemSync = 1;
    private string $_sTable = '';
    private string $_sSqlFile = '';

    protected function setUp(): void
    {
        parent::setUp();

        class_exists('BxDolStudioInstallerUtils');
        $this->_oDb = bx_instance('BxDolStudioInstallerQuery');
        $this->_iSystemSync = (int)$this->_oDb->getOne("SELECT `sync_app` FROM `sys_modules` WHERE `name` = 'system'");

        $sSuffix = bin2hex(random_bytes(4));
        $this->_sTable = 'test_sync_app_' . $sSuffix;
        $this->_oDb->query("CREATE TABLE `{$this->_sTable}` (`v` varchar(16) NOT NULL)");
        $this->_sSqlFile = BX_DIRECTORY_PATH_TMP . 'test_sync_app_' . $sSuffix . '.sql';
        file_put_contents($this->_sSqlFile, "INSERT INTO `{$this->_sTable}` VALUES ('app');\n");

        $this->cleanup();
    }

    protected function tearDown(): void
    {
        $this->cleanup();
        $this->setSync('system', $this->_iSystemSync);
        $this->_oDb->query("DROP TABLE IF EXISTS `{$this->_sTable}`");
        @unlink($this->_sSqlFile);

        parent::tearDown();
    }

    public function testNewModuleTakesTheSystemFlag(): void
    {
        foreach ([0, 1] as $iSystem) {
            $this->cleanup();
            $this->setSync('system', $iSystem);

            $aConfig = $this->config();
            $this->assertGreaterThan(0, $this->_oDb->insertModule($aConfig));
            $this->assertSame($iSystem, $this->sync(), "system sync_app $iSystem");
        }
    }

    public function testEnableAppliesAppSqlOnlyWithTheModulesOwnFlag(): void
    {
        $aConfig = $this->config();
        $this->_oDb->insertModule($aConfig);
        $oInstaller = new class($aConfig) extends BxDolStudioInstaller {
            public function enableApp(string $sPath, bool $bForce)
            {
                return $this->actionExecuteSqlAddonEnableApp('enable', $sPath, [], $bForce);
            }
        };

        // The system flag on, the module's off: enabling leaves app settings alone.
        $this->setSync('system', 1);
        $this->setSync('bx_test_sync_app', 0);
        $this->assertFalse($oInstaller->enableApp($this->_sSqlFile, false));
        $this->assertSame(0, $this->rows());

        // The other way round: the module's own flag decides.
        $this->setSync('system', 0);
        $this->setSync('bx_test_sync_app', 1);
        $this->assertTrue($oInstaller->enableApp($this->_sSqlFile, false));
        $this->assertSame(1, $this->rows());

        // Apply runs it whatever the flag, and turns the flag on.
        $this->setSync('bx_test_sync_app', 0);
        $this->assertTrue($oInstaller->enableApp($this->_sSqlFile, true));
        $this->assertSame(2, $this->rows());
        $this->assertSame(1, $this->sync());
    }

    public function testSwitchOnAModuleWithoutAppSettingsSavesTheFlag(): void
    {
        $aConfig = $this->config();
        $iId = $this->_oDb->insertModule($aConfig);
        $this->setSync('bx_test_sync_app', 0);

        // Built directly: getObjectInstance() checks the viewer's level, and a test has no admin.
        $aOptions = BxDolGridQuery::getGridObject('sys_studio_api_configs');
        $this->assertNotEmpty($aOptions);
        $oGrid = new BxTemplStudioApiConfigs($aOptions);
        $oEnable = new ReflectionMethod($oGrid, '_enable');

        // The fixture has no install/sql/enable-app.sql: nothing to apply, so the switch just turns sync on.
        $this->assertNotEmpty($oEnable->invoke($oGrid, $iId, 1));
        $this->_oDb->cleanModulesListCache();
        $this->assertSame(1, $this->sync());

        $this->assertNotEmpty($oEnable->invoke($oGrid, $iId, 0));
        $this->assertSame(0, $this->sync());
    }

    private function cleanup(): void
    {
        $this->_oDb->query("DELETE FROM `sys_modules` WHERE `uri` = :uri", ['uri' => self::URI]);
        $this->_oDb->cleanModulesListCache();
    }

    private function setSync(string $sName, int $iValue): void
    {
        $this->_oDb->query("UPDATE `sys_modules` SET `sync_app` = :v WHERE `name` = :name", ['v' => $iValue, 'name' => $sName]);
        $this->_oDb->cleanModulesListCache();
    }

    private function sync(): int
    {
        return (int)$this->_oDb->getOne("SELECT `sync_app` FROM `sys_modules` WHERE `uri` = :uri", ['uri' => self::URI]);
    }

    private function rows(): int
    {
        return (int)$this->_oDb->getOne("SELECT COUNT(*) FROM `{$this->_sTable}`");
    }

    private function config(): array
    {
        return [
            'type' => BX_DOL_MODULE_TYPE_MODULE,
            'name' => 'bx_test_sync_app',
            'title' => 'Sync fixture',
            'vendor' => 'UNA INC',
            'version' => '15.0.0',
            'home_dir' => self::PATH,
            'home_uri' => self::URI,
            'class_prefix' => 'BxTestSyncApp',
            'db_prefix' => 'bx_test_sync_app_',
            'language_category' => 'Sync fixture',
        ];
    }
}
