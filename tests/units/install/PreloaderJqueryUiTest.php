<?php

/**
 * Popup positioning is independent of jQuery UI. Older modules can opt in to
 * preloading it, and forms and grids can still request it on demand.
 */
class PreloaderJqueryUiTest extends BxDolTestCase
{
    const SERVICE = 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:21:"get_preloader_content";s:6:"params";a:1:{i:0;s:12:"jquery_ui_js";}s:5:"class";s:12:"BaseServices";}';

    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return $s;
    }

    public function testTheServiceStringIsValid(): void
    {
        $this->assertSame(['module' => 'system', 'method' => 'get_preloader_content', 'params' => ['jquery_ui_js'], 'class' => 'BaseServices'], unserialize(self::SERVICE));
    }

    public function testInstallSqlAndTheMigration(): void
    {
        $s = self::read('install/sql/system.sql');
        $this->assertStringContainsString("('system', 'js_system', '" . self::SERVICE . "', 1, 3),", $s);
        $this->assertStringNotContainsString("'js_system', 'jquery-ui/jquery-ui.min.js'", $s);

        $s = self::read('tests/fixtures/rc5/migrations/2026111895_jquery_ui_position_only.sql');
        $this->assertStringContainsString("SET `content` = '" . self::SERVICE . "'", $s);
        $this->assertStringContainsString("WHERE `module` = 'system' AND `type` = 'js_system' AND `content` = 'jquery-ui/jquery-ui.min.js';", $s);
    }

    public function testTheBuildMakesThePositionFileFromItsTwoModules(): void
    {
        $a = json_decode(self::read('package.json'), true);
        $s = $a['scripts']['build:jquery-ui'];

        $this->assertStringContainsString('cp ../../node_modules/jquery-ui/dist/jquery-ui.min.js .', $s, 'The whole library stays for the pages that add it.');
        $this->assertStringContainsString('cat ../../node_modules/jquery-ui/ui/version.js ../../node_modules/jquery-ui/ui/position.js > jquery-ui.position.js', $s);
    }

    public function testPreloadingIsOptIn(): void
    {
        $sOption = 'sys_preload_jquery_ui';
        $sOriginal = getParam($sOption);
        $this->assertNotSame(false, $sOriginal);
        $oServices = new BxBaseServices();
        try {
            setParam($sOption, '');
            $this->assertSame('', $oServices->serviceGetPreloaderContent('jquery_ui_js'));
            setParam($sOption, 'on');
            $this->assertSame('{dir_plugins_public}jquery-ui/|jquery-ui.min.js', $oServices->serviceGetPreloaderContent('jquery_ui_js'));
        } finally {
            setParam($sOption, $sOriginal);
        }
    }

    public function testPopupsAndMessengerDoNotRequireThePositionPlugin(): void
    {
        foreach (['inc/js/jquery.dolPopup.js', 'modules/boonex/messenger/js/jot-menu.js'] as $sFile) {
            $s = self::read($sFile);
            $this->assertStringContainsString('.dolPopupPlace(', $s);
            $this->assertDoesNotMatchRegularExpression('/\.position\s*\(\s*\{/', $s);
        }
        $this->assertStringNotContainsString('jquery-ui/jquery.ui.', self::read('modules/boonex/messenger/classes/BxMessengerTemplate.php'));
    }

    public function testNoCodeAsksForAFileTheBuildDoesNotMake(): void
    {
        foreach (['modules/boonex/antispam/classes/BxAntispamGridIpTable.php', 'modules/boonex/se_migration/classes/BxSEMigStudioPage.php', 'modules/boonex/dolphin_migration/classes/BxDolMStudioPage.php'] as $sFile) {
            $s = self::read($sFile);
            $this->assertStringNotContainsString('jquery-ui.custom.min.js', $s, $sFile);
            $this->assertStringContainsString("'jquery-ui/jquery-ui.min.js'", $s, $sFile);
        }
    }

    public function testLaterContentLoadsTheLibraryWhenNoWidgetIsThere(): void
    {
        foreach (['template/scripts/BxBaseFormView.php', 'template/scripts/BxBaseLabel.php', 'template/scripts/BxBasePrivacy.php'] as $sFile) {
            $s = self::read($sFile);
            $this->assertStringNotContainsString('typeof(jQuery.ui.position)', $s, $sFile . ': check for a widget without assuming jQuery.ui exists.');
            $this->assertStringContainsString('typeof(jQuery.fn.sortable)', $s, $sFile);
        }

        $s = self::read('inc/js/functions.js');
        $this->assertStringContainsString('function bx_jquery_ui (fCallback)', $s);
        $this->assertStringContainsString("bx_get_scripts([sUrlRoot + 'plugins_public/jquery-ui/jquery-ui.min.js'], fCallback);", $s);
    }

    public function testStudioReorderingDoesNotLoadOldWidgets(): void
    {
        foreach (['Launcher' => 'launcher', 'BuilderPage' => 'builder_page'] as $class => $script) {
            $includes = self::read('studio/template/scripts/BxBaseStudio' . $class . '.php');
            $this->assertStringNotContainsString('jquery-ui/', $includes);
            $this->assertStringNotContainsString('jquery.ui.touch-punch', $includes);
            $source = self::read('studio/js/' . $script . '.js');
            $this->assertStringContainsString('bx_reorder_values(', $source);
            $this->assertStringNotContainsString('.sortable(', $source);
        }
    }

    public function testCourseListsUseOnDemandReordering(): void
    {
        $this->assertStringNotContainsString('jquery-ui/', self::read('modules/boonex/classes/classes/BxClssModule.php'));
        $source = self::read('modules/boonex/classes/js/main.js');
        $this->assertStringContainsString('bx_reorder(', $source);
        $this->assertStringNotContainsString('.sortable(', $source);
    }

    public function testGridsAndUploadersUseTheOnDemandReorderControl(): void
    {
        $this->assertStringNotContainsString('jquery-ui/', self::read('template/scripts/BxBaseGrid.php'));
        foreach (['inc/js/classes/BxDolGrid.js', 'inc/js/classes/BxDolUploader.js', 'modules/boonex/media/js/BxMediaUploader.js'] as $file) {
            $source = self::read($file);
            $this->assertStringContainsString('bx_reorder_values(', $source, $file);
            $this->assertStringNotContainsString("sortable('serialize'", $source, $file);
            $this->assertStringNotContainsString('bx_jquery_ui(', $source, $file);
        }

        $this->assertStringNotContainsString('$this->addCssJsUiSortable()', self::read('template/scripts/BxBaseFormView.php'));
        $package = json_decode(self::read('package.json'), true);
        $this->assertArrayHasKey('sortablejs', $package['dependencies']);
        $this->assertStringContainsString('node_modules/sortablejs/Sortable.min.js', $package['scripts']['build:sortablejs']);
        $this->assertStringContainsString('plugins_public/sortablejs/Sortable.min.js', self::read('inc/js/jquery.dolReorder.js'));
    }
}
