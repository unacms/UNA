<?php

class MembershipComparisonTest extends BxDolIntegrationTestCase
{
    private $_oModule;

    protected function setUp(): void
    {
        parent::setUp();
        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_acl'))
            $this->markTestSkipped('Memberships is not installed.');

        $this->_oModule = BxDolModule::getInstance('bx_acl');
        bx_import('Template', $this->_oModule->_aModule);
        bx_import('Db', $this->_oModule->_aModule);
    }

    public function testComparisonGrantsMatchEachLevelPopup(): void
    {
        $aLevels = [MEMBERSHIP_ID_NON_MEMBER, MEMBERSHIP_ID_STANDARD];
        $aRows = $this->_oModule->_oDb->getComparisonActions($aLevels);
        $aByLevel = [];
        foreach($aRows as $aRow)
            $aByLevel[$aRow['level_id']][$aRow['id']] = $aRow;

        $this->assertSame([], array_diff(array_keys($aByLevel), $aLevels));
        foreach($aLevels as $iLevel) {
            $aActions = [];
            BxDolAclQuery::getInstance()->getActions(['type' => 'by_level_id', 'value' => $iLevel], $aActions, false);
            $this->assertCount(count($aActions), $aByLevel[$iLevel] ?? []);
            foreach($aActions as $aAction) {
                $aGrant = $aByLevel[$iLevel][$aAction['id']];
                unset($aGrant['level_id']);
                $this->assertEquals($aGrant, array_intersect_key($aAction, $aGrant));
            }
        }
    }

    public function testOneLevelNeedsNoComparisonQuery(): void
    {
        $oDb = $this->createMock(BxAclDb::class);
        $oDb->expects($this->never())->method('getComparisonActions');
        $oConfig = $this->_oModule->_oConfig;
        $oTemplate = new BxAclTemplate($oConfig, $oDb);
        $this->assertSame('', $oTemplate->displayComparison([]));
        $this->assertSame('', $oTemplate->displayComparison([3 => 'Standard']));
    }

    public function testDifferencesRespectLimitsAndGridOrder(): void
    {
        $aGrant = [
            'id' => 1, 'level_id' => 3, 'title' => '_Yes', 'countable' => 1,
            'allowed_count' => null, 'allowed_period_len' => null,
            'allowed_period_start' => null, 'allowed_period_end' => null
        ];
        $aCommon = [$aGrant, ['level_id' => 9] + $aGrant];
        $aGrant['id'] = 2;
        $aGrant['title'] = '_bx_acl_txt_action_title';
        $aRows = array_merge($aCommon, [
            $aGrant,
            ['level_id' => 9, 'allowed_count' => 5, 'allowed_period_len' => 24,
                'allowed_period_end' => '2030-02-01 12:00:00'] + $aGrant,
            ['id' => 3, 'title' => '_bx_acl_txt_upgrade'] + $aGrant
        ]);

        $aLevels = [9 => 'Plus <test>', 3 => 'Basic'];
        $oDb = $this->createMock(BxAclDb::class);
        $oDb->expects($this->exactly(2))->method('getComparisonActions')
            ->with([9, 3])->willReturnOnConsecutiveCalls($aCommon, $aRows);
        $oConfig = $this->_oModule->_oConfig;
        $oTemplate = new BxAclTemplate($oConfig, $oDb);
        $oTemplate->init();
        $this->assertSame('', $oTemplate->displayComparison($aLevels));
        $sKey = '_bx_acl_txt_compare_permissions';
        $sPrevious = $GLOBALS['LANG'][$sKey] ?? null;
        try {
            $GLOBALS['LANG'][$sKey] = 'Compare "Plus" and "Basic"';
            $sHtml = $oTemplate->displayComparison($aLevels);
        } finally {
            if ($sPrevious === null)
                unset($GLOBALS['LANG'][$sKey]);
            else
                $GLOBALS['LANG'][$sKey] = $sPrevious;
        }
        $this->assertStringContainsString('aria-label="Compare &quot;Plus&quot; and &quot;Basic&quot;"', $sHtml);
        $this->assertStringContainsString('<summary', $sHtml);
        $this->assertStringContainsString('tabindex="0"', $sHtml);
        $this->assertSame(2, substr_count($sHtml, 'scope="row"'));
        $this->assertStringContainsString('Plus &lt;test&gt;', $sHtml);
        $this->assertStringContainsString(_t('_bx_acl_txt_n_times_m_hours', 5, 24), $sHtml);
        $this->assertStringContainsString('<time ', $sHtml);
        $this->assertStringContainsString('>' . _t('_No') . '</td>', $sHtml);
        $this->assertStringContainsString('>' . _t('_Yes') . '</td>', $sHtml);
    }
}
