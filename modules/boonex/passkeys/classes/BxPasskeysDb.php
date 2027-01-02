<?php defined('BX_DOL') or die('hack attempt');

class BxPasskeysDb extends BxBaseModGeneralDb
{
    public function byAccount(int $iAccount): array
    {
        return $this->getRow('SELECT * FROM `bx_passkeys_credentials` WHERE `account_id` = :id', ['id' => $iAccount]) ?: [];
    }

    public function byCredential(string $sId): array
    {
        return $this->getRow('SELECT * FROM `bx_passkeys_credentials` WHERE `credential_hash` = :hash',
            ['hash' => hash('sha256', $sId)]) ?: [];
    }

    public function enroll(int $iAccount, int $iChanged, string $sId, string $sRecord): bool
    {
        // A new credential must never replace another account's key, or an existing enrollment.
        return 1 === (int)$this->query('INSERT IGNORE INTO `bx_passkeys_credentials`
            (`account_id`, `credential_hash`, `record`, `password_changed`) VALUES (:id, :hash, :record, :changed)', [
            'id' => $iAccount, 'hash' => hash('sha256', $sId), 'record' => $sRecord, 'changed' => $iChanged
        ]);
    }

    public function replaceInvalidated(int $iAccount, int $iPrevious, int $iChanged, string $sId, string $sRecord): bool
    {
        // Compare the old password generation too. Another tab may already have registered a new credential.
        return $iPrevious !== $iChanged && 1 === (int)$this->query('UPDATE IGNORE `bx_passkeys_credentials` SET
            `credential_hash` = :hash, `record` = :record, `password_changed` = :changed, `revision` = `revision` + 1
            WHERE `account_id` = :id AND `password_changed` = :previous', [
            'hash' => hash('sha256', $sId), 'record' => $sRecord, 'changed' => $iChanged,
            'id' => $iAccount, 'previous' => $iPrevious
        ]);
    }

    public function advance(array $aStored, string $sRecord): bool
    {
        // Refuse a stale verification following concurrent login or revocation, even on zero-counter devices.
        return 1 === (int)$this->query('UPDATE `bx_passkeys_credentials` SET `record` = :record, `revision` = `revision` + 1
            WHERE `account_id` = :id AND `credential_hash` = :hash AND `revision` = :rev', [
            'record' => $sRecord, 'id' => $aStored['account_id'], 'hash' => $aStored['credential_hash'], 'rev' => $aStored['revision']
        ]);
    }

    public function revoke(int $iAccount): bool
    {
        return 1 === (int)$this->query('DELETE FROM `bx_passkeys_credentials` WHERE `account_id` = :id', ['id' => $iAccount]);
    }
}
