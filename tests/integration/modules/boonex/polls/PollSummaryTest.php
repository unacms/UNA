<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class PollSummaryTest extends BxDolIntegrationTestCase
{
    public function testMissingOptionsDoNotBreakTheProfileAndPopulatedSummariesStillRender(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_polls'))
            $this->markTestSkipped('Polls is not installed.');

        $this->bxLoginAsUser();
        $viewer = (int)bx_get_logged_profile_id();
        $module = BxDolModule::getInstance('bx_polls');
        $template = $module->_oTemplate;
        $db = BxDolDb::getInstance();
        $db->query("INSERT INTO `bx_polls_entries` SET `author` = :owner, `text` = 'Review poll',
            `added` = UNIX_TIMESTAMP(), `changed` = UNIX_TIMESTAMP(), `allow_view_to` = '3',
            `status` = 'active', `status_admin` = 'active'", ['owner' => $viewer]);
        $poll = (int)$db->lastId();
        $this->assertGreaterThan(0, $poll);
        $vote = 0;
        try {
            $entry = $module->_oDb->getContentInfoById($poll);
            $this->assertSame('', $template->getUnitSummary($entry));
            $db->query("INSERT INTO `bx_polls_subentries` SET `entry_id` = :poll, `title` = 'First choice'", ['poll' => $poll]);
            $choice = (int)$db->lastId();
            $db->cleanMemoryAll();
            $this->assertStringContainsString('First choice', $template->getUnitSummary($entry));

            $db->query("INSERT INTO `bx_polls_votes_subentries_track` SET `object_id` = :choice, `author_id` = :viewer, `value` = 1, `date` = UNIX_TIMESTAMP()",
                ['choice' => $choice, 'viewer' => $viewer]);
            $vote = (int)$db->lastId();
            $db->cleanMemoryAll();
            $this->assertTrue($module->isPerformed($poll));
            $this->assertStringContainsString('First choice', $template->getUnitSummary($entry));
        } finally {
            if ($vote)
                $db->query('DELETE FROM `bx_polls_votes_subentries_track` WHERE `id` = :id', ['id' => $vote]);
            $db->query('DELETE FROM `bx_polls_subentries` WHERE `entry_id` = :poll', ['poll' => $poll]);
            $db->query('DELETE FROM `bx_polls_entries` WHERE `id` = :poll', ['poll' => $poll]);
            $db->cleanMemoryAll();
        }
    }
}
