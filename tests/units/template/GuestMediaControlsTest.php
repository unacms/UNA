<?php

class GuestMediaControlsTest extends BxDolTestCase
{
    public function testFilesSortHasALocalizedNameAndKeepsTheHandler(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_files'))
            $this->markTestSkipped('Files is not installed.');

        $oModule = BxDolModule::getInstance('bx_files');
        bx_import('SearchResult', $oModule->_aModule);
        $oSearch = new class($oModule) extends BxFilesSearchResult {
            public function __construct($oModule)
            {
                $this->oModule = $oModule;
            }

            public function sorting()
            {
                $aParams = [
                    'sorting_options' => ['name', 'date'], 'sorting' => 'date', 'keyword' => '',
                    'bookmarks' => false, 'layout' => 'table', 'aRequestParams' => ['unit_view_param' => 'view']
                ];
                return $this->getBrowseToolbarControls($aParams, 'browser')['sorting_dropdown'];
            }
        };
        $sHtml = $oSearch->sorting();
        $this->assertStringContainsString('aria-label="' . bx_html_attribute(_t('_sys_txt_search_sort_by')) . '"', $sHtml);
        $this->assertStringContainsString('browser.setSorting(this.value)', $sHtml);
        $this->assertStringContainsString('value="date"', $sHtml);
    }

    public function testAlbumOpensTheDisplayedImageWithoutJavascript(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_albums'))
            $this->markTestSkipped('Albums is not installed.');

        $oModule = BxDolModule::getInstance('bx_albums');
        $aOff = ['condition' => false, 'content' => []];
        $aOn = ['condition' => true, 'content' => []];
        $aVars = [
            'media_items' => '[]', 'album' => '', 'title' => '', 'js_code' => '',
            'bx_if:prev' => $aOff, 'bx_if:prev-na' => $aOn, 'bx_if:next' => $aOff, 'bx_if:next-na' => $aOn,
            'bx_if:video' => $aOff,
            'bx_if:image' => ['condition' => true, 'content' => [
                'context' => '', 'media_id' => 1, 'url' => '/media', 'url_img' => '/rendered.jpg',
                'w' => 480, 'h' => 320, 'title_attr' => 'Photo',
                'bx_if:size' => ['condition' => true, 'content' => ['width' => 480, 'height' => 320]]
            ]]
        ];
        $sHtml = $oModule->_oTemplate->parseHtmlByName('media-view.html', $aVars);
        $this->assertMatchesRegularExpression('/<img [^>]*fetchpriority="high"[^>]* width="480" height="320"/', $sHtml);
        $this->assertStringContainsString('href="/rendered.jpg"', $sHtml);
        $this->assertStringContainsString('bx_albums_open_gallery(', $sHtml);
        $this->assertStringContainsString('data-url="/media"', $sHtml);
        $this->assertStringNotContainsString('javascript:void', $sHtml);

        $aVars['bx_if:image']['content']['bx_if:size'] = $aOff;
        $sHtml = $oModule->_oTemplate->parseHtmlByName('media-view.html', $aVars);
        $this->assertStringContainsString('<img src="/rendered.jpg"', $sHtml);
        $this->assertDoesNotMatchRegularExpression('/<img [^>]* (width|height)=/', $sHtml);
    }
}
