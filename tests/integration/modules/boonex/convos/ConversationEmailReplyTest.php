<?php
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestWith;

require_once dirname(__DIR__, 3) . '/account/BxDolAccountTestCase.php';

class BxConversationMailRecorder extends BxDolAlertsResponse
{
    public static array $mail = [];

    public function response($oAlert)
    {
        self::$mail[] = $oAlert->aExtras;
        $oAlert->aExtras['override_result'] = true;
    }
}

#[Group('integration')]
class ConversationEmailReplyTest extends BxDolAccountTestCase
{
    private const DOMAIN = 'UNA_CONVOS_REPLY_DOMAIN';
    private $domain;
    private $module;
    private $receiver;
    private int $conversation = 0;
    private int $author;
    private int $recipient;
    private string $email;
    private array $addresses = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->domain = getenv(self::DOMAIN);
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_convos')) {
            $this->markTestSkipped('Private messages is not installed.');
        }
        $this->module = BxDolModule::getInstance('bx_convos');
        bx_import('EmailReply', $this->module->_aModule);
        putenv(self::DOMAIN . '=replies.example.test');
        $this->receiver = new BxCnvEmailReply($this->module);

        $this->bxBecomeGuest();
        $this->author = (int)BxDolProfile::getInstanceByAccount($this->bxAccount('admin')->id())->id();
        $oAccount = $this->bxAccount('user');
        $this->recipient = (int)BxDolProfile::getInstanceByAccount($oAccount->id())->id();
        $this->email = $oAccount->getEmail();
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `bx_convos_conversations` SET `author`=:author, `added`=UNIX_TIMESTAMP(), `changed`=UNIX_TIMESTAMP(), `text`='ConversationEmailReplyTest', `last_reply_timestamp`=UNIX_TIMESTAMP(), `last_reply_profile_id`=:sender, `last_reply_comment_id`=0", ['author' => $this->author, 'sender' => $this->author]);
        $this->conversation = (int)$oDb->lastId();
        foreach ([$this->author, $this->recipient] as $iProfile) {
            $this->module->_oDb->conversationToFolder($this->conversation, BX_CNV_FOLDER_INBOX, $iProfile, 0);
        }
    }

    protected function bxInstallTestAlertHandlers(): void
    {
        parent::bxInstallTestAlertHandlers();
        $oProp = new ReflectionProperty(BxDolAlerts::class, '_aCacheData');
        $aCache = $oProp->getValue();
        $aCache['handlers']['phpunit_skip_mail']['class'] = BxConversationMailRecorder::class;
        $aCache['handlers']['phpunit_skip_mail']['file'] = 'tests/integration/modules/boonex/convos/ConversationEmailReplyTest.php';
        $aCache['alerts']['system']['check_send_mail'] = ['phpunit_skip_mail'];
        $oProp->setValue(null, $aCache);
        BxConversationMailRecorder::$mail = [];
    }

    protected function tearDown(): void
    {
        putenv($this->domain === false ? self::DOMAIN : self::DOMAIN . '=' . $this->domain);
        if ($this->conversation) {
            $oDb = BxDolDb::getInstance();
            $aIds = ['id' => $this->conversation];
            $oDb->query("DELETE FROM `bx_convos_cmts` WHERE `cmt_object_id`=:id", $aIds);
            $oDb->query("DELETE FROM `bx_convos_conv2folder` WHERE `conv_id`=:id", $aIds);
            $oDb->query("DELETE FROM `bx_convos_conversations` WHERE `id`=:id", $aIds);
            foreach ($this->addresses as $aAddress) {
                (new BxDolKeyQuery())->take((new ReflectionMethod($this->receiver, 'key'))->invoke($this->receiver, ...$aAddress), 7);
            }
            $oDb->cleanMemoryAll();
        }
        BxConversationMailRecorder::$mail = [];
        parent::tearDown();
    }

    private function send(bool $bReply = false): void
    {
        $oDb = $this->module->_oDb;
        $this->module->sendConversationEmail($oDb->getContentInfoById($this->conversation), $oDb->getCollaborators($this->conversation),
            $this->author, ['SenderDisplayName' => 'Sender', 'SenderUrl' => BX_DOL_URL_ROOT, 'PageUrl' => BX_DOL_URL_ROOT,
                'PageTitle' => 'ConversationEmailReplyTest', 'Message' => 'Email test ' . $this->conversation], $bReply);
    }

    private function delivery(): array
    {
        $this->send();
        $aMail = end(BxConversationMailRecorder::$mail);
        $this->assertSame($this->email, $aMail['email']);
        $sTo = $aMail['custom_headers']['Reply-To'];
        $this->addresses[] = [$sTo, $this->email];
        $this->assertMatchesRegularExpression('/^reply\+[a-f0-9]{32}@replies\.example\.test$/D', $sTo);
        $this->assertStringContainsString("Reply-To: " . $sTo . "\r\n", $aMail['header']);
        $this->assertStringContainsString('From: ', $aMail['header']);
        $this->assertStringNotContainsString('bx_if:', $aMail['body']);
        return ['authenticated_sender' => $this->email, 'recipient' => $sTo, 'text' => "Café\n<b>literal</b>", 'automated' => false];
    }

    public function testDisabledReceiverRetainsNormalNotification(): void
    {
        foreach (['', "example.test\r\nCc: person@example.test"] as $sInvalid) {
            putenv(self::DOMAIN . '=' . $sInvalid);
            $this->send();
            $aMail = end(BxConversationMailRecorder::$mail);
            $this->assertArrayNotHasKey('Reply-To', $aMail['custom_headers']);
            $this->assertStringNotContainsString('bx_if:', $aMail['body']);
        }
    }

    public function testOnlyAuthenticatedHumanReplyPostsOnceAndQueuesTheNextAddress(): void
    {
        $aMail = $this->delivery();
        $aMail['authenticated_sender'] = mb_strtoupper($aMail['authenticated_sender']);
        $aMail['recipient'] = mb_strtoupper($aMail['recipient']);
        $sMarker = 'test-' . bin2hex(random_bytes(12));
        $aMail['text'] .= ' ' . $sMarker;
        foreach ([['authenticated_sender' => 'other@example.test'], ['automated' => true], ['text' => ' '],
            ['recipient' => 'different@example.test'], ['text' => []], ['text' => "\u{00a0}"], ['text' => "bad\0text"]] as $aInvalid) {
            $this->assertFalse($this->receiver->receive($aInvalid + $aMail));
        }

        $oDb = BxDolDb::getInstance();
        $iBefore = (int)$oDb->getOne('SELECT MAX(id) FROM sys_queue_email');
        $sEmail = $this->bxAccount('admin')->getEmail();
        $aMatch = ['after' => $iBefore, 'email' => $sEmail, 'marker' => '%' . $sMarker . '%'];
        try {
            $this->assertTrue($this->receiver->receive($aMail));
            $this->assertFalse($this->receiver->receive($aMail));
            $this->assertSame(0, (int)getLoggedId());
            $aReplies = $oDb->getAll('SELECT cmt_text, cmt_author_id FROM bx_convos_cmts WHERE cmt_object_id=:id', ['id' => $this->conversation]);
            $this->assertCount(1, $aReplies);
            $this->assertSame($this->recipient, (int)$aReplies[0]['cmt_author_id']);
            $this->assertStringContainsString('Café', $aReplies[0]['cmt_text']);
            $this->assertStringContainsString('&lt;b&gt;literal&lt;/b&gt;', $aReplies[0]['cmt_text']);
            $aQueue = $oDb->getAll("SELECT id, params, body FROM sys_queue_email WHERE id > :after AND email=:email AND body LIKE :marker", $aMatch);
            $this->assertCount(1, $aQueue);
            $aParams = unserialize($aQueue[0]['params'], ['allowed_classes' => false]);
            $sNext = $aParams[5]['Reply-To'];
            $this->addresses[] = [$sNext, $sEmail];
            $this->assertNotSame($aMail['recipient'], $sNext);
            $this->assertStringNotContainsString('bx_if:', $aQueue[0]['body']);
        } finally {
            $oDb->query("DELETE FROM sys_queue_email WHERE id > :after AND email=:email AND body LIKE :marker", $aMatch);
        }
    }

    public function testChangedAudienceAndRemovedRecipientAreRejected(): void
    {
        $aFirst = $this->delivery();
        $aSecond = $this->delivery();
        $oDb = $this->module->_oDb;
        $oDb->conversationToFolder($this->conversation, BX_CNV_FOLDER_INBOX, 99999999, 0);
        $this->assertFalse($this->receiver->receive($aFirst));
        $oDb->removeCollaborator($this->conversation, 99999999);
        $oDb->removeCollaborator($this->conversation, $this->recipient);
        $this->assertFalse($this->receiver->receive($aSecond));
    }

    public function testExpiredAddressStopsDelivery(): void
    {
        $aMail = $this->delivery();
        $sKey = (new ReflectionMethod($this->receiver, 'key'))->invoke($this->receiver, ...$this->addresses[0]);
        $this->assertSame(1, (int)BxDolDb::getInstance()->query(
            'UPDATE `sys_keys` SET `expire`=1 WHERE `key`=:key AND `scope`=7', ['key' => $sKey]
        ));
        $this->assertFalse($this->receiver->receive($aMail));
    }

    #[TestWith(['BX_CNV_FOLDER_TRASH'])]
    #[TestWith(['BX_CNV_FOLDER_DRAFTS'])]
    #[TestWith(['BX_CNV_FOLDER_SPAM'])]
    public function testRestrictedFoldersNeverIssueReplyAddresses(string $folder): void
    {
        $this->module->_oDb->moveConvo($this->conversation, $this->recipient, constant($folder));
        $this->send();
        $this->assertCount(1, BxConversationMailRecorder::$mail);
        $this->assertArrayNotHasKey('Reply-To', end(BxConversationMailRecorder::$mail)['custom_headers']);
    }

    public function testTrashStopsDelivery(): void
    {
        $aMail = $this->delivery();
        $this->module->_oDb->moveConvo($this->conversation, $this->recipient, BX_CNV_FOLDER_TRASH);
        $this->assertFalse($this->receiver->receive($aMail));
    }
}
