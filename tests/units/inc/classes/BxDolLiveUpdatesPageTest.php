<?php

class BxDolLiveUpdatesPageTest extends BxDolTestCase
{
    public function testMissingQueryStringMeansNoParameters(): void
    {
        $oUpdates = (new ReflectionClass(BxDolLiveUpdates::class))->newInstanceWithoutConstructor();
        $this->bxSetProtected($oUpdates, '_iProfileId', 17);
        $aServer = $_SERVER;
        try {
            $_SERVER['PHP_SELF'] = '/page.php';
            $_SERVER['QUERY_STRING'] = '';
            $sEmpty = $this->bxCallProtected($oUpdates, '_getPageId');

            unset($_SERVER['QUERY_STRING']);
            $this->assertSame($sEmpty, $this->bxCallProtected($oUpdates, '_getPageId'));

            $_SERVER['QUERY_STRING'] = 'i=people';
            $sPeople = $this->bxCallProtected($oUpdates, '_getPageId');
            $this->assertNotSame($sEmpty, $sPeople);
            $this->bxSetProtected($oUpdates, '_iProfileId', 18);
            $this->assertNotSame($sPeople, $this->bxCallProtected($oUpdates, '_getPageId'));
        } finally {
            $_SERVER = $aServer;
        }
    }
}
