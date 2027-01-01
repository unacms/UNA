<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * API v2 for Messenger (bx_messenger, BxMessengerApiV2) and its MCP tools, over real HTTP, between
 * people the tests seed: starting a chat, finding it by a name or a title, sending, replying with a
 * file, editing, deleting, reactions, reading; what an outsider and the other person may not do. The
 * chats are deleted after. Skips without bx_messenger.
 */
#[Group('integration')]
class ApiV2MessengerTest extends ApiV2TestCase
{
    /** Chats a test made. */
    protected $_aChats = [];
    protected $_aPersonalTokens = [];
    protected $_aParams = [];

    protected function tearDown(): void
    {
        BxDolDb::getInstance()->cleanMemoryAll();
        if ($this->_aChats) {
            $oModule = BxDolModule::getInstance('bx_messenger');
            foreach (array_unique($this->_aChats) as $iChat)
                $oModule->_oDb->deleteLot($iChat);
        }
        foreach ($this->_aPersonalTokens as list($iId, $iAccountId))
            BxDolApiTokens::revoke($iId, $iAccountId);
        foreach ($this->_aParams as $sName => $sValue)
            setParam($sName, $sValue);
        parent::tearDown();
    }

    public function testChatPathsOnlyWhileMessengerIsEnabled(): void
    {
        $this->requireModule('bx_messenger');
        $aEnabled = [];
        foreach (BxDolModuleQuery::getInstance()->getModulesBy(['type' => 'modules', 'active' => 1]) as $aModule)
            $aEnabled[$aModule['name']] = $aModule;
        $aWithFile = array_keys($aEnabled);

        $aSpec = (new BxDolApiV2Spec(new BxDolApiV2Router(BxDolApiV2Router::classesFor($aEnabled, $aWithFile))))->build();
        foreach (['/chats', '/chats/{id}', '/chats/{id}/read', '/chats/{id}/messages', '/chats/{id}/messages/{message_id}', '/chats/{id}/messages/{message_id}/reaction'] as $sPath)
            $this->assertArrayHasKey($sPath, $aSpec['paths']);

        unset($aEnabled['bx_messenger']);
        $aSpec = (new BxDolApiV2Spec(new BxDolApiV2Router(BxDolApiV2Router::classesFor($aEnabled, $aWithFile))))->build();
        $this->assertArrayNotHasKey('/chats', $aSpec['paths']);
        $this->assertArrayNotHasKey('Chat', $aSpec['components']['schemas']);
    }

