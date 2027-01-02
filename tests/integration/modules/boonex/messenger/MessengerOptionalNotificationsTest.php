<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class MessengerOptionalNotificationsTest extends BxDolIntegrationTestCase
{
    public function testAbsentNotificationsHaveNoEventsToCountOrDelete(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_messenger'))
            $this->markTestSkipped('Messenger is not installed.');

        $oModule = BxDolModule::getInstance('bx_messenger');
        $oDb = $this->getMockBuilder(get_class($oModule->_oDb))
            ->setConstructorArgs([&$oModule->_oConfig])
            ->onlyMethods(['isModuleByName', 'getOne', 'query'])
            ->getMock();
        $oDb->expects($this->atLeastOnce())->method('isModuleByName')->with('bx_notifications')->willReturn(false);
        $oDb->expects($this->never())->method('getOne');
        $oDb->expects($this->never())->method('query');

        $this->assertSame(0, $oDb->getSentNtfsNumber(2, 11));
        $this->assertSame(0, $oDb->removeNotifications(7));
        $this->assertSame(0, $oDb->removeNotifications(0, 11));
    }
}
