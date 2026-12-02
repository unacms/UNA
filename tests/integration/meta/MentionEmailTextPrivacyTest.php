<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * A mention notification's email shows the text the member was mentioned in, only when
 * the member can read it: a mention in a post the member can't open gives no text.
 *
 * The test makes its own posts and deletes them, so it runs on any site with Posts installed.
 */
#[Group('integration')]
class MentionEmailTextPrivacyTest extends BxDolIntegrationTestCase
{
    protected $_aIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts'))
            $this->markTestSkipped('Posts are not installed.');
    }

    protected function tearDown(): void
    {
        $oDb = BxDolDb::getInstance();
        foreach ($this->_aIds as $iId)
            $oDb->query("DELETE FROM `bx_posts_posts` WHERE `id` = :id", ['id' => $iId]);
        $oDb->cleanMemoryAll();
        $GLOBALS['glMemCache'] = [];

        parent::tearDown();
    }

    protected function profileId(string $sKind): int
    {
        return (int)BxDolProfile::getInstanceAccountProfile($this->bxAccount($sKind)->id())->id();
    }

    protected function addPost(string $sAllowViewTo): int
    {
        $iNow = time();
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `bx_posts_posts` SET " . $oDb->arrayToSQL([
            'author' => $this->profileId('admin'),
            'added' => $iNow,
            'changed' => $iNow,
            'published' => $iNow,
            'thumb' => 0,
            'thumb_data' => '',
            'title' => 'MentionEmailTextPrivacyTest post',
            'cat' => 0,
            'multicat' => '',
            'abstract' => '',
            'text' => '<p>MentionEmailTextPrivacyTest secret text.</p>',
            'labels' => '',
            'location' => '',
            'allow_view_to' => $sAllowViewTo,
            'status' => 'active',
            'status_admin' => 'active',
        ]));
        $iId = (int)$oDb->lastId();
        $this->_aIds[] = $iId;
        $oDb->cleanMemoryAll();

        return $iId;
    }

    protected function mention(int $iPostId): array
    {
        return BxDolService::call('system', 'get_notifications_post_mention', [[
            'object_owner_id' => $this->profileId('user'),
            'content' => ['module' => 'bx_posts', 'content_id' => $iPostId],
        ]], 'TemplServiceMetatags');
    }

    public function testMentionInAPostTheMemberCanReadShowsItsText(): void
    {
        $aData = $this->mention($this->addPost(BX_DOL_PG_ALL));

        $this->assertStringContainsString('MentionEmailTextPrivacyTest secret text.', $aData['subentry_summary']);
    }

    public function testMentionInAPrivatePostShowsNoText(): void
    {
        $aData = $this->mention($this->addPost(BX_DOL_PG_MEONLY));

        $this->assertSame('', $aData['subentry_summary']);
    }
}