    public function testAChatFromItsFirstMessageToAReadReply(): void
    {
        list($iMe, $iFriend, $iOutsider) = $this->people();
        $aMe = $this->auth($iMe);
        $aFriend = $this->auth($iFriend);
        $sHello = $this->hello();

        $a = $this->http('POST', 'chats', $this->json($aMe), json_encode(['recipient_ids' => [(string)$iFriend], 'body' => $sHello . " <b>\nSecond & last"]));
        $this->assertSame(201, $a['status'], $a['body']);
        $this->assertSchema('Chat', $a['json']);
        $this->_aChats[] = (int)$a['json']['id'];
        $sChat = $a['json']['id'];
        $this->assertSame('direct', $a['json']['kind']);
        $this->assertSame([(string)$iMe, (string)$iFriend], array_column($a['json']['participants'], 'id'));
        $this->assertStringContainsString('/inbox/', $a['json']['url']);
        $this->assertSame(1, substr_count($a['json']['url'], '://'));
        $sFirst = $a['json']['last_message']['id'];

        // the same people: the same chat
        $a = $this->http('POST', 'chats', $this->json($aMe), json_encode(['recipient_ids' => [(string)$iFriend], 'body' => 'Again']));
        $this->assertSame([201, $sChat], [$a['status'], $a['json']['id'] ?? null], $a['body']);

        // found by the other one's name, by either of them; not by an outsider
        $sName = urlencode(BxDolProfile::getInstance($iFriend)->getDisplayName());
        $a = $this->http('GET', 'chats?q=' . $sName, $aMe);
        $this->assertSchema('Page_Chat', $a['json']);
        $this->assertContains($sChat, array_column($a['json']['items'], 'id'));
        $this->assertContains($sChat, array_column($this->http('GET', 'chats', $aFriend)['json']['items'], 'id'));
        $this->assertNotContains($sChat, array_column($this->http('GET', 'chats', $this->auth($iOutsider))['json']['items'], 'id'));

        // the text is kept as written, markup in it is text
        $a = $this->http('GET', 'chats/' . $sChat . '/messages', $aFriend);
        $this->assertSchema('Page_ChatMessage', $a['json']);
        $this->assertSame(['Again', $sHello . " <b>\nSecond & last"], array_column($a['json']['items'], 'body'));
        $this->assertSame([false, false], array_column($a['json']['items'], 'mine'));

        // unread until marked as read, listing changes nothing
        $this->assertSame(2, $this->http('GET', 'chats/' . $sChat, $aFriend)['json']['unread']);
        $this->assertSame(204, $this->http('POST', 'chats/' . $sChat . '/read', $aFriend)['status']);
        $this->assertSame(0, $this->http('GET', 'chats/' . $sChat, $aFriend)['json']['unread']);

        // the other one replies, with a file
        $sFile = $this->uploadId($aFriend);
        $a = $this->http('POST', 'chats/' . $sChat . '/messages', $this->json($aFriend), json_encode(['body' => 'Here', 'reply_to_id' => $sFirst, 'media_ids' => [$sFile]]));
        $this->assertSame(201, $a['status'], $a['body']);
        $this->assertSchema('ChatMessage', $a['json']);
        $this->assertSame($sFirst, $a['json']['reply_to']['id']);
        $this->assertSame([['notes.txt', 'file']], array_map(fn($m) => [$m['original_name'], $m['kind']], $a['json']['media']));
        $this->assertSame(1, $this->http('GET', 'chats/' . $sChat, $aMe)['json']['unread']);

        // the file is taken: not again, and not somebody else's
        $a = $this->http('POST', 'chats/' . $sChat . '/messages', $this->json($aFriend), json_encode(['media_ids' => [$sFile]]));
        $this->assertSame(['media_ids[0]', 422], $this->problemField($a));
        $a = $this->http('POST', 'chats/' . $sChat . '/messages', $this->json($aMe), json_encode(['media_ids' => [$this->uploadId($aFriend)]]));
        $this->assertSame(['media_ids[0]', 422], $this->problemField($a));

        // a file alone is a message, an empty one is not
        $a = $this->http('POST', 'chats/' . $sChat . '/messages', $this->json($aMe), json_encode(['media_ids' => [$this->uploadId($aMe, 'dot.png', self::png(20, 20))]]));
        $this->assertSame([201, '', 'image'], [$a['status'], $a['json']['body'] ?? null, $a['json']['media'][0]['kind'] ?? null], $a['body']);
        $this->assertSame(['body', 422], $this->problemField($this->http('POST', 'chats/' . $sChat . '/messages', $this->json($aMe), json_encode(['body' => " \n "]))));
    }

    public function testPagesAndSearchInAChat(): void
    {
        list($iMe, $iFriend) = $this->people();
        $aMe = $this->auth($iMe);
        $sChat = $this->startChat($iMe, [$iFriend], 'One');
        foreach (['Two & a half', 'Three 100%', 'Four'] as $sText)
            $this->say($aMe, $sChat, $sText);

        $aBodies = [];
        $sCursor = '';
        for ($i = 0; $i < 4; $i++) {
            $a = $this->http('GET', 'chats/' . $sChat . '/messages?limit=3' . $sCursor, $aMe)['json'];
            array_push($aBodies, ...array_column($a['items'], 'body'));
            if ($a['next_cursor'] === null)
                break;
            $sCursor = '&cursor=' . $a['next_cursor'];
        }
        $this->assertSame(['Four', 'Three 100%', 'Two & a half', 'One'], $aBodies);

        $fFind = fn($s) => array_column($this->http('GET', 'chats/' . $sChat . '/messages?q=' . urlencode($s), $aMe)['json']['items'], 'body');
        $this->assertSame(['Two & a half'], $fFind('two & a'));
        $this->assertSame(['Three 100%'], $fFind('%'), 'a % is a character, not a pattern');
        $this->assertSame([], $fFind('nothing like it'));
    }

