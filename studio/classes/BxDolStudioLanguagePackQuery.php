<?php defined('BX_DOL') or die('hack attempt');

/** Private Polyglot drafts. Only the owning Studio account can load or change one. */
class BxDolStudioLanguagePackQuery extends BxDolDb
{
    public function __construct()
    {
        parent::__construct();
    }

    public function drafts(int $iAccount): array
    {
        return $this->getAllWithKey("SELECT * FROM `sys_std_language_packs` WHERE `account_id` = :owner ORDER BY `title`", 'id', ['owner' => $iAccount]);
    }

    public function create(int $iAccount, array $aPack): int
    {
        $iRows = $this->query("INSERT IGNORE INTO `sys_std_language_packs` (`account_id`, `code`, `title`, `flag`, `direction`)
            VALUES (:owner, :code, :title, :flag, :direction)", ['owner' => $iAccount] + $aPack);
        return $iRows ? (int)$this->lastId() : 0;
    }

    public function translations(int $iAccount, int $iPack, string $sModule, array $aKeys): array
    {
        if (!$aKeys) {
            return [];
        }

        $aParams = ['owner' => $iAccount, 'id' => $iPack, 'module' => $sModule];
        $aNames = [];
        foreach (array_values($aKeys) as $i => $sKey) {
            $aNames[] = ":key$i";
            $aParams["key$i"] = $sKey;
        }
        return $this->getPairs("SELECT s.`lang_key`, s.`translation` FROM `sys_std_language_pack_strings` s
            JOIN `sys_std_language_packs` p ON p.`id` = s.`pack_id`
            WHERE p.`account_id` = :owner AND p.`id` = :id AND s.`module` = :module AND OCTET_LENGTH(s.`translation`) > 0
            AND s.`lang_key` IN (" . implode(',', $aNames) . ")", 'lang_key', 'translation', $aParams);
    }

    public function changes(int $iAccount, int $iPack): array
    {
        $aEdits = [];
        $aRows = $this->getAll("SELECT s.`module`, s.`lang_key`, s.`translation` FROM `sys_std_language_pack_strings` s
            JOIN `sys_std_language_packs` p ON p.`id` = s.`pack_id`
            WHERE p.`account_id` = :owner AND p.`id` = :id AND OCTET_LENGTH(s.`translation`) > 0", ['owner' => $iAccount, 'id' => $iPack]);
        foreach ($aRows as $aRow) {
            $aEdits[$aRow['module']][$aRow['lang_key']] = $aRow['translation'];
        }
        return $aEdits;
    }

    /** Store the changed rows together. A blank value restores the packaged English text. */
    public function save(int $iAccount, int $iPack, string $sModule, array $aChanges): bool
    {
        if (!$aChanges) {
            return true;
        }

        $aParams = ['owner' => $iAccount, 'id' => $iPack, 'module' => $sModule];
        $aRows = [];
        foreach ($aChanges as $sKey => $sText) {
            $i = count($aRows);
            $aRows[] = "SELECT :key$i AS `lang_key`, :text$i AS `translation`";
            $aParams['key' . $i] = $sKey;
            $aParams['text' . $i] = $sText;
        }

        return $this->query("INSERT INTO `sys_std_language_pack_strings` (`pack_id`, `module`, `lang_key`, `translation`)
            SELECT p.`id`, :module, t.`lang_key`, t.`translation` FROM `sys_std_language_packs` p
            CROSS JOIN (" . implode(' UNION ALL ', $aRows) . ") t
            WHERE p.`account_id` = :owner AND p.`id` = :id
            ON DUPLICATE KEY UPDATE `translation` = VALUES(`translation`)", $aParams) !== false;
    }
}
