<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class TemplateBootstrapTest extends BxDolIntegrationTestCase
{
    public function testOptionsAndTemplatesBeforeAnyTemplateModuleIsEnabled(): void
    {
        $oDb = BxDolDb::getInstance();
        $oQuery = BxDolModuleQuery::getInstance();
        $oEmpty = $this->createStub(BxDolModuleQuery::class);
        $oEmpty->method('getModuleByUri')->willReturn(false);

        $GLOBALS['bxDolClasses'][BxDolModuleQuery::class] = $oEmpty;
        set_error_handler(static function ($iLevel, $sMessage, $sFile, $iLine) {
            throw new ErrorException($sMessage, 0, $iLevel, $sFile, $iLine);
        }, E_WARNING | E_DEPRECATED);
        try {
            $this->assertFalse(BxDolTemplate::retrieveCode());
            $this->assertTrue($oDb->cacheParams());
            $this->assertTrue($oDb->isParamInCache('template'));

            // Studio also runs the site constructor before resolving its own override.
            $oStudio = new class extends BxDolStudioTemplate {
                public function __construct()
                {
                    parent::__construct();
                }
            };
            $this->assertNull($oStudio->getCode());
            $this->assertNull($oStudio->getName());
            $this->assertSame(0, $oStudio->getMix());
        } finally {
            restore_error_handler();
            $GLOBALS['bxDolClasses'][BxDolModuleQuery::class] = $oQuery;
            $oDb->cacheParams();
        }
    }
}
