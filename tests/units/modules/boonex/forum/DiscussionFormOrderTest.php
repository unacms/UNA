<?php

use PHPUnit\Framework\TestCase;

class DiscussionFormOrderTest extends TestCase
{
    public function testNewDiscussionStartsWithHeaderImageAndTopic(): void
    {
        $sSql = file_get_contents(BX_DIRECTORY_PATH_MODULES . 'boonex/forum/install/sql/install.sql');
        preg_match_all("/\('bx_forum_entry_add', '([^']+)', [0-9]+, [01], ([0-9]+)\)/", $sSql, $aMatches);
        $aFields = array_combine($aMatches[1], array_map('intval', $aMatches[2]));
        $this->assertCount(count($aFields), array_unique($aFields));
        asort($aFields);
        $this->assertSame(['covers', 'title', 'cat', 'text'], array_slice(array_keys($aFields), 0, 4));
    }
}
