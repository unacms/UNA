<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ProfileCoverFocusTest extends BxDolIntegrationTestCase
{
    private function persons()
    {
        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons'))
            $this->markTestSkipped('Persons is not installed.');

        return BxDolModule::getInstance('bx_persons');
    }

    public function testOnlyExplicitFocusMovesHorizontalCrop(): void
    {
        $oTemplate = $this->persons()->_oTemplate;
        $this->assertSame('background-position: 50% 75%', $oTemplate->_getImageSettings('cover', '{"x":0,"y":75}', 'page_cover'));
        $this->assertSame('background-position: 0% 75%', $oTemplate->_getImageSettings('cover', '{"x":0,"y":75,"focus":true}', 'page_cover'));
        $this->assertSame('background-position: 50% 75%', $oTemplate->_getImageSettings('cover', '{"x":"bad","y":75,"focus":true}', 'page_cover'));
        $this->assertSame('', $oTemplate->_getImageSettings('cover', '{"x":0,"y":101,"focus":true}', 'page_cover'));
        $this->assertSame('', $oTemplate->_getImageSettings('cover', '{"x":0,"y":75,"focus":true}', 'unit_cover'));
    }

    public function testOwnerCanSaveAndResetCoverFocus(): void
    {
        $this->bxLoginAsUser();
        $oModule = $this->persons();
        $oProfile = BxDolProfile::getInstance(bx_get_logged_profile_id());
        $this->assertSame('bx_persons', $oProfile->getModule());
        $iId = $oProfile->getContentId();
        $oDb = $oModule->_oDb;
        $sOriginal = $oDb->getContentInfoById($iId)['cover_data'];
        try {
            $this->assertTrue($oModule->serviceUpdateImagePosition($iId, 'cover', '100', '0'));
            $this->assertSame(['x' => 100, 'y' => 0, 'focus' => true], json_decode($oDb->getContentInfoById($iId, true)['cover_data'], true));
            foreach([[-1, 50], [101, 50], [50, 'bad'], [50, ''], [20, 101]] as [$x, $y])
                $this->assertFalse($oModule->serviceUpdateImagePosition($iId, 'cover', $x, $y));
            $this->assertFalse($oModule->serviceUpdateImagePosition($iId, 'fullname', 50, 50));
            $this->assertTrue($oModule->serviceUpdateImagePosition($iId, 'cover', '', ''));
            $this->assertSame('', $oDb->getContentInfoById($iId, true)['cover_data']);

            $this->bxBecomeGuest();
            $this->assertFalse($oModule->serviceUpdateImagePosition($iId, 'cover', 50, 50));
            $this->assertSame('', $oDb->getContentInfoById($iId, true)['cover_data']);
        } finally {
            $oDb->updateEntriesBy(['cover_data' => $sOriginal], ['id' => $iId]);
        }
    }
}
