<?php

class UploaderImageLinkTest extends BxDolTestCase
{
    public function testImageLinkDownloadPolicy(): void
    {
        $sNode = trim((string)shell_exec('command -v node 2>/dev/null'));
        if ($sNode !== '') {
            $sTests = __DIR__ . '/uploader_image_url.test.mjs';
            exec(escapeshellarg($sNode) . ' --test ' . escapeshellarg($sTests) . ' 2>&1', $aOutput, $iCode);
            $this->assertSame(0, $iCode, implode("\n", $aOutput));
            return;
        }

        // Minimal PHP containers run the same source checks as the other script tests.
        $sJs = file_get_contents(__DIR__ . '/../../../../inc/js/classes/BxDolUploader.js');
        $this->assertStringContainsString("url.protocol !== 'https:'", $sJs);
        $this->assertStringContainsString("credentials: 'omit'", $sJs);
        $this->assertStringContainsString("redirect: 'error'", $sJs);
        $this->assertStringContainsString("referrerPolicy: 'no-referrer'", $sJs);
        $this->assertStringContainsString('if (size > limit)', $sJs);
        $this->assertStringContainsString('pond.maxFileSize', $sJs);
        $this->assertStringContainsString('await pond.addFile(file)', $sJs);
    }
}
