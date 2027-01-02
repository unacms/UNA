<?php defined('BX_DOL') or die('hack attempt');

class BxTravelerDb extends BxDolModuleDb
{
    public function trip(int $id, int $profile): array
    {
        return $this->getRow("SELECT t.*, c.joined, c.note
            FROM bx_traveler_trips t LEFT JOIN bx_traveler_companions c ON c.trip_id=t.id AND c.profile_id=:profile
            WHERE t.id=:id AND (t.published=1 OR t.organizer=:owner OR c.profile_id IS NOT NULL)",
            ['profile' => $profile, 'owner' => $profile, 'id' => $id]) ?: [];
    }

    public function listing(string $view, int $profile, int $offset, int $limit): array
    {
        $fields = 't.id, t.organizer, t.title, t.published';
        $sql = "SELECT $fields FROM bx_traveler_trips t WHERE t.published=1";
        $params = [];
        if ($profile && in_array($view, ['personal', 'invites'], true)) {
            $sql = "SELECT $fields FROM bx_traveler_companions c JOIN bx_traveler_trips t ON t.id=c.trip_id
                WHERE c.profile_id=:profile AND c.joined=:joined";
            $params = ['profile' => $profile, 'joined' => (int)($view === 'personal')];
            if ($view === 'personal') {
                $sql .= " UNION ALL SELECT $fields FROM bx_traveler_trips t WHERE t.organizer=:owner";
                $params['owner'] = $profile;
            }
        }
        return $this->getAll("$sql ORDER BY id DESC LIMIT $offset, $limit", $params);
    }

    public function companions(int $trip, bool $organizer, int $offset, int $limit): array
    {
        $filter = $organizer ? '' : 'AND joined=1';
        return $this->getAll("SELECT profile_id, joined, note FROM bx_traveler_companions
            WHERE trip_id=:trip $filter ORDER BY profile_id LIMIT $offset, $limit", ['trip' => $trip]);
    }

    public function saveTrip(array $values, int $owner, int $id, int $revision): int
    {
        $values['organizer'] = $owner;
        if (!$id) {
            $created = $this->query("INSERT INTO bx_traveler_trips (organizer, title, route, story, published)
                VALUES (:organizer, :title, :route, :story, :published)", $values);
            return $created ? (int)$this->lastId() : 0;
        }

        $changed = $this->query("UPDATE bx_traveler_trips SET title=:title, route=:route, story=:story,
            published=:published, revision=revision+1 WHERE id=:id AND organizer=:organizer AND revision=:revision",
            $values + ['id' => $id, 'revision' => $revision]);
        return $changed ? $id : 0;
    }

    public function invite(int $id, int $owner, int $other): bool
    {
        return (bool)$this->query("INSERT IGNORE INTO bx_traveler_companions (trip_id, profile_id, note)
            SELECT id, :other, '' FROM bx_traveler_trips WHERE id=:id AND organizer=:owner", compact('id', 'owner', 'other'));
    }

    public function joinTrip(int $id, int $profile, int $revision): bool
    {
        return (bool)$this->query("UPDATE bx_traveler_companions c JOIN bx_traveler_trips t ON t.id=c.trip_id
            SET c.joined=1 WHERE c.trip_id=:id AND c.profile_id=:profile AND c.joined=0 AND t.revision=:revision",
            compact('id', 'profile', 'revision'));
    }

    public function saveNote(int $id, int $profile, string $note): bool
    {
        return (bool)$this->query("UPDATE bx_traveler_companions SET note=:note
            WHERE trip_id=:id AND profile_id=:profile AND joined=1", compact('note', 'id', 'profile'));
    }

    public function removeCompanion(int $id, int $viewer, int $other): bool
    {
        return (bool)$this->query("DELETE c FROM bx_traveler_companions c JOIN bx_traveler_trips t ON t.id=c.trip_id
            WHERE c.trip_id=:id AND c.profile_id=:other AND (c.profile_id=:viewer OR t.organizer=:owner)",
            compact('id', 'viewer', 'other') + ['owner' => $viewer]);
    }

    public function deleteTrip(int $id, int $owner, int $revision): bool
    {
        return (bool)$this->query("DELETE t, c FROM bx_traveler_trips t LEFT JOIN bx_traveler_companions c ON c.trip_id=t.id
            WHERE t.id=:id AND t.organizer=:owner AND t.revision=:revision", compact('id', 'owner', 'revision'));
    }

    public function endFriendship(int $first, int $second): void
    {
        // A future friendship must not revive an old invitation or private note.
        $this->query("DELETE c FROM bx_traveler_companions c JOIN bx_traveler_trips t ON t.id=c.trip_id
            WHERE (c.profile_id=:first AND t.organizer=:second) OR (c.profile_id=:other AND t.organizer=:owner)",
            compact('first', 'second') + ['other' => $second, 'owner' => $first]);
    }

    public function alreadyInvited(int $id, array $profiles): array
    {
        if (!$profiles) {
            return [];
        }
        return $this->getColumn("SELECT profile_id FROM bx_traveler_companions WHERE trip_id=:id
            AND profile_id IN (" . $this->implode_escape($profiles) . ")", ['id' => $id]);
    }

    public function removeProfile(int $profile): void
    {
        $this->query("DELETE t, c FROM bx_traveler_trips t LEFT JOIN bx_traveler_companions c ON c.trip_id=t.id
            WHERE t.organizer=:profile", ['profile' => $profile]);
        $this->query("DELETE FROM bx_traveler_companions WHERE profile_id=:profile", ['profile' => $profile]);
    }
}
