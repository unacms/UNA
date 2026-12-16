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

    public function testSidebarMenuRowsBelongToAListInsideNavigation(): void
    {
        $sTemplate = file_get_contents(BX_DIRECTORY_PATH_ROOT . 'modules/boonex/artificer/data/template/system/sidebar_site.html');
        $this->assertMatchesRegularExpression('~<nav [^>]*>\s*<ul[^>]*>\s*__menu__\s*</ul>\s*</nav>~', $sTemplate);
    }
}