    public function testEditingDeletingAndReactions(): void
    {
        list($iMe, $iFriend) = $this->people();
        $aMe = $this->auth($iMe);
        $aFriend = $this->auth($iFriend);
        $this->param('bx_messenger_allow_to_remove_messages', 'on');
        $sChat = $this->startChat($iMe, [$iFriend], 'Before');
        $sMine = $this->say($aMe, $sChat, 'Mine');
        $sTheirs = $this->say($aFriend, $sChat, 'Theirs');
        $sPath = 'chats/' . $sChat . '/messages/';

        $a = $this->http('PATCH', $sPath . $sMine, $this->json($aMe), json_encode(['body' => 'Changed']));
        $this->assertSame([200, 'Changed'], [$a['status'], $a['json']['body'] ?? null], $a['body']);
        $this->assertSchema('ChatMessage', $a['json']);
        $this->assertNotNull($a['json']['edited_at']);
        $this->assertSame(200, $this->http('PATCH', $sPath . $sMine, $this->json($aMe), json_encode(['body' => 'Changed']))['status'], 'the same text is no error');

        // others' messages: not even by who started the chat, whom the site lets moderate
        $this->assertSame(403, $this->http('PATCH', $sPath . $sTheirs, $this->json($aMe), json_encode(['body' => 'x']))['status']);
        $this->assertSame(403, $this->http('DELETE', $sPath . $sTheirs, $aMe)['status']);
        $this->assertSame(403, $this->http('DELETE', $sPath . $sMine, $aFriend)['status']);

        // reactions
        $sKind = $this->http('GET', 'reactions', $aMe)['json'][0] ?? '';
        if ($sKind !== '') {
            $fReactions = function () use ($sPath, $sChat, $sMine, $aFriend) {
                $a = array_column($this->http('GET', 'chats/' . $sChat . '/messages', $aFriend)['json']['items'], null, 'id')[$sMine];
                return [$a['reactions'], $a['my_reactions']];
            };
            $sBody = json_encode(['kind' => $sKind]);
            $this->assertSame(204, ($a = $this->http('PUT', $sPath . $sMine . '/reaction', $this->json($aFriend), $sBody))['status'], $a['body']);
            $this->assertSame(204, $this->http('PUT', $sPath . $sMine . '/reaction', $this->json($aFriend), $sBody)['status']);
            $this->assertSame([[['kind' => $sKind, 'count' => 1]], [$sKind]], $fReactions());
            $this->assertSame(204, $this->http('DELETE', $sPath . $sMine . '/reaction', $aFriend)['status']);
            $this->assertSame([[], []], $fReactions());
            $this->assertSame(422, $this->http('PUT', $sPath . $sMine . '/reaction', $this->json($aFriend), json_encode(['kind' => 'no-such-thing']))['status']);
        }

        $this->assertSame(204, ($a = $this->http('DELETE', $sPath . $sMine, $aMe))['status'], $a['body']);
        $this->assertSame(404, $this->http('DELETE', $sPath . $sMine, $aMe)['status']);
        $this->assertSame(['Theirs', 'Before'], array_column($this->http('GET', 'chats/' . $sChat . '/messages', $aFriend)['json']['items'], 'body'));

        // a site that lets nobody but its moderators change messages
        $this->param('bx_messenger_allow_to_remove_messages', '');
        $this->param('bx_messenger_allow_to_moderate_messages', '');
        $this->assertFalse($this->http('GET', 'chats/' . $sChat . '/messages', $aFriend)['json']['items'][0]['can_edit']);
        $this->assertSame(403, $this->http('PATCH', $sPath . $sTheirs, $this->json($aFriend), json_encode(['body' => 'x']))['status']);
        $this->assertSame(403, $this->http('DELETE', $sPath . $sTheirs, $aFriend)['status']);
    }

