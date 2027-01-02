<?php

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

class GridAdministrationModeTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testAdministrationModeIsSharedAcrossGridClasses(): void
    {
        $this->assertTrue(is_subclass_of(BxDolGrid::class, BxDolFactory::class));
        $this->assertTrue(defined('BX_DOL_MANAGE_TOOLS_ADMINISTRATION'));
        $this->assertSame('administration', BX_DOL_MANAGE_TOOLS_ADMINISTRATION);

        foreach ([BxDolAuditGrid::class, BxDolCmtsGridAdministration::class, BxBaseModGeneralGridAdministration::class] as $sClass)
            $this->assertTrue(is_subclass_of($sClass, BxDolGrid::class), $sClass);
    }
}
