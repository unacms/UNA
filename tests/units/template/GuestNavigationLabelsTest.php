<?php

class GuestNavigationLabelsTest extends BxDolTestCase
{
    public function testPollFrameUsesAnEscapedQuestionOrLocalizedCollectionName(): void
    {
        $oModule = new class extends BxBaseModTextModule {
            public function __construct() {}

            public function title(array $aPolls): string
            {
                return $this->_getPollFrameTitle($aPolls, 'question', 'News & events');
            }
        };

        $aPolls = [42 => ['question' => 'Choose "Tea" & <Coffee>?']];
        $this->assertSame('Choose &quot;Tea&quot; &amp; &lt;Coffee&gt;?', $oModule->title($aPolls));
        $sCollection = htmlspecialchars_adv(_t('_polls_from', 'News & events'));
        $this->assertSame($sCollection, $oModule->title([['question' => ' ']]));
        $this->assertSame($sCollection, $oModule->title($aPolls + [51 => ['question' => 'More?']]));
        $this->assertStringContainsString('title="__embed_title__"', file_get_contents(BX_DIRECTORY_PATH_ROOT . 'modules/base/general/template/poll_items_embed.html'));
    }

    public function testStandaloneTimelinePollFrameUsesItsTitleOrLocalizedFallback(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_polls'))
            $this->markTestSkipped('Polls is not enabled.');

        $oPolls = BxDolModule::getInstance('bx_polls');
        $oRender = new ReflectionMethod($oPolls, '_getTimelinePollEmbed');
        $sHtml = $oRender->invoke($oPolls, 42, 'Choose "Tea" & <Coffee>?');
        $this->assertStringContainsString('title="Choose &quot;Tea&quot; &amp; &lt;Coffee&gt;?"', $sHtml);
        $this->assertStringContainsString('embed_entry/?id=42', $sHtml);
        $sLabel = htmlspecialchars_adv(_t('_bx_polls_menu_item_title_view_entry_submenu_entry'));
        $this->assertNotEmpty($sLabel);
        $this->assertStringContainsString('title="' . $sLabel . '"', $oRender->invoke($oPolls, 42, '  '));
    }

    public function testAttachedPollCarriesTheGuestStateWithoutThePageHeader(): void
    {
        $sTemplate = file_get_contents(BX_DIRECTORY_PATH_ROOT . 'modules/base/general/template/poll_item_answers.html');
        foreach ([true, false] as $bGuest) {
            $aVars = [
                'html_id' => 'poll',
                'bx_if:guest' => ['condition' => $bGuest, 'content' => [true]],
                'bx_repeat:answers' => [['answer' => 'Choice']],
            ];
            $oTemplate = BxDolTemplate::getInstance();
            $this->assertNotFalse($oTemplate->_compileContent($sTemplate, '$aVars', 0, $aVars));
            $sAnswers = $oTemplate->parseHtmlByContent($sTemplate, $aVars);
            $this->assertSame($bGuest, str_contains($sAnswers, 'bx-poll-guest'));
            $this->assertStringContainsString('Choice', $sAnswers);
        }
    }

    public function testGuestPollControlsUseTheCardTextAndControlSize(): void
    {
        $sCss = BX_DIRECTORY_PATH_ROOT . 'modules/boonex/artificer/data/template/mod_text/css/';
        $this->assertMatchesRegularExpression('~\.bx-poll-guest \.bx-base-text-poll-answer [^{]+\.bx-vote-disabled\s*\{[^}]*color:\s*inherit;~', file_get_contents($sCss . 'polls.css'));
        $this->assertMatchesRegularExpression('~\.bx-user-unauthorized \.bx-menu-object-bx_polls_snippet_meta [^{]*\.bx-base-text-unit-author[^{]*\.bx-base-text-unit-switcher[^{]*\{[^}]*min-height:\s*var\(--bx-control-mini\);~', file_get_contents($sCss . 'main.css'));
    }

    public function testSidebarMenuRowsBelongToAListInsideNavigation(): void
    {
        $sTemplate = file_get_contents(BX_DIRECTORY_PATH_ROOT . 'modules/boonex/artificer/data/template/system/sidebar_site.html');
        $this->assertMatchesRegularExpression('~<nav [^>]*>\s*<ul[^>]*>\s*__menu__\s*</ul>\s*</nav>~', $sTemplate);
    }

    public function testGuestPageDenialUsesTheGenericSignInPrompt(): void
    {
        $aPrompt = BxBasePage::getGuestPageAccessAPI();
        $this->assertSame(['icon', 'title', 'text', 'buttons'], array_keys($aPrompt));
        $this->assertSame(_t('_sys_acl_state_unauthenticated_title'), $aPrompt['title']);
        $this->assertSame(_t('_sys_txt_access_denied_guest_page'), $aPrompt['text']);
        $this->assertSame(['/login', '/create-account'], array_column($aPrompt['buttons'], 'link'));
    }

    public function testGuestHeadingOnlyUsesStaticTranslatedPageTitles(): void
    {
        $aPrompt = BxBasePage::getGuestPageAccessAPI('_sys_page_title_about');
        $this->assertSame(_t('_sys_page_title_about'), $aPrompt['page_heading']);
        $this->assertSame(_t('_sys_acl_state_unauthenticated_title'), $aPrompt['title']);
        foreach (['Private title', '_unknown_guest_heading_key', '_sys_page_title_with_site', '{title}'] as $sKey)
            $this->assertArrayNotHasKey('page_heading', BxBasePage::getGuestPageAccessAPI($sKey));
    }
}
