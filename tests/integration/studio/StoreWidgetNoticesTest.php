<?php

use PHPUnit\Framework\Attributes\Group;

class StoreWidgetNoticesFixture extends BxDolStudioInstallerUtils
{
    public mixed $answer = null;

    protected function getUpdatesInfo($sModule = '', $bAuthorizedAccess = false)
    {
        return $this->answer;
    }
}

#[Group('integration')]
class StoreWidgetNoticesTest extends BxDolIntegrationTestCase
{
    private StoreWidgetNoticesFixture $installer;
    private string $key;
    private mixed $cache;
    private mixed $original;

    protected function setUp(): void
    {
        parent::setUp();
        $db = BxDolDb::getInstance();
        $this->cache = $db->getDbCacheObject();
        $this->key = $db->genDbCacheKey('std_available_updates');
        $this->original = $this->cache->getData($this->key);
        $this->cache->delData($this->key);
        $this->installer = new StoreWidgetNoticesFixture();
    }

    protected function tearDown(): void
    {
        if (is_array($this->original))
            $this->cache->setData($this->key, $this->original);
        else
            $this->cache->delData($this->key);
        parent::tearDown();
    }

    public function testWidgetUsesLastSiteCheckOnly(): void
    {
        $modules = array_column(BxDolModuleQuery::getInstance()->getModules(), 'name');
        $this->assertGreaterThanOrEqual(2, count($modules));
        $this->assertSame(0, $this->installer->serviceGetWidgetNotices());
        $this->installer->answer = [
            ['name' => $modules[0], 'url' => 'https://example.invalid'],
            ['name' => $modules[1]],
            ['name' => $modules[1]],
            ['name' => 'not_installed'],
        ];
        $this->assertSame($this->installer->answer, $this->installer->checkUpdates());
        $this->assertSame(2, $this->installer->serviceGetWidgetNotices());
        $this->assertStringNotContainsString('example.invalid', json_encode($this->cache->getData($this->key)));

        $this->installer->answer = [];
        $this->installer->checkUpdatesByModule($modules[0]);
        $this->installer->checkUpdates(true);
        $this->assertSame(2, $this->installer->serviceGetWidgetNotices());

        foreach ([false, 'offline', [['error' => 1]]] as $answer) {
            $this->installer->answer = $answer;
            $this->installer->checkUpdates();
            $this->assertSame(2, $this->installer->serviceGetWidgetNotices());
        }

        $this->installer->answer = [];
        $this->installer->checkUpdates();
        $this->assertSame(0, $this->installer->serviceGetWidgetNotices());
    }

    public function testLauncherResolvesProviderAndIgnoresStaleResults(): void
    {
        $db = BxDolDb::getInstance();
        $service = BxDolService::decodeServiceCall($db->getOne("SELECT `cnt_notices` FROM `sys_std_widgets` WHERE `caption`='_adm_wgt_cpt_store' AND `module`='system'"));
        $this->assertSame('get_widget_notices', $service['method']);
        $modules = array_column(BxDolModuleQuery::getInstance()->getModules(), 'version', 'name');
        $snapshot = ['time' => time(), 'version' => bx_get_ver(), 'modules' => array_slice($modules, 0, 2, true)];
        $snapshot['modules'][array_key_first($modules)] = 'earlier';
        $this->cache->setData($this->key, $snapshot);
        $this->assertSame(1, BxDolService::call($service['module'], $service['method'], [[]], $service['class']));

        $this->cache->setData($this->key, ['version' => 'earlier'] + $snapshot);
        $this->assertSame(0, $this->installer->serviceGetWidgetNotices());
        $this->cache->setData($this->key, ['time' => time() - 172801] + $snapshot);
        $this->assertSame(0, $this->installer->serviceGetWidgetNotices());
    }
}
