<?php

/**
 * A new profile's "joined" post in the feed reads "<profile> joined", not "<profile> joined to <owner>". Timeline prints
 * "to <owner>" when the event's owner is not its author (item_timeline.html, item_outline.html), and the owner of the
 * profile's "added" event is the alert sender: the account's own (system) profile at sign-up, or the person who created
 * an organization or a group. At sign-up the profile's timeline post names the new profile as both, and Timeline takes
 * owner_id from the post; a profile someone created keeps its creator.
 */
class ProfileJoinedPostOwnerTest extends BxDolTestCase
{
    private const ROOT = __DIR__ . '/../../../../';

    private static function read(string $sPath): string
    {
        $s = file_get_contents(self::ROOT . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testJoinedPostIsOwnedByTheNewProfile(): void
    {
        $sModule = self::read('modules/base/profile/classes/BxBaseModProfileModule.php');
        $this->assertSame(1, preg_match('/public function serviceGetTimelinePost\(.*?\n    \}\n/s', $sModule, $m));

        $this->assertStringContainsString("\$mixedResult['object_owner_id'] = \$oAuthor->id();", $m[0]);
        $this->assertStringContainsString("\$mixedResult['owner_id'] = \$oAuthor->id();", $m[0]);
        $this->assertStringContainsString("\$oOwner->getModule() == 'system'", $m[0]);
        $this->assertStringContainsString("'_sys_txt_profile_joined_sample'", $m[0]);
    }

    public function testTimelineTakesTheOwnerFromThePost(): void
    {
        $this->assertStringContainsString(
            "if(isset(\$aResult['owner_id']))\n            \$aEvent['owner_id'] = \$aResult['owner_id'];",
            self::read('modules/boonex/timeline/classes/BxTimelineTemplate.php')
        );
        $this->assertStringContainsString('<bx_text:_bx_timeline_txt_to />', self::read('modules/boonex/timeline/template/item_timeline.html'));
    }
}
