<?php

class GuestAttendantTest extends BxDolTestCase
{
    public function testGuestViewDoesNotInitializeTheMemberPopupOrLoadItsAssets(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_attendant'))
            $this->markTestSkipped('Attendant is not enabled.');

        bx_import('Module', 'bx_attendant');
        $oModule = new class extends BxAttendantModule {
            public function __construct() {}

            public function __get($sName)
            {
                throw new LogicException('Unexpected guest dependency: ' . $sName);
            }
        };

        $this->assertFalse((bool)isLogged());
        $this->assertNull($oModule->serviceHandleActionView());
    }
}
