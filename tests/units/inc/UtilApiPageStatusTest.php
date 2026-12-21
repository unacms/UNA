<?php

class UtilApiPageStatusTest extends \PHPUnit\Framework\TestCase
{
    public function testOnlyExplicitMissingGuestPageReadsAreNotFound(): void
    {
        $sMethod = 'get_page_by_request';
        $aMissing = ['code' => 404, 'data' => ['page_status' => 404], 'error' => 'missing'];
        $this->assertTrue(BxBaseServicePages::isMissingGuestPage($sMethod, 'GET', false, $aMissing));
        $this->assertTrue(BxBaseServicePages::isMissingGuestPage($sMethod, 'HEAD', false, $aMissing));
        $this->assertFalse(BxBaseServicePages::isMissingGuestPage($sMethod, 'GET', true, $aMissing));
        $this->assertFalse(BxBaseServicePages::isMissingGuestPage($sMethod, 'POST', false, $aMissing));
        $this->assertFalse(BxBaseServicePages::isMissingGuestPage('get_block', 'GET', false, $aMissing));
        foreach ([[], ['code' => 404], ['code' => 500, 'data' => ['page_status' => 404]], ['code' => 404, 'data' => ['page_status' => 403]]] as $aError)
            $this->assertFalse(BxBaseServicePages::isMissingGuestPage($sMethod, 'GET', false, $aError));
    }
}
