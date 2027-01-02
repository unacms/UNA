<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class TranscoderDownloadTest extends BxDolIntegrationTestCase
{
    public function testQueueStreamsLargeFilesAndDiscardsFailedDownloads(): void
    {
        $sDir = sys_get_temp_dir() . '/una-download-' . bin2hex(random_bytes(8));
        mkdir($sDir, 0700);
        try {
            $rFile = fopen($sDir . '/video.mp4', 'wb');
            fseek($rFile, 24 * 1024 * 1024);
            fwrite($rFile, 'end');
            fclose($rFile);
            touch($sDir . '/empty.mp4');
            $oServer = new BxDolTestPhpServer($sDir);

            // Run with this fixture as the site origin. Keep the real URL checks and
            // limit only the child, so a buffering regression cannot kill PHPUnit.
            $sCode = <<<'WORKER'
                $_ENV['UNA_HTTP_HOST'] = $argv[1];
                $_ENV['UNA_HTTP_PATH'] = '';
                require 'inc/header.inc.php';
                $o = new class($argv[2]) extends BxDolTranscoder {
                    public function __construct(private string $sDir)
                    {
                        $this->_aObject = ['object' => 'download_test'];
                        $this->_oDb = new class {
                            public function getFromQueue($sName)
                            {
                                return ['file_url_source' => BX_DOL_URL_ROOT . $sName];
                            }
                        };
                    }

                    public function getTmpFilename($sOverrideName = false)
                    {
                        return $this->sDir . '/result';
                    }

                    public function fetch($sName)
                    {
                        return $this->storeFileLocally_Queue($sName);
                    }
                };
                ini_set('memory_limit', (string)(memory_get_usage(true) + 12 * 1024 * 1024));
                $sFile = $o->fetch('video.mp4');
                if (!$sFile)
                    exit(1);
                $aResults = [hash_file('sha256', $sFile)];
                unlink($sFile);
                foreach (['empty.mp4', 'missing.mp4'] as $sName) {
                    $aResults[] = $o->fetch($sName);
                    $aResults[] = file_exists($sFile);
                }
                echo json_encode($aResults);
                WORKER;
            $rChild = proc_open([PHP_BINARY, '-r', $sCode, '127.0.0.1:' . parse_url($oServer->url(), PHP_URL_PORT), $sDir],
                [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $aPipes, BX_DIRECTORY_PATH_ROOT);
            $this->assertIsResource($rChild);
            $sResult = stream_get_contents($aPipes[1]);
            fclose($aPipes[1]);
            $this->assertSame(0, proc_close($rChild), $sResult);
            $this->assertSame([hash_file('sha256', $sDir . '/video.mp4'), false, false, false, false], json_decode($sResult, true), $sResult);
        } finally {
            if (isset($oServer)) {
                $oServer->stop();
            }
            foreach (glob($sDir . '/*') as $sFile) {
                unlink($sFile);
            }
            rmdir($sDir);
        }
    }
}
