<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ScoreSwitchTest extends BxDolIntegrationTestCase
{
    private int $person = 0;

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons'))
            $this->markTestSkipped('Persons is not installed.');

        $this->bxLoginAsAdmin();
        $db = BxDolDb::getInstance();
        $db->query("INSERT INTO `bx_persons_data` SET `author` = 0, `added` = :now, `changed` = :now, `picture` = 0, `cover` = 0, `cover_data` = '', `fullname` = 'ScoreSwitchTest', `last_name` = '', `description` = '', `labels` = '', `location` = '', `settings` = ''", ['now' => time()]);
        $this->person = (int)$db->lastId();
        $this->assertGreaterThan(0, $this->person);
    }

    protected function tearDown(): void
    {
        if ($this->person) {
            $db = BxDolDb::getInstance();
            $db->query("DELETE FROM `bx_persons_scores_track` WHERE object_id = :id", ['id' => $this->person]);
            $db->query("DELETE FROM `bx_persons_scores` WHERE object_id = :id", ['id' => $this->person]);
            $db->query("DELETE FROM `bx_persons_data` WHERE id = :id", ['id' => $this->person]);
        }
        parent::tearDown();
    }

    private function score(bool $undo = true, int $timeout = 600): BxTemplScore
    {
        $systems = &BxDolScore::getSystems();
        $original = $systems['bx_persons'];
        try {
            $systems['bx_persons'] = array_replace($original, ['is_on' => 1, 'is_undo' => (int)$undo, 'post_timeout' => $timeout]);
            return new class('bx_persons', $this->person) extends BxTemplScore {
                public array $events = [];

                protected function _notifyVote($type, $undo, $id, $objectId, $owner, $author)
                {
                    $this->events[] = ($undo ? 'undo' : 'do') . ucfirst($type);
                }
            };
        } finally {
            $systems['bx_persons'] = $original;
        }
    }

    public function testSwitchAndCancelBothWays(): void
    {
        $score = $this->score();
        $query = $score->getQueryObject();
        $author = (int)bx_get_logged_profile_id();
        $this->assertGreaterThan(0, $author);

        foreach ([['up', 'up'], ['down', 'down'], ['down', ''], ['down', 'down'], ['up', 'up'], ['up', '']] as [$click, $selected]) {
            $start = microtime(true);
            $result = $score->vote(['type' => $click]);
            $this->assertGreaterThanOrEqual($start, $result['api']['ts']);
            $this->assertSame(0, $result['code']);
            $this->assertSame($selected, $result['vote_type']);
            $this->assertSame($selected !== '', $result['voted']);
            foreach (['up', 'down'] as $type) {
                $this->assertSame($selected === $type, $result['api'][$type]['is_voted']);
                $this->assertFalse($result['api'][$type]['is_disabled']);
                $this->assertSame((int)($selected === $type), (int)$result['api']['counter']['count_' . $type]);
                $voters = $query->getPerformedBy($this->person, ['type' => $type]);
                $this->assertSame($selected === $type ? [$author] : [], array_map('intval', array_column($voters, 'id')));
            }
            $total = (int)($selected === 'up') - (int)($selected === 'down');
            $this->assertSame($total, (int)$result['score']);
            $this->assertSame($total, (int)BxDolDb::getInstance()->getOne("SELECT score FROM bx_persons_data WHERE id = :id", ['id' => $this->person]));
            $this->assertSame($selected !== '', $this->score()->isPerformed($this->person, $author));
        }

        $this->assertSame(['doUp', 'undoUp', 'doDown', 'undoDown', 'doDown', 'undoDown', 'doUp', 'undoUp'], $score->events);
    }

    public function testPreviousWindowAndStaleChanges(): void
    {
        $score = $this->score();
        $query = $score->getQueryObject();
        $author = bx_get_logged_profile_id();
        $this->assertSame(0, $score->vote(['type' => 'up'])['code']);
        BxDolDb::getInstance()->query("UPDATE bx_persons_scores_track SET date = :date WHERE object_id = :id", ['date' => time() - 601, 'id' => $this->person]);
        $this->assertFalse($score->isPerformed($this->person, $author));
        $this->assertSame(0, (int)$score->vote(['type' => 'down'])['score']);
        $track = $query->getCurrentTrack($this->person, $author, '');
        $this->assertSame('down', $track['type']);
        $this->assertSame(2, (int)$score->vote(['type' => 'up'])['score']);
        $this->assertFalse($query->putVote($this->person, $author, '', ['previous' => $track, 'type' => 'down'], true));
        $this->assertSame(1, (int)$score->vote(['type' => 'up'])['score']);
        $this->assertFalse($score->isPerformed($this->person, $author));
        $this->assertCount(1, $query->getPerformedBy($this->person));
    }

    public function testOptOutAndNoRepeatWindow(): void
    {
        $score = $this->score(false);
        $this->assertSame(BX_DOL_OBJECT_ERR_CANNOT_PERFORM, $score->vote(['type' => 'other'])['code']);
        $this->assertTrue($score->vote(['type' => 'up'])['disabled']);
        foreach (['down', 'up'] as $type)
            $this->assertSame(BX_DOL_OBJECT_ERR_DUPLICATE, $score->vote(['type' => $type])['code']);
        $score = $this->score(true, 0);
        $this->assertSame(2, (int)$score->vote(['type' => 'up'])['score']);
        $this->assertCount(2, $score->getQueryObject()->getPerformedBy($this->person));
    }

    public function testGuestTrackIsBoundToGuestAndAddress(): void
    {
        $query = $this->score()->getQueryObject();
        $ip = '192.0.2.1';
        $other = '192.0.2.2';
        $query->putVote($this->person, bx_get_logged_profile_id(), $ip, ['type' => 'up']);
        $this->assertEmpty($query->getCurrentTrack($this->person, 0, $ip));
        $query->putVote($this->person, 0, $ip, ['type' => 'down']);
        $track = $query->getCurrentTrack($this->person, 0, $ip);
        $this->assertSame('down', $track['type']);
        $this->assertEmpty($query->getCurrentTrack($this->person, 0, $other));
        $this->assertFalse($query->putVote($this->person, 0, $other, ['previous' => $track, 'type' => 'up'], true));
        $this->assertSame(0, (int)$query->getVote($this->person)['score']);
    }
}
