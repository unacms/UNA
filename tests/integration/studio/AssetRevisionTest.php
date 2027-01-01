<?php

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestWith;

#[Group('integration')]
class AssetRevisionTest extends BxDolIntegrationTestCase
{
    #[TestWith(['on'])]
    #[TestWith([''])]
    public function testDesignerRefreshesOnlyAfterAnEffectiveChange(string $sCss): void
    {
        require_once(BX_DIRECTORY_PATH_ROOT . 'studio/inc/utils.inc.php'); // The Designer returns bx_get_js_result().
        $this->bxLoginAsAdmin();
        $aBackup = [];
        foreach (['sys_revision', 'sys_template_cache_css_enable', 'sys_pwa_manifest_name', 'sys_pwa_manifest_short_name',
            'sys_pwa_manifest_description', 'sys_pwa_manifest_background_color', 'sys_pwa_manifest_theme_color',
            'sys_pwa_sw_enable', 'sys_pwa_sw_offline', 'sys_pwa_sw_cache'] as $sOption)
            $aBackup[$sOption] = getParam($sOption);

        $oPrevious = BxDolCacheUtilities::getInstance();
        try {
            setParam('sys_template_cache_css_enable', $sCss);
            $GLOBALS['bxDolClasses'][BxDolCacheUtilities::class] = new BxDolCacheUtilities();
            $oDesigner = new BxTemplStudioDesigner();
            $this->bxCallProtected($oDesigner, 'saveSettingValues', ['template' => getParam('template')]);
            $this->assertSame((string)$aBackup['sys_revision'], (string)getParam('sys_revision', false));

            $oForm = new class {
                public function getCleanValue($sKey)
                {
                    return match ($sKey) {
                        'sys_pwa_sw_offline' => ' /offline-test ',
                        'sys_pwa_sw_cache' => ' cache-test ',
                        default => getParam($sKey),
                    };
                }
            };
            setParam('sys_pwa_sw_offline', 'offline-before');
            $oDesigner->submitPwa($oForm);
            $this->assertSame('offline-test', getParam('sys_pwa_sw_offline'));
            $this->assertSame('cache-test', getParam('sys_pwa_sw_cache'));
            $this->assertSame((int)$aBackup['sys_revision'] + 1, (int)getParam('sys_revision', false));

            $GLOBALS['bxDolClasses'][BxDolCacheUtilities::class] = new BxDolCacheUtilities();
            $oDesigner->submitPwa($oForm);
            $this->assertSame((int)$aBackup['sys_revision'] + 1, (int)getParam('sys_revision', false));
        } finally {
            $GLOBALS['bxDolClasses'][BxDolCacheUtilities::class] = $oPrevious;
            foreach ($aBackup as $sOption => $sValue)
                setParam($sOption, $sValue);
            BxDolDb::getInstance()->cacheParams(true, true);
        }
    }

