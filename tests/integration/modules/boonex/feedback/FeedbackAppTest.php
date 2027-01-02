<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class FeedbackAppTest extends BxDolIntegrationTestCase
{
    private array $getBackup = [];
    private array $requestBackup = [];
    private ?string $method = null;
    private array $settings = [];
    private array $questions = [];
    private array $choices = [];
    private $module;

    protected function setUp(): void
    {
        parent::setUp();
        $this->getBackup = $_GET;
        $this->requestBackup = $_REQUEST;
        $this->method = $_SERVER['REQUEST_METHOD'] ?? null;
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_feedback'))
            $this->markTestSkipped('Feedback is not installed.');

        $this->bxLoginAsUser();
        $_GET['api'] = 1;
        $_POST = [];
        $this->module = BxDolModule::getInstance('bx_feedback');
        foreach (['bx_feedback_enable_questions' => 'on', 'bx_feedback_question_lifetime' => ''] as $sName => $sValue) {
            $this->settings[$sName] = getParam($sName);
            setParam($sName, $sValue);
        }
        $this->addQuestion('Question for members', time() + 10);
    }

    protected function tearDown(): void
    {
        foreach ($this->questions as $iQuestion)
            FeedbackAppTestDb::remove($iQuestion);
        foreach ($this->settings as $sName => $sValue)
            setParam($sName, $sValue);
        $_GET = $this->getBackup;
        $_REQUEST = $this->requestBackup;
        if ($this->method === null)
            unset($_SERVER['REQUEST_METHOD']);
        else
            $_SERVER['REQUEST_METHOD'] = $this->method;
        parent::tearDown();
    }

    private function addQuestion(string $sText, int $iAdded, string $sStatus = 'active', string $sVisibility = '3'): void
    {
        $iId = FeedbackAppTestDb::question(bx_get_logged_profile_id(), $sText, $iAdded, $sStatus, $sVisibility);
        $this->questions[] = $iId;
        foreach (['First', 'Second'] as $sChoice)
            $this->choices[] = FeedbackAppTestDb::choice($iId, $sChoice);
    }

    private function form(): array
    {
        $_POST = [];
        $aBlock = $this->module->serviceGetBlockQuestion()[0];
        $this->assertSame('form', $aBlock['type']);
        $this->assertSame('/api.php?r=bx_feedback/submit_answer', $aBlock['request']['url']);
        return $aBlock['data']['inputs'];
    }

    private function submit(array $aForm, int $iChoice, string $sComment = '', string $sMethod = 'POST'): string
    {
        $_SERVER['REQUEST_METHOD'] = $sMethod;
        $_POST = [
            'fdb_submit' => '1', 'fdb_state' => $aForm['fdb_state']['value'],
            'fdb_answer' => (string)$iChoice, 'fdb_text' => $sComment,
        ];
        $aResult = BxDolService::callExternal('bx_feedback', 'submit_answer', [], 'Module', true);
        $_POST = [];
        return $aResult[0]['data'];
    }

    public function testQuestionsRespectStatusPrivacyLifetimeAndSettings(): void
    {
        $this->addQuestion('Hidden', time() + 20, 'hidden');
        $this->addQuestion('Restricted', time() + 30, 'active', '2');
        $aForm = $this->form();
        $this->assertSame('Question for members', $aForm['fdb_answer']['caption']);
        $this->assertSame(['First', 'Second'], array_column($aForm['fdb_answer']['values'], 'value'));
        FeedbackAppTestDb::age($this->questions[0], 1);
        $this->assertStringNotContainsString('Question for members', json_encode($this->module->serviceGetBlockQuestion()));
        FeedbackAppTestDb::age($this->questions[0], 0, time() + 40);
        setParam('bx_feedback_question_lifetime', '1');
        $this->assertSame('Question for members', $this->form()['fdb_answer']['caption']);
        setParam('bx_feedback_enable_questions', '');
        $this->assertSame([], $this->module->serviceGetBlockQuestion());
        $this->assertSame(_t('_bx_feedback_err_wrong_data'), $this->submit($aForm, $this->choices[0]));
        setParam('bx_feedback_enable_questions', 'on');
        $this->bxBecomeGuest();
        $this->assertSame([], $this->module->serviceGetBlockQuestion());
        $this->assertSame(_t('_bx_feedback_err_wrong_data'), $this->submit($aForm, $this->choices[0]));
    }

    public function testOnlyCurrentChoicesCanReplaceTheMembersAnswer(): void
    {
        $this->assertTrue(BxDolService::isSafeService('bx_feedback', 'submit_answer', 'Module'));
        $this->assertFalse(BxDolService::isSafeService('bx_feedback', 'get_block_question', 'Module'));
        $this->addQuestion('Hidden', time() + 20, 'hidden');
        $aForm = $this->form();
        $sRejected = _t('_bx_feedback_err_wrong_data');
        $sDone = _t('_sys_txt_data_successfully_submitted');
        $this->assertSame($sRejected, $this->submit($aForm, $this->choices[0], '', 'GET'));
        $this->assertSame($sRejected, $this->submit($aForm, $this->choices[0], str_repeat('x', 256)));
        $this->assertSame($sDone, $this->submit($aForm, $this->choices[0], 'My comment'));
        $this->assertSame($sRejected, $this->submit($aForm, $this->choices[1]));
        $aForm = $this->form();
        $this->assertSame('My comment', $aForm['fdb_text']['value']);
        $this->assertSame($sRejected, $this->submit($aForm, $this->choices[2]));
        $this->assertSame($sDone, $this->submit($aForm, $this->choices[1]));
        $this->assertSame($sDone, $this->submit($this->form(), $this->choices[1], 'Revised'));
        $this->assertSame([0, 1], FeedbackAppTestDb::votes($this->questions[0]));
        $this->assertSame((string)$this->choices[1], (string)$this->form()['fdb_answer']['value']);
        unset($_GET['api']);
        $this->assertStringContainsString('Revised', $this->module->serviceGetBlockQuestion());
    }

    public function testTwoProfilesCanChooseTheSameAnswerWithoutSharingComments(): void
    {
        $aEvent = ['object_id' => $this->choices[0], 'owner_id' => bx_get_logged_profile_id()];
        FeedbackAppTestDb::legacyAnswer($aEvent['object_id'], $aEvent['owner_id']);
        $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $this->module->serviceGetTimelineAnswerAllowedView($aEvent));
        $aOther = $this->form();
        $this->bxLoginAsAdmin();
        $this->assertSame('', $this->form()['fdb_text']['value']);
        $this->assertSame(_t('_bx_feedback_err_wrong_data'), $this->submit($aOther, $this->choices[0]));
        $this->assertSame(_t('_sys_txt_data_successfully_submitted'), $this->submit($this->form(), $this->choices[0], 'Private reply'));
        $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $this->module->serviceGetTimelineAnswerAllowedView($aEvent));
        $aEvent['owner_id'] = bx_get_logged_profile_id();
        $this->assertSame(CHECK_ACTION_RESULT_NOT_ALLOWED, $this->module->serviceGetTimelineAnswerAllowedView($aEvent));
        $this->assertFalse($this->module->serviceGetTimelineAnswer($aEvent));
        $this->assertSame([2, 0], FeedbackAppTestDb::votes($this->questions[0]));
    }
}

