<?php

/**
 * A profile unit (a member card in a group's Members and Administrators blocks, and in other quick browses)
 * never prints an error text in place of its badges: an API request gets badges as an array, and the unit
 * variables it builds are cached apart from the ones of a page.
 */
class BxPersonsUnitBadgesTest extends BxPersonsTestCase
{
    private $_bModuleApiBackup;
    private $_bTemplateApiBackup;
    private $_aPerson;
    private $_iSeededProfileId = 0;
    private $_iSeededContentId = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $oDb = BxDolDb::getInstance();
        $iContentId = (int)$oDb->getOne("SELECT `content_id` FROM `sys_profiles` WHERE `type` = 'bx_persons' AND `status` = 'active' ORDER BY `id` ASC LIMIT 1");
        if (!$iContentId) {
            // a fresh site has no person: add one for the test and remove it in tearDown
            $iNow = time();
            $oDb->query("INSERT INTO `bx_persons_data` (`author`, `added`, `changed`, `picture`, `cover`, `cover_data`, `fullname`, `last_name`, `description`, `labels`, `location`, `settings`) VALUES (0, ?, ?, 0, 0, '', 'Unit Badges', '', '', '', '', '')", [$iNow, $iNow]);
            $this->_iSeededContentId = $iContentId = (int)$oDb->lastId();
            $oDb->query("INSERT INTO `sys_profiles` (`account_id`, `type`, `content_id`, `status`) VALUES (0, 'bx_persons', ?, 'active')", [$iContentId]);
            $this->_iSeededProfileId = (int)$oDb->lastId();
            $oDb->query("UPDATE `bx_persons_data` SET `author` = ? WHERE `id` = ?", [$this->_iSeededProfileId, $iContentId]);
        }

        $this->_aPerson = $iContentId ? $this->_oModule->_oDb->getContentInfoById($iContentId) : false;
        if (empty($this->_aPerson))
            $this->markTestSkipped('No active person profile.');

        $this->_bModuleApiBackup = $this->bxGetProtected($this->_oModule, '_bIsApi', BxBaseModGeneralModule::class);
        $this->_bTemplateApiBackup = $this->bxGetProtected($this->bxTemplate(), '_bIsApi', BxBaseModGeneralTemplate::class);

        $this->bxClearUnitCache();
    }

    protected function tearDown(): void
    {
        if ($this->_bModuleApiBackup !== null)
            $this->bxSetApi((bool)$this->_bModuleApiBackup, (bool)$this->_bTemplateApiBackup);

        if (!empty($this->_aPerson))
            $this->bxClearUnitCache();

        if ($this->_iSeededProfileId) {
            $oDb = BxDolDb::getInstance();
            $oDb->query("DELETE FROM `sys_profiles` WHERE `id` = ?", [$this->_iSeededProfileId]);
            $oDb->query("DELETE FROM `bx_persons_data` WHERE `id` = ?", [$this->_iSeededContentId]);        }

        parent::tearDown();
    }

    private function bxSetApi(bool $bModule, bool $bTemplate): void
    {
        $this->bxSetProtected($this->_oModule, '_bIsApi', $bModule, BxBaseModGeneralModule::class);
        $this->bxSetProtected($this->bxTemplate(), '_bIsApi', $bTemplate, BxBaseModGeneralTemplate::class);
    }

    private function bxClearUnitCache(): void
    {
        $oProfile = BxDolProfile::getInstanceByContentAndType((int)$this->_aPerson['id'], 'bx_persons');
        if ($oProfile)
            bx_content_cache_del_by_prefix('sprofile_unit_vars:' . $oProfile->id() . ':');
    }

    private function bxUnit(): string
    {
        return (string)$this->bxTemplate()->unit($this->_aPerson, true, ['unit.html', 'thumb', []]);
    }

    public function testUnitVarsKeepBadgesAStringOnAnApiRequest(): void
    {
        $this->bxSetApi(true, true);
        $this->assertIsArray($this->_oModule->serviceGetBadges((int)$this->_aPerson['id'], false, true));

        $aVars = $this->bxTemplate()->unitVars($this->_aPerson, true, ['unit.html', 'thumb', []], [
            'is_allowed_view_cover_img' => true,
            'is_allowed_view_profile_img' => true,
            'is_profile_public' => true,
        ]);

        $this->assertIsString($aVars['badges']);
        $this->assertSame('', $aVars['badges']);
    }

    public function testPageUnitAfterAnApiUnitHasNoErrorText(): void
    {
        $sError = _t('_error occured');

        $this->bxSetApi(true, true);
        $this->assertStringNotContainsString($sError, $this->bxUnit());

        $this->bxSetApi(false, false);
        $sUnit = $this->bxUnit();
        $this->assertStringContainsString('bx-def-unit-info-title', $sUnit);
        $this->assertStringNotContainsString($sError, $sUnit);
        $this->assertStringNotContainsString(_t('_sys_txt_error_occured'), $sUnit);
    }

    public function testPageAndApiUnitsAreCachedApart(): void
    {
        $sSource = file_get_contents(__DIR__ . '/../../../../../../modules/base/profile/classes/BxBaseModProfileTemplate.php');
        $this->assertMatchesRegularExpression("/\\\$sCacheKey = 'sprofile_unit_vars:'[^;]*':api' \. \(\\\$this->_bIsApi \? '1' : '0'\);/", $sSource);
    }
}
