<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

class BxAlbumsPhotoArchive
{
    // Also bound the work for an album containing many tiny images.
    public const MAX_FILES = 1000;

    private $sRoot;

    public function __construct(private BxDolStorageLocal $oStorage)
    {
        $this->sRoot = realpath(BX_DIRECTORY_STORAGE . $oStorage->getObject());
    }

    public function write($sPath, $aPhotos, $iOwner, $iBytes)
    {
        if (count($aPhotos) > self::MAX_FILES)
            throw new LengthException();

        $oZip = new ZipArchive();
        if (!$aPhotos || !$sPath || $oZip->open($sPath, ZipArchive::OVERWRITE) !== true)
            throw new RuntimeException();

        $iScope = BxDolStorageQuery::openFileRowsScope();
        try {
            $this->oStorage->primeFileRows(array_column($aPhotos, 'file_id'));
            foreach ($aPhotos as $i => $aPhoto) {
                $sSource = $this->getSource($aPhoto, $iOwner);
                $iBytes -= filesize($sSource);
                if ($iBytes < 0)
                    throw new LengthException();

                // Never use an upload name as an archive path. Keep duplicate names distinct.
                $sName = sprintf('%04d-%d.%s', $i + 1, $aPhoto['file_id'], $this->extension($aPhoto['mime_type']));
                if (!$oZip->addFile($sSource, $sName) || !$oZip->setCompressionIndex($i, ZipArchive::CM_STORE))
                    throw new RuntimeException();
            }
        } catch (Throwable $oError) {
            $oZip->unchangeAll();
            throw $oError;
        } finally {
            BxDolStorageQuery::closeFileRowsScope($iScope);
        }

        if (!$oZip->close())
            throw new RuntimeException();

        clearstatcache(true, $sPath);
    }

    private function getSource($aPhoto, $iOwner)
    {
        $iFile = (int)$aPhoto['file_id'];
        $aFile = $this->oStorage->getFile($iFile);
        if (!$aFile || (int)$aFile['profile_id'] !== (int)$iOwner || $aFile['mime_type'] !== $aPhoto['mime_type'])
            throw new RuntimeException();

        $sLocal = $this->oStorage->getFileLocalPath($iFile);
        $sPath = $sLocal ? realpath($sLocal) : false;
        if (!$this->sRoot || !$sPath || !str_starts_with($sPath, $this->sRoot . DIRECTORY_SEPARATOR)
            || !is_file($sPath) || !is_readable($sPath) || !filesize($sPath))
            throw new RuntimeException();

        return $sPath;
    }

    private function extension($sMime)
    {
        return match ($sMime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'image/avif' => 'avif',
            'image/heic' => 'heic',
            'image/heif' => 'heif',
            'image/bmp' => 'bmp',
            'image/tiff' => 'tiff',
            default => 'bin',
        };
    }
}
