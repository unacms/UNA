<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class MaxMindBlockLogTest extends BxDolIntegrationTestCase
{
    protected $sOriginal;
    protected $aOptions;

    protected function setUp(): void
    {
        parent::setUp();
        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_antispam'))
            $this->markTestSkipped('Antispam is not installed.');

        bx_import('MaxMind', 'bx_antispam');
        bx_import('GridBlockLog', 'bx_antispam');
        $this->sOriginal = getParam('bx_antispam_maxmind_log');
        $this->aOptions = BxDolGridQuery::getGridObject('bx_antispam_grid_block_log');
    }

    protected function tearDown(): void
    {
        if($this->sOriginal !== null)
            setParam('bx_antispam_maxmind_log', $this->sOriginal);
        parent::tearDown();
    }

    protected function grid()
    {
        return new class($this->aOptions) extends BxAntispamGridBlockLog {
            public function lookup()
            {
                return $this->oMaxMind;
            }

            public function cell($bAg)
            {
                $aRow = ['ip' => ip2long('81.2.69.142')];
                $aField = ['name' => 'ip', 'translatable' => 0, 'width' => '20%'];
                if(!$bAg)
                    return $this->_getCellIp($aRow['ip'], 'ip', $aField, $aRow);

                $this->_bAgRows = $this->_bIsApi = true;
                return $this->_agCell('ip', $aField, $aRow);
            }
        };
    }

    public function testOnlyEnabledAdminWebGridsUseTheReader(): void
    {
        $this->bxLoginAsAdmin();
        setParam('bx_antispam_maxmind_log', '');
        $oGrid = $this->grid();
        $this->assertNull($oGrid->lookup());
        $this->assertSame('81.2.69.142', $oGrid->cell(true)['value']);

        setParam('bx_antispam_maxmind_log', 'on');
        $this->assertInstanceOf(BxAntispamMaxMind::class, $this->grid()->lookup());
        $aGet = $_GET;
        $_GET['api'] = '1';
        try {
            $this->assertNull($this->grid()->lookup());
        } finally {
            $_GET = $aGet;
        }

        $this->bxBecomeGuest();
        $this->assertNull($this->grid()->lookup());
    }

    public function testMissingReaderLeavesLogUsable(): void
    {
        $this->bxLoginAsAdmin();
        setParam('bx_antispam_maxmind_log', 'on');
        $oGrid = $this->grid();
        (new ReflectionProperty($oGrid->lookup(), 'oReader'))->setValue($oGrid->lookup(), null);
        $this->assertStringContainsString(_t('_bx_antispam_maxmind_unavailable'), $oGrid->getCode());
        $this->assertSame('81.2.69.142', $oGrid->cell(true)['value']);
    }

    public function testLocalReaderIsSharedAndOnlyCountryCodesReachTheGrid(): void
    {
        $this->bxLoginAsAdmin();
        setParam('bx_antispam_maxmind_log', 'on');
        $oGrid = $this->grid();
        $oLookup = $oGrid->lookup();
        $oReader = new class {
            public $iCalls = 0;

            public function get($sIp)
            {
                ++$this->iCalls;
                return match($sIp) {
                    '81.2.69.142' => ['country' => ['iso_code' => 'GB']],
                    '2001:218::' => ['country' => ['iso_code' => 'JP']],
                    '8.8.8.8' => ['country' => ['iso_code' => '<invalid>']],
                    '1.1.1.1' => ['registered_country' => ['iso_code' => 'US']],
                    default => throw new RuntimeException('Database read failed'),
                };
            }
        };
        (new ReflectionProperty($oLookup, 'oReader'))->setValue($oLookup, $oReader);
        $this->assertSame('', $oLookup->getCountry('127.0.0.1'));
        $this->assertSame('', $oLookup->getCountry('10.0.0.1'));
        $this->assertSame('', $oLookup->getCountry('invalid'));
        $this->assertSame(0, $oReader->iCalls);
        $this->assertStringContainsString('81.2.69.142 (GB)', $oGrid->cell(false));
        $this->assertSame('81.2.69.142 (GB)', $oGrid->cell(true)['value']);
        $this->assertSame(1, $oReader->iCalls);
        $this->assertSame('JP', $oLookup->getCountry('2001:218::'));
        $this->assertSame('', $oLookup->getCountry('8.8.8.8'));
        $this->assertSame('', $oLookup->getCountry('1.1.1.1'));
        $this->assertSame('', $oLookup->getCountry('9.9.9.9'));
        $this->assertFalse($oLookup->isAvailable());
        $this->assertSame('81.2.69.142', $oGrid->cell(true)['value']);
    }
}
