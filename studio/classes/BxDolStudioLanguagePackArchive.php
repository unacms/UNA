<?php defined('BX_DOL') or die('hack attempt');

/** Write the module layout read by Studio's installer, including the top-level directory entry. */
class BxDolStudioLanguagePackArchive
{
    private string $sSlug;
    private string $sRoot;

    public function __construct(private array $aPack)
    {
        $this->sSlug = mb_strtolower($aPack['code']);
        $this->sRoot = 'lang_' . $this->sSlug;
    }

    public function write(string $sFile, BxDolStudioLanguagePack $oPack, array $aEdits): bool
    {
        if (!BxDolStudioLanguagePack::valid($this->aPack) || !class_exists(ZipArchive::class) || !class_exists(XMLWriter::class)) {
            return false;
        }

        $oZip = new ZipArchive();
        if ($oZip->open($sFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return false;
        }

        try {
            $bWritten = $oZip->addEmptyDir($this->sRoot) && $this->installer($oZip)
                && $this->languages($oZip, $oPack, $aEdits);
        } finally {
            $bClosed = $oZip->close();
        }
        return $bWritten && $bClosed;
    }

    private function languages(ZipArchive $oZip, BxDolStudioLanguagePack $oPack, array $aEdits): bool
    {
        foreach (array_keys($oPack->sources()) as $sModule) {
            $aStrings = $oPack->english($sModule);
            if (!$aStrings) {
                return false;
            }

            $aChanges = array_intersect_key($aEdits[$sModule] ?? [], $aStrings);
            $sPath = $this->sRoot . '/data/langs/' . $sModule . '/' . $this->aPack['code'] . '.xml';
            if (!$oZip->addFromString($sPath, $this->xml($this->aPack['code'], $aChanges + $aStrings))) {
                return false;
            }
        }
        return true;
    }

    private function installer(ZipArchive $oZip): bool
    {
        $aVersion = explode('.', BX_DOL_VERSION);
        $aMarkers = [
            '{{slug}}' => $this->sSlug,
            '{{code}}' => $this->aPack['code'],
            '{{flag}}' => $this->aPack['flag'],
            '{{direction}}' => $this->aPack['direction'],
            '{{title}}' => var_export($this->aPack['title'], true),
            '{{title_hex}}' => bin2hex($this->aPack['title']),
            '{{version}}' => $aVersion[0] . '.' . $aVersion[1] . '.x',
        ];
        $sPath = $this->sRoot . '/install/';
        foreach (['config.php', 'installer.php', 'sql/install.sql', 'sql/enable.sql', 'sql/disable.sql', 'sql/uninstall.sql'] as $sName) {
            $sSource = file_get_contents(BX_DOL_DIR_STUDIO_INC . 'language-pack/' . basename($sName) . '.tpl');
            if (!$sSource || !$oZip->addFromString($sPath . $sName, strtr($sSource, $aMarkers))) {
                return false;
            }
        }

        $aCaption = ['_' . $this->sRoot => $this->aPack['title']];
        foreach ([BxDolLanguages::SOURCE_LANGUAGE, $this->aPack['code']] as $sCode) {
            if (!$oZip->addFromString($sPath . 'langs/' . $sCode . '.xml', $this->xml($sCode, $aCaption))) {
                return false;
            }
        }
        return true;
    }

    private function xml(string $sCode, array $aStrings): string
    {
        $oXml = new XMLWriter();
        $oXml->openMemory();
        $oXml->startDocument('1.0', 'UTF-8');
        $oXml->setIndent(true);
        $oXml->startElement('resources');
        $oXml->writeAttribute('name', $sCode);
        $oXml->writeAttribute('flag', $this->aPack['flag']);
        $oXml->writeAttribute('title', $this->aPack['title']);
        foreach ($aStrings as $sKey => $sValue) {
            $oXml->startElement('string');
            $oXml->writeAttribute('name', (string)$sKey);
            $oXml->text((string)$sValue);
            $oXml->endElement();
        }
        $oXml->endDocument();
        return $oXml->outputMemory();
    }
}