class FeedbackAppTestDb
{
    public static function question(int $iProfile, string $sText, int $iAdded, string $sStatus, string $sVisibility): int
    {
        $db = BxDolDb::getInstance();
        $db->query("INSERT INTO `bx_fdb_questions` SET `author`=:author, `added`=:added, `text`=:label, `status_admin`=:status, `allow_view_to`=:visibility",
            ['author' => $iProfile, 'added' => $iAdded, 'label' => $sText, 'status' => $sStatus, 'visibility' => $sVisibility]);
        return (int)$db->lastId();
    }

    public static function choice(int $iQuestion, string $sTitle): int
    {
        $db = BxDolDb::getInstance();
        $db->query("INSERT INTO `bx_fdb_answers` SET `question_id`=:question, `title`=:title, `order`=:position",
            ['question' => $iQuestion, 'title' => $sTitle, 'position' => $sTitle === 'First' ? 1 : 2]);
        return (int)$db->lastId();
    }

    public static function age(int $iQuestion, int $iDays, ?int $iAdded = null): void
    {
        BxDolDb::getInstance()->query("UPDATE `bx_fdb_questions` SET `added`=:added, `lifetime`=:days WHERE `id`=:id",
            ['added' => $iAdded ?? time() - 172800, 'days' => $iDays, 'id' => $iQuestion]);
    }

    public static function legacyAnswer(int $iAnswer, int $iProfile): void
    {
        $db = BxDolDb::getInstance();
        $db->query("INSERT INTO `bx_fdb_answers2users` SET `answer_id`=:answer, `profile_id`=:profile, `text`='Original', `added`=:added",
            ['answer' => $iAnswer, 'profile' => $iProfile, 'added' => time()]);
        $db->query("UPDATE `bx_fdb_answers` SET `votes`=1 WHERE `id`=:id", ['id' => $iAnswer]);
    }

    public static function votes(int $iQuestion): array
    {
        return array_map('intval', BxDolDb::getInstance()->getColumn("SELECT `votes` FROM `bx_fdb_answers` WHERE `question_id`=:id ORDER BY `order`", ['id' => $iQuestion]));
    }

    public static function remove(int $iQuestion): void
    {
        $db = BxDolDb::getInstance();
        $db->query("DELETE `r` FROM `bx_fdb_answers2users` AS `r` INNER JOIN `bx_fdb_answers` AS `a` ON `r`.`answer_id`=`a`.`id` WHERE `a`.`question_id`=:id", ['id' => $iQuestion]);
        $db->query("DELETE FROM `bx_fdb_answers` WHERE `question_id`=:id", ['id' => $iQuestion]);
        $db->query("DELETE FROM `bx_fdb_questions` WHERE `id`=:id", ['id' => $iQuestion]);
    }
}