    #[TestWith(['system', 0, 0, false])]
    #[TestWith(['current', 1, 0, false])]
    #[TestWith(['missing', 1, 0, false])]
    #[TestWith(['system', 1, 0, true])]
    #[TestWith(['current', 0, 0, true])]
    #[TestWith(['delete', 0, 0, false])]
    #[TestWith(['delete', 1, 0, true])]
    #[TestWith(['delete', 0, 1, true])]
    public function testMixChangesRefreshOnlyWhenVisible(string $sAction, int $iActive, int $iPublished, bool $bRefresh): void
    {
        $this->bxLoginAsAdmin();
        $oDb = BxDolDb::getInstance();
        $sName = uniqid('revision_');
        $sRevision = (string)getParam('sys_revision');
        $sCss = getParam('sys_template_cache_css_enable');
        $oPrevious = BxDolCacheUtilities::getInstance();
        $oDb->query("INSERT INTO `sys_options_mixes` SET `name` = :name, `type` = :type, `active` = :active, `published` = :published",
            ['name' => $sName, 'type' => $sName, 'active' => $iActive, 'published' => $iPublished]);
        $iId = (int)$oDb->lastId();
        $this->assertGreaterThan(0, $iId);
        try {
            setParam('sys_template_cache_css_enable', 'on');
            $GLOBALS['bxDolClasses'][BxDolCacheUtilities::class] = new BxDolCacheUtilities();
            $oOptions = new BxTemplStudioOptions($sName);
            $aResult = match ($sAction) {
                'delete' => $oOptions->deleteMix($iId),
                'system' => $oOptions->selectMix(BX_DOL_STUDIO_STG_MIX_SYSTEM),
                'missing' => $oOptions->selectMix($sName . '_missing'),
                'current' => $oOptions->selectMix($sName),
            };
            $this->assertArrayHasKey($sAction === 'missing' ? 'message' : 'eval', $aResult);
            $aMix = $oDb->getRow("SELECT `active` FROM `sys_options_mixes` WHERE `id` = :id", ['id' => $iId]);
            if ($sAction === 'delete')
                $this->assertEmpty($aMix);
            else
                $this->assertSame($sAction === 'system' ? 0 : 1, (int)$aMix['active']);
            $this->assertSame((int)$sRevision + (int)$bRefresh, (int)getParam('sys_revision', false));
        } finally {
            $oDb->query("DELETE FROM `sys_options_mixes` WHERE `id` = :id", ['id' => $iId]);
            $GLOBALS['bxDolClasses'][BxDolCacheUtilities::class] = $oPrevious;
            setParam('sys_template_cache_css_enable', $sCss);
            setParam('sys_revision', $sRevision);
            $oDb->cacheParams(true, true);
        }
    }

    public function testSwitchMixKeepsOtherCategoriesAndRejectsForeignSelection(): void
    {
        $this->bxLoginAsAdmin();
        $oDb = BxDolDb::getInstance();
        $sType = uniqid('revision_');
        $sRevision = (string)getParam('sys_revision');
        $sCss = getParam('sys_template_cache_css_enable');
        $oPrevious = BxDolCacheUtilities::getInstance();
        try {
            setParam('sys_template_cache_css_enable', 'on');
            $GLOBALS['bxDolClasses'][BxDolCacheUtilities::class] = new BxDolCacheUtilities();
            foreach (['first' => 1, 'second' => 0, 'other' => 1] as $sMix => $iActive)
                $oDb->query("INSERT INTO `sys_options_mixes` SET `name` = :name, `type` = :type, `category` = :category, `active` = :active",
                    ['name' => $sType . $sMix, 'type' => $sType, 'category' => $sMix === 'other' ? 'other' : 'main', 'active' => $iActive]);

            $oOptions = new BxTemplStudioOptions($sType, 'main');
            $this->assertArrayHasKey('message', $oOptions->selectMix($sType . 'other'));
            $this->assertSame($sRevision, (string)getParam('sys_revision', false));
            $this->assertArrayHasKey('eval', $oOptions->selectMix($sType . 'second'));
            $this->assertSame([$sType . 'other', $sType . 'second'], $oDb->getColumn(
                "SELECT `name` FROM `sys_options_mixes` WHERE `type` = :type AND `active` = 1 ORDER BY `name`", ['type' => $sType]));
            $this->assertSame((int)$sRevision + 1, (int)getParam('sys_revision', false));
        } finally {
            $oDb->query("DELETE FROM `sys_options_mixes` WHERE `type` = :type", ['type' => $sType]);
            $GLOBALS['bxDolClasses'][BxDolCacheUtilities::class] = $oPrevious;
            setParam('sys_template_cache_css_enable', $sCss);
            setParam('sys_revision', $sRevision);
            $oDb->cacheParams(true, true);
        }
    }

