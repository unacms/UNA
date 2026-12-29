<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * A metric class for MetricsEndpointTest: a value that cannot be computed.
 */
class BxDolMetricTestNull extends BxDolMetric
{
    public function getSamples()
    {
        return [['value' => null]];
    }
}

/**
 * Site metrics: `/observability/metrics` answers 404 while it is off, 401 without the token, 405 for other
 * methods and Prometheus text otherwise; the metrics come from `sys_objects_metrics` and the selection
 * in Studio, and the text is cached.
 */
#[Group('integration')]
class MetricsEndpointTest extends BxDolIntegrationTestCase
{
    private const TOKEN = 'test-token-0123456789abcdef';
    private const OPTIONS = ['sys_metrics_enabled', 'sys_metrics_token', 'sys_metrics_active', 'sys_metrics_cache_time', 'sys_cron_success_time', 'sys_ssl_expiry_time'];

    private array $_aBackup = [];
    private array $_aCacheKeys = [];
    private array $_aObjects = [];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::OPTIONS as $sOption)
            $this->_aBackup[$sOption] = getParam($sOption);

        setParam('sys_metrics_enabled', 'on');
        setParam('sys_metrics_token', self::TOKEN);
        setParam('sys_metrics_cache_time', '0');
    }

    protected function tearDown(): void
    {
        $oCache = BxDolDb::getInstance()->getDbCacheObject();
        foreach ($this->_aCacheKeys as $sKey)
            $oCache->delData($sKey);

        foreach ($this->_aObjects as $sObject)
            BxDolDb::getInstance()->query("DELETE FROM `sys_objects_metrics` WHERE `object` = :object", ['object' => $sObject]);

        foreach ($this->_aBackup as $sOption => $mixedValue)
            setParam($sOption, $mixedValue);

        parent::tearDown();
    }

    protected function service(): BxTemplServicesObservability
    {
        return new BxTemplServicesObservability();
    }

    protected function response(string $sMethod = 'GET', ?string $sToken = self::TOKEN): array
    {
        return $this->service()->getMetricsResponse($sMethod, $sToken === null ? '' : 'Bearer ' . $sToken);
    }

    protected function select(array $a): array
    {
        setParam('sys_metrics_active', implode(',', $a));
        $this->_aCacheKeys[] = BxDolMetrics::getInstance()->getCacheKey($a);

        return $a;
    }

    protected function addObject(string $sObject, string $sModule, string $sClass, string $sType = 'gauge'): void
    {
        BxDolDb::getInstance()->query("INSERT INTO `sys_objects_metrics` (`object`, `module`, `title`, `help`, `type`, `class_name`, `class_file`, `order`) VALUES (:object, :module, '_sys_metric_users', 'A test metric.', :type, :class, '', 99)", [
            'object' => $sObject,
            'module' => $sModule,
            'type' => $sType,
            'class' => $sClass,
        ]);
        $this->_aObjects[] = $sObject;
    }

    public function testDisabledIs404()
    {
        setParam('sys_metrics_enabled', '');

        $a = $this->response();
        $this->assertSame(404, $a['code']);
        $this->assertSame('', $a['body']);
        $this->assertArrayNotHasKey('WWW-Authenticate', $a['headers']);
    }

    public function testEmptyTokenIs404()
    {
        setParam('sys_metrics_token', '');

        $this->assertFalse(BxDolMetrics::getInstance()->isEnabled());
        $this->assertSame(404, $this->response('GET', 'anything')['code']);
        $this->assertSame(404, $this->response('GET', null)['code']);
    }

    public function testMissingOrWrongTokenIs401()
    {
        foreach ([null, 'wrong', self::TOKEN . 'x', substr(self::TOKEN, 0, -1)] as $sToken) {
            $a = $this->response('GET', $sToken);
            $this->assertSame(401, $a['code'], (string)$sToken);
            $this->assertStringStartsWith('Bearer', $a['headers']['WWW-Authenticate']);
            $this->assertStringNotContainsString('una_up', $a['body']);
        }

        // Only the Bearer scheme is accepted, and the token is not taken from a query string.
        $this->assertSame(401, $this->service()->getMetricsResponse('GET', 'Basic ' . self::TOKEN)['code']);
        $this->assertSame(401, $this->service()->getMetricsResponse('GET', self::TOKEN)['code']);

        $aGet = $_GET;
        $_GET['token'] = self::TOKEN;
        try {
            $this->assertSame(401, $this->service()->getMetricsResponse('GET', '')['code']);
        } finally {
            $_GET = $aGet;
        }
    }

    public function testOtherMethodsAre405()
    {
        foreach (['POST', 'PUT', 'DELETE', 'PATCH'] as $sMethod) {
            $a = $this->response($sMethod);
            $this->assertSame(405, $a['code'], $sMethod);
            $this->assertSame('GET, HEAD', $a['headers']['Allow']);
        }

        // An unauthorized POST does not tell that the method is wrong.
        $this->assertSame(401, $this->response('POST', 'wrong')['code']);
    }

    public function testGetAndHeadAre200()
    {
        $this->select(['una_users']);

        foreach (['GET', 'HEAD', 'get'] as $sMethod) {
            $a = $this->response($sMethod);
            $this->assertSame(200, $a['code'], $sMethod);
            $this->assertSame('text/plain; version=0.0.4; charset=utf-8', $a['headers']['Content-Type']);
            $this->assertSame('no-store', $a['headers']['Cache-Control']);
        }
    }

    public function testAlwaysIncludesUpAndBuildInfo()
    {
        $this->select([]);

        $s = $this->response()['body'];
        $this->assertStringContainsString("# TYPE una_up gauge\nuna_up 1\n", $s);
        $this->assertStringContainsString('una_build_info{version="' . BxDolMetrics::escapeLabelValue(bx_get_ver()) . '"} 1', $s);
        $this->assertStringNotContainsString('una_users', $s);
    }

    public function testOnlySelectedMetricsAreServed()
    {
        $this->select(['una_users', 'una_users_online', 'no_such_metric']);

        $s = $this->response()['body'];
        $this->assertMatchesRegularExpression('/^una_users \d+$/m', $s);
        $this->assertMatchesRegularExpression('/^una_users_online \d+$/m', $s);
        $this->assertStringNotContainsString('una_users_new_today', $s);
        $this->assertStringNotContainsString('no_such_metric', $s);
        $this->assertStringNotContainsString('una_cron_last_success', $s);
    }

    public function testPaymentMetricsAreOptionalAndCountRegistrationsRatherThanLines(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_payment'))
            $this->markTestSkipped('Payment is not enabled.');

        $aNames = ['una_orders_created_today', 'una_payments_registered_today'];
        $aOptions = $this->service()->serviceGetOptionsMetrics();
        $this->select(['una_users']);
        $sOff = $this->response()['body'];
        $iFrom = strtotime('today');
        $iUntil = strtotime('tomorrow', $iFrom);
        $oDb = BxDolModule::getInstance('bx_payment')->_oDb;
        $aBefore = [];
        foreach ($aNames as $sName) {
            $this->assertNotEmpty($aOptions[$sName]);
            $this->assertStringNotContainsString($sName, $sOff);
            $aBefore[$sName] = $oDb->getMetricCount($sName, $iFrom, $iUntil);
            $this->assertIsInt($aBefore[$sName]);
        }
        $this->assertNull($oDb->getMetricCount('unknown', $iFrom, $iUntil));

        $aOrders = [];
        $aLines = [];
        $sLicense = bin2hex(random_bytes(8));
        try {
            foreach ([$iFrom, $iUntil - 1, $iFrom - 1, $iUntil] as $iDate) {
                $oDb->query("INSERT INTO `bx_payment_transactions_pending` (`date`, `items`, `customs`, `data`) VALUES (:date, '', '', '')", ['date' => $iDate]);
                $aOrders[] = (int)$oDb->lastId();
            }

            // Two lines for one payment, another registration on the same order,
            // a free line, a missing license and two payments outside the day.
            foreach ([[$sLicense, 5, $iFrom], [$sLicense, 7, $iFrom], ['second', 1, $iUntil - 1],
                ['free', 0, $iFrom], ['', 1, $iFrom], ['earlier', 1, $iFrom - 1], ['later', 1, $iUntil]] as [$sKey, $iAmount, $iDate]) {
                $oDb->query("INSERT INTO `bx_payment_transactions` (`date`, `pending_id`, `license`, `amount`) VALUES (:date, :orderId, :license, :amount)",
                    ['date' => $iDate, 'orderId' => $aOrders[0], 'license' => $sKey, 'amount' => $iAmount]);
                $aLines[] = (int)$oDb->lastId();
            }

            $this->select($aNames);
            $sText = $this->response()['body'];
            foreach ($aNames as $sName) {
                $this->assertStringContainsString("# TYPE $sName gauge\n", $sText);
                $this->assertStringContainsString("\n$sName " . ($aBefore[$sName] + 2) . "\n", $sText);
                $this->assertStringNotContainsString($sName . '{', $sText);
            }
            $this->assertStringNotContainsString($sLicense, $sText);
        } finally {
            foreach ($aLines as $iLine)
                $oDb->query("DELETE FROM `bx_payment_transactions` WHERE `id` = :id", ['id' => $iLine]);
            foreach ($aOrders as $iOrder) {
                $oDb->query("DELETE FROM `bx_payment_transactions_pending` WHERE `id` = :id", ['id' => $iOrder]);
            }
        }
    }

    public function testSystemMetricsValues()
    {
        $this->select(['una_users', 'una_users_new_today', 'una_users_online']);

        $s = $this->response()['body'];
        preg_match('/^una_users (\d+)$/m', $s, $aUsers);
        preg_match('/^una_users_new_today (\d+)$/m', $s, $aNew);
        $this->assertNotEmpty($aUsers);
        $this->assertNotEmpty($aNew);
        $this->assertLessThanOrEqual((int)$aUsers[1], (int)$aNew[1]);
        $this->assertSame((int)BxDolDb::getInstance()->getOne("SELECT COUNT(*) FROM `sys_accounts` WHERE `name` <> 'Robot'"), (int)$aUsers[1]);
    }

    public function testTimestampMetricsAreLeftOutUntilSet()
    {
        $this->select(['una_cron_last_success_timestamp_seconds', 'una_ssl_cert_expiry_timestamp_seconds']);

        setParam('sys_cron_success_time', '0');
        setParam('sys_ssl_expiry_time', '0');
        $s = $this->response()['body'];
        $this->assertStringNotContainsString('una_cron_last_success_timestamp_seconds', $s);
        $this->assertStringNotContainsString('una_ssl_cert_expiry_timestamp_seconds', $s);

        setParam('sys_cron_success_time', '1767225600');
        setParam('sys_ssl_expiry_time', '1800000000');
        $s = $this->response()['body'];
        $this->assertStringContainsString("una_cron_last_success_timestamp_seconds 1767225600\n", $s);
        $this->assertStringContainsString("una_ssl_cert_expiry_timestamp_seconds 1800000000\n", $s);
    }

    public function testValueThatCannotBeComputedIsNaN()
    {
        $this->addObject('una_test_nan', 'system', 'BxDolMetricTestNull');
        $this->select(['una_test_nan']);

        $this->assertStringContainsString("una_test_nan NaN\n", $this->response()['body']);
    }

    public function testCounterTypeIsKept()
    {
        $this->addObject('una_test_events_total', 'system', 'BxDolMetricTestNull', 'counter');
        $this->select(['una_test_events_total']);

        $this->assertStringContainsString("# TYPE una_test_events_total counter\n", $this->response()['body']);
    }

    public function testMetricOfDisabledModuleIsNotServedNorOffered()
    {
        $this->addObject('una_test_nomodule', 'bx_no_such_module', 'BxDolMetricTestNull');
        $this->select(['una_test_nomodule']);

        $this->assertStringNotContainsString('una_test_nomodule', $this->response()['body']);
        $this->assertArrayNotHasKey('una_test_nomodule', BxDolMetrics::getInstance()->getOptions());
    }

    public function testMissingClassDropsOnlyItsMetric()
    {
        $this->addObject('una_test_noclass', 'system', 'BxDolMetricNoSuchClass');
        $this->select(['una_test_noclass', 'una_users']);

        $s = $this->response()['body'];
        $this->assertStringNotContainsString('una_test_noclass', $s);
        $this->assertStringContainsString('una_users ', $s);
    }

    public function testOptionsOfActiveSetting()
    {
        $a = $this->service()->serviceGetOptionsMetrics();
        foreach (['una_users', 'una_users_new_today', 'una_users_online', 'una_cron_last_success_timestamp_seconds', 'una_ssl_cert_expiry_timestamp_seconds'] as $sObject) {
            $this->assertArrayHasKey($sObject, $a);
            $this->assertNotSame('', $a[$sObject]);
        }
    }

    public function testInstallDefaults()
    {
        // The options hold the live values, and install/ is not on every site (CI removes it after the install),
        // so the defaults are read from the migration, which has the same rows as install/sql/system.sql.
        $sFile = BX_DIRECTORY_PATH_ROOT . 'migrations/2026121702_install_site_metrics.sql';
        $this->assertFileExists($sFile);
        $sSql = file_get_contents($sFile);
        $this->assertStringContainsString("'sys_metrics_active', '_adm_stg_cpt_option_sys_metrics_active', '', 'una_users,una_users_new_today,una_users_online,una_cron_last_success_timestamp_seconds,una_ssl_cert_expiry_timestamp_seconds', 'list'", $sSql);
        $this->assertStringContainsString("'sys_metrics_enabled', '_adm_stg_cpt_option_sys_metrics_enabled', '_adm_stg_inf_option_sys_metrics_enabled', '', 'checkbox'", $sSql);
        $this->assertStringContainsString("'sys_metrics_token', '_adm_stg_cpt_option_sys_metrics_token', '_adm_stg_inf_option_sys_metrics_token', '', 'digit'", $sSql);
    }

    public function testTextIsCached()
    {
        $this->select(['una_cron_last_success_timestamp_seconds']);
        setParam('sys_metrics_cache_time', '60');

        setParam('sys_cron_success_time', '1700000001');
        $this->assertStringContainsString('una_cron_last_success_timestamp_seconds 1700000001', $this->response()['body']);

        setParam('sys_cron_success_time', '1700000002');
        $this->assertStringContainsString('una_cron_last_success_timestamp_seconds 1700000001', $this->response()['body']);

        setParam('sys_metrics_cache_time', '0');
        $this->assertStringContainsString('una_cron_last_success_timestamp_seconds 1700000002', $this->response()['body']);
    }

    public function testCacheFollowsTheSelection()
    {
        setParam('sys_metrics_cache_time', '60');

        $this->select(['una_users']);
        $this->assertStringContainsString('una_users ', $this->response()['body']);

        $this->select(['una_users_online']);
        $s = $this->response()['body'];
        $this->assertStringContainsString('una_users_online ', $s);
        $this->assertStringNotContainsString("\nuna_users ", $s);
    }

    public function testEnsureTokenMakesOneOnlyWhenEmpty()
    {
        $oMetrics = BxDolMetrics::getInstance();

        $this->assertSame(self::TOKEN, $oMetrics->ensureToken());

        setParam('sys_metrics_token', '');
        $sToken = $oMetrics->ensureToken();
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $sToken);
        $this->assertSame($sToken, getParam('sys_metrics_token'));
        $this->assertSame($sToken, $oMetrics->ensureToken());

        setParam('sys_metrics_token', '  ');
        $this->assertNotSame('', trim($oMetrics->ensureToken()));
    }

    public function testStudioShowsAGeneratedToken()
    {
        setParam('sys_metrics_token', '');

        $oOptions = (new ReflectionClass('BxTemplStudioOptions'))->newInstanceWithoutConstructor();
        $sToken = (string)$this->bxCallProtected($oOptions, 'getCustomValueSysMetricsToken', [], '');

        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $sToken);
        $this->assertSame($sToken, getParam('sys_metrics_token'));
        $this->assertSame('keep', $this->bxCallProtected($oOptions, 'getCustomValueSysMetricsToken', [], 'keep'));
    }

    public function testRouteIsDefinedAndCallable()
    {
        $aRule = BxDolDb::getInstance()->getRow("SELECT * FROM `sys_rewrite_rules` WHERE `preg` = '^observability/metrics/?$'");
        $this->assertNotEmpty($aRule);
        $this->assertSame('1', (string)$aRule['active']);

        foreach (['observability/metrics', 'observability/metrics/'] as $sPath)
            $this->assertSame(1, preg_match('#' . $aRule['preg'] . '#i', $sPath));
        $this->assertSame(0, preg_match('#' . $aRule['preg'] . '#i', 'observability/metrics/extra'));
        $this->assertSame(0, preg_match('#' . $aRule['preg'] . '#i', 'xobservability/metrics'));

        $a = BxDolService::decodeServiceCall($aRule['service']);
        $this->assertSame('system', $a['module']);
        $this->assertSame('metrics', $a['method']);
        $this->assertSame('TemplServicesObservability', $a['class']);
        $this->assertTrue(BxDolRequest::serviceExists('system', 'metrics', 'TemplServicesObservability'));
        $this->assertTrue(BxDolRequest::serviceExists('system', 'get_options_metrics', 'TemplServicesObservability'));
    }

    public function testStudioSettingsAreDefined()
    {
        $oDb = BxDolDb::getInstance();
        $this->assertSame('advanced', (string)$oDb->getOne("SELECT `tt`.`name` FROM `sys_options_categories` AS `tc` INNER JOIN `sys_options_types` AS `tt` ON `tc`.`type_id` = `tt`.`id` WHERE `tc`.`name` = 'sys_metrics'"));

        foreach (['sys_metrics_enabled', 'sys_metrics_token', 'sys_metrics_active', 'sys_metrics_cache_time'] as $sOption)
            $this->assertSame('sys_metrics', (string)$oDb->getOne("SELECT `tc`.`name` FROM `sys_options` AS `to` INNER JOIN `sys_options_categories` AS `tc` ON `to`.`category_id` = `tc`.`id` WHERE `to`.`name` = :name", ['name' => $sOption]), $sOption);

        foreach (['sys_cron_success_time', 'sys_ssl_expiry_time'] as $sOption)
            $this->assertSame('hidden', (string)$oDb->getOne("SELECT `tc`.`name` FROM `sys_options` AS `to` INNER JOIN `sys_options_categories` AS `tc` ON `to`.`category_id` = `tc`.`id` WHERE `to`.`name` = :name", ['name' => $sOption]), $sOption);

        $this->assertSame('list', (string)$oDb->getOne("SELECT `type` FROM `sys_options` WHERE `name` = 'sys_metrics_active'"));
        $this->assertSame('checkbox', (string)$oDb->getOne("SELECT `type` FROM `sys_options` WHERE `name` = 'sys_metrics_enabled'"));
    }

    public function testStudioExportLeavesOutTokenAndRuntimeValues()
    {
        class_exists('BxTemplStudioOptions'); // loads BxDolStudioOptions

        foreach (['sys_metrics_token', 'sys_cron_success_time', 'sys_ssl_expiry_time'] as $sOption)
            $this->assertContains($sOption, BxDolStudioOptions::EXPORT_EXCLUDE, $sOption);
    }
}
