<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class VoterOrderTest extends BxDolIntegrationTestCase
{
    public function testNewestFirstAcrossVotesAndReactionTabs(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts')) {
            $this->markTestSkipped('Posts is not installed.');
        }

        $db = BxDolDb::getInstance();
        $authors = array_map('intval', $db->getColumn("SELECT `id` FROM `sys_profiles` WHERE `status` = 'active' ORDER BY `id` LIMIT 3"));
        $this->assertCount(3, $authors);
        [$first, $second, $third] = $authors;
        $object = random_int(1000000000, 2000000000);
        $votes = BxDolVote::getObjectInstance('bx_posts', $object)->getQueryObject();
        $reactions = BxDolVote::getObjectInstance('bx_posts_reactions', $object)->getQueryObject();

        foreach (['bx_posts_votes_track', 'bx_posts_reactions_track'] as $table)
            $this->assertEmpty($db->getOne("SELECT 1 FROM `{$table}` WHERE `object_id` = :id LIMIT 1", ['id' => $object]));

        try {
            foreach ([[$first, 200, 'like'], [$second, 100, 'love'], [$third, 200, 'like']] as [$author, $date, $reaction]) {
                $params = ['object' => $object, 'author' => $author, 'date' => $date];
                $db->query("INSERT INTO `bx_posts_votes_track` (`object_id`, `author_id`, `date`) VALUES (:object, :author, :date)", $params);
                $db->query("INSERT INTO `bx_posts_reactions_track` (`object_id`, `author_id`, `date`, `reaction`)
                    VALUES (:object, :author, :date, :reaction)", $params + ['reaction' => $reaction]);
            }

            $expected = [$third, $first, $second];
            $this->assertSame($expected, array_map('intval', $votes->getPerformedBy($object)));
            $this->assertSame([$first], array_map('intval', $votes->getPerformedBy($object, 1, 1)));

            $params = ['type' => 'by', 'object_id' => $object];
            $rows = $reactions->getPerformed($params);
            $this->assertSame($expected, array_map('intval', array_column($rows, 'author_id')));
            $this->assertSame(['like', 'like', 'love'], array_column($rows, 'reaction'));
            $this->assertSame([$third, $first], array_map('intval', $reactions->getPerformed($params + ['reaction' => 'like'])));
            $page = $reactions->getPerformed($params + ['start' => 1, 'per_page' => 1]);
            $this->assertSame([$first], array_map('intval', array_column($page, 'author_id')));
        } finally {
            $db->query("DELETE FROM `bx_posts_votes_track` WHERE `object_id` = :id", ['id' => $object]);
            $db->query("DELETE FROM `bx_posts_reactions_track` WHERE `object_id` = :id", ['id' => $object]);
        }
    }
}