    public function testDesignAlertsRefreshPublishedAssetsOnly(): void
    {
        $oPrevious = BxDolCacheUtilities::getInstance();
        $sRevision = (string)getParam('sys_revision');
        $sEnabled = getParam('sys_template_cache_css_enable');
        try {
            setParam('sys_template_cache_css_enable', 'on');
            $GLOBALS['bxDolClasses'][BxDolCacheUtilities::class] = new BxDolCacheUtilities();
            $oService = new BxTemplStudioDesignServices();
            $oAlert = (object)['aExtras' => ['category' => ['type_group' => 'templates'], 'private_mix' => true]];
            $oService->serviceAlertResponseSettingsSave($oAlert);
            $this->assertSame($sRevision, (string)getParam('sys_revision', false));

            // Existing callers can still request a refresh without supplying mix metadata.
            unset($oAlert->aExtras['private_mix']);
            $oService->serviceAlertResponseSettingsSave($oAlert);
            $this->assertSame((int)$sRevision + 1, (int)getParam('sys_revision', false));
        } finally {
            $GLOBALS['bxDolClasses'][BxDolCacheUtilities::class] = $oPrevious;
            setParam('sys_template_cache_css_enable', $sEnabled);
            setParam('sys_revision', $sRevision);
        }
    }

    public function testEnableRefreshesOnlyOnceAfterSuccess(): void
    {
        $this->bxLoginAsAdmin();
        // The installer utility defines the result codes used by the automatic disable step.
        BxDolStudioInstallerUtils::getInstance();
        $oInstaller = new class extends BxDolStudioInstaller {
            public function __construct()
            {
                $this->_aConfig = ['home_uri' => 'revision_fixture', 'name' => 'bx_revision_fixture'];
                $this->oDb = new class {
                    public function getModuleByUri($sUri)
                    {
                        return ['uri' => $sUri, 'enabled' => 0, 'name' => 'bx_revision_fixture', 'id' => 0];
                    }

                    public function enableModuleByUri($sUri) {}
                };
            }

            protected function _perform($sOperationName, $aParams = array())
            {
                if ($aParams['refresh']) {
                    BxDolCacheUtilities::getInstance()->clearAndRefresh('css');
                }
                return ['result' => $aParams['success']];
            }

            protected function cleanupMemoryAfterAction($sModuleName, $sModuleUri, $iModuleId) {}
            protected function _onEnableAfter() {}
            protected function actionExecuteSqlAddons($sOperation) {}
        };

        $this->assertRevisionAfterOperation([$oInstaller, 'enable']);
    }

    public function testUpdateRefreshesOnlyOnceAfterSuccess(): void
    {
        $this->bxLoginAsAdmin();
        $oUpdater = new class extends BxDolStudioUpdater {
            public function __construct()
            {
                $this->_aConfig = [
                    'module_dir' => 'test/revision_fixture/', 'module_uri' => 'revision_fixture',
                    'title' => 'Revision fixture', 'version_from' => '1.0.0', 'version_to' => '1.0.1',
                ];
                $this->oDb = new class {
                    public function getModulesBy($aParams)
                    {
                        return ['id' => 0, 'version' => '1.0.0'];
                    }

                    public function updateModule($aSet, $aWhere) {}
                    public function setModuleDeprecation($iId, $aConfig) {}
                    public function setModulePreview($iId, $aConfig) {}
                };
            }

            protected function _isCompatibleWith() { return true; }
            public function hashFiles($sPath, &$aFiles) {}
            public function hashCheck($aFiles, $iModuleId) { return [[], 0]; }
            public function delete($aParams) {}

            protected function _perform($sOperationName, $aParams = array())
            {
                if ($aParams['refresh']) {
                    BxDolCacheUtilities::getInstance()->clearAndRefresh('css');
                }
                return ['result' => $aParams['success']];
            }
        };

        $this->assertRevisionAfterOperation([$oUpdater, 'update']);
    }

