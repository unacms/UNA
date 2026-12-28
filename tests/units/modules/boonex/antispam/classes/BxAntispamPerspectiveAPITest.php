<?php

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class BxAntispamPerspectiveAPITest extends BxDolTestCase
{
    public function testDefaultEndpoint(): void
    {
        bx_import('PerspectiveAPI', $this->bxRequireAntispam()->_aModule);
        $this->assertSame('https://commentanalyzer.googleapis.com/v1alpha1/comments:analyze', BX_ANTISPAM_PERSPECTIVE_API_URL);
    }

    public function testConfiguredEndpointIsKeptWithoutRedefinition(): void
    {
        $sUrl = 'https://moderation.example.test/analyze?language=en';
        define('BX_ANTISPAM_PERSPECTIVE_API_URL', $sUrl);
        $oModule = $this->bxRequireAntispam();

        set_error_handler(static function ($iCode, $sMessage) {
            throw new ErrorException($sMessage, 0, $iCode);
        }, E_WARNING);
        try {
            bx_import('PerspectiveAPI', $oModule->_aModule);
        } finally {
            restore_error_handler();
        }

        $this->assertSame($sUrl, BX_ANTISPAM_PERSPECTIVE_API_URL);
    }
}
