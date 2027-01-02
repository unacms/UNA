<?php defined('BX_DOL') or die('hack attempt');

/** English sources come from the distribution. Never include a site's live strings or custom keys. */
class BxDolStudioLanguagePack
{
    public const PAGE_SIZE = 12;
    private BxDolStudioLanguagePackQuery $oDb;
    private array $aSources = [];
    private array $aDrafts;

    public function __construct(private int $iAccount)
    {
        $this->oDb = new BxDolStudioLanguagePackQuery();
        $this->aDrafts = $this->oDb->drafts($iAccount);
    }

    public function drafts(): array
    {
        return $this->aDrafts;
    }

    public function create(string $sCode, string $sTitle, string $sFlag, bool $bRtl): int
    {
        $aPack = ['code' => trim($sCode), 'title' => trim($sTitle), 'flag' => trim($sFlag), 'direction' => $bRtl ? 'RTL' : 'LTR'];
        if (!$this->iAccount || !self::valid($aPack)) {
            return 0;
        }

        $iId = $this->oDb->create($this->iAccount, $aPack);
        if ($iId) {
            $this->aDrafts[$iId] = ['id' => $iId] + $aPack;
        }
        return $iId;
    }

    public static function valid(array $aPack): bool
    {
        return preg_match('/^[a-z]{2}(?:_[A-Z]{2})?$/D', $aPack['code'])
            && $aPack['code'] !== BxDolLanguages::SOURCE_LANGUAGE
            && preg_match('/^[a-z]{2}$/D', $aPack['flag'])
            && preg_match("/^[\\p{L}][\\p{L}\\p{M}\\p{N} ()'’.-]{0,99}$/uD", $aPack['title'])
            && in_array($aPack['direction'], ['LTR', 'RTL'], true);
    }

    public function sources(): array
    {
        if ($this->aSources) {
            return $this->aSources;
        }

        $oModules = BxDolModuleQuery::getInstance();
        $aEnglish = $oModules->getModuleByUri(BxDolLanguages::SOURCE_LANGUAGE);
        $sRoot = realpath(BX_DIRECTORY_PATH_MODULES) . DIRECTORY_SEPARATOR;
        foreach ($oModules->getModulesBy(['type' => 'all_key_name']) as $sName => $aModule) {
            if ($aModule['type'] == BX_DOL_MODULE_TYPE_LANGUAGE || !$aModule['lang_category'] || !preg_match('/^[a-z0-9_]+$/iD', $sName)) {
                continue;
            }

            $sDir = $sName === 'system' ? $aEnglish['path'] . 'data/langs/system/' : $aModule['path'] . 'install/langs/';
            $sFile = realpath($sRoot . $sDir . BxDolLanguages::SOURCE_LANGUAGE . '.xml');
            if ($sFile && str_starts_with($sFile, $sRoot) && is_readable($sFile)) {
                $this->aSources[$sName] = ['title' => $aModule['title'], 'file' => $sFile];
            }
        }
        return $this->aSources;
    }

    public function english(string $sModule): array
    {
        $sFile = $this->sources()[$sModule]['file'] ?? '';
        if (!$sFile) {
            return [];
        }

        $aStrings = BxDolXmlParser::getInstance()->getValues(file_get_contents($sFile), 'string');
        // The installer ignores unnamed strings.
        unset($aStrings['']);
        return $aStrings;
    }

    public function translations(int $iPack, string $sModule, array $aKeys): array
    {
        return $this->oDb->translations($this->iAccount, $iPack, $sModule, $aKeys);
    }

    public function archive(int $iPack, string $sFile): bool
    {
        $aPack = $this->aDrafts[$iPack] ?? null;
        if (!$aPack || !self::valid($aPack) || !isset($this->sources()['system'])) {
            return false;
        }

        $oWriter = new BxDolStudioLanguagePackArchive($aPack);
        return $oWriter->write($sFile, $this, $this->oDb->changes($this->iAccount, $iPack));
    }

    public function save(int $iPack, string $sModule, array $aKeys, array $aValues): bool
    {
        if (!isset($this->aDrafts[$iPack]) || !$aKeys || count($aKeys) > self::PAGE_SIZE || array_keys($aKeys) !== array_keys($aValues)) {
            return false;
        }

        $aSource = $this->english($sModule);
        $aChanges = [];
        foreach ($aKeys as $i => $sKey) {
            $sText = $aValues[$i];
            if (!is_string($sKey) || !array_key_exists($sKey, $aSource) || !is_string($sText)
                || !preg_match('/^[\x09\x0a\x0d\x20-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]*$/uD', $sText)) {
                return false;
            }

            $aChanges[$sKey] = str_replace("\r\n", "\n", $sText);
        }

        $aCurrent = $this->translations($iPack, $sModule, $aKeys);
        foreach ($aChanges as $sKey => $sText) {
            if ($sText === ($aCurrent[$sKey] ?? '')) {
                unset($aChanges[$sKey]);
            }
        }

        return $this->oDb->save($this->iAccount, $iPack, $sModule, $aChanges);
    }
}