    public function testAChatIsOnlyForThoseInIt(): void
    {
        list($iMe, $iFriend, $iOutsider) = $this->people();
        $sChat = $this->startChat($iMe, [$iFriend], 'Private');
        $sMessage = $this->http('GET', 'chats/' . $sChat, $this->auth($iMe))['json']['last_message']['id'];
        $aOut = $this->auth($iOutsider);
        $aJson = $this->json($aOut);

        foreach ([
            ['GET', 'chats/' . $sChat, $aOut, ''], ['GET', 'chats/' . $sChat . '/messages', $aOut, ''], ['GET', 'chats/' . $sChat . '/messages?q=Private', $aOut, ''],
            ['POST', 'chats/' . $sChat . '/read', $aOut, ''], ['POST', 'chats/' . $sChat . '/messages', $aJson, '{"body":"x"}'],
            ['PATCH', 'chats/' . $sChat . '/messages/' . $sMessage, $aJson, '{"body":"x"}'], ['DELETE', 'chats/' . $sChat . '/messages/' . $sMessage, $aOut, ''],
            ['PUT', 'chats/' . $sChat . '/messages/' . $sMessage . '/reaction', $aJson, '{"kind":"like"}'], ['DELETE', 'chats/' . $sChat . '/messages/' . $sMessage . '/reaction', $aOut, ''],
        ] as list($sMethod, $sPath, $aHeaders, $sBody))
            $this->assertSame(404, $this->http($sMethod, $sPath, $aHeaders, $sBody)['status'], $sMethod . ' ' . $sPath);
        $this->assertSame(401, $this->http('GET', 'chats')['status']);

        // a message is found only through its own chat
        $sOther = $this->startChat($iOutsider, [$iFriend], 'Another');
        $this->assertSame(404, $this->http('DELETE', 'chats/' . $sOther . '/messages/' . $sMessage, $aOut)['status']);
        $a = $this->http('POST', 'chats/' . $sOther . '/messages', $aJson, json_encode(['body' => 'x', 'reply_to_id' => $sMessage]));
        $this->assertSame(['reply_to_id', 422], $this->problemField($a));
    }

    public function testWhoAChatMayBeStartedWith(): void
    {
        list($iMe, $iFriend, $iOther) = $this->people();
        $aMe = $this->auth($iMe);
        $fStart = fn(array $aIds, array $aMore = []) => $this->http('POST', 'chats', $this->json($aMe), json_encode(['recipient_ids' => array_map('strval', $aIds), 'body' => 'Hello'] + $aMore));

        $this->assertSame(['recipient_ids', 422], $this->problemField($fStart([$iMe])), 'not with oneself');
        $this->assertSame(['recipient_ids[1]', 422], $this->problemField($fStart([$iFriend, 999999999])));

        $a = $fStart([$iFriend, $iOther], ['title' => 'ApiV2MessengerTest team']);
        $this->assertSame([201, 'group', 3], [$a['status'], $a['json']['kind'] ?? null, $a['json']['participants_count'] ?? null], $a['body']);
        $this->_aChats[] = (int)$a['json']['id'];
        $aFound = $this->http('GET', 'chats?q=' . urlencode('MessengerTest team'), $this->auth($iOther))['json']['items'];
        $this->assertSame([$a['json']['id']], array_column($aFound, 'id'), 'found by its title');

        // friends only: nobody else, and the refusal sends nothing to anyone
        $this->param('bx_messenger_connect_friends_only', 'on');
        $iChats = count($this->http('GET', 'chats', $this->auth($iFriend))['json']['items']);
        $this->assertSame(['recipient_ids[0]', 422], $this->problemField($fStart([$iFriend])));
        $this->assertCount($iChats, $this->http('GET', 'chats', $this->auth($iFriend))['json']['items']);
    }

