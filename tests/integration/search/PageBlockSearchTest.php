<?php

use PHPUnit\Framework\Attributes\Group;

class PageBlockSearchFixtureQuery
{
    public static function add($sObject, $sText, $sType, $iActive, $iMask, $iCell, $iApi)
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `sys_pages_blocks`
            (`object`, `module`, `type`, `content`, `text`, `active`, `visible_for_levels`, `cell_id`, `active_api`)
            VALUES (:object, 'system', :type, :body, '', :active, :levels, :cell, :api)", [
            'object' => $sObject, 'type' => $sType, 'body' => $sText, 'active' => $iActive,
            'levels' => $iMask, 'cell' => $iCell, 'api' => $iApi,
        ]);
        return (int)$oDb->lastId();
    }

    public static function edit($iId, $sText)
    {
        BxDolDb::getInstance()->query('UPDATE `sys_pages_blocks` SET `content` = :body WHERE `id` = :id', ['id' => $iId, 'body' => $sText]);
    }

    public static function remove($iId)
    {
        BxDolDb::getInstance()->query('DELETE FROM `sys_pages_blocks` WHERE `id` = :id', ['id' => $iId]);
    }
}

#[Group('integration')]
class PageBlockSearchTest extends BxDolIntegrationTestCase
{
    private array $aAdded = [];
    private string $sWord;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bxBecomeGuest();
        $this->sWord = 'pageblock' . bin2hex(random_bytes(6));
    }

    protected function tearDown(): void
    {
        foreach ($this->aAdded as $iId)
            PageBlockSearchFixtureQuery::remove($iId);
        parent::tearDown();
    }

    private function add($sObject, $sType = 'html', $iActive = 1, $iMask = 1, $iCell = 1, $iApi = 0)
    {
        $this->aAdded[] = PageBlockSearchFixtureQuery::add($sObject, $this->sWord, $sType, $iActive, $iMask, $iCell, $iApi);
    }

    private function pages($sWord)
    {
        $oResult = new BxTemplPagesSearchResult();
        $oResult->setCustomSearchCondition(['keyword' => $sWord]);
        return array_column($oResult->getSearchData(), 'object');
    }

    public function testOnlyPlacedVisibleTextBlocksCanMatch(): void
    {
        $this->add('sys_about', 'html', 0);
        $this->add('sys_about', 'html', 1, 2);
        $this->add('sys_about', 'raw', 1, 1, 0);
        $this->add('sys_about', 'raw', 1, 1, 999);
        $this->add('sys_about', 'service');
        $this->assertSame([], $this->pages($this->sWord));

        $this->add('sys_about');
        $this->add('sys_about', 'raw');
        $this->assertSame(['sys_about'], $this->pages($this->sWord));
        $this->add('sys_terms');
        $this->assertEqualsCanonicalizing(['sys_about', 'sys_terms'], $this->pages($this->sWord));
        $this->assertSame([], $this->pages(''));
    }

    public function testMatchingTextDoesNotInitializeTheAccountPage(): void
    {
        $this->add('sys_account_settings_info');
        $this->add('sys_about');
        $sKey = 'BxDolPage!sys_account_settings_info';
        $oAccountPage = $GLOBALS['bxDolClasses'][$sKey] ?? null;
        unset($GLOBALS['bxDolClasses'][$sKey]);
        try {
            $aMatches = $this->pages($this->sWord);
            $this->assertArrayNotHasKey($sKey, $GLOBALS['bxDolClasses']);
            $this->assertSame(['sys_about'], $aMatches);
        } finally {
            unset($GLOBALS['bxDolClasses'][$sKey]);
            if ($oAccountPage)
                $GLOBALS['bxDolClasses'][$sKey] = $oAccountPage;
        }
    }

    public function testInvalidUtf8DoesNotProduceAnIndexEntry(): void
    {
        $this->assertSame('', BxDolPageSearchQuery::plainText("invalid\xff"));
    }

    public function testAnIndexHitRequiresTheCurrentVisibleRevision(): void
    {
        $this->add('sys_about');
        $iId = $this->aAdded[0];
        $oResult = new class extends BxTemplPagesSearchResult {
            public $sHit;
            protected function getPageIndex() { return $this; }
            public function searchPageBlocks($sKeyword, $aDocuments) { return [$this->sHit, 'unknown']; }
        };
        $oResult->sHit = hash('sha256', BxDolLanguages::getInstance()->getCurrentLangId() . ':' . $iId . ':' . $this->sWord);
        $oResult->setCustomSearchCondition(['keyword' => 'indexonly' . $this->sWord]);
        $this->assertSame(['sys_about'], array_column($oResult->getSearchData(), 'object'));
        PageBlockSearchFixtureQuery::edit($iId, 'changed');
        $this->assertSame([], $oResult->getSearchData());
    }

    public function testApiUsesItsOwnActivationFlag(): void
    {
        $this->add('sys_about');
        $this->add('sys_terms', 'html', 0, 1, 1, 1);
        $aBackup = $_GET;
        try {
            $_GET['api'] = 1;
            $this->assertSame(['sys_terms'], $this->pages($this->sWord));
        } finally {
            $_GET = $aBackup;
        }
    }

    public function testLocalizedBlockMatchesTheReadersTranslation(): void
    {
        $sKey = '_sys_page_lang_block_about';
        $sText = BxDolPageSearchQuery::plainText(_t($sKey));
        $this->assertNotSame($sKey, $sText);
        $this->assertNotEmpty($sText);
        $this->assertContains('sys_about', $this->pages(get_mb_substr($sText, 0, 24)));
        $this->assertNotContains('sys_about', $this->pages($sKey));
    }
}
