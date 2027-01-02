<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class EventsFormCleanupTest extends BxDolIntegrationTestCase
{
    public function testUninstallCoversEveryShippedEventDisplayWithInputs(): void
    {
        $sDir = BX_DIRECTORY_PATH_ROOT . 'modules/boonex/events/install/sql/';
        $sInstall = file_get_contents($sDir . 'install.sql');
        $sUninstall = file_get_contents($sDir . 'uninstall.sql');
        $this->assertNotFalse($sInstall);
        $this->assertNotFalse($sUninstall);

        // Only the shipped display names belong to the module. Leave unrelated displays alone.
        preg_match_all('/INSERT INTO `sys_form_display_inputs`[^;]+;/i', $sInstall, $aStatements);
        preg_match_all("/^\\s*\\('([^']+)'/m", implode("\n", $aStatements[0]), $aNames);
        $aDisplays = array_values(array_unique($aNames[1]));
        $this->assertContains('bx_event_edit_status', $aDisplays);
        $this->assertSame(1, preg_match('/DELETE FROM `sys_form_display_inputs` WHERE `display_name` IN\\s*\\(([^;]+)\\);/i', $sUninstall, $aCleanup));
        preg_match_all("/'([^']+)'/", $aCleanup[1], $aRemoved);
        $this->assertEqualsCanonicalizing($aDisplays, $aRemoved[1]);
    }
}
