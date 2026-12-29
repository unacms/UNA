<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class GridAdministrationModeTest extends BxDolIntegrationTestCase
{
    public function testAdministrativeGridsShareTheSameMode(): void
    {
        foreach([BxDolAuditGrid::class, BxDolCmtsGridAdministration::class, BxBaseModGeneralGridAdministration::class] as $sClass) {
            $this->assertTrue(is_subclass_of($sClass, BxDolGrid::class));
            $this->assertSame('administration', BX_DOL_MANAGE_TOOLS_ADMINISTRATION);
        }
    }
}