    public function testARefusedChatTakesNothingFromTheLevelsLimit(): void
    {
        list($iMe, $iFriend) = $this->people();
        $aMe = $this->json($this->auth($iMe));
        $oDb = BxDolDb::getInstance();
        $iAction = (int)$oDb->getOne("SELECT `ID` FROM `sys_acl_actions` WHERE `Module` = 'bx_messenger' AND `Name` = 'create talks'");
        $iLevel = (int)(BxDolAcl::getInstance()->getMemberMembershipInfo($iMe)['id'] ?? 0);
        $aMatrix = $oDb->getRow("SELECT * FROM `sys_acl_matrix` WHERE `IDLevel` = :l AND `IDAction` = :a", ['l' => $iLevel, 'a' => $iAction]);
        if (!$iAction || !$aMatrix)
            $this->markTestSkipped('The test user\'s level has no limit of chats to set.');
        $aTrack = $oDb->getRow("SELECT * FROM `sys_acl_actions_track` WHERE `IDAction` = :a AND `IDMember` = :m", ['a' => $iAction, 'm' => $iMe]);
        $fStart = fn(int $iTo, string $sText) => $this->http('POST', 'chats', $aMe, json_encode(['recipient_ids' => [(string)$iTo], 'title' => 'ApiV2MessengerTest limit', 'body' => $sText]));

        // the level allows one more chat
        $oDb->query("UPDATE `sys_acl_matrix` SET `AllowedCount` = 1 WHERE `IDLevel` = :l AND `IDAction` = :a", ['l' => $iLevel, 'a' => $iAction]);
        $oDb->query("DELETE FROM `sys_acl_actions_track` WHERE `IDAction` = :a AND `IDMember` = :m", ['a' => $iAction, 'm' => $iMe]);
        try {
            $this->assertSame(422, $fStart(999999999, 'Hello')['status'], 'nobody to write to');
            $this->assertSame(422, $fStart($iFriend, ' ')['status'], 'nothing to send');
            $a = $fStart($iFriend, 'Hello');
            $this->assertSame(201, $a['status'], $a['body']);
            $this->_aChats[] = (int)$a['json']['id'];
            $this->assertSame(403, $fStart($iFriend, 'One more')['status'], 'no more now');
        }
        finally {
            $oDb->query("UPDATE `sys_acl_matrix` SET `AllowedCount` = :c WHERE `IDLevel` = :l AND `IDAction` = :a", ['c' => $aMatrix['AllowedCount'], 'l' => $iLevel, 'a' => $iAction]);
            $oDb->query("DELETE FROM `sys_acl_actions_track` WHERE `IDAction` = :a AND `IDMember` = :m", ['a' => $iAction, 'm' => $iMe]);
            if ($aTrack)
                $oDb->query("INSERT INTO `sys_acl_actions_track` SET `IDAction` = :a, `IDMember` = :m, `ActionsLeft` = :l, `ValidSince` = :v", ['a' => $iAction, 'm' => $iMe, 'l' => $aTrack['ActionsLeft'], 'v' => $aTrack['ValidSince']]);
        }
    }

