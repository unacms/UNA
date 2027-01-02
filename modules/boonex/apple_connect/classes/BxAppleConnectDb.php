<?php defined('BX_DOL') or die('hack attempt');

class BxAppleConnectDb extends BxBaseModGeneralDb
{
    public function hasLink(int $iAccount): bool
    {
        return (bool)$this->getOne('SELECT 1 FROM bx_apple_connect_links WHERE account_id = :id', ['id' => $iAccount]);
    }

    public function findIdentity(string $sHash): array
    {
        return $this->getRow('SELECT account_id, password_changed FROM bx_apple_connect_links WHERE identity_hash = :hash',
            ['hash' => $sHash]) ?: [];
    }

    public function link(int $iAccount, string $sHash, int $iChanged): bool
    {
        return 1 === (int)$this->query('INSERT IGNORE INTO bx_apple_connect_links
            (account_id, identity_hash, password_changed) VALUES (:id, :hash, :changed)',
            ['id' => $iAccount, 'hash' => $sHash, 'changed' => $iChanged]);
    }

    public function unlinkAccount(int $iAccount): void
    {
        $this->query('DELETE FROM bx_apple_connect_links WHERE account_id = :id', ['id' => $iAccount]);
    }
}
