<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class OptionalBrowseContextTest extends BxDolIntegrationTestCase
{
    public function testAuthorFilterWithoutAnAuthorPage(): void
    {
        $this->bxLoginAsUser();
        $iAuthor = bx_get_logged_profile_id();
        $oModule = $this->bxRequirePosts();
        bx_import('SearchResult', $oModule->_aModule);
        $aConfig = &$oModule->_oConfig->CNF;
        $sUri = $aConfig['URI_AUTHOR_ENTRIES'];
        $oUrl = new ReflectionProperty(BxPostsSearchResult::class, 'sBrowseUrl');

        $oConfigured = new BxPostsSearchResult('author', ['author' => $iAuthor]);
        $this->assertStringContainsString($sUri, $oUrl->getValue($oConfigured));

        $oContext = new BxPostsSearchResult('context', ['context' => $iAuthor]);
        $this->assertStringContainsString($aConfig['URI_ENTRIES_BY_CONTEXT'], $oUrl->getValue($oContext));
        $this->assertSame(-$iAuthor, $oContext->aCurrent['restriction']['context']['value']);

        try {
            unset($aConfig['URI_AUTHOR_ENTRIES']);
            $oEmbedded = new BxPostsSearchResult('author', ['author' => $iAuthor]);
            $this->assertFalse((bool)$oEmbedded->isError);
            $this->assertSame('', $oUrl->getValue($oEmbedded));
            $this->assertSame($oConfigured->aCurrent['restriction']['author'], $oEmbedded->aCurrent['restriction']['author']);

            $oFavorite = new BxPostsSearchResult('favorite', ['user' => $iAuthor]);
            $this->assertFalse((bool)$oFavorite->isError);
            $this->assertSame('', $oUrl->getValue($oFavorite));
        } finally {
            $aConfig['URI_AUTHOR_ENTRIES'] = $sUri;
        }
    }

    public function testGroupActionsCanLoadBeforeAProfileIsSelected(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_groups'))
            $this->markTestSkipped('Groups is not enabled.');

        $sMenu = 'bx_groups_view_actions_all';
        $sKey = 'BxDolMenu!' . $sMenu;
        $oPrevious = $GLOBALS['bxDolClasses'][$sKey] ?? null;
        $aGet = $_GET;
        try {
            unset($GLOBALS['bxDolClasses'][$sKey], $_GET['id'], $_GET['profile_id']);
            $oMenu = BxDolMenu::getObjectInstance($sMenu);
            $this->assertInstanceOf(BxBaseModGroupsMenuViewActionsAll::class, $oMenu);
            $this->assertArrayNotHasKey('title_pay_and_join', $oMenu->getMarkers());
        } finally {
            $_GET = $aGet;
            unset($GLOBALS['bxDolClasses'][$sKey]);
            if ($oPrevious !== null)
                $GLOBALS['bxDolClasses'][$sKey] = $oPrevious;
        }
    }
}
