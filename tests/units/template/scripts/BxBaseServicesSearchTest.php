<?php

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The apps' search page (search-keyword) calls get_data_search_api without `live`. A warning about the
 * missing key printed before the JSON, and NEO couldn't read the page.
 */
// Search can initialize any configured module in API mode. Restoring $_GET alone leaves that instance cached.
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class BxBaseServicesSearchTest extends BxDolTestCase
{
    public function testGuestExplorePromptMatchesSearchScope(): void
    {
        $aRequest = $_GET;
        $sHeader = $_SERVER['HTTP_X_NEO_GUEST_LIST'] ?? null;
        $_GET = ['api' => 1, 'search' => 1];
        try {
            $oService = new BxTemplServicesSearch();
            unset($_SERVER['HTTP_X_NEO_GUEST_LIST']);
            $this->assertArrayNotHasKey('placeholder', $oService->serviceGetBlockSearchWindow()[0]['data']);
            $_SERVER['HTTP_X_NEO_GUEST_LIST'] = '1';
            $aField = $oService->serviceGetBlockSearchWindow()[0]['data'];
            $aScope = $oService->serviceSearchWindow(['params' => ['scope_only' => 1]])[0]['data'];

            $this->assertSame('search_window', $aField['element']);
            $this->assertSame(1, $aField['focus']);
            $this->assertNotEmpty($aField['placeholder']);
            $this->assertSame($aScope['strings']['placeholder'], $aField['placeholder']);
        }
        finally {
            $_GET = $aRequest;
            if ($sHeader === null)
                unset($_SERVER['HTTP_X_NEO_GUEST_LIST']);
            else
                $_SERVER['HTTP_X_NEO_GUEST_LIST'] = $sHeader;
        }
    }

    public function testSearchWithoutLiveRaisesNoWarning(): void
    {
        $bHadApi = array_key_exists('api', $_GET);
        $mPriorApi = $_GET['api'] ?? null;
        $_GET['api'] = 1;
        set_error_handler(function ($iErrno, $sError) {
            throw new ErrorException($sError, 0, $iErrno);
        }, E_WARNING | E_NOTICE | E_DEPRECATED);
        try {
            $aResult = (new BxTemplServicesSearch())->serviceGetDataSearchApi(['params' => ['keyword' => 'phpunit-nothing-matches']]);
        }
        finally {
            restore_error_handler();
            if ($bHadApi)
                $_GET['api'] = $mPriorApi;
            else
                unset($_GET['api']);
        }

        $this->assertIsArray($aResult);
    }
}
