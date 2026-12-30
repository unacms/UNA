<?php

class PrismLoadingTest extends BxDolTestCase
{
    private function options(array $aFiles, string $sKey = BX_DOL_TEMPLATE_CODE_KEY, bool $bExplicit = false): array
    {
        $oTemplate = new class($sKey, $aFiles) extends BxDolTemplate {
            public function __construct($sKey, $aFiles)
            {
                $this->_sCodeKey = $sKey;
                $this->aPage = ['js_system' => $aFiles, 'js_compiled' => [], 'js_options' => ['keep' => 'yes']];
            }

            public function _locateFile($sType, $sFile)
            {
                $aFile = $this->aPage['js_system'][0];
                return [$aFile['url'], $aFile['path']];
            }

            public function addRevision($sUrl)
            {
                return $sUrl . '?rev=123';
            }
        };
        if ($bExplicit)
            $oTemplate->addJs('prism/prism.js');
        $sOptions = $oTemplate->_processJsOptions();
        $this->assertSame($sOptions, $oTemplate->_processJsOptions());
        $this->assertStringContainsString("'keep': 'yes'", $sOptions);
        $aPage = $oTemplate->getPageParams();
        return [array_values($aPage['js_system']), $aPage['js_options']['prism_url'] ?? null];
    }

    public function testOnlyTheStockSiteHighlighterWithTheLoaderIsSplitOut(): void
    {
        $aCore = ['url' => BX_DOL_URL_ROOT . 'inc/js/functions.js', 'path' => realpath(BX_DIRECTORY_PATH_ROOT . 'inc/js/functions.js')];
        $aPrism = ['url' => BX_DOL_URL_PLUGINS_PUBLIC . 'prism/prism.js', 'path' => realpath(BX_DIRECTORY_PATH_PLUGINS_PUBLIC . 'prism/prism.js')];
        $aFiles = [$aPrism, $aCore];
        $this->assertSame([[$aCore], $aPrism['url'] . '?rev=123'], $this->options($aFiles));
        $this->assertSame([$aFiles, null], $this->options($aFiles, BX_DOL_STUDIO_TEMPLATE_CODE_KEY));
        $this->assertSame([$aFiles, null], $this->options($aFiles, BX_DOL_TEMPLATE_CODE_KEY, true));
        $this->assertSame([[$aCore], null], $this->options([$aCore]));
        $this->assertSame([[$aPrism], null], $this->options([$aPrism]));
        foreach (['path', 'url'] as $sField) {
            $aCustom = $aFiles;
            $aCustom[0][$sField] .= '.custom';
            $this->assertSame([$aCustom, null], $this->options($aCustom));
        }
    }
}
