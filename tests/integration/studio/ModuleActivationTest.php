<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ModuleActivationTest extends BxDolIntegrationTestCase
{
    public function testNextAlertReadsHandlersAfterInstallerCleanup(): void
    {
        $oInstaller = new class(['home_dir' => '']) extends BxDolStudioInstaller {
            public function finishModule(): void
            {
                $this->cleanupMemoryAfterAction('bx_test_batch', 'test_batch', 0);
            }
        };

        new BxDolAlerts('system', 'before_enable', 0);
        $oCache = new ReflectionProperty(BxDolAlerts::class, '_aCacheData');
        $this->assertNotNull($oCache->getValue());
        $oInstaller->finishModule();
        $this->assertNull($oCache->getValue());
        new BxDolAlerts('system', 'enable', 0);
        $this->assertNotNull($oCache->getValue());
    }

    public function testLateProviderFindsConsumerOnceInBothDirections(): void
    {
        $oDb = BxDolModuleQuery::getInstance();
        if(!$oDb->isEnabledByName('bx_reputation') || !$oDb->isEnabledByName('bx_groups'))
            $this->markTestSkipped('Requires Reputation and Groups.');

        $oInstaller = new class(['home_dir' => 'boonex/groups/', 'name' => 'bx_groups']) extends BxDolStudioInstaller {
            public function consumers($sAction, $aExplicit)
            {
                $this->_aConfig['relations'] = $aExplicit;
                return $this->getRelatedModules($sAction);
            }
        };
        foreach(['enable', 'disable'] as $sAction) {
            $this->assertContains('bx_reputation', $oInstaller->consumers($sAction, []));
            $aExplicit = ['bx_timeline', 'bx_reputation'];
            $this->assertSame($aExplicit, $oInstaller->consumers($sAction, $aExplicit));
        }
        $this->assertSame([], $oInstaller->consumers('uninstall', []));
    }
}
