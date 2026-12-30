<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class CampaignTemplateTest extends BxDolIntegrationTestCase
{
    private int $iSource = 0;
    private array $aQuery;
    private const BODY = '<p>News &amp; announcements {unsubscribe_url}</p>';
    private const SUBJECT = 'News & announcements';

    protected function setUp(): void
    {
        $this->aQuery = $_GET;
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_massmailer'))
            $this->markTestSkipped('Mass Mailer is not installed.');

        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO bx_massmailer_campaigns
            (title, subject, body, author, segments, email_list, from_name, reply_to, date_sent, is_one_per_account, is_track_links)
            VALUES ('Template fixture', :subject, :body, 0, 'lvl:3', 'private@example.invalid', 'Source name', 'reply@example.invalid', 123, 0, 0)",
            ['subject' => self::SUBJECT, 'body' => self::BODY]);
        $this->iSource = (int)$oDb->lastId();
        $this->assertGreaterThan(0, $this->iSource);
        $_GET['from_campaign'] = (string)$this->iSource;
    }

    protected function tearDown(): void
    {
        $_GET = $this->aQuery;
        foreach (['bx_massmailer_campaign_add', 'bx_massmailer_campaign_edit'] as $sDisplay)
            BxDolForm::unSetObjectInstance('bx_massmailer', $sDisplay);
        if ($this->iSource)
            BxDolDb::getInstance()->query("DELETE FROM bx_massmailer_campaigns WHERE id=:id", ['id' => $this->iSource]);
        parent::tearDown();
    }

    private function form(string $sDisplay = 'bx_massmailer_campaign_add'): BxDolForm
    {
        BxDolForm::unSetObjectInstance('bx_massmailer', $sDisplay);
        return BxDolForm::getObjectInstance('bx_massmailer', $sDisplay);
    }

    public function testOnlySubjectAndBodyAreReused(): void
    {
        $this->bxLoginAsAdmin();
        $oForm = $this->form();
        $oMethod = new ReflectionMethod($oForm, 'getTemplateValues');
        $aValues = $oMethod->invoke($oForm);
        $this->assertCount(2, $aValues);
        $this->assertSame(self::SUBJECT, $aValues['subject']);
        $this->assertSame(self::BODY, $aValues['body']);
        $oForm->initChecker();
        $this->assertSame(self::SUBJECT, $oForm->aInputs['subject']['value']);
        $sHtml = $oForm->aInputs['body']['content'];
        $this->assertStringContainsString(htmlspecialchars(self::BODY, ENT_QUOTES, 'UTF-8'), $sHtml);
        $this->assertStringNotContainsString('private@example.invalid', $sHtml);
    }

    public function testTemplateCannotRestoreFieldsRemovedFromTheForm(): void
    {
        $this->bxLoginAsAdmin();
        $oForm = $this->form();
        unset($oForm->aInputs['body']);
        $oMethod = new ReflectionMethod($oForm, 'getTemplateValues');
        $this->assertSame(['subject' => self::SUBJECT], $oMethod->invoke($oForm));
    }

    public function testCreativeEditorKeepsItsTextareaBoundaries(): void
    {
        $this->bxLoginAsAdmin();
        $oForm = $this->form();
        $sBody = '<p>Literal &amp; text</p></textarea><p>More</p>';
        $oForm->initChecker(['body' => $sBody]);
        $sHtml = $oForm->aInputs['body']['content'];
        $this->assertStringNotContainsString('</textarea><p>More', $sHtml);
        $this->assertStringContainsString(htmlspecialchars($sBody, ENT_QUOTES, 'UTF-8'), $sHtml);
    }

    public function testNoPrefillWithoutPermission(): void
    {
        $this->bxLoginAsUser();
        $oForm = $this->form();
        $oMethod = new ReflectionMethod($oForm, 'getTemplateValues');
        $this->assertSame([], $oMethod->invoke($oForm));
    }

    public function testEditingAndInvalidSourcesDoNotApplyTheTemplate(): void
    {
        $this->bxLoginAsAdmin();
        $oForm = $this->form('bx_massmailer_campaign_edit');
        $oForm->initChecker(['subject' => 'Keep this subject', 'body' => 'Keep this body']);
        $this->assertSame('Keep this subject', $oForm->aInputs['subject']['value']);
        $this->assertStringNotContainsString('announcements', $oForm->aInputs['body']['content']);
        $oForm = $this->form();
        $oMethod = new ReflectionMethod($oForm, 'getTemplateValues');
        foreach (['0', '-1', $this->iSource . 'x', [$this->iSource]] as $mixedInvalid) {
            $_GET['from_campaign'] = $mixedInvalid;
            $this->assertSame([], $oMethod->invoke($oForm));
        }
    }
}
