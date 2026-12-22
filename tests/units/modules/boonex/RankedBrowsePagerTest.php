<?php

use PHPUnit\Framework\Attributes\DataProvider;

class RankedBrowsePagerTest extends BxDolTestCase
{
    public static function rankedPages(): array
    {
        return [
            'popular posts' => ['bx_posts', 'popular', 'URL_POPULAR'],
            'top posts' => ['bx_posts', 'top', 'URL_TOP'],
            'popular reviews' => ['bx_reviews', 'popular', 'URL_POPULAR'],
            'top reviews' => ['bx_reviews', 'top', 'URL_TOP'],
        ];
    }

    #[DataProvider('rankedPages')]
    public function testPagerStaysOnTheSelectedRanking(string $sModule, string $sMode, string $sUrlKey): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName($sModule))
            $this->markTestSkipped($sModule . ' is not enabled.');

        $oModule = BxDolModule::getInstance($sModule);
        bx_import('SearchResult', $oModule->_aModule);
        $sClass = $oModule->_aModule['class_prefix'] . 'SearchResult';
        $oSearch = new $sClass($sMode);
        $iPageSize = (int)$oSearch->aCurrent['paginate']['perPage'];
        $oSearch->aCurrent['paginate']['start'] = $iPageSize;
        $sUrl = (new ReflectionMethod($oSearch, 'getCurrentUrl'))->invoke($oSearch);
        $sBase = bx_absolute_url(BxDolPermalinks::getInstance()->permalink($oModule->_oConfig->CNF[$sUrlKey]));

        $this->assertSame($sMode, $oSearch->aCurrent['sorting']);
        $this->assertStringStartsWith($sBase . (str_contains($sBase, '?') ? '&' : '?'), $sUrl);
        parse_str(parse_url($sUrl, PHP_URL_QUERY), $aQuery);
        $this->assertSame((string)$iPageSize, $aQuery['per_page']);
        $this->assertSame((string)$iPageSize, $aQuery['start']);
    }
}
