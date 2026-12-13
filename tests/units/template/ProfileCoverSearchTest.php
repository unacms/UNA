<?php

/**
 * A profile's Search ("Search in Org 3") on its cover goes after the profile's actions, as a section's Search after its
 * Add in the title row (cover.html): the actions fill the rest of the row and line up at its end (Artificer's
 * mod_profile/css/main.css), so a Search before them sat in the row's middle when the profile had few actions.
 */
class ProfileCoverSearchTest extends BxDolTestCase
{
    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testSearchFollowsTheActions(): void
    {
        $s = self::read('modules/base/profile/template/cover_actions_search.html');
        $this->assertStringContainsString('<div class="relative flex-1 min-w-0 self-stretch">__actions__</div>__search__</div>', $s);

        $s = self::read('modules/base/profile/classes/BxBaseModProfileTemplate.php');
        $this->assertStringContainsString("getSearchButton(\$aSearch, 'self-start ms-2')", $s, 'Its gap is on the side of the actions.');
    }
}
