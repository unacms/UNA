<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ReviewsVoteUninstallTest extends BxDolIntegrationTestCase
{
    public function testUninstallClearsEveryRegisteredVoteBeforeReinstall(): void
    {
        $dir = BX_DIRECTORY_PATH_MODULES . 'boonex/reviews/install/sql/';
        $install = file_get_contents($dir . 'install.sql');
        $uninstall = file_get_contents($dir . 'uninstall.sql');
        $this->assertSame(1, preg_match('/INSERT INTO `sys_objects_vote`[^;]+;/i', $install, $insert));
        $this->assertSame(1, preg_match('/DELETE FROM `sys_objects_vote`[^;]+;/i', $uninstall, $delete));

        // Exercise both shipped statements against a connection-local copy only.
        $db = BxDolDb::getLink();
        $db->exec('CREATE TEMPORARY TABLE test_reviews_votes LIKE sys_objects_vote');
        try {
            $insertVotes = str_replace('`sys_objects_vote`', 'test_reviews_votes', $insert[0]);
            $deleteVotes = str_replace('`sys_objects_vote`', 'test_reviews_votes', $delete[0]);
            $db->exec($insertVotes);
            $db->exec("UPDATE test_reviews_votes SET Name = 'test_other', Module = 'test_other' WHERE Name = 'bx_reviews_stars'");
            $db->exec($deleteVotes);
            $db->exec($insertVotes);
            $db->exec($deleteVotes);
            $this->assertSame(['test_other'], $db->query('SELECT Name FROM test_reviews_votes')->fetchAll(PDO::FETCH_COLUMN));

            $db->exec($insertVotes);
            $this->assertSame(1, (int)$db->query("SELECT COUNT(*) FROM test_reviews_votes WHERE Name = 'bx_reviews_stars'")->fetchColumn());
        } finally {
            $db->exec('DROP TEMPORARY TABLE test_reviews_votes');
        }
    }
}
