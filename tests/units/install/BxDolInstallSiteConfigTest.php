<?php

/**
 * The web installer's choices: the starter apps it preselects, how the module list is grouped and what it hides,
 * and the checks of the site configuration form.
 */
class BxDolInstallSiteConfigTest extends \PHPUnit\Framework\TestCase
{
    /**
     * Never preselected: they need keys, a licence or a server of their own, change how members sign in or up,
     * replace the default icon set, or are for developers and migrations.
     */
    private const NEVER_PRESELECTED = array(
        'orgs', 'editor', 'messenger', 'albums',
        'invites', 'fontawesome', 'intercom', 'markerio', 'google_tagmanager', 'shopify', 'snipcart', 'xero',
        'opencv', 'elasticsearch', 'profiler', 'developer', 'dolphin_migration', 'se_migration',
        'drupal', 'azrb2c', 'azrcon', 'cidaascon', 'oktacon', 'cas', 'dolcon', 'facebook_connect', 'googlecon',
        'twitter', 'linkedin', 'github', 'unacon', 'chat_plus', 'datafox', 'froala',
    );

    public function testAssistantsCanConnectToANewSite(): void
    {
        self::load();
        $this->assertContains('oauth2', BxDolInstallSiteConfig::$aStarterModules, 'they sign in with it');
        $sSql = (string)file_get_contents(dirname(__DIR__, 3) . '/install/sql/system.sql');
        $this->assertMatchesRegularExpression("/'sys_mcp_enable', '[^']+', '[^']+', 'on',/", $sSql, 'the MCP server is on');
    }

    private static function load(): void
    {
        if (!defined('BX_DOL_INSTALL'))
            define('BX_DOL_INSTALL', true);
        if (!defined('BX_INSTALL_DIR'))
            define('BX_INSTALL_DIR', dirname(__DIR__, 3) . '/install/');
        if (!defined('BX_INSTALL_DIR_MODULES'))
            define('BX_INSTALL_DIR_MODULES', dirname(__DIR__, 3) . '/modules/');
        if (!defined('BX_DOL_MODULE_TYPE_MODULE')) {
            define('BX_DOL_MODULE_TYPE_MODULE', 'module');
            define('BX_DOL_MODULE_TYPE_LANGUAGE', 'language');
            define('BX_DOL_MODULE_TYPE_TEMPLATE', 'template');
        }

        require_once dirname(__DIR__, 3) . '/install/classes/BxDolInstallModulesTools.php';
        require_once dirname(__DIR__, 3) . '/install/classes/BxDolInstallSiteConfig.php';
    }

    private static function config(): BxDolInstallSiteConfig
    {
        self::load();
        return (new ReflectionClass(BxDolInstallSiteConfig::class))->newInstanceWithoutConstructor();
    }

    private static function call(object $o, string $sMethod, ...$aArgs)
    {
        return (new ReflectionMethod($o, $sMethod))->invoke($o, ...$aArgs);
    }

    private static function moduleUris(string $sType = 'module'): array
    {
        self::load();
        return array_column((new BxDolInstallModulesTools())->getModules($sType), 'home_uri');
    }

    public function testStarterAppsAreShippedModules(): void
    {
        self::load();
        $aUris = self::moduleUris();
        foreach (BxDolInstallSiteConfig::$aStarterModules as $sUri)
            $this->assertContains($sUri, $aUris, "starter app $sUri is not in modules/");
    }

    public function testStarterAppsLeaveOutKeysLicencesAndDeveloperTools(): void
    {
        self::load();
        $this->assertSame(array(), array_values(array_intersect(BxDolInstallSiteConfig::$aStarterModules, self::NEVER_PRESELECTED)));
        $this->assertSame(array(), array_values(array_intersect(BxDolInstallSiteConfig::$aStarterModules, BxDolInstallSiteConfig::$aHiddenModules)));
    }

    public function testStarterAppsAndTheirDependenciesInstallWithTheProfilesFirst(): void
    {
        self::load();
        $oTools = new BxDolInstallModulesTools();
        $aOrder = array_column($oTools->getInstallOrder($oTools->getModules('module'), BxDolInstallSiteConfig::$aStarterModules, BX_INSTALL_FIRST_MODULE), 'home_uri');

        $this->assertSame('persons', $aOrder[0]);
        $this->assertContains('photos', $aOrder);
        foreach (BxDolInstallSiteConfig::$aStarterModules as $sUri)
            $this->assertContains($sUri, $aOrder);
        $this->assertSame(array(), array_values(array_intersect($aOrder, self::NEVER_PRESELECTED)), 'a starter app depends on a module that must not be preselected');
    }

