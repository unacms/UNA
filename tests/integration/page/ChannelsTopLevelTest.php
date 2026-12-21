<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ChannelsTopLevelTest extends BxDolIntegrationTestCase
{
    public function testTopLevelDefaultAndUpgrade(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_channels'))
            $this->markTestSkipped('bx_channels is not enabled.');

        $sRoot = BX_DIRECTORY_PATH_MODULES . 'boonex/channels/';
        $sInstall = file_get_contents($sRoot . 'install/sql/enable.sql');
        $this->assertMatchesRegularExpression("/\\('bx_channels_toplevel', [^;]*?'channels-toplevel', 'page\\.php\\?i=channels-toplevel',/", $sInstall);

        // Exercise the guarded update on a fixture rather than assuming the operator kept the default.
        $oDb = BxDolDb::getInstance();
        $sWhere = " WHERE `module` = 'bx_channels' AND `object` = 'bx_channels_toplevel'";
        $sRead = "SELECT `uri`, `url` FROM `sys_objects_page`" . $sWhere;
        $sWrite = "UPDATE `sys_objects_page` SET `uri` = :uri, `url` = :url" . $sWhere;
        $aOriginal = $oDb->getRow($sRead);
        $this->assertNotEmpty($aOriginal);

        $sUpdate = file_get_contents($sRoot . 'migrations/2026122100_enable_top_level_url.sql');
        try {
            foreach ([
                ['channels-toplevel', 'page.php?i=toplevel', 'page.php?i=channels-toplevel'],
                ['channels-toplevel', '/channels', '/channels'],
                ['custom-top', 'page.php?i=toplevel', 'page.php?i=toplevel'],
            ] as [$sUri, $sUrl, $sExpected]) {
                $oDb->query($sWrite, ['uri' => $sUri, 'url' => $sUrl]);
                $oDb->query($sUpdate);
                $oDb->query($sUpdate);
                $this->assertSame(['uri' => $sUri, 'url' => $sExpected], $oDb->getRow($sRead));
            }
        } finally {
            $oDb->query($sWrite, $aOriginal);
        }
        $this->assertSame($aOriginal, $oDb->getRow($sRead));
    }
}
