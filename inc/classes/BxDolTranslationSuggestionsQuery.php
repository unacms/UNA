<?php defined('BX_DOL') or die('hack attempt');

class BxDolTranslationSuggestionsQuery extends BxDolDb
{
    public function __construct()
    {
        parent::__construct();
        BxDolLanguages::getInstance();
    }

    public function languages(): array
    {
        return $this->getPairs("SELECT `ID`, `Title` FROM `sys_localization_languages` WHERE `Enabled`=1 ORDER BY `Title`", 'ID', 'Title');
    }

    // Exclude Custom keys, email templates and formatted content from the member editor.
    public function labels(int $iLanguage, int $iProfile, string $sSearch, bool $bMissing, int $iOffset, int $iLimit, int $iKey = 0): array
    {
        $aBind = [
            'language' => $iLanguage, 'profile' => $iProfile, 'custom' => BX_DOL_LANGUAGE_CATEGORY_CUSTOM,
            'source' => BX_DOL_LANGUAGE_DEFAULT,
        ];
        $sFilter = '';
        if ($iKey) {
            $sFilter .= ' AND k.ID = :key';
            $aBind['key'] = $iKey;
        }
        if ($bMissing) {
            $sFilter .= " AND (t.IDKey IS NULL OR t.String = '')";
        }
        if ($sSearch !== '') {
            $sFilter .= " AND (k.Key LIKE :name ESCAPE '!' OR e.String LIKE :original ESCAPE '!' OR t.String LIKE :translation ESCAPE '!')";
            $sTerm = '%' . strtr($sSearch, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $aBind += ['name' => $sTerm, 'original' => $sTerm, 'translation' => $sTerm];
        }
        return $this->getAll("SELECT k.ID AS id, k.Key AS name, l.ID AS language_id, l.Name AS code,
                e.String AS original, t.String AS current_text, p.id AS pending, p.translation AS proposed
            FROM sys_localization_keys k
            JOIN sys_localization_languages l ON l.ID = :language AND l.Enabled = 1
            JOIN sys_localization_strings e ON e.IDKey = k.ID AND e.IDLanguage = (SELECT ID FROM sys_localization_languages WHERE Name = :source)
            LEFT JOIN sys_localization_strings t ON t.IDKey = k.ID AND t.IDLanguage = l.ID
            LEFT JOIN sys_translation_suggestions p ON p.profile_id = :profile AND p.key_id = k.ID AND p.language_id = l.ID
            WHERE k.IDCategory <> :custom AND k.Key NOT LIKE '%!_et!_%' ESCAPE '!'
                AND CHAR_LENGTH(e.String) BETWEEN 1 AND 4000 AND e.String NOT REGEXP '[<>]'
                AND (t.IDKey IS NULL OR (CHAR_LENGTH(t.String) <= 4000 AND t.String NOT REGEXP '[<>]'))
                $sFilter ORDER BY k.ID LIMIT $iOffset, $iLimit", $aBind);
    }

    public function submit(int $iProfile, int $iKey, int $iLanguage, string $sRevision, string $sText): bool
    {
        return 1 === $this->query("INSERT IGNORE INTO sys_translation_suggestions
            (profile_id, key_id, language_id, revision, translation)
            VALUES (:profile, :key, :language, :revision, :text)", [
                'profile' => $iProfile, 'key' => $iKey, 'language' => $iLanguage, 'revision' => $sRevision, 'text' => $sText,
            ]);
    }

    public function withdraw(int $iId, int $iProfile): bool
    {
        return 1 === $this->query("DELETE FROM sys_translation_suggestions WHERE id = :id AND profile_id = :profile",
            ['id' => $iId, 'profile' => $iProfile]);
    }

    public function previousCursor(int $iAfter): int
    {
        $iSize = BxDolTranslationSuggestions::PAGE_SIZE;
        return (int)$this->getOne("SELECT id FROM sys_translation_suggestions
            WHERE id <= :after ORDER BY id DESC LIMIT $iSize, 1", ['after' => $iAfter]);
    }

    public function pending(int $iId = 0, int $iAfter = 0): array
    {
        $iLimit = BxDolTranslationSuggestions::PAGE_SIZE + 1;
        $sWhere = $iId ? 'WHERE p.id = :id' : 'WHERE p.id > :id';
        return $this->getAll("SELECT p.*, k.Key AS name, l.Name AS code, l.Title AS language_title,
                e.String AS original, t.String AS current_text
            FROM sys_translation_suggestions p
            LEFT JOIN sys_localization_languages l ON l.ID = p.language_id AND l.Enabled = 1
            LEFT JOIN sys_localization_keys k ON k.ID = p.key_id AND k.IDCategory <> :custom
            LEFT JOIN sys_localization_strings e ON e.IDKey = k.ID AND e.IDLanguage = (SELECT ID FROM sys_localization_languages WHERE Name = :source)
            LEFT JOIN sys_localization_strings t ON t.IDKey = k.ID AND t.IDLanguage = l.ID
            $sWhere ORDER BY p.id LIMIT $iLimit", [
                'custom' => BX_DOL_LANGUAGE_CATEGORY_CUSTOM,
                'source' => BX_DOL_LANGUAGE_DEFAULT,
                'id' => $iId ?: $iAfter,
            ]);
    }

    // Compare the source, target and pending row in the write itself, including on MyISAM.
    public function publish(array $aRow): bool
    {
        $sFrom = "sys_translation_suggestions p
            JOIN sys_localization_languages l ON l.ID = p.language_id AND l.Enabled = 1
            JOIN sys_localization_keys k ON k.ID = p.key_id AND k.IDCategory <> :custom
            JOIN sys_localization_strings e ON e.IDKey = k.ID AND e.IDLanguage = (SELECT ID FROM sys_localization_languages WHERE Name = :source)";
        $sWhere = "p.id = :id AND BINARY k.Key = :name AND BINARY l.Name = :code AND BINARY e.String = :original";
        $aBind = [
            'id' => $aRow['id'], 'custom' => BX_DOL_LANGUAGE_CATEGORY_CUSTOM,
            'source' => BX_DOL_LANGUAGE_DEFAULT,
            'name' => $aRow['name'], 'code' => $aRow['code'], 'original' => $aRow['original'],
        ];
        if ($aRow['current_text'] === null) {
            return 1 === $this->query("INSERT IGNORE INTO sys_localization_strings (IDKey, IDLanguage, String)
                SELECT k.ID, l.ID, p.translation FROM $sFrom WHERE $sWhere", $aBind);
        }
        return 1 === $this->query("UPDATE $sFrom
            JOIN sys_localization_strings t ON t.IDKey = k.ID AND t.IDLanguage = l.ID
            SET t.String = p.translation WHERE $sWhere AND BINARY t.String = :expected",
            $aBind + ['expected' => $aRow['current_text']]);
    }
}
