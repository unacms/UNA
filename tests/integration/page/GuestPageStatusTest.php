<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class GuestPageStatusTest extends BxDolIntegrationTestCase
{
    public function testMissingPageReadKeepsTheApiEnvelopeAndCannotBeShared(): void
    {
        $aUrl = parse_url(BX_DOL_URL_ROOT);
        $sHost = $aUrl['host'] . (empty($aUrl['port']) ? '' : ':' . $aUrl['port']);
        $aHeaders = ['Origin' => $aUrl['scheme'] . '://' . $sHost];
        $sUri = '/api.php?r=system/get_page_by_request/TemplServicePages&params[]=' . bin2hex(random_bytes(16));
        $sEnabled = getParam('sys_api_enable');
        $sOriginal = getParam('sys_api_access_by_origin');
        $oServer = new BxDolTestPhpServer(BX_DIRECTORY_PATH_ROOT, null, $sHost);
        try {
            setParam('sys_api_enable', 'on');
            setParam('sys_api_access_by_origin', 'on');
            $aGet = $oServer->request('GET', $sUri, $aHeaders);
            $this->assertSame(404, $aGet['status']);
            $this->assertSame('private, no-store', BxDolTestPhpServer::header($aGet, 'cache-control'));
            $aJson = json_decode($aGet['body'], true, 512, JSON_THROW_ON_ERROR);
            $this->assertSame(404, $aJson['status']);
            $this->assertSame(404, $aJson['code']);
            $this->assertSame(['page_status' => 404], $aJson['data']);
            $this->assertNotEmpty($aJson['error']);

            $aHead = $oServer->request('HEAD', $sUri, $aHeaders);
            $this->assertSame(404, $aHead['status']);
            $this->assertSame('private, no-store', BxDolTestPhpServer::header($aHead, 'cache-control'));
            $this->assertSame('', $aHead['body']);

            $aPost = $oServer->request('POST', $sUri, $aHeaders);
            $this->assertSame(500, $aPost['status']);
            $this->assertSame($aJson, json_decode($aPost['body'], true, 512, JSON_THROW_ON_ERROR));
            $this->assertSame(403, $oServer->request('GET', $sUri)['status']);
        }
        finally {
            setParam('sys_api_access_by_origin', $sOriginal);
            setParam('sys_api_enable', $sEnabled);
            $oServer->stop();
        }
    }
}
