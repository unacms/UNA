<?php defined('BX_DOL') or die('hack attempt');

class BxAppointmentsDb extends BxDolModuleDb
{
    public function offers(int $viewer, array $cursor, bool $back, int $limit, array $excluded = []): array
    {
        $params = ['viewer' => $viewer];
        $seek = '';
        if ($cursor) {
            $op = $back ? '<' : '>';
            $seek = " AND (starts $op :start OR (starts=:same AND id $op :id))";
            $params += ['start' => $cursor['starts'], 'same' => $cursor['starts'], 'id' => $cursor['id']];
        }
        if ($excluded) {
            $seek .= ' AND provider NOT IN (' . implode(',', array_map('intval', $excluded)) . ')';
        }
        $order = $back ? 'starts DESC, id DESC' : 'starts, id';
        return $this->getAll("SELECT * FROM bx_appointments_slots WHERE provider<>:viewer
            AND status='open' AND starts>UNIX_TIMESTAMP() $seek ORDER BY $order LIMIT $limit", $params);
    }

    public function slots(int $viewer, string $view, int $offset, int $limit): array
    {
        $active = "(status='booked' AND ends>UNIX_TIMESTAMP()) OR (status='open' AND starts>UNIX_TIMESTAMP())";
        $where = $view === 'history' ? "NOT ($active)" : "($active)";
        $params = ['viewer' => $viewer, 'client' => $viewer];
        $order = $view === 'history' ? 'starts DESC, id DESC' : 'starts, id';
        return $this->getAll("SELECT * FROM bx_appointments_slots WHERE (provider=:viewer OR client=:client) AND $where ORDER BY $order LIMIT $offset, $limit", $params);
    }

    public function availability(int $id): array
    {
        return $this->getRow("SELECT id,provider,starts,ends FROM bx_appointments_slots
            WHERE id=:id AND starts>UNIX_TIMESTAMP() AND status='open'", ['id' => $id]) ?: [];
    }

    // A published slot already occupies the provider's schedule. Only the new
    // participant needs a schedule lock. The conditional write decides competing claims.
    private function reserve(int $profile, int $start, int $end, Closure $write): string
    {
        $key = ['profile' => $profile];
        if ((int)$this->getOne("SELECT GET_LOCK(CONCAT('appointments.', LEFT(SHA2(DATABASE(),256),32), '.', :profile), 3)", $key) !== 1) {
            return '_bx_appointments_unavailable';
        }
        try {
            foreach (['provider', 'client'] as $role) {
                if ($this->getOne("SELECT 1 FROM bx_appointments_slots WHERE $role=:profile
                    AND (status='booked' OR (status='open' AND starts>UNIX_TIMESTAMP())) AND starts<:end AND ends>:start LIMIT 1", compact('profile', 'start', 'end'))) {
                    return '_bx_appointments_conflict';
                }
            }
            return $write() ? '' : '_bx_appointments_unavailable';
        } finally {
            $this->getOne("SELECT RELEASE_LOCK(CONCAT('appointments.', LEFT(SHA2(DATABASE(),256),32), '.', :profile))", $key);
        }
    }

    public function publish(array $slot): string
    {
        return $this->reserve($slot['provider'], $slot['starts'], $slot['ends'], fn() =>
            $this->query("INSERT INTO bx_appointments_slots (provider,service,starts,ends,zone,fee,currency)
                SELECT :provider,:service,:starts,:ends,:zone,:fee,:currency FROM DUAL WHERE :future>UNIX_TIMESTAMP()",
                $slot + ['future' => $slot['starts']]));
    }

    public function book(array $slot, int $client): string
    {
        return $this->reserve($client, $slot['starts'], $slot['ends'], fn() =>
            $this->query("UPDATE bx_appointments_slots SET client=:client, status='booked'
                WHERE id=:id AND provider=:provider AND status='open' AND starts>UNIX_TIMESTAMP()",
                ['client' => $client, 'id' => $slot['id'], 'provider' => $slot['provider']]));
    }

    public function cancel(int $id, int $viewer, bool $remove): bool
    {
        // A stale Remove button cannot cancel a booking made in the meantime.
        $where = $remove ? "status='open' AND provider=:viewer" :
            "status='booked' AND (provider=:viewer OR client=:client)";
        $params = compact('id', 'viewer');
        if (!$remove) {
            $params['client'] = $viewer;
        }
        return (bool)$this->query("UPDATE bx_appointments_slots SET status='cancelled'
            WHERE id=:id AND starts>UNIX_TIMESTAMP() AND $where", $params);
    }

    public function removeProfile(int $profile): void
    {
        if ($profile <= 0) {
            return;
        }
        $this->query("DELETE FROM bx_appointments_slots WHERE provider=:provider OR client=:client",
            ['provider' => $profile, 'client' => $profile]);
    }
}