    public function testEveryModuleIsInOneGroupAndUnknownOnesGoToOther(): void
    {
        $o = self::config();
        $aUris = array_values(array_diff(self::moduleUris(), BxDolInstallSiteConfig::$aHiddenModules));

        $aGroups = $o->getModuleGroups(array_merge($aUris, array('brand_new_app')));

        $aAll = array_merge(...array_values($aGroups));
        sort($aAll);
        $aExpected = array_merge($aUris, array('brand_new_app'));
        sort($aExpected);
        $this->assertSame($aExpected, $aAll);
        $this->assertContains('brand_new_app', $aGroups['other']);
        $this->assertSame(array('profiles'), array_keys($o->getModuleGroups(array('persons'))), 'empty groups are left out');
    }

    public function testDeprecatedModulesAreHiddenAndNoStarterAppIsDeprecated(): void
    {
        self::load();

        $this->assertTrue(BxDolInstallSiteConfig::isHiddenModule(array('home_uri' => 'some_module', 'deprecated' => true)));
        $this->assertTrue(BxDolInstallSiteConfig::isHiddenModule(array('home_uri' => 'some_module', 'deprecated' => array('replaced_by' => 'system'))));
        $this->assertFalse(BxDolInstallSiteConfig::isHiddenModule(array('home_uri' => 'some_module', 'deprecated' => false)));
        $this->assertFalse(BxDolInstallSiteConfig::isHiddenModule(array('home_uri' => 'some_module')));
        $this->assertTrue(BxDolInstallSiteConfig::isHiddenModule(array('home_uri' => 'froala')));

        foreach ((new BxDolInstallModulesTools())->getModules('module') as $aConfig)
            if (in_array($aConfig['home_uri'], BxDolInstallSiteConfig::$aStarterModules))
                $this->assertEmpty($aConfig['deprecated'] ?? null, $aConfig['home_uri'] . ' is a starter app and deprecated');
    }

    public function testDiscontinuedModulesAndTemplatesAreNotOffered(): void
    {
        $o = self::config();

        $aModules = self::call($o, 'getSelectValues', 'module');
        $aTemplates = self::call($o, 'getSelectValues', 'template');

        foreach (array('chat_plus', 'datafox', 'unacon', 'froala') as $sUri)
            $this->assertArrayNotHasKey($sUri, $aModules);
        $this->assertArrayNotHasKey('decorous', $aTemplates);
        $this->assertArrayNotHasKey('ocean', $aTemplates);
        $this->assertArrayHasKey('artificer', $aTemplates);
        $this->assertArrayHasKey('timeline', $aModules);
    }

    public function testAiProxyIsMaintainedInSourceButNotOfferedOrPackaged(): void
    {
        $this->assertContains('ai_proxy', self::moduleUris());
        $this->assertSame(['profiles' => ['persons']], self::config()->getModuleGroups(['ai_proxy', 'persons']));
        $this->assertArrayNotHasKey('ai_proxy', self::call(self::config(), 'getSelectValues', 'module'));

        $oBuild = simplexml_load_file(dirname(__DIR__, 3) . '/build.xml');
        $this->assertNotFalse($oBuild);
        $this->assertNotEmpty($oBuild->xpath('/project/fileset[@id="files_dist"]/exclude[@name="modules/boonex/ai_proxy/**"]'));
    }

    public function testFieldChecks(): void
    {
        $o = self::config();

        $this->assertTrue(self::call($o, 'checkPassword', 'longenough', 8));
        $this->assertIsString(self::call($o, 'checkPassword', 'short', 8));

        $this->assertTrue(self::call($o, 'checkEmail', 'admin@example.com', 3));
        $this->assertIsString(self::call($o, 'checkEmail', 'admin@', 3));
        $this->assertIsString(self::call($o, 'checkEmail', 'not-an-email', 3));

        $this->assertTrue(self::call($o, 'checkUrl', 'https://example.com/', 10));
        $this->assertTrue(self::call($o, 'checkUrl', 'http://localhost:8080/una/', 10));
        $this->assertIsString(self::call($o, 'checkUrl', 'example.com/path/', 10));
        $this->assertIsString(self::call($o, 'checkUrl', 'ftp://example.com/', 10));
        $this->assertIsString(self::call($o, 'checkUrl', 'https://example.com', 10), 'the trailing slash is required');

        $this->assertTrue(self::call($o, 'checkInList', 'innodb', array('MYISAM', 'INNODB')));
        $this->assertFalse(self::call($o, 'checkInList', 'MEMORY', array('MYISAM', 'INNODB')));

        $this->assertTrue(self::call($o, 'checkLengthExactOrEmpty', '', 10));
        $this->assertIsString(self::call($o, 'checkLengthExactOrEmpty', 'abc', 10));
    }