    /**
     * What a person asks their assistant for, through the MCP server alone: find the chat, send, reply
     * with a file, edit, delete.
     */
    public function testAnAssistantWorksInAChatOverMcp(): void
    {
        list($iMe, $iFriend) = $this->people();
        $this->param(BxDolMcpServer::OPTION_ENABLE, 'on');
        $iAccount = (int)BxDolProfile::getInstance($iMe)->getAccountId();
        $aToken = BxDolApiTokens::create($iAccount, 'ApiV2MessengerTest', 30);
        $this->_aPersonalTokens[] = [$aToken['id'], $iAccount];
        $sChat = $this->startChat($iMe, [$iFriend], 'Before');
        $fCall = function (string $sTool, array $aArgs) use ($aToken) {
            $a = $this->mcp($aToken['token'], 'tools/call', ['name' => $sTool, 'arguments' => $aArgs]);
            $this->assertFalse($a['result']['isError'] ?? true, $sTool . ': ' . json_encode($a));
            return $a['result']['structuredContent'] ?? [];
        };

        $aTools = array_column($this->mcp($aToken['token'], 'tools/list', [])['result']['tools'], 'description', 'name');
        foreach (['listChats', 'getChat', 'createChat', 'listChatMessages', 'sendChatMessage', 'editChatMessage', 'deleteChatMessage', 'reactToChatMessage', 'unreactToChatMessage', 'markChatRead'] as $sTool)
            $this->assertArrayHasKey($sTool, $aTools);
        foreach (['createChat', 'sendChatMessage'] as $sTool)
            $this->assertStringContainsString('notified at once', $aTools[$sTool]);
        $this->assertStringContainsString('wait for a yes', $this->mcp($aToken['token'], 'server/discover', [])['result']['instructions']);

        $aFound = $fCall('listChats', ['q' => BxDolProfile::getInstance($iFriend)->getDisplayName()]);
        $this->assertContains($sChat, array_column($aFound['items'], 'id'));

        $sHello = $this->hello();
        $aHello = $fCall('sendChatMessage', ['id' => $sChat, 'body' => ['body' => $sHello]]);
        $this->assertSame($sHello, $aHello['body']);

        $aLink = $fCall('createUploadLink', ['purpose' => 'chat_message']);
        $sForm = "--b\r\nContent-Disposition: form-data; name=\"file\"; filename=\"notes.txt\"\r\nContent-Type: text/plain\r\n\r\nNotes\r\n--b--\r\n";
        $a = $this->raw('POST', '/api_mcp.php?' . parse_url($aLink['url'], PHP_URL_QUERY), ['Content-Type' => 'multipart/form-data; boundary=b'], $sForm);
        $this->assertSame(201, $a['status'], $a['body']);

        $aReply = $fCall('sendChatMessage', ['id' => $sChat, 'body' => ['body' => 'With a file', 'reply_to_id' => $aHello['id'], 'media_ids' => [$a['json']['id']]]]);
        $this->assertSame([$aHello['id'], 'notes.txt'], [$aReply['reply_to']['id'], $aReply['media'][0]['original_name']]);

        $aEdited = $fCall('editChatMessage', ['id' => $sChat, 'message_id' => $aReply['id'], 'body' => ['body' => 'With the file']]);
        $this->assertSame(['With the file', 1], [$aEdited['body'], count($aEdited['media'])]);

        $fCall('deleteChatMessage', ['id' => $sChat, 'message_id' => $aReply['id']]);
        $this->assertSame([$sHello, 'Before'], array_column($fCall('listChatMessages', ['id' => $sChat])['items'], 'body'));
        $fCall('markChatRead', ['id' => $sChat]);
    }

    /**
     * @return array three profiles of different accounts, none an administrator's
     */
    public function testMessagesOfTwoAssistantsOfOnePersonAreToldApart(): void
    {
        list($iMe, $iFriend) = $this->people();
        $sChat = $this->startChat($iMe, [$iFriend], 'By hand');
        $sClaude = $this->agentToken($iMe, 'Claude');
        $sCursor = $this->agentToken($iMe, 'Cursor');

        $aFirst = $this->agentCall($sClaude, 'sendChatMessage', ['id' => $sChat, 'body' => ['body' => 'From Claude']]);
        $this->assertSchema('ChatMessage', $aFirst);
        $this->assertSame(['name' => 'Claude', 'public' => false], $aFirst['agent']);
        $this->agentCall($sCursor, 'sendChatMessage', ['id' => $sChat, 'body' => ['body' => 'From Cursor']]);
        $this->agentPublic($iMe, 'Cursor', true);
        $this->agentCall($sCursor, 'sendChatMessage', ['id' => $sChat, 'body' => ['body' => 'From Cursor, shown']]);

        $fMarks = function (int $iWho) use ($sChat): array {
            $a = $this->http('GET', 'chats/' . $sChat . '/messages', $this->auth($iWho));
            $this->assertSame(200, $a['status'], $a['body']);
            $this->assertSchema('Page_ChatMessage', $a['json']);
            $aMarks = [];
            foreach ($a['json']['items'] as $aItem)
                $aMarks[$aItem['body']] = $aItem['agent']['name'] ?? null;
            ksort($aMarks);
            return $aMarks;
        };
        $this->assertSame(['By hand' => null, 'From Claude' => 'Claude', 'From Cursor' => 'Cursor', 'From Cursor, shown' => 'Cursor'], $fMarks($iMe));
        $this->assertSame(['By hand' => null, 'From Claude' => null, 'From Cursor' => null, 'From Cursor, shown' => 'Cursor'], $fMarks($iFriend), 'Showing the marks reveals nothing sent before.');

        // a socket event goes to anyone who listens: no private mark, even while its sender is signed in
        $iJot = (int)$aFirst['id'];
        $mBefore = $GLOBALS['glForceCurrentProfileId'] ?? null;
        $GLOBALS['glForceCurrentProfileId'] = $iMe;
        try {
            $this->assertSame('Claude', BxDolAgentMark::get('bx_messenger_jots', $iJot)['name'] ?? null);
            $this->assertNull(BxDolAgentMark::get('bx_messenger_jots', $iJot, true));
        }
        finally {
            $GLOBALS['glForceCurrentProfileId'] = $mBefore;
        }

        // a deleted message takes its mark along
        $this->assertSame(204, $this->http('DELETE', 'chats/' . $sChat . '/messages/' . $iJot, $this->auth($iMe))['status']);
        BxDolModule::getInstance('bx_messenger')->_oDb->deleteLot((int)$sChat);
        $this->assertSame(0, (int)BxDolDb::getInstance()->getOne("SELECT COUNT(*) FROM `sys_agents_marks` WHERE `object` = 'bx_messenger_jots' AND `object_id` >= :id", ['id' => $iJot]));
    }

