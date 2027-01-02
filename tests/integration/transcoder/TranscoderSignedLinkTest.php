<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class TranscoderSignedLinkTest extends BxDolIntegrationTestCase
{
    public function testFailedRemoteReadsKeepSignedLinksOutOfLogs(): void
    {
        $source = new class {
            public function getFile($id) { return ['file_name' => 'example.png']; }
            public function getFileLocalPath($id) { return false; }
            public function getFileUrlById($id) { return 'https://127.0.0.1/fixture?signature=test-value'; }
            public function getFromQueue($id) { return ['id' => $id, 'file_url_source' => $this->getFileUrlById($id)]; }
        };
        $log = new class {
            public array $messages = [];
            public function add($message, $level) { $this->messages[] = $message; }
        };
        $transcoder = new class($source) extends BxDolTranscoder {
            public function __construct($source)
            {
                $this->_aObject = ['object' => 'test', 'source_params' => ['object' => 'signed_link_fixture']];
                $this->_oDb = $source;
            }

            public function readStorage() { return $this->storeFileLocally_Storage(42); }
            public function readQueue() { return $this->storeFileLocally_Queue(23); }
        };
        $previous = $GLOBALS['bxDolClasses'];
        try {
            $GLOBALS['bxDolClasses']['BxDolStorage!signed_link_fixture'] = $source;
            $GLOBALS['bxDolClasses']['BxDolLogs!sys_transcoder'] = $log;
            $this->assertFalse($transcoder->readStorage());
            $this->assertFalse($transcoder->readQueue());
            $this->assertCount(2, $log->messages);
            $this->assertStringContainsString('42', $log->messages[0]);
            $this->assertStringContainsString('23', $log->messages[1]);
            foreach ($log->messages as $message)
                $this->assertStringNotContainsString('signature=', $message);
        } finally {
            $GLOBALS['bxDolClasses'] = $previous;
        }
    }
}