    public function testEmptyOptionalFieldPassesAndEmptyRequiredOneSaysSo(): void
    {
        $o = self::config();

        $this->assertTrue(self::call($o, 'check', 'oauth_key', '', array('check' => array('checkLengthExactOrEmpty', 10), 'optional' => true)));
        $this->assertIsString(self::call($o, 'check', 'site_title', '  ', array('check' => array('checkLength', 1))));
        $this->assertTrue(self::call($o, 'check', 'db_port', '', array()));
    }

    public function testDbEngineComesFromTheFormUnlessTheEnvironmentSetsIt(): void
    {
        $o = self::config();
        $sEnv = getenv('UNA_DB_ENGINE');
        putenv('UNA_DB_ENGINE');
        try {
            $this->assertSame('INNODB', self::call($o, 'getDbEngine', array('db_engine' => 'InnoDB')));
            $this->assertSame('MYISAM', self::call($o, 'getDbEngine', array('db_engine' => 'MYISAM')));
            $this->assertSame('', self::call($o, 'getDbEngine', array('db_engine' => 'MEMORY')));

            putenv('UNA_DB_ENGINE=INNODB');
            $this->assertSame('INNODB', self::call($o, 'getDbEngine', array('db_engine' => 'MYISAM')));
        }
        finally {
            putenv(false === $sEnv ? 'UNA_DB_ENGINE' : 'UNA_DB_ENGINE=' . $sEnv);
        }
    }

    public function testDbErrorsAreEscapedAndAllShown(): void
    {
        $o = self::config();

        $a = self::call($o, 'dbErrors2ErrorFields', array(
            array('error' => 'first <b>bad</b>', 'query' => "SELECT '<script>'"),
            array('error' => 'second', 'query' => 'SELECT 2'),
        ));

        $s = $a[BX_INSTALL_ERR_GENERAL];
        $this->assertStringContainsString('first &lt;b&gt;bad&lt;/b&gt;', $s);
        $this->assertStringContainsString('&lt;script&gt;', $s);
        $this->assertStringNotContainsString('<script>', $s);
        $this->assertStringContainsString('second', $s);
    }

    public function testFailedConnectionPointsAtTheRightFields(): void
    {
        $o = self::config();

        $oDenied = new PDOException('SQLSTATE[HY000] [1045] Access denied for user');
        $oUnknown = new PDOException('SQLSTATE[HY000] [1049] Unknown database');
        $oNoHost = new PDOException('SQLSTATE[HY000] [2002] No such host');

        $oNotAllowed = new PDOException('SQLSTATE[HY000] [1044] Access denied for user to database');
        $oOther = new PDOException('SQLSTATE[HY000] [1040] Too many connections');

        $this->assertSame('Database access denied', self::call($o, 'dbConnectError', $oDenied));
        $this->assertSame('Database select failed', self::call($o, 'dbConnectError', $oUnknown));
        $this->assertSame('Database host failed', self::call($o, 'dbConnectError', $oNoHost));
        $this->assertSame('Database not allowed', self::call($o, 'dbConnectError', $oNotAllowed));
        $this->assertSame('Database connect failed', self::call($o, 'dbConnectError', $oOther));

        // every case has its message on top and one under each field it names, none of them the generic one
        $sSource = file_get_contents(dirname(__DIR__, 3) . '/install/classes/BxDolInstallSiteConfig.php');
        foreach (array('Database access denied', 'Database select failed', 'Database host failed', 'Database not allowed', 'Database connect failed') as $sCase)
            $this->assertStringContainsString("'" . $sCase . "' => array ('msg' =>", $sSource);
        $this->assertStringNotContainsString("=> true;\n                \$aErrorFields[BX_INSTALL_ERR_GENERAL] = \$this->_aDbErrorMap", $sSource);
    }

    public function testStepResponseDoesNotReturnSubmittedValues(): void
    {
        self::load();
        $o = $this->getMockBuilder(BxDolInstallSiteConfig::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['checkConfig', 'processConfigDataDb', 'processConfigDataHeader'])
            ->getMock();
        $o->expects($this->exactly(2))->method('checkConfig')->willReturn([]);
        $o->method('processConfigDataDb')->willReturnOnConsecutiveCalls(
            ['db_password' => 'Check password', 'general' => 'Access denied'], []
        );
        $o->method('processConfigDataHeader')->willReturn(['general' => 'Cannot write &lt;file&gt;']);
        $aInput = ['admin_password' => 'omitted1', 'db_password' => 'omitted2'];
        $this->assertSame(['ok' => false, 'step' => 'database', 'errors' => [
            'db_password' => 'Check password', 'general' => 'Access denied'
        ]], $o->submitSteps($aInput));
        $this->assertSame(['ok' => false, 'step' => 'site', 'errors' => [
            'general' => 'Cannot write <file>'
        ]], $o->submitSteps($aInput));
    }

