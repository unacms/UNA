<?php

use PHPUnit\Framework\Attributes\Group;

class BxTestChunkUploadAlert extends BxDolAlertsResponse
{
    public static array $aEvents = [];

    public function response($oAlert)
    {
        $a = $oAlert->aExtras;
        if ($a['storage_object'] !== 'sys_files')
            return;

        self::$aEvents[] = [
            $a['store_method'],
            $a['store_method_params']['file']['size'],
            isset($a['store_method_params']['chunk_stream']),
            file_get_contents($a['file_path']),
        ];
    }
}

#[Group('integration')]
class ChunkUploadTest extends BxDolIntegrationTestCase
{
    public function testSettingsKeepSiteOwnershipAndOrdinaryFilesKeepTheirProfile(): void
    {
        $oOwner = new ReflectionMethod(BxBaseUploaderHTML5::class, 'getUploadOwner');
        $oUploader = BxDolUploader::getObjectInstance('sys_html5', 'sys_images_custom', 'ordinary');
        $this->assertSame(12, $oOwner->invoke($oUploader, 12));

        $oSettings = BxDolUploader::getObjectInstance('sys_settings_html5', 'sys_images_custom', 'settings');
        $this->assertSame(0, (new ReflectionMethod($oSettings, 'getUploadOwner'))->invoke($oSettings, 12));
    }

    public function testAssembledBytesUseTheExistingFormHookAndQuotas(): void
    {
        $this->bxLoginAsUser();
        $iProfile = bx_get_logged_profile_id();
        $oStorage = BxDolStorage::getObjectInstance('sys_files');
        $this->assertFalse($oStorage->canStageUpload($iProfile, 'upload.txt', $oStorage->getMaxUploadFileSize($iProfile) + 1));
        $this->assertTrue($oStorage->canStageUpload($iProfile, 'upload.txt', 6));

        new BxDolAlerts('system', 'phpunit', 0);
        $oCache = new ReflectionProperty(BxDolAlerts::class, '_aCacheData');
        $aPrevious = $aCache = $oCache->getValue();
        $sHandler = 'phpunit_chunk_upload';
        $aCache['handlers'][$sHandler] = [
            'name' => $sHandler,
            'class' => BxTestChunkUploadAlert::class,
            'file' => 'tests/integration/storage/ChunkUploadTest.php',
            'service_call' => '',
            'active' => 1,
        ];
        $aCache['alerts']['system']['store_file'][] = $sHandler;

        $rFile = tmpfile();
        $iId = false;
        try {
            BxTestChunkUploadAlert::$aEvents = [];
            $oCache->setValue(null, $aCache);
            fwrite($rFile, 'headerABCDEF');
            fseek($rFile, 6);
            $aFile = ['name' => 'upload.txt', 'size' => 6, 'tmp_name' => stream_get_meta_data($rFile)['uri'], 'error' => UPLOAD_ERR_OK];
            $iId = $oStorage->storeFile('Form', ['file' => $aFile, 'chunk_stream' => $rFile], false, true, $iProfile);
            $this->assertNotEmpty($iId);
            $this->assertSame([['Form', 6, false, 'ABCDEF']], BxTestChunkUploadAlert::$aEvents);
            $aStored = $oStorage->getFile($iId);
            $this->assertSame(6, (int)$aStored['size']);
            $this->assertSame(1, (int)$aStored['private']);
            $this->assertSame((int)$iProfile, (int)$aStored['profile_id']);
        } finally {
            $oCache->setValue(null, $aPrevious);
            fclose($rFile);
            if ($iId)
                $oStorage->deleteFile($iId);
        }
    }
}
