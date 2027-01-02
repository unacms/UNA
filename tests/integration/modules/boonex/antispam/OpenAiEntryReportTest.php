<?php

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

#[Group('integration')]
class OpenAiEntryReportTest extends BxDolIntegrationTestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testReportOnlyForPublicInsertWithBothOptionsEnabled(): void
    {
        $oAntispam = $this->bxRequireAntispam();
        $oPosts = $this->bxRequirePosts();
        $this->bxLoginAsUser();
        bx_import('OpenAiModeration', $oAntispam->_aModule);

        $oHandler = HandlerStack::create(new MockHandler([
            new Response(200, [], '{"results":[{"flagged":true}]}'),
            new Response(200, [], '{"results":[{"flagged":false}]}'),
            new Response(503),
        ]));
        $aHistory = [];
        $oHandler->push(Middleware::history($aHistory));
        $GLOBALS['bxDolClasses']['BxAntispamOpenAiModeration'] = new BxAntispamOpenAiModeration(new Client(['handler' => $oHandler]));

        $oModule = new class($oAntispam->_aModule) extends BxAntispamModule {
            public array $aReports = [];
            public bool $bTrusted = false;

            public function serviceIsIpWhitelisted($sIp = '')
            {
                return $this->bTrusted;
            }

            public function serviceOnToxicContentPosted($sModule, $iContentId)
            {
                $this->aReports[] = [$sModule, $iContentId];
            }
        };
        $oModule->_oConfig->setAntispamOption('lm_enable', '');
        $oModule->_oConfig->setAntispamOption('toxicity_report', 'on');
        $oModule->_oConfig->setAntispamOption('openai_report', '');
        $aConfig = $oPosts->_oConfig->CNF;
        $sModule = $oPosts->getName();
        $oForm = BxDolForm::getObjectInstance($aConfig['OBJECT_FORM_ENTRY'], $aConfig['OBJECT_FORM_ENTRY_DISPLAY_ADD']);
        $oForm->aInputs['other'] = ['type' => 'text', 'value' => 'Unrelated form field'];
        $oDb = BxDolDb::getInstance();
        $iNow = time();
        $this->assertNotFalse($oDb->query("INSERT INTO `bx_posts_posts` SET " . $oDb->arrayToSQL([
            'author' => bx_get_logged_profile_id(), 'added' => $iNow, 'changed' => $iNow, 'published' => $iNow,
            'thumb' => 0, 'thumb_data' => '', 'title' => 'Title', 'cat' => 0, 'multicat' => '',
            'abstract' => 'Other information', 'text' => '<p>Public <a href="https://example.invalid/">text</a></p>',
            'labels' => '', 'location' => '', 'allow_view_to' => BX_DOL_PG_ALL, 'status' => 'active', 'status_admin' => 'active',
        ])));
        $iId = (int)$oDb->lastId();
        try {
            putenv('UNA_OPENAI_MODERATION_KEY=fixture');
            $oModule->serviceOnFormSubmitted($sModule, $iId, 'insert', $oForm);
            $oModule->_oConfig->setAntispamOption('openai_report', 'on');
            $oModule->_oConfig->setAntispamOption('toxicity_report', '');
            $oModule->serviceOnFormSubmitted($sModule, $iId, 'insert', $oForm);
            $oModule->_oConfig->setAntispamOption('toxicity_report', 'on');
            putenv('UNA_OPENAI_MODERATION_KEY');
            $oModule->serviceOnFormSubmitted($sModule, $iId, 'insert', $oForm);
            putenv('UNA_OPENAI_MODERATION_KEY=fixture');
            $oModule->bTrusted = true;
            $oModule->serviceOnFormSubmitted($sModule, $iId, 'insert', $oForm);
            $oModule->bTrusted = false;
            $oModule->serviceOnFormSubmitted($sModule, $iId, 'update', $oForm);
            $oOther = new stdClass();
            $oModule->serviceOnFormSubmitted($sModule, $iId, 'insert', $oOther);
            $this->assertSame([], $aHistory);

            $oModule->serviceOnFormSubmitted($sModule, $iId, 'insert', $oForm);
            $this->assertCount(1, $aHistory);
            $aRequest = json_decode((string)$aHistory[0]['request']->getBody(), true);
            $this->assertSame("Title\nPublic text", $aRequest['input']);
            $this->assertSame([[$sModule, $iId]], $oModule->aReports);
            $oModule->serviceOnFormSubmitted($sModule, $iId, 'insert', $oForm);
            $oModule->serviceOnFormSubmitted($sModule, $iId, 'insert', $oForm);
            $this->assertCount(3, $aHistory);
            $this->assertCount(1, $oModule->aReports);
            $this->assertSame('active', $oPosts->_oDb->getContentInfoById($iId, true)['status_admin']);
        } finally {
            $oDb->query("DELETE FROM `bx_posts_posts` WHERE `id` = ?", [$iId]);
        }
    }
}
