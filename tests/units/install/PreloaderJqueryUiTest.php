<?php

/**
 * Only the Studio compatibility setting may load the local jQuery UI script.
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

    public function testOnlyTheLegacyScriptIsBuiltForExtensions(): void
    {
        $package = json_decode(self::read('package.json'), true);
        $scripts = $package['scripts'];
        $this->assertStringContainsString('cp ../../node_modules/jquery-ui/dist/jquery-ui.min.js .', $scripts['build:jquery-ui']);
        $this->assertStringNotContainsString('jquery-ui.position.js', $scripts['build:jquery-ui']);
        $this->assertFileDoesNotExist(__DIR__ . '/../../../template/css/jquery-ui/jquery-ui.min.css');
        $this->assertArrayNotHasKey('jquery-ui-timepicker-addon', $package['dependencies']);
        $this->assertArrayNotHasKey('build:timepicker-addon', $scripts);
        $this->assertArrayNotHasKey('build:jquery-touch-punch', $scripts);
        $this->assertStringNotContainsString('jqueryui-touch-punch', self::read('bower.json'));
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

    public function testOrdinaryPagesAndDynamicFormsDoNotRequestTheWidgets(): void
    {
        foreach ([
            'install/classes/BxDolInstallView.php',
            'template/scripts/BxBaseLabel.php',
            'template/scripts/BxBasePrivacy.php',
            'studio/template/scripts/BxBaseStudioBadges.php',
            'studio/template/scripts/BxBaseStudioAudit.php',
            'studio/template/scripts/BxBaseStudioFunctions.php',
            'modules/boonex/antispam/classes/BxAntispamGridIpTable.php',
            'modules/boonex/se_migration/classes/BxSEMigStudioPage.php',
            'modules/boonex/dolphin_migration/classes/BxDolMStudioPage.php',
            'modules/boonex/payment/classes/BxPaymentTemplate.php',
            'modules/boonex/resources/classes/BxResourcesTemplate.php',
            'modules/boonex/tasks/classes/BxTasksTemplate.php',
        ] as $file) {
            $source = self::read($file);
            $this->assertStringNotContainsString('jquery-ui/', $source, $file);
            $this->assertStringNotContainsString('jquery-ui.custom.min.js', $source, $file);
            $this->assertStringNotContainsString('jQuery.ui.', $source, $file);
        }
    }

    public function testLegacyRequestsRespectTheSiteSetting(): void
    {
        $form = self::read('template/scripts/BxBaseFormView.php');
        $this->assertStringNotContainsString('jquery-ui.min.css', $form);
        $this->assertStringContainsString('typeof(jQuery.fn.sortable)', $form);
        $source = self::read('inc/js/functions.js');
        $this->assertStringContainsString('function bx_jquery_ui (fCallback)', $source);
        $this->assertStringNotContainsString('plugins_public/jquery-ui/', $source);

        $form = new class(['form_attrs' => ['id' => 'old-extension'], 'inputs' => []]) extends BxTemplFormView {
            public function assets(): string
            {
                $before = self::$_isCssJsUiSortableAdded;
                try {
                    self::$_isCssJsUiSortableAdded = false;
                    $this->addCssJsUi();
                    return json_encode([$this->_aJs, $this->_aCss]);
                } finally {
                    self::$_isCssJsUiSortableAdded = $before;
                }
            }
        };
        $original = getParam('sys_preload_jquery_ui');
        try {
            setParam('sys_preload_jquery_ui', '');
            $this->assertStringNotContainsString('jquery-ui', $form->assets());
            setParam('sys_preload_jquery_ui', 'on');
            $this->assertStringContainsString('jquery-ui.min.js', $form->assets());
        } finally {
            setParam('sys_preload_jquery_ui', $original);
        }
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

        $form = self::read('template/scripts/BxBaseFormView.php');
        $this->assertSame(1, substr_count($form, '$this->addCssJsUiSortable()'));
        $this->assertStringNotContainsString('$this->addCssJsUi()', $form);
        $package = json_decode(self::read('package.json'), true);
        $this->assertArrayHasKey('sortablejs', $package['dependencies']);
        $this->assertStringContainsString('node_modules/sortablejs/Sortable.min.js', $package['scripts']['build:sortablejs']);
        $this->assertStringContainsString('plugins_public/sortablejs/Sortable.min.js', self::read('inc/js/jquery.dolReorder.js'));
    }
}
