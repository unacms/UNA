<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ReviewsAppTest extends BxDolIntegrationTestCase
{
    private array $getBackup = [];
    private array $options = [];
    private array $entries = [];
    private $module;

    protected function setUp(): void
    {
        parent::setUp();
        $this->getBackup = $_GET;
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_reviews'))
            $this->markTestSkipped('Reviews is not installed.');

        $_GET['api'] = 1;
        $this->bxLoginAsUser();
        $this->module = BxDolModule::getInstance('bx_reviews');
    }

    protected function tearDown(): void
    {
        foreach ($this->entries as $iId)
            ReviewsAppTestDb::deleteEntry($iId);
        foreach ($this->options as $iId)
            ReviewsAppTestDb::deleteOption($iId);
        $_GET = $this->getBackup;
        parent::tearDown();
    }

    private function form(string $display = 'bx_reviews_entry_add')
    {
        return BxDolForm::getObjectInstance('bx_reviews', $display, $this->module->_oTemplate, uniqid());
    }

    public function testReviewFormUsesStudioCriteriaAndOneProfile(): void
    {
        $this->options[] = $iFirst = ReviewsAppTestDb::addOption('_Title');
        $this->options[] = $iSecond = ReviewsAppTestDb::addOption('_Description');
        $oForm = $this->form();
        $oForm->initChecker();
        $aInputs = $oForm->getCodeAPI()['inputs'];

        $this->assertSame('initial_members', $aInputs['reviewed_profile']['type']);
        $this->assertTrue($aInputs['reviewed_profile']['custom']['only_once']);
        $this->assertSame('bx_reviews/get_profiles&params[]=', $aInputs['reviewed_profile']['ajax_get_suggestions']);
        $this->assertSame([], $this->module->serviceGetProfiles('invalid'));
        $this->assertSame([], $this->module->serviceGetProfiles('{"term":" "}'));
        $this->assertArrayNotHasKey('voting_options', $aInputs);
        foreach ([$iFirst => '_Title', $iSecond => '_Description'] as $iId => $sCaption) {
            $aField = $aInputs['voting_options_' . $iId];
            $this->assertSame('select', $aField['type']);
            $this->assertSame(_t($sCaption), $aField['caption']);
            $this->assertSame(range(0, (int)getParam('bx_reviews_voting_max_stars')), array_map('intval', array_column($aField['values'], 'key')));
        }

        $_POST = [
            'do_submit' => '1', 'title' => 'Review test', 'cat' => '1', 'text' => 'Review body',
            'voting_options_' . $iFirst => '4', 'voting_options_' . $iSecond => '2',
            'voting_options_0' => '5', 'reviewed_profile' => [(int)bx_get_logged_profile_id()],
        ];
        $oForm = $this->form();
        $oForm->initChecker();
        $this->assertTrue($oForm->isSubmittedAndValid());
        $this->assertEquals([$iFirst => 4, $iSecond => 2], unserialize($oForm->getCleanValue('voting_options'), ['allowed_classes' => false]));
        $this->assertSame((int)bx_get_logged_profile_id(), $oForm->getCleanValue('reviewed_profile'));
    }

    public function testReviewedProfileAndVisibilityDetermineTheTotals(): void
    {
        $iProfile = (int)bx_get_logged_profile_id();
        $this->assertGreaterThan(0, $iProfile);
        $iBefore = $this->countForProfile($iProfile);
        foreach (['active', 'hidden', 'awaiting', 'failed'] as $sStatus)
            $this->entries[] = ReviewsAppTestDb::addEntry($iProfile, $sStatus, 'active', -$iProfile);
        $this->entries[] = ReviewsAppTestDb::addEntry($iProfile, 'active', 'pending', -$iProfile);
        $this->entries[] = ReviewsAppTestDb::addEntry($iProfile, 'active', 'hidden', -$iProfile);
        $this->entries[] = ReviewsAppTestDb::addEntry($iProfile, 'active', 'active', BX_DOL_PG_MEONLY);
        $this->assertSame($iBefore + 1, $this->countForProfile($iProfile));
    }

    private function countForProfile(int $iProfile): int
    {
        $aRows = $this->module->_oDb->getReviewedContent(0, 100, 'reviews_num');
        return (int)(array_column($aRows, 'reviews_num', 'reviewed_profile')[$iProfile] ?? 0);
    }

    public function testMissingReviewHasNoDetailsOrComments(): void
    {
        $this->assertEmpty($this->module->serviceEntityVotingOptions(-1));
        $this->assertFalse($this->module->serviceCheckAllowedCommentsView(-1, 'bx_reviews'));
        $this->assertFalse($this->module->serviceCheckAllowedCommentsPost(-1, 'bx_reviews'));
    }
}

final class ReviewsAppTestDb
{
    public static function addOption(string $sKey): int
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `bx_reviews_voting_options` SET `lkey`=:key, `order`=1", ['key' => $sKey]);
        return (int)$oDb->lastId();
    }

    public static function deleteOption(int $iId): void
    {
        BxDolDb::getInstance()->query("DELETE FROM `bx_reviews_voting_options` WHERE `id`=:id", ['id' => $iId]);
    }

    public static function addEntry(int $iProfile, string $sStatus, string $sAdmin, int $iPrivacy): int
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `bx_reviews_reviews` SET `author`=:author, `reviewed_profile`=:profile, `status`=:status, `status_admin`=:admin, `allow_view_to`=:privacy, `voting_avg`=4", [
            'author' => $iProfile, 'profile' => $iProfile, 'status' => $sStatus, 'admin' => $sAdmin, 'privacy' => $iPrivacy,
        ]);
        return (int)$oDb->lastId();
    }

    public static function deleteEntry(int $iId): void
    {
        BxDolDb::getInstance()->query("DELETE FROM `bx_reviews_reviews` WHERE `id`=:id", ['id' => $iId]);
    }
}