    private function assertRevisionAfterOperation(callable $operation): void
    {
        $oPrevious = BxDolCacheUtilities::getInstance();
        $sRevision = (string)getParam('sys_revision');
        $sCss = getParam('sys_template_cache_css_enable');
        try {
            setParam('sys_template_cache_css_enable', 'on');
            foreach ([[true, true], [false, false], [true, false]] as [$bSuccess, $bRefresh]) {
                $GLOBALS['bxDolClasses'][BxDolCacheUtilities::class] = new BxDolCacheUtilities();
                $iBefore = (int)getParam('sys_revision', false);
                $aResult = $operation(['success' => $bSuccess, 'refresh' => $bRefresh]);
                $this->assertSame($bSuccess, $aResult['result']);
                $this->assertSame($iBefore + (int)$bSuccess, (int)getParam('sys_revision', false));
            }
        } finally {
            $GLOBALS['bxDolClasses'][BxDolCacheUtilities::class] = $oPrevious;
            setParam('sys_template_cache_css_enable', $sCss);
            setParam('sys_revision', $sRevision);
        }
    }

    public function testAutomaticAssetCleanupKeepsPublicUrls(): void
    {
        $sRevision = (string)getParam('sys_revision');
        $sCss = getParam('sys_template_cache_css_enable');
        $sJs = getParam('sys_template_cache_js_enable');
        try {
            setParam('sys_template_cache_css_enable', 'on');
            setParam('sys_template_cache_js_enable', 'on');
            $sHash = bx_site_hash('test');
            $oCache = new BxDolCacheUtilities();
            foreach (['css', 'js'] as $sCache) {
                $this->assertSame(0, $oCache->clear($sCache)['code']);
                $this->assertSame($sHash, bx_site_hash('test'));
                $this->assertSame($sRevision, (string)getParam('sys_revision', false));
            }
        } finally {
            setParam('sys_template_cache_css_enable', $sCss);
            setParam('sys_template_cache_js_enable', $sJs);
            setParam('sys_revision', $sRevision);
        }
    }

    public function testAnUnsuccessfulRefreshDoesNotConsumeTheRevision(): void
    {
        $sRevision = (string)getParam('sys_revision');
        $oCache = new class extends BxDolCacheUtilities {
            public $iResult = 1;

            public function clear($sCache)
            {
                return ['code' => $this->iResult];
            }
        };

        try {
            $this->assertSame(1, $oCache->clearAndRefresh('css')['code']);
            $this->assertSame($sRevision, (string)getParam('sys_revision', false));
            $oCache->iResult = 0;
            $this->assertSame(0, $oCache->clearAndRefresh('js')['code']);
            $this->assertSame((int)$sRevision + 1, (int)getParam('sys_revision', false));
        } finally {
            setParam('sys_revision', $sRevision);
        }
    }

    public function testExplicitAssetClearsRefreshUrlsOnceAndOtherClearsKeepThem(): void
    {
        $sRevision = (string)getParam('sys_revision');
        $sCss = getParam('sys_template_cache_css_enable');
        $sJs = getParam('sys_template_cache_js_enable');
        $oCache = new BxDolCacheUtilities();
        try {
            setParam('sys_template_cache_css_enable', 'on');
            setParam('sys_template_cache_js_enable', '');
            $sHash = bx_site_hash('test');
            $this->assertFalse($oCache->clearAndRefresh('js'));
            setParam('sys_template_cache_js_enable', 'on');
            $this->assertSame(0, $oCache->clearAndRefresh('less')['code']);
            $this->assertSame($sHash, bx_site_hash('test'));
            $this->assertSame((int)$sRevision, (int)getParam('sys_revision', false));

            $this->assertSame(0, $oCache->clearAndRefresh('css')['code']);
            $this->assertNotSame($sHash, bx_site_hash('test'));
            $this->assertSame(0, $oCache->clearAndRefresh('js')['code']);
            $this->assertSame((int)$sRevision + 1, (int)getParam('sys_revision', false));
        } finally {
            setParam('sys_template_cache_css_enable', $sCss);
            setParam('sys_template_cache_js_enable', $sJs);
            setParam('sys_revision', $sRevision);
        }
    }
}
