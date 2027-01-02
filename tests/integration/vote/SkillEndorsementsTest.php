<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class SkillEndorsementsTest extends BxDolIntegrationTestCase
{
    private $oDb;
    private $oPeople;
    private $iContent;
    private $iSkill;
    private $iField;
    private $oVote;
    private $aDisplays = [];
    private $sRateable;
    private $iDisplay;
    private $bInserted = false;

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons'))
            $this->markTestSkipped('People is not installed.');

        $this->bxLoginAsAdmin();
        $iAccount = $this->bxAccount('user')->id();
        $this->oPeople = BxDolModule::getInstance('bx_persons');
        $this->oDb = BxDolDb::getInstance();
        $this->iContent = $this->oDb->getOne("SELECT `content_id` FROM `sys_profiles` WHERE `account_id` = :account AND `type` = 'bx_persons' AND `status` = 'active' LIMIT 1", ['account' => $iAccount]);
        $this->assertNotEmpty($this->iContent);
        $this->sRateable = $this->oDb->getOne("SELECT `rateable` FROM `sys_form_inputs` WHERE `object` = 'bx_person' AND `name` = 'skills'");
        $this->oDb->query("UPDATE `sys_form_inputs` SET `rateable` = 'sys_form_fields_votes' WHERE `object` = 'bx_person' AND `name` = 'skills'");
        $this->aDisplays = $this->oDb->getAll("SELECT `id`, `active`, `display_name` FROM `sys_form_display_inputs` WHERE `display_name` IN ('bx_person_view', 'bx_person_view_full') AND `input_name` = 'skills'");
        foreach ($this->aDisplays as $aRow) {
            $bFull = $aRow['display_name'] === 'bx_person_view_full';
            $this->oDb->query("UPDATE `sys_form_display_inputs` SET `active` = :active WHERE `id` = :id", ['active' => (int)$bFull, 'id' => $aRow['id']]);
            if ($bFull)
                $this->iDisplay = $aRow['id'];
        }
        if (!$this->iDisplay) {
            $this->oDb->query("INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `active`) VALUES ('bx_person_view_full', 'skills', 1)");
            $this->iDisplay = $this->oDb->lastId();
            $this->bInserted = true;
        }
        $this->oDb->query("INSERT INTO `bx_persons_skills` (`content_id`, `skill_name`) VALUES (:content, 'Typesetting')", ['content' => $this->iContent]);
        $this->iSkill = $this->oDb->lastId();
        BxDolFormQuery::addFormField('bx_person', 'skills', $this->iContent, $iAccount, 'bx_persons', $this->iSkill);
        $this->iField = BxDolFormQuery::getFormField('bx_person', 'skills', $this->iContent, $this->iSkill);
        $this->oVote = BxDolVote::getObjectInstance('sys_form_fields_votes', $this->iField);
    }

    protected function tearDown(): void
    {
        if ($this->oDb) {
            // These tables can be MyISAM, so restore the affected rows explicitly.
            if ($this->iSkill) {
                $this->oPeople->_oDb->removeSkillFields($this->iContent, [$this->iSkill]);
                $this->oDb->query("DELETE FROM `bx_persons_skills` WHERE `skill_id` = :id", ['id' => $this->iSkill]);
            }
            if ($this->bInserted)
                $this->oDb->query("DELETE FROM `sys_form_display_inputs` WHERE `id` = :id", ['id' => $this->iDisplay]);
            foreach ($this->aDisplays as $aRow)
                $this->oDb->query("UPDATE `sys_form_display_inputs` SET `active` = :active WHERE `id` = :id", ['id' => $aRow['id'], 'active' => $aRow['active']]);
            if (isset($this->sRateable))
                $this->oDb->query("UPDATE `sys_form_inputs` SET `rateable` = :value WHERE `object` = 'bx_person' AND `name` = 'skills'", ['value' => $this->sRateable]);
            $this->oDb->cleanMemoryAll();
        }
        parent::tearDown();
    }

    public function testProfileRendersTheSkillActionAndCounter(): void
    {
        $oProfile = BxDolProfile::getInstanceByContentAndType($this->iContent, 'bx_persons');
        $oForm = BxDolForm::getObjectInstance('bx_person', 'bx_person_view_full', false, 'test-endorsement');
        try {
            $oForm->setAuthorId($oProfile->id());
            $oForm->initChecker($this->oPeople->_oDb->getContentInfoById($this->iContent));
            $sHtml = $oForm->genNestedForm($oForm->aInputs['skills']);
            $this->assertStringContainsString('Typesetting', $sHtml);
            $this->assertStringContainsString(_t('_bx_persons_skill_endorse'), $sHtml);
            $this->assertStringContainsString(_t('_bx_persons_skill_endorsed_by'), $sHtml);
        } finally {
            BxDolForm::unSetObjectInstance('bx_person', 'bx_person_view_full', false, 'test-endorsement');
        }
    }

    public function testMissingMappingDoesNotRenderAZeroIdButton(): void
    {
        $this->oPeople->_oDb->removeSkillFields($this->iContent, [$this->iSkill]);
        $mixedId = BxDolFormQuery::getFormField('bx_person', 'skills', $this->iContent, $this->iSkill);
        $this->assertFalse($mixedId);
        $this->assertNull(BxDolVote::getObjectInstance('sys_form_fields_votes', $mixedId));
        $this->assertInstanceOf(BxDolVote::class, BxDolVote::getObjectInstance('sys_form_fields_votes', 0, false));
    }

    public function testQuotaCannotPreventWithdrawal(): void
    {
        $this->assertEquals(1, $this->oVote->vote(['value' => 1])['count']);
        $oLimited = new class('sys_form_fields_votes', $this->iField) extends BxPersonsVoteSkills {
            protected function canAddEndorsement($isPerformAction)
            {
                return false;
            }
        };
        $this->assertStringContainsString(_t('_bx_persons_skill_undo'), $oLimited->getElementInline());
        $this->assertEquals(0, $oLimited->vote(['value' => 1])['count']);
        $this->assertFalse($oLimited->isAllowedVote());
        $this->assertSame(BX_DOL_OBJECT_ERR_ACCESS_DENIED, $oLimited->vote(['value' => 1])['code']);
    }

    public function testEndorseAndUndo(): void
    {
        $this->assertInstanceOf('BxPersonsVoteSkills', $this->oVote);
        $this->assertEquals(BxDolProfile::getInstanceByContentAndType($this->iContent, 'bx_persons')->id(), $this->oVote->getObjectAuthorId());
        $this->assertTrue($this->oVote->isAllowedVote());
        foreach ([1, 0] as $iExpected) {
            $aResult = $this->oVote->vote(['value' => 1]);
            $this->assertEquals(0, $aResult['code']);
            $this->assertEquals($iExpected, $aResult['count']);
        }
    }

    public function testOwnerAndGuestCannotEndorse(): void
    {
        $this->bxLoginAsUser();
        $this->assertFalse($this->oVote->isAllowedVote());
        $this->bxBecomeGuest();
        $this->assertFalse($this->oVote->isAllowedVote());
    }

    public function testHiddenAndDisabledSkillsDenyEvenAnOldButton(): void
    {
        $this->assertEquals(1, $this->oVote->vote(['value' => 1])['count']);
        $this->oDb->query("UPDATE `sys_form_display_inputs` SET `active` = 0 WHERE `id` = :id", ['id' => $this->iDisplay]);
        $this->assertSame(BX_DOL_OBJECT_ERR_ACCESS_DENIED, $this->oVote->vote(['value' => 1])['code']);
        $this->assertSame('', $this->oVote->actionGetVotedBy());
        $this->oDb->query("UPDATE `sys_form_display_inputs` SET `active` = 1 WHERE `id` = :id", ['id' => $this->iDisplay]);
        $this->oDb->query("UPDATE `sys_form_inputs` SET `rateable` = '' WHERE `object` = 'bx_person' AND `name` = 'skills'");
        $this->assertFalse($this->oVote->isAllowedVote());
    }

    public function testRenameAndRemovalRetireEndorsements(): void
    {
        $oDb = $this->oPeople->_oDb;
        $aBefore = $oDb->getSkills($this->iContent);
        $iAccount = $this->bxAccount('user')->id();
        $this->assertEquals(1, $this->oVote->vote(['value' => 1])['count']);
        $oDb->refreshSkillFields($this->iContent, $iAccount, $aBefore, true);
        $this->assertTrue($this->oVote->isAllowedVote());
        $this->oDb->query("UPDATE `bx_persons_skills` SET `skill_name` = 'Drawing' WHERE `skill_id` = :skill", ['skill' => $this->iSkill]);
        $oDb->refreshSkillFields($this->iContent, $iAccount, $aBefore, true);
        $this->assertFalse($this->oVote->isAllowedVote());
        $this->assertEmpty($this->oDb->getOne("SELECT COUNT(*) FROM `sys_form_fields_votes_track` WHERE `object_id` = :id", ['id' => $this->iField]));
        $iNew = BxDolFormQuery::getFormField('bx_person', 'skills', $this->iContent, $this->iSkill);
        $this->assertNotEquals($this->iField, $iNew);
        $oVote = BxDolVote::getObjectInstance('sys_form_fields_votes', $iNew);
        $this->assertEquals(0, $oVote->getStatCounter());
        $this->assertTrue($oDb->deleteNestedById($this->iSkill, 'skill_id', 'bx_persons_skills'));
        $this->assertFalse($oVote->isAllowedVote());
    }
}
