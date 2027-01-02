<?php

class BxDolPreloaderSiteCssTest extends BxDolTestCase
{
    public function testOnlyStockSiteCssUsesTheSmallerBuild(): void
    {
        $sDir = sys_get_temp_dir() . '/una-css-' . bin2hex(random_bytes(8)) . '/';
        $sBundle = $sDir . 'tailwind/tailwind.site.min.css';
        $sDefault = $sDir . 'tailwind/css/|tailwind.min.css';
        $sCustom = $sDir . 'tailwind/css/|custom.css';
        $oPreloader = new class($sDir) extends BxDolPreloader {
            public function __construct($sDir)
            {
                $this->_aMarkers = ['dir_plugins_public' => $sDir];
                $this->_aTypes = [BX_PRELOADER_TYPE_CSS => ['add' => 'addCssSystem']];
                foreach (['tailwind.min.css', 'custom.css'] as $sFile)
                    $this->_aEntries[] = ['type' => BX_PRELOADER_TYPE_CSS, 'content' => '{dir_plugins_public}tailwind/css/|' . $sFile];
            }
        };
        $oTemplate = new class {
            public $sCodeKey = BX_DOL_TEMPLATE_CODE_KEY;
            public $aFiles = [];

            public function getCodeKey()
            {
                return $this->sCodeKey;
            }

            public function addCssSystem($sFile)
            {
                $this->aFiles[] = $sFile;
            }
        };

        $oPreloader->perform($oTemplate);
        $this->assertSame([$sDefault, $sCustom], $oTemplate->aFiles);

        mkdir(dirname($sBundle), 0700, true);
        try {
            touch($sBundle);
            $oTemplate->aFiles = [];
            $oPreloader->perform($oTemplate);
            $this->assertSame([$sDir . 'tailwind/|tailwind.site.min.css', $sCustom], $oTemplate->aFiles);

            $oTemplate->sCodeKey = BX_DOL_STUDIO_TEMPLATE_CODE_KEY;
            $oTemplate->aFiles = [];
            $oPreloader->perform($oTemplate);
            $this->assertSame([$sDefault, $sCustom], $oTemplate->aFiles);
        } finally {
            unlink($sBundle);
            rmdir(dirname($sBundle));
            rmdir($sDir);
        }
    }

    public function testSiteRtlOverrideFollowsTheCurrentLanguageAndTheme(): void
    {
        $oPreloader = new class extends BxDolPreloader {
            public function __construct()
            {
                $this->_aMarkers = [];
                $this->_aTypes = [BX_PRELOADER_TYPE_CSS => ['add' => 'addCssSystem']];
                foreach (['general.css', 'custom.css'] as $sFile) {
                    $this->_aEntries[] = ['type' => BX_PRELOADER_TYPE_CSS, 'content' => $sFile];
                }
            }
        };
        $oTemplate = new class {
            public string $sCodeKey = BX_DOL_TEMPLATE_CODE_KEY;
            public string $sRtl = '/theme/general.rtl.css';
            public array $aFiles = [];

            public function getCodeKey()
            {
                return $this->sCodeKey;
            }

            public function getCssPath($sFile)
            {
                return $sFile === 'general.css' ? '/theme/general.css' : $this->sRtl;
            }

            public function addCssSystem($sFile)
            {
                $this->aFiles[] = $sFile;
            }
        };
        $oLanguages = BxDolLanguages::getInstance();
        $oDirection = new class {
            public string $sDirection = BX_DOL_LANGUAGE_DIRECTION_RTL;

            public function getLangDirection($sLanguage)
            {
                return $this->sDirection;
            }
        };

        try {
            $GLOBALS['bxDolClasses'][BxDolLanguages::class] = $oDirection;
            $oPreloader->perform($oTemplate);
            $this->assertSame(['general.rtl.css', 'custom.css'], $oTemplate->aFiles);

            foreach (['', '/base/general.rtl.css'] as $sPath) {
                $oTemplate->sRtl = $sPath;
                $oTemplate->aFiles = [];
                $oPreloader->perform($oTemplate);
                $this->assertSame(['general.css', 'custom.css'], $oTemplate->aFiles);
            }

            $oTemplate->sRtl = '/theme/general.rtl.css';
            $oTemplate->sCodeKey = BX_DOL_STUDIO_TEMPLATE_CODE_KEY;
            $oTemplate->aFiles = [];
            $oPreloader->perform($oTemplate);
            $this->assertSame(['general.css', 'custom.css'], $oTemplate->aFiles);

            $oTemplate->sCodeKey = BX_DOL_TEMPLATE_CODE_KEY;
            $oDirection->sDirection = BX_DOL_LANGUAGE_DIRECTION_LTR;
            $oTemplate->aFiles = [];
            $oPreloader->perform($oTemplate);
            $this->assertSame(['general.css', 'custom.css'], $oTemplate->aFiles);
        } finally {
            $GLOBALS['bxDolClasses'][BxDolLanguages::class] = $oLanguages;
        }
    }
}
