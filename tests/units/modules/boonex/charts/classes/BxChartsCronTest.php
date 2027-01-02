<?php

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The Most followed profiles chart has a setting with the profile modules it shows. It is a reversed
 * list: the option keeps the modules which are switched off. The cron job collects the followers of
 * the other ones only.
 */
class BxChartsCronTest extends BxDolTestCase
{
    const OPTION = 'bx_charts_chart_most_followed_profiles_modules_disabled';

    protected $_sOption;

    protected function setUp(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_charts'))
            $this->markTestSkipped('bx_charts module is not installed.');

        $this->_sOption = getParam(self::OPTION);
    }

    protected function tearDown(): void
    {
        if ($this->_sOption !== null)
            setParam(self::OPTION, $this->_sOption);
    }

    public static function providerForMostFollowedProfiles(): array
    {
        return [
            'none is switched off' => ['', ['bx_persons', 'bx_organizations']],
            'one is switched off' => ['bx_organizations', ['bx_persons']],
            'all are switched off' => ['bx_persons,bx_organizations', []],
            'a module which is not there anymore' => ['bx_removed', ['bx_persons', 'bx_organizations']],
        ];
    }

    #[DataProvider('providerForMostFollowedProfiles')]
    public function testMostFollowedProfilesSkipModulesSwitchedOffInSettings(string $sDisabled, array $aExpected): void
    {
        setParam(self::OPTION, $sDisabled);

        $oDb = new class {
            public $aCalls = [];

            public function clearMostFollowedProfiles()
            {
                $this->aCalls[] = 'clear';
            }

            public function saveMostFollowedProfiles($sModule)
            {
                $this->aCalls[] = $sModule;
            }
        };

        $oModule = new class($oDb) {
            public $_oDb;

            public function __construct($oDb)
            {
                $this->_oDb = $oDb;
            }

            public function serviceGetProfileModules()
            {
                return ['bx_persons' => 'Persons', 'bx_organizations' => 'Organizations'];
            }
        };

        bx_import('Cron', BxDolModule::getInstance('bx_charts')->_aModule);
        $oCron = new BxChartsCron();
        $this->bxSetProtected($oCron, '_oModule', $oModule);
        $oCron->processingMostFollowedProfiles();

        // the old rows go first in every case, so a module which was switched off leaves the chart
        $this->assertSame(array_merge(['clear'], $aExpected), $oDb->aCalls);
    }
}
