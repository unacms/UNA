<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Both date libraries load just the requested locale. Moment is available
 * for legacy modules and saved settings that need it.
 */
#[Group('integration')]
class PreloaderMomentTest extends BxDolIntegrationTestCase
{
    const CORE = '{dir_plugins_public}moment/|moment.min.js';

    const DAYJS = '{dir_plugins_public}dayjs/|dayjs.min.js';

    protected function setUp(): void
    {
        parent::setUp();

        if (!file_exists(BX_DIRECTORY_PATH_PLUGINS_PUBLIC . 'moment/moment.min.js') || !file_exists(BX_DIRECTORY_PATH_PLUGINS_PUBLIC . 'moment/locale/ru.js'))
            $this->markTestSkipped('plugins_public has no split Moment files (yarn build:moment).');
    }

    protected function _files(string $sLangCode)
    {
        $oMethod = new ReflectionMethod('BxBaseServices', '_getPreloaderMoment');
        $oMethod->setAccessible(true);

        return $oMethod->invoke(new BxBaseServices(), $sLangCode);
    }

    protected function _dates(string $sLangCode, array $aFormats = ['ll', 'LT', 'lll'])
    {
        $oMethod = new ReflectionMethod('BxBaseServices', 'getPreloaderDates');
        return $oMethod->invoke(new BxBaseServices(), $sLangCode, $aFormats);
    }

    #[DataProvider('providerForLocales')]
    public function testTheLocaleIsTheLanguages(string $sLangCode, string $sLocale): void
    {
        $this->assertSame([self::CORE, '{dir_plugins_public}moment/locale/|' . $sLocale . '.js'], $this->_files($sLangCode));
    }

    #[DataProvider('providerForLocales')]
    public function testOnlyTheSelectedDayJsLocaleIsLoaded(string $sLangCode, string $sLocale): void
    {
        $this->assertSame([self::DAYJS, '{dir_plugins_public}dayjs/locale/|' . $sLocale . '.js'], $this->_dates($sLangCode));
    }

    static public function providerForLocales()
    {
        return [
            'a language' => ['ru', 'ru'],
            'a language with a country Moment has' => ['pt-BR', 'pt-br'],
            'a country Moment has none for: the language' => ['ru-RU', 'ru'],
            'an underscore' => ['en_GB', 'en-gb'],
        ];
    }

    #[DataProvider('providerForCoreOnly')]
    public function testEnglishAndUnknownLanguagesGetTheCoreAlone(string $sLangCode): void
    {
        $this->assertSame([self::CORE], $this->_files($sLangCode));
        $this->assertSame([self::DAYJS], $this->_dates($sLangCode));
    }

    static public function providerForCoreOnly()
    {
        return [
            'English' => ['en'],
            'English of a country without a locale' => ['en-US'],
            'no such language' => ['qq'],
            'empty' => [''],
            'not a language code' => ['../../../inc/header.inc'],
        ];
    }

    public function testThePreloaderServiceAnswersForTheViewersLanguage(): void
    {
        $a = BxDolService::call('system', 'get_preloader_content', ['datetime_js'], 'BaseServices');

        $this->assertIsArray($a);
        $this->assertSame(self::DAYJS, $a[0]);
        $this->assertLessThanOrEqual(2, count($a));
    }

    public function testSavedFormatsCanRequestTheLegacyFormatter(): void
    {
        $this->assertSame([self::DAYJS], $this->_dates('en', ['YYYY-MM-DD\THH:mm:ssZ', '[Day] D', 'GGGG-[W]WW', 'LTS']));
        $this->assertSame([self::DAYJS], $this->_dates('en', [null, false, '']));
        foreach(['DDDD', 'Y MMMM Do', 'HH:mm:ss.S', 'HH:mm z', 'N YYYY'] as $sFormat)
            $this->assertSame(array_merge($this->_dates('ru'), $this->_files('ru')), $this->_dates('ru', ['ll', $sFormat]));
    }

    public function testLegacyModulesCanRequestMoment(): void
    {
        $a = BxDolService::call('system', 'get_preloader_content', ['moment_js'], 'BaseServices');

        $this->assertIsArray($a);
        $this->assertSame(self::CORE, $a[0]);
        $this->assertLessThanOrEqual(2, count($a));
    }
}
