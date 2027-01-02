<?php defined('BX_DOL') or die('hack attempt');

class BxReferralsDb extends BxDolModuleDb
{
    public function send(int $group, int $sender, int $recipient, string $title, string $details, string $request): bool
    {
        return (bool)$this->query("INSERT IGNORE INTO bx_referrals_entries
            (group_id, sender, recipient, title, details, created, updated, request_id)
            VALUES (:group, :sender, :recipient, :title, :details, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), :request)",
            compact('group', 'sender', 'recipient', 'title', 'details', 'request'));
    }

    public function entries(int $group, int $viewer, bool $sent, int $offset, int $limit): array
    {
        $field = $sent ? 'sender' : 'recipient';
        return $this->getAll("SELECT id, sender, recipient, title, details, status, updated FROM bx_referrals_entries
            WHERE group_id=:group AND $field=:viewer ORDER BY id DESC LIMIT $offset, $limit", compact('group', 'viewer'));
    }

    public function participants(int $group, int $id, int $viewer): array
    {
        return $this->getRow("SELECT sender, recipient, status FROM bx_referrals_entries
            WHERE group_id=:group AND id=:id AND (sender=:sender OR recipient=:recipient)",
            compact('group', 'id') + ['sender' => $viewer, 'recipient' => $viewer]) ?: [];
    }

    public function transition(int $group, int $id, int $viewer, string $action): bool
    {
        [$field, $current, $next] = match ($action) {
            'cancel' => ['sender', 'sent', 'withdrawn'],
            'accept' => ['recipient', 'sent', 'accepted'],
            'decline' => ['recipient', 'sent', 'declined'],
            'win' => ['recipient', 'accepted', 'won'],
            'lose' => ['recipient', 'accepted', 'lost'],
            default => [null, null, null],
        };
        if (!$field) {
            return false;
        }
        // Withdraw the private text in the same write as the change of status.
        $redact = $action === 'cancel' ? ", title='', details=''" : '';
        return (bool)$this->query("UPDATE bx_referrals_entries SET status=:next, updated=UNIX_TIMESTAMP() $redact
            WHERE id=:id AND group_id=:group AND $field=:viewer AND status=:current",
            compact('next', 'id', 'group', 'viewer', 'current'));
    }

    public function totals(int $group): array
    {
        return $this->getAll("SELECT status, COUNT(*) AS total FROM bx_referrals_entries
            WHERE group_id=:group GROUP BY status ORDER BY status", ['group' => $group]);
    }

    public function removeProfile(int $profile): void
    {
        $this->query("DELETE FROM bx_referrals_entries WHERE group_id=:group OR sender=:sender OR recipient=:recipient",
            ['group' => $profile, 'sender' => $profile, 'recipient' => $profile]);
    }

    public function removeMembership(int $first, int $second): void
    {
        // A mutual connection can emit the alert in either direction.
        $this->query("DELETE FROM bx_referrals_entries
            WHERE (group_id=:first AND (sender=:peer OR recipient=:target))
               OR (group_id=:second AND (sender=:member OR recipient=:source))",
            ['first' => $first, 'peer' => $second, 'target' => $second,
                'second' => $second, 'member' => $first, 'source' => $first]);
    }
}
