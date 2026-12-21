<?php

class UtilApiPageStatusTest extends \PHPUnit\Framework\TestCase
{
    public function testOnlyExplicitMissingGuestPageReadsAreNotFound(): void
    {
        $sMethod = 'get_page_by_request';
        $aMissing = ['code' => 404, 'data' => ['page_status' => 404], 'error' => 'missing'];
        $this->assertTrue(bx_api_is_missing_guest_page($sMethod, 'GET', false, $aMissing));
        $this->assertTrue(bx_api_is_missing_guest_page($sMethod, 'HEAD', false, $aMissing));
        $this->assertFalse(bx_api_is_missing_guest_page($sMethod, 'GET', true, $aMissing));
        $this->assertFalse(bx_api_is_missing_guest_page($sMethod, 'POST', false, $aMissing));
        $this->assertFalse(bx_api_is_missing_guest_page('get_block', 'GET', false, $aMissing));
        foreach ([[], ['code' => 404], ['code' => 500, 'data' => ['page_status' => 404]], ['code' => 404, 'data' => ['page_status' => 403]]] as $aError)
            $this->assertFalse(bx_api_is_missing_guest_page($sMethod, 'GET', false, $aError));
    }
}
