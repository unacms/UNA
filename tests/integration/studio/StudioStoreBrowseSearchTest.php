<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class StudioStoreBrowseSearchTest extends BxDolIntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->bxLoginAsAdmin();
    }

    public function testOneSearchPerBrowsePageAndNoneInFragments(): void
    {
        $aPages = [
            'goodies' => [], 'latest' => [], 'popular' => [], 'featured' => [],
            'categories' => [], 'tags' => [], 'category' => ['category', ['value' => 1]],
            'tag' => ['tag', 'music'], 'search' => [],
        ];
        foreach($aPages as $sPage => $aArgs) {
            $oStore = $this->store($sPage);
            $oStore->method('authorizeClient')->willReturn(true);
            $oStore->expects($this->never())->method('loadSearch');
            $sMethod = $aArgs ? 'getLabelList' : 'get' . ucfirst($sPage) . 'List';
            $oMethod = new ReflectionMethod($oStore, $sMethod);
            $sHtml = $oMethod->invokeArgs($oStore, $aArgs);
            $this->assertSame(1, substr_count($sHtml, 'id="adm-str-search-form"'), $sPage);
            $this->assertStringContainsString('action="' . BX_DOL_URL_STUDIO . 'store.php?page=search"', $sHtml, $sPage);
            $this->assertMatchesRegularExpression('/name="page"[^>]+value="search"/', $sHtml, $sPage);
            $this->assertStringContainsString('name="keyword"', $sHtml, $sPage);
            $this->assertStringContainsString('role="search"', $sHtml, $sPage);
            if(!in_array($sPage, ['goodies', 'search'])) {
                $aArgs[] = false;
                $this->assertStringNotContainsString('adm-str-search-form', $oMethod->invokeArgs($oStore, $aArgs), $sPage);
            }
        }
    }

    public function testAuthorizationPromptHasNoSearchForm(): void
    {
        foreach(['goodies', 'latest', 'categories', 'search'] as $sPage) {
            $oStore = $this->store($sPage);
            $oStore->expects($this->once())->method('authorizeClient')->willReturn('authorization required');
            $sHtml = (new ReflectionMethod($oStore, 'get' . ucfirst($sPage) . 'List'))->invoke($oStore);
            $this->assertStringContainsString('authorization required', $sHtml);
            $this->assertStringNotContainsString('adm-str-search-form', $sHtml);
        }
    }

    public function testBrowseFormSubmitsToSearchWithItsOwnToken(): void
    {
        $oBrowse = $this->store('latest');
        $oBrowse->method('authorizeClient')->willReturn(true);
        $oBrowse->expects($this->never())->method('loadSearch');

        $oDocument = new DOMDocument();
        $oDocument->loadHTML((new ReflectionMethod($oBrowse, 'getLatestList'))->invoke($oBrowse), LIBXML_NOERROR | LIBXML_NOWARNING);
        $aParams = [];
        foreach((new DOMXPath($oDocument))->query('//form[@id="adm-str-search-form"]//input[@name]') as $oInput)
            $aParams[$oInput->getAttribute('name')] = $oInput->getAttribute('value');

        $this->assertNotEmpty($aParams['csrf_token']);
        $this->assertSame('search', $aParams['page']);
        $aParams['keyword'] = 'Photo albums';
        $aParams['search'] = _t('_adm_btn_store_search');
        $aSaved = [$_SERVER, $_GET, $_POST, $_REQUEST];
        try {
            $_SERVER['REQUEST_METHOD'] = 'POST';
            $_GET = ['page' => 'search'];
            $_REQUEST = $_POST = $aParams;
            $oSearch = $this->store('search');
            $oSearch->method('authorizeClient')->willReturn(true);
            $oSearch->expects($this->once())->method('loadSearch')->with('Photo albums', 0, $this->greaterThan(0))->willReturn([]);
            (new ReflectionMethod($oSearch, 'getSearchList'))->invoke($oSearch);

            $_REQUEST['csrf_token'] = $_POST['csrf_token'] = 'invalid';
            $oInvalid = $this->store('search');
            $oInvalid->method('authorizeClient')->willReturn(true);
            $oInvalid->expects($this->never())->method('loadSearch');
            (new ReflectionMethod($oInvalid, 'getSearchList'))->invoke($oInvalid);
        } finally {
            [$_SERVER, $_GET, $_POST, $_REQUEST] = $aSaved;
        }
    }

    private function store(string $sPage): BxTemplStudioStore
    {
        $aLoaders = ['loadGoodies', 'loadLatest', 'loadPopular', 'loadFeatured', 'loadCategories', 'loadTags', 'loadCategory', 'loadTag'];
        $oStore = $this->getMockBuilder(BxTemplStudioStore::class)
            ->setConstructorArgs([$sPage])
            ->onlyMethods(array_merge($aLoaders, ['loadSearch', 'authorizeClient', 'displayNonOwnerNotification', 'displayProducts']))
            ->getMock();
        $aLabels = ['loadCategories' => ['bx_repeat:cats' => []], 'loadTags' => ['bx_repeat:units' => []]];
        foreach($aLoaders as $sMethod)
            $oStore->method($sMethod)->willReturn($aLabels[$sMethod] ?? []);
        $oStore->method('displayProducts')->willReturn('products');
        return $oStore;
    }
}
