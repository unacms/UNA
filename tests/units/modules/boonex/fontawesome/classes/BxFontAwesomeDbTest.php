<?php

use PHPUnit\Framework\Attributes\DataProvider;

require_once BX_DIRECTORY_PATH_MODULES . 'boonex/fontawesome/classes/BxFontAwesomeConfig.php';
require_once BX_DIRECTORY_PATH_MODULES . 'boonex/fontawesome/classes/BxFontAwesomeDb.php';
require_once BX_DIRECTORY_PATH_MODULES . 'boonex/fontawesome/classes/BxFontAwesomeModule.php';

class BxFontAwesomeDbTest extends BxDolTestCase
{
    #[DataProvider('providerActiveFonts')]
    public function testGetActiveFontQueriesPrefixedPreloaderContentAndStripsPrefix(string $sCssFile): void
    {
        $sPrefix = BxFontAwesomeDb::CSS_PRELOADER_PREFIX;
        $oDb = new class ($sPrefix . $sCssFile) extends BxFontAwesomeDb {
            public string $sLastQuery = '';
            public array $aLastBindings = [];
            private $mixedReturn;

            public function __construct($mixedReturn)
            {
                $this->mixedReturn = $mixedReturn;
            }

            public function getOne($oStatement, $aBindings = [], $iIndex = 0)
            {
                $this->sLastQuery = (string)$oStatement;
                $this->aLastBindings = $aBindings;
                return $this->mixedReturn;
            }
        };

        $this->assertSame($sCssFile, $oDb->getActiveFont());
        $this->assertStringContainsString("`module` = 'bx_fontawesome'", $oDb->sLastQuery);
        $this->assertStringContainsString("`type` = 'css_system'", $oDb->sLastQuery);
        $this->assertStringContainsString("`active` = 1", $oDb->sLastQuery);
        $this->assertSame([
            'light' => $sPrefix . 'fonts-light.css',
            'duotone' => $sPrefix . 'fonts-duotone.css',
            'all' => $sPrefix . 'fonts-all.css',
        ], $oDb->aLastBindings);
    }

    public static function providerActiveFonts(): array
    {
        return [
            'all' => ['fonts-all.css'],
            'light' => ['fonts-light.css'],
            'duotone' => ['fonts-duotone.css'],
        ];
    }

    public function testGetActiveFontReturnsFalseWhenNoRowIsActive(): void
    {
        $oDb = new class () extends BxFontAwesomeDb {
            public function __construct() {}

            public function getOne($oStatement, $aBindings = [], $iIndex = 0)
            {
                return false;
            }
        };

        $this->assertFalse($oDb->getActiveFont());
    }

    public function testSwitchFontAndGetActiveFontMatchEnableSqlPreloaderContent(): void
    {
        $sEnableSql = file_get_contents(BX_DIRECTORY_PATH_MODULES . 'boonex/fontawesome/install/sql/enable.sql');
        $oDb = new class () extends BxFontAwesomeDb {
            public array $aCaptured = [];
            public array $aQueriedContents = [];

            public function __construct() {}

            public function getOne($oStatement, $aBindings = [], $iIndex = 0)
            {
                $this->aQueriedContents = array_values($aBindings);
                return false;
            }

            public function query($oStatement, $aBindings = [], $sClass = 'PDOStatement')
            {
                $this->aCaptured[] = $aBindings;
                return true;
            }
        };

        $oDb->getActiveFont();
        $oDb->switchFont('duotone');

        $aSwitchedContents = array_column($oDb->aCaptured, 'content');
        $this->assertSame($oDb->aQueriedContents, $aSwitchedContents);

        $aActiveByContent = array_column($oDb->aCaptured, 'active', 'content');
        $sPrefix = BxFontAwesomeDb::CSS_PRELOADER_PREFIX;
        $this->assertSame(0, $aActiveByContent[$sPrefix . 'fonts-light.css']);
        $this->assertSame(1, $aActiveByContent[$sPrefix . 'fonts-duotone.css']);
        $this->assertSame(0, $aActiveByContent[$sPrefix . 'fonts-all.css']);

        foreach ($aSwitchedContents as $sContent)
            $this->assertStringContainsString("'" . $sContent . "'", $sEnableSql);
    }

    #[DataProvider('providerServiceInjection')]
    public function testServiceInjectionPreloadsActiveFontFiles($mixedActiveFont, array $aExpectedFiles): void
    {
        $oDb = new class ($mixedActiveFont) extends BxFontAwesomeDb {
            private $mixedActiveFont;

            public function __construct($mixedActiveFont)
            {
                $this->mixedActiveFont = $mixedActiveFont;
            }

            public function getActiveFont()
            {
                return $this->mixedActiveFont;
            }
        };

        $oReflection = new ReflectionClass(BxFontAwesomeModule::class);
        /** @var BxFontAwesomeModule $oModule */
        $oModule = $oReflection->newInstanceWithoutConstructor();
        $this->bxModuleInstances($oModule, ['_oDb' => $oDb]);

        $sHtml = $oModule->serviceInjection();
        if (empty($aExpectedFiles)) {
            $this->assertSame('', $sHtml);
            return;
        }

        $this->assertSame(count($aExpectedFiles), substr_count($sHtml, '<link rel="preload"'));
        foreach ($aExpectedFiles as $sFontFile) {
            $sExpectedTag = '<link rel="preload" as="font" type="font/woff2" crossorigin href="'
                . BX_DOL_URL_MODULES . 'boonex/fontawesome/template/fonts/' . $sFontFile . '" />';
            $this->assertStringContainsString($sExpectedTag, $sHtml);
            $this->assertFileExists(BX_DIRECTORY_PATH_MODULES . 'boonex/fontawesome/template/fonts/' . $sFontFile);
        }
    }

    public static function providerServiceInjection(): array
    {
        return [
            'default all' => ['fonts-all.css', ['fa-regular-400.woff2', 'fa-solid-900.woff2']],
            'light' => ['fonts-light.css', ['fa-light-300.woff2']],
            'duotone' => ['fonts-duotone.css', ['fa-duotone-900.woff2']],
            'none active' => [false, []],
        ];
    }

    public function testGetActiveFontExecutesAgainstRealDatabase(): void
    {
        $oConfig = new BxFontAwesomeConfig([
            'name' => 'bx_fontawesome',
            'vendor' => 'UNA INC',
            'class_prefix' => 'BxFontAwesome',
            'db_prefix' => 'bx_fontawesome_',
            'path' => 'boonex/fontawesome/',
            'uri' => 'fontawesome',
        ]);
        $oDb = new BxFontAwesomeDb($oConfig);
        $mixedResult = $oDb->getActiveFont();

        $this->assertTrue(
            $mixedResult === false || in_array($mixedResult, ['fonts-light.css', 'fonts-duotone.css', 'fonts-all.css'], true),
            'getActiveFont() must return false or one of the Font Awesome CSS filenames.'
        );
    }
}
