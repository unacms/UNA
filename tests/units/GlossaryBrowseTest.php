<?php

class GlossaryBrowseTest extends BxDolTestCase
{
    public function testAlphabeticalApiPreservesBrowseResultsWithoutRenderingTheWebIndex(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_glossary'))
            $this->markTestSkipped('Glossary is not enabled.');

        bx_import('Module', 'bx_glossary');
        $oModule = new class extends BxGlsrModule {
            public array $aResult;

            public function __construct()
            {
                $this->_bIsApi = true;
            }

            public function __get($sName)
            {
                throw new LogicException('Unexpected web dependency: ' . $sName);
            }

            public function _serviceBrowse($sMode, $aParams = false, $iDesignBox = BX_DB_PADDING_DEF, $bDisplayEmptyMsg = false, $bAjaxPaginate = true, $sClassSearchResult = 'SearchResult')
            {
                if ($sMode !== 'alphabetical')
                    throw new LogicException('Expected alphabetical browsing.');

                return $this->aResult;
            }
        };

        $aResults = [
            [bx_api_get_block('browse', ['data' => [['id' => 1]], 'params' => ['start' => 0]])],
            [bx_api_get_block('browse', ['data' => [], 'hide_empty_msg' => false])],
            [bx_api_get_msg('')],
            [],
        ];
        foreach ($aResults as $aResult) {
            $oModule->aResult = $aResult;
            $this->assertSame($aResult, $oModule->serviceBrowseAlphabetical());
        }
    }
}
