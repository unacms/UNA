<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class StudioStorageImagePreviewTest extends BxDolIntegrationTestCase
{
    public function testOnlyPublicRasterFilesUseThePublicPreview(): void
    {
        $this->bxLoginAsAdmin();
        $aGrid = BxDolGridQuery::getGridObject('sys_studio_strg_images');
        $this->assertArrayHasKey('preview', $aGrid['fields']);
        $this->assertArrayNotHasKey('preview', BxDolGridQuery::getGridObject('sys_studio_strg_files')['fields']);
        $oGrid = new $aGrid['override_class_name']($aGrid, BxDolStudioTemplate::getInstance());
        $oCell = new ReflectionMethod($oGrid, '_getCellDesign');
        $oStorage = BxDolStorage::getObjectInstance('sys_images');
        $sFile = BX_DIRECTORY_PATH_TMP . 'grid_preview_' . getmypid() . '.png';
        foreach ([false, true] as $bPrivate) {
            imagepng(imagecreatetruecolor(82, 53), $sFile);
            $iId = (int)$oStorage->storeFileFromPath($sFile, $bPrivate, 0);
            @unlink($sFile);
            $this->assertGreaterThan(0, $iId);
            try {
                $aRow = $oStorage->getFile($iId);
                $sHtml = $oCell->invoke($oGrid, 'preview', $aGrid['fields']['preview'], $aRow);
                $this->assertStringContainsString('loading="lazy"', $sHtml);
                $this->assertStringContainsString('alt=""', $sHtml);
                if ($bPrivate) {
                    $this->assertStringNotContainsString('sys_cover_preview', $sHtml);
                    $this->assertStringContainsString($aRow['remote_id'], $sHtml);
                } else {
                    $this->assertStringContainsString('sys_cover_preview', $sHtml);
                }
            } finally {
                $oStorage->deleteFile($iId, 0);
            }
        }
    }
}