    protected function people(): array
    {
        $this->requireModule('bx_messenger');
        list($iMe) = $this->userToken();
        $iFriend = $this->ordinaryProfileIdOtherThan([$iMe]);
        $this->forgetNotificationsFromNowOn();
        return [$iMe, $iFriend, $this->ordinaryProfileIdOtherThan([$iMe, $iFriend])];
    }

    protected function startChat(int $iFrom, array $aTo, string $sText): string
    {
        // a title makes it a chat of its own, whatever these people have already
        $a = $this->http('POST', 'chats', $this->json($this->auth($iFrom)), json_encode(['recipient_ids' => array_map('strval', $aTo), 'title' => 'ApiV2MessengerTest ' . bin2hex(random_bytes(3)), 'body' => $sText]));
        $this->assertSame(201, $a['status'], $a['body']);
        $this->_aChats[] = (int)$a['json']['id'];
        return $a['json']['id'];
    }

    protected function say(array $aAuth, string $sChat, string $sText): string
    {
        $a = $this->http('POST', 'chats/' . $sChat . '/messages', $this->json($aAuth), json_encode(['body' => $sText]));
        $this->assertSame(201, $a['status'], $a['body']);
        return $a['json']['id'];
    }

    protected function uploadId(array $aAuth, string $sName = 'notes.txt', string $sData = 'Notes'): string
    {
        $a = $this->upload($aAuth, $sName, $sData, ['purpose' => 'chat_message']);
        $this->assertSame(201, $a['status'], $a['body']);
        $this->assertSchema('Media', $a['json']);
        return $a['json']['id'];
    }

    /** "Hello" in Russian. */
    protected function hello(): string
    {
        return "\u{41f}\u{440}\u{438}\u{432}\u{435}\u{442}";
    }

    protected function param(string $sName, string $sValue): void
    {
        $this->_aParams += [$sName => (string)getParam($sName)];
        setParam($sName, $sValue);
    }

    protected function auth(int $iProfile): array
    {
        return ['Authorization' => 'Bearer ' . $this->profileToken($iProfile)];
    }

    protected function json(array $aAuth): array
    {
        return $aAuth + ['Content-Type' => 'application/json'];
    }

    protected function problemField(array $a): array
    {
        return [$a['json']['errors'][0]['field'] ?? null, $a['status']];
    }

    protected function mcp(string $sToken, string $sMethod, array $aParams): array
    {
        $aParams['_meta'] = [
            'io.modelcontextprotocol/protocolVersion' => BxDolMcpServer::PROTOCOL_VERSION,
            'io.modelcontextprotocol/clientCapabilities' => new stdClass(),
        ];
        $a = $this->raw('POST', '/api_mcp.php', ['Authorization' => 'Bearer ' . $sToken, 'Content-Type' => 'application/json'], json_encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => $sMethod, 'params' => $aParams]));
        $this->assertSame(200, $a['status'], $a['body']);
        return $a['json'];
    }
}
