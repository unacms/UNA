<?php

/**
 * Profile stats (`BxBaseMenuProfileStats`) appends `owner=1` only to links that carry a `profile_id` query parameter
 * (author/profile pages that distinguish the member's own view from viewing another profile), and places it before any
 * `#fragment`.
 */
class BxBaseMenuProfileStatsTest extends BxDolTestCase
{
    public function testHasProfileIdParamMatchesProfileIdQueryLinks(): void
    {
        $this->assertTrue(BxBaseMenuProfileStats::hasProfileIdParam('page.php?i=posts-author&profile_id={member_id}'));
        $this->assertTrue(BxBaseMenuProfileStats::hasProfileIdParam('page.php?i=persons-profile-relations&profile_id={member_id}#relations'));
        $this->assertTrue(BxBaseMenuProfileStats::hasProfileIdParam('page/posts-author?profile_id=4'));
        $this->assertTrue(BxBaseMenuProfileStats::hasProfileIdParam('https://example.com/page.php?i=joined-groups&profile_id=42'));
    }

    public function testHasProfileIdParamRejectsLinksWithoutProfileId(): void
    {
        $this->assertFalse(BxBaseMenuProfileStats::hasProfileIdParam('page.php?i=network'));
        $this->assertFalse(BxBaseMenuProfileStats::hasProfileIdParam('page.php?i=persons-manage'));
        $this->assertFalse(BxBaseMenuProfileStats::hasProfileIdParam('page.php?i=timeline-manage'));
        $this->assertFalse(BxBaseMenuProfileStats::hasProfileIdParam('{member_url}'));
        $this->assertFalse(BxBaseMenuProfileStats::hasProfileIdParam('modules/?r=convos/folder/1'));
        $this->assertFalse(BxBaseMenuProfileStats::hasProfileIdParam('javascript:void(0);'));
        $this->assertFalse(BxBaseMenuProfileStats::hasProfileIdParam(''));
    }

    public function testHasProfileIdParamRejectsNonMatchingAndMalformedParams(): void
    {
        $this->assertFalse(BxBaseMenuProfileStats::hasProfileIdParam('page.php?i=custom&my_profile_id=4'));
        $this->assertFalse(BxBaseMenuProfileStats::hasProfileIdParam('page.php?i=network#profile_id=4'));
        $this->assertFalse(BxBaseMenuProfileStats::hasProfileIdParam('page.php?i=posts-author&profile_id='));
        $this->assertFalse(BxBaseMenuProfileStats::hasProfileIdParam('page.php?i=posts-author&profile_id[]=4'));
        $this->assertFalse(BxBaseMenuProfileStats::hasProfileIdParam(null));
    }

    public function testAppendOwnerParamPlacesOwnerBeforeFragment(): void
    {
        $this->assertSame(
            'page.php?i=persons-profile-relations&profile_id=4&owner=1#relations',
            BxBaseMenuProfileStats::appendOwnerParam('page.php?i=persons-profile-relations&profile_id=4#relations')
        );
        $this->assertSame(
            'posts-author/alice?owner=1',
            BxBaseMenuProfileStats::appendOwnerParam('posts-author/alice')
        );
        $this->assertSame(
            'persons-profile-subscriptions/alice?owner=1#subscribers',
            BxBaseMenuProfileStats::appendOwnerParam('persons-profile-subscriptions/alice#subscribers')
        );
        $this->assertSame(
            'page.php?i=posts-author&profile_id=4&owner=1',
            BxBaseMenuProfileStats::appendOwnerParam('page.php?i=posts-author&profile_id=4')
        );
    }
}
