<?php defined('BX_DOL') or die('hack attempt');

class BxCustomOAuthDb extends BxBaseModGeneralDb
{
    public function providers(int $iAccount): array
    {
        return $this->getColumn("SELECT `provider` FROM `bx_custom_oauth_links` WHERE `account_id` = :account", ['account' => $iAccount]);
    }

    public function findIdentity(string $sHash): array
    {
        return $this->getRow("SELECT `account_id`, `password_changed` FROM `bx_custom_oauth_links` WHERE `identity_hash` = :hash", ['hash' => $sHash]) ?: [];
    }

    public function link(int $iAccount, string $sProvider, string $sHash, int $iChanged): bool
    {
        // One account per identity and one identity per provider on the account.
        return 1 === (int)$this->query("INSERT IGNORE INTO `bx_custom_oauth_links`
            (`account_id`, `provider`, `identity_hash`, `password_changed`) VALUES (:account, :provider, :hash, :changed)",
            ['account' => $iAccount, 'provider' => $sProvider, 'hash' => $sHash, 'changed' => $iChanged]);
    }

    public function unlinkProvider(int $iAccount, string $sProvider): bool
    {
        return 1 === (int)$this->query("DELETE FROM `bx_custom_oauth_links` WHERE `account_id` = :account AND `provider` = :provider",
            ['account' => $iAccount, 'provider' => $sProvider]);
    }

    public function deleteLinks(int $iAccount): void
    {
        $this->query("DELETE FROM `bx_custom_oauth_links` WHERE `account_id` = :account", ['account' => $iAccount]);
    }
}
