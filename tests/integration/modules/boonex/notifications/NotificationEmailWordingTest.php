<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * The notification email's own wording for a kind of notification: who did what to whose content,
 * "your" only for the content's owner, a subject and a button of its own, the recipient's content as
 * a quote and the new text below. A module's own email sentence and a grouped notification keep theirs.
 */
#[Group('integration')]
class NotificationEmailWordingTest extends BxDolIntegrationTestCase
{
    protected const OWNER = 5;
    protected const FOLLOWER = 7;

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_notifications'))
            $this->markTestSkipped('Notifications is not installed.');
    }

    /**
     * An event as the cron has it when it builds the email: getPost has translated its words.
     */
    protected function event(string $sType, string $sAction, array $aContent = []): array
    {
        return [
            'id' => 0,
            'type' => $sType,
            'action' => $sAction,
            'author_id' => 0,
            'owner_id' => 0,
            'object_owner_id' => self::OWNER,
            'date' => time(),
            'content' => array_merge([
                'entry_url' => 'page.php?i=home',
                'author_name' => 'Maya',
                'entry_sample' => 'post',
                'entry_caption' => 'Game jam kickoff',
                'entry_summary' => 'We kick off on Friday at 18:00.',
                'lang_key' => '',
            ], $aContent),
            'content_parsed' => 'The notification as the site says it',
        ];
    }

    protected function email(array $aEvent, int $iRecipient = self::OWNER): array
    {
        return BxDolModule::getInstance('bx_notifications')->_oTemplate->getNotificationEmail($iRecipient, $aEvent);
    }

    protected function button(string $sBody): string
    {
        $this->assertMatchesRegularExpression('#class="bx-email-btn"[^>]*>([^<]*)</a>#', $sBody);
        preg_match('#class="bx-email-btn"[^>]*>([^<]*)</a>#', $sBody, $m);
        return $m[1];
    }

    public function testCommentSaysYourPostOnlyToItsOwner(): void
    {
        $aEvent = $this->event('bx_posts', 'commentPost', ['subentry_summary' => 'Love this!']);

        $aOwner = $this->email($aEvent, self::OWNER);
        $this->assertStringContainsString('</b> commented on your post <b class="bx-ntfs-content-entry">Game jam kickoff</b>', $aOwner['content']);
        $this->assertStringContainsString('>Love this!</div>', $aOwner['content']);
        $this->assertSame('Maya commented on “Game jam kickoff”', $aOwner['subject']);
        $this->assertSame('Reply', $this->button($aOwner['content']));
        $this->assertStringNotContainsString('The notification as the site says it', $aOwner['content']);

        $aFollower = $this->email($aEvent, self::FOLLOWER);
        $this->assertStringContainsString('</b> commented on <b class="bx-ntfs-content-entry">Game jam kickoff</b>', $aFollower['content']);
        $this->assertStringNotContainsString('your', $aFollower['content']);
    }

    public function testCommentToEarlierCommentersNeverSaysYour(): void
    {
        // the 'comment' unit notifies the members who commented before; object_owner_id is the one notified
        $aEmail = $this->email($this->event('comment', 'added', ['subentry_summary' => 'Me too.']), self::OWNER);

        $this->assertStringContainsString('</b> commented on <b class="bx-ntfs-content-entry">Game jam kickoff</b>', $aEmail['content']);
        $this->assertStringNotContainsString('your', $aEmail['content']);
    }

    public function testReplyQuotesTheCommentAndShowsTheReply(): void
    {
        $aEvent = $this->event('bx_posts', 'replyPost', [
            'entry_sample' => 'comment',
            'entry_summary' => 'Could we keep the sign-up open?',
            'subentry_summary' => 'Yes, until Thursday.',
        ]);

        $aEmail = $this->email($aEvent);
        $this->assertStringContainsString('</b> replied to your comment', $aEmail['content']);
        $this->assertMatchesRegularExpression('#class="bx-email-muted"[^>]*border-left[^>]*>Could we keep the sign-up open\?</div>#', $aEmail['content']);
        $this->assertStringContainsString('<div style="margin: 12px 0 0 0; text-align: left;">Yes, until Thursday.</div>', $aEmail['content']);
        $this->assertSame('Maya replied to your comment', $aEmail['subject']);

        $this->assertStringContainsString('</b> replied to a comment', $this->email($aEvent, self::FOLLOWER)['content']);
    }

    public function testReactionShowsItsEmojiAndQuotesThePost(): void
    {
        $aEmail = $this->email($this->event('bx_posts_reactions', 'doVote', ['subentry_emoji' => '❤️']));

        $this->assertStringContainsString('</b> reacted ❤️ to your post <b class="bx-ntfs-content-entry">Game jam kickoff</b>', $aEmail['content']);
        $this->assertMatchesRegularExpression('#border-left[^>]*>We kick off on Friday at 18:00.</div>#', $aEmail['content']);
        $this->assertStringNotContainsString('<div style="margin: 20px 0 0 0; text-align: left;">', $aEmail['content'], 'The post is a quote, not new text.');
        $this->assertSame('Maya reacted to your post', $aEmail['subject']);
        $this->assertSame('View post', $this->button($aEmail['content']));

        $aNoEmoji = $this->email($this->event('bx_posts_reactions', 'doVote'));
        $this->assertStringContainsString('</b> reacted to your post', $aNoEmoji['content']);
    }

    public function testLikesAreLikedButOtherVotesKeepTheirWords(): void
    {
        if (!(BxDolVote::getObjectInstance('sys_cmts', 0, false) instanceof BxDolVoteLikes))
            $this->markTestSkipped('Comment likes are not set up.');

        $aEmail = $this->email($this->event('sys_cmts', 'doVote', ['entry_sample' => 'comment', 'entry_caption' => 'Could we keep…']));
        $this->assertStringContainsString('</b> liked your comment <b class="bx-ntfs-content-entry">Could we keep…</b>', $aEmail['content']);

        // a vote that is not a like (stars, a poll answer) keeps the notification's words
        $aOther = $this->email($this->event('bx_test_no_vote_object_stars', 'doVote'));
        $this->assertStringContainsString('The notification as the site says it', $aOther['content']);
    }

    public function testNewPostShowsItsText(): void
    {
        $aEmail = $this->email($this->event('bx_posts', 'added'), self::FOLLOWER);

        $this->assertStringContainsString('</b> posted <b class="bx-ntfs-content-entry">Game jam kickoff</b>', $aEmail['content']);
        $this->assertStringContainsString('<div style="margin: 20px 0 0 0; text-align: left;">We kick off on Friday at 18:00.</div>', $aEmail['content']);
        $this->assertSame('New post from Maya: Game jam kickoff', $aEmail['subject']);
        $this->assertSame('View post', $this->button($aEmail['content']));
    }

    public function testModuleOwnSentenceKeepsAContentKindAway(): void
    {
        // a profile's "joined" is the module's own sentence, not "posted"
        $aEmail = $this->email($this->event('bx_persons', 'added', ['lang_key' => 'Maya joined']), self::FOLLOWER);

        $this->assertStringContainsString('The notification as the site says it', $aEmail['content']);
    }

    public function testModuleOwnEmailSentenceWins(): void
    {
        $aEvent = $this->event('bx_posts', 'commentPost', [
            'lang_key' => ['site' => '_a', 'email' => '_b', 'push' => '_c'],
            'settings' => ['email' => ['button' => 'Open it']],
        ]);
        $aEvent['content_parsed'] = ['site' => 'Site words', 'email' => 'Email words', 'push' => 'Push words'];

        $aEmail = $this->email($aEvent);
        $this->assertStringContainsString('Email words', $aEmail['content']);
        $this->assertSame('Open it', $this->button($aEmail['content']));
    }

    public function testGroupedNotificationKeepsItsSentence(): void
    {
        $aEvent = $this->event('bx_posts', 'commentPost');
        $aEvent['grouped_by_mac'] = '11,12';
        $aEvent['content_parsed'] = 'Maya and Tom commented';

        $this->assertStringContainsString('Maya and Tom commented', $this->email($aEvent)['content']);
    }

    public function testFriendRequestKeepsItsSentenceAndGetsItsButton(): void
    {
        $aEvent = $this->event('sys_profiles_friends', 'connection_added', ['request' => 1, 'lang_key' => 'Maya sent you a friend request']);
        $aEvent['content_parsed'] = '<b class="bx-ntfs-content-profile">Maya</b> sent you a friend request';

        $aEmail = $this->email($aEvent);
        $this->assertStringContainsString('Maya</b> sent you a friend request', $aEmail['content']);
        $this->assertSame('Maya sent you a friend request', $aEmail['subject']);
        $this->assertSame('See request', $this->button($aEmail['content']));

        $aEvent['content']['request'] = 0;
        $this->assertSame('View profile', $this->button($this->email($aEvent)['content']));
    }

    public function testGroupJoinRequestNamesTheMember(): void
    {
        $aEmail = $this->email($this->event('bx_groups', 'join_request', [
            'entry_sample' => 'group', 'entry_caption' => 'Indie Makers', 'subentry_sample' => 'Maya', 'lang_key' => 'Group …',
        ]));

        $this->assertStringContainsString('<b class="bx-ntfs-content-profile">Maya</b> asked to join <b class="bx-ntfs-content-entry">Indie Makers</b>', $aEmail['content']);
        $this->assertSame('Maya asked to join Indie Makers', $aEmail['subject']);
        $this->assertSame('Review request', $this->button($aEmail['content']));
    }

    public function testMentionShowsTheText(): void
    {
        $aEmail = $this->email($this->event('meta_mention', 'added', [
            'subentry_sample' => 'comment', 'subentry_summary' => '@Puh can you run the demo?', 'lang_key' => 'Maya mentioned you',
        ]));
        $this->assertStringContainsString('</b> mentioned you in a comment', $aEmail['content']);
        $this->assertStringContainsString('>@Puh can you run the demo?</div>', $aEmail['content']);
        $this->assertSame('Maya mentioned you', $aEmail['subject']);

        $aBare = $this->email($this->event('meta_mention', 'added', ['subentry_sample' => '', 'lang_key' => 'x']));
        $this->assertMatchesRegularExpression('#</b> mentioned you\s#', $aBare['content']);
    }

    public function testEventReminder(): void
    {
        $aEmail = $this->email($this->event('bx_events', 'reminder', [
            'reminder' => 1, 'entry_sample' => 'event', 'entry_caption' => 'Demo night', 'entry_summary' => '2026-12-06 18:00 · Hall', 'lang_key' => 'x',
        ]));

        $this->assertStringContainsString('<b class="bx-ntfs-content-entry">Demo night</b> starts in an hour', $aEmail['content']);
        $this->assertMatchesRegularExpression('#border-left[^>]*>2026-12-06 18:00 · Hall</div>#', $aEmail['content']);
        $this->assertSame('Starts in an hour: Demo night', $aEmail['subject']);
        $this->assertSame('View event', $this->button($aEmail['content']));
    }

    public function testSubjectIsPlainText(): void
    {
        $aEmail = $this->email($this->event('bx_posts', 'commentPost', ['entry_caption' => 'Tom &amp; Jerry&#039;s &quot;cut&quot;']));

        $this->assertSame('Maya commented on “Tom & Jerry\'s "cut"”', $aEmail['subject']);
    }
}
