<?php

class GuestBrowseControlsTest extends BxDolTestCase
{
    public function testGuestTimelineMetadataUsesTheCardColorBeforeDarkModeOverrides(): void
    {
        $sCss = file_get_contents(BX_DIRECTORY_PATH_ROOT . 'modules/boonex/artificer/data/template/bx_timeline/css/view.css');
        $this->assertMatchesRegularExpression('~:where\(\.bx-user-unauthorized\)[^{]+\.bx-tl-item-raw\s*\{\s*color:\s*inherit;\s*\}\s*:where\(\.dark\)[^{]+\.bx-tl-item-raw~', $sCss);
    }

    public function testGuestActionsAreButtonsAndKeepTheirHandlers(): void
    {
        $sPolls = file_get_contents(__DIR__ . '/../../../modules/boonex/polls/template/unit_meta_actions.html');
        $this->assertSame(2, substr_count($sPolls, '<button type="button"'));
        $this->assertStringContainsString("changeBlockSnippet(this, 'subentries', __id__)", $sPolls);
        $this->assertStringContainsString("changeBlockSnippet(this, 'results', __id__)", $sPolls);
        $sCredits = file_get_contents(__DIR__ . '/../../../modules/boonex/credits/template/bundles.html');
        $this->assertStringContainsString('<button type="button" class="bx-btn" onclick="__onclick__">', $sCredits);
        $this->assertStringNotContainsString('javascript:void', $sPolls . $sCredits);
    }

    public function testAccountAndProfileUnitsKeepTheNameWhenTheDestinationIsAbsent(): void
    {
        $sUnit = file_get_contents(__DIR__ . '/../../../template/account_unit.html');
        $this->assertSame(1, substr_count($sUnit, 'href="__content_url__"'));
        $this->assertStringContainsString('<bx_if:unlinked><span class="bx-def-unit-info-title">__title__</span>', $sUnit);
        $sProfile = file_get_contents(__DIR__ . '/../../../modules/base/profile/template/unit.html');
        $this->assertStringContainsString('<bx_if:retina>srcset="__thumb_2x__ 2x"</bx_if:retina>', $sProfile);
    }

    public function testAuthorUsesTheHigherResolutionSourceOnlyForWebThumbs(): void
    {
        $oTemplate = new class extends BxBaseModProfileTemplate {
            public function __construct() {}

            public function supports($sName, $sSize, $bApi = false)
            {
                $this->_bIsApi = $bApi;
                return $this->_isAuthorThumb($sName, $sSize);
            }
        };

        $this->assertTrue($oTemplate->supports('unit_wo_info.html', 'thumb'));
        $this->assertFalse($oTemplate->supports('unit_wo_info.html', 'thumb', true));
        $this->assertFalse($oTemplate->supports('unit_wo_info.html', 'icon'));
        $this->assertFalse($oTemplate->supports('unit_wo_info_links.html', 'thumb'));
        $sProfile = file_get_contents(BX_DIRECTORY_PATH_ROOT . 'modules/base/profile/template/unit_wo_info.html');
        $this->assertStringContainsString('<bx_if:retina>srcset="__thumb_2x__ 2x"</bx_if:retina>', $sProfile);
    }

    public function testWebCounterIconsUseTheNextProfileSize(): void
    {
        $oTemplate = new class extends BxBaseModProfileTemplate {
            public function __construct() {}

            public function supports($sName, $sSize, $bApi = false)
            {
                $this->_bIsApi = $bApi;
                return $this->_isCounterIcon($sName, $sSize);
            }
        };

        $this->assertTrue($oTemplate->supports('unit_wo_info_links.html', 'icon'));
        $this->assertFalse($oTemplate->supports('unit_wo_info_links.html', 'icon', true));
        $this->assertFalse($oTemplate->supports('unit_wo_info_links.html', 'thumb'));
        $this->assertFalse($oTemplate->supports('unit_wo_info.html', 'icon'));
        $sProfile = file_get_contents(BX_DIRECTORY_PATH_ROOT . 'modules/base/profile/template/unit_wo_info_links.html');
        $this->assertStringContainsString('<bx_if:retina>srcset="__thumb_2x__ 2x"</bx_if:retina>', $sProfile);
    }
}
