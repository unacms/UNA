<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class HelpTourPreviewTest extends BxDolIntegrationTestCase
{
    public function testPreviewSelectsOnlyTheRequestedTourAndStep(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_help_tours')) {
            $this->markTestSkipped('Guided tours is not installed.');
        }

        $this->bxLoginAsAdmin();
        $oModule = clone BxDolModule::getInstance('bx_help_tours');
        $oTemplate = $oModule->_oTemplate;
        $oDb = $this->createMock(get_class($oModule->_oDb));
        $oDb->expects($this->never())->method('isHelpTourSeen');
        $oDb->expects($this->exactly(2))->method('getTourDetails')->with(22)->willReturn(['id' => 22, 'overlay' => 0]);
        $oDb->method('getHelpTourItems')->willReturn([
            ['id' => 221, 'title' => '', 'element' => '', 'text' => '_sys_next'],
            ['id' => 222, 'title' => '', 'element' => '', 'text' => '_sys_done'],
        ]);
        $oInstances = new ReflectionProperty(BxDolModule::class, '_aInstancesStorage');
        $oInstances->setValue($oModule, ['_oDb' => $oDb, '_oTemplate' => $oTemplate] + $oInstances->getValue($oModule));

        $aGet = $_GET;
        try {
            $_GET['help_tour_preview'] = '22';
            $_GET['help_tour_item'] = '111';
            $this->assertEmpty($oModule->serviceGetHelpTour(11), 'An earlier block must not claim the preview.');
            $this->assertEmpty($oModule->serviceGetHelpTour(22), 'A step must belong to the requested tour.');
            $_GET['help_tour_item'] = '222';
            $sCode = $oModule->serviceGetHelpTour(22);
            $this->assertStringContainsString('bx-help-tour-step-222', $sCode);
            $this->assertStringNotContainsString('bx-help-tour-step-221', $sCode);
            $this->assertStringNotContainsString('tour_seen/', $sCode);
            $this->assertEmpty($oModule->serviceGetHelpTour(22), 'Only one tour per page.');
        } finally {
            $_GET = $aGet;
        }

        $sNormal = $oTemplate->getHelpTourCode(['id' => 11, 'overlay' => 0], [
            ['id' => 111, 'title' => '', 'element' => '', 'text' => '_sys_done'],
        ]);
        $this->assertStringContainsString($oTemplate->getTourJsObject() . ".on('cancel'", $sNormal);
        $this->assertStringContainsString('tour_seen/', $sNormal);
    }
}
