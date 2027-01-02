<?php

class StudioMarketUpdateTest extends BxDolTestCase
{
    private function render(array $aItems, int $iQueries = 0, bool $bQueued = false)
    {
        $oDb = $this->createMock(BxDolStudioStoreQuery::class);
        $oDb->expects($this->exactly($iQueries))->method('isQueued')
            ->with('download', 'sample_app')->willReturn($bQueued);

        $oStore = new class($oDb) extends BxTemplStudioStore {
            public function __construct($oDb)
            {
                $this->oDb = $oDb;
            }

            public function updates($aItems)
            {
                return $this->displayUpdates($aItems);
            }
        };
        $sHtml = $oStore->updates($aItems);
        $this->assertStringNotContainsString('__js_object__', $sHtml);
        $this->assertStringNotContainsString('__name__', $sHtml);
        return $sHtml;
    }

    private function app()
    {
        return [
            'id' => 1, 'name' => 'sample_app', 'title' => 'Sample app', 'url' => '',
            'author_name' => 'Vendor', 'description_plain' => '',
            'file_version' => '1.0.0', 'file_version_to' => '1.1.0'
        ];
    }

    public function testRestrictedUpdateKeepsVersionsAndDetailsWithoutOfferingInstallation()
    {
        $sHtml = $this->render([['is_file' => '0'] + $this->app()]);
        $this->assertStringContainsString('Sample app', $sHtml);
        $this->assertStringContainsString('1.0.0', $sHtml);
        $this->assertStringContainsString('1.1.0', $sHtml);
        $this->assertStringContainsString(_t('_adm_str_txt_update_unavailable'), $sHtml);
        $this->assertStringContainsString(_t('_adm_str_btn_update_details'), $sHtml);
        $this->assertStringNotContainsString('getUpdateAndInstall', $sHtml);
        $this->assertStringNotContainsString('bx-std-pc-queued', $sHtml);
    }

    public function testOnlyTheAvailableAppCanBeInstalled()
    {
        $sHtml = $this->render([
            ['name' => 'other_app', 'is_file' => 0] + $this->app(),
            ['is_file' => '1'] + $this->app()
        ], 1);
        $this->assertStringContainsString('data-module="other_app" onclick="oBxDolStudioStore.info(this.dataset.module, this)">' . _t('_adm_str_btn_update_details'), $sHtml);
        $this->assertStringContainsString('data-module="sample_app" onclick="oBxDolStudioStore.getUpdateAndInstall(this.dataset.module, this)"', $sHtml);
        $this->assertSame(1, substr_count($sHtml, 'getUpdateAndInstall'));
        $this->assertSame(1, substr_count($sHtml, 'bx-std-pc-details'));
    }

    public function testQueuedUpdateKeepsItsDisabledButton()
    {
        $sHtml = $this->render([['is_file' => 1] + $this->app()], 1, true);
        $this->assertStringContainsString('bx-std-pc-queued', $sHtml);
        $this->assertStringNotContainsString('bx-std-pc-details', $sHtml);
        $this->assertStringNotContainsString('getUpdateAndInstall', $sHtml);
    }

    public function testMissingOrMalformedFileFlagNeverEnablesInstall()
    {
        $sHtml = $this->render([$this->app(), ['name' => 'other_app', 'is_file' => '1x'] + $this->app()]);
        $this->assertSame(2, substr_count($sHtml, 'bx-std-pc-details'));
        $this->assertStringNotContainsString('getUpdateAndInstall', $sHtml);
    }
}