    public function testQueueNeedsItsToken(): void
    {
        self::load();
        $this->assertFalse(BxDolInstallSiteConfig::getModulesQueue(''));
        $this->assertFalse(BxDolInstallSiteConfig::getModulesQueue(array('x')));
        if (!file_exists(BX_INSTALL_PATH_QUEUE))
            $this->assertFalse(BxDolInstallSiteConfig::getModulesQueue('anything'));
        if (!file_exists(BX_INSTALL_PATH_QUEUE) && !file_exists(BX_INSTALL_PATH_HEADER_STAGED))
            $this->assertFalse(BxDolInstallSiteConfig::isModulesBatchInProgress());
    }

    public function testInnoDbFallsBackToMyIsamOnlyWhereTheServerHasNoInnoDb(): void
    {
        $o = self::config();

        $oDb = new class {
            public $sSupport = 'DEFAULT';
            public function prepare($sQuery, ...$aArgs) { return $sQuery; }
            public function getOne($s) { return $this->sSupport; }
        };

        $this->assertTrue(self::call($o, 'isEngineSupported', $oDb, 'InnoDB'));
        $oDb->sSupport = 'YES';
        $this->assertTrue(self::call($o, 'isEngineSupported', $oDb, 'InnoDB'));
        $oDb->sSupport = 'DISABLED';
        $this->assertFalse(self::call($o, 'isEngineSupported', $oDb, 'InnoDB'));

        (new ReflectionProperty($o, '_sDbEngineFallback'))->setValue($o, 'MYISAM');
        $this->assertSame('MYISAM', self::call($o, 'getDbEngine', array('db_engine' => 'INNODB')));
    }

    public function testWelcomeListsEveryStepOfTheStepBar(): void
    {
        self::load();
        if (!defined('BX_INSTALL_DIR_PLUGINS'))
            define('BX_INSTALL_DIR_PLUGINS', dirname(__DIR__, 3) . '/plugins/');
        if (!defined('BX_INSTALL_DIR_TEMPLATES'))
            define('BX_INSTALL_DIR_TEMPLATES', dirname(__DIR__, 3) . '/install/templates/');
        require_once dirname(__DIR__, 3) . '/install/classes/BxDolInstallView.php';
        $oView = (new ReflectionClass(BxDolInstallView::class))->newInstanceWithoutConstructor();
        $aSteps = (new ReflectionProperty($oView, '_aSteps'))->getValue($oView);

        $sEn = file_get_contents(dirname(__DIR__, 3) . '/modules/boonex/english/data/langs/system/en.xml');
        foreach ($aSteps as $sStep) {
            $this->assertStringContainsString('name="_sys_inst_step_' . $sStep . '"', $sEn);
            $this->assertStringContainsString('name="_sys_inst_welcome_step_' . $sStep . '"', $sEn);
        }
    }

    /**
     * The installer creates the site operator's account: it isn't called "admin", which is
     * easily taken for the Administrator membership level or a profile.
     */
    public function testTheAccountIsTheOperatorsNotAnAdmin(): void
    {
        $sRoot = dirname(__DIR__, 3);

        $this->assertStringNotContainsString("'admin_username' => 'admin'", file_get_contents($sRoot . '/install/cmd.php'));
        $this->assertStringNotContainsString('UNA_ADMIN_USERNAME:-admin}', file_get_contents($sRoot . '/scripts/railway/entrypoint.sh'));

        $sConfig = file_get_contents($sRoot . '/install/classes/BxDolInstallSiteConfig.php');
        $this->assertDoesNotMatchRegularExpression("/'admin_username' => array\\([^)]*'ex' => 'admin'/s", $sConfig);

        $sEn = file_get_contents($sRoot . '/modules/boonex/english/data/langs/system/en.xml');
        foreach (array('_sys_inst_conf_field_admin_username', '_sys_inst_conf_field_admin_email', '_sys_inst_conf_field_admin_pwd', '_sys_inst_conf_section_site_info', '_sys_inst_conf_next_site') as $sKey) {
            $this->assertMatchesRegularExpression('/name="' . $sKey . '"><!\[CDATA\[([^\]]*)\]\]>/', $sEn);
            preg_match('/name="' . $sKey . '"><!\[CDATA\[([^\]]*)\]\]>/', $sEn, $m);
            $this->assertStringNotContainsStringIgnoringCase('admin', $m[1], $sKey);
        }
    }
}
